<?php

namespace App\Repositories;

use App\Exceptions\ApiException;
use App\Support\Mongo;
use MongoDB\BSON\ObjectId;

class DashboardRepository
{
    private function run(string $collection, array $pipeline): array
    {
        $rows = Mongo::col($collection)->aggregate($pipeline);
        return array_map(fn ($r) => Mongo::clean($r), iterator_to_array($rows, false));
    }

    // Keeps only tickets of projects where the user is a member (and adds the project title)
    private function onMyProjects(ObjectId $u): array
    {
        return [
            ['$lookup' => [
                'from' => 'projects', 'localField' => 'project_id', 'foreignField' => '_id',
                'pipeline' => [['$match' => ['members.user_id' => $u]], ['$project' => ['title' => 1]]],
                'as' => 'project',
            ]],
            ['$unwind' => '$project'],   // tickets of other projects disappear here
        ];
    }

    private function daysLate($now): array
    {
        // $subtract on two dates = milliseconds -> divide by 24*3600*1000
        return ['$floor' => ['$divide' => [['$subtract' => [$now, '$estimated_date']], 86400000]]];
    }

    public function all(string $uid): array
    {
        $u = Mongo::oid($uid);
        $now = Mongo::now();

        return [
            // D1: tickets per status, for each project (with its name)
            'status_by_project' => $this->run('projects', [
                ['$match' => ['members.user_id' => $u]],
                ['$lookup' => [
                    'from' => 'tickets', 'localField' => '_id', 'foreignField' => 'project_id',
                    'pipeline' => [['$group' => ['_id' => '$status', 'n' => ['$sum' => 1]]]],
                    'as' => 'by_status',
                ]],
                ['$project' => ['title' => 1, 'by_status' => 1]],
                ['$sort' => ['title' => 1]],
            ]),

            // D2: late tickets (not done, estimate passed), most late first
            'late' => $this->run('tickets', array_merge(
                [['$match' => ['status' => ['$ne' => 'done'], 'estimated_date' => ['$lt' => $now]]]],
                $this->onMyProjects($u),
                [
                    ['$project' => ['title' => 1, 'project' => 1, 'days_late' => $this->daysLate($now)]],
                    ['$sort' => ['days_late' => -1]],
                ],
            )),

            // D3: workload = not done tickets per assignee, most loaded first
            'workload' => $this->run('tickets', array_merge(
                [['$match' => ['status' => ['$ne' => 'done']]]],
                $this->onMyProjects($u),
                [
                    ['$unwind' => '$assignee_ids'],
                    ['$group' => ['_id' => '$assignee_ids', 'n' => ['$sum' => 1]]],
                    ['$lookup' => ['from' => 'users', 'localField' => '_id', 'foreignField' => '_id',
                        'pipeline' => [['$project' => ['first_name' => 1, 'last_name' => 1]]], 'as' => 'user']],
                    ['$unwind' => '$user'],
                    ['$project' => ['first_name' => '$user.first_name', 'last_name' => '$user.last_name', 'n' => 1]],
                    ['$sort' => ['n' => -1, 'last_name' => 1]],
                ],
            )),

            // D4: top 3 most commented tickets, with the project name
            'top_commented' => $this->run('comments', array_merge(
                [
                    ['$group' => ['_id' => '$ticket_id', 'comments' => ['$sum' => 1]]],
                    ['$sort' => ['comments' => -1]],
                    ['$lookup' => ['from' => 'tickets', 'localField' => '_id', 'foreignField' => '_id',
                        'pipeline' => [['$project' => ['title' => 1, 'project_id' => 1]]], 'as' => 't']],
                    ['$unwind' => '$t'],
                    ['$replaceRoot' => ['newRoot' => ['$mergeObjects' => ['$t', ['comments' => '$comments']]]]],
                ],
                $this->onMyProjects($u),
                [['$sort' => ['comments' => -1]], ['$limit' => 3]],
            )),

            // D5: progress = % of done tickets per project, rounded to 1 decimal
            'progress' => $this->run('projects', [
                ['$match' => ['members.user_id' => $u]],
                ['$lookup' => [
                    'from' => 'tickets', 'localField' => '_id', 'foreignField' => 'project_id',
                    'pipeline' => [['$group' => [
                        '_id' => null, 'total' => ['$sum' => 1],
                        'done' => ['$sum' => ['$cond' => [['$eq' => ['$status', 'done']], 1, 0]]],
                    ]]],
                    'as' => 'stats',
                ]],
                ['$addFields' => [
                    'total' => ['$ifNull' => [['$first' => '$stats.total'], 0]],
                    'done'  => ['$ifNull' => [['$first' => '$stats.done'], 0]],
                ]],
                ['$project' => [
                    'title' => 1, 'total' => 1, 'done' => 1,
                    'percent' => ['$cond' => [
                        ['$eq' => ['$total', 0]], 0,
                        ['$round' => [['$multiply' => [['$divide' => ['$done', '$total']], 100]], 1]],
                    ]],
                ]],
                ['$sort' => ['title' => 1]],
            ]),
        ];
    }

    // D6: ONE $facet query, 3 panels, for one project
    public function project(string $pid, string $uid): array
    {
        $p = Mongo::oid($pid);
        $now = Mongo::now();

        if (Mongo::col('projects')->countDocuments(['_id' => $p, 'members.user_id' => Mongo::oid($uid)]) === 0) {
            throw ApiException::forbidden('You do not have access to this project.');
        }

        $res = $this->run('tickets', [
            ['$match' => ['project_id' => $p]],
            ['$facet' => [
                'by_status' => [['$group' => ['_id' => '$status', 'n' => ['$sum' => 1]]]],
                'late' => [
                    ['$match' => ['status' => ['$ne' => 'done'], 'estimated_date' => ['$lt' => $now]]],
                    ['$project' => ['title' => 1, 'days_late' => $this->daysLate($now)]],
                    ['$sort' => ['days_late' => -1]],
                ],
                'unassigned' => [['$match' => ['assignee_ids' => ['$size' => 0]]], ['$count' => 'n']],
            ]],
        ])[0] ?? ['by_status' => [], 'late' => [], 'unassigned' => []];

        $res['unassigned'] = $res['unassigned'][0]['n'] ?? 0;
        return $res;
    }

    // E2: search by words (text index), only in my projects, best match first
    public function search(string $uid, string $q): array
    {
        $u = Mongo::oid($uid);

        return $this->run('tickets', array_merge(
            [
                ['$match' => ['$text' => ['$search' => $q]]],     // $text must be the first stage
                ['$addFields' => ['score' => ['$meta' => 'textScore']]],
            ],
            $this->onMyProjects($u),
            [['$sort' => ['score' => -1]], ['$limit' => 50]],
        ));
    }
}
