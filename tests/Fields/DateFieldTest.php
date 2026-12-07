<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use TranquilTools\FormBuilder\Fields\Date;
use TranquilTools\FormBuilder\Fields\DateTime;
use TranquilTools\FormBuilder\Fields\Repeater;
use TranquilTools\FormBuilder\FormConfig;

it('renders the date type', function () {
    expect(Date::make('published_at')->toSchema()['type'])->toBe('date');
});

it('toggles range mode', function () {
    expect(Date::make('period')->range()->toSchema()['range'])->toBeTrue()
        ->and(Date::make('period')->range()->range(false)->toSchema())->not->toHaveKey('range');
});

it('enables time selection', function () {
    expect(Date::make('at')->enableTime()->toSchema()['enableTime'])->toBeTrue()
        ->and(DateTime::make('at')->enableTime(false)->toSchema())->not->toHaveKey('enableTime');
});

it('stores min and max dates', function () {
    $schema = Date::make('at')->minDate('2026-01-01')->maxDate('2026-12-31')->toSchema();

    expect($schema['minDate'])->toBe('2026-01-01')
        ->and($schema['maxDate'])->toBe('2026-12-31');
});

it('sends the fields its min and max dates follow', function () {
    $schema = DateTime::make('ends_at')
        ->minDate('2026-01-01')
        ->minDateFrom('starts_at')
        ->maxDateFrom('deadline_at')
        ->toSchema();

    expect($schema['minDate'])->toBe('2026-01-01')
        ->and($schema['minDateFrom'])->toBe('starts_at')
        ->and($schema['maxDateFrom'])->toBe('deadline_at')
        ->and(Date::make('on')->toSchema())->not->toHaveKeys(['minDateFrom', 'maxDateFrom']);
});

it('refuses a min or max date from a field without a name', function (string $method) {
    Date::make('ends_on')->{$method}(' ');
})->with([
    'minDateFrom',
    'maxDateFrom',
])->throws(InvalidArgumentException::class, 'The field "ends_on" takes its bound from a field without a name.');

it('leaves a min date from another field to the browser unless asked', function () {
    $field = Date::make('ends_on')->minDateFrom('starts_on');

    expect($field->boundsRule())->toBeNull()
        ->and(Validator::make(['starts_on' => '2026-12-19', 'ends_on' => '2026-12-01'], ['ends_on' => $field->getRules()])->passes())->toBeTrue();
});

it('validates a min date from another field on its calendar date', function (?string $startsAt, string $endsAt, bool $passes) {
    $field = DateTime::make('ends_at')->minDateFrom('starts_at')->validateBounds();

    expect(Validator::make(['starts_at' => $startsAt, 'ends_at' => $endsAt], ['ends_at' => $field->getRules()])->passes())->toBe($passes);
})->with([
    'a later day' => ['2026-12-19 19:00', '2026-12-20 01:00', true],
    'an earlier time on the same day' => ['2026-12-19 19:00', '2026-12-19 08:00', true],
    'the day before' => ['2026-12-19 19:00', '2026-12-18 23:00', false],
    'the day before an offset value' => ['2026-12-19T19:00:00+01:00', '2026-12-18T23:00:00+01:00', false],
    'an empty other field' => [null, '2026-01-01 10:00', true],
    'another field it cannot read' => ['tomorrow', '2026-01-01 10:00', true],
]);

it('validates a max date from another field', function (?string $deadline, string $value, bool $passes) {
    $field = Date::make('sent_on')->maxDateFrom('deadline_on')->validateBounds();

    expect(Validator::make(['deadline_on' => $deadline, 'sent_on' => $value], ['sent_on' => $field->getRules()])->passes())->toBe($passes);
})->with([
    'the same day' => ['2026-12-19', '2026-12-19', true],
    'the day after' => ['2026-12-19', '2026-12-20', false],
    'an empty other field' => [null, '2030-01-01', true],
]);

