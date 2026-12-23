<?php
declare(strict_types=1);

/**
 * Copyright 2013 - 2023, Cake Development Corporation (https://www.cakedc.com)
 *
 * Licensed under The MIT License
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright Copyright 2013 - 2023, Cake Development Corporation (https://www.cakedc.com)
 * @license MIT License (http://www.opensource.org/licenses/mit-license.php)
 */

namespace CakeDC\CachedRouting\Test\TestCase\Routing\Middleware;

use Cake\Cache\Cache;
use Cake\Cache\Exception\CacheWriteException;
use Cake\Http\Middleware\BodyParserMiddleware;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use Cake\Http\ServerRequestFactory;
use Cake\Routing\RouteBuilder;
use Cake\Routing\RouteCollection;
use Cake\Routing\Router;
use Cake\TestSuite\TestCase;
use CakeDC\CachedRouting\Routing\Exception\FailedRouteCacheException;
use CakeDC\CachedRouting\Routing\Middleware\CachedRoutingMiddleware;
use CakeDC\CachedRouting\Test\App\Application;
use CakeDC\CachedRouting\Test\App\FailingWriteEngine;
use CakeDC\CachedRouting\Test\App\TestRequestHandler;
use CakeDC\CachedRouting\Test\App\UnserializableMiddleware;
use Closure;
use RuntimeException;

class CachedRoutingMiddlewareTest extends TestCase
{
    public function tearDown(): void
    {
        parent::tearDown();

        Cache::enable();
        if (in_array('_cake_router_', Cache::configured(), true)) {
            Cache::clear('_cake_router_');
        }
        Cache::drop('_cake_router_');
    }

    /**
     * Test we store route collection in cache.
     */
    public function testCacheRoutes(): void
    {
        $cacheConfigName = '_cake_router_';
        Cache::setConfig($cacheConfigName, [
            'engine' => 'File',
            'path' => CACHE,
        ]);
        $request = ServerRequestFactory::fromGlobals(['REQUEST_URI' => '/articles']);
        $middleware = new CachedRoutingMiddleware(new Application(), $cacheConfigName);
        $middleware->process($request, new TestRequestHandler());

        $routeCollection = Cache::read('routeCollection', $cacheConfigName);
        $this->assertInstanceOf(RouteCollection::class, $routeCollection);
    }

    public function testFailedRouteCache(): void
    {
        Cache::setConfig('_cake_router_', [
            'engine' => 'File',
            'path' => CACHE,
        ]);

        $app = $this->createMock(Application::class);
        $app
            ->method('routes')
            ->will($this->returnCallback(function (RouteBuilder $routes) use ($app) {
                return $routes->registerMiddleware('should fail', new UnserializableMiddleware($app));
            }));

        $middleware = new CachedRoutingMiddleware($app, '_cake_router_');
        $request = ServerRequestFactory::fromGlobals(['REQUEST_URI' => '/articles']);

        $this->expectException(FailedRouteCacheException::class);
        $this->expectExceptionMessage('Unable to cache route collection.');
        $middleware->process($request, new TestRequestHandler());
    }

    /**
     * Test that when cache returns a non-RouteCollection value, it gets deleted and a new RouteCollection is created.
     */
    public function testInvalidCachedValue(): void
    {
        $cacheConfigName = '_cake_router_';
        Cache::setConfig($cacheConfigName, [
            'engine' => 'File',
            'path' => CACHE,
        ]);

        Cache::write(CachedRoutingMiddleware::ROUTE_COLLECTION_CACHE_KEY, 'not a route collection', $cacheConfigName);
        $this->assertEquals('not a route collection', Cache::read(CachedRoutingMiddleware::ROUTE_COLLECTION_CACHE_KEY, $cacheConfigName));

        $request = ServerRequestFactory::fromGlobals(['REQUEST_URI' => '/articles']);
        $middleware = new CachedRoutingMiddleware(new Application(), $cacheConfigName);
        $response = $middleware->process($request, new TestRequestHandler());

        $this->assertInstanceOf(Response::class, $response);
        $this->assertNull(Cache::read(CachedRoutingMiddleware::ROUTE_COLLECTION_CACHE_KEY, $cacheConfigName));
        $this->assertInstanceOf(RouteCollection::class, Router::getRouteCollection());
    }

