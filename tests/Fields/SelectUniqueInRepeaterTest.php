<?php

declare(strict_types=1);

use TranquilTools\FormBuilder\Fields\Repeater;
use TranquilTools\FormBuilder\Fields\Select;

it('marks a select whose options are unique within its repeater', function () {
    $schema = Repeater::make('lines')
        ->fields([
            Select::make('product_id')
                ->options([
                    1 => 'Apple',
                    2 => 'Pear',
                ])
                ->uniqueInRepeater(),
        ])
        ->toSchema();

    expect($schema['fields'][0]['uniqueInRepeater'])->toBeTrue();
});

it('leaves the flag out of a select without it', function () {
    expect(Select::make('product_id')->toSchema())->not->toHaveKey('uniqueInRepeater')
        ->and(Select::make('product_id')->uniqueInRepeater()->uniqueInRepeater(false)->toSchema())->not->toHaveKey('uniqueInRepeater');
});

it('keeps the flag next to grouped and multiple options', function () {
    $schema = Select::make('tags')
        ->multiple()
        ->optionGroups([
            'Fruit' => [1 => 'Apple'],
        ])
        ->uniqueInRepeater()
        ->toSchema();

    expect($schema['uniqueInRepeater'])->toBeTrue()
        ->and($schema['multiple'])->toBeTrue()
        ->and($schema['options'])->toBe([
            ['id' => '1', 'name' => 'Apple', 'group' => 'Fruit'],
        ]);
});

it('adds no rules of its own', function () {
    $rules = Repeater::make('lines')
        ->fields([
            Select::make('product_id')->uniqueInRepeater(),
        ])
        ->nestedRules();

    expect($rules)->toBe([
        'lines.*.product_id' => [],
    ]);
});
