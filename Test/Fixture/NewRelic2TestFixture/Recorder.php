<?php declare(strict_types=1);

namespace Yireo\NewRelic2TestFixture;

class Recorder
{
    private static array $calls = [];

    public static function record(string $function, array $arguments): void
    {
        self::$calls[] = ['function' => $function, 'arguments' => $arguments];
    }

    public static function getCalls(): array
    {
        return self::$calls;
    }
}
