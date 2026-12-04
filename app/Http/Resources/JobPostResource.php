<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JobPostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'salary' => $this->salary,
            'location' => $this->location, 
            'job_type' => $this->job_type,
            'status' => $this->status,
            'skills' =>  SkillResource::collection($this->whenLoaded('skills')),
        ];
    }
}
