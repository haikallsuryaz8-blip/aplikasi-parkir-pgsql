-- =========================================================================
-- MIGRASI KOLOM LENGKAP TB_TRANSAKSI UNTUK POSTGRESQL
-- =========================================================================

DO $$ BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'enum_status_kendaraan') THEN
        CREATE TYPE enum_status_kendaraan AS ENUM ('parkir', 'menunggu_keluar', 'keluar');
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'enum_status_pembayaran') THEN
        CREATE TYPE enum_status_pembayaran AS ENUM ('belum_bayar', 'menunggu_verifikasi', 'lunas');
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'enum_metode_pembayaran') THEN
        CREATE TYPE enum_metode_pembayaran AS ENUM ('TUNAI', 'QRIS', 'KARTU_EMONEY', 'UNKNOWN');
    END IF;
END $$;

ALTER TABLE tb_transaksi 
    ADD COLUMN IF NOT EXISTS biaya_parkir NUMERIC(10,0) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS denda_tiket NUMERIC(10,0) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS uang_diterima NUMERIC(10,0) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS uang_kembalian NUMERIC(10,0) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS status_kendaraan VARCHAR(20) NOT NULL DEFAULT 'parkir',
    ADD COLUMN IF NOT EXISTS status_pembayaran VARCHAR(25) NOT NULL DEFAULT 'belum_bayar',
    ADD COLUMN IF NOT EXISTS metode_pembayaran VARCHAR(20) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS id_user_keluar INT DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS keterangan_keluar VARCHAR(150) DEFAULT NULL;

UPDATE tb_transaksi SET status_kendaraan = 'parkir', status_pembayaran = 'belum_bayar', biaya_parkir = 0 WHERE status = 'masuk';
UPDATE tb_transaksi SET status_kendaraan = 'keluar', status_pembayaran = 'lunas', biaya_parkir = biaya_total WHERE status = 'keluar';
