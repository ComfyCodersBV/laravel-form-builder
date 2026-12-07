<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use TranquilTools\FormBuilder\Tests\Fixtures\NormalizingForm;
use TranquilTools\FormBuilder\Tests\Fixtures\NormalizingRequest;

/**
 * @param  array<string, mixed>  $overrides
 */
function postNormalizing(callable $respond, array $overrides = []): mixed
{
    Route::post('/normalizing', fn (NormalizingRequest $request) => response()->json($respond($request)));

    return test()->postJson('/normalizing', [
        'title' => 'Hello',
        'body' => '<p>Hi</p><script>alert(1)</script>',
        'price' => '1250',
        'starts_at' => '2026-12-07T10:30:00+01:00',
        'labels' => [' red ', 'red', 'blue'],
        'name' => [
            'nl' => 'Hallo',
        ],
        ...$overrides,
    ]);
}

it('returns the normalized values from validated', function () {
    postNormalizing(fn (NormalizingRequest $request): array => $request->validated())
        ->assertOk()
        ->assertExactJson([
            'title' => 'Hello',
            'body' => '<p>Hi</p>',
            'price' => 1250,
            'starts_at' => '2026-12-07 09:30:00',
            'labels' => ['red', 'blue'],
            'name' => [
                'nl' => 'Hallo',
                'en' => null,
            ],
        ]);
});

it('returns one normalized value or the default from validated', function () {
    postNormalizing(fn (NormalizingRequest $request): array => [
        'body' => $request->validated('body'),
        'price' => $request->validated('price'),
        'missing' => $request->validated('missing', 'fallback'),
    ])
        ->assertOk()
        ->assertExactJson([
            'body' => '<p>Hi</p>',
            'price' => 1250,
            'missing' => 'fallback',
        ]);
});

it('returns the normalized values from safe', function () {
    postNormalizing(fn (NormalizingRequest $request): array => [
        'all' => $request->safe()->all(),
        'only' => $request->safe(['body']),
    ])
        ->assertOk()
        ->assertExactJson([
            'all' => [
                'title' => 'Hello',
                'body' => '<p>Hi</p>',
                'price' => 1250,
                'starts_at' => '2026-12-07 09:30:00',
                'labels' => ['red', 'blue'],
                'name' => [
                    'nl' => 'Hallo',
                    'en' => null,
                ],
            ],
            'only' => [
                'body' => '<p>Hi</p>',
            ],
        ]);
});

it('keeps the values intact when the app normalizes them again', function () {
    $response = postNormalizing(fn (NormalizingRequest $request): array => [
        'once' => $request->validated(),
        'twice' => NormalizingForm::make()->normalizeValues($request->validated()),
    ]);

    expect($response->json('twice'))->toBe($response->json('once'))
        ->and($response->json('twice.price'))->toBe(1250)
        ->and($response->json('twice.starts_at'))->toBe('2026-12-07 09:30:00');
});

it('returns an empty list for an empty tags field', function () {
    postNormalizing(fn (NormalizingRequest $request): mixed => $request->validated('labels'), [
        'labels' => null,
    ])
        ->assertOk()
        ->assertExactJson([]);
});

it('normalizes the values of a new validator', function () {
    postNormalizing(function (NormalizingRequest $request): array {
        $first = $request->validated('price');

        $request->setValidator(Validator::make([
            'title' => 'Other',
            'body' => '<p>Bye</p><script>alert(2)</script>',
            'price' => '999',
        ], $request->rules()));

        return [
            'first' => $first,
            'second' => $request->validated(),
        ];
    })
        ->assertOk()
        ->assertExactJson([
            'first' => 1250,
            'second' => [
                'title' => 'Other',
                'body' => '<p>Bye</p>',
                'price' => 999,
            ],
        ]);
});