    public function testFailureNamesMiddleware(): void
    {
        $middleware = $this->middlewareFor(function (RouteBuilder $routes): void {
            $routes->registerMiddleware('bodyParser', new BodyParserMiddleware());
        });

        $this->expectException(FailedRouteCacheException::class);
        $this->expectExceptionMessage('_middleware[bodyParser]');
        $middleware->process($this->articlesRequest(), new TestRequestHandler());
    }

    public function testFailureNamesRoute(): void
    {
        $middleware = $this->middlewareFor(function (RouteBuilder $routes): void {
            $routes->connect('/closure', ['controller' => 'Articles', 'action' => 'index', 'callback' => fn() => null]);
        });

        $this->expectException(FailedRouteCacheException::class);
        $this->expectExceptionMessage('route /closure');
        $middleware->process($this->articlesRequest(), new TestRequestHandler());
    }

    public function testRoutesErrorIsNotReportedAsCacheFailure(): void
    {
        $middleware = $this->middlewareFor(function (): void {
            throw new RuntimeException('broken routes');
        });

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('broken routes');
        $middleware->process($this->articlesRequest(), new TestRequestHandler());
    }

    public function testWriteFailureDoesNotBlameSerialization(): void
    {
        Cache::setConfig('_cake_router_', ['className' => FailingWriteEngine::class, 'path' => CACHE]);
        $middleware = new CachedRoutingMiddleware(new Application(), '_cake_router_');

        try {
            $middleware->process($this->articlesRequest(), new TestRequestHandler());
            $this->fail('Expected FailedRouteCacheException');
        } catch (FailedRouteCacheException $e) {
            $this->assertStringStartsWith('Unable to cache route collection.', $e->getMessage());
            $this->assertStringNotContainsString('serializable', $e->getMessage());
            $this->assertInstanceOf(CacheWriteException::class, $e->getPrevious());
        }
    }

    public function testCustomCacheKey(): void
    {
        Cache::setConfig('_cake_router_', [
            'engine' => 'File',
            'path' => CACHE,
        ]);
        $middleware = new CachedRoutingMiddleware(new Application(), '_cake_router_', 'routes_v2');
        $middleware->process($this->articlesRequest(), new TestRequestHandler());

        $this->assertInstanceOf(RouteCollection::class, Cache::read('routes_v2', '_cake_router_'));
        $this->assertNull(Cache::read('routeCollection', '_cake_router_'));
    }

    public function testCachedRoutesAreReused(): void
    {
        $calls = 0;
        $middleware = $this->middlewareFor(function (RouteBuilder $routes) use (&$calls): void {
            $calls++;
            $routes->connect('/articles', ['controller' => 'Articles', 'action' => 'index']);
        });

        $middleware->process($this->articlesRequest(), new TestRequestHandler());
        Router::reload();
        $middleware->process($this->articlesRequest(), new TestRequestHandler());

        $this->assertSame(1, $calls);
        $this->assertCount(1, Router::getRouteCollection()->routes());
    }

    protected function middlewareFor(Closure $routes): CachedRoutingMiddleware
    {
        Cache::setConfig('_cake_router_', [
            'engine' => 'File',
            'path' => CACHE,
        ]);
        $app = $this->createMock(Application::class);
        $app->method('routes')->willReturnCallback($routes);

        return new CachedRoutingMiddleware($app, '_cake_router_');
    }

    protected function articlesRequest(): ServerRequest
    {
        return ServerRequestFactory::fromGlobals(['REQUEST_URI' => '/articles']);
    }
}
