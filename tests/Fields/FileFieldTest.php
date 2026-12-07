<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use TranquilTools\FormBuilder\Fields\File;
use TranquilTools\FormBuilder\Fields\Files;
use TranquilTools\FormBuilder\FormConfig;

it('renders the file type', function () {
    expect(File::make('avatar')->toSchema()['type'])->toBe('file');
});

it('sets the accept attribute and a mimetypes rule', function () {
    $schema = File::make('doc')->accept('application/pdf', 'image/png')->toSchema();

    expect($schema['accept'])->toBe(['application/pdf', 'image/png'])
        ->and($schema['rules'])->toBe(['nullable', 'mimetypes:application/pdf,image/png']);
});

it('accepts mimetypes passed as an array', function () {
    $schema = File::make('doc')->accept(['image/jpeg', 'image/png'])->toSchema();

    expect($schema['accept'])->toBe(['image/jpeg', 'image/png'])
        ->and($schema['rules'])->toBe(['nullable', 'mimetypes:image/jpeg,image/png']);
});

it('flags multiple selection', function () {
    expect(File::make('photos')->multiple()->toSchema()['multiple'])->toBeTrue();
});

it('Files is a multiple file field', function () {
    $schema = Files::make('attachments')->toSchema();

    expect($schema['type'])->toBe('file')
        ->and($schema['multiple'])->toBeTrue();
});

it('describes the current file', function () {
    $schema = File::make('avatar')->current('https://cdn.test/avatars/jane.jpg?v=2')->toSchema();

    expect($schema['currentUrl'])->toBe('https://cdn.test/avatars/jane.jpg?v=2')
        ->and($schema['currentName'])->toBe('jane.jpg')
        ->and(File::make('avatar')->current('/files/a.pdf', 'Contract.pdf')->toSchema()['currentName'])->toBe('Contract.pdf')
        ->and(File::make('avatar')->current(null)->toSchema())->not->toHaveKey('currentUrl');
});

it('turns the image preview off', function () {
    expect(File::make('avatar')->preview(false)->toSchema()['preview'])->toBeFalse();
});

it('sends and validates a remove flag', function () {
    $field = File::make('avatar')->removable();

    expect($field->toSchema()['removeFlag'])->toBe('remove_avatar')
        ->and($field->nestedRules())->toBe(['remove_avatar' => ['nullable', 'boolean']])
        ->and(File::make('avatar')->removable(true, 'drop_avatar')->getRemoveFlag())->toBe('drop_avatar')
        ->and(File::make('avatar')->toSchema())->not->toHaveKey('removeFlag')
        ->and(File::make('avatar')->nestedRules())->toBe([]);
});

it('reads the remove flag from the request', function () {
    $field = File::make('avatar')->removable();

    expect($field->removalRequested(Request::create('/', 'POST', ['remove_avatar' => '1'])))->toBeTrue()
        ->and($field->removalRequested(Request::create('/', 'POST', ['remove_avatar' => '0'])))->toBeFalse()
        ->and(File::make('avatar')->removalRequested(Request::create('/', 'POST', ['remove_avatar' => '1'])))->toBeFalse();
});

it('validates the remove flag through the form', function () {
    $validated = FormConfig::make([File::make('avatar')->removable()])
        ->validate(Request::create('/', 'POST', ['remove_avatar' => true]));

    expect($validated)->toBe(['remove_avatar' => true]);
});

it('describes a list of current files', function () {
    $schema = Files::make('attachments')
        ->current([
            ['key' => 0, 'name' => 'offerte.pdf', 'size' => 81234, 'url' => 'https://cdn.test/files/offerte.pdf'],
            ['key' => 'logo', 'url' => 'https://cdn.test/files/logo.png?v=3'],
        ])
        ->toSchema();

    expect($schema['currentFiles'])->toBe([
        ['key' => '0', 'name' => 'offerte.pdf', 'size' => 81234, 'url' => 'https://cdn.test/files/offerte.pdf'],
        ['key' => 'logo', 'name' => 'logo.png', 'url' => 'https://cdn.test/files/logo.png?v=3'],
    ])
        ->and($schema)->not->toHaveKey('currentUrl')
        ->and(Files::make('attachments')->current([])->toSchema())->not->toHaveKey('currentFiles');
});

