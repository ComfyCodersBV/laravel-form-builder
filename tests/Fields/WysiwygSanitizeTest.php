<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use TranquilTools\FormBuilder\Fields\Repeater;
use TranquilTools\FormBuilder\Fields\Translatable;
use TranquilTools\FormBuilder\Fields\Wysiwyg;
use TranquilTools\FormBuilder\FormConfig;

function sanitizedBody(string $html): mixed
{
    return Wysiwyg::make('body')->sanitize()->normalizeValue($html);
}

it('stores the submitted html unchanged by default', function () {
    $html = '<p onclick="steal()">Hi</p><script>alert(1)</script>';

    expect(Wysiwyg::make('body')->normalizeValue($html))->toBe($html);
});

it('sanitizes every wysiwyg field when the config turns it on', function () {
    config()->set('form-builder.wysiwyg.sanitize', true);

    expect(Wysiwyg::make('body')->normalizeValue('<p>Hi</p><script>alert(1)</script>'))->toBe('<p>Hi</p>');
});

it('lets the field setting win over the config', function () {
    $html = '<p>Hi</p><script>alert(1)</script>';

    config()->set('form-builder.wysiwyg.sanitize', true);
    $off = Wysiwyg::make('body')->sanitize(false)->normalizeValue($html);

    config()->set('form-builder.wysiwyg.sanitize', false);
    $on = Wysiwyg::make('body')->sanitize()->normalizeValue($html);

    expect($off)->toBe($html)
        ->and($on)->toBe('<p>Hi</p>');
});

it('removes script and style elements with their content', function () {
    expect(sanitizedBody('<p>Hi</p><script>alert(1)</script><style>body{display:none}</style>'))->toBe('<p>Hi</p>');
});

it('removes event handler and style attributes', function () {
    expect(sanitizedBody('<p onclick="steal()" style="position:fixed">Hi</p><img src="https://example.com/a.png" onerror="steal()">'))
        ->toBe('<p>Hi</p><img src="https://example.com/a.png" />');
});

it('removes links with an unsafe scheme', function (string $href) {
    expect(sanitizedBody(sprintf('<p><a href="%s">Click</a></p>', $href)))->toBe('<p><a>Click</a></p>');
})->with([
    'javascript' => ['javascript:alert(1)'],
    'mixed case with spaces' => ['  JaVaScRiPt:alert(1)'],
    'data' => ['data:text/html;base64,PHNjcmlwdD4='],
    'vbscript' => ['vbscript:msgbox(1)'],
]);

it('keeps links with a safe scheme or a relative path', function (string $href) {
    $html = sprintf('<p><a href="%s">Click</a></p>', $href);

    expect(sanitizedBody($html))->toBe($html);
})->with([
    'https' => ['https://example.com/page'],
    'http' => ['http://example.com'],
    'mailto' => ['mailto:info'],
    'tel' => ['tel:0612345678'],
    'relative' => ['/contact'],
    'protocol relative' => ['//example.com/page'],
]);

it('removes embedded frames and objects', function () {
    expect(sanitizedBody('<p>Hi</p><iframe src="https://example.com"></iframe><object data="x"></object>'))->toBe('<p>Hi</p>');
});

it('keeps only safe image sources', function () {
    expect(sanitizedBody('<img src="data:image/png;base64,AAAA">'))->toBe('<img src="data:image/png;base64,AAAA" />')
        ->and(sanitizedBody('<img src="//cdn.example.com/a.png">'))->toBe('<img src="//cdn.example.com/a.png" />');
});

it('removes unsafe image sources', function (string $source) {
    expect(sanitizedBody(sprintf('<img src="%s">', $source)))->toBe('<img />');
})->with([
    'html data url' => ['data:text/html;base64,AAAA'],
    'svg data url' => ['data:image/svg+xml;base64,AAAA'],
    'javascript' => ['javascript:alert(1)'],
    'svg data url after a form feed' => ["\fdata:image/svg+xml;base64,AAAA"],
    'svg data url with a line break' => ["da\nta:image/svg+xml;base64,AAAA"],
]);

it('keeps only the quill classes for alignment, indent, size, font and direction', function () {
    expect(sanitizedBody('<p class="ql-align-center fixed inset-0">Hi</p><p class="ql-indent-2 ql-direction-rtl">Hi</p>'))
        ->toBe('<p class="ql-align-center">Hi</p><p class="ql-indent-2 ql-direction-rtl">Hi</p>')
        ->and(sanitizedBody('<p class="fixed inset-0">Hi</p><p class="ql-indent-9">Hi</p>'))
        ->toBe('<p>Hi</p><p>Hi</p>');
});

it('returns allowed markup unchanged', function () {
    $html = '<h1>Title</h1><h2>Sub</h2><h3>Small</h3>'
        .'<p class="ql-align-justify"><strong>Bold</strong><b>b</b><em>italic</em><i>i</i><u>under</u><s>strike</s><del>gone</del></p>'
        .'<p><span class="ql-size-large">Large</span><span class="ql-font-monospace">mono</span><sup>2</sup><sub>n</sub><code>code</code></p>'
        .'<ol><li class="ql-indent-1">One</li></ol><ul><li>Two</li></ul>'
        .'<blockquote>Quote</blockquote><pre data-language="plain">code</pre>'
        .'<div><a href="https://example.com" rel="noopener noreferrer" target="_blank">Link</a></div>';

    expect(sanitizedBody($html))->toBe($html);
});

