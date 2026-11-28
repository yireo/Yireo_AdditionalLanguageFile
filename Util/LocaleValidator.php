<?php
declare(strict_types=1);

namespace Yireo\AdditionalLanguageFile\Util;

class LocaleValidator
{
    private const LOCALE_PATTERN = '/^[a-z]{2,3}(_[A-Za-z0-9]{2,4}){0,2}\z/';

    public function isValid(string $locale): bool
    {
        return preg_match(self::LOCALE_PATTERN, $locale) === 1;
    }
}
