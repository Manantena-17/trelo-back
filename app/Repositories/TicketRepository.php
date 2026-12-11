<?php

namespace App\Repositories;

use App\Exceptions\ApiException;
use App\Support\Mongo;
use Carbon\Carbon;
use MongoDB\BSON\ObjectId;

class TicketRepository
{
    private function col() { return Mongo::col('tickets'); }

    private function ticketOrFail(string $id)
    {
        $t = $this->col()->findOne(['_id' => Mongo::oid($id)]);
        if (! $t) throw ApiException::notFound('Ticket not found.');
        return $t;
    }

    // Hors projet = no access at all
    private function assertMember(ObjectId $pid, ObjectId $uid): void
    {
        if (Mongo::col('projects')->countDocuments(['_id' => $pid, 'members.user_id' => $uid]) === 0) {
            throw ApiException::forbidden('You are not a member of this project.');
        }
    }

    // RULE 1: every assignee is a member of the project ($all, one query)
    private function assertAssignees(ObjectId $pid, array $assignees): void
    {
        if (! $assignees) return;
        if (Mongo::col('projects')->countDocuments(['_id' => $pid, 'members.user_id' => ['$all' => $assignees]]) === 0) {
            throw new ApiException('Every assignee must be a member of the project.', 422);
        }
    }

    private function oids(array $ids): array
    {
        return array_values(array_map(fn ($i) => Mongo::oid($i), array_unique(array_map('strval', $ids))));
    }

    // Tickets + assignee names in ONE aggregation
    private function withAssignees(array $match, array $sort = ['created_at' => -1]): array
    {
        $rows = $this->col()->aggregate([
            ['$match' => $match],
            ['$sort' => $sort],
            ['$lookup' => [
                'from' => 'users', 'localField' => 'assignee_ids', 'foreignField' => '_id',
                'pipeline' => [['$project' => ['first_name' => 1, 'last_name' => 1, 'email' => 1]]],
                'as' => 'assignees',
            ]],
        ]);

        return array_map(function ($t) {
            $t = Mongo::clean($t);
            $t['assignees'] = array_map(fn ($a) => $a + ['id' => $a['_id']], $t['assignees']);
            return $t;
        }, iterator_to_array($rows, false));
    }

    public function listForProject(string $pid, string $uid): array
    {
        $p = Mongo::oid($pid);
        $this->assertMember($p, Mongo::oid($uid));
        return $this->withAssignees(['project_id' => $p]);
    }

    public function get(string $id, string $uid): array
    {
        $t = $this->ticketOrFail($id);
        $this->assertMember($t['project_id'], Mongo::oid($uid));
        return $this->withAssignees(['_id' => $t['_id']])[0];
    }

    // RIGHTS: member can create. RULES: active project (2), date >= creation (3), assignees are members (1)
    public function create(string $pid, string $uid, array $data): array
    {
        $p = Mongo::oid($pid);
        $u = Mongo::oid($uid);
        $assignees = $this->oids($data['assignee_ids'] ?? []);

        // rule 3: the creation date is "now", the estimate cannot be before today
        if (Carbon::parse($data['estimated_date'], 'UTC')->startOfDay()->lt(now('UTC')->startOfDay())) {
            throw new ApiException('The estimated date cannot be before the creation date.', 422);
        }

        // one query checks: project exists + is ACTIVE + creator AND all assignees are members
        $ok = Mongo::col('projects')->countDocuments([
            '_id' => $p, 'status' => 'active',
            'members.user_id' => ['$all' => array_merge([$u], $assignees)],
        ]);
        if ($ok === 0) {
            $this->assertMember($p, $u);                                  // 403
            if (Mongo::col('projects')->countDocuments(['_id' => $p, 'status' => 'active']) === 0) {
                throw new ApiException('Tickets can only be created in an active project.', 422);
            }
            $this->assertAssignees($p, $assignees);                       // 422
        }

        $r = $this->col()->insertOne([
            'project_id'     => $p,
            'title'          => $data['title'],
            'description'    => $data['description'],
            'status'         => $data['status'] ?? 'todo',
            'estimated_date' => Mongo::date($data['estimated_date']),
            'creator_id'     => $u,                    // forced server side
            'assignee_ids'   => $assignees,
            'created_at'     => Mongo::now(),
            'updated_at'     => Mongo::now(),
        ]);

        return $this->get((string) $r->getInsertedId(), $uid);
    }

    // RIGHTS: member can edit/assign. RULE 3 is in the filter: created_at <= estimated_date
    public function update(string $id, string $uid, array $data): array
    {
        $t = $this->ticketOrFail($id);
        $this->assertMember($t['project_id'], Mongo::oid($uid));

        $set = [
            'title'          => $data['title'],
            'description'    => $data['description'],
            'estimated_date' => Mongo::date($data['estimated_date']),
            'updated_at'     => Mongo::now(),
        ];
        if (isset($data['status'])) $set['status'] = $data['status'];
        if (array_key_exists('assignee_ids', $data)) {
            $set['assignee_ids'] = $this->oids($data['assignee_ids']);
            $this->assertAssignees($t['project_id'], $set['assignee_ids']);
        }

        $r = $this->col()->updateOne(
            ['_id' => $t['_id'], 'created_at' => ['$lte' => $set['estimated_date']]],
            ['$set' => $set],
        );
        if ($r->getMatchedCount() === 0) {
            throw new ApiException('The estimated date cannot be before the creation date.', 422);
        }
        return $this->get($id, $uid);
    }

    public function changeStatus(string $id, string $uid, string $status): array
    {
        $t = $this->ticketOrFail($id);
        $this->assertMember($t['project_id'], Mongo::oid($uid));
        $this->col()->updateOne(['_id' => $t['_id']], ['$set' => ['status' => $status, 'updated_at' => Mongo::now()]]);
        return $this->get($id, $uid);
    }

    // RIGHT "delete a ticket": only if I created it (the rule is IN the filter)
    public function destroy(string $id, string $uid): void
    {
        $t = $this->ticketOrFail($id);
        $this->assertMember($t['project_id'], Mongo::oid($uid));

        $r = $this->col()->deleteOne(['_id' => $t['_id'], 'creator_id' => Mongo::oid($uid)]);
        if ($r->getDeletedCount() === 0) throw ApiException::forbidden('Only the creator can delete this ticket.');

        Mongo::col('comments')->deleteMany(['ticket_id' => $t['_id']]);
    }

    // "My tickets": not done, closest deadline first (uses the mine_esr index)
    public function mine(string $uid): array
    {
        $rows = $this->col()->aggregate([
            ['$match' => ['assignee_ids' => Mongo::oid($uid), 'status' => ['$ne' => 'done']]],
            ['$sort' => ['estimated_date' => 1]],
            ['$lookup' => ['from' => 'projects', 'localField' => 'project_id', 'foreignField' => '_id',
                'pipeline' => [['$project' => ['title' => 1]]], 'as' => 'project']],
            ['$unwind' => '$project'],
        ]);
        return array_map(fn ($t) => Mongo::clean($t), iterator_to_array($rows, false));
    }
}
