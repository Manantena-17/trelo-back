<?php

namespace App\Exceptions;

class ApiException extends \RuntimeException
{
    public function __construct(string $message, private int $status = 422)
    {
        parent::__construct($message);
    }

    public static function forbidden(string $msg = 'Action refused.'): self { return new self($msg, 403); }
    public static function notFound(string $msg = 'Not found.'): self { return new self($msg, 404); }

    public function render()
    {
        return response()->json(['message' => $this->getMessage()], $this->status);
    }
}
