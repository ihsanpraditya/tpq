-- Skema Database PostgreSQL untuk Sistem Tahfizh Halaqah (Sabaq, Sabqi, Manzil)

-- 1. Tabel Master Surat (1 - 114)
CREATE TABLE quran_surahs (
    id SMALLINT PRIMARY KEY, -- 1 s.d. 114
    name_arabic VARCHAR(100) NOT NULL,
    name_latin VARCHAR(100) NOT NULL,
    total_ayahs SMALLINT NOT NULL
);

-- 2. Tabel Master Pemetaan Halaman Mushaf Madinah (1 - 604) ke Rentang Ayat
-- Kunci utama untuk konversi otomatis rentang ayat -> jumlah halaman desimal
CREATE TABLE quran_page_ayahs (
    id SERIAL PRIMARY KEY,
    page_number SMALLINT NOT NULL CHECK (page_number BETWEEN 1 AND 604),
    juz_number SMALLINT NOT NULL CHECK (juz_number BETWEEN 1 AND 30),
    surah_id SMALLINT NOT NULL REFERENCES quran_surahs(id),
    start_ayah SMALLINT NOT NULL,
    end_ayah SMALLINT NOT NULL,
    ayah_count SMALLINT GENERATED ALWAYS AS (end_ayah - start_ayah + 1) STORED,
    UNIQUE (page_number, surah_id, start_ayah)
);

CREATE INDEX idx_page_ayahs_page ON quran_page_ayahs(page_number);
CREATE INDEX idx_page_ayahs_surah ON quran_page_ayahs(surah_id, start_ayah, end_ayah);

-- 3. Guru Pembimbing (Musyrif)
CREATE TABLE teachers (
    id SERIAL PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(100) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMPTZ DEFAULT NOW(),
    updated_at TIMESTAMPTZ DEFAULT NOW()
);

-- 4. Kelompok Halaqah (Ideal 7 - 10 Siswa)
CREATE TABLE halaqahs (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    teacher_id INT NOT NULL REFERENCES teachers(id),
    academic_year VARCHAR(20) NOT NULL,
    min_daily_sabaq_pages DECIMAL(4,2) DEFAULT 1.00,
    max_capacity SMALLINT DEFAULT 10,
    created_at TIMESTAMPTZ DEFAULT NOW(),
    updated_at TIMESTAMPTZ DEFAULT NOW()
);

-- 5. Siswa / Santri
CREATE TABLE students (
    id SERIAL PRIMARY KEY,
    halaqah_id INT NOT NULL REFERENCES halaqahs(id),
    nis VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(150) NOT NULL,
    current_juz SMALLINT DEFAULT 1,
    total_memorized_pages DECIMAL(6,2) DEFAULT 0.00,
    last_sabaq_surah_id SMALLINT REFERENCES quran_surahs(id),
    last_sabaq_ayah SMALLINT,
    status VARCHAR(20) DEFAULT 'ACTIVE' CHECK (status IN ('ACTIVE', 'GRADUATED', 'INACTIVE')),
    created_at TIMESTAMPTZ DEFAULT NOW(),
    updated_at TIMESTAMPTZ DEFAULT NOW()
);

CREATE INDEX idx_students_halaqah ON students(halaqah_id);

-- 6. Transaksi Setoran & Murajaah
CREATE TYPE tahfizh_category AS ENUM (
    'SABAQ',
    'MURAJAAH_SABAQ',
    'MURAJAAH_SABQI',
    'MURAJAAH_MANZIL'
);

CREATE TYPE tahfizh_grade AS ENUM (
    'MUMTAZ',
    'JAYYID_JIDDAN',
    'JAYYID',
    'MAQBUL',
    'RASIB'
);

CREATE TABLE tahfizh_records (
    id BIGSERIAL PRIMARY KEY,
    student_id INT NOT NULL REFERENCES students(id),
    teacher_id INT NOT NULL REFERENCES teachers(id),
    recorded_date DATE NOT NULL DEFAULT CURRENT_DATE,
    category tahfizh_category NOT NULL,

    -- Rentang Hafalan yang Disetor
    start_surah_id SMALLINT NOT NULL REFERENCES quran_surahs(id),
    start_ayah SMALLINT NOT NULL,
    end_surah_id SMALLINT NOT NULL REFERENCES quran_surahs(id),
    end_ayah SMALLINT NOT NULL,

    -- Hasil Kalkulasi Otomatis Sistem
    start_page SMALLINT NOT NULL,
    end_page SMALLINT NOT NULL,
    page_count DECIMAL(5,2) NOT NULL CHECK (page_count > 0),

    grade tahfizh_grade NOT NULL,
    notes TEXT,
    created_at TIMESTAMPTZ DEFAULT NOW(),
    updated_at TIMESTAMPTZ DEFAULT NOW()
);

CREATE INDEX idx_records_student_date ON tahfizh_records(student_id, recorded_date);
CREATE INDEX idx_records_date_category ON tahfizh_records(recorded_date, category);
