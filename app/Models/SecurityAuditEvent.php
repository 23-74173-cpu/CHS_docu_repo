<?php

namespace App\Models;

use App\Enums\SecurityAuditAction;
use App\Enums\SecurityAuditOutcome;
use App\Policies\SecurityAuditPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LogicException;

#[UsePolicy(SecurityAuditPolicy::class)]
final class SecurityAuditEvent extends Model
{
    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'action' => SecurityAuditAction::class, 'outcome' => SecurityAuditOutcome::class,
            'actor_scope' => 'array', 'before_state' => 'array', 'after_state' => 'array', 'context' => 'array',
            'occurred_at' => 'immutable_datetime', 'recorded_at' => 'immutable_datetime',
            'event_ordinal' => 'integer', 'schema_version' => 'integer',
        ];
    }

    public function save(array $options = []): never
    {
        self::readOnly();
    }

    public function update(array $attributes = [], array $options = []): never
    {
        self::readOnly();
    }

    public function delete(): never
    {
        self::readOnly();
    }

    public function forceDelete(): never
    {
        self::readOnly();
    }

    public function touch($attribute = null): never
    {
        self::readOnly();
    }

    protected function increment($column, $amount = 1, array $extra = []): never
    {
        self::readOnly();
    }

    protected function decrement($column, $amount = 1, array $extra = []): never
    {
        self::readOnly();
    }

    protected function incrementQuietly($column, $amount = 1, array $extra = []): never
    {
        self::readOnly();
    }

    protected function decrementQuietly($column, $amount = 1, array $extra = []): never
    {
        self::readOnly();
    }

    public static function readOnly(): never
    {
        throw new LogicException('Security audit events are read-only models; use the audit writer.');
    }

    /** Bulk Eloquent guard rails do not replace restrictive database grants. */
    public function newEloquentBuilder($query): Builder
    {
        return new class($query) extends Builder
        {
            public function update(array $values): never
            {
                SecurityAuditEvent::readOnly();
            }

            public function upsert(array $values, $uniqueBy, $update = null): never
            {
                SecurityAuditEvent::readOnly();
            }

            public function delete(): never
            {
                SecurityAuditEvent::readOnly();
            }

            public function forceDelete(): never
            {
                SecurityAuditEvent::readOnly();
            }

            public function touch($column = null): never
            {
                SecurityAuditEvent::readOnly();
            }

            public function increment($column, $amount = 1, array $extra = []): never
            {
                SecurityAuditEvent::readOnly();
            }

            public function decrement($column, $amount = 1, array $extra = []): never
            {
                SecurityAuditEvent::readOnly();
            }
        };
    }
}
