<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use TranquilTools\FormBuilder\Tests\Fixtures\OwnPreparingRequest;
use TranquilTools\FormBuilder\Tests\Fixtures\PreparingRequest;

it('prepares the input of a request using a form before the rules run', function () {
    Route::post('/preparing', fn (PreparingRequest $request) => response()->json($request->validated()));

    $this->postJson('/preparing', [
        'code' => 'abc',
        'labels' => 'red, blue',
        'rows' => [
            [
                'labels' => 'a, b',
            ],
        ],
    ])
        ->assertOk()
        ->assertExactJson([
            'code' => 'ABC',
            'labels' => ['red', 'blue'],
            'rows' => [
                [
                    'labels' => ['a', 'b'],
                ],
            ],
        ]);
});

it('still rejects input the preparation cannot fix', function () {
    Route::post('/preparing', fn (PreparingRequest $request) => 'ok');

    $this->postJson('/preparing', [
        'code' => 'xyz',
        'labels' => 'red',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['code']);
});

it('prepares the input when the request prepares its own input first', function () {
    Route::post('/own-preparing', fn (OwnPreparingRequest $request) => response()->json($request->validated()));

    $this->postJson('/own-preparing', [
        'labels' => 'red, blue',
    ])
        ->assertOk()
        ->assertExactJson([
            'code' => 'ABC',
            'labels' => ['red', 'blue'],
        ]);
});
