<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder;

use TranquilTools\FormBuilder\Fields\BaseField;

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
}
