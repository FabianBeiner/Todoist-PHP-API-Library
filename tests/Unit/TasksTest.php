<?php

declare(strict_types=1);

namespace FabianBeiner\Todoist\Tests\Unit;

use FabianBeiner\Todoist\TodoistException;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;

final class TasksTest extends AbstractUnitTestCase
{
    public function testGetAllTasksPaginates(): void
    {
        $this->queue(
            new Response(200, [], '{"results":[{"id":"t1","content":"a"}],"next_cursor":"c1"}'),
            new Response(200, [], '{"results":[{"id":"t2","content":"b"}],"next_cursor":null}')
        );

        $tasks = $this->createClient()->getAllTasks(['project_id' => 'p']);

        $this->assertSame(['t1', 't2'], array_column($tasks, 'id'));
        $this->assertSame('200', $this->queryOf($this->history[0]['request'])['limit']);
        $this->assertSame('c1', $this->queryOf($this->history[1]['request'])['cursor']);
    }

    public function testGetAllTasksRemovesCallerLimitAndCursor(): void
    {
        $this->queue(new Response(200, [], '{"results":[],"next_cursor":null}'));

        $this->createClient()->getAllTasks(['limit' => 5, 'cursor' => 'caller']);

        $query = $this->queryOf($this->lastRequest());
        $this->assertSame('200', $query['limit']);
        $this->assertArrayNotHasKey('cursor', $query);
    }

    public function testGetAllTasksPassesUnknownParameters(): void
    {
        $this->queue(new Response(200, [], '{"results":[],"next_cursor":null}'));

        $this->createClient()->getAllTasks(['project_id' => 'p', 'foo' => 'bar']);

        $query = $this->queryOf($this->lastRequest());
        $this->assertSame('p', $query['project_id']);
        $this->assertSame('bar', $query['foo']);
    }

    public function testGetAllTasksFilterRoutesToFilterEndpoint(): void
    {
        $this->queue(new Response(200, [], '{"results":[],"next_cursor":null}'));

        $this->createClient('de')->getAllTasks(['filter' => 'today', 'lang' => 'fr', 'limit' => 5, 'cursor' => 'x']);

        $request = $this->lastRequest();
        $query = $this->queryOf($request);
        $this->assertSame('/api/v1/tasks/filter', $request->getUri()->getPath());
        $this->assertSame('today', $query['query']);
        $this->assertSame('fr', $query['lang']);
        $this->assertSame('200', $query['limit']);
        $this->assertArrayNotHasKey('cursor', $query);
    }

    public function testGetAllTasksFilterUsesConstructorLanguage(): void
    {
        $this->queue(new Response(200, [], '{"results":[],"next_cursor":null}'));

        $this->createClient('de')->getAllTasks(['filter' => 'today']);

        $this->assertSame('de', $this->queryOf($this->lastRequest())['lang']);
    }

    public function testGetAllTasksFilterRejectsUnsupportedParameter(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->createClient()->getAllTasks(['filter' => 'today', 'project_id' => 'p']);
    }

    public function testGetAllTasksFilterRemovesLimitAndCursor(): void
    {
        $this->queue(new Response(200, [], '{"results":[],"next_cursor":null}'));

        $this->createClient()->getAllTasks(['filter' => 'today', 'limit' => 5, 'cursor' => 'caller']);

        $query = $this->queryOf($this->lastRequest());
        $this->assertSame('200', $query['limit']);
        $this->assertArrayNotHasKey('cursor', $query);
    }

    public function testGetTask(): void
    {
        $this->queue(new Response(200, [], '{"id":"t1","content":"a"}'));

        $this->assertSame('t1', $this->createClient()->getTask('t1')['id']);
    }

    public function testGetTaskThrowsOn404(): void
    {
        $this->expectException(TodoistException::class);
        $this->queue(new Response(404));

        $this->createClient()->getTask('t1');
    }

