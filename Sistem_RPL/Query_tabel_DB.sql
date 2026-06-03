-- Drop database jika sudah ada (untuk development/reset)
IF EXISTS (SELECT name FROM sys.databases WHERE name = 'db_amr_aquarium')
BEGIN
    ALTER DATABASE db_amr_aquarium SET SINGLE_USER WITH ROLLBACK IMMEDIATE;
    DROP DATABASE db_amr_aquarium;
END
GO

CREATE DATABASE db_amr_aquarium
    COLLATE Latin1_General_CI_AS;  -- Case-insensitive, Accent-sensitive
GO

USE db_amr_aquarium;
GO

-- ============================================
-- TABEL 1: tb_user
-- Menyimpan data login Admin/Kasir
-- ============================================
CREATE TABLE tb_user (
    id_user         INT             NOT NULL IDENTITY(1,1),
    username        NVARCHAR(50)    NOT NULL,
    password_hash   NVARCHAR(255)   NOT NULL,   -- bcrypt hash
    nama_lengkap    NVARCHAR(100)   NOT NULL,
    role            NVARCHAR(20)    NOT NULL DEFAULT 'kasir',  -- 'admin' | 'kasir'
    is_active       BIT             NOT NULL DEFAULT 1,
    created_at      DATETIME        NOT NULL DEFAULT GETDATE(),
    last_login      DATETIME        NULL,

    CONSTRAINT PK_tb_user           PRIMARY KEY (id_user),
    CONSTRAINT UQ_tb_user_username  UNIQUE      (username),
    CONSTRAINT CK_tb_user_role      CHECK       (role IN ('admin', 'kasir'))
);
GO

-- ============================================
-- TABEL 2: tb_barang
-- Master data produk (ikan hias & aksesoris)
-- ============================================
CREATE TABLE tb_barang (
    id_barang       INT             NOT NULL IDENTITY(1,1),
    kode_barang     NVARCHAR(20)    NOT NULL,   -- Contoh: BRG-001
    nama_barang     NVARCHAR(100)   NOT NULL,
    kategori        NVARCHAR(50)    NOT NULL DEFAULT 'Ikan Hias', -- 'Ikan Hias' | 'Aksesoris'
    harga_jual      INT             NOT NULL DEFAULT 0,
    stok            INT             NOT NULL DEFAULT 0,
    satuan          NVARCHAR(20)    NOT NULL DEFAULT 'ekor',      -- 'ekor' | 'pcs' | 'pack'
    is_active       BIT             NOT NULL DEFAULT 1,
    created_at      DATETIME        NOT NULL DEFAULT GETDATE(),
    updated_at      DATETIME        NOT NULL DEFAULT GETDATE(),

    CONSTRAINT PK_tb_barang             PRIMARY KEY (id_barang),
    CONSTRAINT UQ_tb_barang_kode        UNIQUE      (kode_barang),
    CONSTRAINT CK_tb_barang_harga       CHECK       (harga_jual >= 0),
    CONSTRAINT CK_tb_barang_stok        CHECK       (stok >= 0),
    CONSTRAINT CK_tb_barang_kategori    CHECK       (kategori IN ('Ikan Hias', 'Aksesoris'))
);
GO

-- ============================================
-- TABEL 3: tb_transaksi
-- Ringkasan/header setiap nota transaksi
-- ============================================
CREATE TABLE tb_transaksi (
    id_transaksi        NVARCHAR(25)    NOT NULL,   -- Format: TRX-YYYYMMDD-001
    id_user             INT             NOT NULL,   -- FK ke tb_user (kasir yang melayani)
    tanggal_transaksi   DATETIME        NOT NULL DEFAULT GETDATE(),
    total_pembayaran    INT             NOT NULL DEFAULT 0,
    nominal_bayar       INT             NOT NULL DEFAULT 0,
    kembalian           INT             NOT NULL DEFAULT 0,
    metode_pembayaran   NVARCHAR(20)    NOT NULL DEFAULT 'Tunai',  -- 'Tunai' | 'Transfer' | 'QRIS'
    status              NVARCHAR(20)    NOT NULL DEFAULT 'Selesai', -- 'Selesai' | 'Batal'
    catatan             NVARCHAR(255)   NULL,
    created_at          DATETIME        NOT NULL DEFAULT GETDATE(),

    CONSTRAINT PK_tb_transaksi              PRIMARY KEY (id_transaksi),
    CONSTRAINT FK_transaksi_user            FOREIGN KEY (id_user)
                                            REFERENCES tb_user(id_user),
    CONSTRAINT CK_transaksi_total           CHECK (total_pembayaran >= 0),
    CONSTRAINT CK_transaksi_bayar           CHECK (nominal_bayar >= 0),
    CONSTRAINT CK_transaksi_kembalian       CHECK (kembalian >= 0),
    CONSTRAINT CK_transaksi_metode          CHECK (metode_pembayaran IN ('Tunai', 'Transfer', 'QRIS')),
    CONSTRAINT CK_transaksi_status          CHECK (status IN ('Selesai', 'Batal'))
);
GO

