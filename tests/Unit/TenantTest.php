<?php

declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Tests\Unit;

use MonkeysLegion\Tenancy\Entity\Tenant;
use MonkeysLegion\Tenancy\Enum\TenantStatus;
use PHPUnit\Framework\TestCase;

final class TenantTest extends TestCase
{
    public function testLifecycleUpdatesStatusAndOperationalState(): void
    {
        $tenant = Tenant::create('orchard', 'Orchard');

        self::assertSame(TenantStatus::Pending, $tenant->getStatus());
        self::assertFalse($tenant->isActive());

        $tenant->activate();
        self::assertSame(TenantStatus::Active, $tenant->getStatus());
        self::assertTrue($tenant->isActive());

        $tenant->suspend();
        self::assertSame(TenantStatus::Suspended, $tenant->getStatus());
        self::assertTrue($tenant->isSuspended);
        self::assertFalse($tenant->isActive());

        $tenant->archive();
        self::assertSame(TenantStatus::Archived, $tenant->getStatus());
        self::assertFalse($tenant->isSuspended);
        self::assertFalse($tenant->isActive());

        $tenant->markDeleted();
        self::assertSame(TenantStatus::Deleted, $tenant->getStatus());
        self::assertFalse($tenant->isActive());
    }

    public function testHydratedConnectionFieldsAndUpdatedMetadataSurvivePersistenceMapping(): void
    {
        $tenant = Tenant::fromRow([
            'id' => '42',
            'key' => 'orchard',
            'name' => 'Orchard',
            'database_name' => 'orchard_db',
            'status' => 'active',
            'metadata' => '{"locale":"en"}',
        ]);

        self::assertSame(42, $tenant->getId());
        self::assertSame(['database' => 'orchard_db', 'schema' => null, 'key' => 'orchard'], $tenant->connectionConfig());
        self::assertTrue($tenant->isActive());
        self::assertSame('en', $tenant->getMetadataValue('locale'));
        self::assertSame('UTC', $tenant->getMetadataValue('timezone', 'UTC'));

        $tenant->setMetadata('locale', 'es');
        $reloaded = Tenant::fromRow($tenant->toRow());

        self::assertSame($tenant->connectionConfig(), $reloaded->connectionConfig());
        self::assertSame(TenantStatus::Active, $reloaded->getStatus());
        self::assertSame(['locale' => 'es'], $reloaded->getMetadata());
    }
}
