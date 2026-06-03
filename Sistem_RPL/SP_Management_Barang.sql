-- ============================================
-- SP: Tambah Barang
-- ============================================
CREATE OR ALTER PROCEDURE sp_tambah_barang
    @kode_barang    NVARCHAR(20),
    @nama_barang    NVARCHAR(100),
    @kategori       NVARCHAR(50),
    @harga_jual     INT,
    @stok           INT,
    @satuan         NVARCHAR(20)
AS
BEGIN
    SET NOCOUNT ON;

    BEGIN TRY
        -- Cek duplikasi kode barang
        IF EXISTS (SELECT 1 FROM tb_barang WHERE kode_barang = @kode_barang)
        BEGIN
            SELECT 'ERROR' AS status, 'Kode barang sudah digunakan.' AS pesan;
            RETURN;
        END

        INSERT INTO tb_barang (kode_barang, nama_barang, kategori, harga_jual, stok, satuan)
        VALUES (@kode_barang, @nama_barang, @kategori, @harga_jual, @stok, @satuan);

        SELECT 'OK' AS status, 'Barang berhasil ditambahkan.' AS pesan, SCOPE_IDENTITY() AS id_baru;
    END TRY
    BEGIN CATCH
        SELECT 'ERROR' AS status, ERROR_MESSAGE() AS pesan;
    END CATCH
END
GO

-- ============================================
-- SP: Edit Barang
-- ============================================
CREATE OR ALTER PROCEDURE sp_edit_barang
    @id_barang      INT,
    @nama_barang    NVARCHAR(100),
    @kategori       NVARCHAR(50),
    @harga_jual     INT,
    @stok           INT,
    @satuan         NVARCHAR(20)
AS
BEGIN
    SET NOCOUNT ON;

    BEGIN TRY
        IF NOT EXISTS (SELECT 1 FROM tb_barang WHERE id_barang = @id_barang AND is_active = 1)
        BEGIN
            SELECT 'ERROR' AS status, 'Barang tidak ditemukan.' AS pesan;
            RETURN;
        END

        UPDATE tb_barang
        SET nama_barang = @nama_barang,
            kategori    = @kategori,
            harga_jual  = @harga_jual,
            stok        = @stok,
            satuan      = @satuan,
            updated_at  = GETDATE()
        WHERE id_barang = @id_barang;

        SELECT 'OK' AS status, 'Barang berhasil diperbarui.' AS pesan;
    END TRY
    BEGIN CATCH
        SELECT 'ERROR' AS status, ERROR_MESSAGE() AS pesan;
    END CATCH
END
GO

-- ============================================
-- SP: Hapus Barang (Soft Delete)
-- ============================================
CREATE OR ALTER PROCEDURE sp_hapus_barang
    @id_barang INT
AS
BEGIN
    SET NOCOUNT ON;

    BEGIN TRY
        -- Cek apakah barang pernah digunakan di transaksi (jangan hard delete)
        IF EXISTS (SELECT 1 FROM tb_detail_transaksi WHERE id_barang = @id_barang)
        BEGIN
            -- Soft delete: nonaktifkan saja agar data histori transaksi tetap aman
            UPDATE tb_barang SET is_active = 0, updated_at = GETDATE()
            WHERE id_barang = @id_barang;

            SELECT 'OK' AS status, 'Barang dinonaktifkan (pernah digunakan dalam transaksi).' AS pesan;
        END
        ELSE
        BEGIN
            -- Hard delete jika belum pernah digunakan
            DELETE FROM tb_barang WHERE id_barang = @id_barang;
            SELECT 'OK' AS status, 'Barang berhasil dihapus permanen.' AS pesan;
        END
    END TRY
    BEGIN CATCH
        SELECT 'ERROR' AS status, ERROR_MESSAGE() AS pesan;
    END CATCH
END
GO