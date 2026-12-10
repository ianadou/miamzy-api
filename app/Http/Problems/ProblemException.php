<?php

namespace App\Http\Problems;

use Symfony\Component\HttpKernel\Exception\HttpException;

final class ProblemException extends HttpException
{
    public function __construct(public readonly ProblemType $type, string $detail)
    {
        parent::__construct($type->status(), $detail);
    }
}
