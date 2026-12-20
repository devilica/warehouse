<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\GoodsReceipt;
use App\Models\InventoryAdjustment;
use App\Models\InventoryCount;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\PurchaseOrder;
use App\Models\StockLevel;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Policies\AuditLogPolicy;
use App\Policies\EmployeePolicy;
use App\Policies\GoodsReceiptPolicy;
use App\Policies\InventoryAdjustmentPolicy;
use App\Policies\InventoryCountPolicy;
use App\Policies\InventoryTransactionPolicy;
use App\Policies\ProductCategoryPolicy;
use App\Policies\ProductPolicy;
use App\Policies\PurchaseOrderPolicy;
use App\Policies\StockLevelPolicy;
use App\Policies\StockTransferPolicy;
use App\Policies\SupplierPolicy;
use App\Policies\UserPolicy;
use App\Policies\WarehousePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    protected $policies = [
        User::class => UserPolicy::class,
        Employee::class => EmployeePolicy::class,
        Supplier::class => SupplierPolicy::class,
        Warehouse::class => WarehousePolicy::class,
        ProductCategory::class => ProductCategoryPolicy::class,
        Product::class => ProductPolicy::class,
        InventoryTransaction::class => InventoryTransactionPolicy::class,
        StockLevel::class => StockLevelPolicy::class,
        PurchaseOrder::class => PurchaseOrderPolicy::class,
        GoodsReceipt::class => GoodsReceiptPolicy::class,
        InventoryAdjustment::class => InventoryAdjustmentPolicy::class,
        StockTransfer::class => StockTransferPolicy::class,
        InventoryCount::class => InventoryCountPolicy::class,
        AuditLog::class => AuditLogPolicy::class,
    ];

    public function register(): void
    {
        $this->app->singleton(
            \Illuminate\Foundation\Console\ServeCommand::class,
            \App\Console\Commands\ServeCommand::class
        );

        if (! $this->app->environment('testing') && app(\App\Services\DemoSqliteBootstrap::class)->runningOnVercel()) {
            config([
                'database.default' => 'sqlite',
                'database.connections.sqlite.database' => \App\Services\DemoSqliteBootstrap::VERCEL_DATABASE,
                'database.connections.sqlite.url' => null,
                'cache.default' => 'array',
                'session.driver' => 'cookie',
                'logging.default' => 'stderr',
                'view.compiled' => '/tmp/views',
            ]);
        }
    }

    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        URL::forceScheme('https');

        if (! $this->app->runningInConsole() && request()->hasHeader('Host')) {
            $root = request()->getSchemeAndHttpHost();
        } else {
            $root = env('APP_URL')
                ?: (env('VERCEL_PROJECT_PRODUCTION_URL') ? 'https://'.env('VERCEL_PROJECT_PRODUCTION_URL') : null)
                ?: (env('VERCEL_URL') ? 'https://'.env('VERCEL_URL') : null);
        }

        if ($root) {
            config(['app.url' => $root]);
            URL::forceRootUrl(rtrim($root, '/'));
        }

        Vite::createAssetPathsUsing(fn (string $path) => '/'.ltrim($path, '/'));

        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }

        Sanctum::usePersonalAccessTokenModel(\Laravel\Sanctum\PersonalAccessToken::class);
    }
}