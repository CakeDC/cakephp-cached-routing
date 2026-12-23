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
namespace CakeDC\CachedRouting\Test\TestCase\Command;

use Cake\Console\CommandCollection;
use Cake\Console\CommandInterface;
use Cake\Console\ConsoleIo;
use Cake\Console\TestSuite\StubConsoleOutput;
use Cake\Core\Plugin;
use Cake\Http\Middleware\BodyParserMiddleware;
use Cake\Routing\Router;
use Cake\TestSuite\TestCase;
use CakeDC\CachedRouting\CachedRoutingPlugin;
use CakeDC\CachedRouting\Command\CachedRoutingCheckCommand;

class CachedRoutingCheckCommandTest extends TestCase
{
    protected StubConsoleOutput $out;

    protected StubConsoleOutput $err;

    public function setUp(): void
    {
        parent::setUp();

        Router::reload();
        $this->out = new StubConsoleOutput();
        $this->err = new StubConsoleOutput();
    }

    public function testCacheableRoutes(): void
    {
        Router::createRouteBuilder('/')->connect('/articles', ['controller' => 'Articles', 'action' => 'index']);

        $this->assertSame(CommandInterface::CODE_SUCCESS, $this->runCommand());
        $this->assertStringContainsString('Routes can be cached.', implode("\n", $this->out->messages()));
    }

    public function testUncacheableRoutes(): void
    {
        Router::createRouteBuilder('/')->registerMiddleware('bodyParser', new BodyParserMiddleware());

        $this->assertSame(CommandInterface::CODE_ERROR, $this->runCommand());
        $this->assertStringContainsString('_middleware[bodyParser]', implode("\n", $this->err->messages()));
    }

    public function testPluginRegistersCommand(): void
    {
        $plugin = new CachedRoutingPlugin();
        Plugin::getCollection()->add($plugin);
        try {
            $commands = $plugin->console(new CommandCollection());
            $this->assertTrue($commands->has('cached_routing check'));
        } finally {
            Plugin::getCollection()->remove($plugin->getName());
        }
    }

    protected function runCommand(): ?int
    {
        $command = new CachedRoutingCheckCommand();

        return $command->run([], new ConsoleIo($this->out, $this->err));
    }
}
