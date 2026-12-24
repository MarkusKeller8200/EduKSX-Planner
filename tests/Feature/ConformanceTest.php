<?php

namespace Tests\Feature;

use EduKSX\Core\Data\Purposes;
use EduKSX\Core\Testing\AssertsConformance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Konformität mit der EduKSX-Plattform (DB-Standard E5, API-Standard D8). */
final class ConformanceTest extends TestCase
{
    use AssertsConformance, RefreshDatabase;

    public function test_database(): void
    {
        $this->assertDatabaseConforms();
    }

    public function test_required_columns(): void
    {
        $this->assertRequiredColumnsConform();
    }

    public function test_descriptions(): void
    {
        $this->assertDescriptionsComplete();
    }

    public function test_data_classes(): void
    {
        $this->assertDataClassesComplete();
        $this->assertClassificationConforms();
    }

    public function test_every_table_has_one_purpose(): void
    {
        $tables = array_column(DB::select("select tablename from pg_tables where schemaname = 'planner'"), 'tablename');
        $this->assertContains('calendar_events', $tables);
        $this->assertSame(['missing' => [], 'duplicate' => []], Purposes::problems($tables));
    }

    public function test_api_basics(): void
    {
        $this->assertApiBasicsConform();
    }

    public function test_openapi(): void
    {
        $this->assertOpenApiConforms(base_path('openapi/planner-v1.json'));
    }

    public function test_platform(): void
    {
        $this->assertPlatformEndpointsConform();
    }

    public function test_logging(): void
    {
        $this->assertLoggingMasksPersonalData();
    }

    /** Kanal des Images */
    public function test_logging_in_the_container(): void
    {
        $this->assertLoggingMasksPersonalData('stderr');
    }

    public function test_roles(): void
    {
        $this->assertRolesConform();
    }
}
