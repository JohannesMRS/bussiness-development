<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Checkout;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishlistAndReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_toggles_a_product_in_the_wishlist(): void
    {
        $customer = User::factory()->customer()->unverified()->create();
        $product = Product::factory()->create();

        $this->actingAs($customer)->post(route('account.wishlist.toggle', $product))->assertSessionHas('status', 'Produk disimpan ke wishlist.');
        $this->actingAs($customer)->get(route('account.wishlist.index'))->assertOk()->assertSee($product->title);
        $this->actingAs($customer)->get(route('products.show', $product))->assertSee('Hapus dari wishlist');

        $this->actingAs($customer)->post(route('account.wishlist.toggle', $product));
        $this->assertSame(0, $customer->wishlist()->count());
    }

    public function test_hidden_products_cannot_be_saved_and_drop_out_of_the_list(): void
    {
        $customer = User::factory()->customer()->create();
        $pending = Product::factory()->pending()->create();
        $product = Product::factory()->create();

        $this->actingAs($customer)->post(route('account.wishlist.toggle', $pending))->assertNotFound();

        $customer->wishlist()->attach($product->id);
        $product->forceFill(['status' => Product::STATUS_PENDING])->save();
        $this->actingAs($customer)->get(route('account.wishlist.index'))->assertOk()->assertDontSee($product->title);
    }

    public function test_guests_sellers_and_admins_cannot_use_the_wishlist(): void
    {
        $product = Product::factory()->create();

        $this->post(route('account.wishlist.toggle', $product))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->seller()->create())->post(route('account.wishlist.toggle', $product))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('account.wishlist.index'))->assertForbidden();
    }

    public function test_buyer_reviews_a_completed_purchase_once_and_it_shows_on_the_product(): void
    {
        [$customer, $item, $product] = $this->purchase(OrderStatus::Completed);

        $this->actingAs($customer)->post(route('account.reviews.store', $item->id), ['rating' => 4, 'body' => 'Ukuran pas, bahan tebal.'])->assertSessionHasNoErrors();
        $this->actingAs($customer)->post(route('account.reviews.store', $item->id), ['rating' => 1])->assertSessionHasErrors('review');

        $review = Review::sole();
        $this->assertSame([4, $customer->id, $product->id], [$review->rating, $review->user_id, $review->product_id]);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Ukuran pas, bahan tebal.')
            ->assertSee('4,0 dari 5')
            ->assertSee(strtok($customer->name, ' '))
            ->assertDontSee($customer->email);
    }

    public function test_review_needs_a_completed_order_of_your_own(): void
    {
        [$customer, $shippedItem] = $this->purchase(OrderStatus::Shipped);
        [, $othersItem] = $this->purchase(OrderStatus::Completed);

        $this->actingAs($customer)->post(route('account.reviews.store', $shippedItem->id), ['rating' => 5])->assertNotFound();
        $this->actingAs($customer)->post(route('account.reviews.store', $othersItem->id), ['rating' => 5])->assertNotFound();
        $this->assertSame(0, Review::count());
    }

    public function test_rating_must_be_between_one_and_five(): void
    {
        [$customer, $item] = $this->purchase(OrderStatus::Completed);

        $this->actingAs($customer)->post(route('account.reviews.store', $item->id), ['rating' => 6])->assertSessionHasErrors('rating');
        $this->actingAs($customer)->post(route('account.reviews.store', $item->id), ['rating' => 0])->assertSessionHasErrors('rating');
    }

    public function test_buyer_can_edit_their_own_review(): void
    {
        [$customer, $item, $product] = $this->purchase(OrderStatus::Completed);
        $this->actingAs($customer)->post(route('account.reviews.store', $item->id), ['rating' => 2, 'body' => 'Kurang nyaman.']);

        $this->actingAs($customer)->patch(route('account.reviews.update', $item->id), ['rating' => 5, 'body' => 'Setelah dipakai lama ternyata nyaman.'])
            ->assertSessionHasNoErrors()->assertRedirect();

        $review = Review::sole();
        $this->assertSame([5, 'Setelah dipakai lama ternyata nyaman.', $customer->id], [$review->rating, $review->body, $review->user_id]);
        $this->get(route('products.show', $product))->assertSee('Setelah dipakai lama ternyata nyaman.')->assertDontSee('Kurang nyaman.');
    }

    public function test_review_edit_is_limited_to_the_owner_valid_input_and_unmoderated_reviews(): void
    {
        [$customer, $item, $product] = $this->purchase(OrderStatus::Completed);
        $review = Review::factory()->create(['order_item_id' => $item->id, 'user_id' => $customer->id, 'product_id' => $product->id, 'rating' => 3, 'body' => 'Biasa saja']);
        [$stranger] = $this->purchase(OrderStatus::Completed);

        $this->actingAs($stranger)->patch(route('account.reviews.update', $item->id), ['rating' => 1])->assertNotFound();
        $this->actingAs($customer)->patch(route('account.reviews.update', $item->id), ['rating' => 9])->assertSessionHasErrors('rating');

        $review->forceFill(['hidden_at' => now()])->save();
        $this->actingAs($customer)->patch(route('account.reviews.update', $item->id), ['rating' => 5])->assertSessionHasErrors('review');

        $review->refresh();
        $this->assertSame(3, $review->rating);
        $this->assertNotNull($review->hidden_at);
    }

    public function test_order_page_offers_the_edit_form_prefilled(): void
    {
        [$customer, $item, $product] = $this->purchase(OrderStatus::Completed);
        Review::factory()->create(['order_item_id' => $item->id, 'user_id' => $customer->id, 'product_id' => $product->id, 'rating' => 4, 'body' => 'Isi lama ulasan']);

        $this->actingAs($customer)->get(route('account.orders.show', $item->order->checkout->code))->assertOk()
            ->assertSee(route('account.reviews.update', $item->id), false)
            ->assertSee('value="Isi lama ulasan"', false)
            ->assertSee(__('shop.account.review_edit'));
    }

    public function test_hidden_reviews_are_not_shown_or_counted(): void
    {
        [$customer, $item, $product] = $this->purchase(OrderStatus::Completed);
        $review = Review::factory()->create(['order_item_id' => $item->id, 'user_id' => $customer->id, 'product_id' => $product->id, 'rating' => 1, 'body' => 'Spam tautan']);
        $review->forceFill(['hidden_at' => now()])->save();

        $this->get(route('products.show', $product))->assertDontSee('Spam tautan')->assertSee('Belum ada ulasan');
    }

    /**
     * @return array{User, OrderItem, Product}
     */
    private function purchase(OrderStatus $status): array
    {
        $customer = User::factory()->customer()->create();
        $product = Product::factory()->create();
        $checkout = Checkout::factory()->for($customer, 'customer')->create();
        $order = Order::factory()->for($checkout)->create(['code' => $checkout->code.'-1', 'status' => $status]);
        $item = OrderItem::factory()->for($order)->create(['product_id' => $product->id]);

        return [$customer, $item, $product];
    }
}
