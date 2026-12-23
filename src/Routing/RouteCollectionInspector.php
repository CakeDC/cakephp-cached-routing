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
namespace CakeDC\CachedRouting\Routing;

use Cake\Routing\RouteCollection;
use ReflectionObject;
use Throwable;

/**
 * Find out why a route collection cannot be cached.
 */
class RouteCollectionInspector
{
    /**
     * Name the first element of the collection that cannot be serialized.
     *
     * @param \Cake\Routing\RouteCollection $collection The route collection to inspect.
     * @return string|null `_middleware[name]`, `route <template>`, `property[key]`,
     *   or null when no element can be blamed.
     */
    public static function findUnserializable(RouteCollection $collection): ?string
    {
        if (static::isSerializable($collection)) {
            return null;
        }

        // RouteCollection has no public list of its middleware.
        $properties = [];
        foreach ((new ReflectionObject($collection))->getProperties() as $property) {
            $properties[$property->getName()] = $property->getValue($collection);
        }

        foreach ((array)($properties['_middleware'] ?? []) as $name => $middleware) {
            if (!static::isSerializable($middleware)) {
                return "_middleware[{$name}]";
            }
        }

        foreach ($collection->routes() as $route) {
            if (!static::isSerializable($route)) {
                return "route {$route->template}";
            }
        }

        foreach ($properties as $property => $value) {
            foreach (is_array($value) ? $value : [] as $key => $element) {
                if (!static::isSerializable($element)) {
                    return "{$property}[{$key}]";
                }
            }
        }

        return null;
    }

    /**
     * @param mixed $value The value to try to serialize.
     * @return bool
     */
    protected static function isSerializable(mixed $value): bool
    {
        try {
            serialize($value);
        } catch (Throwable) {
            return false;
        }

        return true;
    }
}
