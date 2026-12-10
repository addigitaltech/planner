<?php
namespace App\Providers;

use App\Models\{Category, Dependency, Enquiry, Feature, Payment, PriceVersion, Project, Quotation, User};
use App\Observers\ActivityObserver;
use App\Services\{DependencyEngine, PricingEngine};
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(DependencyEngine::class);   // rules loaded once per request
        $this->app->scoped(PricingEngine::class);
    }

    public function boot(): void
    {
        foreach ([Category::class, Feature::class, Dependency::class, PriceVersion::class, Enquiry::class, Quotation::class, Project::class, Payment::class, User::class] as $m) {
            $m::observe(ActivityObserver::class);
        }
    }
}
