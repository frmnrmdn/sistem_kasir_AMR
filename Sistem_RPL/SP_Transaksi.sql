-- ============================================
-- SP: Generate ID Transaksi Otomatis
-- Format: TRX-YYYYMMDD-001
-- ============================================
CREATE OR ALTER PROCEDURE sp_generate_id_transaksi
    @id_transaksi_baru NVARCHAR(25) OUTPUT
AS
BEGIN
    SET NOCOUNT ON;

    DECLARE @tanggal_str    NVARCHAR(8)  = CONVERT(NVARCHAR(8), GETDATE(), 112); -- YYYYMMDD
    DECLARE @prefix         NVARCHAR(15) = 'TRX-' + @tanggal_str + '-';
    DECLARE @urutan_max     INT;
    DECLARE @urutan_str     NVARCHAR(3);

    -- Cari nomor urut terakhir untuk hari ini
    SELECT @urutan_max = MAX(
        CAST(RIGHT(id_transaksi, 3) AS INT)
    )
    FROM tb_transaksi
    WHERE id_transaksi LIKE @prefix + '%';

    -- Jika belum ada transaksi hari ini, mulai dari 1
    SET @urutan_max = ISNULL(@urutan_max, 0) + 1;

    -- Format 3 digit dengan leading zero: 001, 002, dst.
    SET @urutan_str = RIGHT('000' + CAST(@urutan_max AS NVARCHAR(3)), 3);

    SET @id_transaksi_baru = @prefix + @urutan_str;
END
GO

-- ============================================
-- SP: Simpan Transaksi (dengan pengurangan stok)
-- Menerima data header + detail dalam 1 SP
-- ============================================
CREATE OR ALTER PROCEDURE sp_simpan_transaksi
    @id_user            INT,
    @total_pembayaran   INT,
    @nominal_bayar      INT,
    @kembalian          INT,
    @metode_pembayaran  NVARCHAR(20),
    @catatan            NVARCHAR(255),
    -- Detail transaksi dikirim sebagai JSON dari PHP
    -- Format: [{"id_barang":1,"nama":"Ikan Nemo","harga":85000,"jumlah":2,"subtotal":170000}]
    @detail_json        NVARCHAR(MAX),
    @id_transaksi_out   NVARCHAR(25) OUTPUT
AS
BEGIN
    SET NOCOUNT ON;

    BEGIN TRY
        BEGIN TRANSACTION;

        -- 1. Generate ID Transaksi
        EXEC sp_generate_id_transaksi @id_transaksi_baru = @id_transaksi_out OUTPUT;

        -- 2. Validasi stok sebelum menyimpan
        IF EXISTS (
            SELECT 1
            FROM OPENJSON(@detail_json)
            WITH (
                id_barang   INT             '$.id_barang',
                jumlah      INT             '$.jumlah'
            ) AS d
            JOIN tb_barang b ON b.id_barang = d.id_barang
            WHERE b.stok < d.jumlah OR b.is_active = 0
        )
        BEGIN
            ROLLBACK TRANSACTION;
            SELECT 'ERROR' AS status, 'Stok tidak mencukupi atau barang tidak aktif.' AS pesan;
            RETURN;
        END

        -- 3. Insert header transaksi
        INSERT INTO tb_transaksi (
            id_transaksi, id_user, total_pembayaran,
            nominal_bayar, kembalian, metode_pembayaran, catatan
        )
        VALUES (
            @id_transaksi_out, @id_user, @total_pembayaran,
            @nominal_bayar, @kembalian, @metode_pembayaran, @catatan
        );

        -- 4. Insert detail transaksi (parse dari JSON)
        INSERT INTO tb_detail_transaksi (
            id_transaksi, id_barang, nama_barang_snapshot,
            harga_saat_transaksi, jumlah, subtotal
        )
        SELECT
            @id_transaksi_out,
            d.id_barang,
            d.nama_barang,
            d.harga,
            d.jumlah,
            d.subtotal
        FROM OPENJSON(@detail_json)
        WITH (
            id_barang   INT             '$.id_barang',
            nama_barang NVARCHAR(100)   '$.nama_barang',
            harga       INT             '$.harga',
            jumlah      INT             '$.jumlah',
            subtotal    INT             '$.subtotal'
        ) AS d;

        -- 5. Kurangi stok otomatis
        UPDATE b
        SET b.stok = b.stok - d.jumlah,
            b.updated_at = GETDATE()
        FROM tb_barang b
        JOIN (
            SELECT id_barang, SUM(jumlah) AS jumlah
            FROM tb_detail_transaksi
            WHERE id_transaksi = @id_transaksi_out
            GROUP BY id_barang
        ) AS d ON b.id_barang = d.id_barang;

        COMMIT TRANSACTION;

        SELECT 'OK' AS status, 'Transaksi berhasil disimpan.' AS pesan, @id_transaksi_out AS id_transaksi;

    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
        SELECT 'ERROR' AS status, ERROR_MESSAGE() AS pesan;
    END CATCH
END
GO