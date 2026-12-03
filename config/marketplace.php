<?php

return [
    /*
     * Platform commission in basis points (500 = 5%), taken from each order's product subtotal (shipping excluded).
     * Snapshotted on every order when it is created.
     */
    'commission_bp' => (int) env('MARKETPLACE_COMMISSION_BP', 500),

    /* Hours a customer has to pay before the checkout expires and stock is released. */
    'payment_window_hours' => (int) env('MARKETPLACE_PAYMENT_WINDOW_HOURS', 24),

    /*
     * Minutes past expires_at before the scheduler closes a checkout, so a payment made at the last moment
     * (and its notification) is not lost. Midtrans itself stops accepting payment at expires_at.
     */
    'payment_expiry_grace_minutes' => 15,

    /* Days after shipping before an order completes automatically. */
    'auto_complete_days' => (int) env('MARKETPLACE_AUTO_COMPLETE_DAYS', 3),

    /* Timezone used to group dashboard figures by day (data is stored in UTC). */
    'report_timezone' => env('MARKETPLACE_REPORT_TIMEZONE', 'Asia/Jakarta'),

    /* Variants at or below this stock are flagged on the seller dashboard. */
    'low_stock_threshold' => 3,

    /* Smallest payout a seller may request, in rupiah. */
    'min_payout' => (int) env('MARKETPLACE_MIN_PAYOUT', 50000),

    /* Maximum quantity of one variant per cart line. */
    'max_quantity_per_item' => 20,

    /* Where `media:campaign` writes the responsive campaign photos (served from public/). */
    'campaign_image_dir' => public_path('images/campaign'),
];