it('takes the stricter of a fixed bound and a bound from another field', function (string $startsOn, string $endsOn, bool $passes) {
    $field = Date::make('ends_on')
        ->minDate('2026-12-10')
        ->minDateFrom('starts_on')
        ->maxDate('2026-12-31')
        ->maxDateFrom('deadline_on')
        ->validateBounds();

    $data = [
        'starts_on' => $startsOn,
        'deadline_on' => '2026-12-24',
        'ends_on' => $endsOn,
    ];

    expect(Validator::make($data, ['ends_on' => $field->getRules()])->passes())->toBe($passes);
})->with([
    'the fixed min wins over an earlier start' => ['2026-12-01', '2026-12-09', false],
    'the start wins over an earlier fixed min' => ['2026-12-19', '2026-12-18', false],
    'on the start' => ['2026-12-19', '2026-12-19', true],
    'the deadline wins over a later fixed max' => ['2026-12-19', '2026-12-27', false],
    'on the deadline' => ['2026-12-19', '2026-12-24', true],
]);

it('says which date from another field a date crossed', function () {
    try {
        FormConfig::make([
            Date::make('starts_on'),
            Date::make('ends_on')->minDate('2026-12-01')->minDateFrom('starts_on')->validateBounds(),
        ])->validate(Request::create('/', 'POST', ['starts_on' => '2026-12-19', 'ends_on' => '2026-12-18']));
    } catch (ValidationException $e) {
        expect($e->errors()['ends_on'][0])->toBe('The ends on must be on or after 2026-12-19.');

        return;
    }

    $this->fail('The date should have been rejected.');
});

it('reads the other field from the same repeater row', function () {
    $form = FormConfig::make([
        Repeater::make('slots')->fields([
            Date::make('starts_on'),
            Date::make('ends_on')->minDateFrom('starts_on')->validateBounds(),
        ]),
    ]);

    try {
        $form->validate(Request::create('/', 'POST', ['slots' => [
            ['starts_on' => '2026-12-01', 'ends_on' => '2026-12-02'],
            ['starts_on' => '2026-12-19', 'ends_on' => '2026-12-18'],
        ]]));
    } catch (ValidationException $e) {
        expect(array_keys($e->errors()))->toBe(['slots.1.ends_on']);

        return;
    }

    $this->fail('The second row should have been rejected.');
});

it('clamps the week start to sunday or monday', function () {
    expect(Date::make('at')->weekStartsOn(1)->toSchema()['weekStartsOn'])->toBe(1)
        ->and(Date::make('at')->weekStartsOn(5)->toSchema()['weekStartsOn'])->toBe(0);
});

it('sends no week start and no week numbers by default', function () {
    $schema = Date::make('at')->toSchema();

    expect($schema)->not->toHaveKey('weekStartsOn')
        ->and($schema)->not->toHaveKey('weekNumbers');
});

it('shows week numbers on a field', function () {
    expect(Date::make('at')->weekNumbers()->toSchema()['weekNumbers'])->toBeTrue()
        ->and(Date::make('at')->weekNumbers()->weekNumbers(false)->toSchema())->not->toHaveKey('weekNumbers');
});

it('takes the week start and week numbers from the config', function () {
    config()->set('form-builder.dates.week_starts_on', 1);
    config()->set('form-builder.dates.week_numbers', true);

    $schema = Date::make('at')->toSchema();

    expect($schema['weekStartsOn'])->toBe(1)
        ->and($schema['weekNumbers'])->toBeTrue()
        ->and(DateTime::make('at')->range()->toSchema()['weekNumbers'])->toBeTrue();
});

it('lets the field override the configured week start and week numbers', function () {
    config()->set('form-builder.dates.week_starts_on', 1);
    config()->set('form-builder.dates.week_numbers', true);

    $schema = Date::make('at')->weekStartsOn(0)->weekNumbers(false)->toSchema();

    expect($schema['weekStartsOn'])->toBe(0)
        ->and($schema)->not->toHaveKey('weekNumbers');
});

it('clamps a configured week start to sunday or monday', function () {
    config()->set('form-builder.dates.week_starts_on', 3);

    expect(Date::make('at')->toSchema()['weekStartsOn'])->toBe(0);
});

it('sends the url to fetch marked dates from', function () {
    expect(Date::make('at')->markedDatesUrl('/leave/marked')->toSchema()['markedDatesUrl'])->toBe('/leave/marked')
        ->and(Date::make('at')->markedDatesUrl('/leave/marked')->markedDatesUrl(null)->toSchema())->not->toHaveKey('markedDatesUrl')
        ->and(Date::make('at')->toSchema())->not->toHaveKey('markedDates');
});

