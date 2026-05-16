<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Contracts;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Marker interface for services that need tenant context injection.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
interface TenantAwareInterface
{
    /**
     * Inject the current tenant context into this service.
     */
    public function setTenant(TenantInterface $tenant): void;
}
