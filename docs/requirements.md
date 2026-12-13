# Requirements — Nutriciku

Sistem informasi pemesanan katering makanan sehat secara personal berbasis website.
Sumber: Studi Kelayakan Bisnis "Nutriciku" (Perbanas Institute, 2026) + keputusan tim.

## 1. Konteks

- **Jenis proyek:** tugas kuliah yang dibangun serapi mungkin agar bisa dikembangkan menjadi bisnis nyata.
- **Model bisnis:** B2C. Website hanya menjual produk katering Nutriciku sendiri (bukan marketplace).
- **Target pengguna:** mahasiswa, pekerja, dan masyarakat umum yang peduli makanan sehat.
- **Platform:** website (fokus utama). Aplikasi mobile Flutter menyusul setelah web stabil.
- **Bahasa antarmuka:** Bahasa Indonesia. Mata uang: Rupiah. Zona waktu: Asia/Jakarta.

## 2. Stack

| Bagian | Teknologi |
|---|---|
| Backend + API | Laravel, MySQL, Redis, Sanctum |
| Admin panel | Filament (`/admin`) |
| Web pelanggan | Next.js (App Router, TypeScript, Tailwind, shadcn/ui) |
| Pembayaran | Midtrans (mode sandbox) |
| Mobile (nanti) | Flutter |

Prinsip: semua logika bisnis hanya di backend; API versi `/api/v1`; controller tipis, logika di `app/Actions` dan `app/Services`.

## 3. Peran Pengguna

Hanya ada **3 peran**:

| Peran | Tempat akses | Akses |
|---|---|---|
| **Admin** | Panel Filament (`/admin`) | Semua akses: data master, pesanan, langganan, pelanggan, review, penugasan kurir, rekap dapur, laporan, pengaturan. Bisa ada lebih dari satu akun admin. |
| **Kurir** | Web Next.js (`/kurir`) | Hanya melihat pengiriman yang **ditugaskan kepadanya**, lalu mengubah status jadi Dikirim / Selesai. Tidak bisa mengakses panel admin. |
| **Pelanggan** | Web Next.js | Katalog, pesan, bayar, langganan, riwayat, review |

- Akun kurir dibuat oleh admin (kurir tidak bisa daftar sendiri).
- Panel Filament hanya bisa dimasuki peran Admin.

## 4. Aturan Bisnis

### 4.1 Menu
- Admin menyimpan **katalog menu**: nama, deskripsi, foto, harga, kategori, tipe diet (mis. low carb, keto, vegetarian, high protein), daftar alergen, bahan utama, dan info nutrisi (kalori, protein, karbohidrat, lemak).
- Info nutrisi bersifat opsional per menu; hanya ditampilkan jika diisi admin (data harus dapat dipertanggungjawabkan).
- Admin mengatur **jadwal menu harian**: menu apa saja yang tersedia di tanggal tertentu, beserta kuota porsi (opsional).
- Pelanggan hanya bisa memesan menu yang terjadwal pada tanggal kirim yang dipilih.

### 4.2 Pengiriman
- **Hari operasional:** Senin–Jumat.
- **Cut-off:** pesanan untuk tanggal X harus dibuat (dan dibayar) paling lambat **H-1 pukul 20.00**.
- **Slot kirim:** Siang (10.00–12.00) dan Sore (16.00–18.00).
- **Area & ongkir:** tarif tetap per zona. Admin mengelola daftar zona (kecamatan) dan ongkirnya. Alamat di luar zona tidak bisa checkout.
- Hari operasional, jam cut-off, dan slot disimpan sebagai **pengaturan yang bisa diubah admin**, bukan hardcode.
- Pengiriman memakai kurir sendiri.
- **Penugasan kurir:** admin memilih kurir untuk setiap pengiriman (per tanggal & slot). Admin bisa menugaskan banyak pengiriman sekaligus (bulk assign), misalnya semua pengiriman satu zona.
- Pengiriman yang belum ditugaskan ditandai jelas di panel admin.

