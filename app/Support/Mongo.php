<?php

namespace App\Support;

use App\Exceptions\ApiException;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Model\BSONArray;
use MongoDB\Model\BSONDocument;

class Mongo
{
    // Raw MongoDB collection: ids stay ObjectId, dates stay Date
    public static function col(string $name)
    {
        return DB::connection('mongodb')->getMongoClient()
            ->selectDatabase(config('database.connections.mongodb.database'))
            ->selectCollection($name);
    }

    public static function oid(string $id): ObjectId
    {
        try {
            return new ObjectId($id);
        } catch (\Throwable) {
            throw ApiException::notFound('Invalid id.');
        }
    }

    public static function now(): UTCDateTime
    {
        return new UTCDateTime();
    }

    // "2026-12-31" -> real Date (midnight UTC)
    public static function date(string $d): UTCDateTime
    {
        return new UTCDateTime(Carbon::parse($d, 'UTC')->startOfDay());
    }

    // BSON -> plain PHP (ObjectId -> string, Date -> ISO string) for JSON
    public static function clean(mixed $v): mixed
    {
        if ($v instanceof ObjectId) return (string) $v;
        if ($v instanceof UTCDateTime) return $v->toDateTime()->format('c');
        if ($v instanceof BSONDocument || $v instanceof BSONArray) $v = $v->getArrayCopy();
        if (is_array($v)) {
            $out = [];
            foreach ($v as $k => $x) $out[$k] = self::clean($x);
            return $out;
        }
        return $v;
    }
}
