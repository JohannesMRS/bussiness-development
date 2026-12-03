<nav class="flex flex-wrap gap-4 text-sm" aria-label="Akun">
    <a href="{{ route('account.orders.index') }}" @class(['font-bold text-ink' => request()->routeIs('account.orders.*'), 'text-muted' => ! request()->routeIs('account.orders.*')])>Pesanan</a>
    <a href="{{ route('account.addresses.index') }}" @class(['font-bold text-ink' => request()->routeIs('account.addresses.*'), 'text-muted' => ! request()->routeIs('account.addresses.*')])>Alamat</a>
    <a href="{{ route('account.wishlist.index') }}" @class(['font-bold text-ink' => request()->routeIs('account.wishlist.*'), 'text-muted' => ! request()->routeIs('account.wishlist.*')])>Wishlist</a>
    <a href="{{ route('cart.index') }}" class="text-muted">Keranjang</a>
    <a href="{{ route('profile.edit') }}" class="text-muted">Profil</a>
</nav>