it('normalizes marked dates to calendar dates', function () {
    $schema = Date::make('at')
        ->markedDates([
            '2026-12-25 10:00',
            CarbonImmutable::parse('2026-12-31'),
            ['from' => '2026-07-20', 'to' => CarbonImmutable::parse('2026-08-02'), 'variant' => 'muted', 'label' => 'Requested'],
        ])
        ->markedDates([['from' => '2027-01-04', 'to' => null, 'label' => '']])
        ->toSchema();

    expect($schema['markedDates'])->toBe([
        ['from' => '2026-12-25'],
        ['from' => '2026-12-31'],
        ['from' => '2026-07-20', 'to' => '2026-08-02', 'variant' => 'muted', 'label' => 'Requested'],
        ['from' => '2027-01-04'],
    ]);
});

it('refuses a marked date that is not a date', function (mixed $date) {
    Date::make('at')->markedDates([$date]);
})->throws(InvalidArgumentException::class)->with([
    'text' => ['soon'],
    'range without from' => [['to' => '2026-08-02']],
]);

it('takes the date prefix of a marked date as written', function () {
    $schema = Date::make('at')
        ->markedDates([
            '2026-12-25T10:00:00+05:00',
            '2026-12-26Z',
            '2026-12-27garbage',
            '2026-02-30',
            CarbonImmutable::parse('2026-12-31 23:30', 'Pacific/Kiritimati'),
        ])
        ->toSchema();

    expect($schema['markedDates'])->toBe([
        ['from' => '2026-12-25'],
        ['from' => '2026-12-26'],
        ['from' => '2026-12-27'],
        ['from' => '2026-02-30'],
        ['from' => '2026-12-31'],
    ]);
});

it('says why a marked date is refused', function (mixed $date, string $message) {
    expect(fn () => Date::make('at')->markedDates([$date]))
        ->toThrow(InvalidArgumentException::class, $message);
})->with([
    'a number' => [20261225, 'A marked date must be a Y-m-d string or a date object.'],
    'a short year' => ['26-12-25', 'A marked date must be a Y-m-d string or a date object.'],
    'a range end that is text' => [['from' => '2026-12-25', 'to' => 'later'], 'A marked date must be a Y-m-d string or a date object.'],
]);

it('stores format and locale', function () {
    $schema = Date::make('at')->format('d-m-Y')->locale('nl')->toSchema();

    expect($schema['format'])->toBe('d-m-Y')
        ->and($schema['locale'])->toBe('nl');
});

it('DateTime enables time and uses the date type', function () {
    $schema = DateTime::make('at')->toSchema();

    expect($schema['type'])->toBe('date')
        ->and($schema['enableTime'])->toBeTrue();
});

it('sends no timezone unless one is configured', function () {
    expect(DateTime::make('at')->toSchema())->not->toHaveKey('timezone')
        ->and(DateTime::make('at')->toSchema())->not->toHaveKey('serverTimezone');
});

it('declares the timezone of a date field with a time and the application timezone', function () {
    config()->set('app.timezone', 'UTC');

    $schema = DateTime::make('starts_at')->timezone('Europe/Amsterdam')->toSchema();

    expect($schema['timezone'])->toBe('Europe/Amsterdam')
        ->and($schema['serverTimezone'])->toBe('UTC');
});

it('falls back to the configured timezone', function () {
    config()->set('form-builder.dates.timezone', Date::BROWSER_TIMEZONE);

    expect(DateTime::make('starts_at')->toSchema()['timezone'])->toBe('browser')
        ->and(DateTime::make('starts_at')->timezone('Europe/London')->toSchema()['timezone'])->toBe('Europe/London');
});

it('ignores the timezone on a date without a time', function () {
    $field = Date::make('birthday')->timezone('Europe/Amsterdam');

    expect($field->toSchema())->not->toHaveKey('timezone')
        ->and($field->normalizeValue('2026-10-11'))->toBe('2026-10-11');
});

