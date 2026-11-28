<?php
declare(strict_types=1);

namespace Yireo\AdditionalLanguageFile\Rewrite;

use Magento\Framework\App\Language\Dictionary;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\ScopeResolverInterface;
use Magento\Framework\App\State;
use Magento\Framework\Cache\FrontendInterface;
use Magento\Framework\File\Csv;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\DriverInterface;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\Module\Dir\Reader;
use Magento\Framework\Module\ModuleList;
use Magento\Framework\Translate\ResourceInterface;
use Magento\Framework\View\DesignInterface;
use Magento\Framework\View\FileSystem as ViewFileSystem;
use Yireo\AdditionalLanguageFile\Util\LocaleValidator;

class Translate extends \Magento\Framework\Translate
{
    private LocaleValidator $localeValidator;

    public function __construct(
        DesignInterface $viewDesign,
        FrontendInterface $cache,
        ViewFileSystem $viewFileSystem,
        ModuleList $moduleList,
        Reader $modulesReader,
        ScopeResolverInterface $scopeResolver,
        ResourceInterface $translate,
        ResolverInterface $locale,
        State $appState,
        Filesystem $filesystem,
        RequestInterface $request,
        Csv $csvParser,
        Dictionary $packDictionary,
        ?DriverInterface $fileDriver = null,
        ?LocaleValidator $localeValidator = null
    ) {
        parent::__construct(
            $viewDesign,
            $cache,
            $viewFileSystem,
            $moduleList,
            $modulesReader,
            $scopeResolver,
            $translate,
            $locale,
            $appState,
            $filesystem,
            $request,
            $csvParser,
            $packDictionary,
            $fileDriver
        );

        $this->localeValidator = $localeValidator ?? new LocaleValidator();
    }

    /**
     * @return $this
     */
    protected function _loadThemeTranslation()
    {
        parent::_loadThemeTranslation();

        $locale = (string)$this->getLocale();
        if (!$this->localeValidator->isValid($locale)) {
            return $this;
        }

        $additionalFile = $this->_viewFileSystem->getLocaleFileName(
            'i18n/' . $locale . '_additional.csv',
            $this->_config
        );

        if ($additionalFile) {
            $this->_addData($this->_getFileData($additionalFile));
        }

        return $this;
    }
}
