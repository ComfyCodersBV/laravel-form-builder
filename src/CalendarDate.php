<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder;

use DateTimeInterface;

/**
 * @internal
 */
final class CalendarDate
{
    private const PREFIX_PATTERN = '/^(\d{4})-(\d{2})-(\d{2})/';

    public static function prefixOf(mixed $value, bool $mustExist = true): ?string
    {
        if (! is_string($value) || preg_match(self::PREFIX_PATTERN, $value, $matches) !== 1) {
            return null;
        }

        if ($mustExist && ! checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])) {
            return null;
        }

        return $matches[0];
    }

    public static function fromDateOrPrefix(mixed $value, bool $mustExist = true): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return self::prefixOf($value, $mustExist);
    }
}
