<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Provider;

use MonkeysLegion\DI\Contracts\ServiceProviderInterface;
use MonkeysLegion\DI\ContainerBuilder;
use MonkeysLegion\Database\Contracts\ConnectionManagerInterface;
use MonkeysLegion\Tenancy\Context\TenantContext;
use MonkeysLegion\Tenancy\Contracts\TenancyDriverInterface;
use MonkeysLegion\Tenancy\Contracts\TenantResolverInterface;
use MonkeysLegion\Tenancy\Driver\SchemaDatabaseDriver;
use MonkeysLegion\Tenancy\Driver\SeparateDatabaseDriver;
use MonkeysLegion\Tenancy\Driver\SingleDatabaseDriver;
use MonkeysLegion\Tenancy\Enum\TenancyMode;
use MonkeysLegion\Tenancy\Infrastructure\TenantCacheAdapter;
use MonkeysLegion\Tenancy\Infrastructure\TenantQueueAdapter;
use MonkeysLegion\Tenancy\Infrastructure\TenantStorageAdapter;
use MonkeysLegion\Tenancy\Lifecycle\TenantManager;
use MonkeysLegion\Tenancy\Middleware\TenantResolverMiddleware;
use MonkeysLegion\Tenancy\Migration\TenantMigrationRunner;
use MonkeysLegion\Tenancy\Resolver\ChainResolver;
use MonkeysLegion\Tenancy\Resolver\DomainResolver;
use MonkeysLegion\Tenancy\Resolver\HeaderResolver;
use MonkeysLegion\Tenancy\Resolver\PathResolver;
use MonkeysLegion\Tenancy\Resolver\QueryParamResolver;
use MonkeysLegion\Tenancy\Resolver\SubdomainResolver;
use Psr\Container\ContainerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\ResponseFactoryInterface;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Registers all tenancy services in the DI container.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class TenancyProvider implements ServiceProviderInterface
{
    /**
     * @param array<string, mixed> $config Tenancy configuration from tenancy.mlc.
     */
    public function __construct(
        private readonly array $config = [],
    ) {}

    public function register(ContainerBuilder $builder): void
    {
        $config = $this->config;

        // ── Tenant Context ──────────────────────────────────────

        $builder->set(TenantContext::class, fn() => new TenantContext());

        // ── Chain Resolver ──────────────────────────────────────

        $builder->set(TenantResolverInterface::class, function (ContainerInterface $c) use ($config) {
            $db = $c->get(ConnectionManagerInterface::class);
            assert($db instanceof ConnectionManagerInterface);

            $chain = new ChainResolver();

            $resolverNames = $config['resolvers'] ?? ['subdomain', 'header'];
            if (!is_array($resolverNames)) {
                $resolverNames = ['subdomain', 'header'];
            }

            foreach ($resolverNames as $name) {
                $resolver = match ($name) {
                    'domain'      => new DomainResolver($db),
                    'subdomain'   => new SubdomainResolver(
                        $db,
                        is_string($config['base_domain'] ?? null) ? $config['base_domain'] : 'localhost',
                    ),
                    'header'      => new HeaderResolver(
                        $db,
                        is_string($config['header_name'] ?? null) ? $config['header_name'] : 'X-Tenant-ID',
                    ),
                    'path'        => new PathResolver(
                        $db,
                        is_string($config['path_prefix'] ?? null) ? $config['path_prefix'] : '/t/',
                    ),
                    'query_param' => new QueryParamResolver(
                        $db,
                        is_string($config['query_param'] ?? null) ? $config['query_param'] : 'tenant',
                    ),
                    default       => null,
                };

                if ($resolver !== null) {
                    $chain->add($resolver);
                }
            }

            return $chain;
        });

        // ── Tenancy Driver ──────────────────────────────────────

        $builder->set(TenancyDriverInterface::class, function (ContainerInterface $c) use ($config) {
            $db = $c->get(ConnectionManagerInterface::class);
            assert($db instanceof ConnectionManagerInterface);

            $modeValue = is_string($config['mode'] ?? null) ? $config['mode'] : 'single_db';
            $mode = TenancyMode::tryFrom($modeValue) ?? TenancyMode::SingleDb;
            $prefix = is_string($config['tenant_prefix'] ?? null) ? $config['tenant_prefix'] : 'tenant_';

            return match ($mode) {
                TenancyMode::SingleDb => new SingleDatabaseDriver($db),
                TenancyMode::Schema   => new SchemaDatabaseDriver($db, $prefix),
                TenancyMode::Database => new SeparateDatabaseDriver($db),
            };
        });

        // ── Middleware ──────────────────────────────────────────

        $builder->set(TenantResolverMiddleware::class, function (ContainerInterface $c) {
            $resolver = $c->get(TenantResolverInterface::class);
            assert($resolver instanceof TenantResolverInterface);
            $driver = $c->get(TenancyDriverInterface::class);
            assert($driver instanceof TenancyDriverInterface);
            $responseFactory = $c->get(ResponseFactoryInterface::class);
            assert($responseFactory instanceof ResponseFactoryInterface);

            $events = $c->has(EventDispatcherInterface::class) ? $c->get(EventDispatcherInterface::class) : null;
            assert($events === null || $events instanceof EventDispatcherInterface);

            return new TenantResolverMiddleware($resolver, $driver, $responseFactory, $events);
        });

        // ── Migration Runner ────────────────────────────────────

        $builder->set(TenantMigrationRunner::class, function (ContainerInterface $c) {
            $db = $c->get(ConnectionManagerInterface::class);
            assert($db instanceof ConnectionManagerInterface);
            $driver = $c->get(TenancyDriverInterface::class);
            assert($driver instanceof TenancyDriverInterface);

            $logger = $c->has(\Psr\Log\LoggerInterface::class) ? $c->get(\Psr\Log\LoggerInterface::class) : null;
            assert($logger === null || $logger instanceof \Psr\Log\LoggerInterface);

            return new TenantMigrationRunner($db, $driver, $logger);
        });

        // ── Lifecycle Manager ───────────────────────────────────

        $builder->set(TenantManager::class, function (ContainerInterface $c) {
            $db = $c->get(ConnectionManagerInterface::class);
            assert($db instanceof ConnectionManagerInterface);
            $driver = $c->get(TenancyDriverInterface::class);
            assert($driver instanceof TenancyDriverInterface);
            $migration = $c->get(TenantMigrationRunner::class);
            assert($migration instanceof TenantMigrationRunner);

            $events = $c->has(EventDispatcherInterface::class) ? $c->get(EventDispatcherInterface::class) : null;
            assert($events === null || $events instanceof EventDispatcherInterface);
            $logger = $c->has(\Psr\Log\LoggerInterface::class) ? $c->get(\Psr\Log\LoggerInterface::class) : null;
            assert($logger === null || $logger instanceof \Psr\Log\LoggerInterface);

            return new TenantManager($db, $driver, $migration, $events, $logger);
        });

        // ── Infrastructure Adapters ─────────────────────────────

        $builder->set(TenantCacheAdapter::class, function () use ($config) {
            $cacheConfig = is_array($config['cache'] ?? null) ? $config['cache'] : [];
            $prefix = is_string($cacheConfig['prefix_template'] ?? null) ? $cacheConfig['prefix_template'] : 'tenant:{tenant_id}:';
            return new TenantCacheAdapter($prefix);
        });

        $builder->set(TenantQueueAdapter::class, function () use ($config) {
            $queueConfig = is_array($config['queue'] ?? null) ? $config['queue'] : [];
            $perTenant = (bool) ($queueConfig['per_tenant'] ?? true);
            $template = is_string($queueConfig['name_template'] ?? null) ? $queueConfig['name_template'] : 'tenant_{tenant_key}';
            return new TenantQueueAdapter($template, $perTenant);
        });

        $builder->set(TenantStorageAdapter::class, function () use ($config) {
            $storageConfig = is_array($config['storage'] ?? null) ? $config['storage'] : [];
            $basePath = is_string($config['storage_base_path'] ?? null) ? $config['storage_base_path'] : getcwd() . '/storage';
            $template = is_string($storageConfig['path_template'] ?? null) ? $storageConfig['path_template'] : 'tenants/{tenant_key}/';
            return new TenantStorageAdapter($basePath, $template);
        });
    }
}
