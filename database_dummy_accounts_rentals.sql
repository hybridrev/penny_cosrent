-- Data dummy 10 akun dan 10 transaksi rental untuk costume_rental.
-- Password seluruh akun: 12345678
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
    (1, 'Alya Pratama', 'dummy01@pennycosrent.test', 'Alya Pratama', '081200000001', 'Jl. Melati No. 1, Bandung', 'Hitori Gotoh', '2026-10-05'),
    (2, 'Bagas Saputra', 'dummy02@pennycosrent.test', 'Bagas Saputra', '081200000002', 'Jl. Kenanga No. 2, Jakarta', 'Jubah Survey Corps', '2026-10-12'),
    (3, 'Citra Maharani', 'dummy03@pennycosrent.test', 'Citra Maharani', '081200000003', 'Jl. Mawar No. 3, Bogor', 'Kanao', '2026-10-19'),
    (4, 'Dimas Nugraha', 'dummy04@pennycosrent.test', 'Dimas Nugraha', '081200000004', 'Jl. Anggrek No. 4, Depok', 'Lance Crown', '2026-10-26'),
    (5, 'Eka Putri', 'dummy05@pennycosrent.test', 'Eka Putri', '081200000005', 'Jl. Dahlia No. 5, Bekasi', 'Lemon Irvine', '2026-11-02'),
    (6, 'Farhan Akbar', 'dummy06@pennycosrent.test', 'Farhan Akbar', '081200000006', 'Jl. Flamboyan No. 6, Tangerang', 'Lunox - Divine Goddess', '2026-11-09'),
    (7, 'Gita Larasati', 'dummy07@pennycosrent.test', 'Gita Larasati', '081200000007', 'Jl. Cempaka No. 7, Yogyakarta', 'Mashle', '2026-11-16'),
    (8, 'Hanif Ramadhan', 'dummy08@pennycosrent.test', 'Hanif Ramadhan', '081200000008', 'Jl. Teratai No. 8, Surabaya', 'Mikasa Ackerman', '2026-11-23'),
    (9, 'Intan Permata', 'dummy09@pennycosrent.test', 'Intan Permata', '081200000009', 'Jl. Kamboja No. 9, Semarang', 'Mikasa Last Scene', '2026-11-30'),
    (10, 'Joko Santoso', 'dummy10@pennycosrent.test', 'Joko Santoso', '081200000010', 'Jl. Pahlawan No. 10, Malang', 'Muichiro Tokito', '2026-12-07');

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
WHERE NOT EXISTS (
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
WHERE NOT EXISTS (
    SELECT 1
    FROM rental_details AS existing_detail
    WHERE existing_detail.rental_id = rental.rental_id
      AND existing_detail.costume_id = costume.costume_id
);

COMMIT;

DROP TEMPORARY TABLE tmp_dummy_accounts_rentals;
