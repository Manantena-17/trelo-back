<?php

namespace App\Repositories;

use App\Exceptions\ApiException;
use App\Support\Mongo;
use MongoDB\BSON\ObjectId;

class ProjectRepository
{
    private function col() { return Mongo::col('projects'); }

    // Filter fragment: "this user has one of these roles in the project"
    private function hasRole(ObjectId $uid, array $roles): array
    {
        return ['members' => ['$elemMatch' => ['user_id' => $uid, 'role' => ['$in' => $roles]]]];
    }

    private function present($doc, string $uid): array
    {
        $p = Mongo::clean($doc);
        $p['my_role'] = collect($p['members'])->firstWhere('user_id', $uid)['role'] ?? null;
        return $p;
    }

    // RIGHT "see the project": any member (owner, admin, member)
    private function findForMember(string $pid, string $uid)
    {
        $doc = $this->col()->findOne(['_id' => Mongo::oid($pid), 'members.user_id' => Mongo::oid($uid)]);
        if (! $doc) throw ApiException::forbidden('You do not have access to this project.');
        return $doc;
    }

    public function listForUser(string $uid, ?string $status): array
    {
        $filter = ['members.user_id' => Mongo::oid($uid)];
        if ($status) $filter['status'] = $status;

        $rows = $this->col()->find($filter, ['sort' => ['created_at' => -1]]);
        return array_map(fn ($p) => $this->present($p, $uid), iterator_to_array($rows, false));
    }

    public function show(string $pid, string $uid): array
    {
        return $this->present($this->findForMember($pid, $uid), $uid);
    }

    // The creator becomes the owner (and is also stored in members)
    public function create(string $uid, array $data): array
    {
        $u = Mongo::oid($uid);
        $r = $this->col()->insertOne([
            'title'       => $data['title'],
            'description' => $data['description'],
            'status'      => $data['status'] ?? 'active',
            'owner_id'    => $u,
            'members'     => [['user_id' => $u, 'role' => 'owner']],
            'created_at'  => Mongo::now(),
            'updated_at'  => Mongo::now(),
        ]);
        return $this->show((string) $r->getInsertedId(), $uid);
    }

    // RIGHT "edit the project": owner or admin (the rule is IN the filter)
    public function update(string $pid, string $uid, array $data): array
    {
        $r = $this->col()->updateOne(
            ['_id' => Mongo::oid($pid)] + $this->hasRole(Mongo::oid($uid), ['owner', 'admin']),
            ['$set' => [
                'title'       => $data['title'],
                'description' => $data['description'],
                'status'      => $data['status'] ?? 'active',
                'updated_at'  => Mongo::now(),
            ]],
        );
        if ($r->getMatchedCount() === 0) throw ApiException::forbidden();
        return $this->show($pid, $uid);
    }

    // RIGHT "delete the project": owner only. Then cascade: comments, tickets
    public function destroy(string $pid, string $uid): void
    {
        $p = Mongo::oid($pid);

        // read-only step: ids of the tickets that will disappear
        $ticketIds = [];
        foreach (Mongo::col('tickets')->find(['project_id' => $p], ['projection' => ['_id' => 1]]) as $t) {
            $ticketIds[] = $t['_id'];
        }

        $r = $this->col()->deleteOne(['_id' => $p] + $this->hasRole(Mongo::oid($uid), ['owner']));
        if ($r->getDeletedCount() === 0) throw ApiException::forbidden('Only the owner can delete the project.');

        // only reached if the delete was allowed -> a refused action changes nothing
        if ($ticketIds) Mongo::col('comments')->deleteMany(['ticket_id' => ['$in' => $ticketIds]]);
        Mongo::col('tickets')->deleteMany(['project_id' => $p]);
    }

    // RIGHTS "add admin" (owner only) and "add member" (owner or admin)
    public function addMember(string $pid, string $actor, string $target, string $role): void
    {
        $allowed = $role === 'admin' ? ['owner'] : ['owner', 'admin'];
        $p = Mongo::oid($pid);
        $a = Mongo::oid($actor);
        $t = Mongo::oid($target);

        $r = $this->col()->updateOne(
            ['_id' => $p, 'members.user_id' => ['$ne' => $t]] + $this->hasRole($a, $allowed),
            ['$push' => ['members' => ['user_id' => $t, 'role' => $role]], '$set' => ['updated_at' => Mongo::now()]],
        );

        if ($r->getMatchedCount() === 0) {
            // nothing was modified: explain why
            $allowedActor = $this->col()->countDocuments(['_id' => $p] + $this->hasRole($a, $allowed));
            if ($allowedActor === 0) throw ApiException::forbidden();
            throw new ApiException('This user already belongs to the project.', 422);
        }
    }

    public function removeMember(string $pid, string $actor, string $target, string $role): void
    {
        $allowed = $role === 'admin' ? ['owner'] : ['owner', 'admin'];
        $t = Mongo::oid($target);

        $r = $this->col()->updateOne(
            ['_id' => Mongo::oid($pid)] + $this->hasRole(Mongo::oid($actor), $allowed),
            ['$pull' => ['members' => ['user_id' => $t, 'role' => $role]], '$set' => ['updated_at' => Mongo::now()]],
        );

        if ($r->getMatchedCount() === 0) throw ApiException::forbidden();
        if ($r->getModifiedCount() === 0) throw ApiException::notFound('This user does not have this role.');

        // rule 1: an assignee must be a member -> unassign the removed person
        Mongo::col('tickets')->updateMany(['project_id' => Mongo::oid($pid)], ['$pull' => ['assignee_ids' => $t]]);
    }

    // Owner, admins, then members, with names
    public function members(string $pid, string $uid): array
    {
        $project = Mongo::clean($this->findForMember($pid, $uid));
        $ids = array_map(fn ($m) => new ObjectId($m['user_id']), $project['members']);

        $users = [];
        $cursor = Mongo::col('users')->find(['_id' => ['$in' => $ids]],
            ['projection' => ['first_name' => 1, 'last_name' => 1, 'email' => 1]]);
        foreach ($cursor as $u) {
            $u = Mongo::clean($u);
            $users[$u['_id']] = $u;
        }

        $weight = ['owner' => 0, 'admin' => 1, 'member' => 2];
        $list = [];
        foreach ($project['members'] as $m) {
            if (! isset($users[$m['user_id']])) continue;
            $u = $users[$m['user_id']];
            $list[] = ['id' => $m['user_id'], 'first_name' => $u['first_name'],
                'last_name' => $u['last_name'], 'email' => $u['email'], 'role' => $m['role']];
        }
        usort($list, fn ($x, $y) => $weight[$x['role']] <=> $weight[$y['role']]);
        return $list;
    }
}
