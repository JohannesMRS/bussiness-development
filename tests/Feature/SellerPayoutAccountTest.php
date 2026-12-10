<?php

namespace Tests\Feature;

use App\Enums\LedgerEntryType;
use App\Models\Payout;
use App\Models\SellerLedgerEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SellerPayoutAccountTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seller = User::factory()->seller()->create();
    }

    public function test_seller_saves_and_edits_the_payout_account_in_the_profile(): void
    {
        $this->actingAs($this->seller)->patch(route('profile.update'), $this->profile(['payout_bank_name' => 'BCA', 'payout_account_name' => 'Raka Pratama', 'payout_account_number' => '1234 5678-90']))
            ->assertSessionHasNoErrors();
        $this->assertSame(['BCA', 'Raka Pratama', '1234 5678-90'], $this->account());

        $this->actingAs($this->seller)->patch(route('profile.update'), $this->profile(['payout_bank_name' => 'Mandiri', 'payout_account_name' => 'Raka P', 'payout_account_number' => '9988776655']))
            ->assertSessionHasNoErrors();
        $this->assertSame(['Mandiri', 'Raka P', '9988776655'], $this->account());
    }

    public function test_the_payout_account_is_all_or_nothing_and_must_look_like_an_account(): void
    {
        $this->actingAs($this->seller)->patch(route('profile.update'), $this->profile(['payout_bank_name' => 'BCA']))
            ->assertSessionHasErrors(['payout_account_name', 'payout_account_number']);
        $this->actingAs($this->seller)->patch(route('profile.update'), $this->profile(['payout_bank_name' => 'BCA', 'payout_account_name' => 'Raka', 'payout_account_number' => 'abc']))
            ->assertSessionHasErrors('payout_account_number');
        $this->assertSame([null, null, null], $this->account());
    }

    public function test_payout_uses_the_saved_account_and_ignores_posted_account_fields(): void
    {
        $this->saveAccount();
        $this->credit(300000);

        $this->actingAs($this->seller)->post(route('seller.balance.payout'), ['amount' => 200000, 'bank_name' => 'Penipu', 'account_name' => 'X', 'account_number' => '00000'])
            ->assertSessionHasNoErrors();

        $payout = Payout::sole();
        $this->assertSame(['BCA', 'Raka Pratama', '1234567890'], [$payout->bank_name, $payout->account_name, $payout->account_number]);
    }

    public function test_the_first_payout_saves_the_typed_account_as_the_default(): void
    {
        $this->credit(300000);

        $this->actingAs($this->seller)->post(route('seller.balance.payout'), ['amount' => 100000, 'bank_name' => 'BRI', 'account_name' => 'Raka Pratama', 'account_number' => '5555666677'])
            ->assertSessionHasNoErrors();

        $this->assertSame(['BRI', 'Raka Pratama', '5555666677'], $this->account());

        // The next payout needs no account fields.
        $this->actingAs($this->seller)->post(route('seller.balance.payout'), ['amount' => 100000])->assertSessionHasNoErrors();
        $this->assertSame(2, Payout::count());
    }

    public function test_without_a_saved_account_the_payout_form_still_requires_one(): void
    {
        $this->credit(300000);

        $this->actingAs($this->seller)->post(route('seller.balance.payout'), ['amount' => 100000])
            ->assertSessionHasErrors(['bank_name', 'account_name', 'account_number']);
    }

    public function test_balance_page_shows_the_saved_account_with_a_link_to_edit_it(): void
    {
        $this->saveAccount();

        $this->actingAs($this->seller)->get(route('seller.balance.index'))->assertOk()
            ->assertSee('Rekening pencairan')->assertSee('BCA')->assertSee('1234567890')
            ->assertSee(route('profile.edit'), false)
            ->assertDontSee('name="account_number"', false);

        $this->seller->forceFill(['payout_bank_name' => null, 'payout_account_name' => null, 'payout_account_number' => null])->save();
        $this->actingAs($this->seller)->get(route('seller.balance.index'))->assertOk()->assertSee('name="account_number"', false);
    }

    /** @return array{0: ?string, 1: ?string, 2: ?string} */
    private function account(): array
    {
        $seller = $this->seller->fresh();

        return [$seller->payout_bank_name, $seller->payout_account_name, $seller->payout_account_number];
    }

    private function saveAccount(): void
    {
        $this->seller->forceFill(['payout_bank_name' => 'BCA', 'payout_account_name' => 'Raka Pratama', 'payout_account_number' => '1234567890'])->save();
    }

    private function credit(int $amount): void
    {
        SellerLedgerEntry::factory()->create(['seller_id' => $this->seller->id, 'type' => LedgerEntryType::Credit, 'amount' => $amount, 'balance_after' => $amount]);
    }

    /** @param array<string, mixed> $extra */
    private function profile(array $extra = []): array
    {
        return [
            'name' => $this->seller->name,
            'email' => $this->seller->email,
            'whatsapp_number' => $this->seller->whatsapp_number,
            'bussiness_name' => $this->seller->bussiness_name,
            'bussiness_description' => $this->seller->bussiness_description,
            ...$extra,
        ];
    }
}
