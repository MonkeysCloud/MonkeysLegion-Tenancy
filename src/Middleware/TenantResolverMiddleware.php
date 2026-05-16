<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Middleware;

use MonkeysLegion\Tenancy\Context\TenantContext;
use MonkeysLegion\Tenancy\Contracts\TenancyDriverInterface;
use MonkeysLegion\Tenancy\Contracts\TenantResolverInterface;
use MonkeysLegion\Tenancy\Event\TenantNotFound;
use MonkeysLegion\Tenancy\Event\TenantResolved;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * PSR-15 middleware that resolves the tenant from the request,
 * sets the TenantContext, activates the tenancy driver, and
 * cleans up after the response is sent.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class TenantResolverMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly TenantResolverInterface $resolver,
        private readonly TenancyDriverInterface $driver,
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly ?EventDispatcherInterface $events = null,
    ) {}

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        $tenant = $this->resolver->resolve($request);

        if ($tenant === null) {
            $this->events?->dispatch(new TenantNotFound(
                host: $request->getUri()->getHost(),
                path: $request->getUri()->getPath(),
            ));

            return $this->responseFactory->createResponse(404)
                ->withHeader('Content-Type', 'application/json');
        }

        // Check if tenant is operational
        if (!$tenant->isActive()) {
            return $this->responseFactory->createResponse(503)
                ->withHeader('Content-Type', 'application/json')
                ->withHeader('Retry-After', '3600');
        }

        // Activate tenant context
        TenantContext::set($tenant);
        $this->driver->connect($tenant);

        $this->events?->dispatch(new TenantResolved(
            tenant: $tenant,
            resolverClass: $this->resolver::class,
        ));

        try {
            // Add tenant to request attributes for downstream access
            $request = $request->withAttribute('tenant', $tenant);
            return $handler->handle($request);
        } finally {
            $this->driver->disconnect();
            TenantContext::reset();
        }
    }
}
