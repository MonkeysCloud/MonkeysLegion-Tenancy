<?php

declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Tests\Unit;

use MonkeysLegion\Tenancy\Context\TenantContext;
use MonkeysLegion\Tenancy\Entity\Tenant;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class TenantContextTest extends TestCase
{
    protected function setUp(): void
    {
        TenantContext::reset();
    }

    protected function tearDown(): void
    {
        TenantContext::reset();
    }

    public function testResetClearsTheCurrentTenantAndItsIdentifiers(): void
    {
        $tenant = Tenant::fromRow(['id' => '42', 'key' => 'orchard']);
        TenantContext::set($tenant);

        self::assertTrue(TenantContext::isResolved());
        self::assertSame($tenant, TenantContext::get());
        self::assertSame($tenant, TenantContext::require());
        self::assertSame(42, TenantContext::id());
        self::assertSame('orchard', TenantContext::key());

        TenantContext::reset();

        self::assertFalse(TenantContext::isResolved());
        self::assertNull(TenantContext::get());
        self::assertNull(TenantContext::id());
        self::assertNull(TenantContext::key());
    }

    public function testRequireThrowsWhenNoTenantHasBeenSet(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No tenant resolved');

        TenantContext::require();
    }

    public function testNestedRunsReturnTheCallbackValueAndRestoreEachPreviousContext(): void
    {
        $outer = Tenant::create('orchard', 'Orchard');
        $inner = Tenant::create('garden', 'Garden');

        $value = TenantContext::run($outer, static function () use ($outer, $inner): string {
            self::assertSame($outer, TenantContext::require());

            $key = TenantContext::run($inner, static function () use ($inner): string {
                self::assertSame($inner, TenantContext::require());

                return $inner->getKey();
            });

            self::assertSame($outer, TenantContext::require());

            return $key;
        });

        self::assertSame('garden', $value);
        self::assertNull(TenantContext::get());
    }

    public function testRunRestoresThePreviousTenantWhenTheCallbackThrows(): void
    {
        $previous = Tenant::create('orchard', 'Orchard');
        $temporary = Tenant::create('garden', 'Garden');
        $failure = new RuntimeException('Work could not complete');
        TenantContext::set($previous);

        try {
            TenantContext::run($temporary, static function () use ($temporary, $failure): never {
                self::assertSame($temporary, TenantContext::require());

                throw $failure;
            });
            self::fail('The original callback exception should propagate');
        } catch (RuntimeException $caught) {
            self::assertSame($failure, $caught);
        }

        self::assertSame($previous, TenantContext::require());
    }
}
