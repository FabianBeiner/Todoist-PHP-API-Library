<?php

declare(strict_types=1);

namespace FabianBeiner\Todoist\Tests\Integration;

use FabianBeiner\Todoist\TodoistClient;
use PHPUnit\Framework\TestCase;

abstract class AbstractIntegrationTestCase extends TestCase
{
    protected static ?string $apiToken;
    protected static ?string $testName;
    protected static ?TodoistClient $Todoist;

    public static function setUpBeforeClass(): void
    {
        $token = (string) getenv('TODOIST_TOKEN');

        if (getenv('TODOIST_INTEGRATION') !== '1' || $token === '') {
            self::markTestSkipped('Set TODOIST_TOKEN and TODOIST_INTEGRATION=1 to run live tests.');
        }

        self::$apiToken = $token;
        self::$testName = 'PHPUnit-' . uniqid();
        self::$Todoist = new TodoistClient(self::$apiToken);
    }
}
