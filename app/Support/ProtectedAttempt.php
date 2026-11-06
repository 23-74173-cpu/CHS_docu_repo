<?php

namespace App\Support;

/** Shared across FormRequest clones; no credentials, reusable proof or target facts. */
final class ProtectedAttempt
{
    public bool $failureObserved = false;
}
