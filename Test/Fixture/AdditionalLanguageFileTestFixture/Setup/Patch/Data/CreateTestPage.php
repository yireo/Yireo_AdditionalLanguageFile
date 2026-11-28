<?php declare(strict_types=1);

namespace Yireo\AdditionalLanguageFileTestFixture\Setup\Patch\Data;

use Magento\Cms\Api\PageRepositoryInterface;
use Magento\Cms\Model\PageFactory;
use Magento\Cms\Model\ResourceModel\Page\CollectionFactory as PageCollectionFactory;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class CreateTestPage implements DataPatchInterface
{
    private const IDENTIFIER = 'alf-test-page';

    public function __construct(
        private readonly PageFactory $pageFactory,
        private readonly PageRepositoryInterface $pageRepository,
        private readonly PageCollectionFactory $pageCollectionFactory
    ) {
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }

    public function apply(): self
    {
        $collection = $this->pageCollectionFactory->create();
        $collection->addFieldToFilter('identifier', self::IDENTIFIER);
        if ($collection->getSize() > 0) {
            return $this;
        }

        $page = $this->pageFactory->create();
        $page->setIdentifier(self::IDENTIFIER);
        $page->setTitle('ALF Test Page');
        $page->setPageLayout('1column');
        $page->setIsActive(true);
        $page->setStores([0]);
        $page->setContent(
            '<div class="alf-test">'
            . '<p data-alf="override">{{trans "ALF Overridden Phrase"}}</p>'
            . '<p data-alf="theme">{{trans "ALF Theme Phrase"}}</p>'
            . '<p data-alf="untranslated">{{trans "ALF Untranslated Phrase"}}</p>'
            . '</div>'
        );
        $this->pageRepository->save($page);

        return $this;
    }
}
