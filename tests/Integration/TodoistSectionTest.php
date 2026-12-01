<?php

declare(strict_types=1);

namespace FabianBeiner\Todoist\Tests\Integration;

use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Group;

/**
 * Class TodoistSectionTest.
 */
#[Group('integration')]
class TodoistSectionTest extends AbstractIntegrationTestCase
{
    /**
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return string ID of the created section.
     */
    public function testCreateSection(): string
    {
        $allProjects   = self::$Todoist->getAllProjects();
        $createSection = self::$Todoist->createSection(self::$testName, $allProjects[0]['id']);
        $this->assertArrayHasKey('name', $createSection);
        $this->assertEquals(self::$testName, $createSection['name']);

        return $createSection['id'];
    }

    /**
     *
     * @param $sectionId
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    #[Depends('testCreateSection')]
    public function testGetAllSections($sectionId)
    {
        $projectId = self::$Todoist->getAllProjects()[0]['id'];
        $allSections = self::$Todoist->getAllSections($projectId);
        $this->assertContains($sectionId, array_column($allSections, 'id'));
    }

    /**
     *
     * @param $sectionId
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    #[Depends('testCreateSection')]
    public function testGetSection($sectionId)
    {
        $section = self::$Todoist->getSection($sectionId);
        $this->assertEquals($sectionId, $section['id']);
        $this->assertArrayHasKey('name', $section);
    }

    /**
     *
     * @param $sectionId
     *
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    #[Depends('testCreateSection')]
    public function testUpdateSection($sectionId)
    {
        $sectionNewName = self::$testName . '-Renamed';
        $sectionUpdated = self::$Todoist->updateSection($sectionId, $sectionNewName);
        $this->assertArrayHasKey('name', $sectionUpdated);
        $this->assertEquals($sectionNewName, $sectionUpdated['name']);
        $this->assertEquals($sectionId, $sectionUpdated['id']);
    }

    /**
     *
     * @param $sectionId
     *
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    #[Depends('testCreateSection')]
    public function testDeleteSection($sectionId)
    {
        $success = self::$Todoist->deleteSection($sectionId);
        $this->assertTrue($success);
    }
}
