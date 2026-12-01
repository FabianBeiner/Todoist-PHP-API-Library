<?php

declare(strict_types=1);

namespace FabianBeiner\Todoist\Tests\Unit;

use FabianBeiner\Todoist\TodoistException;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;

final class ProjectsTest extends AbstractUnitTestCase
{
    public function testGetAllProjectsPaginates(): void
    {
        $this->queue(
            new Response(200, [], '{"results":[{"id":"p1","name":"a"}],"next_cursor":"c1"}'),
            new Response(200, [], '{"results":[{"id":"p2","name":"b"}],"next_cursor":null}')
        );

        $projects = $this->createClient()->getAllProjects();

        $this->assertSame(['p1', 'p2'], array_column($projects, 'id'));
        $this->assertSame('200', $this->queryOf($this->history[0]['request'])['limit']);
        $this->assertSame('c1', $this->queryOf($this->history[1]['request'])['cursor']);
    }

    public function testCreateProjectPassesNewFields(): void
    {
        $this->queue(new Response(200, [], '{"id":"p1","name":"x"}'));

        $this->createClient()->createProject('x', [
            'name' => 'optional',
            'description' => 'desc',
            'icon' => 'icon',
            'workspace_id' => 'w',
        ]);

        $body = json_decode((string) $this->lastRequest()->getBody(), true);
        $this->assertSame('x', $body['name']);
        $this->assertSame('desc', $body['description']);
        $this->assertSame('icon', $body['icon']);
        $this->assertSame('w', $body['workspace_id']);
    }

    public function testUpdateProjectPassesChildOrder(): void
    {
        $this->queue(new Response(200, [], '{"id":"p1","name":"x"}'));

        $this->createClient()->updateProject('p1', [
            'child_order' => 2,
            'description' => 'desc',
            'icon' => 'icon',
            'folder_id' => 'f',
        ]);

        $body = json_decode((string) $this->lastRequest()->getBody(), true);
        $this->assertSame(2, $body['child_order']);
        $this->assertSame('desc', $body['description']);
        $this->assertSame('icon', $body['icon']);
        $this->assertSame('f', $body['folder_id']);
    }

    public function testGetProject(): void
    {
        $this->queue(new Response(200, [], '{"id":"p1","name":"a"}'));

        $this->assertSame('p1', $this->createClient()->getProject('p1')['id']);
    }

    public function testGetProjectThrowsOn404(): void
    {
        $this->expectException(TodoistException::class);
        $this->queue(new Response(404));

        $this->createClient()->getProject('p1');
    }

    public function testGetAllCollaboratorsPaginates(): void
    {
        $this->queue(
            new Response(200, [], '{"results":[{"id":"u1","name":"a","email":"a@example.com"}],"next_cursor":"c1"}'),
            new Response(200, [], '{"results":[{"id":"u2","name":"b","email":"b@example.com"}],"next_cursor":null}')
        );

        $collaborators = $this->createClient()->getAllCollaborators('p1');

        $this->assertSame(['u1', 'u2'], array_column($collaborators, 'id'));
        $request = $this->history[0]['request'];
        $this->assertSame('/api/v1/projects/p1/collaborators', $request->getUri()->getPath());
        $this->assertSame('200', $this->queryOf($request)['limit']);
        $this->assertSame('c1', $this->queryOf($this->history[1]['request'])['cursor']);
    }

    public function testDeleteProjectReturnsTrueOn204(): void
    {
        $this->queue(new Response(204));

        $this->assertTrue($this->createClient()->deleteProject('p1'));
    }

    #[DataProvider('httpErrorStatuses')]
    public function testDeleteProjectThrowsOnHttpErrors(int $status): void
    {
        $this->expectException(TodoistException::class);
        $this->queue(new Response($status));

        $this->createClient()->deleteProject('p1');
    }

    public static function httpErrorStatuses(): array
    {
        return [[400], [401], [403], [404]];
    }
}
