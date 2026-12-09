# Product Requirements Document (PRD): Aplikasi Donasi Digital & Pelaporan Otomatis LAZ Al Azhar Cilacap

**Versi:** 1.0  
**Target Instansi:** LAZ Al Azhar Perwakilan Cilacap  
**Tech Stack:** Laravel 11/12 (PHP 8.2+), Inertia.js, Vue 3 (Composition API), Tailwind CSS, MySQL 8 / PostgreSQL  
**Integrasi Pihak Ketiga:** Midtrans (Core API — QRIS Dinamis & VA), `crm.waresponder.com` (WhatsApp API v1)

---

## 1. Ringkasan Proyek & Tujuan Utama

Aplikasi ini adalah platform penghimpunan dana ZISWAF (Zakat, Infak, Sedekah, Wakaf, dan Dana Sosial Keagamaan Lainnya / DSKL) serta kemanusiaan untuk **LAZ Al Azhar Cilacap**.

### Tujuan Utama
1. **Donasi Instan via QRIS Dinamis:** Donatur dapat berdonasi tanpa login, memilih program, memasukkan nominal, dan langsung mendapatkan **QRIS Dinamis** (nominal otomatis terkunci) serta opsi Virtual Account & E-Wallet.
2. **Pemisahan Dana Otomatis per Program:** Setiap transaksi terikat langsung pada ID Program spesifik (misal: *Anak Yatim, Air Bersih, Bedah Rumah, Jumat Berkah, Takjil Ramadan, Tanggap Bencana Alam*) sehingga dana tidak pernah tercampur.
3. **Pelaporan Keuangan Otomatis (*Real-Time*):** Dashboard admin secara otomatis menampilkan rincian pemasukan **terpisah untuk masing-masing program** sekaligus **Total Keseluruhan (*Grand Total*)**, mendukung pencatatan donasi *offline* (tunai/transfer manual), penyaluran (*disbursement*), serta ekspor Excel & PDF.
4. **Otomatisasi WhatsApp (`crm.waresponder.com`):** Pengiriman gambar QRIS saat checkout, pengiriman PDF E-Kwitansi resmi saat pembayaran sukses, sinkronisasi kontak donatur ke CRM, dan pengiriman rekap laporan harian otomatis ke Grup WhatsApp Pimpinan.

---

## 2. Arsitektur & Tech Stack

* **Backend:** Laravel 11/12 (PHP 8.2+)
* **Frontend:** Vue 3 (`<script setup>`) + Inertia.js + Tailwind CSS (Mobile-First UI)
* **Database:** MySQL 8 / PostgreSQL (mendukung `DB::transaction` & `lockForUpdate`)
* **Queue Driver:** Database / Redis (wajib untuk semua pengiriman API WhatsApp)
* **Charting:** Chart.js atau ApexCharts (untuk grafik tren donasi di Dashboard Admin)
* **Export Packages:**
  * `maatwebsite/excel` (Ekspor Laporan Excel multi-sheet)
  * `barryvdh/laravel-dompdf` (Generate PDF E-Kwitansi/BSZ & Laporan Resmi ber-kop surat)

### Environment Variables (`.env`)
```env
# Midtrans Configuration
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxx
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxx

# WaResponder CRM API Configuration
WARESPONDER_BASE_URL=https://crm.waresponder.com/api/v1
WARESPONDER_API_KEY=wacrm_xxxx
WARESPONDER_REPORT_GROUP_JID=120363xxxxxxxxxx@g.us
```

---

## 3. Peran Pengguna & Hak Akses (RBAC)

1. **Donatur (Public / Guest):** Melihat katalog program, melakukan donasi cepat tanpa login, menerima QRIS Dinamis & E-Kwitansi PDF via WhatsApp.
2. **Admin Program:** CRUD program donasi, mengatur target dana, status aktif/arsip, dan mengunggah kabar penyaluran.
3. **Admin Keuangan:** Mengakses seluruh laporan per program & *grand total*, melihat daftar transaksi & status rekonsiliasi Midtrans, menginput donasi *offline* (tunai/kotak amal), mencatat penyaluran (*disbursement*), dan mengekspor laporan Excel/PDF.
4. **Pimpinan / Manajemen:** Akses *read-only* penuh ke dashboard eksekutif, analitik tren, dan penerima laporan harian otomatis di Grup WA.

---

## 4. Skema Database (Migrations)

Semua tabel wajib menggunakan relasi *foreign key* yang ketat. Nominal uang disimpan dalam tipe `unsignedBigInteger` (satuan Rupiah penuh tanpa desimal).

