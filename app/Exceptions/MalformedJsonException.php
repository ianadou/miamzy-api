<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class MalformedJsonException extends BadRequestHttpException {}
