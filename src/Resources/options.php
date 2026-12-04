<?php

/*
 * omnibridge/demo's options: the `demo` section of omnisense/omnibase's `base:` (Base\Options), which the core's
 * schema (src/Resources/options.php) takes from here where this package is installed - so every host reads them as
 * the core's: the parameters base.demo.*, config:dump-reference base under Symfony, config/base.php under Laravel.
 * Read in every environment, acted on in `demo` only (docs/demo.md).
 * In Omnibridge\Options\Processor's node format.
 */

$bool = static fn (mixed $default, ?string $info = null): array => ['type' => 'bool', 'default' => $default] + (null !== $info ? ['info' => $info] : []);
$scalar = static fn (mixed $default, ?string $info = null): array => ['type' => 'scalar', 'default' => $default] + (null !== $info ? ['info' => $info] : []);
$strings = static fn (array $default, ?string $info = null): array => ['type' => 'array', 'prototype' => ['type' => 'scalar'], 'default' => $default] + (null !== $info ? ['info' => $info] : []);
$section = static fn (array $children): array => ['type' => 'array', 'defaults' => true, 'children' => $children];

return $section([
    'production_database' => $scalar(null, 'The DSN of the production database ("mysql://host:3306/name"; user and password are not compared). The demo environment refuses to start on it - and refuses to start while this is unset.'),
    'superadmin_password' => $scalar('%env(default::DEMO_SUPERADMIN_PASSWORD)%', 'The super-administrator\'s password in the demo environment: a secret (DEMO_SUPERADMIN_PASSWORD). Unset or empty: no account whose roles reach ROLE_SUPERADMIN can sign in there.'),
    'admin_roles' => $strings(['ROLE_ADMIN'], 'The roles that open the back office. In the demo environment an account whose roles reach one of them is not offered to visitors - neither in the banner nor on the sign-in page - and signs in with base.demo.admin_password or not at all. Empty: the back office is as public as the rest of the demonstration. A real business lists its own management roles here too (a shop\'s ROLE_STAFF): one account per role is then asked of the public roles alone.'),
    'admin_password' => $scalar('%env(default::DEMO_ADMIN_PASSWORD)%', 'The password of the back office\'s accounts in the demo environment: a secret (DEMO_ADMIN_PASSWORD), given to whoever is shown the back office. Unset or empty: no account whose roles reach base.demo.admin_roles can sign in there.'),
    'identifier_passwords' => $scalar('%env(default::DEMO_IDENTIFIER_PASSWORDS)%', 'Whether, in the demo environment, the back office\'s accounts (the super-administrator\'s too) sign in with their own identifier as password where their secret (base.demo.superadmin_password, base.demo.admin_password) is not set: "superadmin" / "superadmin". DEMO_IDENTIFIER_PASSWORDS=1. Off by default: anyone shown the demonstration then guesses the back office.'),
    'switches_file' => $scalar('%kernel.project_dir%/var/demo/switches.json', 'Where the back office\'s « Démonstration » screen keeps which demonstration accounts may sign in (Base\\Demo\\DemoSwitches): a file outside the database, which demo:reset leaves as it is.'),
    'dev_accounts' => $scalar(null, 'Whether the sign-in pages list the fixtures\' accounts for the developer - the super-administrator and every declared account, the back office\'s too, with their identifier as password as the fixtures make them. Unset: in the dev environment only. Never in prod; the demo environment has its own list.'),
    'servers' => ['type' => 'array', 'key' => 'name', 'prototype' => ['type' => 'scalar'], 'default' => [], 'info' => 'The servers the demonstration writes to besides its database, by a name of the application\'s choosing: their address as the demo environment has it (search: \'%env(resolve:TYPESENSE_HOST)%\'). The demo environment refuses to start - and demo:reset to run - on one whose address does not carry "demo", or is empty: a search index, a storage of its own, as its database.'],
    'exclude' => $strings([], 'Identifiers of declared demonstration accounts this site leaves out.'),
    'reset' => $section([
        'purge' => $strings([], 'Directories demo:reset empties before it reloads the fixtures: the files visitors sent to a storage of the application\'s own.'),
        'groups' => $strings([], 'The fixture groups demo:reset loads (doctrine:fixtures:load --group). Empty: every fixture.'),
        'commands' => $strings([], 'The application\'s commands demo:reset runs once the fixtures are back, by name and in this order: what else follows the rows, such as a search index (typesense:create, typesense:update). Each runs without arguments, on what the demo environment is configured with.'),
        'orphans' => $bool(true, 'Whether demo:reset deletes the uploaded files no row names any more (uploader:entities --delete-orphans).'),
    ]),
]);
