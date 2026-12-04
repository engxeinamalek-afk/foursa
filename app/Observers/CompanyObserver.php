<?php

namespace App\Observers;

use App\Models\Company;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
class CompanyObserver
{
    /**
     * Handle the Company "created" event.
     */
    public function created(Company $company): void
    {
        //
    }

    /**
     * Handle the Company "updated" event.
     */
    public function updated(Company $company): void
    {
        if ($company->wasChanged('is_verified')) {         
            $company->auditLogs()->create([
                'user_id'        => Auth::id(),
                'old_values'     => ['is_verified' => $company->getOriginal('is_verified')],
                'new_values'     => ['is_verified' => $company->is_verified],
            ]);
        }
    }

    /**
     * Handle the Company "deleted" event.
     */
    public function deleted(Company $company): void
    {
        //
    }

    /**
     * Handle the Company "restored" event.
     */
    public function restored(Company $company): void
    {
        //
    }

    /**
     * Handle the Company "force deleted" event.
     */
    public function forceDeleted(Company $company): void
    {
        //
    }
}
