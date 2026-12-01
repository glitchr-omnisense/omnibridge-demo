<?php

namespace Tests\Base\Demo;

use Base\Auth\Account\Outcome;
use Base\Console\Commands;
use Base\Console\Task\DemoReset;
use Base\Console\Task\DemoResetInput;
use Base\Demo\DemoAccount;
use Base\Demo\DemoAccountFactory;
use Base\Demo\DemoAccountProviderInterface;
use Base\Demo\DemoAccountRegistry;
use Base\Demo\DemoGuard;
use Base\Demo\DemoMode;
use Base\Demo\DemoSafeguards;
use Base\Demo\DemoSecrets;
use Base\Demo\DemoSignIn;
use Omnibridge\Contract\Tokens;
use PHPUnit\Framework\TestCase;

/**
 * base.demo.enabled (omnibridge/demo 1.0): the demonstration runs in the `demo` environment while it is on - its
 * default, and a value not configured - and, switched off, leaves the site as if the package were absent: no account
 * offered nor signed in at a click, no safeguard, every account its own stored password, demo:reset refused. With
 * demo:reset's refusals, which omnibase's tasks-without-framework.php asked before 8.0.
 */
class DemoSwitchTest extends TestCase
{
    public function testTheModeRunsInDemoWhileItIsOn(): void
    {
        self::assertTrue((new DemoMode('demo'))->isActive(), 'on by default');
        foreach ([true, '1', 'true', 'on', null, ''] as $on) {
            self::assertTrue((new DemoMode('demo', $on))->isActive(), var_export($on, true));
        }
        foreach ([false, '0', 'false', 'off', 'no'] as $off) {
            self::assertFalse((new DemoMode('demo', $off))->isActive(), var_export($off, true));
            self::assertFalse((new DemoMode('demo', $off))->isEnabled());
        }
        self::assertFalse((new DemoMode('prod'))->isActive(), 'never outside `demo`');
        self::assertTrue((new DemoMode('prod'))->isEnabled(), 'enabled says the switch alone');
    }

    public function testSwitchedOffNothingIsKeptFromTheVisitors(): void
    {
        $registry = $this->registry();
        $on = new DemoSafeguards($registry, new DemoMode('demo'));
        $off = new DemoSafeguards($registry, new DemoMode('demo', false));
        $member = $this->account('reader@demo.test');

        self::assertSame(['X-Robots-Tag' => 'noindex, nofollow'], $on->headers());
        self::assertTrue($on->refusesMail());
        self::assertTrue($on->refusesBackOffice($member));
        self::assertSame([], $off->headers());
        self::assertFalse($off->refusesMail());
        self::assertFalse($off->refusesBackOffice($member));
    }

    public function testSwitchedOffEveryAccountSignsInWithItsOwnPassword(): void
    {
        $root = $this->account('superadmin', ['ROLE_SUPERADMIN']);

        self::assertSame('superadmin', (new DemoSecrets($this->registry(), identifierPasswords: '1', mode: new DemoMode('demo')))->for($root));
        self::assertFalse((new DemoSecrets($this->registry(), 'secret', 'secret', '1', mode: new DemoMode('demo', '0')))->for($root));
    }

    public function testSwitchedOffNobodySignsInAtAClick(): void
    {
        $tokens = new class implements Tokens {
            public function csrf(string $intent): string
            {
                return 'token-'.$intent;
            }

            public function isValid(string $intent, ?string $token): bool
            {
                return 'token-'.$intent === $token;
            }
        };
        $load = fn (string $identifier): object => $this->account($identifier);

        foreach (['test' => true, 'demo' => false] as $environment => $enabled) {
            $outcome = (new DemoSignIn(new DemoMode($environment, $enabled), $this->registry(), $tokens))->decide('token-demo_login', 'reader@demo.test', $load);
            self::assertSame(Outcome::MISSING, $outcome->kind, $environment);
        }
    }

    public function testDemoResetRefusesOutsideTheDemonstrationInDebugAndWithoutALock(): void
    {
        $commands = new class implements Commands {
            /** @var list<string> */
            public array $ran = [];

            public function run(string $name, array $arguments = []): ?int
            {
                $this->ran[] = $name;

                return 0;
            }
        };
        $accounts = (new \ReflectionClass(DemoAccountFactory::class))->newInstanceWithoutConstructor();
        $reset = static fn (DemoMode $mode, DemoGuard $guard) => (new DemoReset($mode, $guard, $accounts))->run(new DemoResetInput(), $commands);
        $demo = new DemoMode(DemoMode::ENVIRONMENT);

        $outside = $reset(new DemoMode('prod'), new DemoGuard(new DemoMode('prod'), false));
        self::assertSame("demo:reset runs in the \"demo\" environment only: it empties the database it is given.\n", $outside->text());
        self::assertSame(1, $outside->status());
        $off = new DemoMode('demo', false);
        self::assertSame($outside->text(), $reset($off, new DemoGuard($off, false))->text(), 'switched off, as outside `demo`');
        self::assertSame("The demo environment does not start in debug: set APP_DEBUG=0 (bin/console --env=demo --no-debug).\n", $reset($demo, new DemoGuard($demo, true))->text());
        self::assertSame("demo:reset needs symfony/lock (composer require symfony/lock): two resets must never run at once.\n", $reset($demo, new DemoGuard($demo, false, 'mysql://database:3306/site'))->text());
        self::assertSame([], $commands->ran, 'nothing run');
    }

    private function registry(): DemoAccountRegistry
    {
        return new DemoAccountRegistry([new class implements DemoAccountProviderInterface {
            public function getDemoAccounts(): iterable
            {
                return [new DemoAccount('reader@demo.test', 'Reader'), new DemoAccount('editor@demo.test', 'Editor', roles: ['ROLE_ADMIN'])];
            }
        }]);
    }

    /** @param list<string> $roles */
    private function account(string $identifier, array $roles = ['ROLE_USER']): object
    {
        return new class($identifier, $roles) {
            /** @param list<string> $roles */
            public function __construct(private readonly string $identifier, private readonly array $roles)
            {
            }

            public function getUserIdentifier(): string
            {
                return $this->identifier;
            }

            /** @return list<string> */
            public function getRoles(): array
            {
                return $this->roles;
            }
        };
    }
}
