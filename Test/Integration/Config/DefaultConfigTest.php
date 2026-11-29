<?php
declare(strict_types=1);

namespace Yireo\NewRelic2\Test\Integration\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DefaultConfigTest extends TestCase
{
    #[DataProvider('getDefaults')]
    public function testDefaultValue(string $field, string $expected): void
    {
        $value = Bootstrap::getObjectManager()->get(ScopeConfigInterface::class)
            ->getValue('newrelic2/settings/' . $field);

        $this->assertSame($expected, (string)$value, $field);
    }

    public static function getDefaults(): array
    {
        return [
            ['enabled', '1'],
            ['track_controller', '1'],
            ['xmit', '1'],
            ['real_user_monitoring', '0'],
            ['send_customer_id', '0'],
            ['track_blocks', '0'],
            ['track_models', '0'],
            ['debug', '0'],
        ];
    }
}
