<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use TranquilTools\FormBuilder\Rules\AvailableDate;

function disabledWeekdaysOf(string $date): array
{
    return array_values(array_filter(
        range(0, 6),
        fn (int $weekday): bool => (new AvailableDate([$weekday]))->isDisabled($date),
    ));
}

function failsAvailableDate(AvailableDate $rule, mixed $value): bool
{
    $failed = false;

    $rule->validate('on', $value, function () use (&$failed) {
        $failed = true;

        return new class
        {
            public function translate(): void {}
        };
    });

    return $failed;
}

it('finds the weekday of a calendar date', function (string $date, array $weekdays) {
    expect(disabledWeekdaysOf($date))->toBe($weekdays);
})->with([
    'a monday' => ['2026-10-12', [1]],
    'the start of summer time' => ['2026-03-29', [0]],
    'the day after summer time starts' => ['2026-03-30', [1]],
    'the end of summer time' => ['2026-10-25', [0]],
    'the day after summer time ends' => ['2026-10-26', [1]],
    'the last day of a year' => ['2026-12-31', [4]],
    'the first day of a year' => ['2027-01-01', [5]],
    'a leap day' => ['2024-02-29', [4]],
    'the first day of 2000' => ['2000-01-01', [6]],
    'the day before the epoch' => ['1969-12-31', [3]],
    'the last day of year 9999' => ['9999-12-31', [5]],
    'a day that rolls over into the next month' => ['2026-02-30', [1]],
    'a date with text after it' => ['2026-10-12 next week', [1]],
]);

it('finds the same weekday in any default timezone', function (string $timezone) {
    $original = date_default_timezone_get();
    date_default_timezone_set($timezone);

    try {
        expect(disabledWeekdaysOf('2026-12-31'))->toBe([4])
            ->and(disabledWeekdaysOf('2026-03-29'))->toBe([0]);
    } finally {
        date_default_timezone_set($original);
    }
})->with([
    'Pacific/Kiritimati',
    'Pacific/Pago_Pago',
    'Europe/Amsterdam',
]);

it('treats a date it cannot parse as available', function (string $date) {
    $rule = new AvailableDate([0, 1, 2, 3, 4, 5, 6], [['from' => '0001-01-01']]);

    expect($rule->isDisabled($date))->toBeFalse();
})->with([
    'text' => ['garbage'],
    'a month that does not exist' => ['2026-13-01'],
    'a date with a time' => ['2026-10-12 10:00'],
    'an ISO value with an offset' => ['2026-10-12T10:00:00+02:00'],
]);

it('skips submitted values it cannot read as a calendar date', function (mixed $value, bool $fails) {
    $rule = new AvailableDate([0, 1, 2, 3, 4, 5, 6]);

    expect(failsAvailableDate($rule, $value))->toBe($fails);
})->with([
    'a date' => ['2026-10-12', true],
    'a date with a T and an offset' => ['2026-10-12T23:30:00+02:00', true],
    'a date with a space and a time' => ['2026-10-12 10:00', true],
    'a date with a zone suffix' => ['2026-10-12Z', true],
    'a day that does not exist' => ['2026-02-30', false],
    'text' => ['garbage', false],
    'a date object' => [CarbonImmutable::parse('2026-10-12'), false],
    'a number' => [20261012, false],
    'a list with one readable date' => [['garbage', '2026-10-12'], true],
]);

it('normalizes disabled dates to calendar dates', function () {
    $rule = new AvailableDate([], [
        '2026-12-25T10:00:00+05:00',
        '2026-12-26 23:59',
        '2026-12-27garbage',
        CarbonImmutable::parse('2026-12-31 23:30', 'Pacific/Kiritimati'),
        ['from' => CarbonImmutable::parse('2027-01-01 00:30', 'America/New_York'), 'to' => null],
    ]);

    expect($rule->getDates())->toBe([
        '2026-12-25',
        '2026-12-26',
        '2026-12-27',
        '2026-12-31',
        ['from' => '2027-01-01'],
    ]);
});

it('refuses a disabled date that is not a calendar date', function (mixed $date, string $message) {
    expect(fn () => new AvailableDate([], [$date]))
        ->toThrow(InvalidArgumentException::class, $message);
})->with([
    'a day that does not exist' => ['2026-02-30', 'A disabled date must be a Y-m-d string or a date object.'],
    'a number' => [20261012, 'A disabled date must be a Y-m-d string or a date object.'],
    'a range end that does not exist' => [['from' => '2026-02-01', 'to' => '2026-02-30'], 'A disabled date must be a Y-m-d string or a date object.'],
    'an empty range' => [['from' => null], 'A disabled date range needs a [from] or a [to] date.'],
]);