-- ============================================
-- TABEL 4: tb_detail_transaksi
-- Rincian item barang per nota transaksi
-- ============================================
CREATE TABLE tb_detail_transaksi (
    id_detail               INT             NOT NULL IDENTITY(1,1),
    id_transaksi            NVARCHAR(25)    NOT NULL,   -- FK ke tb_transaksi
    id_barang               INT             NOT NULL,   -- FK ke tb_barang
    nama_barang_snapshot    NVARCHAR(100)   NOT NULL,   -- Snapshot nama saat transaksi
    harga_saat_transaksi    INT             NOT NULL,   -- Snapshot harga saat transaksi
    jumlah                  INT             NOT NULL,
    subtotal                INT             NOT NULL,

    CONSTRAINT PK_tb_detail_transaksi   PRIMARY KEY (id_detail),
    CONSTRAINT FK_detail_transaksi      FOREIGN KEY (id_transaksi)
                                        REFERENCES tb_transaksi(id_transaksi)
                                        ON DELETE CASCADE,  -- Hapus detail jika header dihapus
    CONSTRAINT FK_detail_barang         FOREIGN KEY (id_barang)
                                        REFERENCES tb_barang(id_barang),
    CONSTRAINT CK_detail_jumlah         CHECK (jumlah > 0),
    CONSTRAINT CK_detail_subtotal       CHECK (subtotal >= 0),
    CONSTRAINT CK_detail_harga          CHECK (harga_saat_transaksi >= 0)
);
GO

-- ============================================
-- INDEX: Optimasi query yang sering digunakan
-- ============================================

-- Index pencarian barang berdasarkan nama (untuk fitur search real-time)
CREATE NONCLUSTERED INDEX IX_tb_barang_nama
    ON tb_barang (nama_barang)
    INCLUDE (kode_barang, harga_jual, stok, satuan, is_active);
GO

-- Index pencarian barang berdasarkan kategori
CREATE NONCLUSTERED INDEX IX_tb_barang_kategori
    ON tb_barang (kategori, is_active)
    INCLUDE (nama_barang, harga_jual, stok);
GO

-- Index transaksi berdasarkan tanggal (untuk laporan harian/bulanan)
CREATE NONCLUSTERED INDEX IX_tb_transaksi_tanggal
    ON tb_transaksi (tanggal_transaksi)
    INCLUDE (id_user, total_pembayaran, metode_pembayaran, status);
GO

-- Index transaksi berdasarkan user
CREATE NONCLUSTERED INDEX IX_tb_transaksi_user
    ON tb_transaksi (id_user, tanggal_transaksi);
GO

-- Index detail transaksi berdasarkan id_transaksi
CREATE NONCLUSTERED INDEX IX_tb_detail_id_transaksi
    ON tb_detail_transaksi (id_transaksi)
    INCLUDE (id_barang, jumlah, subtotal);
GO

-- Index detail transaksi berdasarkan id_barang (untuk laporan barang terlaris)
CREATE NONCLUSTERED INDEX IX_tb_detail_id_barang
    ON tb_detail_transaksi (id_barang)
    INCLUDE (jumlah, subtotal, id_transaksi);
GO

-- Index login username
CREATE NONCLUSTERED INDEX IX_tb_user_username
    ON tb_user (username, is_active);
GO



-- ============================================
-- INSERT: Data Dummy
-- ============================================

-- Password untuk semua user: "password123"
-- Hash menggunakan bcrypt (generate dari PHP: password_hash('password123', PASSWORD_BCRYPT))
-- Hash dummy di bawah valid untuk testing

INSERT INTO tb_user (username, password_hash, nama_lengkap, role, is_active)
VALUES
    ('admin',   '$2y$12$eHdlsGPOyj0k6BRSBiAiMO5L1VH4e98qnYb1pSVpGLhQEj0X2PSRC', 'Ahmad Maulana R.', 'admin',  1),
    ('kasir1',  '$2y$12$eHdlsGPOyj0k6BRSBiAiMO5L1VH4e98qnYb1pSVpGLhQEj0X2PSRC', 'Rina Kasir',       'kasir',  1);
GO

INSERT INTO tb_barang (kode_barang, nama_barang, kategori, harga_jual, stok, satuan)
VALUES
    ('BRG-001', 'Ikan Nemo (Clownfish)',        'Ikan Hias',    85000,  20,  'ekor'),
    ('BRG-002', 'Ikan Koi Jumbo',               'Ikan Hias',    250000, 15,  'ekor'),
    ('BRG-003', 'Ikan Cupang Halfmoon',         'Ikan Hias',    50000,  30,  'ekor'),
    ('BRG-004', 'Ikan Arwana Silver',           'Ikan Hias',    750000, 5,   'ekor'),
    ('BRG-005', 'Ikan Guppy Fancy',             'Ikan Hias',    15000,  50,  'ekor'),
    ('BRG-006', 'Ikan Louhan Cencu',            'Ikan Hias',    350000, 8,   'ekor'),
    ('BRG-007', 'Filter Akuarium Canister',     'Aksesoris',    320000, 10,  'pcs'),
    ('BRG-008', 'Pompa Udara Aqua 9900',        'Aksesoris',    45000,  25,  'pcs'),
    ('BRG-009', 'Pakan Hikari Cichlid Gold',    'Aksesoris',    65000,  40,  'pack'),
    ('BRG-010', 'Lampu LED Aquarium 30cm',      'Aksesoris',    120000, 18,  'pcs'),
    ('BRG-011', 'Substrat Pasir Malang 5kg',    'Aksesoris',    35000,  30,  'pack'),
    ('BRG-012', 'Heater Aquarium 100W',         'Aksesoris',    85000,  12,  'pcs');
GO

select * from tb_barang;