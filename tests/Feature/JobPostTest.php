<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\JobPost;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class JobPostTest extends TestCase
{
    use RefreshDatabase;
    public function test_company_cannot_update_post_for_another_company(){
        $company= Company::factory()->create();
        $post= JobPost::factory()->published()->create([
            'company_id' => $company->id,
        ]);
        $owner= User::factory()->owner()->create();

        $response = $this->actingAs($owner)
            ->patchJson("/api/V1/owner/job-posts/{$post->id}",[
                'salary' =>5000
            ]);

        $response->assertStatus(403);
    }
    // اختبار نجاح نشر الوظيفة
    public function test_store_job_post_successfully():void
    {
        $owner= User::factory()->owner()->create();
        Company::factory()->create([
            'owner_id' => $owner->id,
        ]);
        Skill::create(['name'=>'laravel']);
        Skill::create(['name'=>'php']);
        $response = $this->actingAs($owner)
            ->postJson("/api/V1/owner/job-posts",[
                'salary' => 9000,
                'location' => 'lattakia',
                'job_type' => 'full_time',
                'expires_at' => "2027-12-31 14:30",
                'skills' => [1,2]
            ]);
        $response->assertStatus(201);

    }

}
