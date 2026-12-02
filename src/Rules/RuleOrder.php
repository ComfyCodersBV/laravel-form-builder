<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder\Rules;

final class RuleOrder
{
    private const PRESENCE_RULES = [
        'filled',
        'nullable',
        'required',
        'sometimes',
    ];

    public static function presenceFirst(mixed $rules): mixed
    {
        if (! is_array($rules) || ! array_is_list($rules)) {
            return $rules;
        }

        $leading = array_filter($rules, fn (mixed $rule): bool => self::isLeading($rule));
        $presence = array_filter($rules, fn (mixed $rule): bool => self::isPresence($rule));

        return [
            ...array_values($leading),
            ...array_values($presence),
            ...array_values(array_diff_key($rules, $leading, $presence)),
        ];
    }

    private static function isLeading(mixed $rule): bool
    {
        if (! is_string($rule)) {
            return false;
        }

        return in_array($rule, ['bail', 'exclude'], true) || str_starts_with($rule, 'exclude_');
    }

    private static function isPresence(mixed $rule): bool
    {
        if (! is_string($rule)) {
            return false;
        }

        return in_array($rule, self::PRESENCE_RULES, true) || str_starts_with($rule, 'required_');
    }
}
