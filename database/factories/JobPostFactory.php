<?php

namespace Database\Factories;

use App\Enums\JobPostStatus;
use App\Enums\JobType;
use App\Models\Company;
use App\Models\JobPost;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class JobPostFactory extends Factory
{
    protected $model = JobPost::class;

    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug() . '-' . Str::random(5),

            'company_id' => Company::factory(),

            'salary' => fake()->numberBetween(500, 10000),

            'location' => fake()->city() . ', ' . fake()->country(),

            'job_type' => fake()->randomElement(JobType::cases()),

            'status' => JobPostStatus::Draft,
            
            'expires_at' => now()->addDay(),
        ];
    }
    public function withStatus(JobPostStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
        ]);
    }

    /**
     * حالة مساعدة لإنشاء وظيفة منشورة (Published) مباشرة في الاختبارات
     */
    public function published(): static
    {
        return $this->withStatus(JobPostStatus::Published);
    }

    /**
     * حالة مساعدة لإنشاء وظيفة مسودة (Draft)
     */
    public function draft(): static
    {
        return $this->withStatus(JobPostStatus::Draft);
    }
    public function expired(): static
    {
        return $this->withStatus(JobPostStatus::Expired);
    }    
    public function closed(): static
    {
        return $this->withStatus(JobPostStatus::Closed);
    }
}
