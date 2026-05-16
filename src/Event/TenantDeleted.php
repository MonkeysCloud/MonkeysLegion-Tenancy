<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Event;

use MonkeysLegion\Events\Event;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class TenantDeleted extends Event
{
    public function __construct(
        public readonly int|string $tenantId,
        public readonly string $tenantKey,
    ) {
        parent::__construct();
    }
}
