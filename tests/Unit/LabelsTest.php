<?php

declare(strict_types=1);

namespace FabianBeiner\Todoist\Tests\Unit;

use FabianBeiner\Todoist\TodoistException;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;

final class LabelsTest extends AbstractUnitTestCase
{
    public function testGetAllLabelsPaginates(): void
    {
        $this->queue(
            new Response(200, [], '{"results":[{"id":"l1","name":"a"}],"next_cursor":"c1"}'),
            new Response(200, [], '{"results":[{"id":"l2","name":"b"}],"next_cursor":null}')
        );

        $labels = $this->createClient()->getAllLabels();

        $this->assertSame(['l1', 'l2'], array_column($labels, 'id'));
        $this->assertSame('200', $this->queryOf($this->history[0]['request'])['limit']);
        $this->assertSame('c1', $this->queryOf($this->history[1]['request'])['cursor']);
    }

    public function testCreateLabelPassesOptionalFields(): void
    {
        $this->queue(new Response(200, [], '{"id":"l1","name":"x"}'));

        $this->createClient()->createLabel('x', [
            'name' => 'optional',
            'order' => 1,
            'color' => 'red',
            'is_favorite' => true,
        ]);

        $body = json_decode((string) $this->lastRequest()->getBody(), true);
        $this->assertSame('x', $body['name']);
        $this->assertSame(1, $body['order']);
        $this->assertSame('red', $body['color']);
        $this->assertTrue($body['is_favorite']);
    }

    public function testUpdateLabelPassesOptionalFields(): void
    {
        $this->queue(new Response(200, [], '{"id":"l1","name":"new"}'));

        $this->createClient()->updateLabel('l1', [
            'name' => 'new',
            'order' => 2,
            'color' => 'blue',
            'is_favorite' => false,
        ]);

        $body = json_decode((string) $this->lastRequest()->getBody(), true);
        $this->assertSame('new', $body['name']);
        $this->assertSame(2, $body['order']);
        $this->assertSame('blue', $body['color']);
        $this->assertFalse($body['is_favorite']);
    }

    public function testGetLabel(): void
    {
        $this->queue(new Response(200, [], '{"id":"l1","name":"a"}'));

        $this->assertSame('l1', $this->createClient()->getLabel('l1')['id']);
    }

    public function testGetLabelThrowsOn404(): void
    {
        $this->expectException(TodoistException::class);
        $this->queue(new Response(404));

        $this->createClient()->getLabel('l1');
    }

    public function testDeleteLabelReturnsTrueOn204(): void
    {
        $this->queue(new Response(204));

        $this->assertTrue($this->createClient()->deleteLabel('l1'));
    }

    #[DataProvider('httpErrorStatuses')]
    public function testDeleteLabelThrowsOnHttpErrors(int $status): void
    {
        $this->expectException(TodoistException::class);
        $this->queue(new Response($status));

        $this->createClient()->deleteLabel('l1');
    }

    public function testGetAllSharedLabelsPaginates(): void
    {
        $this->queue(
            new Response(200, [], '{"results":["a"],"next_cursor":"c1"}'),
            new Response(200, [], '{"results":["b"],"next_cursor":null}')
        );

        $labels = $this->createClient()->getAllSharedLabels();

        $this->assertSame(['a', 'b'], $labels);
        $this->assertSame('200', $this->queryOf($this->history[0]['request'])['limit']);
        $this->assertSame('c1', $this->queryOf($this->history[1]['request'])['cursor']);
    }

    public function testRenameSharedLabels(): void
    {
        $this->queue(new Response(204));

        $this->assertTrue($this->createClient()->renameSharedLabels('old', 'new'));

        $body = json_decode((string) $this->lastRequest()->getBody(), true);
        $this->assertSame('old', $body['name']);
        $this->assertSame('new', $body['new_name']);
    }

    #[DataProvider('httpErrorStatuses')]
    public function testRenameSharedLabelsThrowsOnHttpErrors(int $status): void
    {
        $this->expectException(TodoistException::class);
        $this->queue(new Response($status));

        $this->createClient()->renameSharedLabels('old', 'new');
    }

    public function testRemoveSharedLabels(): void
    {
        $this->queue(new Response(204));

        $this->assertTrue($this->createClient()->removeSharedLabels('old'));

        $body = json_decode((string) $this->lastRequest()->getBody(), true);
        $this->assertSame('old', $body['name']);
    }

    #[DataProvider('httpErrorStatuses')]
    public function testRemoveSharedLabelsThrowsOnHttpErrors(int $status): void
    {
        $this->expectException(TodoistException::class);
        $this->queue(new Response($status));

        $this->createClient()->removeSharedLabels('old');
    }

    public static function httpErrorStatuses(): array
    {
        return [[400], [401], [403], [404]];
    }
}
