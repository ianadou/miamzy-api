<?php

namespace App\Http\Problems;

use Symfony\Component\HttpKernel\Exception\HttpException;

final class ProblemException extends HttpException
{
    /**
     * @param  array<string, mixed>  $headers
     */
    public function __construct(public readonly ProblemType $type, string $detail, array $headers = [])
    {
        parent::__construct($type->status(), $detail, headers: $headers);
    }
}
