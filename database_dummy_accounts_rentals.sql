-- Data dummy 10 akun dan 5 transaksi rental untuk costume_rental.
-- Password seluruh akun: 12345678
-- Email dummy menggunakan alamat acak dengan domain @email.com.
-- Seluruh alamat profil berada di Kota Palembang.
-- Impor setelah schema aplikasi dan data kostum tersedia.

SET NAMES utf8mb4;
SET @dummy_password_hash = '$2y$10$Y3okeWAhxVE0ORB/4EKJreEj/FGzmoB20pxM.yTfj3qn1LO3Q3iT6';

CREATE TEMPORARY TABLE tmp_dummy_accounts_rentals (
    seq TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address TEXT NOT NULL,
    costume_name VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL
);

INSERT INTO tmp_dummy_accounts_rentals
    (seq, username, email, full_name, phone, address, costume_name, start_date)
VALUES
    (1, 'Alya Pratama', 'alya.p.7842@email.com', 'Alya Pratama', '081200000001', 'Jl. Melati No. 1, Palembang', 'Hitori Gotoh', '2026-10-05'),
    (2, 'Bagas Saputra', 'bagas.s.2196@email.com', 'Bagas Saputra', '081200000002', 'Jl. Kenanga No. 2, Palembang', 'Jubah Survey Corps', '2026-10-12'),
    (3, 'Citra Maharani', 'citra.m.6305@email.com', 'Citra Maharani', '081200000003', 'Jl. Mawar No. 3, Palembang', 'Kanao', '2026-10-19'),
    (4, 'Dimas Nugraha', 'dimas.n.9471@email.com', 'Dimas Nugraha', '081200000004', 'Jl. Anggrek No. 4, Palembang', 'Lance Crown', '2026-10-26'),
    (5, 'Eka Putri', 'eka.p.3864@email.com', 'Eka Putri', '081200000005', 'Jl. Dahlia No. 5, Palembang', 'Lemon Irvine', '2026-11-02'),
    (6, 'Farhan Akbar', 'farhan.a.5713@email.com', 'Farhan Akbar', '081200000006', 'Jl. Flamboyan No. 6, Palembang', 'Lunox - Divine Goddess', '2026-11-09'),
    (7, 'Gita Larasati', 'gita.l.8027@email.com', 'Gita Larasati', '081200000007', 'Jl. Cempaka No. 7, Palembang', 'Mashle', '2026-11-16'),
    (8, 'Hanif Ramadhan', 'hanif.r.1438@email.com', 'Hanif Ramadhan', '081200000008', 'Jl. Teratai No. 8, Palembang', 'Mikasa Ackerman', '2026-11-23'),
    (9, 'Intan Permata', 'intan.p.6950@email.com', 'Intan Permata', '081200000009', 'Jl. Kamboja No. 9, Palembang', 'Mikasa Last Scene', '2026-11-30'),
    (10, 'Joko Santoso', 'joko.s.4286@email.com', 'Joko Santoso', '081200000010', 'Jl. Pahlawan No. 10, Palembang', 'Muichiro Tokito', '2026-12-07');

START TRANSACTION;

INSERT INTO users (username, email, password_hash)
SELECT username, email, @dummy_password_hash
FROM tmp_dummy_accounts_rentals
ON DUPLICATE KEY UPDATE
    username = VALUES(username),
    password_hash = VALUES(password_hash);

INSERT INTO customer_profiles (user_id, full_name, phone, address)
SELECT u.user_id, seed.full_name, seed.phone, seed.address
FROM tmp_dummy_accounts_rentals AS seed
INNER JOIN users AS u ON u.email = seed.email
ON DUPLICATE KEY UPDATE
    full_name = VALUES(full_name),
    phone = VALUES(phone),
    address = VALUES(address);

INSERT INTO rentals (
    user_id,
    renter_name,
    renter_email,
    renter_phone,
    renter_address,
    start_date,
    return_date,
    duration_days,
    total_price,
    status,
    created_at
)
SELECT
    u.user_id,
    cp.full_name,
    u.email,
    cp.phone,
    cp.address,
    seed.start_date,
    DATE_ADD(seed.start_date, INTERVAL 3 DAY),
    3,
    costume.price_per_3_days,
    'completed',
    CONCAT(seed.start_date, ' 10:00:00')
FROM tmp_dummy_accounts_rentals AS seed
INNER JOIN users AS u ON u.email = seed.email
INNER JOIN customer_profiles AS cp ON cp.user_id = u.user_id
INNER JOIN costumes AS costume ON costume.costume_name = seed.costume_name
WHERE seed.seq <= 5
  AND NOT EXISTS (
    SELECT 1
    FROM rentals AS existing
    WHERE existing.user_id = u.user_id
      AND existing.start_date = seed.start_date
      AND existing.return_date = DATE_ADD(seed.start_date, INTERVAL 3 DAY)
      AND existing.status = 'completed'
);

INSERT INTO rental_details (rental_id, costume_id, quantity, price, subtotal)
SELECT
    rental.rental_id,
    costume.costume_id,
    1,
    costume.price_per_3_days,
    costume.price_per_3_days
FROM tmp_dummy_accounts_rentals AS seed
INNER JOIN users AS u ON u.email = seed.email
INNER JOIN rentals AS rental
    ON rental.user_id = u.user_id
   AND rental.start_date = seed.start_date
   AND rental.return_date = DATE_ADD(seed.start_date, INTERVAL 3 DAY)
   AND rental.status = 'completed'
INNER JOIN costumes AS costume ON costume.costume_name = seed.costume_name
WHERE seed.seq <= 5
  AND NOT EXISTS (
    SELECT 1
    FROM rental_details AS existing_detail
    WHERE existing_detail.rental_id = rental.rental_id
      AND existing_detail.costume_id = costume.costume_id
);

COMMIT;

DROP TEMPORARY TABLE tmp_dummy_accounts_rentals;
