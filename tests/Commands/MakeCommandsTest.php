<?php

declare(strict_types=1);

use App\Http\Requests\PreparingFormRequest;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use TranquilTools\FormBuilder\Tests\Fixtures\PreparingForm;

afterEach(function () {
    File::delete(app_path('Forms/ContactForm.php'));
    File::delete(app_path('Http/Requests/ContactFormRequest.php'));
    File::delete(app_path('Http/Requests/PreparingFormRequest.php'));
});

it('generates a form class', function () {
    $this->artisan('make:form', [
        'name' => 'ContactForm',
        '--request' => true,
        '--force' => true,
    ])->assertSuccessful();

    $path = app_path('Forms/ContactForm.php');

    expect(File::exists($path))->toBeTrue()
        ->and(File::get($path))->toContain('class ContactForm');
});

it('generates the accompanying form request', function () {
    $this->artisan('make:form', [
        'name' => 'ContactForm',
        '--request' => true,
        '--force' => true,
    ])->assertSuccessful();

    $path = app_path('Http/Requests/ContactFormRequest.php');

    expect(File::exists($path))->toBeTrue()
        ->and(File::get($path))->toContain('class ContactFormRequest');
});

it('generates a standalone form request', function () {
    $this->artisan('make:form-request', [
        'name' => 'ContactFormRequest',
    ])->assertSuccessful();

    $contents = File::get(app_path('Http/Requests/ContactFormRequest.php'));

    expect($contents)->toContain('use TranquilTools\\FormBuilder\\Concerns\\UsesForm;')
        ->and($contents)->toContain('use TranquilTools\\FormBuilder\\FormConfig;')
        ->and($contents)->toContain('use UsesForm;')
        ->and($contents)->toContain('::make();')
        ->and($contents)->toContain('public function authorize(): bool')
        ->and($contents)->toContain('protected function form(): FormConfig')
        ->and($contents)->not->toContain('function rules(');
});

it('generates a form request that prepares and normalizes the input of its form', function () {
    $this->artisan('make:form-request', [
        'name' => 'PreparingFormRequest',
        '--form' => 'App\\Forms\\PreparingForm',
    ])->assertSuccessful();

    class_alias(PreparingForm::class, 'App\\Forms\\PreparingForm');

    require_once app_path('Http/Requests/PreparingFormRequest.php');

    Route::post('/generated-preparing', fn (PreparingFormRequest $request) => response()->json($request->validated()));

    $this->postJson('/generated-preparing', [
        'code' => 'abc',
        'labels' => 'red, blue',
        'body' => '<p>Hi</p><script>alert(1)</script>',
    ])
        ->assertOk()
        ->assertExactJson([
            'code' => 'ABC',
            'labels' => ['red', 'blue'],
            'body' => '<p>Hi</p>',
        ]);
});