### 4.3 Pembelian Satu Kali
- Pelanggan memilih tanggal kirim + slot, memilih menu yang tersedia di tanggal itu, memasukkan ke keranjang, lalu checkout.
- Satu pesanan boleh berisi beberapa tanggal kirim (tiap tanggal menjadi satu jadwal pengiriman tersendiri).

### 4.4 Paket Berlangganan (masuk MVP)
- Paket: **5 hari kerja** dan **20 hari kerja**, harga per paket diatur admin.
- Dibayar **di muka** penuh.
- Pelanggan memilih tanggal mulai, slot, dan alamat. Hari kirim dihitung hanya pada hari operasional.
- Pelanggan **memilih menu sendiri per hari** dari menu yang terjadwal. Jika sampai cut-off belum memilih, sistem memilihkan otomatis memakai logika personalisasi (4.6).
- Pelanggan boleh **skip hari** paling lambat H-1 pukul 20.00; hari yang di-skip digeser ke hari operasional berikutnya setelah hari terakhir paket.
- Status langganan: Menunggu Bayar → Aktif → Selesai / Dibatalkan.
- Setiap malam setelah cut-off, sistem membuat **order harian** dari semua langganan aktif untuk hari berikutnya.

### 4.5 Pembayaran
- Midtrans Snap (sandbox): QRIS, Virtual Account, e-wallet.
- Batas waktu bayar **1 jam**; jika lewat, pesanan otomatis Dibatalkan.
- Status pembayaran diperbarui lewat **webhook** Midtrans (bukan dari sisi browser).
- Jika batas bayar melewati cut-off, tanggal kirim yang sudah lewat cut-off tidak bisa diproses → tolak checkout untuk tanggal tersebut.

### 4.6 Personalisasi Menu (berbasis aturan)
- Data preferensi pelanggan: tipe diet, alergi, target kalori harian, bahan yang tidak disukai.
- Di katalog: menu yang mengandung alergen pelanggan **disembunyikan** (bisa ditampilkan dengan toggle, diberi label peringatan).
- Menu diberi skor kecocokan: cocok tipe diet, mendekati target kalori, tidak mengandung bahan yang tidak disukai. Ada bagian "Rekomendasi untukmu" dan opsi urutkan berdasarkan kecocokan.
- Logika ini juga dipakai untuk pemilihan menu otomatis pada langganan.

### 4.7 Status Pesanan
`Menunggu Pembayaran → Dibayar → Diproses → Dikirim → Selesai`, atau `Dibatalkan`.
Status dicatat per jadwal pengiriman, dengan riwayat perubahan (siapa dan kapan).

### 4.8 Syarat & Ketentuan dan Privasi
- Halaman S&K dan Kebijakan Privasi, berversi.
- Pelanggan wajib menyetujui S&K versi terbaru sebelum bisa memesan. Persetujuan dicatat (user, versi, waktu).
- Jika admin menerbitkan versi baru, pelanggan diminta menyetujui ulang saat login berikutnya.

### 4.9 Rating & Review
- Review **per menu** (bintang 1–5 + komentar opsional).
- Hanya untuk menu dari pesanan berstatus **Selesai**, satu review per menu per pengiriman.
- Admin bisa menyembunyikan review. Rata-rata rating tampil di katalog.

## 5. Daftar Fitur

### Sisi Pelanggan (web)
1. **User Management** — daftar & login email + password, verifikasi email, lupa password.
2. **Terms & Conditions** — lihat 4.8.
3. **Profile & Preference** — profil, buku alamat (dengan zona), preferensi makanan.
4. **Healthy Food Catalog** — daftar & detail menu dengan nutrisi, alergen, rating.
5. **Search & Filter** — cari nama; filter kategori, tipe diet, rentang harga, kalori, tanggal tersedia.
6. **Personalized Menu** — lihat 4.6.
7. **Shopping Cart & Ordering** — keranjang per tanggal kirim, checkout.
8. **Digital Payment** — lihat 4.5.
9. **Delivery Scheduling** — pilih tanggal (kalender sesuai hari operasional & cut-off) dan slot.
10. **Order Tracking** — pantau status pesanan.
11. **Order History** — riwayat pesanan & langganan.
12. **Rating & Review** — lihat 4.9.
13. **Subscription** — beli paket, pilih menu per hari, skip hari, lihat sisa hari.
14. **Landing page** — hero, cara kerja, paket, contoh menu, keunggulan, FAQ.

