<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Event;

use MonkeysLegion\Events\Event;
use MonkeysLegion\Tenancy\Contracts\TenantInterface;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Dispatched when a tenant is successfully resolved from a request.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class TenantResolved extends Event
{
    public function __construct(
        public readonly TenantInterface $tenant,
        public readonly string $resolverClass,
    ) {
        parent::__construct();
    }
}
