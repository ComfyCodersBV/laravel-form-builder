<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use TranquilTools\FormBuilder\Fields\Number;

it('renders the number type', function () {
    expect(Number::make('age')->toSchema()['type'])->toBe('number');
});

it('adds a min attribute and rule via minValue', function () {
    $schema = Number::make('age')->minValue(18)->toSchema();

    expect($schema['min'])->toBe(18)
        ->and($schema['rules'])->toBe(['nullable', 'numeric', 'min:18']);
});

it('adds a max attribute and rule via maxValue', function () {
    $schema = Number::make('age')->maxValue(99)->toSchema();

    expect($schema['max'])->toBe(99)
        ->and($schema['rules'])->toBe(['nullable', 'numeric', 'max:99']);
});

it('stores a step attribute', function () {
    expect(Number::make('price')->step(0.01)->toSchema()['step'])->toBe(0.01);
});

it('constrains to positive numbers via unsigned', function () {
    $schema = Number::make('quantity')->unsigned()->toSchema();

    expect($schema['min'])->toBe(0)
        ->and($schema['rules'])->toBe(['nullable', 'numeric', 'min:0']);
});

it('adds a stepper attribute', function () {
    expect(Number::make('quantity')->stepper()->toSchema()['stepper'])->toBeTrue();
});

it('defaults stepper button labels to translated text', function () {
    $schema = Number::make('quantity')->toSchema();

    expect($schema['decrementLabel'])->toBe('Decrease')
        ->and($schema['incrementLabel'])->toBe('Increase');
});

it('keeps explicit stepper label overrides', function () {
    $schema = Number::make('quantity')
        ->attributes([
            'decrementLabel' => 'Minder',
            'incrementLabel' => 'Meer',
        ])
        ->toSchema();

    expect($schema['decrementLabel'])->toBe('Minder')
        ->and($schema['incrementLabel'])->toBe('Meer');
});

it('adds the numeric rules once for a range', function () {
    expect(Number::make('age')->minValue(0)->maxValue(150)->getRules())
        ->toBe(['nullable', 'numeric', 'min:0', 'max:150']);
});

it('compares a bounded value as a number, not as text', function (mixed $value, bool $passes) {
    $rules = Number::make('age')->minValue(0)->maxValue(150)->getRules();

    expect(Validator::make(['age' => $value], ['age' => $rules])->passes())->toBe($passes);
})->with([
    'above the maximum as text' => ['200', false],
    'above the maximum' => [200, false],
    'below the minimum' => [-1, false],
    'not a number' => ['abc', false],
    'within the range' => ['42', true],
    'empty' => [null, true],
]);

it('still requires a bounded required field', function () {
    $rules = Number::make('age')->required()->maxValue(150)->getRules();

    expect(Validator::make(['age' => null], ['age' => $rules])->passes())->toBeFalse();
});

it('keeps a numeric rule of its own once', function () {
    expect(array_values(Number::make('age')->rules('numeric')->maxValue(150)->rules('numeric')->getRules()))
        ->toBe(['numeric', 'nullable', 'max:150']);
});
