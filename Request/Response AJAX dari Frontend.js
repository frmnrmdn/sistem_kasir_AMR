// ============================================
// Contoh AJAX: Login
// ============================================
fetch("/api/auth/login.php", {
  method: "POST",
  headers: { "Content-Type": "application/json" },
  body: JSON.stringify({ username: "kasir1", password: "password123" }),
})
  .then((r) => r.json())
  .then((data) => console.log(data));

// Response sukses:
// { "status": "OK", "pesan": "Login berhasil.", "data": { "nama_lengkap": "Rina Kasir", "role": "kasir" } }

// ============================================
// Contoh AJAX: Simpan Transaksi
// ============================================
const payload = {
  total_pembayaran: 170000,
  nominal_bayar: 200000,
  kembalian: 30000,
  metode_pembayaran: "Tunai",
  catatan: "",
  detail: [
    {
      id_barang: 1,
      nama_barang: "Ikan Nemo (Clownfish)",
      harga: 85000,
      jumlah: 2,
      subtotal: 170000,
    },
  ],
};

fetch("/api/transaksi/store.php", {
  method: "POST",
  headers: { "Content-Type": "application/json" },
  body: JSON.stringify(payload),
})
  .then((r) => r.json())
  .then((data) => console.log(data));

// Response sukses:
// { "status": "OK", "pesan": "Transaksi berhasil disimpan.", "data": { "id_transaksi": "TRX-20260603-001" } }
