<?php

declare(strict_types=1);

namespace FabianBeiner\Todoist\Tests\Integration;

use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Group;
use GuzzleHttp\Psr7\Uri;

/**
 * Class TodoistClientTest.
 */
#[Group('integration')]
class TodoistClientTest extends AbstractIntegrationTestCase
{
    /**
     * Test the configuration.
     */
    public function testConfiguration()
    {
        $config = self::$Todoist->getConfig();

        $baseUri = $config['base_uri'];
        $headers = $config['headers'];

        $this->assertInstanceOf(Uri::class, $baseUri);
        $this->assertEquals('api.todoist.com', $baseUri->getHost());
        $this->assertEquals('/api/v1/', $baseUri->getPath());
        $this->assertArrayHasKey('Authorization', $headers);
        $this->assertEquals(sprintf('Bearer %s', self::$apiToken), $headers['Authorization']);
    }
}
