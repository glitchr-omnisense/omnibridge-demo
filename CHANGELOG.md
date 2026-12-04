# Changelog

## [1.5.0]

- `base.demo.servers`: the servers the demonstration writes to besides its database, by a name of the application's
  choosing (`search: '%env(resolve:TYPESENSE_HOST)%'`). `DemoGuard` (its fifth argument) refuses to let the `demo`
  environment start - and `demo:reset` run, with the commands of `base.demo.reset.commands` - on one whose address
  does not carry `demo`, or is empty: nothing told a search server of production's from the demonstration's own
  until now. Only the servers listed are known to it.

## [1.4.0]

- `base.demo.reset.commands`: the application's own commands `demo:reset` runs once the fixtures and the accounts
  are back, by name and in their order (`DemoResetInput::$commands`) - what else is built from the rows, such as a
  search index (`typesense:create`, `typesense:update`), which went on answering the rows of the day before until
  its own schedule. Each runs without arguments, whatever the one before answered; the reset fails with any of
  them. Read by omnibridge/symfony ^3.5 and omnibridge/laravel ^2.5 (`omnibridge.demo.reset.commands`).

## [1.3.0]

- `DemoGuard` takes the connections of a host without Doctrine's registry: their parameters by name, as DBAL names
  them (driver, host, port, dbname - path for SQLite -, primary, replica), in place of the registry. omnibridge/laravel
  hands Laravel's own, which nothing compared until now.

## [1.2.0]

- The `demo` environment starts - and `demo:reset` runs - on a database named after it alone: `DemoGuard` refuses
  a connection whose database name (its file's, for SQLite; a primary's and each replica's) does not carry `demo`,
  whatever `base.demo.production_database` says. A production server reached under another spelling than the one
  named (an alias, an address) is no more emptied for having been compared with the wrong name. Sites that follow
  the documented `dbname_suffix: '_demo'` change nothing; a demonstration on a database named otherwise is renamed.
  `DemoGuard::namedAfterDemo()`.

## [1.1.0]

- A developer's own site lists its fixtures' accounts on the sign-in pages: the « Mode démonstration » note, titled
  « Comptes de développement », with the super-administrator and every declared account - the back office's too -
  and their identifier as password, as the fixtures make them. `base.demo.dev_accounts`: unset, on in the `dev`
  environment only; `false` turns it off, `true` on elsewhere - never in `prod`, and not in `demo`, which keeps its
  own list. `DemoMode::offersDevAccounts()`; `demo_sign_in_accounts()` gives them, `demo_mode()` stays false.
  Nothing else of the demonstration applies outside `demo`.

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
