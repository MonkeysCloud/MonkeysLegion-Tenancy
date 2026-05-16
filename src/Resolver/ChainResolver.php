<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Resolver;

use MonkeysLegion\Tenancy\Contracts\TenantInterface;
use MonkeysLegion\Tenancy\Contracts\TenantResolverInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Tries multiple resolvers in sequence until one identifies a tenant.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class ChainResolver implements TenantResolverInterface
{
    /** @var list<TenantResolverInterface> */
    private array $resolvers;

    /**
     * @param list<TenantResolverInterface> $resolvers
     */
    public function __construct(array $resolvers = [])
    {
        $this->resolvers = $resolvers;
    }

    /**
     * Add a resolver to the end of the chain.
     */
    public function add(TenantResolverInterface $resolver): void
    {
        $this->resolvers[] = $resolver;
    }

    public function resolve(ServerRequestInterface $request): ?TenantInterface
    {
        foreach ($this->resolvers as $resolver) {
            $tenant = $resolver->resolve($request);
            if ($tenant !== null) {
                return $tenant;
            }
        }

        return null;
    }
}
