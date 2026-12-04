<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder\Fields;

class Time extends BaseField
{
    protected string $type = 'time';

    protected array $rules = [
        'date_format:H:i',
    ];

    public function step(int $minutes): static
    {
        $this->attributes['step'] = max(1, min($minutes, 720));

        return $this;
    }

    public function min(string $time): static
    {
        $this->replaceBoundRule('min', 'after_or_equal:', $time);

        return $this;
    }

    public function max(string $time): static
    {
        $this->replaceBoundRule('max', 'before_or_equal:', $time);

        return $this;
    }

    public function clearable(bool $clearable = true): static
    {
        $this->attributes['clearable'] = $clearable;

        return $this;
    }

    public function getRules(): array
    {
        $rules = parent::getRules();

        if (in_array('required', $rules, true) || in_array('nullable', $rules, true)) {
            return $rules;
        }

        return [
            'nullable',
            ...$rules,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function schemaAttributes(): array
    {
        $attributes = parent::schemaAttributes();
        $attributes['step'] ??= 15;
        $attributes['clearable'] ??= ! in_array('required', $this->getRules(), true);
        $attributes['clearLabel'] ??= trans('form-builder::fields.clear');

        return $attributes;
    }

    private function replaceBoundRule(string $attribute, string $prefix, string $time): void
    {
        $previousRule = isset($this->attributes[$attribute]) ? $prefix.$this->attributes[$attribute] : null;
        $index = is_null($previousRule) ? false : array_search($previousRule, $this->rules, true);

        $this->attributes[$attribute] = $time;

        if ($index === false) {
            $this->rules[] = $prefix.$time;

            return;
        }

        $this->rules[$index] = $prefix.$time;
    }
}
