<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class CompanyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_cannot_verify_his_company(){
        $owner= User::factory()->owner()->create();
        $company= Company::factory()->unverified()->create([
            'owner_id' => $owner->id,
        ]);

        $response = $this->actingAs($owner)
            ->patchJson("/api/V1/owner/companies/{$company->id}",[
                'name' => 'HiLife',
                'is_verified' => true,
            ])->assertOk();

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'is_verified' => false,
        ]);
        $response->assertJsonPath('message', 'Company updated successfully');
        $this->assertDatabaseMissing('audit_logs', [
            'auditable_id' => $company->id,
            'auditable_type' => 'company',
        ]);
    }
    public function test_admin_can_verify_a_company(){
        $admin= User::factory()->admin()->create();
        $company= Company::factory()->unverified()->create();

        $response = $this->actingAs($admin)
            ->patchJson("/api/V1/admin/companies/{$company->id}",[
                'is_verified' => true,
            ])->assertOk();

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'is_verified' => true,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'auditable_id' => $company->id,
            'auditable_type' => 'company',
        ]);
        $auditLog = $company->auditLogs()->first();

        $this->assertNotNull($auditLog);
        $this->assertEquals(['is_verified' => false], $auditLog->old_values);
        $this->assertEquals(['is_verified' => true], $auditLog->new_values);
    }

    public function test_response_when_admin_verify_a_verified_company(){
        $admin= User::factory()->admin()->create();
        $company= Company::factory()->create();

        $response = $this->actingAs($admin)
            ->patchJson("/api/V1/admin/companies/{$company->id}",[
                'is_verified' => true,
            ])->assertStatus(409);

        $response->assertJsonPath('message', 'Company is already verified.');
        $this->assertDatabaseMissing('audit_logs', [
            'auditable_id' => $company->id,
            'auditable_type' => 'company',
        ]);
    }
}
