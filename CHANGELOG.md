# Changelog

## [1.0.3]

- The release of 1.0.0: an empty phpstan-baseline.neon, which the CI's PHPStan step expects.

## [1.0.2]

- The release of 1.0.0: the CI installs what the suite and PHPStan name (omnibridge/symfony, omnibridge/doctrine,
  omnisense/omniauth, symfony/lock and symfony/mailer in require-dev) and reads the core's PHPStan extension and bootstrap.

## [1.0.1]

- The release of 1.0.0: its CI stopped at the install, omnibase's Composer plugin (omnibridge/composer) not allowed.

## [1.0.0]

The demonstration out of omnisense/omnibase (its 7.4), a package a site installs or not.

### Added

- Everything omnibase 7.3 had of the `demo` environment, under the same names: `Base\Demo\*` (`DemoMode`,
  `DemoAccount`, `DemoAccountProviderInterface`, `DemoAccountRegistry`, `DemoAccountFactory`, `DemoAccountLock`,
  `DemoGuard`, `DemoSecrets`, `DemoSwitches`, `DemoSafeguards`, `DemoSignIn`), `Base\Auth\DemoPasswords`,
  `Base\View\Demo`, `Base\Twig\Extension\DemoTwigExtension`, `Base\Console\Task\{DemoReset, DemoResetInput}`,
  `Base\Exception\DemoRefusedException`; the templates `@Base/demo/*`, the `demo` catalogue, the options `base.demo.*`
  and the services of the core's group "demo" (`src/Resources/`, which the core reads where the package is installed);
  its tests and `docs/demo.md`. As in omnibase 7.3, the demonstration runs in the `demo` environment and nowhere else:
  installed or not is the only switch; which accounts may sign in stays the « Démonstration » screen's (`DemoSwitches`).
- `DemoRefusalsTest`: what the demonstration refuses outside `demo` (the one-click sign-in, demo:reset) and demo:reset's
  refusals in debug and without symfony/lock, which omnibase's tasks-without-framework.php asked before 8.0.
- The sign-in page's note (`@Base/demo/_notice.html.twig`), as omnibase 7.3 left it: pinned beside the sign-in card,
  a pen arrow to the form, the whole note filling the form with the current account.
