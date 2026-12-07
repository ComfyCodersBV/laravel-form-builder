<?php

declare(strict_types=1);

use Illuminate\Support\Facades\App;
use TranquilTools\FormBuilder\Fields\BaseField;
use TranquilTools\FormBuilder\Fields\Button;
use TranquilTools\FormBuilder\Fields\Date;
use TranquilTools\FormBuilder\Fields\DateTime;
use TranquilTools\FormBuilder\Fields\DeleteButton;
use TranquilTools\FormBuilder\Fields\Number;
use TranquilTools\FormBuilder\Fields\Select;
use TranquilTools\FormBuilder\Fields\Submit;
use TranquilTools\FormBuilder\Fields\Time;

function schemaDefaultsRenderedJson(BaseField $field): string
{
    return json_encode($field->toSchema(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

it('renders the same schema as before on every render', function (Closure $make, string $expected) {
    $field = $make();

    expect(schemaDefaultsRenderedJson($field))->toBe($expected)
        ->and(schemaDefaultsRenderedJson($field))->toBe($expected);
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
    'date' => [
        fn () => Date::make('day'),
        '{"condition":null,"default":null,"label":null,"name":"day","rules":[],"type":"date"}',
    ],
    'touch date' => [
        fn () => Date::make('day')->touchPicker(),
        '{"condition":null,"default":null,"label":null,"name":"day","rules":[],"type":"date","touch":true,"clearable":true}',
    ],
    'required touch date' => [
        fn () => Date::make('day')->touchPicker()->required(),
        '{"condition":null,"default":null,"label":null,"name":"day","rules":["required"],"type":"date","markRequired":true,"touch":true,"clearable":false}',
    ],
    'touch date with explicit clearable' => [
        fn () => Date::make('day')->clearable(false)->touchPicker(),
        '{"condition":null,"default":null,"label":null,"name":"day","rules":[],"type":"date","clearable":false,"touch":true}',
    ],
    'touch date time' => [
        fn () => DateTime::make('at')->touchPicker()->format('d-m-Y H:i'),
        '{"condition":null,"default":null,"label":null,"name":"at","rules":[],"type":"date","enableTime":true,"touch":true,"format":"d-m-Y H:i","clearable":true}',
    ],
    'time' => [
        fn () => Time::make('at'),
        '{"condition":null,"default":null,"label":null,"name":"at","rules":["nullable","date_format:H:i"],"type":"time","step":15,"clearable":true,"clearLabel":"Clear field"}',
    ],
    'required time with a step' => [
        fn () => Time::make('at')->step(30)->required(),
        '{"condition":null,"default":null,"label":null,"name":"at","rules":["required","date_format:H:i"],"type":"time","markRequired":true,"step":30,"clearable":false,"clearLabel":"Clear field"}',
    ],
    'time with explicit values' => [
        fn () => Time::make('at')->clearable(false)->attributes(['clearLabel' => 'Wipe'])->min('08:00'),
        '{"condition":null,"default":null,"label":null,"name":"at","rules":["nullable","date_format:H:i","after_or_equal:08:00"],"type":"time","clearable":false,"clearLabel":"Wipe","min":"08:00","step":15}',
    ],
    'button with a confirmation' => [
        fn () => Button::make('go')->label('Go')->confirmTitle('Sure?'),
        '{"condition":null,"default":null,"label":"Go","name":"go","rules":[],"type":"button","cancelLabel":"Cancel","confirmTitle":"Sure?"}',
    ],
    'button with an explicit cancel label' => [
        fn () => Button::make('go')->label('Go')->confirmMessage('No undo')->cancelLabel('Back')->variant('danger'),
        '{"condition":null,"default":null,"label":"Go","name":"go","rules":[],"type":"button","cancelLabel":"Back","confirmMessage":"No undo","variant":"danger"}',
    ],
    'submit' => [
        fn () => Submit::make(),
        '{"condition":null,"default":null,"label":"Save","name":null,"rules":[],"type":"submit"}',
    ],
    'submit with a label' => [
        fn () => Submit::make('save')->label('Store'),
        '{"condition":null,"default":null,"label":"Store","name":"save","rules":[],"type":"submit"}',
    ],
    'delete button' => [
        fn () => DeleteButton::make('remove')->deleteUrl('/items/1'),
        '{"condition":null,"default":null,"label":"Delete","name":"remove","rules":[],"type":"delete","cancelLabel":"Cancel","confirmTitle":"Are you sure?","confirmMessage":"This action cannot be undone. This will permanently delete this record.","deleteUrl":"/items/1"}',
    ],
    'delete button with explicit labels' => [
        fn () => DeleteButton::make('remove')
            ->label('Drop')
            ->confirmTitle('Drop it?')
            ->confirmMessage('Gone')
            ->cancelLabel('Keep')
            ->deleteUrl('/items/1'),
        '{"condition":null,"default":null,"label":"Drop","name":"remove","rules":[],"type":"delete","cancelLabel":"Keep","confirmTitle":"Drop it?","confirmMessage":"Gone","deleteUrl":"/items/1"}',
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

it('stops offering to clear a touch date once it is required after a render', function () {
    $field = Date::make('day')->touchPicker();
    $field->toSchema();

    expect($field->required()->toSchema()['clearable'])->toBeFalse();
});

it('stops offering to clear a time once it is required after a render', function () {
    $field = Time::make('at');
    $field->toSchema();

    expect($field->required()->toSchema()['clearable'])->toBeFalse();
});

it('translates the time clear label in the locale of each render', function () {
    $field = Time::make('at');
    $field->toSchema();

    App::setLocale('nl');

    expect($field->toSchema()['clearLabel'])->toBe('Veld leegmaken');
});

it('translates the button cancel label in the locale of each render', function () {
    $field = Button::make('go')->confirmTitle('Sure?');
    $field->toSchema();

    App::setLocale('nl');

    expect($field->toSchema()['cancelLabel'])->toBe('Annuleren');
});

it('translates the submit label in the locale of each render', function () {
    $field = Submit::make();
    $field->toSchema();

    App::setLocale('nl');

    expect($field->toSchema()['label'])->toBe('Opslaan');
});

it('translates the delete button labels in the locale of each render', function () {
    $field = DeleteButton::make('remove');
    $field->toSchema();

    App::setLocale('nl');

    expect($field->toSchema())->toMatchArray([
        'label' => 'Verwijderen',
        'cancelLabel' => 'Annuleren',
        'confirmTitle' => 'Weet je het zeker?',
        'confirmMessage' => 'Deze actie kan niet ongedaan worden gemaakt. Dit record wordt permanent verwijderd.',
    ]);
});
