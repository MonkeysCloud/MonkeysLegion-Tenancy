<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Event;

use MonkeysLegion\Events\Event;
use MonkeysLegion\Tenancy\Contracts\TenantInterface;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class TenantSuspended extends Event
{
    public function __construct(
        public readonly TenantInterface $tenant,
        public readonly string $reason,
    ) {
        parent::__construct();
    }
}
