<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Event;

use MonkeysLegion\Events\Event;
use MonkeysLegion\Tenancy\Contracts\TenantInterface;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Dispatched when switching from one tenant context to another.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class TenantSwitched extends Event
{
    public function __construct(
        public readonly ?TenantInterface $previous,
        public readonly TenantInterface $current,
    ) {
        parent::__construct();
    }
}
