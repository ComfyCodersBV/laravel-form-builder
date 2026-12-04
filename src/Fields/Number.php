<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder\Fields;

use TranquilTools\FormBuilder\Fields\Traits\HasTextfieldOptions;

class Number extends BaseField
{
    use HasTextfieldOptions;

    protected string $type = 'number';

    public function minValue(int|float $value): static
    {
        $this->attributes['min'] = $value;
        $this->addNumericRules();
        $this->rules[] = 'min:'.$value;

        return $this;
    }

    public function maxValue(int|float $value): static
    {
        $this->attributes['max'] = $value;
        $this->addNumericRules();
        $this->rules[] = 'max:'.$value;

        return $this;
    }

    protected function addNumericRules(): void
    {
        foreach (['nullable', 'numeric'] as $rule) {
            if (! in_array($rule, $this->rules, true)) {
                $this->rules[] = $rule;
            }
        }
    }

    public function step(int|float|string $step = 1): static
    {
        $this->attributes['step'] = $step;

        return $this;
    }

    public function stepper(bool $stepper = true): static
    {
        $this->attributes['stepper'] = $stepper;

        return $this;
    }

    public function unsigned(): static
    {
        $this->minValue(0);

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    protected function schemaAttributes(): array
    {
        $attributes = parent::schemaAttributes();
        $attributes['decrementLabel'] ??= trans('form-builder::fields.decrement');
        $attributes['incrementLabel'] ??= trans('form-builder::fields.increment');

        return $attributes;
    }
}
