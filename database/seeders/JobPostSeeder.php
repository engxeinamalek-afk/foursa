<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\JobPost;
use Illuminate\Database\Seeder;

class JobPostSeeder extends Seeder
{
    public function run(): void
    {
        $companies = Company::where('is_verified', true)->get();

        JobPost::factory(1000)
            ->published()
            ->recycle($companies)
            ->create();

        JobPost::factory(100)
            ->draft()
            ->recycle($companies)
            ->create();

        JobPost::factory(750)
            ->expired()
            ->recycle($companies)
            ->create();

        JobPost::factory(750)
            ->closed()
            ->recycle($companies)
            ->create();
    }
}