### Sisi Kurir (web Next.js, `/kurir`)
15. **Login kurir** — memakai sistem login yang sama; setelah login, kurir diarahkan ke `/kurir`.
16. **Daftar Antar** — tampilan mobile-first berisi pengiriman yang ditugaskan untuk hari ini (bisa pilih tanggal lain), dikelompokkan per slot: nama & nomor HP pelanggan, alamat, catatan alamat, daftar menu, tombol buka Google Maps.
17. **Ubah Status** — tombol "Mulai Antar" (→ Dikirim) dan "Selesai" (→ Selesai), dengan catatan opsional (mis. "dititip ke satpam").

### Sisi Pengelola (Filament)
18. **Admin Dashboard** — ringkasan pesanan hari ini/besok, omzet, langganan aktif, pengiriman yang belum ditugaskan.
19. **Kelola Data** — menu, kategori, tipe diet, alergen, jadwal menu, paket langganan, zona & ongkir, pelanggan, akun kurir, pesanan, langganan, review, versi S&K, pengaturan operasional.
20. **Rekap Dapur** — jumlah porsi per menu per tanggal & slot, bisa dicetak/diekspor oleh admin untuk tim dapur.
21. **Penugasan Kurir** — daftar pengiriman per tanggal & slot, tugaskan ke kurir (satuan atau bulk), pantau statusnya.
22. **Transaction Reporting** — penjualan per periode, menu terlaris, pelanggan aktif, pendapatan langganan vs satu kali; ekspor Excel.

## 6. Tahapan Pengerjaan

| Tahap | Isi |
|---|---|
| **1. Fondasi** | Skema database, auth & peran, S&K, pengaturan operasional, admin data master (menu, jadwal, zona, paket) |
| **2. Katalog** | Landing page, katalog, search & filter, profil & preferensi, personalisasi |
| **3. Transaksi** | Keranjang, penjadwalan, checkout, Midtrans, status & riwayat pesanan, rekap dapur, penugasan kurir, halaman kurir |
| **4. Langganan** | Beli paket, pilih menu per hari, skip, job order harian otomatis |
| **5. Pelengkap** | Review, laporan & ekspor, dashboard, polishing, pengujian |

## 7. Kebutuhan Non-Fungsional
- Responsive, mobile-first.
- Keamanan: password di-hash, validasi input di backend, otorisasi per peran (Policies), rate limit login, webhook Midtrans diverifikasi signature-nya.
- Data pribadi hanya diakses peran yang berwenang (mengacu UU PDP).
- Setiap fitur inti memiliki automated test (feature test Laravel).
- Backup database berkala saat produksi.

## 8. Di Luar Lingkup (sementara)
- Aplikasi mobile, login Google, notifikasi WhatsApp, tracking kurir real-time, integrasi kurir pihak ketiga, program loyalitas, promo/voucher.

## 9. Aturan Tambahan (disetujui 13 Desember 2026)
- **Ongkir langganan:** tarif zona × jumlah hari paket, dibayar di muka.
- **Batas bayar:** 1 jam, atau pukul 20.00 H-1 tanggal kirim terdekat, mana yang lebih dulu. Ini menggantikan poin terakhir 4.5 untuk checkout sebelum cut-off. Setelah cut-off, checkout tetap ditolak.
- **Pembatalan setelah bayar:** hanya oleh admin dan sebelum cut-off. Refund dicatat manual.
- **Kuota:** porsi ditahan selama menunggu bayar, dilepas saat pesanan kedaluwarsa atau batal.
- **Alergi pada langganan:** jika tidak ada menu yang aman, sistem menandai hari itu untuk admin dan tidak memilihkan menu.
- **Tanggal libur:** admin bisa menutup tanggal tertentu. Langganan pada tanggal itu digeser ke akhir paket.
