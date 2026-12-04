<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use TranquilTools\FormBuilder\AbstractForm;
use TranquilTools\FormBuilder\Fields\DateTime;
use TranquilTools\FormBuilder\Fields\Display;
use TranquilTools\FormBuilder\Fields\File;
use TranquilTools\FormBuilder\Fields\Money;
use TranquilTools\FormBuilder\Fields\Number;
use TranquilTools\FormBuilder\Fields\Repeater;
use TranquilTools\FormBuilder\Fields\Section;
use TranquilTools\FormBuilder\Fields\Tags;
use TranquilTools\FormBuilder\Fields\Text;
use TranquilTools\FormBuilder\Fields\Translatable;
use TranquilTools\FormBuilder\FormConfig;

it('serializes its sub-fields into the schema', function () {
    $schema = Repeater::make('ingredients')
        ->addActionLabel('Add ingredient')
        ->fields([
            Number::make('amount'),
            Text::make('name'),
        ])
        ->toSchema();

    expect($schema['type'])->toBe('repeater')
        ->and($schema['name'])->toBe('ingredients')
        ->and($schema['addActionLabel'])->toBe('Add ingredient')
        ->and($schema['fields'])->toHaveCount(2)
        ->and($schema['fields'][0]['name'])->toBe('amount')
        ->and($schema['fields'][0]['type'])->toBe('number')
        ->and($schema['fields'][1]['name'])->toBe('name');
});

it('sends the table view and the column widths of its sub-fields', function () {
    $schema = Repeater::make('barrels')
        ->table()
        ->fields([
            Text::make('number')->columnWidth('8rem'),
            Text::make('remark'),
        ])
        ->toSchema();

    expect($schema['table'])->toBeTrue()
        ->and($schema['fields'][0]['columnWidth'])->toBe('8rem')
        ->and($schema['fields'][1])->not->toHaveKey('columnWidth')
        ->and(Repeater::make('barrels')->toSchema())->not->toHaveKey('table');
});

it('refuses a column width that is not a CSS length', function (string $width) {
    Text::make('number')->columnWidth($width);
})->with([
    '8',
    'wide',
    '8rem; color: red',
    "8rem\n",
])->throws(InvalidArgumentException::class);

it('expands sub-field rules into dotted wildcard rules', function () {
    $nested = Repeater::make('ingredients')
        ->fields([
            Number::make('amount')->rules(['nullable', 'numeric']),
            Text::make('name')->rules(['required', 'string']),
            Text::make('note'),
        ])
        ->nestedRules();

    expect($nested)->toBe([
        'ingredients.*.amount' => ['nullable', 'numeric'],
        'ingredients.*.name' => ['required', 'string'],
        'ingredients.*.note' => [],
    ]);
});

it('merges nested repeater rules into the form rules', function () {
    $form = new class extends AbstractForm
    {
        public function fields(): array
        {
            return [
                Text::make('title')->rules(['required', 'string']),
                Repeater::make('steps')->fields([
                    Text::make('text')->rules(['required', 'string']),
                ]),
            ];
        }
    };

    expect($form::rules())->toBe([
        'title' => ['required', 'string'],
        'steps' => ['array'],
        'steps.*.text' => ['required', 'string'],
    ]);
});

it('prefixes the nested rules of its sub-fields', function () {
    $nested = Repeater::make('steps')
        ->fields([
            Translatable::make('title')->locales(['en', 'nl'])->required(),
        ])
        ->nestedRules();

    expect($nested)->toBe([
        'steps.*.title' => ['required', 'array'],
        'steps.*.title.en' => ['required'],
        'steps.*.title.nl' => ['nullable'],
    ]);
});

it('prepares each row for validation and leaves other values alone', function () {
    $repeater = Repeater::make('rows')->fields([
        Tags::make('labels'),
        Text::make('note'),
    ]);

    expect($repeater->prepareForValidation([['labels' => 'a, b', 'note' => ' x '], 'not a row']))
        ->toBe([['labels' => ['a', 'b'], 'note' => ' x '], 'not a row'])
        ->and($repeater->prepareForValidation('not rows'))->toBe('not rows');
});

