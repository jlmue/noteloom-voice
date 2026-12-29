<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Anything that goes wrong between this application and a user's GitLab.
 * The messages never contain the token or a response body.
 */
abstract class GitlabException extends RuntimeException {}
