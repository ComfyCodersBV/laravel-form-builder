<?php

declare(strict_types=1);

use Illuminate\Support\Facades\App;
use TranquilTools\FormBuilder\Fields\BaseField;
use TranquilTools\FormBuilder\Fields\Number;
use TranquilTools\FormBuilder\Fields\Select;

function renderedSchemaJson(BaseField $field): string
{
    return json_encode($field->toSchema(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

it('renders the same schema as before on every render', function (Closure $make, string $expected) {
    $field = $make();

    expect(renderedSchemaJson($field))->toBe($expected)
        ->and(renderedSchemaJson($field))->toBe($expected);
})->with([
    'select' => [
        fn () => Select::make('country')->options([
            'nl' => 'NL',
            'be' => 'BE',
        ]),
        '{"condition":null,"default":null,"label":null,"name":"country","rules":[],"type":"select","options":{"nl":"NL","be":"BE"},"searchPlaceholder":"Search...","noResultsLabel":"No results","choosePlaceholder":"Choose an option","optionOrder":["nl","be"]}',
    ],
    'clearable select' => [
        fn () => Select::make('country')->clearable()->options(['nl' => 'NL'])->placeholder('Pick'),
        '{"condition":null,"default":null,"label":null,"name":"country","rules":[],"type":"select","clearable":true,"options":{"nl":"NL"},"placeholder":"Pick","clearLabel":"Clear field","searchPlaceholder":"Search...","noResultsLabel":"No results","choosePlaceholder":"Choose an option","optionOrder":["nl"]}',
    ],
    'select with explicit labels' => [
        fn () => Select::make('country')
            ->attributes([
                'noResultsLabel' => 'Nothing',
                'clearLabel' => 'Wipe',
            ])
            ->clearable()
            ->required(),
        '{"condition":null,"default":null,"label":null,"name":"country","rules":["required"],"type":"select","markRequired":true,"noResultsLabel":"Nothing","clearLabel":"Wipe","clearable":true,"searchPlaceholder":"Search...","choosePlaceholder":"Choose an option"}',
    ],
    'number' => [
        fn () => Number::make('amount')->step(5),
        '{"condition":null,"default":null,"label":null,"name":"amount","rules":[],"type":"number","step":5,"decrementLabel":"Decrease","incrementLabel":"Increase"}',
    ],
    'number with an explicit label' => [
        fn () => Number::make('amount')->attributes(['incrementLabel' => 'Up'])->minValue(1),
        '{"condition":null,"default":null,"label":null,"name":"amount","rules":["nullable","numeric","min:1"],"type":"number","incrementLabel":"Up","min":1,"decrementLabel":"Decrease"}',
    ],
]);

it('translates the select labels in the locale of each render', function () {
    $field = Select::make('country')->clearable();
    $field->toSchema();

    App::setLocale('nl');

    expect($field->toSchema())->toMatchArray([
        'clearLabel' => 'Veld leegmaken',
        'searchPlaceholder' => 'Zoeken...',
        'noResultsLabel' => 'Geen resultaten',
        'choosePlaceholder' => 'Kies een optie',
    ]);
});

it('drops the select clear label once the select is no longer clearable', function () {
    $field = Select::make('country')->clearable();
    $field->toSchema();

    expect($field->clearable(false)->toSchema())->not->toHaveKey('clearLabel');
});

it('translates the number stepper labels in the locale of each render', function () {
    $field = Number::make('amount');
    $field->toSchema();

    App::setLocale('nl');

    expect($field->toSchema())->toMatchArray([
        'decrementLabel' => 'Verlagen',
        'incrementLabel' => 'Verhogen',
    ]);
});
