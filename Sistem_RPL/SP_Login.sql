-- ============================================
-- SP: Login
-- Mengembalikan data user jika username valid.
-- Pengecekan password_verify() dilakukan di PHP.
-- ============================================
CREATE OR ALTER PROCEDURE sp_login
    @username   NVARCHAR(50)
AS
BEGIN
    SET NOCOUNT ON;

    SELECT
        id_user,
        username,
        password_hash,
        nama_lengkap,
        role,
        is_active
    FROM tb_user
    WHERE username   = @username
      AND is_active  = 1;
END
GO

-- SP: Update last_login setelah login sukses
CREATE OR ALTER PROCEDURE sp_update_last_login
    @id_user INT
AS
BEGIN
    SET NOCOUNT ON;
    UPDATE tb_user
    SET last_login = GETDATE()
    WHERE id_user = @id_user;
END
GO