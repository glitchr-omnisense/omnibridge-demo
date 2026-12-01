# Changelog

## [Unreleased]

## [1.0.0]

The demonstration out of omnisense/omnibase (its 8.0), a package a site installs or not.

### Added

- Everything omnibase 7.3 had of the `demo` environment, under the same names: `Base\Demo\*` (`DemoMode`,
  `DemoAccount`, `DemoAccountProviderInterface`, `DemoAccountRegistry`, `DemoAccountFactory`, `DemoAccountLock`,
  `DemoGuard`, `DemoSecrets`, `DemoSwitches`, `DemoSafeguards`, `DemoSignIn`), `Base\Auth\DemoPasswords`,
  `Base\View\Demo`, `Base\Twig\Extension\DemoTwigExtension`, `Base\Console\Task\{DemoReset, DemoResetInput}`,
  `Base\Exception\DemoRefusedException`; the templates `@Base/demo/*`, the `demo` catalogue, the options `base.demo.*`
  and the services of the core's group "demo" (`src/Resources/`, which the core reads where the package is installed);
  its tests and `docs/demo.md`.
- **`base.demo.enabled`** (on by default; *a name proposed, to be approved before release*): the demonstration
  switched off without removing the package - `DemoMode::isActive()` false in `demo` too (`DemoMode::isEnabled()`), and
  so no account offered nor signed in at a click, `DemoSafeguards` keeping nothing (no header, e-mails sent, the back
  office to its roles), `DemoSecrets` giving every account its own stored password, `DemoAccountLock` locking nobody,
  `demo:reset` refused, the guard silent: the site as if the package were absent. `DemoSafeguards`, `DemoSecrets` and
  `DemoAccountLock` take the mode (an optional last argument); `DemoAccountLock` is declared among the services, so
  that the persistences' listeners are given it with the mode.
- The sign-in page's note (`@Base/demo/_notice.html.twig`), as omnibase 7.3 left it: pinned beside the sign-in card,
  a pen arrow to the form, the whole note filling the form with the current account.