it('keeps the single current file on a Files field given a url', function () {
    $schema = Files::make('attachments')->current('/files/a.pdf', 'Contract.pdf')->toSchema();

    expect($schema['currentUrl'])->toBe('/files/a.pdf')
        ->and($schema['currentName'])->toBe('Contract.pdf')
        ->and($schema)->not->toHaveKey('currentFiles');
});

it('validates removal keys against the current files', function () {
    $field = Files::make('attachments')
        ->current([
            ['key' => 'a', 'name' => 'a.pdf'],
            ['key' => 'b', 'name' => 'b.pdf'],
        ])
        ->removable();

    $form = FormConfig::make([$field]);

    expect($field->toSchema()['removeFlag'])->toBe('remove_attachments')
        ->and(array_keys($field->nestedRules()))->toBe(['remove_attachments', 'remove_attachments.*'])
        ->and($field->nestedRules()['remove_attachments'])->toBe(['nullable', 'array'])
        ->and($form->validate(Request::create('/', 'POST', ['remove_attachments' => ['b']])))->toBe(['remove_attachments' => ['b']])
        ->and(fn () => $form->validate(Request::create('/', 'POST', ['remove_attachments' => ['c']])))->toThrow(ValidationException::class)
        ->and(fn () => $form->validate(Request::create('/', 'POST', ['remove_attachments' => '1'])))->toThrow(ValidationException::class);
});

it('reads the removed keys from the request', function () {
    $field = Files::make('attachments')
        ->current([
            ['key' => 'a', 'name' => 'a.pdf'],
            ['key' => 'b', 'name' => 'b.pdf'],
        ])
        ->removable();

    $request = Request::create('/', 'POST', ['remove_attachments' => ['b', 'unknown']]);

    expect($field->removedKeys($request))->toBe(['b'])
        ->and($field->removalRequested($request))->toBeTrue()
        ->and($field->removedKeys(Request::create('/', 'POST')))->toBe([])
        ->and($field->removalRequested(Request::create('/', 'POST')))->toBeFalse();
});

it('reads no removed keys for a single current file', function () {
    $field = File::make('avatar')->current('/files/a.jpg')->removable();

    $request = Request::create('/', 'POST', ['remove_avatar' => '1']);

    expect($field->removedKeys($request))->toBe([])
        ->and($field->removalRequested($request))->toBeTrue()
        ->and($field->nestedRules())->toBe(['remove_avatar' => ['nullable', 'boolean']]);
});

it('validates every uploaded file with the file rules', function () {
    $field = Files::make('attachments')
        ->rules(['required', 'array'])
        ->fileRules(['file', 'max:10'], 'mimes:pdf');

    $form = FormConfig::make([$field]);

    expect($form->getRules())->toBe([
        'attachments' => ['required', 'array'],
        'attachments.*' => ['file', 'max:10', 'mimes:pdf'],
    ])
        ->and($field->toSchema()['rules'])->toBe(['required', 'array'])
        ->and(Files::make('attachments')->nestedRules())->toBe([]);

    $request = Request::create('/', 'POST', files: [
        'attachments' => [
            UploadedFile::fake()->create('report.pdf', 5, 'application/pdf'),
            UploadedFile::fake()->create('photo.png', 50, 'image/png'),
        ],
    ]);

    try {
        $form->validate($request);
        $this->fail('The second file should not pass.');
    } catch (ValidationException $exception) {
        expect(array_keys($exception->errors()))->toBe(['attachments.1']);
    }
});

it('keeps the remove flag rules next to the file rules', function () {
    $rules = Files::make('attachments')
        ->current([['key' => 'a', 'name' => 'a.pdf']])
        ->removable()
        ->fileRules(['file'])
        ->nestedRules();

    expect(array_keys($rules))->toBe(['remove_attachments', 'remove_attachments.*', 'attachments.*']);
});

