#!/usr/bin/env bash
set -euo pipefail

module_dir=$(dirname "$(realpath "$0")")
composer config repositories.alf-test-fixture path "$module_dir/Test/Fixture/AdditionalLanguageFileTestFixture"
composer show yireo/magento2-additional-language-file-test-fixture >/dev/null 2>&1 ||
    composer require --dev -n yireo/magento2-additional-language-file-test-fixture:1.0.0
bin/magento module:enable Yireo_AdditionalLanguageFileTestFixture
