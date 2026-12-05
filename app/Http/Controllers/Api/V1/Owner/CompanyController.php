<?php

namespace App\Http\Controllers\Api\V1\Owner;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Company;
use App\Http\Requests\UpdateCompanyRequest;
use App\Traits\ApiResponse;
use App\Http\Resources\CompanyResource;
class CompanyController extends Controller
{
    use ApiResponse;
    public function update(UpdateCompanyRequest $request, Company $company)
    {
        $validatedData = $request->validated();

        $company->update($validatedData);

        if (! $company->wasChanged()) {
            return $this->successResponse(
                new CompanyResource($company),
                'No changes were made to the company'
            );
        }
        return $this->successResponse(new CompanyResource($company), 'Company updated successfully');
    }
}
