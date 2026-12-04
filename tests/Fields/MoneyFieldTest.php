<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use TranquilTools\FormBuilder\Fields\Money;
use TranquilTools\FormBuilder\FormConfig;

it('describes the currency, its decimals and the locale', function () {
    $schema = Money::make('amount_cents')->currency('usd')->locale('en-US')->toSchema();

    expect($schema['type'])->toBe('money')
        ->and($schema['currency'])->toBe('USD')
        ->and($schema['decimals'])->toBe(2)
        ->and($schema['locale'])->toBe('en-US');
});

it('falls back to the configured currency', function () {
    config()->set('form-builder.money.currency', 'gbp');

    expect(Money::make('amount_cents')->toSchema()['currency'])->toBe('GBP')
        ->and(Money::make('amount_cents')->toSchema())->not->toHaveKey('locale');
});

it('derives the decimals from the currency', function () {
    expect(Money::make('a')->currency('JPY')->getDecimals())->toBe(0)
        ->and(Money::make('a')->currency('KWD')->getDecimals())->toBe(3)
        ->and(Money::make('a')->currency('EUR')->decimals(4)->getDecimals())->toBe(4);
});

it('validates whole minor units and is nullable unless required', function () {
    expect(Money::make('amount_cents')->getRules())->toBe(['nullable', 'integer'])
        ->and(Money::make('amount_cents')->required()->getRules())->toBe(['required', 'integer']);
});

it('takes its bounds in major units and validates them in minor units', function () {
    $field = Money::make('amount_cents')->minValue(0.5)->maxValue(1000);

    $passes = fn (Money $money, mixed $value): bool => Validator::make(['a' => $value], ['a' => $money->getRules()])->passes();

    expect($field->toSchema()['min'])->toBe(50)
        ->and($field->toSchema()['max'])->toBe(100000)
        ->and($passes($field, 50))->toBeTrue()
        ->and($passes($field, '100000'))->toBeTrue()
        ->and($passes($field, 49))->toBeFalse()
        ->and($passes($field, 100001))->toBeFalse()
        ->and($passes(Money::make('a')->unsigned(), -1))->toBeFalse()
        ->and($passes(Money::make('a')->unsigned(), null))->toBeTrue();
});

it('names its bounds in major units with the currency', function (string $locale, int $value, string $expected) {
    app()->setLocale($locale);

    $field = Money::make('price_cents')->label('Price')->minValue(0.5)->maxValue(1000);

    try {
        FormConfig::make([$field])->validate(Request::create('/', 'POST', ['price_cents' => $value]));
    } catch (ValidationException $e) {
        expect(preg_replace('/\s/u', ' ', $e->errors()['price_cents'][0]))->toContain($expected)
            ->and($e->errors()['price_cents'][0])->toContain('€')
            ->and($e->errors()['price_cents'][0])->not->toContain('100000');

        return;
    }

    $this->fail('The amount should have been rejected.');
})->with([
    ['en', 100001, 'must not be greater than'],
    ['en', 100001, '1,000.00'],
    ['en', 49, '0.50'],
    ['nl', 100001, 'mag niet groter zijn dan'],
    ['nl', 100001, '1.000,00'],
    ['nl', 49, '0,50'],
]);

it('formats the bound in the currency of the field', function () {
    $rule = Money::make('a')->currency('JPY')->locale('en')->maxValue(5000)->boundsRule();

    expect($rule->format(5000))->toContain('5,000')
        ->and($rule->format(5000))->not->toContain('.00');
});

it('converts between major and minor units', function () {
    $field = Money::make('amount_cents');

    expect($field->toMinorUnits('12.34'))->toBe(1234)
        ->and($field->toMinorUnits(0.1 + 0.2))->toBe(30)
        ->and($field->toMajorUnits(1250))->toBe(12.5)
        ->and($field->toMajorUnits(null))->toBeNull();
});

