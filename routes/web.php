<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PaymentEventController as AdminPaymentEventController;
use App\Http\Controllers\Admin\PayoutController as AdminPayoutController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\SellerController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\Customer\AddressController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Customer\OrderController;
use App\Http\Controllers\Customer\ReviewController;
use App\Http\Controllers\Customer\WishlistController;
use App\Http\Controllers\DestinationSearchController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PaymentNotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Seller\ApplicationStatusController;
use App\Http\Controllers\Seller\BalanceController;
use App\Http\Controllers\Seller\DashboardController as SellerDashboardController;
use App\Http\Controllers\Seller\OrderController as SellerOrderController;
use App\Http\Controllers\Seller\ProductController as SellerProductController;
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

Route::middleware(['auth', 'role:admin', SetLocale::class.':id'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/index', [AdminDashboardController::class, 'index'])->name('index');
    Route::get('laporan.pdf', [AdminReportController::class, 'pdf'])->middleware('throttle:10,1')->name('report.pdf');
    Route::resource('product', AdminProductController::class);
    Route::post('product/{product}/approve', [AdminProductController::class, 'approve'])->name('product.approve');
    Route::post('product/{product}/reject', [AdminProductController::class, 'reject'])->name('product.reject');
    Route::patch('product/{product}/featured', [AdminProductController::class, 'toggleFeatured'])->name('product.featured');

    Route::resource('seller', SellerController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::get('pesanan', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('pesanan/{code}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::post('pesanan/{code}/batal', [AdminOrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('refund/{checkoutCode}', [AdminOrderController::class, 'completeRefund'])->name('refunds.complete');

    Route::get('jejak-pembayaran', [AdminPaymentEventController::class, 'index'])->name('payment-events.index');
    Route::get('pencairan', [AdminPayoutController::class, 'index'])->name('payouts.index');
    Route::get('pencairan/{payout}', [AdminPayoutController::class, 'show'])->name('payouts.show');
    Route::post('pencairan/{payout}/transfer', [AdminPayoutController::class, 'pay'])->name('payouts.pay');
    Route::post('pencairan/{payout}/tolak', [AdminPayoutController::class, 'reject'])->name('payouts.reject');
    Route::get('pencairan/{payout}/bukti', [AdminPayoutController::class, 'proof'])->name('payouts.proof');

    Route::resource('voucher', VoucherController::class)->except(['show', 'destroy'])->parameters(['voucher' => 'voucher'])->names('vouchers');

    Route::resource('kategori', CategoryController::class)->except('show')->parameters(['kategori' => 'category'])->names('categories');
    Route::resource('brand', BrandController::class)->only(['index', 'store', 'update', 'destroy'])->names('brands');
    Route::get('ulasan', [AdminReviewController::class, 'index'])->name('reviews.index');
    Route::patch('ulasan/{review}/visibilitas', [AdminReviewController::class, 'toggle'])->name('reviews.toggle');

    Route::get('pengaturan', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('pengaturan', [SettingController::class, 'update'])->name('settings.update');

    Route::patch('seller/{seller}/active', [SellerController::class, 'toggleActive'])->name('seller.active');
    Route::patch('seller/{seller}/setujui', [SellerController::class, 'approve'])->name('seller.approve');
    Route::patch('seller/{seller}/tolak', [SellerController::class, 'reject'])->name('seller.reject');
    Route::put('seller/{seller}/password', [SellerController::class, 'resetPassword'])->name('seller.password');
});

Route::middleware(['auth', 'role:seller', SetLocale::class.':id'])->prefix('seller')->name('seller.')->group(function () {
    Route::get('/index', [SellerDashboardController::class, 'index'])->name('index');
    Route::get('laporan.pdf', [SellerReportController::class, 'pdf'])->middleware('throttle:10,1')->name('report.pdf');
    Route::resource('product', SellerProductController::class);

    Route::get('pesanan', [SellerOrderController::class, 'index'])->name('orders.index');
    Route::get('pesanan/{code}', [SellerOrderController::class, 'show'])->name('orders.show');
    Route::post('pesanan/{code}/proses', [SellerOrderController::class, 'process'])->name('orders.process');
    Route::post('pesanan/{code}/kirim', [SellerOrderController::class, 'ship'])->name('orders.ship');

    Route::get('saldo', [BalanceController::class, 'index'])->name('balance.index');
    Route::post('saldo/pencairan', [BalanceController::class, 'requestPayout'])->middleware('throttle:10,1')->name('balance.payout');
    Route::get('saldo/pencairan/{payout}/bukti', [BalanceController::class, 'proof'])->whereNumber('payout')->name('balance.proof');
});

Route::post('/payment/midtrans/notification', PaymentNotificationController::class)
    ->middleware('throttle:120,1')
    ->name('payment.midtrans.notification');
