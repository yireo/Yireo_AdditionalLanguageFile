<?php
declare(strict_types=1);

namespace Yireo\AdditionalLanguageFile\Test\Unit\Util;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\AdditionalLanguageFile\Util\LocaleValidator;

class LocaleValidatorTest extends TestCase
{
    #[DataProvider('getValidLocales')]
    public function testIfValidLocalesPass(string $locale): void
    {
        $this->assertTrue((new LocaleValidator())->isValid($locale));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function getValidLocales(): array
    {
        return [
            'language only' => ['en'],
            'english' => ['en_US'],
            'dutch' => ['nl_NL'],
            'german' => ['de_DE'],
            'three letter language' => ['fil_PH'],
            'script and region' => ['zh_Hans_CN'],
            'latin serbian' => ['sr_Latn_RS'],
        ];
    }

    #[DataProvider('getInvalidLocales')]
    public function testIfInvalidLocalesFail(string $locale): void
    {
        $this->assertFalse((new LocaleValidator())->isValid($locale));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function getInvalidLocales(): array
    {
        return [
            'empty' => [''],
            'path traversal' => ['../../../etc/en_US'],
            'path traversal suffix' => ['en_US/../x'],
            'file extension' => ['en_US.csv'],
            'uppercase language' => ['EN_US'],
            'space' => ['en US'],
            'too many parts' => ['en_US_a_b_c'],
            'too short language' => ['e'],
            'too long language' => ['engl_US'],
            'trailing newline' => ["en_US\n"],
            'leading newline' => ["\nen_US"],
            'null byte' => ["en_US\0"],
        ];
    }
}