### 4.1 `fund_categories` (Kategori Akad Syariah — PSAK 109)
* `id` (PK)
* `name` (string: Zakat, Infak/Sedekah, Wakaf, Dana Kemanusiaan / DSKL)
* `code` (string, unique: `ZKT`, `INF`, `WKF`, `DSKL`)
* `timestamps`

### 4.2 `programs` (Master Program Donasi)
* `id` (PK)
* `category_id` (FK -> `fund_categories.id`)
* `code` (string, unique — contoh: `PRG-YTM`, `PRG-AIR`, `PRG-BDH`, `PRG-JMT`, `PRG-TKJ`, `PRG-BNC`)
* `title` (string — contoh: Santunan Anak Yatim, Air Bersih, Bedah Rumah, Jumat Berkah, Takjil Ramadan, Tanggap Bencana Alam)
* `slug` (string, unique)
* `description` (longText)
* `image_path` (string, nullable)
* `target_amount` (unsignedBigInteger, default 0)
* `start_date` (date, nullable)
* `end_date` (date, nullable)
* `is_featured` (boolean, default false)
* `status` (enum: `active`, `completed`, `archived`, default `active`)
* `timestamps`, `softDeletes`

### 4.3 `donors` (Data Donatur)
* `id` (PK)
* `name` (string)
* `phone_whatsapp` (string, index — disimpan dalam format `628xxx`)
* `email` (string, nullable)
* `wa_crm_contact_id` (string, nullable — ID kontak hasil sync `crm.waresponder.com`)
* `timestamps`

### 4.4 `transactions` (Header Transaksi Pembayaran)
* `id` (PK)
* `invoice_number` (string, unique — dipakai sebagai `order_id` Midtrans, format: `LAZ-YYYYMMDD-XXXX`)
* `donor_id` (FK -> `donors.id`)
* `is_anonymous` (boolean, default false — jika true tampil sebagai "Hamba Allah" di publik)
* `gross_amount` (unsignedBigInteger — total yang dibayar donatur)
* `admin_fee` (unsignedBigInteger, default 0 — biaya MDR Midtrans)
* `net_amount` (unsignedBigInteger — `gross_amount - admin_fee`)
* `payment_type` (enum: `qris`, `bank_transfer`, `ewallet`, `offline`)
* `payment_channel` (string — contoh: `qris`, `bsi`, `bri`, `mandiri`, `bni`, `gopay`, `tunai`)
* `midtrans_transaction_id` (string, nullable, index)
* `qr_url` (text, nullable — URL gambar QRIS Dinamis dari Midtrans)
* `va_number` (string, nullable — nomor Virtual Account jika memilih bank transfer)
* `midtrans_payload` (json, nullable — raw response/webhook untuk audit)
* `status` (enum: `pending`, `paid`, `expired`, `failed`, default `pending`, index)
* `paid_at` (timestamp, nullable, index)
* `expired_at` (timestamp, nullable)
* `wa_receipt_sent_at` (timestamp, nullable)
* `created_by` (FK -> `users.id`, nullable — terisi jika input donasi `offline` oleh admin)
* `timestamps`

### 4.5 `transaction_items` (Detail Pemisahan per Program)
* `id` (PK)
* `transaction_id` (FK -> `transactions.id`, cascadeOnDelete)
* `program_id` (FK -> `programs.id`)
* `amount` (unsignedBigInteger — nominal khusus untuk program ini)
* `prayer_message` (text, nullable — doa/pesan donatur)
* `timestamps`

> **Catatan Arsitektur:** Pemisahan `transactions` dan `transaction_items` memungkinkan 1 transaksi QRIS untuk 1 program maupun multi-program sekaligus, serta menjamin agregasi laporan per program selalu akurat 100%.

### 4.6 `disbursements` (Pencatatan Penyaluran Dana per Program)
* `id` (PK)
* `program_id` (FK -> `programs.id`)
* `amount` (unsignedBigInteger)
* `disbursed_at` (date)
* `description` (text)
* `proof_file_path` (string, nullable)
* `created_by` (FK -> `users.id`)
* `timestamps`

---

## 5. Spesifikasi Integrasi Pembayaran (Midtrans Core API)

### 5.1 Generate QRIS Dinamis & VA (`App\Services\MidtransService`)
* Endpoint Midtrans Core API: `POST /v2/charge`
* Untuk **QRIS Dinamis**:
  * `payment_type`: `"qris"`
  * `transaction_details`: `order_id` (`invoice_number`), `gross_amount`
  * `item_details`: array berisi `id` (`program.code`), `price` (`amount`), `quantity: 1`, `name` (`program.title`)
  * `customer_details`: `first_name`, `email`, `phone`
  * Simpan `actions` dengan `name == 'generate-qr-code'` ke kolom `transactions.qr_url`.
