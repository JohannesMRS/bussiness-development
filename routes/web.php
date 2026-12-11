<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\Admin\PayoutProofController as AdminPayoutProofController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\Customer\AddressController;
use App\Http\Controllers\Customer\ChatController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Customer\OrderController;
use App\Http\Controllers\Customer\ReviewController;
use App\Http\Controllers\Customer\StoreApplicationController;
use App\Http\Controllers\Customer\WishlistController;
use App\Http\Controllers\DestinationSearchController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PaymentNotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Seller\ApplicationStatusController;
use App\Http\Controllers\Seller\PayoutProofController as SellerPayoutProofController;
use App\Http\Controllers\Seller\ReportController as SellerReportController;
use App\Http\Controllers\SellerDirectoryController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

Route::middleware(SetLocale::class)->group(function (): void {
    Route::get('/', [CatalogController::class, 'home'])->name('home');
    Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog.index');
    Route::get('/produk/{product:slug}', [CatalogController::class, 'show'])->name('products.show');
    Route::get('/penjual', [SellerDirectoryController::class, 'index'])->name('sellers.index');
    Route::get('/penjual/{id}', [SellerDirectoryController::class, 'show'])->whereNumber('id')->name('sellers.show');
    Route::get('/tentang-kami', AboutController::class)->name('about');
    Route::post('/locale', [LocaleController::class, 'update'])->name('locale.switch');

    Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
    Route::post('/keranjang/item', [CartController::class, 'store'])->middleware('throttle:60,1')->name('cart.items.store');
    Route::patch('/keranjang/item/{item}', [CartController::class, 'update'])->whereNumber('item')->name('cart.items.update');
    Route::delete('/keranjang/item/{item}', [CartController::class, 'destroy'])->whereNumber('item')->name('cart.items.destroy');
});

Route::get('/wilayah/cari', DestinationSearchController::class)
    ->middleware(['auth', 'throttle:30,1'])
    ->name('destinations.search');

// Wishlist does not need a verified email: it involves no money or personal data of others.
Route::middleware([SetLocale::class, 'auth', 'role:customer'])->prefix('akun')->group(function (): void {
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('account.wishlist.index');
    Route::post('/wishlist/{product:slug}', [WishlistController::class, 'toggle'])->middleware('throttle:60,1')->name('account.wishlist.toggle');
});

Route::middleware([SetLocale::class, 'auth', 'verified', 'role:customer'])->prefix('akun')->group(function (): void {
    Route::post('/ulasan/{orderItem}', [ReviewController::class, 'store'])->whereNumber('orderItem')->middleware('throttle:20,1')->name('account.reviews.store');
    Route::patch('/ulasan/{orderItem}', [ReviewController::class, 'update'])->whereNumber('orderItem')->middleware('throttle:20,1')->name('account.reviews.update');
    Route::get('/pesanan', [OrderController::class, 'index'])->name('account.orders.index');
    Route::get('/pesanan/{code}', [OrderController::class, 'show'])->name('account.orders.show');
    Route::post('/pesanan/{code}/bayar', [OrderController::class, 'pay'])->middleware('throttle:10,1')->name('account.orders.pay');
    Route::get('/pesanan/{code}/pembayaran/selesai', [OrderController::class, 'finish'])->middleware('throttle:20,1')->name('account.orders.payment.finish');
    Route::post('/pesanan/{code}/cek-pembayaran', [OrderController::class, 'refreshStatus'])->middleware('throttle:20,1')->name('account.orders.payment.refresh');
    Route::post('/pesanan/{code}/batal', [OrderController::class, 'cancel'])->middleware('throttle:10,1')->name('account.orders.cancel');
    Route::post('/pesanan/{code}/{orderCode}/diterima', [OrderController::class, 'complete'])->name('account.orders.complete');

    Route::get('/alamat', [AddressController::class, 'index'])->name('account.addresses.index');
    Route::get('/alamat/baru', [AddressController::class, 'create'])->name('account.addresses.create');
    Route::post('/alamat', [AddressController::class, 'store'])->name('account.addresses.store');
    Route::get('/alamat/{address}/ubah', [AddressController::class, 'edit'])->whereNumber('address')->name('account.addresses.edit');
    Route::put('/alamat/{address}', [AddressController::class, 'update'])->whereNumber('address')->name('account.addresses.update');
    Route::delete('/alamat/{address}', [AddressController::class, 'destroy'])->whereNumber('address')->name('account.addresses.destroy');

    Route::get('/pesan', [ChatController::class, 'index'])->name('account.messages.index');
    Route::get('/pesan/{conversation}', [ChatController::class, 'show'])->whereNumber('conversation')->name('account.messages.show');
    Route::post('/pesan/mulai/{seller}', [ChatController::class, 'start'])->whereNumber('seller')->middleware('throttle:20,1')->name('chat.start');

    Route::get('/toko', [StoreApplicationController::class, 'show'])->name('account.store');
    Route::post('/toko', [StoreApplicationController::class, 'apply'])->middleware('throttle:6,1')->name('account.store.apply');

    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
});

Route::middleware(['auth', SetLocale::class.':staff'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', SetLocale::class])->get('/seller/menunggu', ApplicationStatusController::class)->name('seller.pending');

require __DIR__.'/auth.php';

// The admin workspace itself is the Filament panel (path /admin). These two are plain downloads that need the admin role.
Route::middleware(['auth', 'role:admin', SetLocale::class.':id'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('laporan.pdf', [AdminReportController::class, 'pdf'])->middleware('throttle:10,1')->name('report.pdf');
    Route::get('pencairan/{payout}/bukti', AdminPayoutProofController::class)->whereNumber('payout')->name('payouts.proof');
});

// The seller workspace itself is the Filament panel (path /seller). These two are plain downloads that need an approved seller.
Route::middleware(['auth', 'role:seller', SetLocale::class.':id'])->prefix('seller')->name('seller.')->group(function () {
    Route::get('laporan.pdf', [SellerReportController::class, 'pdf'])->middleware('throttle:10,1')->name('report.pdf');
    Route::get('saldo/pencairan/{payout}/bukti', SellerPayoutProofController::class)->whereNumber('payout')->name('balance.proof');
});

Route::post('/payment/midtrans/notification', PaymentNotificationController::class)
    ->middleware('throttle:120,1')
    ->name('payment.midtrans.notification');
