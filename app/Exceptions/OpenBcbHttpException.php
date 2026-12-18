<?php

namespace App\Exceptions;

use RuntimeException;

class OpenBcbHttpException extends RuntimeException
{
    public function __construct(
        public readonly int $httpStatus,
        public readonly mixed $respuestaOpenBcb
    ) {
        parent::__construct('', $httpStatus);
    }
}
