<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            
            'owner_id' => User::factory()->owner(),
            'HR_id' => User::factory()->HR(),
            
            'is_verified' => true,
        ];
    }

    /**
     * حالة مساعدة لإنشاء شركة غير موثقة (للاختبارات)
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_verified' => false,
        ]);
    }
}
