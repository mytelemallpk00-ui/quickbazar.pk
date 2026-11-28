<?php

namespace App\Exceptions;

use RuntimeException;

class SlugMoved extends RuntimeException
{
    public function __construct(
        public string $kind,
        public string $target,
    ) {
        parent::__construct('Slug moved');
    }
}
