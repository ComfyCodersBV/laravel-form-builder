<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder;

class SafeHref
{
    private const SAFE_SCHEMES = [
        'http',
        'https',
        'mailto',
        'tel',
    ];

    private const SAFE_DATA_IMAGE_PATTERN = '/^data:image\/(png|jpeg|gif|webp|avif|bmp|x-icon)[;,]/i';

    public static function isSafe(mixed $href): bool
    {
        if (! is_string($href)) {
            return false;
        }

        $href = self::normalize($href);

        if ($href === '') {
            return false;
        }

        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $href) !== 1) {
            return true;
        }

        $scheme = strtolower(strstr($href, ':', true) ?: '');

        return in_array($scheme, self::SAFE_SCHEMES, true);
    }

    public static function isSafeFileUrl(mixed $url): bool
    {
        if (! is_string($url)) {
            return false;
        }

        $url = self::normalize($url);

        if (str_starts_with(strtolower($url), 'data:')) {
            return preg_match(self::SAFE_DATA_IMAGE_PATTERN, $url) === 1;
        }

        return self::isSafe($url);
    }

    private static function normalize(string $href): string
    {
        return (string) preg_replace('/[\t\n\r]/', '', trim($href, "\x00..\x20"));
    }
}
