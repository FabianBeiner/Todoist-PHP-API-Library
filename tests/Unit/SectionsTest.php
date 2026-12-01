<?php

declare(strict_types=1);

namespace FabianBeiner\Todoist\Tests\Unit;

use FabianBeiner\Todoist\TodoistException;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;

final class SectionsTest extends AbstractUnitTestCase
{
    public function testGetAllSectionsPaginates(): void
    {
        $this->queue(
            new Response(200, [], '{"results":[{"id":"s1","name":"a"}],"next_cursor":"c1"}'),
            new Response(200, [], '{"results":[{"id":"s2","name":"b"}],"next_cursor":null}')
        );

        $sections = $this->createClient()->getAllSections();

        $this->assertSame(['s1', 's2'], array_column($sections, 'id'));
        $this->assertSame('200', $this->queryOf($this->history[0]['request'])['limit']);
        $this->assertSame('c1', $this->queryOf($this->history[1]['request'])['cursor']);
    }

    public function testGetAllSectionsFiltersByProject(): void
    {
        $this->queue(new Response(200, [], '{"results":[],"next_cursor":null}'));

        $this->createClient()->getAllSections('p1');

        $query = $this->queryOf($this->lastRequest());
        $this->assertSame('p1', $query['project_id']);
        $this->assertSame('200', $query['limit']);
    }

    public function testGetAllSectionsTreatsEmptyProjectAsNoFilter(): void
    {
        $this->queue(new Response(200, [], '{"results":[],"next_cursor":null}'));

        $this->createClient()->getAllSections('');

        $this->assertArrayNotHasKey('project_id', $this->queryOf($this->lastRequest()));
    }

    public function testGetAllSectionsRejectsTraversalIdWithoutSending(): void
    {
        $this->assertFalse($this->createClient()->getAllSections('123/../../projects/555'));
        $this->assertCount(0, $this->history);
    }

    public function testCreateSectionPassesDescription(): void
    {
        $this->queue(new Response(200, [], '{"id":"s1","name":"x"}'));

        $this->createClient()->createSection('x', 'p1', [
            'name' => 'optional',
            'project_id' => 'optional',
            'description' => 'desc',
        ]);

        $body = json_decode((string) $this->lastRequest()->getBody(), true);
        $this->assertSame('x', $body['name']);
        $this->assertSame('p1', $body['project_id']);
        $this->assertSame('desc', $body['description']);
    }

    public function testUpdateSectionPassesSectionOrder(): void
    {
        $this->queue(new Response(200, [], '{"id":"s1","name":"new"}'));

        $this->createClient()->updateSection('s1', 'new', [
            'name' => 'optional',
            'section_order' => 2,
            'description' => 'desc',
        ]);

        $body = json_decode((string) $this->lastRequest()->getBody(), true);
        $this->assertSame('new', $body['name']);
        $this->assertSame(2, $body['section_order']);
        $this->assertSame('desc', $body['description']);
    }

    public function testGetSection(): void
    {
        $this->queue(new Response(200, [], '{"id":"s1","name":"a"}'));

        $this->assertSame('s1', $this->createClient()->getSection('s1')['id']);
    }

    public function testGetSectionThrowsOn404(): void
    {
        $this->expectException(TodoistException::class);
        $this->queue(new Response(404));

        $this->createClient()->getSection('s1');
    }

    public function testDeleteSectionReturnsTrueOn204(): void
    {
        $this->queue(new Response(204));

        $this->assertTrue($this->createClient()->deleteSection('s1'));
    }

    #[DataProvider('httpErrorStatuses')]
    public function testDeleteSectionThrowsOnHttpErrors(int $status): void
    {
        $this->expectException(TodoistException::class);
        $this->queue(new Response($status));

        $this->createClient()->deleteSection('s1');
    }

    public static function httpErrorStatuses(): array
    {
        return [[400], [401], [403], [404]];
    }
}
