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
namespace CakeDC\CachedRouting;

use Cake\Core\BasePlugin;

/**
 * Only needed for the console commands: the middleware works without loading the plugin.
 */
class CachedRoutingPlugin extends BasePlugin
{
    protected bool $bootstrapEnabled = false;

    protected bool $routesEnabled = false;

    protected bool $middlewareEnabled = false;

    protected bool $servicesEnabled = false;
}
