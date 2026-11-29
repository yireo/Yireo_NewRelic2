<?php
declare(strict_types=1);

namespace Yireo\NewRelic2\Test\Integration;

use Magento\TestFramework\Helper\Bootstrap;
use Yireo\NewRelic2\Model\Observer\AdminhtmlCacheFlushAll;
use Yireo\NewRelic2\Model\Observer\AdminhtmlCacheFlushSystem;
use Yireo\NewRelic2\Model\Observer\AdminhtmlCacheRefreshType;
use Yireo\NewRelic2\Model\Observer\ControllerActionPostdispatch;
use Yireo\NewRelic2\Model\Observer\ControllerActionPredispatch;
use Yireo\NewRelic2\Model\Observer\Crontab;
use Yireo\NewRelic2\Model\Observer\ModelDeleteAfter;
use Yireo\NewRelic2\Model\Observer\ModelSaveAfter;
use Yireo\NewRelic2\Model\Plugin\AbstractBlock;
use Yireo\NewRelic2\Model\Service\Agent;

trait RecordsAgentCalls
{
    private array $agentCalls = [];

    private function replaceAgent(): void
    {
        $this->agentCalls = [];
        $agent = $this->createMock(Agent::class);
        $methods = [
            'addCustomMetric',
            'addCustomParameter',
            'setNameTransaction',
            'setAppName',
            'setUserAttributes',
            'setBackgroundJob',
        ];

        foreach ($methods as $method) {
            $agent->method($method)->willReturnCallback(function (...$arguments) use ($method) {
                $this->agentCalls[] = [$method, $arguments];
                return true;
            });
        }

        $this->removeAgentConsumers();
        Bootstrap::getObjectManager()->addSharedInstance($agent, Agent::class);
    }

    private function restoreAgent(): void
    {
        $this->removeAgentConsumers();
        Bootstrap::getObjectManager()->removeSharedInstance(Agent::class);
    }

    private function removeAgentConsumers(): void
    {
        $classes = [
            AdminhtmlCacheFlushAll::class,
            AdminhtmlCacheFlushSystem::class,
            AdminhtmlCacheRefreshType::class,
            ControllerActionPostdispatch::class,
            ControllerActionPredispatch::class,
            Crontab::class,
            ModelDeleteAfter::class,
            ModelSaveAfter::class,
            AbstractBlock::class,
        ];

        foreach ($classes as $class) {
            Bootstrap::getObjectManager()->removeSharedInstance($class);
        }
    }

    private function getAgentCalls(string $method): array
    {
        $calls = array_filter($this->agentCalls, fn ($call) => $call[0] === $method);

        return array_values(array_map(fn ($call) => $call[1], $calls));
    }

    private function getCustomParameters(): array
    {
        $parameters = [];
        foreach ($this->getAgentCalls('addCustomParameter') as $arguments) {
            $parameters[$arguments[0]] = $arguments[1];
        }

        return $parameters;
    }

    private function getCustomMetricNames(): array
    {
        return array_map(fn ($arguments) => $arguments[0], $this->getAgentCalls('addCustomMetric'));
    }
}
