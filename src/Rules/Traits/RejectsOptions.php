<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder\Rules\Traits;

use Closure;

/**
 * @internal
 */
trait RejectsOptions
{
    /**
     * @param  Closure(mixed): bool  $isRejected
     */
    protected function failOnRejectedOption(mixed $value, Closure $isRejected, Closure $fail): void
    {
        $values = is_array($value) ? $value : [$value];

        foreach ($values as $entry) {
            if ($isRejected($entry)) {
                $fail('validation.in')->translate();

                return;
            }
        }
    }
}