it('lets an optional file in a row stay empty', function () {
    $form = FormConfig::make([
        Repeater::make('rows')->fields([
            Text::make('name')->rules(['required', 'string']),
            File::make('photo')->accept('image/png'),
        ]),
    ]);

    $validated = $form->validate(Request::create('/', 'POST', [
        'rows' => [
            ['name' => 'Jane', 'photo' => null],
        ],
    ]));

    expect($form->getRules()['rows.*.photo'])->toBe(['nullable', 'mimetypes:image/png'])
        ->and($validated)->toBe(['rows' => [['name' => 'Jane', 'photo' => null]]]);
});

it('keeps a sub-field without rules in the validated rows', function () {
    $form = FormConfig::make([
        Repeater::make('rows')->fields([
            Text::make('name')->rules(['required', 'string']),
            Text::make('note'),
            Display::make('intro'),
        ]),
    ]);

    expect($form->getRules())->toBe([
        'rows' => ['array'],
        'rows.*.name' => ['required', 'string'],
        'rows.*.note' => [],
    ])
        ->and($form->validate(Request::create('/', 'POST', [
            'rows' => [
                ['name' => 'Jane', 'note' => 'Window seat'],
            ],
        ])))->toBe(['rows' => [['name' => 'Jane', 'note' => 'Window seat']]]);
});

it('validates the fields of a section inside a row', function () {
    $form = FormConfig::make([
        Repeater::make('rows')->fields([
            Section::make()->title('Contact')->fields([
                Text::make('channel')->rules(['required', 'string']),
                Text::make('phone')->required()->if('channel', 'phone'),
            ]),
        ]),
    ]);

    expect($form->getRules())->toBe([
        'rows' => ['array'],
        'rows.*.channel' => ['required', 'string'],
        'rows.*.phone' => ['exclude_unless:rows.*.channel,phone', 'required'],
    ])
        ->and($form->validate(Request::create('/', 'POST', [
            'rows' => [
                ['channel' => 'mail', 'phone' => ''],
                ['channel' => 'phone', 'phone' => '0612345678'],
            ],
        ])))->toBe(['rows' => [['channel' => 'mail'], ['channel' => 'phone', 'phone' => '0612345678']]])
        ->and(fn () => $form->validate(Request::create('/', 'POST', ['rows' => [['channel' => 'phone']]])))
        ->toThrow(ValidationException::class);
});

it('prepares and normalizes the fields of each row', function () {
    config()->set('app.timezone', 'UTC');

    $form = FormConfig::make([
        Repeater::make('rows')->fields([
            Section::make()->fields([
                Tags::make('labels'),
            ]),
            DateTime::make('starts_at')->timezone('Europe/Amsterdam'),
            Money::make('price'),
            Text::make('note'),
        ]),
    ]);

    $validated = $form->validate(Request::create('/', 'POST', [
        'rows' => [
            ['labels' => 'a, b', 'starts_at' => '2026-07-01T12:00:00+02:00', 'price' => '1250', 'note' => 'x'],
            ['labels' => '', 'starts_at' => null, 'price' => '', 'note' => null],
        ],
    ]));

    expect($validated['rows'][0])->toBe(['labels' => ['a', 'b'], 'starts_at' => '2026-07-01 10:00:00', 'price' => 1250, 'note' => 'x'])
        ->and($validated['rows'][1])->toBe(['labels' => [], 'starts_at' => null, 'price' => null, 'note' => null]);
});

it('normalizes rows and leaves other values alone', function () {
    $repeater = Repeater::make('rows')->fields([
        Money::make('price'),
    ]);

    expect($repeater->normalizeValue([['price' => '1250'], ['other' => 'x'], 'not a row']))
        ->toBe([['price' => 1250], ['other' => 'x'], 'not a row'])
        ->and($repeater->normalizeValue(null))->toBeNull();
});

