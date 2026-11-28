# The Playwright tests need the fixture module Yireo_DevHacksTestFixture, which adds frontend pages with a missing and a valid template
case "${GITHUB_JOB:-$CI_JOB_NAME}" in playwright*)
  composer config repositories.local-source path /tmp/magento/package-source
  composer config repositories.local-source-fixture path /tmp/magento/package-source/Fixture/DevHacksTestFixture
  composer require -n -- yireo/magento2-devhacks:@dev yireo/magento2-devhacks-test-fixture:@dev
  ;;
esac
