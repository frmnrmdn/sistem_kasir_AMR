-- ============================================
-- VIEW 1: Ringkasan Transaksi
-- ============================================
CREATE OR ALTER VIEW vw_ringkasan_transaksi AS
SELECT
    t.id_transaksi,
    t.tanggal_transaksi,
    u.nama_lengkap              AS nama_kasir,
    u.role                      AS role_kasir,
    t.total_pembayaran,
    t.nominal_bayar,
    t.kembalian,
    t.metode_pembayaran,
    t.status,
    COUNT(d.id_detail)          AS jumlah_item,
    SUM(d.jumlah)               AS total_qty
FROM tb_transaksi t
JOIN tb_user u              ON u.id_user     = t.id_user
LEFT JOIN tb_detail_transaksi d ON d.id_transaksi = t.id_transaksi
GROUP BY
    t.id_transaksi, t.tanggal_transaksi, u.nama_lengkap,
    u.role, t.total_pembayaran, t.nominal_bayar,
    t.kembalian, t.metode_pembayaran, t.status;
GO

-- ============================================
-- VIEW 2: Laporan Penjualan Per Barang
-- ============================================
CREATE OR ALTER VIEW vw_laporan_penjualan_barang AS
SELECT
    b.id_barang,
    b.kode_barang,
    b.nama_barang,
    b.kategori,
    b.harga_jual            AS harga_jual_saat_ini,
    b.stok                  AS stok_tersisa,
    ISNULL(SUM(d.jumlah), 0)    AS total_terjual,
    ISNULL(SUM(d.subtotal), 0)  AS total_pendapatan
FROM tb_barang b
LEFT JOIN tb_detail_transaksi d ON d.id_barang = b.id_barang
LEFT JOIN tb_transaksi t        ON t.id_transaksi = d.id_transaksi
                                AND t.status = 'Selesai'
GROUP BY
    b.id_barang, b.kode_barang, b.nama_barang,
    b.kategori, b.harga_jual, b.stok;
GO