it('hands back an integer or null after validation', function () {
    $form = FormConfig::make([Money::make('amount_cents'), Money::make('fee_cents')]);

    $validated = $form->validate(Request::create('/', 'POST', ['amount_cents' => '1250', 'fee_cents' => null]));

    expect($validated)->toBe(['amount_cents' => 1250, 'fee_cents' => null]);
});

it('rejects a decimal amount', function () {
    FormConfig::make([Money::make('amount_cents')])
        ->validate(Request::create('/', 'POST', ['amount_cents' => '12.50']));
})->throws(ValidationException::class);

it('converts its bounds with the decimals that apply when the rule is built', function () {
    $passes = fn (Money $money, mixed $value): bool => Validator::make(['a' => $value], ['a' => $money->getRules()])->passes();

    $yen = Money::make('a')->maxValue(5)->currency('JPY');
    $dinar = Money::make('a')->minValue(1.5)->decimals(3);

    expect($yen->toSchema()['max'])->toBe(5)
        ->and($passes($yen, 5))->toBeTrue()
        ->and($passes($yen, 6))->toBeFalse()
        ->and($dinar->toSchema()['min'])->toBe(1500)
        ->and($passes($dinar, 1500))->toBeTrue()
        ->and($passes($dinar, 1499))->toBeFalse()
        ->and(Money::make('a')->unsigned()->currency('JPY')->toSchema()['min'])->toBe(0);
});

it('checks the bounds of every amount the integer rule accepts', function (mixed $value) {
    $passes = Validator::make(['a' => $value], ['a' => Money::make('a')->maxValue(1000)->getRules()])->passes();

    expect($passes)->toBeFalse();
})->with([
    'trailing newline' => "100001\n",
    'leading space' => ' 100001',
    'trailing space' => '100001 ',
    'plus sign' => '+100001',
    'whole float' => 100001.0,
]);

it('checks the bounds of a boolean the integer rule reads as one', function () {
    $passes = Validator::make(['a' => true], ['a' => Money::make('a')->minValue(0.05)->getRules()])->passes();

    expect($passes)->toBeFalse();
});

it('falls back to plain formatting for a locale the formatter refuses', function (string $locale) {
    $rule = Money::make('a')->locale($locale)->maxValue(1000)->boundsRule();

    expect($rule->format(100000))->toBe('€1,000.00');
})->with([
    'unknown' => 'xx',
    'garbage' => 'garbage!!',
    'too long' => str_repeat('a', 200),
]);

it('rejects an amount out of bounds for a locale the formatter refuses', function () {
    $passes = Validator::make(['a' => 100001], ['a' => Money::make('a')->locale('xx')->maxValue(1000)->getRules()])->passes();

    expect($passes)->toBeFalse();
});

it('keeps bounds a subclass sets in minor units', function () {
    $field = new class extends Money
    {
        public function maxInCents(int $cents): static
        {
            $this->max = $cents;

            return $this;
        }
    };

    $field->maxInCents(500);

    expect($field->toSchema()['max'])->toBe(500)
        ->and(Validator::make(['a' => 501], ['a' => $field->getRules()])->passes())->toBeFalse();
});

it('never loosens a bound when it converts to minor units', function (Money $field, string $bound, int $expected, int $allowed, int $rejected) {
    $passes = fn (mixed $value): bool => Validator::make(['a' => $value], ['a' => $field->getRules()])->passes();

    expect($field->toSchema()[$bound])->toBe($expected)
        ->and($passes($allowed))->toBeTrue()
        ->and($passes($rejected))->toBeFalse();
})->with([
    'max between cents' => [fn () => Money::make('a')->maxValue(1.005), 'max', 100, 100, 101],
    'max between yen' => [fn () => Money::make('a')->currency('JPY')->maxValue(5.5), 'max', 5, 5, 6],
    'min between yen' => [fn () => Money::make('a')->currency('JPY')->minValue(5.5), 'min', 6, 6, 5],
    'max with float error' => [fn () => Money::make('a')->maxValue(19.99), 'max', 1999, 1999, 2000],
    'min with float error' => [fn () => Money::make('a')->minValue(0.29), 'min', 29, 29, 28],
]);
