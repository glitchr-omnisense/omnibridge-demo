<?php

namespace Base\Demo;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Whether the kernel runs the demonstration: the `demo` environment, and no
 * other, while base.demo.enabled is on (omnibridge/demo, on by default). There
 * is no switch to turn it on elsewhere - what it lifts (the staff's second
 * factor) and what it offers (signing in as anyone declared) has no place on a
 * production site. Off, or omnibridge/demo absent: no demonstration at all.
 */
final class DemoMode
{
    public const ENVIRONMENT = 'demo';

    public function __construct(
        #[Autowire('%kernel.environment%')] private readonly string $environment,
        #[Autowire('%base.demo.enabled%')] private readonly bool|string|null $enabled = true,
    ) {
    }

    public function isActive(): bool
    {
        return self::ENVIRONMENT === $this->environment && $this->isEnabled();
    }

    /** base.demo.enabled: true unless set off ("0", "false", "off", "no", false); null (not configured) is on. */
    public function isEnabled(): bool
    {
        return null === $this->enabled || '' === $this->enabled || (bool) filter_var($this->enabled, \FILTER_VALIDATE_BOOL);
    }
}
