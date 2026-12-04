<?php

namespace Base\Demo;

use Base\Exception\DemoRefusedException;
use Doctrine\Persistence\ConnectionRegistry;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * What the `demo` environment refuses to start on (BaseBundle::boot() asks,
 * for a page as for a command):
 *
 *  - debug on: the demonstration behaves as production does, and a debug
 *    kernel shows its traces to visitors;
 *  - the production database: `demo:reset` empties the database it runs on
 *    every night. The application says which one production's is
 *    (base.demo.production_database, a DSN); a connection that reaches the
 *    same server, port and database name is refused, whoever signs in to it.
 *    Left unset, nothing can be compared: refused too;
 *  - a database not named after the demonstration: every connection's
 *    database (its file, for SQLite) carries "demo" in its name
 *    (dbname_suffix: _demo), whatever base.demo.production_database says - a
 *    production server spelt another way (an alias, an address) is not
 *    emptied for having been compared with the wrong name;
 *  - a server not named after the demonstration: what else the demonstration
 *    writes to and `demo:reset` rebuilds - a search server, a storage - is the
 *    application's to name (base.demo.servers, an address by name); each
 *    carries "demo" too, and one left empty cannot be told from production's.
 *
 * The connections are Doctrine's registry's, or - on a host without one - the
 * parameters of those the application writes to, by name.
 */
class DemoGuard
{
    /**
     * @param ConnectionRegistry|iterable<int|string, array<string, mixed>>|null $doctrine the registry, or the connections' parameters by name
     * @param array<int|string, mixed>                                            $servers  the other servers' addresses, by name (base.demo.servers)
     */
    public function __construct(
        private readonly DemoMode $mode,
        #[Autowire('%kernel.debug%')] private readonly bool $debug,
        #[Autowire('%base.demo.production_database%')] private readonly ?string $productionDatabase = null,
        private readonly ConnectionRegistry|iterable|null $doctrine = null,
        #[Autowire('%base.demo.servers%')] private readonly array $servers = [],
    ) {
    }

    /**
     * Every connection's parameters, by name: Doctrine's (the registry's), or the host's own handed as DBAL names
     * them (driver, host, port, dbname - path for SQLite -, primary, replica) where it has no such registry.
     *
     * @return iterable<int|string, array<string, mixed>>
     */
    private function connections(): iterable
    {
        if ($this->doctrine instanceof ConnectionRegistry) {
            foreach ($this->doctrine->getConnections() as $name => $connection) {
                yield $name => $connection->getParams();
            }

            return;
        }

        yield from $this->doctrine ?? [];
    }

    /** @throws DemoRefusedException */
    public function check(): void
    {
        if (!$this->mode->isActive()) {
            return;
        }

        if ($this->debug) {
            throw new DemoRefusedException('The demo environment does not start in debug: set APP_DEBUG=0 (bin/console --env=demo --no-debug).');
        }

        $production = self::target((string) $this->productionDatabase);
        if (null === $production) {
            throw new DemoRefusedException('The demo environment does not start without base.demo.production_database (the DSN of the production database, e.g. "mysql://%env(DOCTRINE_DATABASE_HOST)%:3306/%env(DOCTRINE_DATABASE)%"): it could not tell that it is not running on it.');
        }

        foreach ($this->connections() as $name => $params) {
            // A primary and its replicas: the primary is the one written to, the others are checked as well.
            foreach ([$params, $params['primary'] ?? null, ...array_values($params['replica'] ?? [])] as $server) {
                if (!\is_array($server) || null === $target = self::target($server)) {
                    continue;
                }
                if ($target === $production) {
                    throw new DemoRefusedException(sprintf('The demo environment does not start on the production database: the "%s" connection reaches %s, which base.demo.production_database names. Give the demonstration its own (doctrine.dbal.connections.%s.dbname_suffix: _demo under when@demo).', $name, $production, $name));
                }
                if (!self::namedAfterDemo($target)) {
                    throw new DemoRefusedException(sprintf('The demo environment starts on a database named after it alone: the "%s" connection reaches %s, whose name does not carry "%s". Give the demonstration its own (doctrine.dbal.connections.%s.dbname_suffix: _demo under when@demo).', $name, $target, DemoMode::ENVIRONMENT, $name));
                }
            }
        }

        foreach ($this->servers as $name => $address) {
            $address = \is_scalar($address) ? trim((string) $address) : '';
            if ('' === $address) {
                throw new DemoRefusedException(sprintf('The demo environment does not start without the address of its "%s" server (base.demo.servers.%s is empty): it could not tell that it is not production\'s.', $name, $name));
            }
            if (false === stripos($address, DemoMode::ENVIRONMENT)) {
                throw new DemoRefusedException(sprintf('The demo environment starts on servers named after it alone: its "%s" server is %s (base.demo.servers.%s), whose address does not carry "%s". Give the demonstration its own.', $name, $address, $name, DemoMode::ENVIRONMENT));
            }
        }
    }

    /** Whether a target (target()) is a database of the demonstration: "demo" in its name, or in its file's for SQLite. */
    public static function namedAfterDemo(string $target): bool
    {
        $name = str_starts_with($target, 'sqlite:') ? basename($target) : substr((string) strrchr($target, '/'), 1);

        return false !== stripos($name, DemoMode::ENVIRONMENT);
    }

    /**
     * Where a connection leads - "host:port/name", or a file's path for
     * SQLite - whoever signs in to it: from a DSN or from DBAL's parameters.
     * Null when it names no database.
     *
     * @param string|array<string, mixed> $database
     */
    public static function target(string|array $database): ?string
    {
        if (\is_string($database)) {
            $dsn = trim($database);
            if ('' === $dsn) {
                return null;
            }
            // sqlite:///path/to/file.db, sqlite:///%kernel.project_dir%/var/data.db
            if (preg_match('#^(?:pdo[-_])?sqlite3?:(?://)?(.*)$#i', $dsn, $m)) {
                $path = preg_replace('#[?\#].*$#', '', $m[1]);

                return '' === $path || '/:memory:' === $path || ':memory:' === $path ? null : 'sqlite:'.self::path('/'.ltrim($path, '/'));
            }
            $parts = parse_url(str_contains($dsn, '//') ? $dsn : '//'.$dsn);
            if (false === $parts) {
                return null;
            }
            $database = [
                'driver' => $parts['scheme'] ?? null,
                'host' => $parts['host'] ?? null,
                'port' => $parts['port'] ?? null,
                'dbname' => isset($parts['path']) ? rawurldecode(ltrim($parts['path'], '/')) : null,
            ];
        }

        $driver = strtolower((string) ($database['driver'] ?? ''));
        if (str_contains($driver, 'sqlite')) {
            $path = (string) ($database['path'] ?? '');

            return '' === $path || !empty($database['memory']) ? null : 'sqlite:'.self::path($path);
        }

        $name = (string) ($database['dbname'] ?? '');
        if ('' === $name) {
            return null;
        }

        $host = strtolower((string) ($database['host'] ?? 'localhost'));
        if (\in_array($host, ['127.0.0.1', '::1', ''], true)) {
            $host = 'localhost';
        }
        $port = (int) ($database['port'] ?? 0);
        if (0 === $port) {
            $port = match (true) {
                str_contains($driver, 'pgsql'), str_contains($driver, 'postgres') => 5432,
                str_contains($driver, 'sqlsrv'), str_contains($driver, 'mssql') => 1433,
                default => 3306,
            };
        }

        return $host.':'.$port.'/'.$name;
    }

    private static function path(string $path): string
    {
        return realpath($path) ?: preg_replace('#/+#', '/', $path);
    }
}
