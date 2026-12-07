<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * @internal
 */
class WysiwygAttributeSanitizer implements AttributeSanitizerInterface
{
    private const ALLOWED_DATA_IMAGE_PATTERN = '/^data:image\/(png|jpeg|gif|webp)[;,]/i';

    private const ALLOWED_CLASS_PATTERN = '/^ql-(align-(center|right|justify)|indent-[1-8]|size-(small|large|huge)|font-(serif|monospace)|direction-rtl)$/';

    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): ?array
    {
        return [
            'class',
            'src',
        ];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        if ($attribute === 'src') {
            return $this->isAllowedImageSource($value) ? $value : null;
        }

        $classes = preg_split('/\s+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $allowedClasses = preg_grep(self::ALLOWED_CLASS_PATTERN, $classes) ?: [];

        if ($allowedClasses === []) {
            return null;
        }

        return implode(' ', $allowedClasses);
    }

    private function isAllowedImageSource(string $source): bool
    {
        $trimmedSource = trim($source);

        if (str_starts_with(strtolower($trimmedSource), 'data:')) {
            return preg_match(self::ALLOWED_DATA_IMAGE_PATTERN, $trimmedSource) === 1;
        }

        return SafeHref::isSafe($source);
    }
}
