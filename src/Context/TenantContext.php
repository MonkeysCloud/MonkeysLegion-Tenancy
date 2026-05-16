<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Context;

use MonkeysLegion\Tenancy\Contracts\TenantInterface;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Per-request tenant context holder.
 *
 * Stores the resolved tenant for the current request/scope.
 * All tenant-aware services read from this context.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class TenantContext
{
    private static ?TenantInterface $tenant = null;

    // ── Accessors ───────────────────────────────────────────────

    /**
     * Set the current tenant.
     */
    public static function set(TenantInterface $tenant): void
    {
        self::$tenant = $tenant;
    }

    /**
     * Get the current tenant (null if not resolved).
     */
    public static function get(): ?TenantInterface
    {
        return self::$tenant;
    }

    /**
     * Shorthand: get the current tenant ID.
     */
    public static function id(): int|string|null
    {
        return self::$tenant?->getId();
    }

    /**
     * Shorthand: get the current tenant key.
     */
    public static function key(): ?string
    {
        return self::$tenant?->getKey();
    }

    /**
     * Get the current tenant, throwing if none is resolved.
     *
     * @throws \RuntimeException When no tenant is active.
     */
    public static function require(): TenantInterface
    {
        return self::$tenant
            ?? throw new \RuntimeException('No tenant resolved. Ensure TenantResolverMiddleware is active.');
    }

    /**
     * Clear the current tenant context.
     */
    public static function reset(): void
    {
        self::$tenant = null;
    }

    /**
     * Whether a tenant has been resolved.
     */
    public static function isResolved(): bool
    {
        return self::$tenant !== null;
    }

    /**
     * Execute a callback within a specific tenant context.
     *
     * Restores the previous context after the callback completes.
     *
     * @template T
     *
     * @param TenantInterface $tenant
     * @param callable(): T   $callback
     *
     * @return T
     */
    public static function run(TenantInterface $tenant, callable $callback): mixed
    {
        $previous = self::$tenant;
        self::$tenant = $tenant;

        try {
            return $callback();
        } finally {
            self::$tenant = $previous;
        }
    }
}
