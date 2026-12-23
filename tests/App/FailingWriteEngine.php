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
namespace CakeDC\CachedRouting\Test\App;

use Cake\Cache\Engine\FileEngine;
use DateInterval;

class FailingWriteEngine extends FileEngine
{
    public function set(string $key, mixed $value, DateInterval|int|null $ttl = null): bool
    {
        return false;
    }
}
