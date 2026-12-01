<?php

declare(strict_types=1);

namespace FabianBeiner\Todoist\Tests\Integration;

use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Group;

/**
 * Class TodoistLabelTest.
 */
#[Group('integration')]
class TodoistLabelTest extends AbstractIntegrationTestCase
{
    /**
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return string ID of the created label.
     */
    public function testCreateLabel(): string
    {
        $createLabel = self::$Todoist->createLabel(self::$testName);
        $this->assertArrayHasKey('name', $createLabel);
        $this->assertEquals(self::$testName, $createLabel['name']);

        return $createLabel['id'];
    }

    /**
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function testGetAllLabels()
    {
        $allLabels = self::$Todoist->getAllLabels();
        $this->assertArrayHasKey('id', $allLabels[0]);
    }

    /**
     *
     * @param $labelId
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    #[Depends('testCreateLabel')]
    public function testGetLabel($labelId)
    {
        $label = self::$Todoist->getLabel($labelId);
        $this->assertArrayHasKey('name', $label);
        $this->assertEquals($labelId, $label['id']);
    }

    /**
     *
     * @param $labelId
     *
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    #[Depends('testCreateLabel')]
    public function testUpdateLabel($labelId)
    {
        $labelNewName = self::$testName . '-Renamed';
        $label        = self::$Todoist->updateLabel($labelId, ['name' => $labelNewName]);
        $this->assertArrayHasKey('name', $label);
        $this->assertEquals($labelNewName, $label['name']);
        $this->assertEquals($labelId, $label['id']);
    }

    /**
     *
     * @param $labelId
     *
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    #[Depends('testCreateLabel')]
    public function testDeleteLabel($labelId)
    {
        $success = self::$Todoist->deleteLabel($labelId);
        $this->assertTrue($success);
    }

    /**
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function testGetAllSharedLabels()
    {
        $allSharedLabels = self::$Todoist->getAllSharedLabels();
        $this->assertCount(0, $allSharedLabels);
    }
    public function testRenameAndRemoveSharedLabels(): void
    {
        $sharedLabel = (string) getenv('TODOIST_SHARED_LABEL');
        if ($sharedLabel === '') {
            $this->markTestSkipped('Set TODOIST_SHARED_LABEL to run the shared-label live test.');
        }

        $newName = $sharedLabel . '-renamed-' . uniqid();

        $this->assertTrue(self::$Todoist->renameSharedLabels($sharedLabel, $newName));
        $this->assertTrue(self::$Todoist->removeSharedLabels($newName));
    }

}