it('keeps the markup quill produces', function () {
    $quill = '<h2 class="ql-align-center">Plan</h2>'
        .'<p>Hello&nbsp;<strong>world</strong></p>'
        .'<ol><li>One</li><li>Two</li></ol><ul><li>Bullet</li></ul>'
        ."<pre data-language=\"plain\">\nreturn;\n</pre>"
        .'<p><a href="https://example.com" rel="noopener noreferrer" target="_blank">Link</a></p>'
        .'<p><img src="https://example.com/a.png"></p>';

    expect(sanitizedBody($quill))->toBe(
        '<h2 class="ql-align-center">Plan</h2>'
        ."<p>Hello\u{a0}<strong>world</strong></p>"
        .'<ol><li>One</li><li>Two</li></ol><ul><li>Bullet</li></ul>'
        ."<pre data-language=\"plain\">return;\n</pre>"
        .'<p><a href="https://example.com" rel="noopener noreferrer" target="_blank">Link</a></p>'
        .'<p><img src="https://example.com/a.png" /></p>',
    );
});

it('keeps the markup trix produces', function () {
    $trix = '<div><strong>Bold</strong> <em>italic</em> <del>gone</del></div>'
        .'<h1>Heading</h1><blockquote>Quote</blockquote><pre>code</pre>'
        .'<ul><li>One</li></ul><ol><li>Two</li></ol>'
        .'<div><a href="https://example.com">Link</a><br>Next line</div>';

    expect(sanitizedBody($trix))->toBe(str_replace('<br>', '<br />', $trix));
});

it('does not cut off long content', function () {
    $html = str_repeat('<p>Paragraph</p>', 3000);

    expect(sanitizedBody($html))->toBe($html);
});

it('passes null, an empty string and non-string values through', function (mixed $value) {
    expect(Wysiwyg::make('body')->sanitize()->normalizeValue($value))->toBe($value);
})->with([
    'null' => [null],
    'empty string' => [''],
    'integer' => [12],
    'array' => [['<script>alert(1)</script>']],
]);

it('uses the sanitizer config set on the field', function () {
    $config = (new HtmlSanitizerConfig)->allowElement('p');

    expect(Wysiwyg::make('body')->sanitizer($config)->normalizeValue('<p><strong>Hi</strong></p>'))->toBe('<p></p>');
});

it('uses a sanitizer config from a callable or class in the config file', function (mixed $sanitizer) {
    config()->set('form-builder.wysiwyg.sanitize', true);
    config()->set('form-builder.wysiwyg.sanitizer', $sanitizer);

    expect(Wysiwyg::make('body')->normalizeValue('<p><strong>Hi</strong></p><hr>'))->toBe('<p><strong>Hi</strong></p><hr />');
})->with([
    'callable' => [fn () => fn (): HtmlSanitizerConfig => Wysiwyg::defaultSanitizerConfig()->allowElement('hr')],
    'invokable class' => [WysiwygHorizontalRuleSanitizerConfig::class],
]);

it('refuses a configured sanitizer that does not return a sanitizer config', function () {
    config()->set('form-builder.wysiwyg.sanitizer', fn (): string => 'nope');

    Wysiwyg::make('body')->sanitize()->normalizeValue('<p>Hi</p>');
})->throws(InvalidArgumentException::class);

it('validates the submitted html and returns the sanitized html', function () {
    $form = FormConfig::make([
        Wysiwyg::make('body')->sanitize()->rules(['required', 'string']),
        Wysiwyg::make('intro')->sanitize()->rules(['required', 'string']),
    ]);

    $validated = $form->validate(Request::create('/', 'POST', [
        'body' => '<p>Hi</p><script>alert(1)</script>',
        'intro' => '<script>alert(1)</script>',
    ]));

    expect($validated)->toBe([
        'body' => '<p>Hi</p>',
        'intro' => '',
    ]);
});

it('sanitizes a wysiwyg field inside a repeater and a translatable field', function () {
    config()->set('form-builder.translatable.locales', [
        'nl',
        'en',
    ]);

    $form = FormConfig::make([
        Repeater::make('blocks')->fields([
            Wysiwyg::make('body')->sanitize(),
        ]),
        Translatable::make('intro')->field(Wysiwyg::make('intro')->sanitize()),
    ]);

    $validated = $form->validate(Request::create('/', 'POST', [
        'blocks' => [
            [
                'body' => '<p>Row</p><script>alert(1)</script>',
            ],
        ],
        'intro' => [
            'nl' => '<p>Hallo</p><script>alert(1)</script>',
            'en' => null,
        ],
    ]));

    expect($validated)->toEqual([
        'blocks' => [
            [
                'body' => '<p>Row</p>',
            ],
        ],
        'intro' => [
            'nl' => '<p>Hallo</p>',
            'en' => null,
        ],
    ]);
});

class WysiwygHorizontalRuleSanitizerConfig
{
    public function __invoke(): HtmlSanitizerConfig
    {
        return Wysiwyg::defaultSanitizerConfig()->allowElement('hr');
    }
}
