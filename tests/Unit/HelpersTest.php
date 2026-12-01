<?php

declare(strict_types=1);

namespace FabianBeiner\Todoist\Tests\Unit;

use FabianBeiner\Todoist\TodoistException;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;

final class HelpersTest extends AbstractUnitTestCase
{
    public function testHandleResponseDecodes200(): void
    {
        $this->assertSame(['id' => '1'], $this->createTestClient()->response(new Response(200, [], '{"id":"1"}')));
    }

    public function testHandleResponseReturnsEmptyArrayFor204(): void
    {
        $this->assertSame([], $this->createTestClient()->response(new Response(204)));
    }

    public function testHandleResponseThrowsFor400WithApiMessage(): void
    {
        $this->expectException(TodoistException::class);
        $this->expectExceptionMessage('bad request');
        $this->createTestClient()->response(new Response(400, [], '{"error":"bad request"}'));
    }

    public function testHandleResponseThrowsFor401(): void
    {
        $this->expectException(TodoistException::class);
        $this->createTestClient()->response(new Response(401));
    }

    public function testHandleResponseSetsHttpStatusAsCode(): void
    {
        try {
            $this->createTestClient()->response(new Response(401));
            $this->fail('Expected TodoistException.');
        } catch (TodoistException $exception) {
            $this->assertSame(401, $exception->getCode());
        }
    }

    public function testHandleResponseThrowsFor402(): void
    {
        $this->expectException(TodoistException::class);
        $this->createTestClient()->response(new Response(402));
    }

    public function testHandleResponseThrowsFor403(): void
    {
        $this->expectException(TodoistException::class);
        $this->createTestClient()->response(new Response(403));
    }

    public function testHandleResponseThrowsFor404(): void
    {
        $this->expectException(TodoistException::class);
        $this->expectExceptionMessage('Resource not found');
        $this->createTestClient()->response(new Response(404));
    }

    public function testHandleResponseThrowsFor429WithRetryAfter(): void
    {
        $this->expectException(TodoistException::class);
        $this->expectExceptionMessage('60');
        $this->createTestClient()->response(new Response(429, ['Retry-After' => '60'], '{"error":"rate limited"}'));
    }

    public function testHandleResponseThrowsFor500(): void
    {
        $this->expectException(TodoistException::class);
        $this->createTestClient()->response(new Response(500));
    }

    public function testHandleResponseThrowsFor502(): void
    {
        $this->expectException(TodoistException::class);
        $this->createTestClient()->response(new Response(502));
    }

    public function testHandleResponseThrowsForInvalidJson(): void
    {
        $this->expectException(TodoistException::class);
        $this->createTestClient()->response(new Response(200, [], '{not json'));
    }

    public function testGetAllPagesFollowsCursor(): void
    {
        $this->queue(
            new Response(200, [], '{"results":[{"id":"1"}],"next_cursor":"c1"}'),
            new Response(200, [], '{"results":[{"id":"2"}],"next_cursor":null}')
        );

        $result = $this->createTestClient()->pages('tasks', ['project_id' => 'p']);

        $this->assertSame(['1', '2'], array_column($result, 'id'));
        $first = $this->queryOf($this->history[0]['request']);
        $second = $this->queryOf($this->history[1]['request']);
        $this->assertSame('p', $first['project_id']);
        $this->assertSame('200', $first['limit']);
        $this->assertSame('c1', $second['cursor']);
        $this->assertSame('p', $second['project_id']);
    }

    public function testGetAllPagesStopsOnNullCursor(): void
    {
        $this->queue(new Response(200, [], '{"results":[],"next_cursor":null}'));

        $this->assertSame([], $this->createTestClient()->pages('labels'));
        $this->assertCount(1, $this->history);
    }

    public function testGetAllPagesThrowsOnRepeatedCursor(): void
    {
        $this->expectException(TodoistException::class);
        $this->queue(
            new Response(200, [], '{"results":[],"next_cursor":"c1"}'),
            new Response(200, [], '{"results":[],"next_cursor":"c1"}')
        );
        $this->createTestClient()->pages('tasks');
    }

    public function testGetAllPagesThrowsOnMalformedResults(): void
    {
        $this->expectException(TodoistException::class);
        $this->expectExceptionMessage('malformed');
        $this->queue(new Response(200, [], '{"results":"bad","next_cursor":null}'));
        $this->createTestClient()->pages('tasks');
    }

    public function testGetAllPagesThrowsOnNonStringCursor(): void
    {
        $this->expectException(TodoistException::class);
        $this->expectExceptionMessage('malformed pagination cursor');
        $this->queue(new Response(200, [], '{"results":[],"next_cursor":["c1"]}'));
        $this->createTestClient()->pages('tasks');
    }

    public function testValidateIdRejectsNullAndEmpty(): void
    {
        $client = $this->createTestClient();
        $this->assertFalse($client->id(null));
        $this->assertFalse($client->id(''));
        $this->assertTrue($client->id('id'));
    }

    public function testValidateIdRejectsTraversalAndQueryPayloads(): void
    {
        $client = $this->createTestClient();

        foreach ([
            '123/../../projects/555',
            '1/../../tasks/2',
            '..',
            '123?foo=bar',
            'a#b',
            'a%2Fb',
            'a b',
        ] as $payload) {
            $this->assertFalse($client->id($payload), $payload);
        }

        $this->assertTrue($client->id('6X7rM8997g5x8m9'));
        $this->assertTrue($client->id('task_id-1'));
    }

    public function testHandleResponseNeutralizesUpstreamErrorText(): void
    {
        try {
            $this->createTestClient()->response(new Response(400, [], json_encode([
                'error' => "bad\nline\x1b[31mRED\x00end",
            ])));
            $this->fail('Expected TodoistException.');
        } catch (TodoistException $exception) {
            $message = $exception->getMessage();
            $this->assertStringContainsString('bad', $message);
            $this->assertStringNotContainsString("\n", $message);
            $this->assertStringNotContainsString("\x1b", $message);
            $this->assertStringNotContainsString("\x00", $message);
        }
    }

    public function testHandleResponseCapsUpstreamErrorText(): void
    {
        try {
            $this->createTestClient()->response(new Response(400, [], json_encode([
                'error' => str_repeat('a', 100000),
            ])));
            $this->fail('Expected TodoistException.');
        } catch (TodoistException $exception) {
            $this->assertLessThanOrEqual(303, strlen($exception->getMessage()));
        }
    }

    #[DataProvider('blankRequiredInputs')]
    public function testBlankRequiredInputReturnsFalseWithoutSending(string $method, array $arguments): void
    {
        $client = $this->createClient();

        $this->assertFalse($client->{$method}(...$arguments));
        $this->assertCount(0, $this->history);
    }

    public static function blankRequiredInputs(): array
    {
        return [
            'createTask' => ['createTask', ['   ']],
            'createComment' => ['createComment', ['task', 't1', '   ']],
            'updateComment' => ['updateComment', ['c1', '   ']],
            'createProject' => ['createProject', ['   ']],
            'createLabel' => ['createLabel', ['   ']],
            'renameSharedLabels name' => ['renameSharedLabels', ['   ', 'new']],
            'renameSharedLabels new name' => ['renameSharedLabels', ['old', '   ']],
            'removeSharedLabels' => ['removeSharedLabels', ['   ']],
            'createSection' => ['createSection', ['   ', 'p1']],
            'updateSection' => ['updateSection', ['s1', '   ']],
        ];
    }
}
