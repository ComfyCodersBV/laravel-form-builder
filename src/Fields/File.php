<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder\Fields;

use Stringable;
use TranquilTools\FormBuilder\Fields\Traits\HasMultiple;
use TranquilTools\FormBuilder\Fields\Traits\HasRemoveFlag;
use TranquilTools\FormBuilder\SafeHref;

class File extends BaseField
{
    use HasMultiple;
    use HasRemoveFlag {
        nestedRules as removeFlagRules;
    }

    protected string $type = 'file';

    protected ?string $mimetypesRule = null;

    public function accept(array|string ...$mimetypes): static
    {
        $mimetypes = array_merge(...array_map(fn ($m) => (array) $m, $mimetypes));

        $this->attributes['accept'] = $mimetypes;

        $this->rules = $this->withoutMimetypesRule($this->rules);
        $this->mimetypesRule = 'mimetypes:'.implode(',', $mimetypes);
        $this->rules[] = $this->mimetypesRule;

        return $this;
    }

    public function getRules(): array
    {
        $rules = $this->isMultiple()
            ? $this->withoutMimetypesRule(parent::getRules())
            : parent::getRules();

        if ($rules === [] || in_array('required', $rules, true) || in_array('nullable', $rules, true)) {
            return $rules;
        }

        return [
            'nullable',
            ...$rules,
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function nestedRules(): array
    {
        $rules = $this->removeFlagRules();
        $entryRules = $this->entryRules();
        $name = $this->getName();

        if ($entryRules === [] || is_null($name) || $name === '') {
            return $rules;
        }

        return [
            ...$rules,
            "{$name}.*" => $entryRules,
        ];
    }

    /**
     * @return array<int, mixed>
     */
    protected function entryRules(): array
    {
        if (! $this->isMultiple() || is_null($this->mimetypesRule)) {
            return [];
        }

        return [
            $this->mimetypesRule,
        ];
    }

    protected static function safeFileUrl(mixed $url): ?string
    {
        if (! is_string($url) && ! $url instanceof Stringable) {
            return null;
        }

        $url = (string) $url;

        return $url !== '' && SafeHref::isSafeFileUrl($url) ? $url : null;
    }

    protected static function fileNameOf(string $url): string
    {
        return basename((string) parse_url($url, PHP_URL_PATH));
    }

    protected function isMultiple(): bool
    {
        return ($this->attributes['multiple'] ?? false) === true;
    }

    /**
     * @param  array<int, mixed>  $rules
     * @return array<int, mixed>
     */
    private function withoutMimetypesRule(array $rules): array
    {
        if (is_null($this->mimetypesRule)) {
            return $rules;
        }

        return array_values(array_filter($rules, fn (mixed $rule): bool => $rule !== $this->mimetypesRule));
    }

    public function current(?string $url, ?string $name = null): static
    {
        $url = self::safeFileUrl($url);

        if (is_null($url)) {
            unset($this->attributes['currentUrl'], $this->attributes['currentName']);

            return $this;
        }

        $this->attributes['currentUrl'] = $url;
        $this->attributes['currentName'] = $name ?? self::fileNameOf($url);

        return $this;
    }

    public function preview(bool $preview = true): static
    {
        $this->attributes['preview'] = $preview;

        return $this;
    }
}
