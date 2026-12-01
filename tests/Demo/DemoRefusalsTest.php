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
use Base\Demo\DemoSignIn;
use Omnibridge\Contract\Tokens;
use PHPUnit\Framework\TestCase;

/**
 * What the demonstration refuses outside the `demo` environment - the one-click sign-in, demo:reset - and demo:reset's
 * refusals in `demo` itself (debug, no symfony/lock), which omnibase's tasks-without-framework.php asked before 8.0.
 */
class DemoRefusalsTest extends TestCase
{
    public function testNobodySignsInAtAClickOutsideTheDemonstration(): void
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

        foreach (['test', 'prod', 'dev'] as $environment) {
            $outcome = (new DemoSignIn(new DemoMode($environment), $this->registry(), $tokens))->decide('token-demo_login', 'reader@demo.test', $load);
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
