# Spesifikasi UI/UX Guru & Query Rekapitulasi

## 1. Dashboard Kelas Halaqah (Optimasi 7–10 Siswa)

Guru menyimak 7–10 siswa secara bergiliran dalam satu halaqah. Antarmuka harus meminimalkan jumlah klik:

- **Grid/List Siswa Satu Layar:** Menampilkan maksimal 10 kartu siswa dalam 1 tampilan tanpa perlu paginasi.
- **Indikator Status Harian per Siswa (4 Pill Badges):**
  - `[Sabaq]` `[M. Sabaq]` `[M. Sabqi]` `[M. Manzil]`
  - Warna Abu-abu: Belum disetor hari ini.
  - Warna Hijau: Sudah disetor & lulus (`MUMTAZ` / `JAYYID_JIDDAN` / `JAYYID`).
  - Warna Merah/Oranye: Status `IADAH` (perlu mengulang) atau kurang dari target `1.00` halaman.
- **Smart Auto-Fill pada Modal Input:**
  - Ketika guru mengklik `[Sabaq]` pada Siswa X, form otomatis mengisi `start_surah` dan `start_ayah` berdasarkan `last_sabaq_ayah + 1` milik siswa tersebut.
  - Sediakan toggle **"Mode Halaman Penuh"** (pilih nomor halaman mulai & selesai) di samping **"Mode Surat & Ayat"**.
  - Tampilkan preview real-time jumlah halaman (contoh: `Estimasi: 1.25 Halaman`) sebelum tombol Simpan ditekan.

## 2. Query Agregasi Rekapitulasi (Satuan Halaman)

Gunakan struktur query berikut untuk laporan harian, mingguan, dan bulanan:

```sql
SELECT 
    s.id AS student_id,
    s.full_name,
    COALESCE(SUM(CASE WHEN r.category = 'SABAQ' THEN r.page_count ELSE 0 END), 0) AS total_sabaq_pages,
    COALESCE(SUM(CASE WHEN r.category = 'MURAJAAH_SABAQ' THEN r.page_count ELSE 0 END), 0) AS total_murajaah_sabaq_pages,
    COALESCE(SUM(CASE WHEN r.category = 'MURAJAAH_SABQI' THEN r.page_count ELSE 0 END), 0) AS total_murajaah_sabqi_pages,
    COALESCE(SUM(CASE WHEN r.category = 'MURAJAAH_MANZIL' THEN r.page_count ELSE 0 END), 0) AS total_murajaah_manzil_pages,
    COALESCE(SUM(r.page_count), 0) AS grand_total_pages
FROM students s
LEFT JOIN tahfizh_records r 
    ON s.id = r.student_id 
    AND r.recorded_date BETWEEN :start_date AND :end_date
WHERE s.halaqah_id = :halaqah_id
GROUP BY s.id, s.full_name
ORDER BY s.full_name ASC;
```

## 3. Grafik Perkembangan Siswa (Time-Series)

- Grafik Batang Bertumpuk (Stacked Bar Chart): Menampilkan akumulasi halaman mingguan/bulanan yang dipisahkan berdasarkan warna untuk Sabaq, Murajaah Sabaq, Murajaah Sabqi, dan Murajaah Manzil.

- Grafik Garis Tren Hafalan (Cumulative Line Chart): Menampilkan pertumbuhan total_memorized_pages dari waktu ke waktu (target 604 halaman = khatam 30 Juz) beserta estimasi tanggal khatam berdasarkan rata-rata halaman Sabaq per minggu.
