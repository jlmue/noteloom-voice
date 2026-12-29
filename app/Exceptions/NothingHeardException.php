<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use RuntimeException;

/**
 * The recording was silent or held no words. This is a user situation, not a fault.
 */
class NothingHeardException extends RuntimeException implements ShouldntReport
{
    public function __construct()
    {
        parent::__construct('The recording holds no speech.');
    }
}
