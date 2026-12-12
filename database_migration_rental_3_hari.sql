-- Backup database costume_rental sebelum menjalankan migration ini.
-- Migration ini hanya dijalankan satu kali pada database yang memakai skema database.sql.
-- Bukti konversi harga: kode lama menyimpan price_per_day dan mengalikan harga
-- dengan jumlah hari rental. Contoh harga lama Rp 50.000/hari menjadi Rp 150.000/3 hari.
-- Harga kostum dan snapshot harga detail dikonversi; total transaksi/payment lama dipertahankan.
ALTER TABLE costumes
  CHANGE COLUMN price_per_day price_per_3_days DECIMAL(12,2) NOT NULL;

UPDATE costumes
SET price_per_3_days = price_per_3_days * 3;

-- Simpan durasi eksplisit. Transaksi lama tetap memiliki durasi aktual dari tanggalnya.
ALTER TABLE rentals
  ADD COLUMN duration_days SMALLINT UNSIGNED NOT NULL DEFAULT 3 AFTER return_date;

UPDATE rentals
SET duration_days = DATEDIFF(return_date, start_date);

-- Sebelumnya rental_details.price menyimpan harga harian yang dipakai kalkulasi transaksi.
-- Konversikan snapshot tersebut satu kali; total transaksi lama dan payment lama dipertahankan.
UPDATE rental_details
SET price = price * 3;
