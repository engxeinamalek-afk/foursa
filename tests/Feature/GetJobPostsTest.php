<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\JobPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class GetJobPostsTest extends TestCase
{
    use RefreshDatabase;
    public function test_it_can_fetch_all_published_posts(): void
    {
        $posts = JobPost::factory()->published()->count(3)->create();

        $candidate= User::factory()->candidate()->create();
        $response = $this->actingAs($candidate)->getJson('/api/V1/candidate/job-posts');

        $response->assertStatus(200)
                ->assertJsonCount(3, 'data.job_posts') // بافتراض أن البيانات مغلفة داخل مفتاح data
                ->assertJsonPath('message', 'Job posts retrieved successfully!')
                ->assertJsonPath('data.pagination.total', 3)
                ->assertJsonPath('data.pagination.count', 3)
                ->assertJsonPath('data.pagination.current_page', 1);
    }
    public function test_it_cannot_fetch_non_published_posts(): void
    {
        JobPost::factory()->closed()->create();
        JobPost::factory()->expired()->create();
        JobPost::factory()->draft()->create();

        $candidate= User::factory()->candidate()->create();
        $response = $this->actingAs($candidate)->getJson('/api/V1/candidate/job-posts');

        $response->assertStatus(200)
                ->assertJsonCount(0, 'data.job_posts') // بافتراض أن البيانات مغلفة داخل مفتاح data
                ->assertJsonPath('message', 'Job posts retrieved successfully!')
                ->assertJsonPath('data.pagination.total', 0)
                ->assertJsonPath('data.pagination.count', 0)
                ->assertJsonPath('data.pagination.current_page', 1);
    }

    public function test_it_fetches_job_posts_for_specific_company(): void
    {
        $company1 = Company::factory()->create();
        $company2 = Company::factory()->create();

        $company1Posts = JobPost::factory()->published()->count(3)->create(['company_id' => $company1->id]);
        $company2Posts = JobPost::factory()->published()->count(2)->create(['company_id' => $company2->id]);

        $candidate = User::factory()->candidate()->create();

        $response = $this->actingAs($candidate)->getJson("/api/V1/candidate/job-posts/{$company1->id}");

        $response->assertStatus(200)
                ->assertJsonPath('message', 'Company job posts retrieved successfully!')
                ->assertJsonCount(3, 'data.items')
                ->assertJsonPath('data.pagination.total', 3)
                ->assertJsonPath('data.pagination.count', 3)
                ->assertJsonPath('data.pagination.current_page', 1);

        foreach ($company1Posts as $post) {
            $response->assertJsonFragment(['id' => $post->id]);
        }

        foreach ($company2Posts as $post) {
            $response->assertJsonMissing(['id' => $post->id]);
        }
    }

    // اختبار حالة طلب وظائف لشركة غير موجودة في قاعدة البيانات
    public function test_it_returns_404_when_company_does_not_exist(): void
    {
        $candidate = User::factory()->candidate()->create();

        $response = $this->actingAs($candidate)->getJson('/api/V1/candidate/job-posts/9999');

        $response->assertStatus(404)
                ->assertJsonPath('message','Resource not found.')
                ->assertJsonPath('errors','The requested database record or ID does not exist.');
    }

    // اختبار حالة مستخدم غير مسجل الدخول
    public function test_unauthenticated_user_cannot_fetch_company_job_posts(): void
    {
        $company = Company::factory()->create();

        $response = $this->getJson("/api/V1/candidate/job-posts/{$company->id}");

        $response->assertStatus(401)
                ->assertJsonPath('message','Unauthorized. Please log in first to access this resource.');;
    }

}
