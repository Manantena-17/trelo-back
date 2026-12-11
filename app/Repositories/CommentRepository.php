<?php

namespace App\Repositories;

use App\Exceptions\ApiException;
use App\Support\Mongo;
use MongoDB\BSON\ObjectId;

class CommentRepository
{
    private function col() { return Mongo::col('comments'); }

    private function assertMemberOfTicket(ObjectId $ticketId, ObjectId $uid): void
    {
        $t = Mongo::col('tickets')->findOne(['_id' => $ticketId], ['projection' => ['project_id' => 1]]);
        if (! $t) throw ApiException::notFound('Ticket not found.');
        if (Mongo::col('projects')->countDocuments(['_id' => $t['project_id'], 'members.user_id' => $uid]) === 0) {
            throw ApiException::forbidden('You are not a member of this project.');
        }
    }

    private function commentOrFail(string $id)
    {
        $c = $this->col()->findOne(['_id' => Mongo::oid($id)]);
        if (! $c) throw ApiException::notFound('Comment not found.');
        return $c;
    }

    private function one(ObjectId $id): array
    {
        return $this->many(['_id' => $id])[0];
    }

    // Oldest to newest, with the author name
    private function many(array $match): array
    {
        $rows = $this->col()->aggregate([
            ['$match' => $match],
            ['$sort' => ['created_at' => 1]],
            ['$lookup' => ['from' => 'users', 'localField' => 'author_id', 'foreignField' => '_id',
                'pipeline' => [['$project' => ['first_name' => 1, 'last_name' => 1]]], 'as' => 'author']],
            ['$unwind' => ['path' => '$author', 'preserveNullAndEmptyArrays' => true]],
        ]);

        return array_map(function ($c) {
            $c = Mongo::clean($c);
            if (isset($c['author'])) $c['author']['id'] = $c['author']['_id'];
            return $c;
        }, iterator_to_array($rows, false));
    }

    public function listForTicket(string $ticketId, string $uid): array
    {
        $t = Mongo::oid($ticketId);
        $this->assertMemberOfTicket($t, Mongo::oid($uid));
        return $this->many(['ticket_id' => $t]);
    }

    public function create(string $ticketId, string $uid, string $content): array
    {
        $t = Mongo::oid($ticketId);
        $u = Mongo::oid($uid);
        $this->assertMemberOfTicket($t, $u);

        $r = $this->col()->insertOne([
            'ticket_id' => $t, 'author_id' => $u, 'content' => $content,
            'created_at' => Mongo::now(), 'updated_at' => Mongo::now(),
        ]);
        return $this->one($r->getInsertedId());
    }

    // RIGHT "edit a comment": only its author (rule IN the filter)
    public function update(string $id, string $uid, string $content): array
    {
        $c = $this->commentOrFail($id);
        $this->assertMemberOfTicket($c['ticket_id'], Mongo::oid($uid));

        $r = $this->col()->updateOne(
            ['_id' => $c['_id'], 'author_id' => Mongo::oid($uid)],
            ['$set' => ['content' => $content, 'updated_at' => Mongo::now()]],
        );
        if ($r->getMatchedCount() === 0) throw ApiException::forbidden('Only the author can edit this comment.');
        return $this->one($c['_id']);
    }

    // RIGHT "delete a comment": only its author
    public function destroy(string $id, string $uid): void
    {
        $c = $this->commentOrFail($id);
        $this->assertMemberOfTicket($c['ticket_id'], Mongo::oid($uid));

        $r = $this->col()->deleteOne(['_id' => $c['_id'], 'author_id' => Mongo::oid($uid)]);
        if ($r->getDeletedCount() === 0) throw ApiException::forbidden('Only the author can delete this comment.');
    }
}
