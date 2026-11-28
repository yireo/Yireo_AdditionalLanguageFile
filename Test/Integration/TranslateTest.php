<?php
declare(strict_types=1);

namespace Yireo\AdditionalLanguageFile\Test\Integration;

use Magento\Framework\App\Cache\Type\Translate as TranslateCache;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\View\FileSystem as ViewFileSystem;
use Magento\Translation\Model\ResourceModel\StringUtils;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\AdditionalLanguageFile\Rewrite\Translate;

/**
 * @magentoAppArea frontend
 */
class TranslateTest extends TestCase
{
    /**
     * @var string[]
     */
    private array $tempFiles = [];

    /**
     * @var array<int, array{file: string, params: array<string, mixed>}>
     */
    private array $requestedFiles = [];

    protected function setUp(): void
    {
        $this->tempFiles = [];
        $this->requestedFiles = [];
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $tempFile) {
            if (is_file($tempFile)) {
                unlink($tempFile);
            }
        }
    }

    public function testIfAdditionalFileOverridesTranslations(): void
    {
        $translate = $this->createTranslate(null, ['Yireo ALF Original' => 'Yireo ALF Override']);
        $translate->setLocale('en_US');
        $translate->loadData('frontend', true);

        $this->assertSame('Yireo ALF Override', $translate->getData()['Yireo ALF Original'] ?? null);

        $additionalRequests = $this->getAdditionalRequests();
        $this->assertCount(1, $additionalRequests);
        $this->assertSame('i18n/en_US_additional.csv', $additionalRequests[0]['file']);
        $this->assertSame('frontend', $additionalRequests[0]['params']['area'] ?? null);
        $this->assertSame('en_US', $additionalRequests[0]['params']['locale'] ?? null);
        $this->assertArrayHasKey('theme', $additionalRequests[0]['params']);
    }

    public function testIfAdditionalFileIsMergedOnTopOfThemeFile(): void
    {
        $translate = $this->createTranslate(
            ['Yireo ALF A' => 'Theme A', 'Yireo ALF B' => 'Theme B'],
            ['Yireo ALF A' => 'Additional A']
        );
        $translate->setLocale('en_US');
        $translate->loadData('frontend', true);

        $data = $translate->getData();
        $this->assertSame('Additional A', $data['Yireo ALF A'] ?? null);
        $this->assertSame('Theme B', $data['Yireo ALF B'] ?? null);
    }

    public function testIfAdditionalFileCanRevertThemeTranslation(): void
    {
        $translate = $this->createTranslate(
            ['Yireo ALF A' => 'Theme A'],
            ['Yireo ALF A' => 'Yireo ALF A']
        );
        $translate->setLocale('en_US');
        $translate->loadData('frontend', true);

        $this->assertArrayNotHasKey('Yireo ALF A', $translate->getData());
    }

    public function testIfModuleTranslationIsOverridden(): void
    {
        $translate = $this->createTranslate(null, ['Sign In' => 'Yireo ALF Sign In']);
        $translate->setLocale('en_US');
        $translate->loadData('frontend', true);

        $this->assertSame('Yireo ALF Sign In', $translate->getData()['Sign In'] ?? null);
    }

    public function testIfMissingAdditionalFileIsIgnored(): void
    {
        $translate = $this->createTranslate(['Yireo ALF A' => 'Theme A'], null);
        $translate->setLocale('en_US');
        $translate->loadData('frontend', true);

        $this->assertSame('Theme A', $translate->getData()['Yireo ALF A'] ?? null);
        $this->assertCount(1, $this->getAdditionalRequests());
    }

    public function testIfInvalidLocaleIsSkipped(): void
    {
        $translate = $this->createTranslate(null, ['Yireo ALF Original' => 'Yireo ALF Override']);
        $translate->setLocale('../../../etc/en_US');
        $translate->loadData('frontend', true);

        $this->assertArrayNotHasKey('Yireo ALF Original', $translate->getData());
        $this->assertCount(0, $this->getAdditionalRequests());
    }

    public function testIfLocaleWithTrailingNewlineIsSkipped(): void
    {
        $translate = $this->createTranslate(null, ['Yireo ALF Original' => 'Yireo ALF Override']);
        $translate->setLocale("en_US\n");
        $translate->loadData('frontend', true);

        $this->assertArrayNotHasKey('Yireo ALF Original', $translate->getData());
        $this->assertCount(0, $this->getAdditionalRequests());
    }

    /**
     * @magentoDbIsolation enabled
     */
    public function testIfDbTranslationWinsOverAdditionalFile(): void
    {
        $stringUtils = ObjectManager::getInstance()->get(StringUtils::class);
        $this->assertInstanceOf(StringUtils::class, $stringUtils);
        $stringUtils->saveTranslate('Yireo ALF Original', 'Yireo ALF Database', 'en_US', 0);

        $translate = $this->createTranslate(null, ['Yireo ALF Original' => 'Yireo ALF Override']);
        $translate->setLocale('en_US');
        $translate->loadData('frontend', true);

        $this->assertSame('Yireo ALF Database', $translate->getData()['Yireo ALF Original'] ?? null);
    }

    /**
     * @magentoCache translate enabled
     */
    public function testIfAdditionalDataIsCached(): void
    {
        $translateCache = ObjectManager::getInstance()->get(TranslateCache::class);
        $this->assertInstanceOf(TranslateCache::class, $translateCache);
        $translateCache->clean();

        $translate = $this->createTranslate(null, ['Yireo ALF Original' => 'Yireo ALF Override']);
        $translate->setLocale('en_US');
        $translate->loadData('frontend', false);
        $this->assertSame('Yireo ALF Override', $translate->getData()['Yireo ALF Original'] ?? null);

        $this->requestedFiles = [];
        $cachedTranslate = $this->createTranslate(null, null);
        $cachedTranslate->setLocale('en_US');
        $cachedTranslate->loadData('frontend', false);

        $this->assertSame('Yireo ALF Override', $cachedTranslate->getData()['Yireo ALF Original'] ?? null);
        $this->assertCount(0, $this->requestedFiles);

        $translateCache->clean();
    }

    /**
     * @param array<string, string>|null $themeData
     * @param array<string, string>|null $additionalData
     */
    private function createTranslate(?array $themeData, ?array $additionalData): Translate
    {
        $translate = ObjectManager::getInstance()->create(
            Translate::class,
            ['viewFileSystem' => $this->createViewFileSystem($themeData, $additionalData)]
        );
        $this->assertInstanceOf(Translate::class, $translate);

        return $translate;
    }

    /**
     * @param array<string, string>|null $themeData
     * @param array<string, string>|null $additionalData
     */
    private function createViewFileSystem(?array $themeData, ?array $additionalData): ViewFileSystem&MockObject
    {
        $themeFile = $this->createCsvFile($themeData);
        $additionalFile = $this->createCsvFile($additionalData);

        $viewFileSystem = $this->createMock(ViewFileSystem::class);
        $viewFileSystem->method('getLocaleFileName')->willReturnCallback(
            function (string $file, array $params = []) use ($themeFile, $additionalFile) {
                $this->requestedFiles[] = ['file' => $file, 'params' => $params];
                return str_ends_with($file, '_additional.csv') ? $additionalFile : $themeFile;
            }
        );

        return $viewFileSystem;
    }

    /**
     * @param array<string, string>|null $data
     */
    private function createCsvFile(?array $data): string|false
    {
        if ($data === null) {
            return false;
        }

        $file = sys_get_temp_dir() . '/' . uniqid('yireo_alf_', true) . '.csv';
        $handle = fopen($file, 'w');
        $this->assertNotFalse($handle);
        foreach ($data as $original => $translation) {
            fputcsv($handle, [$original, $translation], ',', '"', '');
        }
        fclose($handle);
        $this->tempFiles[] = $file;

        return $file;
    }

    /**
     * @return array<int, array{file: string, params: array<string, mixed>}>
     */
    private function getAdditionalRequests(): array
    {
        return array_values(array_filter(
            $this->requestedFiles,
            fn (array $request) => str_ends_with($request['file'], '_additional.csv')
        ));
    }
}