    public function testCreateTaskPassesNewFields(): void
    {
        $this->queue(new Response(200, [], '{"id":"t1","content":"x"}'));

        $this->createClient()->createTask('x', [
            'duration' => 60,
            'duration_unit' => 'minute',
            'deadline_date' => '2026-12-31',
        ]);

        $body = json_decode((string) $this->lastRequest()->getBody(), true);
        $this->assertSame(60, $body['duration']);
        $this->assertSame('minute', $body['duration_unit']);
        $this->assertSame('2026-12-31', $body['deadline_date']);
    }

    public function testCreateTaskRequiredContentWins(): void
    {
        $this->queue(new Response(200, [], '{"id":"t1","content":"required"}'));

        $this->createClient()->createTask('required', ['content' => 'optional']);

        $body = json_decode((string) $this->lastRequest()->getBody(), true);
        $this->assertSame('required', $body['content']);
    }

    public function testCreateTaskUsesDueLangDefault(): void
    {
        $this->queue(new Response(200, [], '{"id":"t1"}'));

        $this->createClient('de')->createTask('x', ['due_string' => 'tomorrow']);

        $body = json_decode((string) $this->lastRequest()->getBody(), true);
        $this->assertSame('de', $body['due_lang']);
    }

    public function testExplicitLanguageWins(): void
    {
        $this->queue(new Response(200, [], '{"id":"t1"}'));

        $this->createClient('de')->createTask('x', ['due_string' => 'tomorrow', 'due_lang' => 'fr']);

        $body = json_decode((string) $this->lastRequest()->getBody(), true);
        $this->assertSame('fr', $body['due_lang']);
    }

    #[DataProvider('mixedCaseLanguages')]
    public function testCreateTaskPreservesMixedCaseLanguage(string $language): void
    {
        $this->queue(new Response(200, [], '{"id":"t1"}'));

        $this->createClient($language)->createTask('x', ['due_string' => 'tomorrow']);

        $body = json_decode((string) $this->lastRequest()->getBody(), true);
        $this->assertSame($language, $body['due_lang']);
    }

    public static function mixedCaseLanguages(): array
    {
        return [['pt_BR'], ['zh_CN'], ['zh_TW']];
    }

    public function testUpdateTaskPassesChildOrderAndDuration(): void
    {
        $this->queue(new Response(200, [], '{"id":"t1"}'));

        $this->createClient()->updateTask('t1', ['child_order' => 3, 'duration' => 60]);

        $body = json_decode((string) $this->lastRequest()->getBody(), true);
        $this->assertSame(3, $body['child_order']);
        $this->assertSame(60, $body['duration']);
    }

    public function testUpdateTaskUsesDueLangDefault(): void
    {
        $this->queue(new Response(200, [], '{"id":"t1"}'));

        $this->createClient('de')->updateTask('t1', ['due_string' => 'tomorrow']);

        $body = json_decode((string) $this->lastRequest()->getBody(), true);
        $this->assertSame('de', $body['due_lang']);
    }

    public function testDeleteTaskRejectsTraversalIdWithoutSending(): void
    {
        $this->assertFalse($this->createClient()->deleteTask('123/../../projects/555'));
        $this->assertCount(0, $this->history);
    }

    #[DataProvider('boolMethods')]
    public function testBoolMethodsReturnTrueOn204(string $method): void
    {
        $this->queue(new Response(204));

        $this->assertTrue($this->createClient()->{$method}('id'));
    }

    #[DataProvider('boolMethodHttpErrors')]
    public function testBoolMethodsThrowOnHttpErrors(string $method, int $status): void
    {
        $this->expectException(TodoistException::class);
        $this->queue(new Response($status));

        $this->createClient()->{$method}('id');
    }

    public static function boolMethods(): array
    {
        return [['closeTask'], ['reopenTask'], ['deleteTask']];
    }

    public static function boolMethodHttpErrors(): array
    {
        $cases = [];
        foreach (['closeTask', 'reopenTask', 'deleteTask'] as $method) {
            foreach ([400, 401, 403, 404] as $status) {
                $cases[] = [$method, $status];
            }
        }

        return $cases;
    }
}
