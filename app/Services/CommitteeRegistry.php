<?php

namespace App\Services;

use App\Models\CommitteeRequest;

/**
 * Canonical operational committee registry.
 *
 * Stable keys are separate from presentation labels. The three verified keys
 * keep their historical values. The seven demo slots are loaded only when
 * `committees.allow_demo` is true and remain explicitly marked as unverified.
 * Every lookup fails closed for unknown, disabled, or malformed entries.
 */
final class CommitteeRegistry
{
    /** @var array<int, string> */
    public const KINDS = [
        CommitteeRequest::KIND_FUNDS,
        CommitteeRequest::KIND_ASSISTANCE,
        CommitteeRequest::KIND_TRACKING,
    ];

    /** @return array<string, array<string, mixed>> */
    public static function all(): array
    {
        $entries = (array) config('committees.operational', []);

        if (self::allowDemo()) {
            $entries += (array) config('committees.demo', []);
        }

        return array_filter(
            $entries,
            fn (mixed $entry, string $key): bool => self::validEntry($key, $entry),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    public static function allowDemo(): bool
    {
        return config('committees.allow_demo') === true;
    }

    /** @return array<int, string> */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    public static function isKnown(?string $key): bool
    {
        return is_string($key) && $key !== '' && array_key_exists($key, self::all());
    }

    /** @return array<string, mixed>|null */
    public static function entry(?string $key): ?array
    {
        if (! self::isKnown($key)) {
            return null;
        }

        return self::all()[$key];
    }

    public static function kind(?string $key): ?string
    {
        $kind = self::entry($key)['kind'] ?? null;

        return is_string($kind) && in_array($kind, self::KINDS, true) ? $kind : null;
    }

    public static function abbr(?string $key): string
    {
        $abbr = self::entry($key)['abbr'] ?? null;

        return is_string($abbr) && $abbr !== '' ? $abbr : strtoupper((string) $key);
    }

    public static function name(?string $key): string
    {
        $name = self::entry($key)['name'] ?? null;

        return is_string($name) && $name !== '' ? $name : self::abbr($key);
    }

    public static function label(?string $key): string
    {
        $label = self::entry($key)['label'] ?? null;

        return is_string($label) && $label !== '' ? $label : self::abbr($key).' — '.self::name($key);
    }

    public static function isDemo(?string $key): bool
    {
        return (self::entry($key)['demo'] ?? false) === true;
    }

    public static function slot(?string $key): ?int
    {
        $slot = self::entry($key)['slot'] ?? null;

        return is_int($slot) ? $slot : null;
    }

    public static function directoryId(?string $key): ?string
    {
        $id = self::entry($key)['directory_id'] ?? null;

        return is_string($id) && $id !== '' ? $id : null;
    }

    /**
     * Verified committees accept submissions. Demo slots only accept them in
     * an environment where demo committees are explicitly allowed.
     */
    public static function submissionEnabled(?string $key): bool
    {
        $entry = self::entry($key);

        if ($entry === null || ($entry['submission_enabled'] ?? true) !== true) {
            return false;
        }

        return ($entry['demo'] ?? false) === true ? self::allowDemo() : true;
    }

    /** @return array<string, string> key => abbreviation */
    public static function abbrMap(): array
    {
        $map = [];
        foreach (array_keys(self::all()) as $key) {
            $map[$key] = self::abbr($key);
        }

        return $map;
    }

    /**
     * Options for settings that may reference any known committee, including
     * one whose submissions are temporarily disabled.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (array_keys(self::all()) as $key) {
            $options[$key] = self::label($key);
        }

        return $options;
    }

    /**
     * Committees a requester may submit to right now.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function submissionEntries(): array
    {
        return array_filter(
            self::all(),
            fn (mixed $entry, string $key): bool => self::submissionEnabled($key),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    private static function validEntry(string $key, mixed $entry): bool
    {
        if (preg_match('/^[a-z0-9][a-z0-9-]{0,59}$/', $key) !== 1 || ! is_array($entry)) {
            return false;
        }

        if (($entry['enabled'] ?? true) !== true) {
            return false;
        }

        $abbr = $entry['abbr'] ?? null;
        $name = $entry['name'] ?? null;
        $kind = $entry['kind'] ?? null;
        $demo = $entry['demo'] ?? false;

        if (! is_string($abbr) || trim($abbr) === '' || strlen($abbr) > 40) {
            return false;
        }

        if (! is_string($name) || trim($name) === '' || strlen($name) > 160) {
            return false;
        }

        if (! is_string($kind) || ! in_array($kind, self::KINDS, true)) {
            return false;
        }

        if (! is_bool($demo)) {
            return false;
        }

        return $demo === false || (is_string($entry['directory_id'] ?? null) && $entry['directory_id'] !== '');
    }
}
