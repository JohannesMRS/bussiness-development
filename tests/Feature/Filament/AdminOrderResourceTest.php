<?php

namespace Tests\Feature\Filament;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Admin\Resources\Orders\Pages\ListOrders;
use App\Filament\Admin\Resources\Orders\Pages\ViewOrder;
use App\Filament\Admin\Resources\Refunds\Pages\ManageRefunds;
use App\Models\Checkout;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminOrderResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
        Filament::setCurrentPanel('admin');
    }

    private function order(OrderStatus $status): Order
    {
        $checkout = Checkout::factory()->create(['payment_status' => PaymentStatus::Paid]);
        $order = Order::factory()->for($checkout)->for(User::factory()->seller()->create(), 'seller')->create(['code' => $checkout->code.'-1', 'status' => $status]);
        OrderItem::factory()->for($order)->create(['product_title' => 'Sepatu Lari Biru']);

        return $order;
    }

    public function test_orders_are_listed_filtered_and_shown_with_their_items(): void
    {
        $paid = $this->order(OrderStatus::Paid);
        $done = $this->order(OrderStatus::Completed);

        Livewire::test(ListOrders::class)
            ->assertCanSeeTableRecords([$paid, $done])
            ->filterTable('status', OrderStatus::Paid->value)
            ->assertCanSeeTableRecords([$paid])->assertCanNotSeeTableRecords([$done]);

        Livewire::test(ViewOrder::class, ['record' => $paid->code])->assertSee('Sepatu Lari Biru')->assertSee($paid->code);
    }

    public function test_admin_cancels_a_paid_order_with_a_reason_and_only_while_it_is_open(): void
    {
        $paid = $this->order(OrderStatus::Paid);
        $done = $this->order(OrderStatus::Completed);

        Livewire::test(ViewOrder::class, ['record' => $done->code])->assertActionHidden('cancel');

        Livewire::test(ViewOrder::class, ['record' => $paid->code])
            ->callAction('cancel', ['reason' => ''])->assertHasFormErrors(['reason' => 'required']);
        Livewire::test(ViewOrder::class, ['record' => $paid->code])
            ->callAction('cancel', ['reason' => 'Stok rusak di gudang']);

        $paid->refresh();
        $this->assertSame([OrderStatus::Cancelled, 'Stok rusak di gudang', $this->admin->id], [$paid->status, $paid->cancellation_reason, $paid->cancelled_by]);
    }

    public function test_admin_records_a_manual_refund_once(): void
    {
        $checkout = Checkout::factory()->create(['payment_status' => PaymentStatus::Expired, 'refund_required_at' => now()]);

        Livewire::test(ManageRefunds::class)
            ->callAction(TestAction::make('complete')->table($checkout), ['refund_note' => ''])->assertHasFormErrors(['refund_note' => 'required']);
        Livewire::test(ManageRefunds::class)
            ->callAction(TestAction::make('complete')->table($checkout), ['refund_note' => 'Refund via dashboard Midtrans']);

        $checkout->refresh();
        $this->assertNotNull($checkout->refund_completed_at);
        $this->assertSame([$this->admin->id, 'Refund via dashboard Midtrans'], [$checkout->refund_completed_by, $checkout->refund_note]);

        Livewire::test(ManageRefunds::class)->assertActionHidden(TestAction::make('complete')->table($checkout));
    }
}
