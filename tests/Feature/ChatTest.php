<?php

namespace Tests\Feature;

use App\Filament\Seller\Pages\Messages;
use App\Livewire\ChatThread;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\User;
use App\Notifications\NewChatMessage;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Customer ↔ seller chat inside KLASO (replaces WhatsApp). Livewire polling, visible only to the two participants.
 */
class ChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_and_store_pages_offer_chat_instead_of_whatsapp(): void
    {
        $seller = User::factory()->seller()->create(['whatsapp_number' => '081234567890']);
        $product = Product::factory()->for($seller, 'seller')->create();

        $this->get(route('products.show', $product))->assertOk()
            ->assertDontSee('wa.me', false)
            ->assertSee('action="'.route('chat.start', $seller->id).'"', false)
            ->assertSee(__('shop.chat.start'));

        $this->get(route('sellers.show', $seller->id))->assertOk()
            ->assertDontSee('wa.me', false)
            ->assertSee('action="'.route('chat.start', $seller->id).'"', false);
    }

    public function test_about_page_has_no_admin_whatsapp_link(): void
    {
        $this->get(route('about'))->assertOk()
            ->assertDontSee('wa.me', false)
            ->assertDontSee(__('public.about.store_ask'));
    }

    public function test_guest_must_log_in_before_starting_a_chat(): void
    {
        $seller = User::factory()->seller()->create();

        $this->post(route('chat.start', $seller->id))->assertRedirect(route('login'));
    }

    public function test_customer_starts_one_conversation_per_store_and_reuses_it(): void
    {
        $customer = User::factory()->customer()->create();
        $seller = User::factory()->seller()->create();
        $product = Product::factory()->for($seller, 'seller')->create();

        $this->actingAs($customer)->post(route('chat.start', $seller->id), ['product_id' => $product->id])->assertRedirect();
        $this->actingAs($customer)->post(route('chat.start', $seller->id))->assertRedirect();

        $this->assertSame(1, Conversation::count());
        $conversation = Conversation::first();
        $this->assertSame($product->id, $conversation->product_id);
        $this->actingAs($customer)->get(route('account.messages.show', $conversation))->assertOk()->assertSee($product->title);
    }

    public function test_cannot_chat_with_own_store_or_a_store_that_is_not_approved(): void
    {
        $owner = User::factory()->customer()->create(['seller_status' => 'approved']);
        $pending = User::factory()->pendingSeller()->create();

        $this->actingAs($owner)->post(route('chat.start', $owner->id))->assertNotFound();
        $this->actingAs($owner)->post(route('chat.start', $pending->id))->assertNotFound();
        $this->assertSame(0, Conversation::count());
    }

    public function test_only_the_two_participants_can_open_a_conversation(): void
    {
        $conversation = Conversation::factory()->create();
        $stranger = User::factory()->customer()->create();

        $this->actingAs($stranger)->get(route('account.messages.show', $conversation))->assertNotFound();
        Livewire::actingAs($stranger)->test(ChatThread::class, ['conversation' => $conversation])->assertForbidden();
    }

    public function test_customer_sends_a_message_and_empty_or_long_messages_are_rejected(): void
    {
        $conversation = Conversation::factory()->create();

        Livewire::actingAs($conversation->customer)->test(ChatThread::class, ['conversation' => $conversation])
            ->set('body', '   ')->call('send')->assertHasErrors(['body'])
            ->set('body', str_repeat('a', 2001))->call('send')->assertHasErrors(['body'])
            ->set('body', 'Ukuran 42 masih ada?')->call('send')->assertHasNoErrors()->assertSet('body', '')
            ->assertSee('Ukuran 42 masih ada?');

        $this->assertDatabaseHas('messages', ['conversation_id' => $conversation->id, 'sender_id' => $conversation->customer_id, 'body' => 'Ukuran 42 masih ada?']);
    }

    public function test_thread_polls_for_new_messages(): void
    {
        $conversation = Conversation::factory()->create();

        Livewire::actingAs($conversation->customer)->test(ChatThread::class, ['conversation' => $conversation])
            ->assertSeeHtml('wire:poll.4s');
    }

    public function test_seller_reads_and_replies_from_the_seller_panel(): void
    {
        $conversation = Conversation::factory()->create();
        $conversation->messages()->create(['sender_id' => $conversation->customer_id, 'body' => 'Halo kak']);

        Filament::setCurrentPanel('seller');
        $this->actingAs($conversation->seller);
        $this->assertSame(1, $conversation->seller->unreadChatCount());

        Livewire::test(Messages::class, ['c' => $conversation->id])->assertOk()->assertSee($conversation->customer->name);

        Livewire::test(ChatThread::class, ['conversation' => $conversation])
            ->assertSee('Halo kak')
            ->set('body', 'Masih ada kak')->call('send')->assertHasNoErrors();

        $this->assertSame(0, $conversation->seller->fresh()->unreadChatCount());
        $this->assertSame(1, $conversation->customer->unreadChatCount());
    }

    public function test_seller_panel_only_lists_its_own_conversations(): void
    {
        $mine = Conversation::factory()->create();
        $other = Conversation::factory()->create();
        $mine->messages()->create(['sender_id' => $mine->customer_id, 'body' => 'Halo']);
        $other->messages()->create(['sender_id' => $other->customer_id, 'body' => 'Halo']);

        Filament::setCurrentPanel('seller');
        $this->actingAs($mine->seller);

        Livewire::test(Messages::class)->assertSee($mine->customer->name)->assertDontSee($other->customer->name);
        Livewire::test(Messages::class, ['c' => $other->id])->assertNotFound();
    }

    public function test_an_opened_but_empty_conversation_stays_out_of_both_inboxes(): void
    {
        $conversation = Conversation::factory()->create();

        $this->actingAs($conversation->customer)->get(route('account.messages.index'))->assertOk()->assertSee(__('shop.chat.empty_title'));
        Filament::setCurrentPanel('seller');
        $this->actingAs($conversation->seller);
        Livewire::test(Messages::class)->assertSee(__('shop.chat.none_seller'));
    }

    public function test_recipient_gets_one_email_until_they_read_the_conversation(): void
    {
        Notification::fake();
        $conversation = Conversation::factory()->create();

        $thread = Livewire::actingAs($conversation->customer)->test(ChatThread::class, ['conversation' => $conversation]);
        $thread->set('body', 'Satu')->call('send');
        $thread->set('body', 'Dua')->call('send');

        Notification::assertSentToTimes($conversation->seller, NewChatMessage::class, 1);
        Notification::assertNotSentTo($conversation->customer, NewChatMessage::class);
    }

    public function test_customer_inbox_lists_conversations_and_header_shows_unread(): void
    {
        $conversation = Conversation::factory()->create();
        $conversation->messages()->create(['sender_id' => $conversation->seller_id, 'body' => 'Sudah dikirim ya']);
        $store = $conversation->seller->bussiness_name ?: $conversation->seller->name;

        $this->actingAs($conversation->customer)->get(route('account.messages.index'))->assertOk()
            ->assertSee($store)->assertSee('Sudah dikirim ya')->assertSee('data-unread', false);

        $this->actingAs($conversation->customer)->get(route('home'))->assertOk()
            ->assertSee('data-chat-unread', false);
    }
}
