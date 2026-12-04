<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\CompanyResource;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;
use App\Models\Company;
class CompanyController extends Controller
{
    use ApiResponse;
    public function verify(Company $company)
    {
        if ($company->is_verified) {
            return $this->errorResponse(message:'Company is already verified.',
                                        errors:['is_verified' => 'Company is alredy verified'] ,
                                        statusCode:409);
        }
        $company->is_verified= true;
        $company->save();

        return $this->successResponse(message: 'Company verified successfully.',
            data:new CompanyResource($company)); // ريفريش؟

    }
}
