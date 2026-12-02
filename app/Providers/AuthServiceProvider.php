<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        'App\Model' => 'App\Policies\ModelPolicy',
        \App\Models\PaymentRecord::class => \App\Policies\BillingPolicy::class,
        \App\Models\Receipt::class => \App\Policies\BillingPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        Gate::define('billing.manage', [\App\Policies\BillingPolicy::class, 'manageBilling']);
        Gate::define('billing.view-ledger', [\App\Policies\BillingPolicy::class, 'viewStudentLedger']);
        Gate::define('billing.view-receipt', [\App\Policies\BillingPolicy::class, 'viewReceipt']);
        Gate::define('billing.view-record-receipts', [\App\Policies\BillingPolicy::class, 'viewPaymentRecordReceipts']);
    }
}
