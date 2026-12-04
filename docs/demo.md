---
title: The demo environment
order: 45
---

# The `demo` environment

A fourth environment beside dev, test and prod: `APP_ENV=demo` runs a site as
a **demonstration** - production's behaviour (no debug), a database of its
own, and accounts that are always there, one for each role of the trade. A
visitor reads the account's name in the banner of any page, opens the sign-in
page, clicks the note beside the form - "Patient" -, and signs in. The back office is not part of what is
public: [its accounts sign in with a secret](#the-back-office).

Everything below lives in omnibridge/demo (omnisense/omnibase's until 8.0, under the same `Base\` names) and is
active when `kernel.environment` is `demo`, and only then. In dev, test and prod
none of it acts: no route, no listener, no header. **The package is the switch**, as a debug bundle is: on where it
is installed and `APP_ENV=demo`; `composer remove omnibridge/demo` turns it off, `demo` environment included -
nothing of it exists then. Install it only on a site that is shown as a demonstration. What an
application adds to run it is listed in omnibase's [Scaffolding a site](https://github.com/glitchr-omnisense/omnibase/blob/main/docs/scaffold.md#demo).

## Declaring the accounts

A bundle declares the roles of its trade, the application its own, by
implementing `Base\Demo\DemoAccountProviderInterface` (autoconfigured, tag
`base.demo_account_provider`):

```php
namespace App\Demo;

use Base\Demo\DemoAccount;
use Base\Demo\DemoAccountProviderInterface;

final class DemoAccounts implements DemoAccountProviderInterface
{
    public function getDemoAccounts(): iterable
    {
        yield new DemoAccount(
            identifier: 'client',                      // what it signs in with (User::$userIdentifier)
            label: 'demo.client.label',                // the button: a translation key, or the text itself
            description: 'demo.client.description',    // one sentence on what this role sees
            roles: ['ROLE_USER'],                      // its own roles
            position: 20,                              // the order on the sign-in page
        );
        yield new DemoAccount('docteur', '@health.demo.practitioner.label', '@health.demo.practitioner.description',
            group: 'Praticiens', groupRoles: ['ROLE_PRACTITIONER']);   // a Base\Entity\User\Group and its roles
    }
}
```

- The password is the identifier unless `password:` says otherwise, the
  address `<identifier>@example.org` unless `email:` does. A demonstration
  account is public: that is what it is for.
- `Base\Demo\DemoAccountRegistry` gathers every declaration. The
  application's replaces a bundle's for the same identifier;
  `base.demo.exclude: [kine]` drops the ones a site has no use for.
- **A super-administrator is never a demonstration account.** A declaration
  whose roles reach `ROLE_SUPERADMIN` - its own, its group's, or through
  `security.role_hierarchy` (a `ROLE_EDITOR` above it) - is refused with a
  `LogicException` as soon as the registry is read, in every environment.
- **An account that opens the back office is declared, and offered to
  nobody.** One whose roles reach `base.demo.admin_roles` (`[ROLE_ADMIN]`,
  through the hierarchy too) is created by the fixtures as the others are -
  dev and the tests sign in with it - and in `demo` it is neither in the
  banner nor on the sign-in page: `DemoAccountRegistry::offered()` is the
  list without them. See [The back office](#the-back-office).

### One account for each role of the application, none for the back office

The roles of the application are the constants of its `user_role` type
(`App\Enum\UserRole`, else `Base\Enum\UserRole`). **Each one below the back
office has a demonstration account** holding it - its own roles or its
group's; `ROLE_USER` is held by any account. Those that open the back office
(`base.demo.admin_roles`, `ROLE_SUPERADMIN`, `ROLE_EDITOR` above it) have none
offered. Roles a group gives and the enum does not name (a practice's
`ROLE_PRACTITIONER`) are the bundle's to declare, as they do.

```php
$registry->missingRoles();   // [] when every role has its account; demo:reset warns otherwise
```

A site's suite asserts it (`self::assertSame([], $registry->missingRoles())`).
The banner names one account, the first offered (`position`); the others wait
on the sign-in page.

### In the fixtures

`Base\Demo\DemoAccountFactory` turns the declarations into rows, so that dev,
test and demo have the same accounts and nobody writes them twice:

```php
final class SiteFixtures extends Fixture
{
    public function __construct(private readonly DemoAccountFactory $accounts) {}

    public function load(ObjectManager $manager): void
    {
        $docteur = $this->accounts->account('docteur', $manager);   // the database's, or created from its declaration
        $this->accounts->load($manager);                            // every declared account

        // ...the practice's team, agenda and files, attached to $docteur
        $manager->flush();                                          // the factory flushes nothing
    }
}
```

An account the database already has is returned as it is: fixtures that
create theirs themselves keep them, identifier included. A group is created
with `groupRoles` when the database has none of that name, and left alone
otherwise.

## On the sign-in page

`@Base/demo/_notice.html.twig` (`@Base/demo/_accounts.html.twig` is it under
its former name) prints « Mode démonstration », a note pinned askew beside the
sign-in card - the nearest `.card`, `.login-card` or `[data-demo-anchor]` that
holds the page's password field, on the side with room -, with a pen arrow drawn
in the main colour to the form's identifier; under 56rem, or without room, it
stands in the flow above the form, straight, without the arrow. On it: the
title, the player (‹ dots ›), then one slide for each role a visitor may type in
the ordinary form - the super-administrator and the back office's accounts
where their password is their identifier (`base.demo.identifier_passwords`),
then the accounts offered -: its identifier, its password, « Cliquer pour
remplir ». The whole note is the button (Enter and Space too; its arrows and
dots aside): it fills the sign-in form with the current account and focuses the
password; the visitor sends it. The role names the slide and its dot, read
aloud. A secret is never shown. A demonstration's accounts are public, and a
visitor shown the site (in a frame of Glitch Art's Forge, in a presentation)
types them as anyone would. omnibase's own sign-in page includes it; an
application with its own `templates/security/login.html.twig` adds the line next
to its form, outside it:

```twig
{{ include('@Base/demo/_notice.html.twig') }}
```

The one-click sign-in stays a route of its own for a site's page that wants it:
a **POST with a CSRF token** (intent `demo_login`) to `security_loginDemo`
(`/login/demo`) - never a link: a GET that signs in is followed by a prefetch,
a crawler, a link preview. The route is declared for the `demo` environment
only. `Base\Demo\DemoSignIn` signs in an account that is offered and nothing
else: an identifier nobody declared, an account of the back office, or one
promoted to it since, is sent back to the sign-in page. The carousel has no
such button since 7.3.

The partial prints nothing outside `demo`. Its look hangs on
`.base-demo-notice`, in the site's main colour (`--base-demo-color`, else
`--admin-accent`, `--accent`); to rewrite it,
`templates/bundles/BaseBundle/demo/_notice.html.twig`. In a template of your
own: `demo_mode()` (true in `demo`), `demo_accounts()` (the accounts offered)
and `demo_sign_in_accounts()` (one per role, what to type).

## The banner

`@Base/demo/_banner.html.twig` prints "Démonstration — données remises à zéro
chaque nuit" (fr, en: the `demo` translation domain). A layout includes it
once, first thing in `<body>`; omnibase/admin's layout does, so the back
office shows it too:

```twig
<body>
    {{ include('@Base/demo/_banner.html.twig') }}
```

Two custom properties set its colours (`--demo-banner-bg`,
`--demo-banner-fg`); `templates/bundles/BaseBundle/demo/_banner.html.twig`
rewrites it.

### The account, on every page

To a visitor who is not signed in, the banner goes on: "Compte de
démonstration « Client » : identifiant client, mot de passe client. Se
connecter" - the first account offered, what it signs in with, and a link to
the sign-in page ("Se connecter ou choisir un autre rôle" when there are
several). A site that includes the banner has nothing to add; a site with no
account to offer keeps the banner's first sentence alone. Signed in, the
sentence is gone.

It is a sentence and a link, not a button: a button that signs in is a form
with a CSRF token, a token needs a session, and no public page starts one for
a visitor who only reads.

## `demo:reset`

```sh
php bin/console demo:reset                # the fixtures, the uploaded files, the caches
php bin/console demo:reset --keep-files   # the database and the caches only
```

In order: it **refuses outside `demo`** (and on what the guard below
refuses); takes a lock (`symfony/lock`, the `lock.factory` service: two resets
never overlap); empties the directories of `base.demo.reset.purge`; runs
`doctrine:fixtures:load`; creates the declared accounts the fixtures left out;
runs the application's commands of `base.demo.reset.commands`; deletes the uploaded files no row names any more (`uploader:entities
--delete-orphans`, unless `base.demo.reset.orphans: false`); empties every
cache pool and Doctrine's second-level cache. Each step is written to the
output and to the log; the exit code is not 0 when one failed.

It is written for the `cron` container. The crontab is the same in every
environment, so the line checks the environment itself:

```cron
30 3 * * *  [ "$APP_ENV" = demo ] && php /srv/app/bin/console demo:reset >> /srv/app/var/log/cron.demo-reset.log 2>&1
```

```yaml
# config/packages/base.yaml
when@demo:
    base:
        demo:
            reset:
                purge:                                   # storages of the application's own
                    - '%kernel.project_dir%/var/storage/documents'
                commands:                                # what else follows the rows
                    - typesense:create
                    - typesense:update
```

**What is built from the rows is rebuilt with them.** A search index goes on
answering yesterday's accounts and pages once the fixtures are back: name the
commands that rebuild it in `commands`. They run by name, without arguments,
in their order, after the fixtures and the accounts; each runs whatever the
one before answered, and the reset fails with any of them. They run on what
the `demo` environment is configured with: give the demonstration a search
server of its own, as it has a database of its own, and name it in
`base.demo.servers`: the guard then refuses one not named after the
demonstration.

The sessions open at that moment end: the accounts are new rows.

**Give the demonstration storages of its own** (`when@demo` in
`flysystem.yaml`: `var/storage/demo/uploads`...), name that directory in
`purge`, and turn the orphan search off (`orphans: false`): everything a
visitor sent is then in one place that no other environment writes to. The
orphan search reads the uploads through `public/uploads`, a link that points
at the storage of whichever environment cleared its cache last - right on a
server that runs the demonstration alone, not on a machine that runs dev from
the same checkout.

## The safeguards

| | In `demo` |
|---|---|
| **E-mail** | None leaves. `Base\Subscriber\DemoSubscriber` refuses every message where the mailer hands it over (`MessageEvent::reject()`), as it is queued and as it is sent, **whatever `MAILER_DSN` says**; recipients and subject go to the `demo` log channel. |
| **Indexing** | `X-Robots-Tag: noindex, nofollow` on every response. |
| **A demonstration account's credentials** | Its identifier, address, password, one-time code, e-mail code and backup codes do not change; it is not disabled nor deleted. |
| **The staff's second factor** | `base.security.two_factor.required_roles` and the administrator's "mandatory for everyone" are lifted **for the demonstration accounts**; any other account is asked as usual. |
| **The back office** | Its accounts (`base.demo.admin_roles`) are offered to nobody and sign in with `base.demo.admin_password` (the `DEMO_ADMIN_PASSWORD` secret) or not at all; it answers 403 to every other account. |
| **The super-administrator** | Signs in with `base.demo.superadmin_password` (the `DEMO_SUPERADMIN_PASSWORD` secret) or not at all. |
| **Starting** | Refused in debug, on the production database, and on any database whose name does not carry `demo`. |
| **Payments** | omnibase/marketplace offers its `dev` gateway and none of omnisense/omnitrade's (its `docs/dev-gateway-and-keys.md`). |

### E-mail: refused, not looped back

The two ways were a null transport and the "technical loopback" of dev
(every message rewritten to one mailbox). The demonstration takes the first,
and enforces it in the bundle rather than leaving it to `MAILER_DSN`: a
visitor signed in as "patient" types any address in a form, and a loopback
still delivers - to a mailbox someone then has to empty, and to a real
person the day the loopback is misconfigured. A message that is never handed
to a transport cannot reach anyone. An application still sets
`framework.mailer.dsn: 'null://null'` under `when@demo`, so that nothing is
even attempted by a library that would bypass Symfony's mailer.

What would have gone is in the log, at the `info` level of the `demo`
channel (production's `fingers_crossed` handler keeps it for the context of
an error; `bin/console ... -vv` shows it):

```
demo.INFO: Demonstration: e-mail not sent. {"to":["patient@example.org"],"subject":"Votre rendez-vous","queued":false}
```

### What a demonstration account cannot change

Every visitor signs in with the same account: whoever changed its password
would lock the next one out until the night's reset.

- omnibase's pages refuse with a message (`@notifications.demo.locked`): the
  second factor (`/settings/2fa`, its switches), closing the account
  (`/account-goodbye`), a password reset asked for or followed. The settings
  page says so first. They ask `SecurityPolicy::isDemoAccount($user)` /
  `canChangeCredentials($user)`: use the same in a page of your own.
- For every other form - the application's "my account" page, the back
  office's users - `Base\DatabaseSubscriber\DemoAccountLockSubscriber` puts
  the values back before the row is written (and flashes the same message),
  and answers 403 to a deletion. Only during a request: the fixtures and
  `demo:reset` write these accounts from the console.

```php
$policy->isDemoAccount($user);          // a declared account, in the demo environment
$policy->canChangeCredentials($user);   // false for it
$policy->canEnableTwoFactor($user);     // false for it
$policy->needsEnrolment($user);         // false for it, whatever its roles
```

### The back office

A demonstration's password is its identifier: whoever reads "client / client"
in the banner can guess "gestion / gestion". Behind the back office are the
accounts of the visitors who signed up that day, the settings, the uploads -
what one visitor writes there, every other one reads until the night's reset.
So it is not public.

In `demo`, an account whose roles reach `base.demo.admin_roles`
(`[ROLE_ADMIN]` by default; through `security.role_hierarchy` too) -
declared as a demonstration account or not:

- is **not offered**: not in the banner, not on the sign-in page, not signed
  in by `/login/demo`;
- is **the only one the back office opens to**: any other account signed in
  - a demonstration account or one a visitor created, whatever its roles give
  it elsewhere (the kitchen's `ROLE_STAFF` reading the orders under `/admin`)
  - gets a 403 on every page of it (`/admin`, omnibase/admin's routes);
- **signs in with `base.demo.admin_password`** - by default
  `%env(default::DEMO_ADMIN_PASSWORD)%` - typed in the ordinary sign-in form
  with its identifier ("gestion"). The stored password is not looked at.
  Unset or empty, it cannot sign in by any means.

`DEMO_ADMIN_PASSWORD` is the secret given to whoever is shown the back
office - a prospect, for the time of a presentation; changing it closes the
door again. It is the deployment's, like the super-administrator's: a real
environment variable or `.env.demo.local`, never `.env.demo`. Once in, the
account is a demonstration account like the others: its credentials do not
change, the staff's second factor is not asked of it.

**`base.demo.dev_accounts`** (unset by default): outside the demonstration, the
sign-in pages of a developer's own site show the same note, titled « Comptes de
développement », with the super-administrator and every declared account - the
back office's too - and the password the fixtures gave each (its identifier).
Unset, it is on in the `dev` environment only; `false` turns it off, `true`
turns it on in another environment - never in `prod`. Nothing else of the
demonstration applies there: no banner, no reset, no lifted second factor.

**`base.demo.identifier_passwords`** (`DEMO_IDENTIFIER_PASSWORDS=1`, off by
default, 7.3): where a tier's secret is not set, its accounts - the back
office's and the super-administrator's - sign in with their own identifier as
password ("gestion" / "gestion"), as the public ones do; a secret set still
wins. Anyone shown the demonstration then opens the back office: for a
demonstration kept private. The sign-in page says so
(`@Base/demo/_notice.html.twig`, « Mode démonstration »).

```yaml
when@demo:
    base:
        demo:
            admin_roles: [ROLE_ADMIN, ROLE_MANAGER]   # another role opens the back office here
            # admin_roles: []                         # ...or none: the back office as public as the rest
```

A role below these - the kitchen's `ROLE_STAFF`, a practitioner's group -
stays public, with whatever pages of the back office the application opens
to it: name it in `admin_roles` when those pages are not for everyone. That
is how a real business keeps its own management out of its demonstration -
a shop whose kitchen reads the day's orders:

```yaml
when@demo:
    base:
        demo:
            admin_roles: [ROLE_ADMIN, ROLE_STAFF]     # the shop and its kitchen: offered to nobody
```

The kitchen's account is then created like the others, offered to nobody,
and signed in with the secret alone; `missingRoles()` no longer asks for an
account of `ROLE_STAFF`, so the rule "one account per role" still holds for
every role left public.

### The super-administrator

The fixtures give Glitch Art's account a password everyone knows
("glitchr" / "glitchr"); a demonstration is public. In `demo`,
`Base\Subscriber\DemoBackOfficeSubscriber` compares what is typed with
`base.demo.superadmin_password` - by default
`%env(default::DEMO_SUPERADMIN_PASSWORD)%` - and never looks at the stored
password. Unset or empty, an account whose roles reach `ROLE_SUPERADMIN`
cannot sign in by any means ("This account is not available in the
demonstration."). It is not listed on the sign-in page and not signed in by
`/login/demo` either way.

`DEMO_SUPERADMIN_PASSWORD` is a secret of the deployment: a real environment
variable or `.env.demo.local` (git-ignored) on the demonstration's server.
Never `.env.demo`, which is committed.

### What it refuses to start on

`Base\Demo\DemoGuard`, asked by `BaseBundle::boot()` - for a page as for a
command - throws `Base\Exception\DemoRefusedException` when:

- **debug is on**: `APP_DEBUG=0` (`bin/console --env=demo --no-debug`);
- **a connection reaches the production database**: the application names it,
  and the guard compares server, port and database name (not the user: the
  same database under another account is the same database);

  ```yaml
  when@demo:
      doctrine:
          dbal:
              connections:
                  default:
                      dbname_suffix: '_demo'            # <database>_demo, as the tests have <database>_test
      base:
          demo:
              production_database: 'mysql://%env(DOCTRINE_DATABASE_HOST)%:%env(DOCTRINE_DATABASE_PORT)%/%env(DOCTRINE_DATABASE)%'
  ```

- **`base.demo.production_database` is unset**: nothing could be compared,
  and `demo:reset` empties the database it is given.
- **a connection's database is not named after the demonstration**: its name
  (its file's, for SQLite; a primary's and each replica's) carries `demo`, as
  `dbname_suffix: '_demo'` gives it. This one does not depend on what
  `production_database` says: production's server reached under another
  spelling (an alias, an address) is refused all the same.
- **a server of `base.demo.servers` is not named after the demonstration**:
  what else the demonstration writes to and `demo:reset` rebuilds - a search
  server, a storage - is the application's to name there, each by its address
  as the `demo` environment has it. Each address carries `demo`; one left
  empty is refused too. The guard knows only the servers listed:

  ```yaml
  when@demo:
      base:
          demo:
              servers:
                  search: '%env(resolve:TYPESENSE_HOST)%'      # site-demo-search
  ```

Nothing turns the demonstration on but the environment's name: there is no
setting or variable to enable it, and `demo:reset` runs in `demo` alone.

## One configuration for prod and demo

The demonstration behaves as production does: what a file sets under
`when@prod` is shared, not copied. A YAML anchor does it within a file:

```yaml
# config/packages/monolog.yaml
when@prod: &prod
    monolog:
        handlers: ...

when@demo: *prod
```

and a merge key when demo adds something of its own:

```yaml
# config/packages/doctrine.yaml
when@prod: &prod
    framework:
        cache:
            pools: ...

when@demo:
    <<: *prod
    doctrine:
        dbal:
            connections:
                default:
                    dbname_suffix: '_demo'
```

(`<<` merges the top-level keys only: a key demo repeats replaces prod's
whole block of that name.) A setting that has to differ in dev and test only
is better turned round: the value at the root of the file, overridden under
`when@dev` and `when@test` - then prod and demo both read the root.

A real environment variable beats every `.env*` file, and the containers
receive `.env` and `.env.local` as real variables: `.env.demo` cannot change
a value `.env` defines. What differs in demo is therefore said in the
configuration (`when@demo`), and `.env.demo` holds only what `.env` leaves
out (the hosts, as `.env.prod` does).

## Reference

```yaml
base:
    demo:
        production_database: ~            # DSN of production's database; required in demo
        superadmin_password: '%env(default::DEMO_SUPERADMIN_PASSWORD)%'
        admin_roles: [ROLE_ADMIN]         # the roles that open the back office: not offered, signed in by the secret
        admin_password: '%env(default::DEMO_ADMIN_PASSWORD)%'
        identifier_passwords: '%env(default::DEMO_IDENTIFIER_PASSWORDS)%'  # 1: the back office's accounts too sign in with their identifier
        servers: {}                       # the other servers the demonstration writes to, by name: each address carries "demo"
        exclude: []                       # declared identifiers this site leaves out
        reset:
            purge: []                     # directories demo:reset empties before the fixtures
            groups: []                    # fixture groups it loads (--group); none: every fixture
            commands: []                  # the application's commands run after the fixtures (a search index)
            orphans: true                 # uploader:entities --delete-orphans after them
```

| | |
|---|---|
| `Base\Demo\DemoAccount`, `DemoAccountProviderInterface` | a declaration, and who declares |
| `Base\Demo\DemoAccountRegistry` | every declaration (`all()`), the ones a visitor is offered (`offered()`), the roles without one (`missingRoles()`); `get()`, `of($user)`, `isAdministrator($user)`, `isSuperAdmin($user)` |
| `Base\Demo\DemoAccountFactory` | the rows: `account()`, `load()`, `missing()` |
| `Base\Demo\DemoMode` | `isActive()`: the `demo` environment, and no other |
| `Base\Demo\DemoGuard` | what demo refuses to start on |
| `Base\Console\Command\DemoResetCommand` (omnibridge/symfony's since F5c; `Base\Console\Command\DemoResetCommand` until 5.x) | `demo:reset` |
| `tests/Demo/` | the suite; `Fixtures\DemoTestKernel` boots a host application in `demo` or `prod` |

## Configuration

The `demo` section of omnibase's `base:` (`config:dump-reference base`), read by the core's schema where this
package is installed:

```yaml
base:
    demo:


        # The DSN of the production database ("mysql://host:3306/name"; user and password are not compared). The demo environment refuses to start on it - and refuses to start while this is unset.
        production_database:  null

        # The super-administrator's password in the demo environment: a secret (DEMO_SUPERADMIN_PASSWORD). Unset or empty: no account whose roles reach ROLE_SUPERADMIN can sign in there.
        superadmin_password:  '%env(default::DEMO_SUPERADMIN_PASSWORD)%'

        # The roles that open the back office. In the demo environment an account whose roles reach one of them is not offered to visitors - neither in the banner nor on the sign-in page - and signs in with base.demo.admin_password or not at all. Empty: the back office is as public as the rest of the demonstration.
        admin_roles:

            # Default:
            - ROLE_ADMIN

        # The password of the back office's accounts in the demo environment: a secret (DEMO_ADMIN_PASSWORD), given to whoever is shown the back office. Unset or empty: no account whose roles reach base.demo.admin_roles can sign in there.
        admin_password:       '%env(default::DEMO_ADMIN_PASSWORD)%'

        # Whether, in the demo environment, the back office's accounts (the super-administrator's too) sign in with their own identifier as password where their secret (base.demo.superadmin_password, base.demo.admin_password) is not set: "superadmin" / "superadmin". DEMO_IDENTIFIER_PASSWORDS=1. Off by default: anyone shown the demonstration then guesses the back office.
        identifier_passwords: '%env(default::DEMO_IDENTIFIER_PASSWORDS)%'

        # The servers the demonstration writes to besides its database, by a name of the application's choosing: their address as the demo environment has it (search: '%env(resolve:TYPESENSE_HOST)%'). The demo environment refuses to start - and demo:reset to run - on one whose address does not carry "demo", or is empty: a search index, a storage of its own, as its database.
        servers:

            # Prototype
            name:                 ~

        # Identifiers of declared demonstration accounts this site leaves out.
        exclude:              []
        reset:

            # Directories demo:reset empties before it reloads the fixtures: the files visitors sent to a storage of the application's own.
            purge:                []

            # The fixture groups demo:reset loads (doctrine:fixtures:load --group). Empty: every fixture.
            groups:               []

            # The application's commands demo:reset runs once the fixtures are back, by name and in this order: what else follows the rows, such as a search index (typesense:create, typesense:update). Each runs without arguments, on what the demo environment is configured with.
            commands:             []

            # Whether demo:reset deletes the uploaded files no row names any more (uploader:entities --delete-orphans).
            orphans:              true
```
