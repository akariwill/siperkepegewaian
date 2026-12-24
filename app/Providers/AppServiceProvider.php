<?php

namespace App\Providers;

use App\Http\Responses\LoginResponse;
use App\Http\Responses\LogoutResponse;
use App\Models\PerformanceAssessment;
use App\Models\Proposal;
use App\Policies\PerformanceAssessmentPolicy;
use App\Policies\ProposalPolicy;
use App\Repositories\Contracts\ProposalRepositoryInterface;
use App\Repositories\EloquentProposalRepository;
use Illuminate\Pagination\Paginator;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use App\Services\AuditService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(LogoutResponseContract::class, LogoutResponse::class);
        $this->app->bind(ProposalRepositoryInterface::class, EloquentProposalRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Proposal::class, ProposalPolicy::class);
        Gate::policy(PerformanceAssessment::class, PerformanceAssessmentPolicy::class);
        Gate::policy(\App\Models\Employee::class, \App\Policies\EmployeePolicy::class);
        Paginator::useBootstrapFive();

        Event::listen(Login::class, function (Login $event): void {
            app(AuditService::class)->record('auth.login', $event->user);
        });
    }
}
