<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Enum;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Strategy for identifying the tenant from an incoming request.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
enum ResolutionStrategy: string
{
    case Domain     = 'domain';
    case Subdomain  = 'subdomain';
    case Header     = 'header';
    case Path       = 'path';
    case QueryParam = 'query_param';

    public function label(): string
    {
        return match ($this) {
            self::Domain     => 'Full Domain Match',
            self::Subdomain  => 'Subdomain Extraction',
            self::Header     => 'HTTP Header',
            self::Path       => 'URL Path Prefix',
            self::QueryParam => 'Query Parameter',
        };
    }
}
