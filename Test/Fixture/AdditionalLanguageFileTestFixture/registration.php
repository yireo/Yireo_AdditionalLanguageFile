<?php declare(strict_types=1);

use Magento\Framework\Component\ComponentRegistrar;

ComponentRegistrar::register(ComponentRegistrar::MODULE, 'Yireo_AdditionalLanguageFileTestFixture', __DIR__);
ComponentRegistrar::register(ComponentRegistrar::THEME, 'frontend/YireoTest/alf-luma', __DIR__ . '/design/frontend/YireoTest/alf-luma');
ComponentRegistrar::register(ComponentRegistrar::THEME, 'frontend/YireoTest/alf-hyva', __DIR__ . '/design/frontend/YireoTest/alf-hyva');
