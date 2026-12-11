<?php

namespace Tests\Feature\Filament;

use App\Enums\LedgerEntryType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Filament\Seller\Resources\LedgerEntries\Pages\ManageLedgerEntries;
use App\Filament\Seller\Resources\Orders\Pages\ListOrders;
use App\Filament\Seller\Resources\Orders\Pages\ViewOrder;
use App\Filament\Seller\Resources\Payouts\Pages\ManagePayouts;
use App\Filament\Seller\Resources\Products\Pages\CreateProduct;
use App\Filament\Seller\Resources\Products\Pages\EditProduct;
use App\Filament\Seller\Resources\Products\Pages\ListProducts;
use App\Filament\Seller\Widgets\LowStock;
use App\Filament\Seller\Widgets\SellerStats;
use App\Filament\Seller\Widgets\TopProducts;
use App\Models\Category;
use App\Models\Checkout;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payout;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\SellerLedgerEntry;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SellerPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->seller = User::factory()->seller()->create();
        $this->actingAs($this->seller);
        Filament::setCurrentPanel('seller');
    }

    private function product(User $owner, string $status = Product::STATUS_APPROVED): Product
    {
        $product = Product::factory()->for($owner, 'seller')->create(['status' => $status]);
        ProductVariant::factory()->for($product)->create(['size' => '41', 'color' => 'Hitam', 'stock' => 5]);
        ProductImage::factory()->for($product)->create();

        return $product;
    }

    private function order(User $owner, OrderStatus $status): Order
    {
        $checkout = Checkout::factory()->create(['payment_status' => PaymentStatus::Paid]);
        $order = Order::factory()->for($checkout)->for($owner, 'seller')->create(['code' => $checkout->code.'-1', 'status' => $status, 'paid_at' => now()]);
        OrderItem::factory()->for($order)->create(['product_title' => 'Sepatu Uji']);

        return $order;
    }

    public function test_a_seller_submits_a_product_that_waits_for_approval(): void
    {
        Livewire::test(CreateProduct::class)->fillForm([
            'category_id' => Category::factory()->create()->id, 'gender' => 'unisex', 'title' => 'Sneakers Uji',
            'short_description' => 'Ringkas', 'full_description' => 'Lengkap', 'price' => 450000, 'weight_grams' => 900,
            'variants' => [['size' => '41', 'color' => 'Hitam', 'stock' => 5]],
            'images' => [UploadedFile::fake()->image('depan.jpg')],
        ])->call('create')->assertHasNoFormErrors();

        $product = Product::where('title', 'Sneakers Uji')->sole();
        $this->assertSame([Product::STATUS_PENDING, $this->seller->id], [$product->status, $product->user_id]);
    }

    public function test_a_seller_only_sees_and_edits_their_own_products(): void
    {
        $mine = $this->product($this->seller);
        $theirs = $this->product(User::factory()->seller()->create());

        Livewire::test(ListProducts::class)->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$theirs]);
        $this->get(route('filament.seller.resources.produk.edit', $theirs))->assertNotFound();
    }

    public function test_changing_reviewed_details_sends_an_approved_product_back_to_review(): void
    {
        $product = $this->product($this->seller);

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['title' => 'Judul Baru'])->call('save')->assertHasNoFormErrors();

        $this->assertSame(Product::STATUS_PENDING, $product->fresh()->status);
    }

    public function test_a_seller_processes_then_ships_an_order_with_a_tracking_number(): void
    {
        $order = $this->order($this->seller, OrderStatus::Paid);
        $other = $this->order(User::factory()->seller()->create(), OrderStatus::Paid);

        Livewire::test(ListOrders::class)->assertCanSeeTableRecords([$order])->assertCanNotSeeTableRecords([$other]);
        $this->get(route('filament.seller.resources.pesanan.view', $other->code))->assertNotFound();

        Livewire::test(ViewOrder::class, ['record' => $order->code])->assertSee('Sepatu Uji')->callAction('process');
        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);

        Livewire::test(ViewOrder::class, ['record' => $order->code])->callAction('ship', ['tracking_number' => ''])->assertHasFormErrors(['tracking_number' => 'required']);
        Livewire::test(ViewOrder::class, ['record' => $order->code])->callAction('ship', ['tracking_number' => ' JNE123 ']);

        $order->refresh();
        $this->assertSame([OrderStatus::Shipped, 'JNE123'], [$order->status, $order->tracking_number]);
    }

    public function test_the_order_page_shows_the_full_shipping_address_once(): void
    {
        $order = $this->order($this->seller, OrderStatus::Paid);
        $order->checkout->forceFill(['shipping_address' => [
            'label' => 'Rumah', 'recipient_name' => 'Rina Siregar', 'phone' => '6281234567890', 'destination_id' => 1,
            'destination_label' => 'Medan Baru, Medan, Sumatera Utara', 'street' => 'Jl. Sei Batang Hari No. 5', 'postal_code' => '20155',
        ]])->save();

        $html = Livewire::test(ViewOrder::class, ['record' => $order->code])->html();

        $this->assertStringContainsString('Rina Siregar · 6281234567890', $html);
        $this->assertStringContainsString('Jl. Sei Batang Hari No. 5, Medan Baru, Medan, Sumatera Utara 20155', $html);
        $this->assertSame(1, substr_count($html, 'Rina Siregar'));
    }

    public function test_unpaid_orders_are_not_listed(): void
    {
        $unpaid = $this->order($this->seller, OrderStatus::PendingPayment);

        Livewire::test(ListOrders::class)->assertCanNotSeeTableRecords([$unpaid]);
    }

    public function test_a_payout_request_saves_the_first_account_and_respects_the_balance(): void
    {
        SellerLedgerEntry::factory()->create(['seller_id' => $this->seller->id, 'type' => LedgerEntryType::Credit, 'amount' => 300000, 'balance_after' => 300000]);
        $this->seller->forceFill(['payout_bank_name' => null, 'payout_account_name' => null, 'payout_account_number' => null])->save();

        Livewire::test(ManagePayouts::class)->callAction('requestPayout', ['amount' => 900000, 'bank_name' => 'BCA', 'account_name' => 'Rani', 'account_number' => '1234567890']);
        $this->assertSame(0, Payout::count());

        Livewire::test(ManagePayouts::class)->callAction('requestPayout', ['amount' => 200000, 'bank_name' => 'BCA', 'account_name' => 'Rani', 'account_number' => '1234567890']);

        $payout = Payout::sole();
        $this->assertSame([$this->seller->id, PayoutStatus::Requested, 200000], [$payout->seller_id, $payout->status, $payout->amount]);
        $this->assertSame('1234567890', $this->seller->fresh()->payout_account_number);
        Livewire::test(ManagePayouts::class)->assertCanSeeTableRecords([$payout]);
        Livewire::test(ManageLedgerEntries::class)->assertCanSeeTableRecords(SellerLedgerEntry::all());
    }

    public function test_the_dashboard_widgets_show_work_to_do_low_stock_and_the_pdf_link(): void
    {
        $this->order($this->seller, OrderStatus::Paid);
        $product = $this->product($this->seller);
        $product->variants()->update(['stock' => 0]);

        $this->get(route('filament.seller.pages.dashboard'))->assertOk();
        Livewire::test(SellerStats::class)->assertSee('Perlu diproses / dikirim');
        Livewire::test(LowStock::class)->assertSee($product->title)->assertSee('Habis');
        Livewire::test(TopProducts::class)->assertSee(route('seller.report.pdf'), false);
    }
}