it('converts a value with an offset to the application timezone', function () {
    config()->set('app.timezone', 'UTC');

    $field = DateTime::make('starts_at')->timezone('Europe/Amsterdam');

    expect($field->normalizeValue('2026-10-11T14:30:00+02:00'))->toBe('2026-10-11 12:30:00')
        ->and($field->normalizeValue('2026-10-11 14:30'))->toBe('2026-10-11 14:30:00')
        ->and($field->normalizeValue(['start' => '2026-01-05T09:00:00+01:00', 'end' => null]))
        ->toBe(['start' => '2026-01-05 08:00:00', 'end' => null])
        ->and($field->normalizeValue('not a date'))->toBe('not a date');
});

it('leaves values untouched without a timezone', function () {
    expect(DateTime::make('starts_at')->normalizeValue('2026-10-11T14:30:00+02:00'))->toBe('2026-10-11T14:30:00+02:00');
});

it('describes the disabled weekdays and dates', function () {
    $schema = Date::make('on')
        ->disabledWeekdays([6, 0, 0, 9])
        ->disabledDates([
            '2026-12-25',
            CarbonImmutable::parse('2026-12-31'),
            ['from' => '2026-07-20', 'to' => '2026-08-02'],
        ])
        ->toSchema();

    expect($schema['disabledWeekdays'])->toBe([0, 6])
        ->and($schema['disabledDates'])->toBe([
            '2026-12-25',
            '2026-12-31',
            ['from' => '2026-07-20', 'to' => '2026-08-02'],
        ])
        ->and(Date::make('on')->toSchema())->not->toHaveKeys(['disabledWeekdays', 'disabledDates'])
        ->and(Date::make('on')->getRules())->toBe([]);
});

it('rejects a disabled date on the server', function (mixed $value, bool $passes) {
    $field = Date::make('on')
        ->disabledWeekdays([0, 6])
        ->disabledDates([
            '2026-10-14',
            ['from' => '2026-12-21', 'to' => '2027-01-03'],
            ['from' => '2027-06-01'],
        ]);

    expect(Validator::make(['on' => $value], ['on' => $field->getRules()])->passes())->toBe($passes);
})->with([
    'a weekday' => ['2026-10-12', true],
    'a saturday' => ['2026-10-17', false],
    'a sunday' => ['2026-10-18', false],
    'a disabled date' => ['2026-10-14', false],
    'inside a range' => ['2026-12-30', false],
    'the last day of a range' => ['2027-01-04', true],
    'an open-ended range' => ['2027-06-02', false],
    'a date with a time' => ['2026-10-17 10:00', false],
    'an ISO value with an offset' => ['2026-10-13T23:30:00+02:00', true],
    'a range end on a disabled day' => [['start' => '2026-10-12', 'end' => '2026-10-17'], false],
    'a range on open days' => [['start' => '2026-10-12', 'end' => '2026-10-13'], true],
    'an empty value' => [null, true],
]);

it('says why a disabled date is rejected', function () {
    try {
        FormConfig::make([Date::make('arrival_on')->label('Arrival')->disabledWeekdays([0])])
            ->validate(Request::create('/', 'POST', ['arrival_on' => '2026-10-18']));
    } catch (ValidationException $e) {
        expect($e->errors()['arrival_on'][0])->toBe('The arrival on cannot be on that date.');

        return;
    }

    $this->fail('The sunday should have been rejected.');
});

it('refuses a disabled date it cannot read', function (mixed $date) {
    Date::make('on')->disabledDates([$date]);
})->with([
    'not a date' => ['next friday'],
    'an empty range' => [['until' => '2026-01-01']],
])->throws(InvalidArgumentException::class);

it('leaves min and max dates to the browser unless asked', function () {
    $field = Date::make('on')->minDate('2026-10-01')->maxDate('2026-10-31');

    expect($field->getRules())->toBe([])
        ->and($field->boundsRule())->toBeNull()
        ->and(Validator::make(['on' => '2026-11-05'], ['on' => $field->getRules()])->passes())->toBeTrue();
});

