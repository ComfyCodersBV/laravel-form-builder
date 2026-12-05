<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use JsonSerializable;

class DateBounds implements DataAwareRule, JsonSerializable, ValidationRule
{
    private const MOMENT_PATTERN = '/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2})(?:\.\d{1,9})?)?(?:Z|[+-](?:0\d|1[0-4]):?[0-5]\d)?)?\z/';

    protected ?string $min;

    protected ?string $max;

    /** @var array<string, mixed> */
    protected array $data = [];

    public function __construct(
        ?string $min = null,
        ?string $max = null,
        protected bool $withTime = false,
        protected ?string $timezone = null,
        protected ?string $minFrom = null,
        protected ?string $maxFrom = null,
        protected ?string $name = null,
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

    public function getMinFrom(): ?string
    {
        return $this->minFrom;
    }

    public function getMaxFrom(): ?string
    {
        return $this->maxFrom;
    }

    public function isEmpty(): bool
    {
        return is_null($this->min) && is_null($this->max) && is_null($this->minFrom) && is_null($this->maxFrom);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $values = is_array($value) ? array_values($value) : [$value];
        $min = $this->laterBound($this->min, $this->linkedDate($attribute, $this->minFrom));
        $max = $this->earlierBound($this->max, $this->linkedDate($attribute, $this->maxFrom));

        foreach ($values as $item) {
            if (is_null($item) || $item === '') {
                continue;
            }

            if (! is_string($item) || is_null(self::calendarDateOf($item))) {
                $fail('validation.date')->translate();

                return;
            }

            if (! is_null($min) && $this->compare($item, $min) < 0) {
                $fail('form-builder::validation.date-min')->translate([
                    'date' => $min,
                ]);

                return;
            }

            if (! is_null($max) && $this->compare($item, $max) > 0) {
                $fail('form-builder::validation.date-max')->translate([
                    'date' => $max,
                ]);

                return;
            }
        }
    }

    public function jsonSerialize(): string
    {
        return 'date_bounds';
    }

    private function linkedDate(string $attribute, ?string $field): ?string
    {
        if (is_null($field)) {
            return null;
        }

        $name = $this->name ?? '';
        $prefix = $name !== '' && Str::endsWith($attribute, '.'.$name)
            ? Str::beforeLast($attribute, $name)
            : '';

        $value = data_get($this->data, $prefix.$field);

        return is_string($value) ? self::calendarDateOf($value) : null;
    }

    private function laterBound(?string $bound, ?string $linked): ?string
    {
        if (is_null($linked) || (! is_null($bound) && self::datePrefixOf($bound) >= $linked)) {
            return $bound;
        }

        return $linked;
    }

    private function earlierBound(?string $bound, ?string $linked): ?string
    {
        if (is_null($linked) || (! is_null($bound) && self::datePrefixOf($bound) <= $linked)) {
            return $bound;
        }

        return $linked;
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
