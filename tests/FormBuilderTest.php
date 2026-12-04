<?php

declare(strict_types=1);

use TranquilTools\FormBuilder\FormBuilder;

it('returns an empty string when recaptcha is disabled', function () {
    config()->set('form-builder.recaptcha.enabled', false);
    config()->set('form-builder.recaptcha.site_key', 'site-key');

    expect((new FormBuilder)->recaptchaJs()->toHtml())->toBe('');
});

it('returns an empty string when no site key is set', function () {
    config()->set('form-builder.recaptcha.enabled', true);
    config()->set('form-builder.recaptcha.site_key', '');

    expect((new FormBuilder)->recaptchaJs()->toHtml())->toBe('');
});

it('renders the recaptcha script tag with the site key', function () {
    config()->set('form-builder.recaptcha.enabled', true);
    config()->set('form-builder.recaptcha.site_key', 'site-key-123');

    expect((new FormBuilder)->recaptchaJs()->toHtml())
        ->toBe('<script src="https://www.google.com/recaptcha/api.js?render=site-key-123"></script>');
});

it('encodes the site key in the recaptcha script url', function () {
    config()->set('form-builder.recaptcha.enabled', true);
    config()->set('form-builder.recaptcha.site_key', 'key"></script><script>alert(1)</script>&x=1');

    expect((new FormBuilder)->recaptchaJs()->toHtml())
        ->toBe('<script src="https://www.google.com/recaptcha/api.js?render=key%22%3E%3C%2Fscript%3E%3Cscript%3Ealert%281%29%3C%2Fscript%3E%26x%3D1"></script>');
});