it('validates min and max dates on the server', function (mixed $value, bool $passes) {
    $field = Date::make('on')->minDate('2026-10-01')->maxDate('2026-10-31')->validateBounds();

    expect(Validator::make(['on' => $value], ['on' => $field->getRules()])->passes())->toBe($passes);
})->with([
    'the first day' => ['2026-10-01', true],
    'the last day' => ['2026-10-31', true],
    'the day before' => ['2026-09-30', false],
    'the day after' => ['2026-11-01', false],
    'a late time on the last day' => ['2026-10-31 23:59', true],
    'the calendar date of an offset value' => ['2026-10-31T23:30:00-05:00', true],
    'a range inside' => [['start' => '2026-10-02', 'end' => '2026-10-30'], true],
    'a range ending too late' => [['start' => '2026-10-02', 'end' => '2026-11-02'], false],
    'a half range' => [['start' => '2026-09-01', 'end' => null], false],
    'an empty value' => [null, true],
]);

it('rejects a value it cannot read as a date when it validates the bounds', function (mixed $value, bool $passes) {
    $field = Date::make('on')->minDate('2026-10-01')->maxDate('2026-10-31')->validateBounds();

    expect(Validator::make(['on' => $value], ['on' => $field->getRules()])->passes())->toBe($passes);
})->with([
    'text' => ['foo', false],
    'relative text' => ['tomorrow', false],
    'a date with text after it' => ['2026-10-12 next week', false],
    'a day that does not exist' => ['2026-02-30', false],
    'an hour that does not exist' => ['2026-10-12 25:00', false],
    'a number' => [20261012, false],
    'a nested list' => [[['2026-10-12']], false],
    'a range with text' => [['start' => '2026-10-02', 'end' => 'later'], false],
    'a date with a trailing newline' => ["2026-10-12\n", false],
    'an empty string' => ['', true],
    'a range without an end' => [['start' => '2026-10-02', 'end' => null], true],
    'a date with an offset' => ['2026-10-12T23:30:00-05:00', true],
]);

it('keeps enforcing a bound with a readable date prefix', function (string $bound, string $value, bool $passes) {
    $field = DateTime::make('starts_at')->minDate($bound)->validateBounds();

    expect(Validator::make(['starts_at' => $value], ['starts_at' => $field->getRules()])->passes())->toBe($passes);
})->with([
    'an hour without a leading zero, the day before' => ['2026-10-12 9:00', '2026-10-11 23:00', false],
    'an hour without a leading zero, the same day' => ['2026-10-12 9:00', '2026-10-12 08:00', true],
    'a long fraction, a minute early' => ['2026-10-12 09:00:00.1234567', '2026-10-12 08:59', false],
    'a long fraction, on time' => ['2026-10-12 09:00:00.1234567', '2026-10-12 09:01', true],
    'text after the date, the day before' => ['2026-10-12 next week', '2026-10-11 12:00', false],
]);

it('drops a bound whose date prefix does not exist', function () {
    $field = Date::make('on')->minDate('2026-02-30')->maxDate('2026-10-31 next week')->validateBounds();

    expect($field->boundsRule()->getMin())->toBeNull()
        ->and($field->boundsRule()->getMax())->toBe('2026-10-31 next week')
        ->and(Validator::make(['on' => '2026-01-01'], ['on' => $field->getRules()])->passes())->toBeTrue()
        ->and(Validator::make(['on' => '2026-11-01'], ['on' => $field->getRules()])->passes())->toBeFalse();
});

it('rejects a value it cannot read as a moment when the field has a time', function (string $value, bool $passes) {
    $field = DateTime::make('starts_at')->minDate('2026-10-12 09:00')->validateBounds();

    expect(Validator::make(['starts_at' => $value], ['starts_at' => $field->getRules()])->passes())->toBe($passes);
})->with([
    'relative text' => ['tomorrow', false],
    'relative text after a date' => ['2026-10-12 +1 day', false],
    'a moment with a T' => ['2026-10-12T09:30', true],
    'a moment with seconds and an offset' => ['2026-10-12T09:30:00Z', true],
]);

it('says a value it cannot read is no valid date', function () {
    try {
        FormConfig::make([Date::make('arrival_on')->minDate('2026-10-01')->validateBounds()])
            ->validate(Request::create('/', 'POST', ['arrival_on' => 'tomorrow']));
    } catch (ValidationException $e) {
        expect($e->errors()['arrival_on'][0])->toBe('The arrival on field must be a valid date.');

        return;
    }

    $this->fail('The value should have been rejected.');
});

