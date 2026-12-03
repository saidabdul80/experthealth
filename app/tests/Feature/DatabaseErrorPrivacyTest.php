<?php

namespace Tests\Feature;

use App\Models\Patient;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DatabaseErrorPrivacyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_a_failed_query_does_not_expose_record_values_in_its_message(): void
    {
        try {
            Patient::factory()->create(['name' => 'Private Person', 'facility_id' => 999999]);
        } catch (QueryException $exception) {
            $this->assertStringContainsString('insert into', $exception->getMessage());
            $this->assertStringNotContainsString('Private Person', $exception->getMessage());

            return;
        }

        $this->fail('The insert should have violated a foreign key.');
    }
}
