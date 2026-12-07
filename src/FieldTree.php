<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder;

use TranquilTools\FormBuilder\Fields\BaseField;
use TranquilTools\FormBuilder\Fields\Section;

final class FieldTree
{
    /**
     * @param  array<int, BaseField>  $fields
     * @return array<string, array<int, mixed>>
     */
    public static function rules(array $fields, string $scope = ''): array
    {
        $rules = [];

        foreach ($fields as $field) {
            $rules = array_merge($rules, $field->validationRules($scope));
        }

        return $rules;
    }

    /**
     * @param  array<int, BaseField>  $fields
     * @return list<BaseField>
     */
    public static function valueFields(array $fields): array
    {
        $flattened = [];

        foreach ($fields as $field) {
            $children = self::layoutChildren($field);

            if (! is_null($children)) {
                $flattened = [
                    ...$flattened,
                    ...self::valueFields($children),
                ];

                continue;
            }

            if (! $field->submitsValue()) {
                continue;
            }

            $flattened[] = $field;
        }

        return $flattened;
    }

    /**
     * @internal
     *
     * @return list<BaseField>|null
     */
    public static function layoutChildren(BaseField $field): ?array
    {
        if (! $field instanceof Section) {
            return null;
        }

        return $field->getFields();
    }
}
