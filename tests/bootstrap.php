<?php

// The package checked out standalone (CI: its own vendor/) or installed in a host application's
// vendor/omnibridge/demo (the omnibase harness: `demo test`, HARNESS_SUITE_BOOTSTRAP). A host's autoloader
// reads no dependency's autoload-dev: the test namespaces are registered here - this package's, and the
// core's (Tests\Base\: its HostPersistence, which the kernel tests write their accounts through). A
// checkout mounted over vendor/ that Composer did not install (the harness) gets its Base\ folder too.
foreach ([__DIR__.'/../vendor/autoload.php', __DIR__.'/../../../autoload.php'] as $autoload) {
    if (!file_exists($autoload)) {
        continue;
    }
    $loader = require $autoload;
    if ($loader instanceof Composer\Autoload\ClassLoader) {
        if (!class_exists('Base\\Demo\\DemoMode')) {
            $loader->addPsr4('Base\\', dirname(__DIR__).'/src');
        }
        $loader->addPsr4('Tests\\Base\\Demo\\', __DIR__.'/Demo');
        if (class_exists('Base\\Services')) {
            $loader->addPsr4('Tests\\Base\\', dirname((string) (new ReflectionClass('Base\\Services'))->getFileName(), 2).'/tests');
        }
    }

    return;
}

throw new RuntimeException('No composer autoloader found. Run "composer install" first.');
