<?php

declare(strict_types=1);

namespace FabianBeiner\Todoist\Tests\Unit;

use FabianBeiner\Todoist\Tests\Support\TestTodoistClient;
use FabianBeiner\Todoist\TodoistClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

abstract class AbstractUnitTestCase extends TestCase
{
    protected MockHandler $mock;
    protected array $history = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->mock = new MockHandler();
        $this->history = [];
    }

    protected function createTestClient(string $language = 'en'): TestTodoistClient
    {
        $stack = HandlerStack::create($this->mock);
        $stack->push(Middleware::history($this->history));

        return new TestTodoistClient('test-token', $language, ['handler' => $stack]);
    }

    protected function createClient(string $language = 'en'): TodoistClient
    {
        return $this->createTestClient($language);
    }

    protected function queue(Response ...$responses): void
    {
        $this->mock->append(...$responses);
    }

    protected function lastRequest(): RequestInterface
    {
        return $this->history[array_key_last($this->history)]['request'];
    }

    protected function queryOf(RequestInterface $request): array
    {
        parse_str($request->getUri()->getQuery(), $query);

        return $query;
    }
}
