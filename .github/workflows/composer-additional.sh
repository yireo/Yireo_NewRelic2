# The Playwright tests need the fixture module Yireo_NewRelic2TestFixture, which fakes the New Relic PHP agent functions
case "${GITHUB_JOB:-$CI_JOB_NAME}" in playwright*)
  composer config repositories.local-source path /tmp/magento/package-source
  composer config repositories.local-source-fixture path /tmp/magento/package-source/Test/Fixture/NewRelic2TestFixture
  composer require -n -- yireo/magento2-newrelic2:@dev yireo/magento2-newrelic2-test-fixture:@dev
  ;;
esac
