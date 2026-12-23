CakeDC Cached Routing
=====================

After deprecation of the cache option in RoutingMiddleware in CakePHP 4.4+ and removal in CakePHP 5.0, the feature is
extracted here in case you still want to use it to speed up your routes loading when your routes do not include
non-serializable contents.

This plugin provides a replacement for the RoutingMiddleware to allow caching of the route collection.

Installation
------------

* `composer require cakedc/cakephp-cached-routing`
* Replace RoutingMiddleware reference in your `Application::middleware` function to

```php
    // ...
    ->add(new \CakeDC\CachedRouting\Routing\Middleware\CachedRoutingMiddleware($this, '_cake_routes_'))
    // ...
```
* Add the `_cake_routes_` cache settings in your `config/app_local.php`.

```php
    'Cache' => [
        // ...
        '_cake_routes_' => [
            'className' => \Cake\Cache\Engine\ApcuEngine::class,
            'prefix' => 'myapp_cake_routes_',
            'duration' => '+1 year',
        ],
    ],
```

What a cache hit skips
----------------------

When the route collection comes from the cache, neither your application's `routes()` nor the plugins' `routes()`
(`pluginRoutes()`) runs. Only what is stored in the route collection is restored. Anything else those methods do,
such as `Router::addUrlFilter()`, silently stops happening, so move it to `bootstrap()`.

Everything in the collection must be serializable. Register route middleware by class name
(`$routes->registerMiddleware('name', SomeMiddleware::class)`) rather than as an instance that holds a closure,
as `BodyParserMiddleware` does. If something cannot be serialized, a `FailedRouteCacheException` names it.

Operating the cache
-------------------

**Disable it in development**, or changes to your routes will not show up:

```php
    ->add(new \CakeDC\CachedRouting\Routing\Middleware\CachedRoutingMiddleware(
        $this,
        Configure::read('debug') ? null : '_cake_routes_',
    ))
```

**Engine.** APCu is the fastest, but each PHP server has its own copy and the command line cannot clear the one
PHP-FPM uses. Use `File` or `Redis` if you need to clear the cache from the command line.

**Deploying.** A cached collection is used until it expires or is removed, so clear it when your routes change.
`bin/cake cache clear_all` does not clear the APCu cache of PHP-FPM: reload PHP-FPM, or change the cache key on each
release. The key is the third constructor argument (`routeCollection` by default):

```php
    new CachedRoutingMiddleware($this, '_cake_routes_', 'routes_' . Configure::read('App.version'))
```

`App.version` stands for whatever identifies a release in your application. A new key also keeps releases that share
`tmp/` or a cache server from reading each other's routes.

Checking that routes can be cached
----------------------------------

To fail a deploy or CI job before the problem reaches users, load the plugin and run the check command:

```bash
bin/cake plugin load CakeDC/CachedRouting
bin/cake cached_routing check
```

It exits with an error and names the element that cannot be serialized. It checks the routes as the console loads
them, so routes that are only added for web requests are not covered. Loading the plugin is only needed for this
command.

Requirements
------------

* CakePHP 5.0+
* PHP 8.1+

Support
-------

For bugs and feature requests, please use the [issues](https://github.com/CakeDC/cakephp-cached-routing/issues) section of this repository.

Commercial support is also available, [contact us](https://www.cakedc.com/contact) for more information.

Contributing
------------

This repository follows the [CakeDC Plugin Standard](https://www.cakedc.com/plugin-standard). If you'd like to contribute new features, enhancements or bug fixes to the plugin, please read our [Contribution Guidelines](https://www.cakedc.com/contribution-guidelines) for detailed instructions.

License
-------

Copyright 2023 Cake Development Corporation (CakeDC). All rights reserved.

Licensed under the [MIT](http://www.opensource.org/licenses/mit-license.php) License. Redistributions of the source code included in this repository must retain the copyright notice found in each file.
