<?php
declare(strict_types=1);

namespace Yireo\NewRelic2\Test\Integration\Helper;

use Magento\Config\Model\Config\Backend\Encrypted;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\NewRelic2\Helper\Data;

class DataTest extends TestCase
{
    /**
     * @magentoConfigFixture default/newrelic2/settings/appname default-app
     * @magentoConfigFixture current_store newrelic2/settings/appname store-app
     * @magentoConfigFixture current_store newrelic2/settings/enabled 0
     * @magentoConfigFixture current_store newrelic2/settings/fake_module 1
     */
    public function testStoreValuesOverrideDefaults(): void
    {
        $helper = Bootstrap::getObjectManager()->get(Data::class);

        $this->assertSame('store-app', $helper->getAppName());
        $this->assertFalse($helper->isEnabled());
    }

    /**
     * @magentoDbIsolation enabled
     */
    public function testLicenseSavedThroughBackendIsDecrypted(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $backend = $objectManager->create(Encrypted::class);
        $backend->setPath('newrelic2/settings/license');
        $backend->setScope('default');
        $backend->setScopeId(0);
        $backend->setValue('plain-license');
        $backend->save();

        $objectManager->get(ReinitableConfigInterface::class)->reinit();

        $this->assertSame('plain-license', $objectManager->get(Data::class)->getLicense());
    }
}
