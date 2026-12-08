# Stack Guide: CodeIgniter 4 + SvelteKit

## 1. Backend API (CodeIgniter 4)

- **Struktur Endpoint Utama (`app/Config/Routes.php`):**
  - `GET /api/quran/surahs` — Daftar 114 surat.
  - `POST /api/tahfizh/calculate-pages` — Preview jumlah halaman (`page_count`) secara real-time sebelum simpan.
  - `GET /api/halaqahs/{id}/dashboard?date=YYYY-MM-DD` — Mengambil daftar siswa (7–10 siswa) beserta status 4 kategori (`SABAQ`, `MURAJAAH_SABAQ`, `MURAJAAH_SABQI`, `MURAJAAH_MANZIL`) dan posisi `last_sabaq` untuk auto-fill.
  - `POST /api/tahfizh/records` — Menyimpan transaksi setoran/murajaah; membungkus insert `tahfizh_records` dan update `students.total_memorized_pages` (hanya jika `grade != 'IADAH'` dan `category == 'SABAQ'`) di dalam `db->transStart()` / `db->transComplete()`.
  - `GET /api/halaqahs/{id}/recap?period=daily|weekly|monthly&start=YYYY-MM-DD&end=YYYY-MM-DD` — Mengembalikan rekapitulasi satuan halaman (`DECIMAL(5,2)`).
- **Service & Model:**
  - Pisahkan logika perhitungan rasio halaman ke `App\Services\QuranPageCalculatorService` agar bisa dipakai ulang oleh endpoint preview maupun saat menyimpan transaksi.
  - Gunakan `CodeIgniter\Database\BaseBuilder` dengan parameter binding (`?` atau named binding) untuk seluruh query agregasi.
  - Kembalikan response JSON konsisten (`status`, `message`, `data`, `warnings`—misal `BELOW_MINIMUM_TARGET` jika `SABAQ` kurang dari `1.00` halaman).

## 2. Frontend (SvelteKit)

- **Single-Screen Halaqah Dashboard (`src/routes/halaqah/[id]/+page.svelte`):**
  - Gunakan rune SvelteKit (`$state`, `$derived`) untuk mengelola modal input cepat, mode input (`by_ayah` vs `by_page`), dan preview halaman langsung saat surat/ayat/halaman diubah.
  - Render 7–10 kartu siswa dalam grid responsif tanpa paginasi agar guru dapat memantau dan menginput setoran per sesi dengan cepat.
- **Visualisasi & Rekapitulasi:**
  - Sajikan tabel rekap harian, mingguan, dan bulanan dengan format 2 angka desimal (`pageCount.toFixed(2)`) dan label satuan `hal`.
  - Gunakan library chart ringan yang kompatibel dengan Svelte/SvelteKit (seperti Chart.js atau Layercake) untuk grafik batang bertumpuk per kategori dan grafik garis akumulasi hafalan menuju 604 halaman (30 Juz).
