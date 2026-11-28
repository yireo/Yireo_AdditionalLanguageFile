# The Playwright tests need the fixture module Yireo_AdditionalLanguageFileTestFixture, which adds test themes and a CMS page
case "${GITHUB_JOB:-$CI_JOB_NAME}" in playwright*)
  composer config repositories.local-source path /tmp/magento/package-source
  composer config repositories.local-source-fixture path /tmp/magento/package-source/Test/Fixture/AdditionalLanguageFileTestFixture
  composer require -n -- yireo/magento2-additional-language-file:@dev yireo/magento2-additional-language-file-test-fixture:@dev
  ;;
esac
