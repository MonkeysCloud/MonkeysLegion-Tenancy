<?php

declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Tests\Integration;

use LogicException;
use MonkeysLegion\Database\Connection\ConnectionManager;
use MonkeysLegion\Http\Factory\HttpFactory;
use MonkeysLegion\Http\Message\Response;
use MonkeysLegion\Http\MiddlewareDispatcher;
use MonkeysLegion\Tenancy\Context\TenantContext;
use MonkeysLegion\Tenancy\Driver\SingleDatabaseDriver;
use MonkeysLegion\Tenancy\Middleware\TenantResolverMiddleware;
use MonkeysLegion\Tenancy\Resolver\HeaderResolver;
use MonkeysLegion\Tenancy\Scope\TenantScope;
use MonkeysLegion\Testing\WorkerTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

#[RequiresPhpExtension('pdo_sqlite')]
final class TenantRequestIsolationTest extends WorkerTestCase
{
    protected function setUp(): void
    {
        TenantContext::reset();
    }

    protected function tearDown(): void
    {
        TenantContext::reset();
    }

    #[DataProvider('requestSequences')]
    public function testProbeMatchesColdWorkerAfterTenantRequest(
        bool $warmupFails,
        ?string $probeTenant,
        int $expectedStatus,
        string $expectedBody,
    ): void {
        $this->assertRequestIsolation(
            self::bootWorker(...),
            static fn(): ServerRequestInterface => self::request('orchard', $warmupFails ? '/fail' : '/items'),
            static fn(): ServerRequestInterface => self::request($probeTenant),
            static function (ResponseInterface $response) use ($expectedStatus, $expectedBody): array {
                self::assertSame($expectedStatus, $response->getStatusCode());
                self::assertSame($expectedBody, (string) $response->getBody());

                return [
                    'status' => $response->getStatusCode(),
                    'headers' => $response->getHeaders(),
                    'body' => (string) $response->getBody(),
                ];
            },
        );
    }

    /** @return iterable<string, array{bool, ?string, int, string}> */
    public static function requestSequences(): iterable
    {
        foreach (['success' => false, 'failure' => true] as $outcome => $failed) {
            yield "$outcome then no tenant header" => [$failed, null, 404, ''];
            yield "$outcome then unknown tenant" => [$failed, 'unknown', 404, ''];
            yield "$outcome then different tenant" => [$failed, 'garden', 200, '{"tenant":"garden","items":["pear"]}'];
        }
    }

    private static function request(?string $tenant, string $path = '/items'): ServerRequestInterface
    {
        $request = new HttpFactory()->createServerRequest('GET', 'https://example.test' . $path);

        return $tenant === null ? $request : $request->withHeader('X-Tenant-ID', $tenant);
    }

    private static function bootWorker(): RequestHandlerInterface
    {
        $db = ConnectionManager::fromArray(['default' => ['driver' => 'sqlite', 'memory' => true]]);
        $connection = $db->connection();
        $connection->execute('CREATE TABLE tenants (id INTEGER PRIMARY KEY, `key` TEXT, status TEXT)');
        $connection->execute("INSERT INTO tenants VALUES (1, 'orchard', 'active'), (2, 'garden', 'active')");
        $connection->execute('CREATE TABLE items (tenant_id INTEGER, name TEXT)');
        $connection->execute("INSERT INTO items VALUES (1, 'apple'), (2, 'pear')");

        $driver = new SingleDatabaseDriver($db);
        $failure = new LogicException('Downstream handler failed');
        $handler = new readonly class($driver, $failure) implements RequestHandlerInterface {
            public function __construct(
                private SingleDatabaseDriver $driver,
                private LogicException $failure,
            ) {}

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $tenant = TenantContext::require();
                TenantRequestIsolationTest::assertSame($tenant, $request->getAttribute('tenant'));
                TenantRequestIsolationTest::assertSame($request->getHeaderLine('X-Tenant-ID'), $tenant->getKey());
                TenantRequestIsolationTest::assertTrue($this->driver->isConnected());

                $scope = TenantScope::apply('SELECT name FROM items');
                $items = $this->driver->tenantConnection()->query($scope['sql'], $scope['params'])->fetchAll(\PDO::FETCH_COLUMN);
                if ($request->getUri()->getPath() === '/fail') {
                    throw $this->failure;
                }

                return Response::json(['tenant' => $tenant->getKey(), 'items' => $items]);
            }
        };
        $pipeline = new MiddlewareDispatcher(
            [new TenantResolverMiddleware(new HeaderResolver($db), $driver, new HttpFactory())],
            $handler,
        );

        return new readonly class($pipeline, $driver, $failure) implements RequestHandlerInterface {
            public function __construct(
                private RequestHandlerInterface $pipeline,
                private SingleDatabaseDriver $driver,
                private LogicException $failure,
            ) {}

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                try {
                    $response = $this->pipeline->handle($request);
                    TenantRequestIsolationTest::assertNotSame('/fail', $request->getUri()->getPath());
                    if ($request->getHeaderLine('X-Tenant-ID') === 'orchard') {
                        TenantRequestIsolationTest::assertSame(200, $response->getStatusCode());
                        TenantRequestIsolationTest::assertSame('{"tenant":"orchard","items":["apple"]}', (string) $response->getBody());
                    }

                    return $response;
                } catch (LogicException $exception) {
                    TenantRequestIsolationTest::assertSame('/fail', $request->getUri()->getPath());
                    TenantRequestIsolationTest::assertSame($this->failure, $exception);

                    // Convert the expected exception only after it has left the middleware.
                    return new HttpFactory()->createResponse(500);
                } finally {
                    // Check the warm-up itself: a later valid tenant could overwrite leaked state.
                    TenantRequestIsolationTest::assertNull(TenantContext::get());
                    TenantRequestIsolationTest::assertFalse($this->driver->isConnected());
                }
            }
        };
    }
}
