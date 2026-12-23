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
namespace CakeDC\CachedRouting\Command;

use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Routing\Router;
use CakeDC\CachedRouting\Routing\RouteCollectionInspector;
use Exception;

/**
 * Check that the application routes can be cached, for deploy and CI scripts.
 */
class CachedRoutingCheckCommand extends Command
{
    /**
     * @inheritDoc
     */
    public static function defaultName(): string
    {
        return 'cached_routing check';
    }

    /**
     * @inheritDoc
     */
    public static function getDescription(): string
    {
        return 'Check that the application routes can be cached.';
    }

    /**
     * Serialize the routes the console has loaded.
     *
     * @param \Cake\Console\Arguments $args The command arguments.
     * @param \Cake\Console\ConsoleIo $io The console io.
     * @return int
     */
    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $routeCollection = Router::getRouteCollection();
        try {
            serialize($routeCollection);
        } catch (Exception $e) {
            $offender = RouteCollectionInspector::findUnserializable($routeCollection);
            $io->error('Routes cannot be cached: ' . ($offender ?? $e->getMessage()));

            return static::CODE_ERROR;
        }

        $io->success('Routes can be cached.');

        return static::CODE_SUCCESS;
    }
}
