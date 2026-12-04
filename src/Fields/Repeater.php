<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder\Fields;

use TranquilTools\FormBuilder\ConditionChain;
use TranquilTools\FormBuilder\FieldTree;

class Repeater extends BaseField
{
    protected string $type = 'repeater';

    /** @var list<BaseField> */
    protected array $subFields = [];

    public function __construct()
    {
        $this->rules([
            'array',
        ]);
    }

    /**
     * @param  list<BaseField>  $fields
     */
    public function fields(array $fields): static
    {
        $this->subFields = $fields;

        return $this;
    }

    /**
     * @return list<BaseField>
     */
    public function getFields(): array
    {
        return $this->subFields;
    }

    public function addActionLabel(string $label): static
    {
        $this->attributes['addActionLabel'] = $label;

        return $this;
    }

    public function itemLabel(string $label): static
    {
        $this->attributes['itemLabel'] = $label;

        return $this;
    }

    public function inline(bool $inline = true): static
    {
        $this->attributes['inline'] = $inline;

        return $this;
    }

    public function table(bool $table = true): static
    {
        $this->attributes['table'] = $table;

        return $this;
    }

    public function min(int $min): static
    {
        $this->attributes['min'] = $min;

        return $this;
    }

    public function max(int $max): static
    {
        $this->attributes['max'] = $max;

        return $this;
    }

    public function addable(bool $addable = true): static
    {
        $this->attributes['addable'] = $addable;

        return $this;
    }

    public function deletable(bool $deletable = true): static
    {
        $this->attributes['deletable'] = $deletable;

        return $this;
    }

    public function reorderable(bool $reorderable = true): static
    {
        $this->attributes['reorderable'] = $reorderable;

        return $this;
    }

    public function getRules(): array
    {
        return [
            ...parent::getRules(),
            ...$this->countRules(),
        ];
    }

    /**
     * @return list<string>
     */
    private function countRules(): array
    {
        $rules = [];

        if (isset($this->attributes['min'])) {
            $rules[] = 'min:'.$this->attributes['min'];
        }

        if (isset($this->attributes['max'])) {
            $rules[] = 'max:'.$this->attributes['max'];
        }

        return $rules;
    }

    public function toSchema(): array
    {
        ConditionChain::apply($this->subFields);

        return array_merge(parent::toSchema(), [
            'fields' => array_map(
                fn (BaseField $field): array => $field->toSchema(),
                $this->subFields,
            ),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function nestedRules(string $scope = ''): array
    {
        $name = $this->getName();

        if ($name === null || $name === '') {
            return [];
        }

        ConditionChain::apply($this->subFields);

        $rules = [];

        foreach (FieldTree::rules($this->subFields, "{$scope}{$name}.*.") as $ruleName => $subRules) {
            $rules["{$name}.*.{$ruleName}"] = $subRules;
        }

        return $rules;
    }

    public function prepareForValidation(mixed $value): mixed
    {
        return $this->mapRows($value, fn (BaseField $field, mixed $fieldValue): mixed => $field->prepareForValidation($fieldValue));
    }

    public function normalizeValue(mixed $value): mixed
    {
        return $this->mapRows($value, fn (BaseField $field, mixed $fieldValue): mixed => $field->normalizeValue($fieldValue));
    }

    /**
     * @param  callable(BaseField, mixed): mixed  $map
     */
    private function mapRows(mixed $value, callable $map): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $fields = FieldTree::valueFields($this->subFields);

        return array_map(fn (mixed $row): mixed => $this->mapRow($row, $fields, $map), $value);
    }

    /**
     * @param  list<BaseField>  $fields
     * @param  callable(BaseField, mixed): mixed  $map
     */
    private function mapRow(mixed $row, array $fields, callable $map): mixed
    {
        if (! is_array($row)) {
            return $row;
        }

        foreach ($fields as $field) {
            $subName = $field->getName();

            if (is_null($subName) || $subName === '' || ! array_key_exists($subName, $row)) {
                continue;
            }

            $row[$subName] = $map($field, $row[$subName]);
        }

        return $row;
    }
}
