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
namespace CakeDC\CachedRouting\Test\TestCase\Routing;

use Cake\Routing\RouteCollection;
use Cake\TestSuite\TestCase;
use CakeDC\CachedRouting\Routing\RouteCollectionInspector;

class RouteCollectionInspectorTest extends TestCase
{
    public function testSerializableCollectionHasNoOffender(): void
    {
        $this->assertNull(RouteCollectionInspector::findUnserializable(new RouteCollection()));
    }

    public function testNamesElementOfAnExtraArrayProperty(): void
    {
        $collection = new class extends RouteCollection {
            protected array $callbacks = [];

            public function __construct()
            {
                $this->callbacks['boot'] = fn() => null;
            }
        };

        $this->assertSame('callbacks[boot]', RouteCollectionInspector::findUnserializable($collection));
    }

    public function testNoOffenderWhenNoElementCanBeBlamed(): void
    {
        $collection = new class extends RouteCollection {
            protected mixed $callback = null;

            public function __construct()
            {
                $this->callback = fn() => null;
            }
        };

        $this->assertNull(RouteCollectionInspector::findUnserializable($collection));
    }
}
