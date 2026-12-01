<?php

declare(strict_types=1);

namespace FabianBeiner\Todoist\Tests\Unit;

use FabianBeiner\Todoist\TodoistException;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;

final class CommentsTest extends AbstractUnitTestCase
{
    public function testGetAllCommentsByTaskPaginates(): void
    {
        $this->queue(
            new Response(200, [], '{"results":[{"id":"c1","content":"a"}],"next_cursor":"c1"}'),
            new Response(200, [], '{"results":[{"id":"c2","content":"b"}],"next_cursor":null}')
        );

        $comments = $this->createClient()->getAllCommentsByTask('t1');

        $this->assertSame(['c1', 'c2'], array_column($comments, 'id'));
        $first = $this->queryOf($this->history[0]['request']);
        $this->assertSame('t1', $first['task_id']);
        $this->assertSame('200', $first['limit']);
        $this->assertSame('c1', $this->queryOf($this->history[1]['request'])['cursor']);
    }

    public function testGetAllCommentsByProjectPaginates(): void
    {
        $this->queue(
            new Response(200, [], '{"results":[{"id":"c1","content":"a"}],"next_cursor":"c1"}'),
            new Response(200, [], '{"results":[{"id":"c2","content":"b"}],"next_cursor":null}')
        );

        $comments = $this->createClient()->getAllCommentsByProject('p1');

        $this->assertSame(['c1', 'c2'], array_column($comments, 'id'));
        $first = $this->queryOf($this->history[0]['request']);
        $this->assertSame('p1', $first['project_id']);
        $this->assertSame('200', $first['limit']);
    }

    #[DataProvider('invalidCommentCalls')]
    public function testInvalidCommentTypeThrows(string $call): void
    {
        $this->expectException(\InvalidArgumentException::class);

        if ($call === 'getAllComments') {
            $this->createClient()->getAllComments('invalid', 'id');
        } else {
            $this->createClient()->createComment('invalid', 'id', 'text');
        }
    }

    public function testCreateCommentPassesAttachment(): void
    {
        $this->queue(new Response(200, [], '{"id":"c1","content":"text"}'));

        $this->createClient()->createCommentForTask('t1', 'text', [
            'content' => 'optional',
            'task_id' => 'optional',
            'project_id' => 'wrong',
            'attachment' => ['file_name' => 'a.txt'],
            'uids_to_notify' => [1, 2],
        ]);

        $body = json_decode((string) $this->lastRequest()->getBody(), true);
        $this->assertSame('text', $body['content']);
        $this->assertSame('t1', $body['task_id']);
        $this->assertArrayNotHasKey('project_id', $body);
        $this->assertSame(['file_name' => 'a.txt'], $body['attachment']);
        $this->assertSame([1, 2], $body['uids_to_notify']);
    }

    public function testCreateCommentForProjectWinsProjectId(): void
    {
        $this->queue(new Response(200, [], '{"id":"c1","content":"text"}'));

        $this->createClient()->createCommentForProject('p1', 'text', [
            'task_id' => 'wrong',
            'project_id' => 'optional',
        ]);

        $body = json_decode((string) $this->lastRequest()->getBody(), true);
        $this->assertSame('p1', $body['project_id']);
        $this->assertArrayNotHasKey('task_id', $body);
    }

    public function testGetComment(): void
    {
        $this->queue(new Response(200, [], '{"id":"c1","content":"a"}'));

        $this->assertSame('c1', $this->createClient()->getComment('c1')['id']);
    }

    public function testGetCommentThrowsOn404(): void
    {
        $this->expectException(TodoistException::class);
        $this->queue(new Response(404));

        $this->createClient()->getComment('c1');
    }

    public function testUpdateComment(): void
    {
        $this->queue(new Response(200, [], '{"id":"c1","content":"new"}'));

        $this->createClient()->updateComment('c1', 'new');

        $body = json_decode((string) $this->lastRequest()->getBody(), true);
        $this->assertSame('new', $body['content']);
    }

    public function testUpdateCommentThrowsOn404(): void
    {
        $this->expectException(TodoistException::class);
        $this->queue(new Response(404));

        $this->createClient()->updateComment('c1', 'new');
    }

    public function testDeleteCommentReturnsTrueOn204(): void
    {
        $this->queue(new Response(204));

        $this->assertTrue($this->createClient()->deleteComment('c1'));
    }

    #[DataProvider('httpErrorStatuses')]
    public function testDeleteCommentThrowsOnHttpErrors(int $status): void
    {
        $this->expectException(TodoistException::class);
        $this->queue(new Response($status));

        $this->createClient()->deleteComment('c1');
    }

    public static function invalidCommentCalls(): array
    {
        return [['getAllComments'], ['createComment']];
    }

    public static function httpErrorStatuses(): array
    {
        return [[400], [401], [403], [404]];
    }
}
