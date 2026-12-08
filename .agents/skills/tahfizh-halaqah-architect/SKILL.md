---
name: tahfizh-halaqah-architect
description: Merancang dan membangun sistem manajemen program Tahfizh Al-Qur'an berbasis kelompok halaqah (7-10 siswa) dengan metode Sabaq, Sabqi, dan Manzil, konversi otomatis rentang ayat ke satuan halaman mushaf (604 halaman), serta laporan rekapitulasi harian, mingguan, dan bulanan. Gunakan skill ini saat membuat skema database, backend API, kalkulator halaman Al-Qur'an, maupun antarmuka input guru pembimbing.
---

# Tahfizh Halaqah System Architect

Skill ini memandu pengembangan aplikasi pencatatan setoran hafalan dan murajaah Al-Qur'an untuk halaqah tahfizh dengan aturan bisnis ketat terkait konversi halaman mushaf standar Madinah (604 halaman / 30 Juz).

## Prinsip & Aturan Bisnis Utama

1. **Struktur Halaqah & Kapasitas:**
   - Setiap kelompok halaqah dibimbing oleh 1 guru pembimbing (*musyrif/muhaffizh*).
   - Kapasitas ideal per kelompok adalah **7–10 siswa** (terapkan validasi lunak/peringatan jika melebihi 10 siswa agar kualitas setoran terjaga).
   - Standar minimum penyetoran hafalan baru (`SABAQ`) adalah **1.00 halaman** per sesi.

2. **Empat Kategori Pencatatan Wajib:**
   - `SABAQ`: Setoran hafalan baru hari ini.
   - `MURAJAAH_SABAQ`: Pengulangan hafalan baru yang disetor hari ini atau kemarin.
   - `MURAJAAH_SABQI`: Pengulangan hafalan baru dalam rentang 1–5 halaman atau 1 juz terakhir sebelum posisi Sabaq saat ini.
   - `MURAJAAH_MANZIL`: Pengulangan hafalan lama (di luar jangkauan Sabqi) secara bergilir per juz/setengah juz.

3. **Satuan Standar Halaman (Bukan Jumlah Ayat):**
   - Seluruh tampilan rekapitulasi (harian, mingguan, bulanan, dan grafik tren) **wajib menggunakan satuan halaman** (`DECIMAL(5,2)`).
   - Sistem harus menangani variasi kepadatan ayat per halaman mushaf:
     - 1 ayat = 1 halaman penuh (contoh: QS. Al-Baqarah: 282 pada halaman 48 = `1.00` halaman).
     - Beberapa surat utuh = 1 halaman (contoh: QS. Al-Ikhlas, Al-Falaq, An-Nas pada halaman 604 = `1.00` halaman; jika hanya Al-Ikhlas = `4/15` = `0.27` halaman).
     - Puluhan ayat = 1 halaman (contoh: QS. An-Naba: 1–30 pada halaman 582 = `1.00` halaman).

4. **Logika Penilaian & Akumulasi:**
   - Status kelulusan (`grade`): `MUMTAZ`, `JAYYID_JIDDAN`, `JAYYID`, `MAQBUL`, dan `RASIB` (nilai di bawah batas minimal).
   - Jika `grade == 'RASIB'`, transaksi tetap dicatat dalam log rekap harian sebagai aktivitas siswa, namun **tidak menambah** kolom `total_memorized_pages` pada profil siswa.

## Alur Eksekusi Pengembangan

Saat diminta membangun fitur atau komponen sistem ini, ikuti urutan referensi berikut:

1. **Database & Seeding Master Mushaf:**
   - Baca [references/database-schema.sql](references/database-schema.sql) untuk struktur tabel relasional (`teachers`, `halaqahs`, `students`, `quran_page_ayahs`, `tahfizh_records`).
   - Pastikan tabel `quran_page_ayahs` terisi lengkap 604 halaman mushaf sebelum menguji fitur transaksi.

2. **Implementasi Kalkulator Halaman Otomatis:**
   - Baca [references/page-calculation-logic.md](references/page-calculation-logic.md) untuk algoritma perhitungan proporsional lintas halaman dan edge cases (lintas surat, lintas juz, setoran parsial).

3. **Antarmuka Guru & Rekapitulasi:**
   - Baca [references/ui-ux-specs.md](references/ui-ux-specs.md) untuk membangun *Single-Screen Halaqah Dashboard* (optimasi input cepat untuk 7–10 siswa) serta query agregasi laporan harian, mingguan, dan bulanan.

4. **Stack Implementasi (CI4 + SvelteKit):**
   - Baca [references/ci4-sveltekit-stack.md](references/ci4-sveltekit-stack.md) untuk konvensi endpoint API CodeIgniter 4, validasi payload, serta pola komponen reaktif SvelteKit.
