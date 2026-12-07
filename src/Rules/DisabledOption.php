<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use JsonSerializable;
use TranquilTools\FormBuilder\Rules\Traits\RejectsOptions;

class DisabledOption implements JsonSerializable, ValidationRule
{
    use RejectsOptions;

    /**
     * @param  list<string>  $disabledValues
     */
    public function __construct(
        protected array $disabledValues,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $this->failOnRejectedOption(
            $value,
            fn (mixed $entry): bool => is_scalar($entry) && in_array((string) $entry, $this->disabledValues, true),
            $fail,
        );
    }

    /**
     * @return array{disabledValues: list<string>}
     */
    public function jsonSerialize(): array
    {
        return [
            'disabledValues' => $this->disabledValues,
        ];
    }
}
