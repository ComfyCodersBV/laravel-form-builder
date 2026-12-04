<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use TranquilTools\FormBuilder\Fields\Recaptcha;
use TranquilTools\FormBuilder\Rules\RecaptchaRule;

function runRecaptcha(RecaptchaRule $rule, mixed $value): ?string
{
    $message = null;

    $rule->validate('g-recaptcha-response', $value, function (string $failMessage) use (&$message) {
        $message = $failMessage;
    });

    return $message;
}

beforeEach(function () {
    config()->set('form-builder.recaptcha.enabled', true);
    config()->set('form-builder.recaptcha.secret_key', 'test-secret');
});

it('passes silently when recaptcha is disabled', function () {
    config()->set('form-builder.recaptcha.enabled', false);
    Http::fake();

    expect(runRecaptcha(new RecaptchaRule, ''))->toBeNull();
    Http::assertNothingSent();
});

it('fails when no secret key is configured', function () {
    config()->set('form-builder.recaptcha.secret_key', '');

    expect(runRecaptcha(new RecaptchaRule, 'token'))
        ->toBe(trans('form-builder::recaptcha.not-configured'));
});

it('fails on an empty token', function () {
    expect(runRecaptcha(new RecaptchaRule, ''))
        ->toBe(trans('form-builder::recaptcha.validation-failed'));
});

it('fails when the verification request is not successful', function () {
    Http::fake(['*' => Http::response(null, 500)]);

    expect(runRecaptcha(new RecaptchaRule, 'token'))
        ->toBe(trans('form-builder::recaptcha.validation-failed'));
});

it('fails when google reports success false', function () {
    Http::fake(['*' => Http::response(['success' => false], 200)]);

    expect(runRecaptcha(new RecaptchaRule, 'token'))
        ->toBe(trans('form-builder::recaptcha.validation-failed'));
});

it('fails when the action does not match', function () {
    Http::fake(['*' => Http::response(['success' => true, 'action' => 'other', 'score' => 0.9], 200)]);

    expect(runRecaptcha(new RecaptchaRule('submit', 0.5), 'token'))
        ->toBe(trans('form-builder::recaptcha.validation-failed'));
});

it('fails when the score is below the threshold', function () {
    Http::fake(['*' => Http::response(['success' => true, 'action' => 'submit', 'score' => 0.1], 200)]);

    expect(runRecaptcha(new RecaptchaRule('submit', 0.5), 'token'))
        ->toBe(trans('form-builder::recaptcha.validation-failed'));
});

it('passes when success, action and score are valid', function () {
    Http::fake(['*' => Http::response(['success' => true, 'action' => 'submit', 'score' => 0.9], 200)]);

    expect(runRecaptcha(new RecaptchaRule('submit', 0.5), 'token'))->toBeNull();
});

it('fails when the http client throws', function () {
    Http::fake(function () {
        throw new RuntimeException('network down');
    });

    expect(runRecaptcha(new RecaptchaRule, 'token'))
        ->toBe(trans('form-builder::recaptcha.validation-failed'));
});

it('fails a missing, null or empty token through the recaptcha rule string', function (array $data) {
    Http::fake();

    $validator = Validator::make($data, [
        'g-recaptcha-response' => Recaptcha::make()->getRules(),
    ]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('g-recaptcha-response'))
        ->toBe(trans('form-builder::recaptcha.validation-failed'));
    Http::assertNothingSent();
})->with([
    'missing' => [[]],
    'null' => [['g-recaptcha-response' => null]],
    'empty' => [['g-recaptcha-response' => '']],
]);

it('fails a missing, null or empty token through the rule object', function (array $data) {
    Http::fake();

    $validator = Validator::make($data, [
        'g-recaptcha-response' => [new RecaptchaRule],
    ]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('g-recaptcha-response'))
        ->toBe(trans('form-builder::recaptcha.validation-failed'));
    Http::assertNothingSent();
})->with([
    'missing' => [[]],
    'null' => [['g-recaptcha-response' => null]],
    'empty' => [['g-recaptcha-response' => '']],
]);

it('passes a missing token when recaptcha is disabled', function () {
    config()->set('form-builder.recaptcha.enabled', false);

    $validator = Validator::make([], [
        'g-recaptcha-response' => Recaptcha::make()->getRules(),
        'token' => [new RecaptchaRule],
    ]);

    expect($validator->passes())->toBeTrue();
});

it('reports a missing secret key through the recaptcha rule string', function () {
    config()->set('form-builder.recaptcha.secret_key', '');

    $validator = Validator::make(['g-recaptcha-response' => 'token'], [
        'g-recaptcha-response' => 'recaptcha:submit,0.5',
    ]);

    expect($validator->errors()->first('g-recaptcha-response'))
        ->toBe(trans('form-builder::recaptcha.not-configured'));
});

it('translates the recaptcha rule string message in the locale at validation time', function () {
    app()->setLocale('nl');

    $validator = Validator::make(['g-recaptcha-response' => ''], [
        'g-recaptcha-response' => 'recaptcha:submit,0.5',
    ]);

    expect($validator->errors()->first('g-recaptcha-response'))
        ->toBe('De reCAPTCHA-verificatie is mislukt. Probeer het opnieuw.');
});

it('lets a custom message win over the recaptcha rule string message', function () {
    $validator = Validator::make(['g-recaptcha-response' => ''], [
        'g-recaptcha-response' => 'recaptcha:submit,0.5',
    ], [
        'g-recaptcha-response.recaptcha' => 'Are you a robot?',
    ]);

    expect($validator->errors()->first('g-recaptcha-response'))->toBe('Are you a robot?');
});

it('fails when google answers with json that is no object', function (string $body) {
    Http::fake(['*' => Http::response($body, 200)]);

    expect(runRecaptcha(new RecaptchaRule, 'token'))
        ->toBe(trans('form-builder::recaptcha.validation-failed'));
})->with([
    'string' => ['"success"'],
    'number' => ['42'],
    'null' => ['null'],
    'list' => ['[true]'],
    'no json' => ['<html></html>'],
]);

it('fails when google answers with a score that is no number', function () {
    Http::fake(['*' => Http::response(['success' => true, 'action' => 'submit', 'score' => 'high'], 200)]);

    expect(runRecaptcha(new RecaptchaRule('submit', 0.5), 'token'))
        ->toBe(trans('form-builder::recaptcha.validation-failed'));
});

it('fails a token that is no string without asking google', function () {
    Http::fake();

    expect(runRecaptcha(new RecaptchaRule, ['token']))
        ->toBe(trans('form-builder::recaptcha.validation-failed'));
    Http::assertNothingSent();
});

it('fails when google reports success as anything but true', function (mixed $success) {
    Http::fake(['*' => Http::response(['success' => $success, 'action' => 'submit', 'score' => 0.9], 200)]);

    expect(runRecaptcha(new RecaptchaRule('submit', 0.5), 'token'))
        ->toBe(trans('form-builder::recaptcha.validation-failed'));
})->with([
    'string false' => ['false'],
    'string true' => ['true'],
    'one' => [1],
]);
