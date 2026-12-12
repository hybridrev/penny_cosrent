-- Migration booking berbasis minggu untuk MariaDB 10.4.32.
-- Jalankan sekali setelah membuat backup database costume_rental.
-- Tabel rentals dan rental_details tetap dipakai sebagai sumber booking.
-- Status pembatas aktif adalah pending, confirmed, dan ongoing.
-- cancelled tidak membatasi; status completed tidak memblokir booking tanggal mendatang.

DELIMITER //

DROP PROCEDURE IF EXISTS migrate_rental_booking_columns//
CREATE PROCEDURE migrate_rental_booking_columns()
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'rentals'
      AND COLUMN_NAME = 'duration_days'
  ) THEN
    ALTER TABLE rentals
      ADD COLUMN duration_days SMALLINT UNSIGNED NOT NULL DEFAULT 3 AFTER return_date;
  END IF;

  UPDATE rentals
  SET duration_days = 3;

  IF EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'costumes'
      AND COLUMN_NAME = 'price_per_day'
  ) THEN
    ALTER TABLE costumes
      CHANGE COLUMN price_per_day price_per_3_days DECIMAL(12,2) NOT NULL;

    UPDATE costumes
    SET price_per_3_days = price_per_3_days * 3;

    UPDATE rental_details
    SET price = price * 3;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'rentals'
      AND COLUMN_NAME = 'return_date'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Kolom rentals.return_date tidak ditemukan';
  END IF;
END//

CALL migrate_rental_booking_columns()//
DROP PROCEDURE migrate_rental_booking_columns//

DELIMITER ;

ALTER TABLE rentals
  MODIFY duration_days SMALLINT UNSIGNED NOT NULL DEFAULT 3;

CREATE INDEX IF NOT EXISTS idx_rentals_costume_dates
  ON rental_details (costume_id, rental_id);

CREATE INDEX IF NOT EXISTS idx_rentals_active_dates
  ON rentals (start_date, return_date, status);