* Untuk **Virtual Account**:
  * `payment_type`: `"bank_transfer"`, `bank_transfer.bank`: `bri` / `bni` / `bca` / `bsi` (atau `echannel` untuk Mandiri).

### 5.2 Webhook Handler (`POST /api/webhooks/midtrans`)
* Wajib dikecualikan dari CSRF middleware (`bootstrap/app.php`).
* **Langkah Validasi Wajib:**
  1. Verifikasi `signature_key`:
     `hash('sha512', $order_id . $status_code . $gross_amount . config('services.midtrans.server_key'))` harus sama dengan `$request->signature_key` (`hash_equals`). Jika tidak cocok, kembalikan `403 Forbidden`.
  2. Gunakan `DB::transaction()` dengan `Transaction::where('invoice_number', $orderId)->lockForUpdate()->firstOrFail()`.
  3. **Idempotency:** Jika `$transaction->status === 'paid'`, langsung return `200 OK` (abaikan duplikasi webhook).
  4. Pemetaan status:
     * `settlement` atau (`capture` & `fraud_status === 'accept'`) -> update `status = 'paid'`, `paid_at = now()`, hitung `admin_fee` & `net_amount`, lalu *dispatch* Job kirim PDF E-Kwitansi & Sync CRM.
     * `expire` -> update `status = 'expired'`.
     * `cancel` / `deny` -> update `status = 'failed'`.

---

## 6. Spesifikasi Integrasi WhatsApp (`crm.waresponder.com`)

**Base URL:** `https://crm.waresponder.com/api/v1`  
**Auth Header:** `X-API-Key: {WARESPONDER_API_KEY}`  
**Eksekusi:** Wajib melalui Laravel Queue Job (`App\Jobs\SendWaNotificationJob`) dengan `tries = 3` dan `backoff = [30, 120, 300]`.

### 6.1 Endpoint yang Digunakan (`App\Services\WaResponderService`)
1. **Kirim Teks Biasa / ke Grup WA:** `POST /messages/send`
   ```json
   { "phone": "628xxx atau 120363xxx@g.us", "type": "text", "text": "Isi pesan" }
   ```
2. **Kirim Gambar QRIS Dinamis saat Checkout:** `POST /messages/send`
   ```json
   { "phone": "628xxx", "type": "image", "url": "https://api.midtrans.com/v2/qris/.../qr-code", "caption": "Instruksi bayar..." }
   ```
3. **Kirim PDF E-Kwitansi saat `paid`:** `POST /messages/send`
   ```json
   {
     "phone": "628xxx",
     "type": "document",
     "url": "https://domain-laz.org/receipts/signed-url/LAZ-xxx.pdf",
     "filename": "Kwitansi-LAZ-xxx.pdf",
     "mimetype": "application/pdf",
     "caption": "Alhamdulillah, donasi Anda telah diterima..."
   }
   ```
4. **Ambil Daftar Grup WA (di Pengaturan Admin):** `GET /groups`
5. **Sinkronisasi Kontak Donatur ke CRM:**
   * Cek dulu via `GET /contacts?phone=628xxx`.
   * Jika belum ada (`total == 0`), buat via `POST /contacts`:
     ```json
     { "name": "Nama Donatur", "phone": "628xxx", "email": "opsional", "stage": "donatur", "source": "web_laz_cilacap" }
     ```

### 6.2 Normalisasi Nomor HP
Service harus otomatis mengubah `08xxx` atau `+628xxx` menjadi `628xxx`, namun membiarkan JID grup yang berakhiran `@g.us` tetap utuh.

---

## 7. Spesifikasi Modul Pelaporan Otomatis (`App\Services\ReportService`)

Semua angka laporan dihitung secara *real-time* dari tabel `transaction_items` yang berelasi dengan `transactions` berstatus `paid`.

### 7.1 Filter Dinamis
* Rentang Tanggal (`start_date`, `end_date` — default: bulan berjalan)
* Kategori Akad (`category_id`: Semua / Zakat / Infak / Wakaf / DSKL)
* Sumber Transaksi (`channel`: Semua / Online Midtrans / Offline Tunai)

### 7.2 Output Laporan Wajib
1. **Kartu Ringkasan Eksekutif (*Grand Total*):**
   * Total Penghimpunan Bruto (Rp)
   * Total Biaya Payment Gateway / MDR (Rp)
   * Total Penghimpunan Neto (Rp)
   * Total Transaksi Berhasil & Jumlah Donatur Unik
2. **Tabel Rincian Terpisah per Program:**
   * Kolom: Kode Program | Nama Program | Kategori | Jumlah Transaksi | Bruto (Rp) | MDR (Rp) | Neto (Rp) | Target (Rp) | Capaian (%) | Total Penyaluran (Rp) | Sisa Saldo (Rp).
   * Baris Footer: **TOTAL KESELURUHAN (GRAND TOTAL)** dari seluruh kolom angka.
   * **Drill-Down:** Klik nama program -> menampilkan daftar transaksi khusus program tersebut.
