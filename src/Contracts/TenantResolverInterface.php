<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Contracts;

use Psr\Http\Message\ServerRequestInterface;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Contract for identifying a tenant from an HTTP request.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
interface TenantResolverInterface
{
    /**
     * Attempt to resolve a tenant from the given request.
     *
     * Returns null if this resolver cannot identify a tenant.
     */
    public function resolve(ServerRequestInterface $request): ?TenantInterface;
}
