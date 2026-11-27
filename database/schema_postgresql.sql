-- =========================================================================
-- DATABASE SCHEMA POSTGRESQL - APLIKASI PARKIR (SMK JAKARTA PUSAT 1)
-- Menggunakan Sintaks Resmi PostgreSQL 15/16/17/18
-- =========================================================================

-- Buat Database (Jalankan terpisah jika belum ada di pgAdmin/psql):
-- CREATE DATABASE db_parkir;

-- 1. ENUM TYPES (Khas PostgreSQL)
DO $$ BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'enum_role') THEN
        CREATE TYPE enum_role AS ENUM ('admin', 'petugas', 'owner');
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'enum_jenis_kendaraan') THEN
        CREATE TYPE enum_jenis_kendaraan AS ENUM ('motor', 'mobil', 'lainnya');
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'enum_status_transaksi') THEN
        CREATE TYPE enum_status_transaksi AS ENUM ('masuk', 'keluar');
    END IF;
END $$;

-- 2. TABEL USER (Admin, Petugas, Owner)
CREATE TABLE IF NOT EXISTS tb_user (
    id_user SERIAL PRIMARY KEY,
    nama_lengkap VARCHAR(50) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(100) NOT NULL,
    role enum_role NOT NULL DEFAULT 'petugas',
    status_aktif SMALLINT NOT NULL DEFAULT 1
);

-- 3. TABEL TARIF PARKIR
CREATE TABLE IF NOT EXISTS tb_tarif (
    id_tarif SERIAL PRIMARY KEY,
    jenis_kendaraan enum_jenis_kendaraan NOT NULL,
    tarif_per_jam NUMERIC(10,0) NOT NULL,
    tarif_maksimal_24jam NUMERIC(10,0) DEFAULT 0,
    denda_karcis_hilang NUMERIC(10,0) DEFAULT 25000
);

-- 4. TABEL AREA PARKIR
CREATE TABLE IF NOT EXISTS tb_area_parkir (
    id_area SERIAL PRIMARY KEY,
    nama_area VARCHAR(50) NOT NULL,
    kapasitas INT NOT NULL,
    terisi INT NOT NULL DEFAULT 0
);

-- 5. TABEL KENDARAAN
CREATE TABLE IF NOT EXISTS tb_kendaraan (
    id_kendaraan SERIAL PRIMARY KEY,
    plat_nomor VARCHAR(15) NOT NULL,
    jenis_kendaraan VARCHAR(20) NOT NULL,
    warna VARCHAR(20) DEFAULT NULL,
    pemilik VARCHAR(100) DEFAULT NULL,
    id_user INT DEFAULT NULL,
    CONSTRAINT fk_kendaraan_user FOREIGN KEY (id_user) REFERENCES tb_user(id_user) ON DELETE SET NULL ON UPDATE CASCADE
);

-- 6. TABEL TRANSAKSI PARKIR
CREATE TABLE IF NOT EXISTS tb_transaksi (
    id_parkir SERIAL PRIMARY KEY,
    kode_karcis VARCHAR(30) NOT NULL UNIQUE,
    id_kendaraan INT NOT NULL,
    waktu_masuk TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
    waktu_keluar TIMESTAMP WITHOUT TIME ZONE DEFAULT NULL,
    id_tarif INT NOT NULL,
    durasi_jam INT DEFAULT 0,
    biaya_total NUMERIC(10,0) DEFAULT 0,
    status enum_status_transaksi NOT NULL DEFAULT 'masuk',
    id_user INT NOT NULL,
    id_area INT NOT NULL,
    CONSTRAINT fk_trx_kendaraan FOREIGN KEY (id_kendaraan) REFERENCES tb_kendaraan(id_kendaraan) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_trx_tarif FOREIGN KEY (id_tarif) REFERENCES tb_tarif(id_tarif) ON UPDATE CASCADE,
    CONSTRAINT fk_trx_user FOREIGN KEY (id_user) REFERENCES tb_user(id_user) ON UPDATE CASCADE,
    CONSTRAINT fk_trx_area FOREIGN KEY (id_area) REFERENCES tb_area_parkir(id_area) ON UPDATE CASCADE
);

-- 7. TABEL LOG AKTIFITAS
CREATE TABLE IF NOT EXISTS tb_log_aktifitas (
    id_log SERIAL PRIMARY KEY,
    id_user INT DEFAULT NULL,
    aktivitas VARCHAR(255) NOT NULL,
    waktu_aktivitas TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
    CONSTRAINT fk_log_user FOREIGN KEY (id_user) REFERENCES tb_user(id_user) ON DELETE SET NULL ON UPDATE CASCADE
);

-- =========================================================================
-- SEED DATA AWAL (Idempotent pakai ON CONFLICT khas PostgreSQL)
-- =========================================================================

-- Seed User: admin / admin123, petugas / petugas123, owner / owner123
INSERT INTO tb_user (id_user, nama_lengkap, username, password, role, status_aktif) VALUES
(1, 'Administrator Parkir', 'admin', '$2y$10$wBsk9G9wTq4O0Hovl135u.9877b0l3QW312a/B4R1d9Zz1eWzUee6', 'admin', 1),
(2, 'Petugas Parkir 01', 'petugas', '$2y$10$wBsk9G9wTq4O0Hovl135u.9877b0l3QW312a/B4R1d9Zz1eWzUee6', 'petugas', 1),
(3, 'Kepala Pengelola / Owner', 'owner', '$2y$10$wBsk9G9wTq4O0Hovl135u.9877b0l3QW312a/B4R1d9Zz1eWzUee6', 'owner', 1)
ON CONFLICT (id_user) DO UPDATE SET nama_lengkap = EXCLUDED.nama_lengkap;

SELECT setval('tb_user_id_user_seq', COALESCE((SELECT MAX(id_user) FROM tb_user), 1));

-- Seed Tarif Standar
INSERT INTO tb_tarif (id_tarif, jenis_kendaraan, tarif_per_jam, tarif_maksimal_24jam, denda_karcis_hilang) VALUES
(1, 'motor', 2000, 20000, 25000),
(2, 'mobil', 5000, 50000, 50000),
(3, 'lainnya', 10000, 100000, 50000)
ON CONFLICT (id_tarif) DO UPDATE SET tarif_per_jam = EXCLUDED.tarif_per_jam;

SELECT setval('tb_tarif_id_tarif_seq', COALESCE((SELECT MAX(id_tarif) FROM tb_tarif), 1));

-- Seed Area Parkir
INSERT INTO tb_area_parkir (id_area, nama_area, kapasitas, terisi) VALUES
(1, 'Area A - Motor Depan', 50, 0),
(2, 'Area B - Mobil Gedung Utama', 30, 0),
(3, 'Area C - Khusus VIP / Truk', 10, 0)
ON CONFLICT (id_area) DO UPDATE SET kapasitas = EXCLUDED.kapasitas;

SELECT setval('tb_area_parkir_id_area_seq', COALESCE((SELECT MAX(id_area) FROM tb_area_parkir), 1));
