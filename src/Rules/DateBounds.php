<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Carbon;
use JsonSerializable;

class DateBounds implements JsonSerializable, ValidationRule
{
    private const MOMENT_PATTERN = '/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2})(?:\.\d{1,9})?)?(?:Z|[+-](?:0\d|1[0-4]):?[0-5]\d)?)?\z/';

    protected ?string $min;

    protected ?string $max;

    public function __construct(
        ?string $min = null,
        ?string $max = null,
        protected bool $withTime = false,
        protected ?string $timezone = null,
    ) {
        $this->min = self::readableBound($min);
        $this->max = self::readableBound($max);
    }

    public function getMin(): ?string
    {
        return $this->min;
    }

    public function getMax(): ?string
    {
        return $this->max;
    }

    public function isEmpty(): bool
    {
        return is_null($this->min) && is_null($this->max);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $values = is_array($value) ? array_values($value) : [$value];

        foreach ($values as $item) {
            if (is_null($item) || $item === '') {
                continue;
            }

            if (! is_string($item) || is_null(self::calendarDateOf($item))) {
                $fail('validation.date')->translate();

                return;
            }

            if (! is_null($this->min) && $this->compare($item, $this->min) < 0) {
                $fail('form-builder::validation.date-min')->translate([
                    'date' => $this->min,
                ]);

                return;
            }

            if (! is_null($this->max) && $this->compare($item, $this->max) > 0) {
                $fail('form-builder::validation.date-max')->translate([
                    'date' => $this->max,
                ]);

                return;
            }
        }
    }

    public function jsonSerialize(): string
    {
        return 'date_bounds';
    }

    private function compare(string $value, string $bound): int
    {
        if ($this->withTime && self::hasTime($bound)) {
            return $this->compareMoments($value, $bound);
        }

        return self::calendarDateOf($value) <=> self::datePrefixOf($bound);
    }

    private function compareMoments(string $value, string $bound): int
    {
        $timezone = $this->resolveTimezone();

        return Carbon::parse($value, $timezone)->getTimestamp() <=> Carbon::parse($bound, $timezone)->getTimestamp();
    }

    private function resolveTimezone(): string
    {
        $timezone = $this->timezone ?? config('app.timezone');

        return is_string($timezone) && $timezone !== '' ? $timezone : 'UTC';
    }

    private static function readableBound(?string $bound): ?string
    {
        if (is_null($bound) || is_null(self::datePrefixOf($bound))) {
            return null;
        }

        return $bound;
    }

    private static function hasTime(string $bound): bool
    {
        if (is_null(self::calendarDateOf($bound))) {
            return false;
        }

        return preg_match(self::MOMENT_PATTERN, $bound, $matches) === 1 && isset($matches[4]);
    }

    private static function datePrefixOf(string $value): ?string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $value, $matches) !== 1) {
            return null;
        }

        if (! checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])) {
            return null;
        }

        return $matches[0];
    }

    private static function calendarDateOf(string $value): ?string
    {
        if (preg_match(self::MOMENT_PATTERN, $value, $matches) !== 1) {
            return null;
        }

        if (! checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])) {
            return null;
        }

        if (isset($matches[4]) && ((int) $matches[4] > 23 || (int) $matches[5] > 59 || (int) ($matches[6] ?? 0) > 59)) {
            return null;
        }

        return sprintf('%s-%s-%s', $matches[1], $matches[2], $matches[3]);
    }
}
