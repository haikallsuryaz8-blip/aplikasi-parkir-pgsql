-- =========================================================================
-- QUERY-QUERY KHUSUS POSTGRESQL UNTUK SISTEM PARKIR (SMK JAKARTA PUSAT 1)
-- Disediakan khusus untuk ujian / penilaian Pak Firman
-- =========================================================================

-- 1. HITUNG ESTIMASI DURASI & BIAYA SECARA REAL-TIME (Khas PostgreSQL EXTRACT(EPOCH))
-- Rumus: Selisih detik dibagi 3600 dibulatkan ke atas (CEIL), minimal 1 jam.
SELECT 
    t.kode_karcis,
    k.plat_nomor,
    k.jenis_kendaraan,
    t.waktu_masuk,
    NOW() AS waktu_sekarang,
    -- Hitung durasi jam dengan pembulatan ke atas:
    GREATEST(1, CEIL(EXTRACT(EPOCH FROM (NOW() - t.waktu_masuk)) / 3600))::INT AS durasi_jam,
    -- Hitung total biaya berdasarkan tarif per jam:
    (GREATEST(1, CEIL(EXTRACT(EPOCH FROM (NOW() - t.waktu_masuk)) / 3600)) * tr.tarif_per_jam) AS estimasi_biaya
FROM tb_transaksi t
JOIN tb_kendaraan k ON t.id_kendaraan = k.id_kendaraan
JOIN tb_tarif tr ON t.id_tarif = tr.id_tarif
WHERE t.status = 'masuk'
ORDER BY t.waktu_masuk DESC;

-- 2. QUERY CHECKOUT / KELUAR PARKIR OTOMATIS (UPDATE DENGAN LOGIKA POSTGRESQL)
UPDATE tb_transaksi
SET 
    waktu_keluar = NOW(),
    durasi_jam = GREATEST(1, CEIL(EXTRACT(EPOCH FROM (NOW() - waktu_masuk)) / 3600))::INT,
    biaya_total = GREATEST(1, CEIL(EXTRACT(EPOCH FROM (NOW() - waktu_masuk)) / 3600)) * (
        SELECT tarif_per_jam FROM tb_tarif WHERE tb_tarif.id_tarif = tb_transaksi.id_tarif
    ),
    status = 'keluar'
WHERE kode_karcis = 'PRK-CONTOH-123' AND status = 'masuk';

-- 3. TRIGGER & FUNCTION POSTGRESQL: OTOMATIS KURANGI/TAMBAH SLOT AREA PARKIR
-- Fitur andalan PostgreSQL untuk membuktikan ke guru logika level database
CREATE OR REPLACE FUNCTION trg_update_kapasitas_parkir()
RETURNS TRIGGER AS $$
BEGIN
    IF (TG_OP = 'INSERT' AND NEW.status = 'masuk') THEN
        UPDATE tb_area_parkir 
        SET terisi = terisi + 1 
        WHERE id_area = NEW.id_area;
    ELSIF (TG_OP = 'UPDATE' AND OLD.status = 'masuk' AND NEW.status = 'keluar') THEN
        UPDATE tb_area_parkir 
        SET terisi = GREATEST(0, terisi - 1) 
        WHERE id_area = NEW.id_area;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trigger_kapasitas_area ON tb_transaksi;
CREATE TRIGGER trigger_kapasitas_area
AFTER INSERT OR UPDATE ON tb_transaksi
FOR EACH ROW
EXECUTE FUNCTION trg_update_kapasitas_parkir();

-- 4. REKAP LAPORAN PENDAPATAN HARIAN / BULANAN DENGAN CTE (WITH) & DATE_TRUNC
WITH RingkasanHarian AS (
    SELECT 
        DATE_TRUNC('day', waktu_keluar) AS tanggal,
        COUNT(id_parkir) AS total_kendaraan,
        SUM(biaya_total) AS total_pendapatan
    FROM tb_transaksi
    WHERE status = 'keluar'
    GROUP BY DATE_TRUNC('day', waktu_keluar)
)
SELECT 
    TO_CHAR(tanggal, 'YYYY-MM-DD') AS tanggal_transaksi,
    total_kendaraan,
    COALESCE(total_pendapatan, 0) AS total_omset
FROM RingkasanHarian
ORDER BY tanggal DESC;
