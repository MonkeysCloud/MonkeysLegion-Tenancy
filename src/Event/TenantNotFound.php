<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Event;

use MonkeysLegion\Events\Event;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Dispatched when tenant resolution fails (no tenant matched).
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class TenantNotFound extends Event
{
    public function __construct(
        public readonly string $host,
        public readonly string $path,
    ) {
        parent::__construct();
    }
}