it('drops a current file url a browser would run as a script', function (string $url) {
    $schema = File::make('avatar')->current($url)->toSchema();

    expect($schema)->not->toHaveKey('currentUrl')
        ->and($schema)->not->toHaveKey('currentName');
})->with([
    'javascript' => ['javascript:alert(1)'],
    'a tab inside the scheme' => ["java\tscript:alert(1)"],
    'html data' => ['data:text/html,<script>alert(1)</script>'],
    'html data after a control character' => ["\x0cdata:text/html,x"],
    'a leading form feed' => ["\x0cjavascript:alert(1)"],
]);

it('keeps a raster image data url in any case', function (string $url) {
    expect(File::make('avatar')->current($url)->toSchema()['currentUrl'])->toBe($url);
})->with([
    'png' => ['data:image/png;base64,AAAA'],
    'upper case png' => ['DATA:IMAGE/PNG;base64,AAAA'],
    'jpeg' => ['data:image/jpeg;base64,AAAA'],
    'gif' => ['data:image/gif;base64,AAAA'],
    'webp' => ['data:image/webp;base64,AAAA'],
    'avif' => ['data:image/avif;base64,AAAA'],
    'bmp' => ['data:image/bmp;base64,AAAA'],
    'icon' => ['data:image/x-icon;base64,AAAA'],
]);

it('drops an svg data url that can carry a script', function (string $url) {
    $schema = File::make('avatar')->current($url)->toSchema();

    expect($schema)->not->toHaveKey('currentUrl')
        ->and($schema)->not->toHaveKey('currentName');
})->with([
    'svg' => ['data:image/svg+xml;base64,PHN2Zz48L3N2Zz4='],
    'upper case svg' => ['DATA:image/SVG+xml;base64,PHN2Zz48L3N2Zz4='],
    'svg with a charset' => ['data:image/svg+xml;charset=utf-8,<svg onload="alert(1)"/>'],
    'svg after a leading space' => [' data:image/svg+xml,<svg/>'],
    'svg with a tab inside the type' => ["data:image/sv\tg+xml,<svg/>"],
    'svg without a subtype suffix' => ['data:image/svg,<svg/>'],
    'png prefix of an svg type' => ['data:image/png+svg,<svg/>'],
    'image type without data' => ['data:image/,<svg/>'],
]);

it('lists a current file without an svg data url', function () {
    $schema = Files::make('attachments')
        ->current([
            ['key' => 'a', 'name' => 'a.svg', 'url' => 'data:image/svg+xml,<svg/>'],
        ])
        ->toSchema();

    expect($schema['currentFiles'])->toBe([
        ['key' => 'a', 'name' => 'a.svg'],
    ]);
});

it('keeps a url given as a stringable on a current file', function () {
    $schema = Files::make('attachments')
        ->current([['key' => 'a', 'name' => 'a.pdf', 'url' => str('/files/a.pdf')]])
        ->toSchema();

    expect($schema['currentFiles'][0]['url'])->toBe('/files/a.pdf');
});

it('lists a current file without a url that is not text', function (mixed $url) {
    $schema = Files::make('attachments')
        ->current([['key' => 'a', 'name' => 'a.pdf', 'url' => $url]])
        ->toSchema();

    expect($schema['currentFiles'][0])->toBe(['key' => 'a', 'name' => 'a.pdf']);
})->with([
    'a list' => [['/files/a.pdf']],
    'an object' => [new stdClass],
]);

it('keeps an image data url as the current file', function () {
    expect(File::make('avatar')->current('data:image/png;base64,AAAA', 'avatar.png')->toSchema()['currentUrl'])
        ->toBe('data:image/png;base64,AAAA');
});