it('validates and normalizes a section inside a section in a row', function () {
    $form = FormConfig::make([
        Repeater::make('rows')->fields([
            Section::make()->fields([
                Section::make()->fields([
                    Money::make('price')->required(),
                    Tags::make('labels'),
                ]),
            ]),
        ]),
    ]);

    $rules = $form->getRules();

    expect($rules['rows.*.price'])->toBe(['required', 'integer'])
        ->and($rules['rows.*.labels'])->toBe(['nullable', 'array'])
        ->and($form->validate(Request::create('/', 'POST', ['rows' => [['price' => '1250', 'labels' => 'a, b']]])))
        ->toBe(['rows' => [['price' => 1250, 'labels' => ['a', 'b']]]]);
});

it('validates and normalizes a repeater inside a row', function () {
    $form = FormConfig::make([
        Repeater::make('rows')->fields([
            Text::make('name')->required(),
            Repeater::make('inner')->fields([
                Money::make('p')->required(),
            ]),
        ]),
    ]);

    expect($form->getRules())->toBe([
        'rows' => ['array'],
        'rows.*.name' => ['required'],
        'rows.*.inner' => ['array'],
        'rows.*.inner.*.p' => ['required', 'integer'],
    ])
        ->and($form->validate(Request::create('/', 'POST', ['rows' => [['name' => 'A', 'inner' => [['p' => '5'], ['p' => 7]]]]])))
        ->toBe(['rows' => [['name' => 'A', 'inner' => [['p' => 5], ['p' => 7]]]]]);
});

it('validates the minimum and maximum number of rows', function () {
    $repeater = Repeater::make('rows')->min(1)->max(3)->fields([
        Text::make('name'),
    ]);
    $form = FormConfig::make([$repeater]);

    expect($form->getRules()['rows'])->toBe(['array', 'min:1', 'max:3'])
        ->and($repeater->toSchema()['rules'])->toBe(['array', 'min:1', 'max:3'])
        ->and($repeater->toSchema()['min'])->toBe(1)
        ->and(Repeater::make('rows')->getRules())->toBe(['array'])
        ->and(Repeater::make('rows')->required()->max(2)->getRules())->toBe(['array', 'required', 'max:2'])
        ->and(fn () => $form->validate(Request::create('/', 'POST', ['rows' => []])))->toThrow(ValidationException::class)
        ->and(fn () => $form->validate(Request::create('/', 'POST', ['rows' => array_fill(0, 4, ['name' => 'a'])])))->toThrow(ValidationException::class)
        ->and($form->validate(Request::create('/', 'POST', ['rows' => [['name' => 'a']]])))->toBe(['rows' => [['name' => 'a']]]);
});

it('replaces the minimum and maximum when they are set again', function () {
    expect(Repeater::make('rows')->min(1)->min(2)->max(5)->max(4)->getRules())->toBe(['array', 'min:2', 'max:4']);
});

it('names the sub-fields of each row after their labels', function () {
    $form = FormConfig::make([
        Repeater::make('rows')->label('Rows')->fields([
            Text::make('name')->label('Name')->required(),
            Section::make()->fields([
                Tags::make('labels')->label('Labels'),
            ]),
            Repeater::make('inner')->fields([
                Text::make('p')->label('Part'),
            ]),
            Text::make('note'),
        ]),
    ])->labelsAsAttributes();

    expect($form->getAttributes())->toBe([
        'rows' => 'Rows',
        'rows.*.name' => 'Name',
        'rows.*.labels' => 'Labels',
        'rows.*.labels.*' => 'Labels',
        'rows.*.inner.*.p' => 'Part',
    ]);

    try {
        $form->validate(Request::create('/', 'POST', ['rows' => [['name' => '']]]));
        $this->fail('The empty name should not pass.');
    } catch (ValidationException $exception) {
        expect($exception->errors()['rows.0.name'][0])->toBe('The Name field is required.');
    }
});

it('names the sub-fields of a row only with labels as attributes', function () {
    $form = FormConfig::make([
        Repeater::make('rows')->fields([
            Text::make('name')->label('Name'),
            Tags::make('labels')->label('Labels'),
        ]),
    ]);

    expect($form->getAttributes())->toBe([
        'rows.*.labels.*' => 'Labels',
    ]);
});
