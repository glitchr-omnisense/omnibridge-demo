<?php

namespace Tests\Base\Demo;

use Base\Demo\DemoMode;
use PHPUnit\Framework\TestCase;

class DemoModeTest extends TestCase
{
    public function testTheDemonstrationIsTheDemoEnvironmentAlone(): void
    {
        self::assertTrue((new DemoMode('demo'))->isActive());
        foreach (['dev', 'test', 'prod'] as $environment) {
            self::assertFalse((new DemoMode($environment, true))->isActive(), $environment);
        }
    }

    public function testTheDevelopersAccountsAreListedInDevUnlessTheSiteSaysOtherwise(): void
    {
        self::assertTrue((new DemoMode('dev'))->offersDevAccounts(), 'unset: on in dev');
        self::assertTrue((new DemoMode('dev', ''))->offersDevAccounts(), 'an empty env value is unset');
        self::assertFalse((new DemoMode('dev', false))->offersDevAccounts(), 'the site turned them off');
        self::assertFalse((new DemoMode('dev', 'false'))->offersDevAccounts());
        self::assertFalse((new DemoMode('test'))->offersDevAccounts(), 'unset: off elsewhere');
        self::assertTrue((new DemoMode('test', true))->offersDevAccounts(), 'the site turned them on');
        self::assertFalse((new DemoMode('prod', true))->offersDevAccounts(), 'never in production');
        self::assertFalse((new DemoMode('demo', true))->offersDevAccounts(), 'the demonstration has its own list');
    }
}
