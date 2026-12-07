<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder\Fields;

use InvalidArgumentException;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use TranquilTools\FormBuilder\WysiwygAttributeSanitizer;

class Wysiwyg extends BaseField
{
    public const DEFAULT_PROFILES = [
        'email' => [
            'bold',
            'italic',
            'underline',
            'link',
            'list',
            'blockquote',
        ],
    ];

    protected string $type = 'wysiwyg';

    protected bool $hasExplicitOptions = false;

    protected ?string $profile = null;

    /** @var list<string> */
    protected array $features = [];

    protected ?bool $sanitize = null;

    protected ?HtmlSanitizerConfig $sanitizerConfig = null;

    private ?HtmlSanitizer $htmlSanitizer = null;

    public function __construct()
    {
        $this->editor(config('form-builder.wysiwyg.default-editor'));
    }

    public function editor(string $editor = 'quill'): static
    {
        $this->attributes['editor'] = $editor;

        if (! $this->hasExplicitOptions) {
            $this->loadOptionsFromConfig($editor);
        }

        return $this;
    }

    public function options(array $options): static
    {
        $this->attributes['options'] = $options;
        $this->hasExplicitOptions = true;

        return $this;
    }

    public function profile(string $profile): static
    {
        $features = config("form-builder.wysiwyg.profiles.{$profile}") ?? self::DEFAULT_PROFILES[$profile] ?? null;

        if (! is_array($features)) {
            throw new InvalidArgumentException(sprintf(
                'The WYSIWYG profile [%s] is not defined in form-builder.wysiwyg.profiles.',
                $profile,
            ));
        }

        $this->profile = $profile;
        $this->features = array_values(array_unique(array_filter($features, 'is_string')));

        return $this;
    }

    public function sanitize(bool $sanitize = true): static
    {
        $this->sanitize = $sanitize;
        $this->htmlSanitizer = null;

        return $this;
    }

    public function sanitizer(HtmlSanitizerConfig $config): static
    {
        $this->sanitizerConfig = $config;
        $this->sanitize = true;
        $this->htmlSanitizer = null;

        return $this;
    }

    public static function defaultSanitizerConfig(): HtmlSanitizerConfig
    {
        $classAttribute = [
            'class',
        ];

        return (new HtmlSanitizerConfig)
            ->withMaxInputLength(-1)
            ->allowElement('p', $classAttribute)
            ->allowElement('div', $classAttribute)
            ->allowElement('h1', $classAttribute)
            ->allowElement('h2', $classAttribute)
            ->allowElement('h3', $classAttribute)
            ->allowElement('blockquote', $classAttribute)
            ->allowElement('pre', [
                'class',
                'data-language',
            ])
            ->allowElement('ul')
            ->allowElement('ol')
            ->allowElement('li', $classAttribute)
            ->allowElement('span', $classAttribute)
            ->allowElement('strong')
            ->allowElement('b')
            ->allowElement('em')
            ->allowElement('i')
            ->allowElement('u')
            ->allowElement('s')
            ->allowElement('del')
            ->allowElement('sub')
            ->allowElement('sup')
            ->allowElement('code')
            ->allowElement('br')
            ->allowElement('a', [
                'href',
                'rel',
                'target',
            ])
            ->allowElement('img', [
                'alt',
                'src',
            ])
            ->allowLinkSchemes([
                'http',
                'https',
                'mailto',
                'tel',
            ])
            ->allowRelativeLinks()
            ->allowMediaSchemes([
                'http',
                'https',
                'data',
            ])
            ->allowRelativeMedias()
            ->withAttributeSanitizer(new WysiwygAttributeSanitizer);
    }

    public function normalizeValue(mixed $value): mixed
    {
        if (! is_string($value) || $value === '' || ! $this->sanitizes()) {
            return $value;
        }

        $this->htmlSanitizer ??= new HtmlSanitizer($this->sanitizerConfig());

        return $this->htmlSanitizer->sanitize($value);
    }

    public function toSchema(): array
    {
        $schema = parent::toSchema();

        if (is_null($this->profile)) {
            return $schema;
        }

        return array_merge($schema, [
            'profile' => $this->profile,
            'features' => $this->features,
            'options' => $this->hasExplicitOptions ? $schema['options'] : [],
        ]);
    }

    private function loadOptionsFromConfig(string $editor): void
    {
        $config = config('form-builder.wysiwyg.editors') ?? [];

        if (! is_array($config) || ! array_key_exists($editor, $config)) {
            unset($this->attributes['options']);

            return;
        }

        $entry = $config[$editor];

        if (! is_array($entry)) {
            $this->attributes['options'] = [];

            return;
        }

        $this->attributes['options'] = $entry['options'] ?? [];
    }

    private function sanitizes(): bool
    {
        return $this->sanitize ?? (bool) config('form-builder.wysiwyg.sanitize', false);
    }

    private function sanitizerConfig(): HtmlSanitizerConfig
    {
        if (! is_null($this->sanitizerConfig)) {
            return $this->sanitizerConfig;
        }

        $configured = config('form-builder.wysiwyg.sanitizer');

        if (is_null($configured)) {
            return self::defaultSanitizerConfig();
        }

        if (is_string($configured) && class_exists($configured)) {
            $configured = app($configured);
        }

        $config = is_callable($configured) ? $configured() : null;

        if (! $config instanceof HtmlSanitizerConfig) {
            throw new InvalidArgumentException(sprintf(
                'The form-builder.wysiwyg.sanitizer config must be a callable or invokable class that returns an %s.',
                HtmlSanitizerConfig::class,
            ));
        }

        return $config;
    }
}
