<?php
declare(strict_types=1);

namespace Yireo\AdditionalLanguageFile\Test\Integration;

use Magento\Framework\App\ObjectManager;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\View\DesignInterface;
use Magento\Theme\Model\Theme\Registration;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Yireo\AdditionalLanguageFile\Rewrite\Translate;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 */
class ThemeFallbackTest extends TestCase
{
    private const THEMES = ['alf-parent', 'alf-child', 'alf-child-inherit'];

    /**
     * @var array<mixed>
     */
    private array $originalComponentPaths = [];

    protected function setUp(): void
    {
        $originalComponentPaths = $this->getComponentPathsProperty()->getValue();
        $this->assertIsArray($originalComponentPaths);
        $this->originalComponentPaths = $originalComponentPaths;

        foreach (self::THEMES as $theme) {
            ComponentRegistrar::register(
                ComponentRegistrar::THEME,
                'frontend/YireoTest/' . $theme,
                __DIR__ . '/_files/design/frontend/YireoTest/' . $theme
            );
        }

        $registration = ObjectManager::getInstance()->get(Registration::class);
        $this->assertInstanceOf(Registration::class, $registration);
        $registration->register();
    }

    protected function tearDown(): void
    {
        $this->getComponentPathsProperty()->setValue(null, $this->originalComponentPaths);
    }

    public function testIfOwnAdditionalFileOfChildThemeIsUsed(): void
    {
        $data = $this->loadTranslationData('YireoTest/alf-child');

        $this->assertSame('Child additional', $data['Yireo ALF Override'] ?? null);
        $this->assertSame('Parent theme', $data['Yireo ALF Theme'] ?? null);
    }

    public function testIfOnlyFirstAdditionalFileInFallbackIsLoaded(): void
    {
        $data = $this->loadTranslationData('YireoTest/alf-child');

        $this->assertArrayNotHasKey('Yireo ALF Parent Only', $data);
    }

    public function testIfAdditionalFileOfParentThemeIsInherited(): void
    {
        $data = $this->loadTranslationData('YireoTest/alf-child-inherit');

        $this->assertSame('Parent additional', $data['Yireo ALF Override'] ?? null);
        $this->assertSame('Parent additional', $data['Yireo ALF Parent Only'] ?? null);
        $this->assertSame('Parent theme', $data['Yireo ALF Theme'] ?? null);
    }

    public function testIfAdditionalFileOverridesThemeFileOfSameTheme(): void
    {
        $data = $this->loadTranslationData('YireoTest/alf-parent');

        $this->assertSame('Parent additional', $data['Yireo ALF Override'] ?? null);
        $this->assertSame('Parent theme', $data['Yireo ALF Theme'] ?? null);
    }

    /**
     * @return array<string, string>
     */
    private function loadTranslationData(string $themePath): array
    {
        $objectManager = ObjectManager::getInstance();
        $design = $objectManager->get(DesignInterface::class);
        $this->assertInstanceOf(DesignInterface::class, $design);
        $design->setDesignTheme($themePath, 'frontend');
        $this->assertSame($themePath, $design->getDesignTheme()->getThemePath());

        $translate = $objectManager->create(Translate::class);
        $this->assertInstanceOf(Translate::class, $translate);
        $translate->setLocale('en_US');
        $translate->loadData('frontend', true);

        return $translate->getData();
    }

    private function getComponentPathsProperty(): ReflectionProperty
    {
        return new ReflectionProperty(ComponentRegistrar::class, 'paths');
    }
}
