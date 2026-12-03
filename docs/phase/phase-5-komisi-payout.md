# Fase 5 — Komisi, saldo, payout ✅

## Tujuan
Platform memotong komisi per transaksi, seller punya saldo, dan admin mencairkan dana secara manual.

## Batasan
**In scope**
- Pengaturan `commission_percent` oleh admin (5% default, Q-01 ✅).
- Komisi dihitung dan disimpan di `orders.commission` saat pesanan dibuat.
- `seller_ledger`: kredit saat order `completed` (subtotal + ongkir − komisi).
- `payouts`: seller mengajukan, admin menandai sudah ditransfer dan mengunggah bukti (pakai ulang pola `paymentProof` di disk private).

**Out of scope**
- Split payment otomatis lewat gateway.
- Laporan keuangan lanjutan (Fase 8).

## Checklist
- [x] Tabel `settings`, `seller_ledger_entries`, `payouts` + model.
- [x] Hitung komisi saat checkout.
- [x] Pencatatan ledger saat order selesai.
- [x] Halaman saldo dan pengajuan payout (seller), halaman proses payout (admin).
- [x] Tes: nominal komisi, payout tidak boleh melebihi saldo, seller tidak bisa melihat payout seller lain.
- [x] Pint + test hijau.

## Kriteria selesai
- Order selesai senilai X menambah saldo seller sebesar X − komisi. Payout mengurangi saldo.

## Catatan
- Detail implementasi ada di [../progress.md](../progress.md) entri L5.
- Saldo dikredit saat order `completed`; komisi disnapshot per order sejak L3. Lock baris seller diuji dengan dua proses paralel di pgsql.
