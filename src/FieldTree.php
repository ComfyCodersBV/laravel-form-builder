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
            if ($field instanceof Section) {
                $flattened = [
                    ...$flattened,
                    ...self::valueFields($field->getFields()),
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
}
