<?php

namespace Base\Demo;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Whether the kernel runs the demonstration: the `demo` environment, and no
 * other. There is no switch to turn it on elsewhere - what it lifts (the
 * staff's second factor) and what it offers (signing in as anyone declared)
 * has no place on a production site.
 *
 * Apart from it, a developer's own site lists the fixtures' accounts on its
 * sign-in pages (base.demo.dev_accounts: on in `dev` unless the site says
 * otherwise, never in `prod`): what to type, nothing else of the
 * demonstration.
 */
final class DemoMode
{
    public const ENVIRONMENT = 'demo';
    public const DEVELOPMENT = 'dev';
    public const PRODUCTION = 'prod';

    public function __construct(
        #[Autowire('%kernel.environment%')] private readonly string $environment,
        #[Autowire('%base.demo.dev_accounts%')] private readonly bool|string|null $devAccounts = null,
    ) {
    }

    public function isActive(): bool
    {
        return self::ENVIRONMENT === $this->environment;
    }

    /**
     * Whether the sign-in pages list the fixtures' accounts for the developer, the back office's too
     * (base.demo.dev_accounts; unset: in `dev` only). Never in the demonstration, which has its own list, nor in `prod`.
     */
    public function offersDevAccounts(): bool
    {
        if ($this->isActive() || self::PRODUCTION === $this->environment) {
            return false;
        }

        return null === $this->devAccounts || '' === $this->devAccounts
            ? self::DEVELOPMENT === $this->environment
            : (bool) filter_var($this->devAccounts, \FILTER_VALIDATE_BOOL);
    }
}
