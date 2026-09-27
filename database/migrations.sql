-- MySort veritabanı şema güncellemeleri
-- Admin yetkisi ve otomatik afiş (poster) kalıcılığı için

ALTER TABLE `user`
  ADD COLUMN `is_admin` TINYINT(1) NOT NULL DEFAULT 0 AFTER `registration_date`;

ALTER TABLE `content`
  ADD COLUMN `poster_path` VARCHAR(255) NOT NULL DEFAULT '' AFTER `cover_image`;