3. **Rekapitulasi per Kanal Pembayaran:**
   * Memisahkan total dana masuk dari QRIS, masing-masing Virtual Account, E-Wallet, dan Offline/Tunai untuk memudahkan rekonsiliasi bank.
4. **Ekspor Laporan:**
   * **Excel (`.xlsx`):** 2 Sheet -> Sheet 1: *Rekap per Program & Grand Total*; Sheet 2: *Daftar Rincian Transaksi*.
   * **PDF (`.pdf`):** Format laporan resmi dengan kop surat LAZ Al Azhar Cilacap dan kolom tanda tangan.
5. **Laporan Harian Otomatis ke Grup WA (`SendDailyReportCommand`):**
   * Dijadwalkan via Laravel Scheduler setiap hari pukul **21:00 WIB**.
   * Mengirim teks terformat berisi daftar penghimpunan hari itu per program + **TOTAL KESELURUHAN** ke `WARESPONDER_REPORT_GROUP_JID`.

---

## 8. Struktur Halaman Antarmuka (Vue 3 + Inertia.js)

### 8.1 Halaman Publik (Donatur — Mobile-First)
* `Pages/Public/Home.vue`: Banner program mendesak, filter kategori, grid kartu program (foto, judul, dana terkumpul real-time, progress bar target, tombol "Donasi Sekarang").
* `Pages/Public/ProgramDetail.vue`: Deskripsi lengkap program, daftar doa donatur terbaru, form donasi cepat (pilihan nominal cepat Rp10rb–Rp500rb + input bebas, nama, centang "Hamba Allah", nomor WA wajib, email opsional, doa, pilihan metode bayar: QRIS Dinamis / VA).
* `Pages/Public/PaymentStatus.vue`: Menampilkan gambar **QRIS Dinamis**, tombol **"Unduh QRIS"**, *countdown timer* kedaluwarsa, nomor VA (jika pilih VA), dan *auto-polling* status setiap 5 detik. Jika `paid`, otomatis tampilkan animasi sukses & tombol unduh PDF E-Kwitansi.

### 8.2 Halaman Admin (Dashboard Keuangan & Program)
* `Pages/Admin/Dashboard.vue`: Kartu *Grand Total*, grafik tren donasi harian/bulanan, dan 5 transaksi terbaru.
* `Pages/Admin/Reports/ProgramReport.vue`: Filter lengkap, tabel rincian terpisah per program + baris Grand Total, tombol Ekspor Excel & PDF, serta modal *drill-down* transaksi per program.
* `Pages/Admin/Transactions/Index.vue`: Tabel semua transaksi, filter status (`paid`, `pending`, `expired`), tombol kirim ulang E-Kwitansi WA.
* `Pages/Admin/Transactions/CreateOffline.vue`: Form input donasi tunai/kotak amal/transfer manual agar langsung masuk ke laporan program & *Grand Total*.
* `Pages/Admin/Programs/Index.vue`: CRUD master program & target dana.
* `Pages/Admin/Disbursements/Index.vue`: Pencatatan penyaluran dana per program + upload bukti.
* `Pages/Admin/Settings/Whatsapp.vue`: Pilih Grup WA tujuan laporan harian (mengambil data dari `GET /v1/groups`) dan tombol tes kirim pesan.

---

## 9. Panduan Eksekusi Bertahap (Implementation Milestones)

Untuk membangun proyek ini secara sistematis, kerjakan sesuai urutan berikut:
1. **Milestone 1 (Setup & Database):** Inisialisasi Laravel + Inertia Vue 3 + Tailwind CSS, buat seluruh Migrations, Models beserta relasi Eloquent, dan Seeder awal (Kategori Akad + 6 contoh program LAZ Al Azhar Cilacap + akun Admin).
2. **Milestone 2 (Core Services):** Implementasikan `MidtransService`, `WaResponderService`, `SendWaNotificationJob`, dan `ReportService`.
3. **Milestone 3 (Alur Donasi Publik):** Bangun halaman `Home`, `ProgramDetail`, proses checkout QRIS Dinamis/VA, halaman `PaymentStatus` (auto-polling), dan endpoint `MidtransWebhookController` + generate PDF E-Kwitansi (`laravel-dompdf`).
4. **Milestone 4 (Dashboard & Pelaporan Otomatis):** Bangun Dashboard Admin, halaman `ProgramReport` (terpisah per program + Grand Total), fitur input Donasi Offline, Penyaluran, Ekspor Excel/PDF, dan Scheduler `SendDailyReportCommand`.