<section>
    <header>
        <h2 class="font-heading text-xl font-bold text-foreground">{{ __('shop.profile_form.info_title') }}</h2>
        <p class="mt-1 text-sm leading-6 text-muted-foreground">{{ __('shop.profile_form.info_lead') }}</p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">@csrf</form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 grid gap-5 sm:grid-cols-2">
        @csrf
        @method('patch')
        <div>
            <x-input-label for="name" :value="__('shop.profile_form.name')" />
            <x-text-input id="name" name="name" type="text" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" />
        </div>
        <div>
            <x-input-label for="email" :value="__('shop.profile_form.email')" />
            <x-text-input id="email" name="email" type="email" :value="old('email', $user->email)" required autocomplete="email" />
            <x-input-error :messages="$errors->get('email')" />
            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <p class="mt-2 text-xs text-muted-foreground">{{ __('shop.profile_form.unverified') }} <button form="send-verification" class="inline-flex min-h-11 items-center font-semibold text-foreground underline underline-offset-4">{{ __('shop.profile_form.resend') }}</button></p>
                @if (session('status') === 'verification-link-sent')<p class="mt-2 text-xs font-semibold text-success">{{ __('shop.profile_form.link_sent') }}</p>@endif
            @endif
        </div>

        @if ($user->hasStoreApplication())
            <div>
                <x-input-label for="whatsapp_number" value="Nomor WhatsApp" />
                <x-text-input id="whatsapp_number" name="whatsapp_number" :value="old('whatsapp_number', $user->whatsapp_number)" required placeholder="08... atau 62..." />
                <x-input-error :messages="$errors->get('whatsapp_number')" />
            </div>
            <div>
                <x-input-label for="bussiness_name" value="Nama usaha" />
                <x-text-input id="bussiness_name" name="bussiness_name" :value="old('bussiness_name', $user->bussiness_name)" required />
                <x-input-error :messages="$errors->get('bussiness_name')" />
            </div>
            <div>
                <x-input-label for="avatar_url" value="URL avatar" />
                <x-text-input id="avatar_url" name="avatar_url" type="url" :value="old('avatar_url', $user->avatar_url)" />
                <x-input-error :messages="$errors->get('avatar_url')" />
            </div>
            <div class="sm:col-span-2">
                <x-input-label value="Alamat asal pengiriman (kecamatan)" />
                <p class="mb-2 text-xs text-muted-foreground">Wajib diisi agar produk Anda bisa di-checkout. Ongkir dihitung dari sini.</p>
                @include('partials.destination-picker', ['idName' => 'origin_destination_id', 'labelName' => 'origin_label', 'idValue' => old('origin_destination_id', $user->origin_destination_id), 'labelValue' => old('origin_label', $user->origin_label)])
                <x-input-error :messages="$errors->get('origin_destination_id')" />
            </div>
            <div class="sm:col-span-2">
                <x-input-label for="bussiness_description" value="Deskripsi usaha" />
                <textarea id="bussiness_description" name="bussiness_description" rows="4" required class="form-control">{{ old('bussiness_description', $user->bussiness_description) }}</textarea>
                <x-input-error :messages="$errors->get('bussiness_description')" />
            </div>
            <fieldset class="grid gap-5 sm:col-span-2 sm:grid-cols-3">
                <legend class="mb-1 text-sm font-semibold text-foreground">Rekening pencairan saldo</legend>
                <p class="text-xs text-muted-foreground sm:col-span-3">Dipakai otomatis saat Anda mengajukan pencairan. Isi ketiganya atau kosongkan semuanya; pengajuan lama tidak berubah.</p>
                <div>
                    <x-input-label for="payout_bank_name" value="Bank / e-wallet" />
                    <x-text-input id="payout_bank_name" name="payout_bank_name" :value="old('payout_bank_name', $user->payout_bank_name)" maxlength="100" placeholder="BCA, BRI, Mandiri, DANA, ..." />
                    <x-input-error :messages="$errors->get('payout_bank_name')" />
                </div>
                <div>
                    <x-input-label for="payout_account_name" value="Nama pemilik rekening" />
                    <x-text-input id="payout_account_name" name="payout_account_name" :value="old('payout_account_name', $user->payout_account_name)" maxlength="150" />
                    <x-input-error :messages="$errors->get('payout_account_name')" />
                </div>
                <div>
                    <x-input-label for="payout_account_number" value="Nomor rekening" />
                    <x-text-input id="payout_account_number" name="payout_account_number" :value="old('payout_account_number', $user->payout_account_number)" maxlength="50" inputmode="numeric" />
                    <x-input-error :messages="$errors->get('payout_account_number')" />
                </div>
            </fieldset>
        @endif

        <div class="flex flex-wrap items-center gap-4 border-t border-border pt-5 sm:col-span-2">
            <x-primary-button>{{ __('shop.profile_form.save') }}</x-primary-button>
            @if (session('status') === 'profile-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)" class="text-sm font-semibold text-success">{{ __('shop.profile_form.saved') }}</p>
            @endif
        </div>
    </form>
</section>
