#!/bin/bash
# Install the fixture module Yireo_NewRelic2TestFixture, needed by the Playwright tests (never in production)
set -e
MODULE_DIR=$(cd "$(dirname "$(readlink -f "$0")")" && pwd)

composer config repositories.yireo-newrelic2-test-fixture path "$MODULE_DIR/Test/Fixture/NewRelic2TestFixture"
composer show yireo/magento2-newrelic2-test-fixture >/dev/null 2>&1 \
  || composer require -n -- yireo/magento2-newrelic2-test-fixture:@dev
bin/magento module:enable Yireo_NewRelic2TestFixture
