<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class StorefrontOrderTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_track_order_page_and_post_route_are_available(): void
    {
        $this->get(route('track-order'))->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertSee(route('track-order.lookup'), false);
        $this->assertContains('throttle:track-order-lookups', Route::getRoutes()->getByName('track-order.lookup')->gatherMiddleware());
    }

    public function test_guest_can_lookup_order_by_code_and_recipient_email(): void
    {
        $order = Order::factory()->create([
            'order_code' => 'ORD-TRACK-001',
            'recipient_email' => 'buyer@example.com',
            'recipient_phone' => '0901234567',
            'shipping_address' => 'A private address',
        ]);

        $this->post(route('track-order.lookup'), [
            'order_code' => ' ord-track-001 ',
            'identifier' => 'BUYER@example.com',
        ])->assertRedirect(route('track-order'));

        $response = $this->get(route('track-order'));
        $response->assertOk()->assertSee('ORD-TRACK-001')->assertSee('A private address');
    }

    public function test_wrong_identifier_does_not_reveal_order(): void
    {
        Order::factory()->create(['order_code' => 'ORD-TRACK-002', 'recipient_email' => 'owner@example.com']);

        $this->from(route('track-order'))
            ->post(route('track-order.lookup'), ['order_code' => 'ORD-TRACK-002', 'identifier' => 'wrong@example.com'])
            ->assertRedirect(route('track-order'))
            ->assertSessionHasErrors('lookup');

        $this->get(route('track-order'))->assertDontSee('Order details');
    }

    public function test_customer_recent_orders_are_owner_scoped(): void
    {
        $customer = User::factory()->create(['status' => 'active']);
        Order::factory()->create(['user_id' => $customer->id, 'order_code' => 'ORD-MINE-001']);
        Order::factory()->create(['order_code' => 'ORD-OTHER-001']);

        $this->actingAs($customer)->get(route('track-order'))
            ->assertOk()
            ->assertSee('ORD-MINE-001')
            ->assertDontSee('ORD-OTHER-001');
    }

    public function test_authenticated_admin_cannot_use_customer_lookup(): void
    {
        $admin = User::factory()->create(['status' => 'active']);
        $admin->roles()->attach(Role::query()->where('name', 'admin')->firstOrFail());
        $order = Order::factory()->create(['order_code' => 'ORD-ADMIN-001', 'recipient_email' => 'admin-lookup@example.com']);

        $this->actingAs($admin)->post(route('track-order.lookup'), [
            'order_code' => $order->order_code,
            'identifier' => $order->recipient_email,
        ])->assertRedirect(route('track-order'))->assertSessionHasErrors('lookup');
    }
}