it('validates the bounds of every date field when configured', function () {
    config()->set('form-builder.dates.validate_bounds', true);

    expect(Date::make('on')->minDate('2026-10-01')->boundsRule())->not->toBeNull()
        ->and(Date::make('on')->minDate('2026-10-01')->validateBounds(false)->boundsRule())->toBeNull()
        ->and(Date::make('on')->boundsRule())->toBeNull()
        ->and(Date::make('on')->minDate('today')->boundsRule())->toBeNull();
});

it('compares the moment when a field with a time has a bound with a time', function (string $value, bool $passes) {
    config()->set('app.timezone', 'UTC');

    $field = DateTime::make('starts_at')
        ->timezone('Europe/Amsterdam')
        ->minDate('2026-10-12 09:00')
        ->validateBounds();

    expect(Validator::make(['starts_at' => $value], ['starts_at' => $field->getRules()])->passes())->toBe($passes);
})->with([
    'the bound itself' => ['2026-10-12 09:00', true],
    'a minute early' => ['2026-10-12 08:59', false],
    'nine o\'clock in Amsterdam' => ['2026-10-12T09:00:00+02:00', true],
    'ten to nine in Amsterdam' => ['2026-10-12T08:50:00+02:00', false],
    'nine o\'clock in London' => ['2026-10-12T09:00:00+01:00', true],
    'ten to nine in UTC' => ['2026-10-12T06:50:00Z', false],
]);

it('compares a bound with a time in the application timezone when the field follows the browser', function (string $value, bool $passes) {
    config()->set('app.timezone', 'UTC');

    $field = DateTime::make('starts_at')
        ->timezone(Date::BROWSER_TIMEZONE)
        ->minDate('2026-10-12 09:00')
        ->validateBounds();

    expect(Validator::make(['starts_at' => $value], ['starts_at' => $field->getRules()])->passes())->toBe($passes);
})->with([
    'the bound itself' => ['2026-10-12 09:00', true],
    'a minute early' => ['2026-10-12 08:59', false],
    'nine o\'clock in UTC' => ['2026-10-12T09:00:00Z', true],
    'nine o\'clock in Amsterdam' => ['2026-10-12T09:00:00+02:00', false],
]);

it('compares a bound with a time in the application timezone when the config follows the browser', function () {
    config()->set('app.timezone', 'UTC');
    config()->set('form-builder.dates.timezone', Date::BROWSER_TIMEZONE);

    $field = DateTime::make('starts_at')
        ->minDate('2026-10-12 09:00')
        ->validateBounds();

    expect(Validator::make(['starts_at' => '2026-10-12T09:00:00Z'], ['starts_at' => $field->getRules()])->passes())->toBeTrue()
        ->and(Validator::make(['starts_at' => '2026-10-12T09:00:00+02:00'], ['starts_at' => $field->getRules()])->passes())->toBeFalse();
});

it('compares calendar dates when a field with a time has a bound without one', function () {
    $field = DateTime::make('starts_at')->minDate('2026-10-12')->validateBounds();

    expect(Validator::make(['starts_at' => '2026-10-12T00:15:00+02:00'], ['starts_at' => $field->getRules()])->passes())->toBeTrue()
        ->and(Validator::make(['starts_at' => '2026-10-11T23:45:00+02:00'], ['starts_at' => $field->getRules()])->passes())->toBeFalse();
});

it('says which bound a date crossed', function (string $locale, string $value, string $message) {
    app()->setLocale($locale);

    try {
        FormConfig::make([Date::make('arrival_on')->minDate('2026-10-01')->maxDate('2026-10-31')->validateBounds()])
            ->validate(Request::create('/', 'POST', ['arrival_on' => $value]));
    } catch (ValidationException $e) {
        expect($e->errors()['arrival_on'][0])->toBe($message);

        return;
    }

    $this->fail('The date should have been rejected.');
})->with([
    ['en', '2026-09-30', 'The arrival on must be on or after 2026-10-01.'],
    ['en', '2026-11-01', 'The arrival on must be on or before 2026-10-31.'],
    ['nl', '2026-09-30', 'Arrival on moet op of na 2026-10-01 liggen.'],
]);

