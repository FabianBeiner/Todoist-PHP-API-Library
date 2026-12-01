<?php

declare(strict_types=1);

namespace FabianBeiner\Todoist\Tests\Unit;

use FabianBeiner\Todoist\TodoistClient;
use FabianBeiner\Todoist\TodoistException;

final class ClientTest extends AbstractUnitTestCase
{
    public function testBaseUriIsApiV1(): void
    {
        $config = $this->createClient()->getConfig();

        $this->assertSame('api.todoist.com', $config['base_uri']->getHost());
        $this->assertSame('/api/v1/', $config['base_uri']->getPath());
    }

    public function testAuthorizationHeaderIsSet(): void
    {
        $config = $this->createClient()->getConfig();

        $this->assertSame('Bearer test-token', $config['headers']['Authorization']);
    }

    public function testEmptyTokenIsRejected(): void
    {
        $this->expectException(TodoistException::class);

        new TodoistClient('   ');
    }

    public function testNonEmptyTokenIsAccepted(): void
    {
        $this->assertInstanceOf(TodoistClient::class, $this->createClient());
    }

    public function testTokenWithControlCharactersIsRejectedWithoutEchoingIt(): void
    {
        try {
            new TodoistClient("abc\ndef");
            $this->fail('Expected TodoistException.');
        } catch (TodoistException $exception) {
            $this->assertStringNotContainsString('abc', $exception->getMessage());
        }
    }

    public function testCaseVariantAuthorizationHeaderIsOverridden(): void
    {
        $config = (new TodoistClient('test-token', 'en', [
            'headers' => ['authorization' => 'Bearer injected'],
        ]))->getConfig();

        $this->assertArrayNotHasKey('authorization', $config['headers']);
        $this->assertSame('Bearer test-token', $config['headers']['Authorization']);
    }
}
