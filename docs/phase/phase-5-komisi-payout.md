# Fase 5 — Komisi, saldo, payout ⬜

## Tujuan
Platform memotong komisi per transaksi, seller punya saldo, dan admin mencairkan dana secara manual.

## Batasan
**In scope**
- Pengaturan `commission_percent` oleh admin (nilai menunggu Q-01).
- Komisi dihitung dan disimpan di `orders.commission` saat pesanan dibuat.
- `seller_ledger`: kredit saat order `completed` (subtotal + ongkir − komisi).
- `payouts`: seller mengajukan, admin menandai sudah ditransfer dan mengunggah bukti (pakai ulang pola `paymentProof` di disk private).

**Out of scope**
- Split payment otomatis lewat gateway.
- Laporan keuangan lanjutan (Fase 8).

## Checklist
- [ ] Tabel `settings`, `seller_ledgers`, `payouts` + model.
- [ ] Hitung komisi saat checkout.
- [ ] Pencatatan ledger saat order selesai.
- [ ] Halaman saldo dan pengajuan payout (seller), halaman proses payout (admin).
- [ ] Tes: nominal komisi, payout tidak boleh melebihi saldo, seller tidak bisa melihat payout seller lain.
- [ ] Pint + test hijau.

## Kriteria selesai
- Order selesai senilai X menambah saldo seller sebesar X − komisi. Payout mengurangi saldo.
