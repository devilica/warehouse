<?php

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\DemoDateRoller;
use Illuminate\Support\Facades\DB;

it('rolls last month purchase orders into the current dashboard window', function () {
    $user = User::factory()->create();
    $this->actingAs($user, 'sanctum');

    $product = Product::factory()->create();
    $createdAt = now()->subMonth()->startOfMonth()->addDays(3)->setTime(10, 0);

    $po = PurchaseOrder::factory()->create([
        'status' => 'sent',
        'created_by' => $user->id,
        'sent_at' => $createdAt,
        'created_at' => $createdAt,
        'updated_at' => $createdAt,
        'expected_delivery_date' => $createdAt->copy()->addDays(7)->toDateString(),
    ]);

    DB::table('purchase_order_items')->insert([
        'purchase_order_id' => $po->id,
        'product_id' => $product->id,
        'quantity_ordered' => 18,
        'quantity_received' => 0,
        'unit_price' => 12,
        'created_at' => $createdAt,
        'updated_at' => $createdAt,
    ]);

    app(DashboardService::class)->clearCache();

    $before = $this->getJson('/api/v1/dashboard/order-trends?period=day');
    $before->assertOk();
    expect($before->json('data.totals.units'))->toBe(0);

    app(DemoDateRoller::class)->rollIfNeeded();

    $after = $this->getJson('/api/v1/dashboard/order-trends?period=day');
    $after->assertOk();
    expect($after->json('data.totals.units'))->toBe(18);
    expect($after->json('data.totals.orders'))->toBe(1);

    $rolledCreatedAt = PurchaseOrder::query()->find($po->id)?->created_at;
    expect($rolledCreatedAt?->toDateString())->toBe(now()->toDateString());

    app(DemoDateRoller::class)->rollIfNeeded();

    expect(PurchaseOrder::query()->find($po->id)?->created_at?->toDateString())->toBe(now()->toDateString());
});