it('lists a current file without a url a browser would run as a script', function () {
    $schema = Files::make('attachments')
        ->current([
            ['key' => 'a', 'name' => 'a.pdf', 'url' => 'javascript:alert(1)'],
            ['key' => 'b', 'name' => 'b.pdf', 'url' => '/files/b.pdf'],
        ])
        ->toSchema();

    expect($schema['currentFiles'])->toBe([
        ['key' => 'a', 'name' => 'a.pdf'],
        ['key' => 'b', 'name' => 'b.pdf', 'url' => '/files/b.pdf'],
    ]);
});

it('validates the accepted mimetypes on each file of a multiple upload', function (File $field) {
    $form = FormConfig::make([$field]);

    expect($form->getRules())->toBe([
        'photos' => [],
        'photos.*' => ['mimetypes:image/png'],
    ])
        ->and($field->toSchema()['accept'])->toBe(['image/png'])
        ->and($field->toSchema()['rules'])->toBe([]);

    $request = Request::create('/', 'POST', files: [
        'photos' => [
            UploadedFile::fake()->create('a.png', 5, 'image/png'),
            UploadedFile::fake()->create('b.png', 5, 'image/png'),
        ],
    ]);

    expect(array_keys($form->validate($request)))->toBe(['photos']);
})->with([
    'Files' => fn () => Files::make('photos')->accept('image/png'),
    'File multiple, accept first' => fn () => File::make('photos')->accept('image/png')->multiple(),
    'File multiple, accept last' => fn () => File::make('photos')->multiple()->accept('image/png'),
]);

it('puts the accepted mimetypes after the file rules of each file', function () {
    $rules = Files::make('photos')
        ->accept('image/png')
        ->fileRules(['file', 'max:10'])
        ->nestedRules();

    expect($rules)->toBe([
        'photos.*' => ['file', 'max:10', 'mimetypes:image/png'],
    ]);
});

it('rejects a file of another type in a multiple upload', function () {
    $form = FormConfig::make([Files::make('photos')->accept('image/png')]);

    $request = Request::create('/', 'POST', files: [
        'photos' => [
            UploadedFile::fake()->create('a.png', 5, 'image/png'),
            UploadedFile::fake()->create('b.pdf', 5, 'application/pdf'),
        ],
    ]);

    try {
        $form->validate($request);
        $this->fail('The pdf should not pass.');
    } catch (ValidationException $exception) {
        expect(array_keys($exception->errors()))->toBe(['photos.1']);
    }
});

it('replaces the mimetypes rule when accept is called again', function () {
    expect(File::make('doc')->accept('image/png')->accept('application/pdf')->getRules())
        ->toBe(['nullable', 'mimetypes:application/pdf'])
        ->and(Files::make('docs')->accept('image/png')->accept('application/pdf')->nestedRules())
        ->toBe(['docs.*' => ['mimetypes:application/pdf']]);
});

it('lets an optional file field stay empty', function (mixed $empty) {
    $form = FormConfig::make([File::make('doc')->accept('application/pdf')]);

    expect($form->getRules())->toBe(['doc' => ['nullable', 'mimetypes:application/pdf']])
        ->and($form->validate(Request::create('/', 'POST', ['doc' => $empty])))->toBe(['doc' => $empty]);
})->with([
    'null' => [null],
    'an empty string' => [''],
]);

it('keeps a required file field required', function () {
    $form = FormConfig::make([File::make('doc')->required()->accept('application/pdf')]);

    expect($form->getRules())->toBe(['doc' => ['required', 'mimetypes:application/pdf']])
        ->and(fn () => $form->validate(Request::create('/', 'POST', ['doc' => null])))->toThrow(ValidationException::class);
});

it('adds nullable only to a file field with rules that is not required', function () {
    expect(File::make('doc')->getRules())->toBe([])
        ->and(File::make('doc')->rules(['nullable', 'max:10'])->getRules())->toBe(['nullable', 'max:10'])
        ->and(Files::make('docs')->rules(['array'])->getRules())->toBe(['nullable', 'array'])
        ->and(File::make('doc')->rules(['required_if:kind,upload', 'max:10'])->getRules())->toBe(['nullable', 'required_if:kind,upload', 'max:10']);
});
