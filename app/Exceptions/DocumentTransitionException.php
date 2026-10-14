<?php

namespace App\Exceptions;

use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Domain exception for invalid document workflow transitions.
 *
 * Controllers catch this and redirect back with a toast error (via $errors),
 * never a 500. Thrown for invalid transitions, concurrent double-applies,
 * missing feedback/reason text, and separation-of-duties violations.
 */
class DocumentTransitionException extends RuntimeException implements HttpExceptionInterface
{
    public function __construct(string $message = 'This document cannot move to that state right now.')
    {
        parent::__construct($message);
    }

    public function getStatusCode(): int
    {
        return 422;
    }

    /** @return array<string, string> */
    public function getHeaders(): array
    {
        return [];
    }
}
