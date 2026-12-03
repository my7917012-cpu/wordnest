-- WordNest veritabani semasi ve CRUD prosedurleri
-- MySQL/MariaDB icin hazirlanmistir. Kisi verisi veya parola icermez.
-- Mevcut veritabaninda once yedek alin, ardindan phpMyAdmin SQL sekmesinde calistirin.
CREATE DATABASE IF NOT EXISTS `wordnest` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `wordnest`;

CREATE TABLE IF NOT EXISTS `kategoriler` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kategori_adi` VARCHAR(120) NOT NULL,
  `aciklama` TEXT NULL,
  `olusturma_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_kategoriler_ad` (`kategori_adi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kullanicilar` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kullanici_adi` VARCHAR(50) NOT NULL,
  `ad_soyad` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `sifre` VARCHAR(255) NOT NULL,
  `rol` VARCHAR(30) NOT NULL DEFAULT 'uye',
  `email_dogrulandi` TINYINT(1) NOT NULL DEFAULT 0,
  `email_dogrulama_hash` VARCHAR(255) NULL,
  `email_dogrulama_son_tarih` DATETIME NULL,
  `sifre_sifirlama_hash` VARCHAR(255) NULL,
  `sifre_sifirlama_son_tarih` DATETIME NULL,
  `sifre_sifirlama_deneme` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `sifre_sifirlama_gonderim_tarihi` DATETIME NULL,
  `profil_fotografi` VARCHAR(255) NULL,
  `biyografi` TEXT NULL,
  `durum` TINYINT(1) NOT NULL DEFAULT 1,
  `kayit_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_kullanicilar_adi` (`kullanici_adi`),
  UNIQUE KEY `uniq_kullanicilar_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add password reset fields to existing installations without removing data.
ALTER TABLE `kullanicilar`
  ADD COLUMN IF NOT EXISTS `sifre_sifirlama_hash` VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS `sifre_sifirlama_son_tarih` DATETIME NULL,
  ADD COLUMN IF NOT EXISTS `sifre_sifirlama_deneme` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `sifre_sifirlama_gonderim_tarihi` DATETIME NULL;

CREATE TABLE IF NOT EXISTS `hikayeler` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kullanici_id` INT NOT NULL,
  `kategori_id` INT NULL,
  `baslik` VARCHAR(150) NOT NULL,
  `aciklama` TEXT NOT NULL,
  `kapak_resmi` VARCHAR(255) NULL,
  `durum` VARCHAR(30) NOT NULL DEFAULT 'taslak',
  `goruntulenme` INT NOT NULL DEFAULT 0,
  `olusturma_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `guncelleme_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hikayeler_kullanici` (`kullanici_id`),
  KEY `idx_hikayeler_kategori` (`kategori_id`),
  CONSTRAINT `fk_hikayeler_kullanici` FOREIGN KEY (`kullanici_id`) REFERENCES `kullanicilar` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_hikayeler_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategoriler` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bolumler` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `hikaye_id` INT NOT NULL,
  `bolum_basligi` VARCHAR(150) NOT NULL,
  `icerik` LONGTEXT NOT NULL,
  `bolum_icerigi` LONGTEXT NOT NULL,
  `sira_no` INT NOT NULL DEFAULT 1,
  `bolum_sirasi` INT NOT NULL,
  `olusturma_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_bolum_sira` (`hikaye_id`, `bolum_sirasi`),
  CONSTRAINT `fk_bolumler_hikaye` FOREIGN KEY (`hikaye_id`) REFERENCES `hikayeler` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kitap_dosyalari` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kategori_id` INT NOT NULL,
  `baslik` VARCHAR(200) NOT NULL,
  `yazar` VARCHAR(150) NOT NULL DEFAULT '',
  `uzanti` ENUM('pdf', 'txt') NOT NULL,
  `dosya_adi` VARCHAR(80) NOT NULL,
  `icerik` LONGTEXT NULL,
  `eklenme_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_kitap_dosyalari_kategori` (`kategori_id`),
  CONSTRAINT `fk_kitap_dosyalari_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategoriler` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `okuma_gecmisi` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kullanici_id` INT NOT NULL,
  `kitap_id` INT NULL,
  `hikaye_id` INT NULL,
  `son_sayfa` INT NULL,
  `son_bolum_id` INT NULL,
  `son_okuma_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_okuma_kullanici_kitap` (`kullanici_id`, `kitap_id`),
  UNIQUE KEY `uniq_okuma_kullanici_hikaye` (`kullanici_id`, `hikaye_id`),
  KEY `idx_okuma_kitap` (`kitap_id`),
  KEY `idx_okuma_hikaye` (`hikaye_id`),
  KEY `idx_okuma_bolum` (`son_bolum_id`),
  CONSTRAINT `fk_okuma_gecmisi_kullanici` FOREIGN KEY (`kullanici_id`) REFERENCES `kullanicilar` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_okuma_gecmisi_kitap` FOREIGN KEY (`kitap_id`) REFERENCES `kitap_dosyalari` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_okuma_gecmisi_hikaye` FOREIGN KEY (`hikaye_id`) REFERENCES `hikayeler` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_okuma_gecmisi_bolum` FOREIGN KEY (`son_bolum_id`) REFERENCES `bolumler` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `islem_kayitlari` (
  `id` BIGINT NOT NULL AUTO_INCREMENT,
  `actor_user_id` INT NULL,
  `islem` VARCHAR(40) NOT NULL,
  `tablo_adi` VARCHAR(64) NOT NULL,
  `kayit_id` BIGINT NULL,
  `ayrinti` TEXT NULL,
  `olusturma_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_islem_kayitlari_actor` (`actor_user_id`),
  KEY `idx_islem_kayitlari_tablo_tarih` (`tablo_adi`, `olusturma_tarihi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `begeniler` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kullanici_id` INT NOT NULL,
  `hikaye_id` INT NOT NULL,
  `begeni_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tekil_begeni` (`kullanici_id`, `hikaye_id`),
  KEY `idx_begeniler_hikaye` (`hikaye_id`),
  CONSTRAINT `fk_begeniler_kullanici` FOREIGN KEY (`kullanici_id`) REFERENCES `kullanicilar` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_begeniler_hikaye` FOREIGN KEY (`hikaye_id`) REFERENCES `hikayeler` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hikaye_puanlari` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kullanici_id` INT NOT NULL,
  `hikaye_id` INT NOT NULL,
  `puan` TINYINT UNSIGNED NOT NULL,
  `olusturma_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tekil_hikaye_puani` (`kullanici_id`, `hikaye_id`),
  KEY `idx_hikaye_puanlari_hikaye` (`hikaye_id`),
  CONSTRAINT `fk_hikaye_puanlari_kullanici` FOREIGN KEY (`kullanici_id`) REFERENCES `kullanicilar` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_hikaye_puanlari_hikaye` FOREIGN KEY (`hikaye_id`) REFERENCES `hikayeler` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_hikaye_puani` CHECK (`puan` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;CREATE TABLE IF NOT EXISTS `yorumlar` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kullanici_id` INT NOT NULL,
  `hikaye_id` INT NOT NULL,
  `bolum_id` INT NULL,
  `yorum` TEXT NOT NULL,
  `durum` ENUM('incelemede','onaylandi','engellendi') NOT NULL DEFAULT 'incelemede',
  `olusturma_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_yorumlar_hikaye` (`hikaye_id`, `olusturma_tarihi`),
  KEY `idx_yorumlar_kullanici` (`kullanici_id`),
  CONSTRAINT `fk_yorumlar_kullanici` FOREIGN KEY (`kullanici_id`) REFERENCES `kullanicilar` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_yorumlar_hikaye` FOREIGN KEY (`hikaye_id`) REFERENCES `hikayeler` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_yorumlar_bolum` FOREIGN KEY (`bolum_id`) REFERENCES `bolumler` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @wn_add_bolum_yorum_column = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'yorumlar' AND COLUMN_NAME = 'bolum_id') = 0, 'ALTER TABLE `yorumlar` ADD COLUMN `bolum_id` INT NULL AFTER `hikaye_id`', 'SELECT 1');
PREPARE wn_add_bolum_yorum_column_stmt FROM @wn_add_bolum_yorum_column;
EXECUTE wn_add_bolum_yorum_column_stmt;
DEALLOCATE PREPARE wn_add_bolum_yorum_column_stmt;

CREATE TABLE IF NOT EXISTS `yasakli_kelimeler` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kelime` VARCHAR(255) NOT NULL,
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `eklenme_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), UNIQUE KEY `uniq_yasakli_kelime` (`kelime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Varsayilan argo/hakaret kelimeleri; tekrar calistirilabilir.
INSERT INTO `yasakli_kelimeler` (`kelime`, `aktif`) VALUES
  ('oç', 1), ('oc', 1),
  ('orusbu', 1), ('orosbu', 1), ('orosbuçocuğu', 1), ('orusbuçocuğu', 1),
  ('orospu', 1), ('orospuçocuğu', 1),
  ('piç', 1), ('amcık', 1), ('amcık ağızlı', 1), ('pezevenk', 1), ('gerizekalı', 1)
ON DUPLICATE KEY UPDATE `aktif` = VALUES(`aktif`);

CREATE TABLE IF NOT EXISTS `filtre_kayitlari` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kullanici_id` INT NULL,
  `icerik_turu` VARCHAR(50) NOT NULL,
  `islem` ENUM('engellendi','incelemeye_alindi') NOT NULL,
  `aciklama` VARCHAR(255) NULL,
  `tarih` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `idx_filtre_kayitlari_kullanici` (`kullanici_id`),
  CONSTRAINT `fk_filtre_kayitlari_kullanici` FOREIGN KEY (`kullanici_id`) REFERENCES `kullanicilar` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kitap_favorileri` (
  `kullanici_id` INT NOT NULL,
  `kitap_id` INT NOT NULL,
  `olusturma_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`kullanici_id`, `kitap_id`),
  KEY `idx_kitap_favorileri_kitap` (`kitap_id`),
  CONSTRAINT `fk_kitap_favorileri_kullanici` FOREIGN KEY (`kullanici_id`) REFERENCES `kullanicilar` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_kitap_favorileri_kitap` FOREIGN KEY (`kitap_id`) REFERENCES `kitap_dosyalari` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `yazar_mesajlari` (
  `id` BIGINT NOT NULL AUTO_INCREMENT,
  `gonderen_id` INT NOT NULL,
  `alici_id` INT NOT NULL,
  `hikaye_id` INT NULL,
  `mesaj` VARCHAR(2000) NOT NULL,
  `okundu` TINYINT(1) NOT NULL DEFAULT 0,
  `olusturma_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_yazar_mesajlari_alici` (`alici_id`, `okundu`, `olusturma_tarihi`),
  KEY `idx_yazar_mesajlari_gonderen` (`gonderen_id`, `olusturma_tarihi`),
  CONSTRAINT `fk_yazar_mesajlari_gonderen` FOREIGN KEY (`gonderen_id`) REFERENCES `kullanicilar` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_yazar_mesajlari_alici` FOREIGN KEY (`alici_id`) REFERENCES `kullanicilar` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_yazar_mesajlari_hikaye` FOREIGN KEY (`hikaye_id`) REFERENCES `hikayeler` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bildirimler` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kullanici_id` INT NOT NULL,
  `mesaj` VARCHAR(255) NOT NULL,
  `tur` VARCHAR(40) NOT NULL DEFAULT 'genel',
  `hedef_url` VARCHAR(255) NULL,
  `okundu` TINYINT(1) NOT NULL DEFAULT 0,
  `tarih` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `idx_bildirimler_kullanici_okundu` (`kullanici_id`, `okundu`, `tarih`),
  CONSTRAINT `fk_bildirimler_kullanici` FOREIGN KEY (`kullanici_id`) REFERENCES `kullanicilar` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE `bildirimler`
  ADD COLUMN IF NOT EXISTS `tur` VARCHAR(40) NOT NULL DEFAULT 'genel',
  ADD COLUMN IF NOT EXISTS `hedef_url` VARCHAR(255) NULL;-- Eski WordNest veritabanlarindaki islem kayitlarini koruyarak yeni rapor alanlarini ekle.
ALTER TABLE `islem_kayitlari`
  ADD COLUMN IF NOT EXISTS `actor_user_id` INT NULL,
  ADD COLUMN IF NOT EXISTS `tablo_adi` VARCHAR(64) NOT NULL DEFAULT 'legacy',
  ADD COLUMN IF NOT EXISTS `kayit_id` BIGINT NULL,
  ADD COLUMN IF NOT EXISTS `ayrinti` TEXT NULL,
  ADD COLUMN IF NOT EXISTS `olusturma_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

-- Eski bolum tablosunda bulunan zorunlu alanlari yeni bolumlerle de doldur.
ALTER TABLE `bolumler`
  ADD COLUMN IF NOT EXISTS `bolum_icerigi` LONGTEXT NULL,
  ADD COLUMN IF NOT EXISTS `sira_no` INT NOT NULL DEFAULT 1;
UPDATE `bolumler` SET `bolum_icerigi` = `icerik` WHERE `bolum_icerigi` IS NULL;

-- Hikaye ekleme formunda kategori secimi istege baglidir.
ALTER TABLE `hikayeler` MODIFY COLUMN `kategori_id` INT NULL;

DELIMITER $$
DROP PROCEDURE IF EXISTS `sp_wordnest_log`$$
CREATE PROCEDURE `sp_wordnest_log`(
  IN p_actor_id INT, IN p_action VARCHAR(40), IN p_table VARCHAR(64),
  IN p_record_id BIGINT, IN p_details TEXT
)
BEGIN
  INSERT INTO `islem_kayitlari` (`actor_user_id`, `islem`, `tablo_adi`, `kayit_id`, `ayrinti`)
  VALUES (p_actor_id, p_action, p_table, p_record_id, p_details);
END$$

DROP PROCEDURE IF EXISTS `sp_add_notification`$$
CREATE PROCEDURE `sp_add_notification`(IN p_actor_id INT, IN p_user_id INT, IN p_message VARCHAR(255), IN p_type VARCHAR(40), IN p_target VARCHAR(255))
BEGIN
  IF p_user_id IS NOT NULL AND p_user_id > 0 AND p_message IS NOT NULL AND CHAR_LENGTH(TRIM(p_message)) > 0 THEN
    INSERT INTO `bildirimler` (`kullanici_id`, `mesaj`, `tur`, `hedef_url`) VALUES (p_user_id, TRIM(p_message), COALESCE(NULLIF(p_type, ''), 'genel'), p_target);
    CALL sp_wordnest_log(p_actor_id, 'NOTIFICATION_CREATED', 'bildirimler', LAST_INSERT_ID(), CONCAT('kullanici_id=', p_user_id, '; tur=', COALESCE(p_type, 'genel')));
  END IF;
END$$

DROP PROCEDURE IF EXISTS `sp_mark_notification_read`$$
CREATE PROCEDURE `sp_mark_notification_read`(IN p_actor_id INT, IN p_notification_id INT)
BEGIN
  UPDATE `bildirimler` SET `okundu` = 1 WHERE `id` = p_notification_id AND `kullanici_id` = p_actor_id AND `okundu` = 0;
  IF ROW_COUNT() > 0 THEN CALL sp_wordnest_log(p_actor_id, 'NOTIFICATION_READ', 'bildirimler', p_notification_id, 'Bildirim okundu'); END IF;
END$$

DROP PROCEDURE IF EXISTS `sp_mark_all_notifications_read`$$
CREATE PROCEDURE `sp_mark_all_notifications_read`(IN p_actor_id INT)
BEGIN
  UPDATE `bildirimler` SET `okundu` = 1 WHERE `kullanici_id` = p_actor_id AND `okundu` = 0;
  CALL sp_wordnest_log(p_actor_id, 'NOTIFICATIONS_READ', 'bildirimler', NULL, CONCAT('okunan=', ROW_COUNT()));
END$$
DROP PROCEDURE IF EXISTS `sp_record_user_event`$$
CREATE PROCEDURE `sp_record_user_event`(IN p_actor_id INT, IN p_action VARCHAR(40), IN p_details TEXT)
BEGIN
  CALL sp_wordnest_log(p_actor_id, p_action, 'oturumlar', p_actor_id, p_details);
END$$
DROP PROCEDURE IF EXISTS `sp_wordnest_delete_story_children`$$
CREATE PROCEDURE `sp_wordnest_delete_story_children`(IN p_story_id INT, IN p_actor_id INT)
BEGIN
  DECLARE v_done TINYINT DEFAULT 0;
  DECLARE v_table VARCHAR(64);
  DECLARE v_exists INT DEFAULT 0;
  DECLARE v_deleted INT DEFAULT 0;
  DECLARE story_tables CURSOR FOR
    SELECT 'favoriler' UNION ALL SELECT 'yorumlar' UNION ALL SELECT 'begeniler' UNION ALL SELECT 'puanlar'
    UNION ALL SELECT 'bolumler' UNION ALL SELECT 'okuma_gecmisi';
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = 1;
  SET @wn_story_id = p_story_id;
  OPEN story_tables;
  story_loop: LOOP
    FETCH story_tables INTO v_table;
    IF v_done = 1 THEN LEAVE story_loop; END IF;
    SELECT COUNT(*) INTO v_exists FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = v_table AND COLUMN_NAME = 'hikaye_id';
    IF v_exists > 0 THEN
      SET @wn_delete_sql = CONCAT('DELETE FROM `', v_table, '` WHERE `hikaye_id` = ?');
      PREPARE wn_delete_stmt FROM @wn_delete_sql;
      EXECUTE wn_delete_stmt USING @wn_story_id;
      SET v_deleted = ROW_COUNT();
      DEALLOCATE PREPARE wn_delete_stmt;
      IF v_deleted > 0 THEN
        CALL sp_wordnest_log(p_actor_id, 'DELETE', v_table, NULL,
          CONCAT('hikaye_id=', p_story_id, '; silinen_kayit=', v_deleted));
      END IF;
    END IF;
  END LOOP;
  CLOSE story_tables;
END$$

DROP PROCEDURE IF EXISTS `sp_register_user`$$
CREATE PROCEDURE `sp_register_user`(
  IN p_username VARCHAR(50), IN p_full_name VARCHAR(120),
  IN p_email VARCHAR(190), IN p_password_hash VARCHAR(255)
)
BEGIN
  INSERT INTO `kullanicilar` (`kullanici_adi`, `ad_soyad`, `email`, `sifre`)
  VALUES (p_username, p_full_name, p_email, p_password_hash);
  CALL sp_wordnest_log(NULL, 'INSERT', 'kullanicilar', LAST_INSERT_ID(), 'Yeni uye kaydi');
END$$

DROP PROCEDURE IF EXISTS `sp_set_email_code`$$
CREATE PROCEDURE `sp_set_email_code`(IN p_actor_id INT, IN p_user_id INT, IN p_code_hash VARCHAR(255))
BEGIN
  UPDATE `kullanicilar` SET `email_dogrulama_hash` = p_code_hash,
    `email_dogrulama_son_tarih` = DATE_ADD(NOW(), INTERVAL 10 MINUTE) WHERE `id` = p_user_id;
  CALL sp_wordnest_log(p_actor_id, 'UPDATE', 'kullanicilar', p_user_id, 'E-posta dogrulama kodu yenilendi');
END$$

DROP PROCEDURE IF EXISTS `sp_store_password_reset_code`$$
CREATE PROCEDURE `sp_store_password_reset_code`(IN p_email VARCHAR(190), IN p_code_hash VARCHAR(255))
proc: BEGIN
  DECLARE v_user_id INT DEFAULT NULL;
  DECLARE v_last_sent DATETIME DEFAULT NULL;
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_user_id = NULL;
  SELECT `id`, `sifre_sifirlama_gonderim_tarihi` INTO v_user_id, v_last_sent
    FROM `kullanicilar` WHERE `email` = p_email AND `durum` = 1 LIMIT 1;
  IF v_user_id IS NULL THEN
    CALL sp_wordnest_log(NULL, 'PASSWORD_RESET_REQUESTED', 'kullanicilar', NULL,
      'Sifre yenileme kodu istegi alindi');
    LEAVE proc;
  END IF;
  IF v_last_sent IS NOT NULL AND v_last_sent > DATE_SUB(NOW(), INTERVAL 60 SECOND) THEN
    CALL sp_wordnest_log(NULL, 'PASSWORD_RESET_RATE_LIMITED', 'kullanicilar', v_user_id, 'Son kod isteginden itibaren 60 saniye dolmadi');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yeni sifre yenileme kodu icin bekleyin';
  END IF;
  UPDATE `kullanicilar` SET `sifre_sifirlama_hash` = p_code_hash,
    `sifre_sifirlama_son_tarih` = DATE_ADD(NOW(), INTERVAL 1 MINUTE),
    `sifre_sifirlama_deneme` = 0, `sifre_sifirlama_gonderim_tarihi` = NOW()
    WHERE `id` = v_user_id;
  CALL sp_wordnest_log(NULL, 'PASSWORD_RESET_CODE_CREATED', 'kullanicilar', v_user_id, '6 haneli kod olusturuldu; 60 saniye gecerli');
END$$

DROP PROCEDURE IF EXISTS `sp_clear_password_reset_code`$$
CREATE PROCEDURE `sp_clear_password_reset_code`(IN p_email VARCHAR(190), IN p_code_hash VARCHAR(255))
BEGIN
  DECLARE v_user_id INT DEFAULT NULL;
  UPDATE `kullanicilar` SET `sifre_sifirlama_hash` = NULL,
    `sifre_sifirlama_son_tarih` = NULL, `sifre_sifirlama_deneme` = 0
    WHERE `email` = p_email AND `sifre_sifirlama_hash` = p_code_hash;
  IF ROW_COUNT() > 0 THEN
    SELECT `id` INTO v_user_id FROM `kullanicilar` WHERE `email` = p_email LIMIT 1;
    CALL sp_wordnest_log(NULL, 'PASSWORD_RESET_EMAIL_FAILED', 'kullanicilar', v_user_id, 'E-posta gonderilemedi; sifirlama kodu iptal edildi');
  END IF;
END$$

DROP PROCEDURE IF EXISTS `sp_record_password_reset_failure`$$
CREATE PROCEDURE `sp_record_password_reset_failure`(IN p_email VARCHAR(190))
BEGIN
  DECLARE v_user_id INT DEFAULT NULL;
  DECLARE v_code_hash VARCHAR(255) DEFAULT NULL;
  DECLARE v_expiry DATETIME DEFAULT NULL;
  DECLARE v_attempts TINYINT UNSIGNED DEFAULT 0;
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_user_id = NULL;
  SELECT `id`, `sifre_sifirlama_hash`, `sifre_sifirlama_son_tarih`, `sifre_sifirlama_deneme`
    INTO v_user_id, v_code_hash, v_expiry, v_attempts FROM `kullanicilar` WHERE `email` = p_email LIMIT 1;
  IF v_user_id IS NOT NULL AND v_code_hash IS NOT NULL AND v_expiry > NOW() AND v_attempts < 5 THEN
    UPDATE `kullanicilar` SET `sifre_sifirlama_deneme` = `sifre_sifirlama_deneme` + 1 WHERE `id` = v_user_id;
  END IF;
  CALL sp_wordnest_log(NULL, 'PASSWORD_RESET_FAILED', 'kullanicilar', v_user_id, 'Hatali, suresi dolmus veya kilitlenmis sifirlama denemesi');
END$$

DROP PROCEDURE IF EXISTS `sp_reset_password`$$
CREATE PROCEDURE `sp_reset_password`(IN p_email VARCHAR(190), IN p_code_hash VARCHAR(255), IN p_new_password_hash VARCHAR(255))
BEGIN
  DECLARE v_user_id INT DEFAULT NULL;
  UPDATE `kullanicilar` SET `sifre` = p_new_password_hash,
    `sifre_sifirlama_hash` = NULL, `sifre_sifirlama_son_tarih` = NULL, `sifre_sifirlama_deneme` = 0
    WHERE `email` = p_email AND `durum` = 1 AND `sifre_sifirlama_hash` = p_code_hash
      AND `sifre_sifirlama_son_tarih` > NOW() AND `sifre_sifirlama_deneme` < 5;
  IF ROW_COUNT() <> 1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kod gecersiz, suresi dolmus veya kullanilmis'; END IF;
  SELECT `id` INTO v_user_id FROM `kullanicilar` WHERE `email` = p_email LIMIT 1;
  CALL sp_wordnest_log(NULL, 'PASSWORD_RESET_COMPLETED', 'kullanicilar', v_user_id, 'Sifre 6 haneli kod ile yenilendi');
END$$

DROP PROCEDURE IF EXISTS `sp_verify_email`$$
CREATE PROCEDURE `sp_verify_email`(IN p_actor_id INT, IN p_user_id INT)
BEGIN
  UPDATE `kullanicilar` SET `email_dogrulandi` = 1,
    `email_dogrulama_hash` = NULL, `email_dogrulama_son_tarih` = NULL WHERE `id` = p_user_id;
  CALL sp_wordnest_log(p_actor_id, 'UPDATE', 'kullanicilar', p_user_id, 'E-posta dogrulandi');
END$$

DROP PROCEDURE IF EXISTS `sp_update_profile`$$
CREATE PROCEDURE `sp_update_profile`(
  IN p_actor_id INT, IN p_user_id INT, IN p_full_name VARCHAR(120),
  IN p_bio TEXT, IN p_photo VARCHAR(255)
)
BEGIN
  IF p_actor_id <> p_user_id THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yalnizca kendi profilini duzenleyebilirsin';
  END IF;
  UPDATE `kullanicilar` SET `ad_soyad` = p_full_name, `biyografi` = p_bio,
    `profil_fotografi` = p_photo WHERE `id` = p_user_id;
  CALL sp_wordnest_log(p_actor_id, 'UPDATE', 'kullanicilar', p_user_id, 'Profil bilgileri guncellendi');
END$$

DROP PROCEDURE IF EXISTS `sp_change_password`$$
CREATE PROCEDURE `sp_change_password`(IN p_actor_id INT, IN p_user_id INT, IN p_password_hash VARCHAR(255))
BEGIN
  IF p_actor_id <> p_user_id THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yalnizca kendi sifreni degistirebilirsin';
  END IF;
  UPDATE `kullanicilar` SET `sifre` = p_password_hash WHERE `id` = p_user_id;
  CALL sp_wordnest_log(p_actor_id, 'UPDATE', 'kullanicilar', p_user_id, 'Parola ozeti degistirildi');
END$$

DROP PROCEDURE IF EXISTS `sp_change_user_role`$$
CREATE PROCEDURE `sp_change_user_role`(IN p_actor_id INT, IN p_user_id INT, IN p_role VARCHAR(30))
BEGIN
  IF p_role NOT IN ('uye', 'admin') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Gecersiz kullanici rolu';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM `kullanicilar` WHERE `id` = p_actor_id AND `rol` = 'root_admin') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Rol degistirme yetkisi yok';
  END IF;
  UPDATE `kullanicilar` SET `rol` = p_role WHERE `id` = p_user_id AND `rol` <> 'root_admin';
  IF ROW_COUNT() = 0 AND NOT EXISTS (SELECT 1 FROM `kullanicilar` WHERE `id` = p_user_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kullanici bulunamadi';
  END IF;
  CALL sp_wordnest_log(p_actor_id, 'UPDATE', 'kullanicilar', p_user_id, CONCAT('rol=', p_role));
END$$

DROP PROCEDURE IF EXISTS `sp_create_category`$$
CREATE PROCEDURE `sp_create_category`(IN p_actor_id INT, IN p_name VARCHAR(120), IN p_description TEXT)
BEGIN
  IF NOT EXISTS (SELECT 1 FROM `kullanicilar` WHERE `id` = p_actor_id AND `rol` IN ('admin', 'root_admin')) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kategori ekleme yetkisi yok';
  END IF;
  INSERT INTO `kategoriler` (`kategori_adi`, `aciklama`) VALUES (p_name, p_description);
  CALL sp_wordnest_log(p_actor_id, 'INSERT', 'kategoriler', LAST_INSERT_ID(), CONCAT('kategori=', p_name));
END$$

DROP PROCEDURE IF EXISTS `sp_create_story`$$
CREATE PROCEDURE `sp_create_story`(
  IN p_actor_id INT, IN p_category_id INT, IN p_title VARCHAR(150),
  IN p_description TEXT, IN p_cover VARCHAR(255)
)
BEGIN
  INSERT INTO `hikayeler` (`kullanici_id`, `kategori_id`, `baslik`, `aciklama`, `kapak_resmi`, `durum`)
  VALUES (p_actor_id, p_category_id, p_title, p_description, p_cover, 'taslak');
  CALL sp_wordnest_log(p_actor_id, 'INSERT', 'hikayeler', LAST_INSERT_ID(), CONCAT('baslik=', p_title));
END$$

DROP PROCEDURE IF EXISTS `sp_update_story_status`$$
CREATE PROCEDURE `sp_update_story_status`(
  IN p_actor_id INT, IN p_story_id INT, IN p_status VARCHAR(30), IN p_admin TINYINT
)
BEGIN
  IF p_status NOT IN ('taslak', 'incelemede', 'onaylandi', 'reddedildi') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Gecersiz hikaye durumu';
  END IF;
  IF p_admin = 1 AND NOT EXISTS (SELECT 1 FROM `kullanicilar` WHERE `id` = p_actor_id AND `rol` IN ('admin', 'root_admin')) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yonetici yetkisi yok';
  END IF;
  IF p_admin = 0 AND p_status NOT IN ('taslak', 'incelemede') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Uye bu hikaye durumunu secemez';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM `hikayeler` WHERE `id` = p_story_id
      AND (p_admin = 1 OR `kullanici_id` = p_actor_id)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hikaye bulunamadi veya yetki yok';
  END IF;
  UPDATE `hikayeler` SET `durum` = p_status, `guncelleme_tarihi` = NOW()
    WHERE `id` = p_story_id AND (p_admin = 1 OR `kullanici_id` = p_actor_id);
  CALL sp_wordnest_log(p_actor_id, 'UPDATE', 'hikayeler', p_story_id, CONCAT('durum=', p_status));
END$$

DROP PROCEDURE IF EXISTS `sp_create_chapter`$$
CREATE PROCEDURE `sp_create_chapter`(
  IN p_actor_id INT, IN p_story_id INT, IN p_title VARCHAR(150), IN p_content LONGTEXT
)
BEGIN
  DECLARE v_order INT DEFAULT 0;
  IF NOT EXISTS (SELECT 1 FROM `hikayeler` WHERE `id` = p_story_id AND `kullanici_id` = p_actor_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hikaye bulunamadi veya yetki yok';
  END IF;
  SELECT COALESCE(MAX(`bolum_sirasi`), 0) + 1 INTO v_order FROM `bolumler` WHERE `hikaye_id` = p_story_id;
  INSERT INTO `bolumler` (`hikaye_id`, `bolum_basligi`, `icerik`, `bolum_icerigi`, `bolum_sirasi`, `sira_no`)
  VALUES (p_story_id, p_title, p_content, p_content, v_order, v_order);
  CALL sp_wordnest_log(p_actor_id, 'INSERT', 'bolumler', LAST_INSERT_ID(), CONCAT('hikaye_id=', p_story_id, '; sira=', v_order));
END$$

DROP PROCEDURE IF EXISTS `sp_update_chapter`$$
CREATE PROCEDURE `sp_update_chapter`(
  IN p_actor_id INT, IN p_chapter_id INT, IN p_story_id INT,
  IN p_title VARCHAR(150), IN p_content LONGTEXT
)
BEGIN
  UPDATE `bolumler` b INNER JOIN `hikayeler` h ON h.`id` = b.`hikaye_id`
    SET b.`bolum_basligi` = p_title, b.`icerik` = p_content, b.`bolum_icerigi` = p_content
    WHERE b.`id` = p_chapter_id AND b.`hikaye_id` = p_story_id AND h.`kullanici_id` = p_actor_id;
  IF ROW_COUNT() = 0 AND NOT EXISTS (SELECT 1 FROM `bolumler` b INNER JOIN `hikayeler` h ON h.`id` = b.`hikaye_id`
       WHERE b.`id` = p_chapter_id AND b.`hikaye_id` = p_story_id AND h.`kullanici_id` = p_actor_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bolum bulunamadi veya yetki yok';
  END IF;
  CALL sp_wordnest_log(p_actor_id, 'UPDATE', 'bolumler', p_chapter_id, 'Bolum icerigi guncellendi');
END$$

DROP PROCEDURE IF EXISTS `sp_delete_chapter`$$
CREATE PROCEDURE `sp_delete_chapter`(IN p_actor_id INT, IN p_chapter_id INT, IN p_story_id INT)
BEGIN
  DECLARE v_order INT DEFAULT NULL;
  SELECT b.`bolum_sirasi` INTO v_order FROM `bolumler` b INNER JOIN `hikayeler` h ON h.`id` = b.`hikaye_id`
    WHERE b.`id` = p_chapter_id AND b.`hikaye_id` = p_story_id AND h.`kullanici_id` = p_actor_id LIMIT 1;
  IF v_order IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bolum bulunamadi veya yetki yok'; END IF;
  DELETE FROM `bolumler` WHERE `id` = p_chapter_id AND `hikaye_id` = p_story_id;
  CALL sp_wordnest_log(p_actor_id, 'DELETE', 'bolumler', p_chapter_id, CONCAT('hikaye_id=', p_story_id));
  UPDATE `bolumler` SET `bolum_sirasi` = -`bolum_sirasi`, `sira_no` = -`sira_no`
    WHERE `hikaye_id` = p_story_id AND `bolum_sirasi` > v_order;
  UPDATE `bolumler` SET `bolum_sirasi` = -`bolum_sirasi` - 1, `sira_no` = -`sira_no` - 1
    WHERE `hikaye_id` = p_story_id AND `bolum_sirasi` < 0;
  CALL sp_wordnest_log(p_actor_id, 'UPDATE', 'bolumler', NULL, CONCAT('hikaye_id=', p_story_id, '; bolum_siralari duzenlendi'));
END$$

DROP PROCEDURE IF EXISTS `sp_delete_story`$$
CREATE PROCEDURE `sp_delete_story`(IN p_actor_id INT, IN p_story_id INT, IN p_admin TINYINT)
BEGIN
  IF p_admin = 1 AND NOT EXISTS (SELECT 1 FROM `kullanicilar` WHERE `id` = p_actor_id AND `rol` IN ('admin', 'root_admin')) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yonetici yetkisi yok';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM `hikayeler` WHERE `id` = p_story_id
      AND (p_admin = 1 OR `kullanici_id` = p_actor_id)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hikaye bulunamadi veya yetki yok';
  END IF;
  CALL sp_wordnest_delete_story_children(p_story_id, p_actor_id);
  DELETE FROM `hikayeler` WHERE `id` = p_story_id AND (p_admin = 1 OR `kullanici_id` = p_actor_id);
  CALL sp_wordnest_log(p_actor_id, 'DELETE', 'hikayeler', p_story_id, 'Hikaye ve bagli kayitlar silindi');
END$$

DROP PROCEDURE IF EXISTS `sp_add_book`$$
CREATE PROCEDURE `sp_add_book`(
  IN p_actor_id INT, IN p_category_id INT, IN p_title VARCHAR(200),
  IN p_author VARCHAR(150), IN p_extension VARCHAR(3), IN p_filename VARCHAR(80), IN p_content LONGTEXT
)
BEGIN
  IF NOT EXISTS (SELECT 1 FROM `kullanicilar` WHERE `id` = p_actor_id AND `rol` IN ('admin', 'root_admin')) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kitap ekleme yetkisi yok';
  END IF;
  IF p_title IS NULL OR CHAR_LENGTH(TRIM(p_title)) = 0 OR CHAR_LENGTH(p_title) > 200
      OR p_author IS NULL OR CHAR_LENGTH(TRIM(p_author)) = 0 OR CHAR_LENGTH(p_author) > 150
      OR p_extension NOT IN ('pdf', 'txt') OR p_filename IS NULL OR CHAR_LENGTH(TRIM(p_filename)) = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kitap bilgileri veya dosya turu gecersiz';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM `kategoriler` WHERE `id` = p_category_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kitap kategorisi bulunamadi';
  END IF;
  IF EXISTS (SELECT 1 FROM `kitap_dosyalari` WHERE `kategori_id` = p_category_id
      AND LOWER(TRIM(`baslik`)) = LOWER(TRIM(p_title)) AND LOWER(TRIM(`yazar`)) = LOWER(TRIM(p_author))) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kitap bu kategoriye daha once eklenmis';
  END IF;
  INSERT INTO `kitap_dosyalari` (`kategori_id`, `baslik`, `yazar`, `uzanti`, `dosya_adi`, `icerik`)
  VALUES (p_category_id, p_title, p_author, p_extension, p_filename, p_content);
  CALL sp_wordnest_log(p_actor_id, 'INSERT', 'kitap_dosyalari', LAST_INSERT_ID(), CONCAT('baslik=', p_title));
END$$

DROP PROCEDURE IF EXISTS `sp_delete_book`$$
CREATE PROCEDURE `sp_delete_book`(IN p_actor_id INT, IN p_book_id INT)
BEGIN
  IF NOT EXISTS (SELECT 1 FROM `kullanicilar` WHERE `id` = p_actor_id AND `rol` IN ('admin', 'root_admin')) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kitap silme yetkisi yok';
  END IF;
  DELETE FROM `kitap_dosyalari` WHERE `id` = p_book_id;
  IF ROW_COUNT() = 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kitap bulunamadi'; END IF;
  CALL sp_wordnest_log(p_actor_id, 'DELETE', 'kitap_dosyalari', p_book_id, 'Kitap silindi');
END$$

DROP PROCEDURE IF EXISTS `sp_cache_book_content`$$
CREATE PROCEDURE `sp_cache_book_content`(IN p_actor_id INT, IN p_book_id INT, IN p_content LONGTEXT)
BEGIN
  UPDATE `kitap_dosyalari` SET `icerik` = p_content WHERE `id` = p_book_id;
  CALL sp_wordnest_log(p_actor_id, 'UPDATE', 'kitap_dosyalari', p_book_id, 'Kitap sayfa metni onbellegi guncellendi');
END$$

DROP PROCEDURE IF EXISTS `sp_save_reading_progress`$$
CREATE PROCEDURE `sp_save_reading_progress`(
  IN p_actor_id INT, IN p_book_id INT, IN p_story_id INT,
  IN p_page INT, IN p_chapter_id INT
)
BEGIN
  INSERT INTO `okuma_gecmisi` (`kullanici_id`, `kitap_id`, `hikaye_id`, `son_sayfa`, `son_bolum_id`)
  VALUES (p_actor_id, p_book_id, p_story_id, p_page, p_chapter_id)
  ON DUPLICATE KEY UPDATE `son_sayfa` = VALUES(`son_sayfa`),
    `son_bolum_id` = VALUES(`son_bolum_id`), `son_okuma_tarihi` = CURRENT_TIMESTAMP;
  CALL sp_wordnest_log(p_actor_id, 'UPSERT', 'okuma_gecmisi', NULL,
    CONCAT('kitap_id=', COALESCE(p_book_id, 'NULL'), '; hikaye_id=', COALESCE(p_story_id, 'NULL')));
END$$

DROP PROCEDURE IF EXISTS `sp_increment_story_views`$$
CREATE PROCEDURE `sp_increment_story_views`(IN p_actor_id INT, IN p_story_id INT)
BEGIN
  UPDATE `hikayeler` SET `goruntulenme` = `goruntulenme` + 1 WHERE `id` = p_story_id;
  CALL sp_wordnest_log(p_actor_id, 'UPDATE', 'hikayeler', p_story_id, 'Goruntulenme sayaci artirildi');
END$$

DROP PROCEDURE IF EXISTS `sp_toggle_story_like`$$
CREATE PROCEDURE `sp_toggle_story_like`(IN p_actor_id INT, IN p_story_id INT)
BEGIN
  DECLARE v_author_id INT DEFAULT NULL;
  IF NOT EXISTS (SELECT 1 FROM `hikayeler` WHERE `id` = p_story_id AND LOWER(TRIM(`durum`)) = 'onaylandi') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yayinlanmis hikaye bulunamadi';
  END IF;
  SELECT `kullanici_id` INTO v_author_id FROM `hikayeler` WHERE `id` = p_story_id LIMIT 1;
  IF EXISTS (SELECT 1 FROM `begeniler` WHERE `kullanici_id` = p_actor_id AND `hikaye_id` = p_story_id) THEN
    DELETE FROM `begeniler` WHERE `kullanici_id` = p_actor_id AND `hikaye_id` = p_story_id;
    CALL sp_wordnest_log(p_actor_id, 'LIKE_REMOVED', 'hikayeler', p_story_id, 'Hikaye begenisi kaldirildi');
  ELSE
    INSERT INTO `begeniler` (`kullanici_id`, `hikaye_id`) VALUES (p_actor_id, p_story_id);
    CALL sp_wordnest_log(p_actor_id, 'LIKE_ADDED', 'hikayeler', p_story_id, 'Hikaye begenildi');
    IF v_author_id <> p_actor_id THEN
      CALL sp_add_notification(p_actor_id, v_author_id, 'Hikâyene yeni bir beğeni geldi.', 'like', CONCAT('../hikayeler/oku.php?id=', p_story_id));
    END IF;
  END IF;
END$$
DROP PROCEDURE IF EXISTS `sp_rate_story`$$
CREATE PROCEDURE `sp_rate_story`(IN p_actor_id INT, IN p_story_id INT, IN p_rating TINYINT)
BEGIN
  DECLARE v_author_id INT DEFAULT NULL;
  DECLARE v_existing INT DEFAULT 0;
  IF p_rating IS NULL OR p_rating < 1 OR p_rating > 5 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Puan 1 ile 5 yildiz arasinda olmali';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM `hikayeler` WHERE `id` = p_story_id AND LOWER(TRIM(`durum`)) = 'onaylandi') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yayinlanmis hikaye bulunamadi';
  END IF;
  SELECT `kullanici_id` INTO v_author_id FROM `hikayeler` WHERE `id` = p_story_id LIMIT 1;
  SELECT COUNT(*) INTO v_existing FROM `hikaye_puanlari` WHERE `kullanici_id` = p_actor_id AND `hikaye_id` = p_story_id;
  INSERT INTO `hikaye_puanlari` (`kullanici_id`, `hikaye_id`, `puan`) VALUES (p_actor_id, p_story_id, p_rating)
  ON DUPLICATE KEY UPDATE `puan` = VALUES(`puan`), `olusturma_tarihi` = CURRENT_TIMESTAMP;
  CALL sp_wordnest_log(p_actor_id, 'STORY_RATED', 'hikayeler', p_story_id, CONCAT('puan=', p_rating));
  IF v_existing = 0 AND v_author_id <> p_actor_id THEN
    CALL sp_add_notification(p_actor_id, v_author_id, CONCAT('Hikâyene ', p_rating, ' yıldız puanı verildi.'), 'rating', CONCAT('../hikayeler/oku.php?id=', p_story_id));
  END IF;
END$$
DROP PROCEDURE IF EXISTS `sp_add_story_comment`$$
CREATE PROCEDURE `sp_add_story_comment`(IN p_actor_id INT, IN p_story_id INT, IN p_comment VARCHAR(2000))
BEGIN
  DECLARE v_author_id INT DEFAULT NULL;
  IF p_comment IS NULL OR CHAR_LENGTH(TRIM(p_comment)) = 0 OR CHAR_LENGTH(p_comment) > 2000 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yorum 1 ile 2000 karakter arasinda olmali';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM `hikayeler` WHERE `id` = p_story_id AND LOWER(TRIM(`durum`)) = 'onaylandi') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yayinlanmis hikaye bulunamadi';
  END IF;
  SELECT `kullanici_id` INTO v_author_id FROM `hikayeler` WHERE `id` = p_story_id LIMIT 1;
  INSERT INTO `yorumlar` (`kullanici_id`, `hikaye_id`, `yorum`, `durum`) VALUES (p_actor_id, p_story_id, TRIM(p_comment), 'onaylandi');
  CALL sp_wordnest_log(p_actor_id, 'COMMENT_ADDED', 'hikayeler', p_story_id, CONCAT('yorum_id=', LAST_INSERT_ID()));
  IF v_author_id <> p_actor_id THEN CALL sp_add_notification(p_actor_id, v_author_id, 'Hikâyene yeni bir yorum geldi.', 'comment', CONCAT('../hikayeler/oku.php?id=', p_story_id)); END IF;
END$$
DROP PROCEDURE IF EXISTS `sp_add_chapter_comment`$$
CREATE PROCEDURE `sp_add_chapter_comment`(IN p_actor_id INT, IN p_chapter_id INT, IN p_comment VARCHAR(2000))
BEGIN
  DECLARE v_story_id INT DEFAULT NULL;
  DECLARE v_author_id INT DEFAULT NULL;
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_story_id = NULL;
  IF p_comment IS NULL OR CHAR_LENGTH(TRIM(p_comment)) = 0 OR CHAR_LENGTH(p_comment) > 2000 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yorum 1 ile 2000 karakter arasinda olmali';
  END IF;
  SELECT h.`id`, h.`kullanici_id` INTO v_story_id, v_author_id FROM `bolumler` b JOIN `hikayeler` h ON h.`id` = b.`hikaye_id` WHERE b.`id` = p_chapter_id AND LOWER(TRIM(h.`durum`)) = 'onaylandi' LIMIT 1;
  IF v_story_id IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yayinlanmis bolum bulunamadi'; END IF;
  INSERT INTO `yorumlar` (`kullanici_id`, `hikaye_id`, `bolum_id`, `yorum`, `durum`) VALUES (p_actor_id, v_story_id, p_chapter_id, TRIM(p_comment), 'onaylandi');
  CALL sp_wordnest_log(p_actor_id, 'CHAPTER_COMMENT_ADDED', 'bolumler', p_chapter_id, CONCAT('yorum_id=', LAST_INSERT_ID()));
  IF v_author_id <> p_actor_id THEN CALL sp_add_notification(p_actor_id, v_author_id, 'Hikâyenin bir bölümüne yeni yorum geldi.', 'comment', CONCAT('../hikayeler/oku.php?id=', v_story_id)); END IF;
END$$
DROP PROCEDURE IF EXISTS `sp_delete_story_comment`$$
CREATE PROCEDURE `sp_delete_story_comment`(IN p_actor_id INT, IN p_comment_id BIGINT)
BEGIN
  DECLARE v_owner_id INT DEFAULT NULL;
  DECLARE v_story_id INT DEFAULT NULL;
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_owner_id = NULL;
  SELECT `kullanici_id`, `hikaye_id` INTO v_owner_id, v_story_id FROM `yorumlar` WHERE `id` = p_comment_id LIMIT 1;
  IF v_owner_id IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yorum bulunamadi'; END IF;
  IF v_owner_id <> p_actor_id AND NOT EXISTS (SELECT 1 FROM `kullanicilar` WHERE `id` = p_actor_id AND `rol` IN ('admin', 'root_admin')) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yorumu silme yetkisi yok';
  END IF;
  DELETE FROM `yorumlar` WHERE `id` = p_comment_id;
  CALL sp_wordnest_log(p_actor_id, 'COMMENT_DELETED', 'hikayeler', v_story_id, CONCAT('yorum_id=', p_comment_id));
END$$

DROP PROCEDURE IF EXISTS `sp_toggle_book_favorite`$$
CREATE PROCEDURE `sp_toggle_book_favorite`(IN p_actor_id INT, IN p_book_id INT)
BEGIN
  IF NOT EXISTS (SELECT 1 FROM `kitap_dosyalari` WHERE `id` = p_book_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kitap bulunamadi';
  END IF;
  IF EXISTS (SELECT 1 FROM `kitap_favorileri` WHERE `kullanici_id` = p_actor_id AND `kitap_id` = p_book_id) THEN
    DELETE FROM `kitap_favorileri` WHERE `kullanici_id` = p_actor_id AND `kitap_id` = p_book_id;
    CALL sp_wordnest_log(p_actor_id, 'BOOK_UNFAVORITED', 'kitap_dosyalari', p_book_id, 'Kitap favorilerden cikarildi');
  ELSE
    INSERT INTO `kitap_favorileri` (`kullanici_id`, `kitap_id`) VALUES (p_actor_id, p_book_id);
    CALL sp_wordnest_log(p_actor_id, 'BOOK_FAVORITED', 'kitap_dosyalari', p_book_id, 'Kitap favorilere eklendi');
  END IF;
END$$

DROP PROCEDURE IF EXISTS `sp_send_user_message`$$
CREATE PROCEDURE `sp_send_user_message`(IN p_sender_id INT, IN p_recipient_id INT, IN p_story_id INT, IN p_message VARCHAR(2000))
BEGIN
  DECLARE v_author_id INT DEFAULT NULL;
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_author_id = NULL;
  IF p_sender_id = p_recipient_id OR p_message IS NULL OR CHAR_LENGTH(TRIM(p_message)) = 0 OR CHAR_LENGTH(p_message) > 2000 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Mesaj alicisi veya metni gecersiz';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM `kullanicilar` WHERE `id` = p_sender_id AND `durum` = 1)
      OR NOT EXISTS (SELECT 1 FROM `kullanicilar` WHERE `id` = p_recipient_id AND `durum` = 1) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Aktif gonderen veya alici bulunamadi';
  END IF;
  IF p_story_id IS NOT NULL THEN
    SELECT `kullanici_id` INTO v_author_id FROM `hikayeler` WHERE `id` = p_story_id AND LOWER(TRIM(`durum`)) = 'onaylandi' LIMIT 1;
    IF v_author_id IS NULL OR v_author_id <> p_recipient_id THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yazar veya yayinlanmis hikaye bulunamadi';
    END IF;
  ELSEIF NOT EXISTS (SELECT 1 FROM `yazar_mesajlari` WHERE `gonderen_id` = p_recipient_id AND `alici_id` = p_sender_id)
      AND NOT EXISTS (SELECT 1 FROM `yazar_mesajlari` WHERE `gonderen_id` = p_sender_id AND `alici_id` = p_recipient_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yaniti yalnizca mevcut bir yazismaya gonderebilirsin';
  END IF;
  INSERT INTO `yazar_mesajlari` (`gonderen_id`, `alici_id`, `hikaye_id`, `mesaj`) VALUES (p_sender_id, p_recipient_id, p_story_id, TRIM(p_message));
  CALL sp_wordnest_log(p_sender_id, 'MESSAGE_SENT', 'yazar_mesajlari', LAST_INSERT_ID(), CONCAT('alici_id=', p_recipient_id));
  CALL sp_add_notification(p_sender_id, p_recipient_id, 'Yeni bir mesajın var.', 'message', 'mesajlar.php');
END$$

DROP PROCEDURE IF EXISTS `sp_mark_user_message_read`$$
CREATE PROCEDURE `sp_mark_user_message_read`(IN p_actor_id INT, IN p_message_id BIGINT)
BEGIN
  IF NOT EXISTS (SELECT 1 FROM `yazar_mesajlari` WHERE `id` = p_message_id AND `alici_id` = p_actor_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Mesaj bulunamadi veya yetki yok';
  END IF;
  UPDATE `yazar_mesajlari` SET `okundu` = 1 WHERE `id` = p_message_id AND `alici_id` = p_actor_id AND `okundu` = 0;
  IF ROW_COUNT() > 0 THEN CALL sp_wordnest_log(p_actor_id, 'MESSAGE_READ', 'yazar_mesajlari', p_message_id, 'Yazar mesaji okundu'); END IF;
END$$

DROP PROCEDURE IF EXISTS `sp_log_profanity_block`$$
CREATE PROCEDURE `sp_log_profanity_block`(IN p_actor_id INT, IN p_content_type VARCHAR(50))
BEGIN
  INSERT INTO `filtre_kayitlari` (`kullanici_id`, `icerik_turu`, `islem`, `aciklama`)
  VALUES (p_actor_id, p_content_type, 'engellendi', 'Argo ve hakaret filtresi engelledi');
  CALL sp_wordnest_log(p_actor_id, 'CONTENT_BLOCKED', 'filtre_kayitlari', LAST_INSERT_ID(), CONCAT('icerik_turu=', p_content_type));
END$$

DROP PROCEDURE IF EXISTS `sp_delete_user`$$
CREATE PROCEDURE `sp_delete_user`(IN p_actor_id INT, IN p_user_id INT)
BEGIN
  DECLARE v_done TINYINT DEFAULT 0;
  DECLARE v_story_id INT DEFAULT NULL;
  DECLARE v_last_story_id INT DEFAULT 0;
  DECLARE v_table VARCHAR(64);
  DECLARE v_column VARCHAR(64);
  DECLARE v_deleted INT DEFAULT 0;
  DECLARE user_columns CURSOR FOR
    SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME NOT IN ('kullanicilar', 'islem_kayitlari')
      AND COLUMN_NAME IN ('kullanici_id','user_id','uye_id','sahip_id','olusturan_id',
        'takip_eden_id','takip_edilen_id','gonderen_id','alici_id','raporlayan_id',
        'sikayet_eden_id','sikayet_edilen_id','hedef_kullanici_id')
    ORDER BY TABLE_NAME, ORDINAL_POSITION;
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = 1;
  IF NOT EXISTS (SELECT 1 FROM `kullanicilar` WHERE `id` = p_user_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kullanici bulunamadi';
  END IF;
  IF p_actor_id <> p_user_id AND NOT EXISTS (SELECT 1 FROM `kullanicilar` WHERE `id` = p_actor_id AND `rol` IN ('admin', 'root_admin')) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hesap silme yetkisi yok';
  END IF;
  IF p_actor_id <> p_user_id AND EXISTS (SELECT 1 FROM `kullanicilar` WHERE `id` = p_user_id AND `rol` IN ('admin', 'root_admin', 'moderator')) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yonetici hesabi bu ekrandan silinemez';
  END IF;
  story_loop: LOOP
    SELECT MIN(`id`) INTO v_story_id FROM `hikayeler`
      WHERE `kullanici_id` = p_user_id AND `id` > v_last_story_id;
    IF v_story_id IS NULL THEN LEAVE story_loop; END IF;
    IF p_actor_id = p_user_id THEN
      CALL sp_delete_story(p_actor_id, v_story_id, 0);
    ELSE
      CALL sp_delete_story(p_actor_id, v_story_id, 1);
    END IF;
    SET v_last_story_id = v_story_id;
  END LOOP;
  SET @wn_delete_user_id = p_user_id;
  OPEN user_columns;
  user_loop: LOOP
    FETCH user_columns INTO v_table, v_column;
    IF v_done = 1 THEN LEAVE user_loop; END IF;
    SET @wn_delete_sql = CONCAT('DELETE FROM `', v_table, '` WHERE `', v_column, '` = ?');
    PREPARE wn_user_delete_stmt FROM @wn_delete_sql;
    EXECUTE wn_user_delete_stmt USING @wn_delete_user_id;
    SET v_deleted = ROW_COUNT();
    DEALLOCATE PREPARE wn_user_delete_stmt;
    IF v_deleted > 0 THEN
      CALL sp_wordnest_log(p_actor_id, 'DELETE', v_table, NULL,
        CONCAT(v_column, '=', p_user_id, '; silinen_kayit=', v_deleted));
    END IF;
  END LOOP;
  CLOSE user_columns;
  DELETE FROM `kullanicilar` WHERE `id` = p_user_id;
  CALL sp_wordnest_log(p_actor_id, 'DELETE', 'kullanicilar', p_user_id, 'Hesap ve iliskili kayitlar silindi');
END$$
DELIMITER ;


