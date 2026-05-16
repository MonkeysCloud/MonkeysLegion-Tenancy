<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Infrastructure;

use MonkeysLegion\Tenancy\Context\TenantContext;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Tenant-aware storage path adapter.
 *
 * Scopes file paths to a tenant-specific directory and prevents
 * path traversal attacks across tenant boundaries.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class TenantStorageAdapter
{
    public function __construct(
        private readonly string $basePath,
        private readonly string $pathTemplate = 'tenants/{tenant_key}/',
    ) {}

    /**
     * Resolve a tenant-scoped path.
     *
     * @throws \RuntimeException On path traversal attempt or missing tenant.
     */
    public function path(string $relativePath): string
    {
        $tenant = TenantContext::get();
        if ($tenant === null) {
            throw new \RuntimeException('Cannot resolve storage path: no tenant is active.');
        }

        // Prevent path traversal
        $normalized = $this->normalizePath($relativePath);
        if (str_contains($normalized, '..')) {
            throw new \RuntimeException(
                "Path traversal detected in tenant storage path: {$relativePath}"
            );
        }

        $tenantDir = str_replace('{tenant_key}', $tenant->getKey(), $this->pathTemplate);
        return rtrim($this->basePath, '/') . '/' . $tenantDir . ltrim($normalized, '/');
    }

    /**
     * Get the tenant's root storage directory.
     *
     * @throws \RuntimeException When no tenant is active.
     */
    public function tenantRoot(): string
    {
        $tenant = TenantContext::require();
        $tenantDir = str_replace('{tenant_key}', $tenant->getKey(), $this->pathTemplate);
        return rtrim($this->basePath, '/') . '/' . $tenantDir;
    }

    /**
     * Check if a path is within the current tenant's storage scope.
     */
    public function isInScope(string $absolutePath): bool
    {
        try {
            $root = $this->tenantRoot();
            return str_starts_with(realpath($absolutePath) ?: $absolutePath, realpath($root) ?: $root);
        } catch (\RuntimeException) {
            return false;
        }
    }

    // ── Internal ────────────────────────────────────────────────

    private function normalizePath(string $path): string
    {
        // Remove null bytes and normalize separators
        $path = str_replace("\0", '', $path);
        return str_replace('\\', '/', $path);
    }
}
