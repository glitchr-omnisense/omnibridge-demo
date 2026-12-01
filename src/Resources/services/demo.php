<?php

/*
 * omnibridge/demo's services, the core's group "demo" (Base\Services::definitions(), whose src/Resources/services/demo.php
 * reads this list where the package is installed; plan "omnibase agnostic", step F5e slice 4):
 * each a class (or its parent's), its id, the contracts it answers and its arguments by position or by name, as data -
 * '@id' a service ('@?id' none if absent), '%name%' a parameter; its tags, calls and decoration; under `symfony`, what
 * only Symfony's container gives it (its own services' ids), which replaces the arguments there. Read alike by
 * omnibridge/symfony (in this group's place among its own definitions), omnibridge/laravel and Omnibridge\Container.
 * Written from the definitions the former config/services/demo.php registered; omnibase's docs/20-architecture/services.md.
 * Moved out of omnisense/omnibase at 8.0 with the classes it names, and the Twig extension of its group "twig".
 */

return [
    ['class' => 'Base\Demo\DemoMode', 'public' => true, 'autowire' => true, 'autoconfigure' => true],
    ['class' => 'Base\Demo\DemoSignIn', 'public' => true, 'autowire' => true],
    [
        'class' => 'Base\Demo\DemoAccountRegistry',
        'public' => true,
        'autowire' => true,
        'autoconfigure' => true,
        'symfony' => ['arguments' => ['$roleHierarchy' => '@?security.role_hierarchy']],
    ],
    [
        // On the persistence's unit of work (Doctrine's registry still accepted): no Doctrine required (plan "omnibase
        // agnostic", step B3).
        'class' => 'Base\Demo\DemoAccountFactory',
        'public' => true,
        'autowire' => true,
        'autoconfigure' => true,
        'symfony' => ['arguments' => ['$doctrine' => '@Omnibridge\Persistence\UnitOfWork']],
    ],
    [
        'class' => 'Base\Demo\DemoGuard',
        'public' => true,
        'autowire' => true,
        'autoconfigure' => true,
        'symfony' => ['arguments' => ['$doctrine' => '@?doctrine']],
    ],
    ['class' => 'Base\Demo\DemoSafeguards', 'public' => true, 'autowire' => true],
    // The rule the persistences' listeners apply (omnibridge/doctrine's DemoAccountLockSubscriber, omnibridge/eloquent's
    // DemoAccountLockListener): declared, so that it is given the mode (base.demo.enabled) where they ask for it.
    ['class' => 'Base\Demo\DemoAccountLock', 'public' => true, 'autowire' => true],
    [
        'class' => 'Base\Demo\DemoSecrets',
        'public' => true,
        'autowire' => true,
        'arguments' => [
            '@Base\Demo\DemoAccountRegistry',
            '%base.demo.superadmin_password%',
            '%base.demo.admin_password%',
            '%base.demo.identifier_passwords%',
            '@Base\Demo\DemoSwitches',
            '@Base\Demo\DemoMode',
        ],
    ],
    [
        'class' => 'Base\Demo\DemoSwitches',
        'public' => true,
        'autowire' => true,
        'arguments' => ['@Base\Demo\DemoAccountRegistry', '%base.demo.switches_file%', '%base.demo.identifier_passwords%'],
    ],
    [
        'class' => 'Base\Auth\DemoPasswords',
        'requires' => ['Omniauth\Contract\Passwords'],
        'environment' => 'demo',
        'public' => true,
        'autowire' => true,
        'autoconfigure' => true,
        'arguments' => [
            '@.inner',
            '@Base\Demo\DemoSecrets',
        ],
        'decorates' => ['id' => 'Omniauth\Contract\Passwords', 'on_invalid' => 'ignore'],
    ],
    [
        // demo_mode(), demo_accounts(), demo_sign_in_accounts(), demo_identifier_passwords(): where Twig is installed.
        'class' => 'Base\Twig\Extension\DemoTwigExtension',
        'requires' => ['Twig\Environment', 'Twig\Extension\AbstractExtension'],
        'public' => true,
        'autowire' => true,
        'arguments' => ['$identifierPasswords' => '%base.demo.identifier_passwords%'],
        'tags' => ['twig.extension'],
    ],
];
