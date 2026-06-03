-- ============================================
-- SP: Laporan Harian
-- ============================================
CREATE OR ALTER PROCEDURE sp_laporan_harian
    @tanggal DATE
AS
BEGIN
    SET NOCOUNT ON;

    -- Ringkasan harian
    SELECT
        COUNT(t.id_transaksi)                   AS total_transaksi,
        ISNULL(SUM(t.total_pembayaran), 0)       AS total_omset,
        ISNULL(SUM(CASE WHEN t.metode_pembayaran = 'Tunai'    THEN t.total_pembayaran ELSE 0 END), 0) AS omset_tunai,
        ISNULL(SUM(CASE WHEN t.metode_pembayaran = 'Transfer' THEN t.total_pembayaran ELSE 0 END), 0) AS omset_transfer,
        ISNULL(SUM(CASE WHEN t.metode_pembayaran = 'QRIS'     THEN t.total_pembayaran ELSE 0 END), 0) AS omset_qris
    FROM tb_transaksi t
    WHERE CAST(t.tanggal_transaksi AS DATE) = @tanggal
      AND t.status = 'Selesai';

    -- Detail riwayat transaksi hari ini
    SELECT
        t.id_transaksi,
        t.tanggal_transaksi,
        u.nama_lengkap          AS kasir,
        t.total_pembayaran,
        t.metode_pembayaran
    FROM tb_transaksi t
    JOIN tb_user u ON u.id_user = t.id_user
    WHERE CAST(t.tanggal_transaksi AS DATE) = @tanggal
      AND t.status = 'Selesai'
    ORDER BY t.tanggal_transaksi DESC;
END
GO

-- ============================================
-- SP: Laporan Bulanan
-- ============================================
CREATE OR ALTER PROCEDURE sp_laporan_bulanan
    @tahun  INT,
    @bulan  INT
AS
BEGIN
    SET NOCOUNT ON;

    -- Ringkasan bulanan
    SELECT
        COUNT(t.id_transaksi)               AS total_transaksi,
        ISNULL(SUM(t.total_pembayaran), 0)  AS total_omset,
        ISNULL(AVG(t.total_pembayaran), 0)  AS rata_rata_per_transaksi,
        MIN(t.tanggal_transaksi)            AS tanggal_pertama,
        MAX(t.tanggal_transaksi)            AS tanggal_terakhir
    FROM tb_transaksi t
    WHERE YEAR(t.tanggal_transaksi)  = @tahun
      AND MONTH(t.tanggal_transaksi) = @bulan
      AND t.status = 'Selesai';

    -- Omset per hari dalam bulan
    SELECT
        CAST(t.tanggal_transaksi AS DATE)   AS tanggal,
        COUNT(t.id_transaksi)               AS jumlah_transaksi,
        SUM(t.total_pembayaran)             AS omset_harian
    FROM tb_transaksi t
    WHERE YEAR(t.tanggal_transaksi)  = @tahun
      AND MONTH(t.tanggal_transaksi) = @bulan
      AND t.status = 'Selesai'
    GROUP BY CAST(t.tanggal_transaksi AS DATE)
    ORDER BY tanggal ASC;

    -- Top 5 barang terlaris bulan ini
    SELECT TOP 5
        b.nama_barang,
        b.kategori,
        SUM(d.jumlah)       AS total_terjual,
        SUM(d.subtotal)     AS total_pendapatan
    FROM tb_detail_transaksi d
    JOIN tb_barang b           ON b.id_barang    = d.id_barang
    JOIN tb_transaksi t        ON t.id_transaksi = d.id_transaksi
    WHERE YEAR(t.tanggal_transaksi)  = @tahun
      AND MONTH(t.tanggal_transaksi) = @bulan
      AND t.status = 'Selesai'
    GROUP BY b.nama_barang, b.kategori
    ORDER BY total_terjual DESC;
END
GO