it('sends the touch picker options only when set', function () {
    $schema = DateTime::make('starts_at')
        ->touchPicker()
        ->minuteStep(15)
        ->hours(7, 23)
        ->toSchema();

    expect($schema['touch'])->toBeTrue()
        ->and($schema['minuteStep'])->toBe(15)
        ->and($schema['hourFrom'])->toBe(7)
        ->and($schema['hourTo'])->toBe(23)
        ->and(DateTime::make('starts_at')->toSchema())->not->toHaveKeys(['touch', 'minuteStep', 'hourFrom', 'hourTo'])
        ->and(DateTime::make('starts_at')->touchPicker()->touchPicker(false)->toSchema())->not->toHaveKey('touch');
});

it('keeps the touch picker hours and minute step within a day', function () {
    $schema = DateTime::make('starts_at')
        ->minuteStep(90)
        ->hours(20, 30)
        ->toSchema();

    expect($schema['minuteStep'])->toBe(60)
        ->and($schema['hourFrom'])->toBe(20)
        ->and($schema['hourTo'])->toBe(23);
});

it('makes a touch picker clearable unless the field is required', function () {
    expect(DateTime::make('expires_at')->touchPicker()->rules(['nullable'])->toSchema()['clearable'])->toBeTrue()
        ->and(DateTime::make('starts_at')->touchPicker()->rules(['required'])->toSchema()['clearable'])->toBeFalse()
        ->and(DateTime::make('starts_at')->touchPicker()->rules(['required'])->clearable()->toSchema()['clearable'])->toBeTrue()
        ->and(DateTime::make('starts_at')->toSchema())->not->toHaveKey('clearable');
});

it('shows dates in the configured display format when the field sets none', function () {
    config(['form-builder.dates.display_format' => 'DD-MM-YYYY']);

    expect(Date::make('at')->toSchema()['format'])->toBe('DD-MM-YYYY')
        ->and(DateTime::make('at')->toSchema()['format'])->toBe('DD-MM-YYYY')
        ->and(Date::make('period')->range()->toSchema()['format'])->toBe('DD-MM-YYYY');
});

it('lets the field format win over the configured display format', function () {
    config(['form-builder.dates.display_format' => 'DD-MM-YYYY']);

    expect(Date::make('at')->format('YYYY/MM/DD')->toSchema()['format'])->toBe('YYYY/MM/DD');
});

it('sends no format without a configured display format', function () {
    config(['form-builder.dates.display_format' => null]);

    expect(Date::make('at')->toSchema())->not->toHaveKey('format');
});

it('takes the marked dates url from the configured route', function () {
    Route::get('calendar/marked', fn () => [])->name('calendar.marked');
    Route::getRoutes()->refreshNameLookups();
    config()->set('form-builder.dates.marked_dates_route', 'calendar.marked');

    expect(Date::make('at')->toSchema()['markedDatesUrl'])->toBe('/calendar/marked')
        ->and(DateTime::make('at')->toSchema()['markedDatesUrl'])->toBe('/calendar/marked');
});

it('lets the field override or turn off the configured marked dates route', function () {
    Route::get('calendar/marked', fn () => [])->name('calendar.marked');
    Route::getRoutes()->refreshNameLookups();
    config()->set('form-builder.dates.marked_dates_route', 'calendar.marked');

    expect(Date::make('at')->markedDatesUrl('/other')->toSchema()['markedDatesUrl'])->toBe('/other')
        ->and(Date::make('at')->markedDatesUrl(null)->toSchema())->not->toHaveKey('markedDatesUrl');
});

it('throws on a configured marked dates route that does not exist', function () {
    config()->set('form-builder.dates.marked_dates_route', 'missing.route');

    Date::make('at')->toSchema();
})->throws(InvalidArgumentException::class);

it('throws on a configured marked dates route that needs parameters', function () {
    Route::get('calendar/{user}/marked', fn () => [])->name('calendar.marked');
    Route::getRoutes()->refreshNameLookups();
    config()->set('form-builder.dates.marked_dates_route', 'calendar.marked');

    Date::make('at')->toSchema();
})->throws(InvalidArgumentException::class, 'must not need parameters');
