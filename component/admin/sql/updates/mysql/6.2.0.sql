CREATE TABLE IF NOT EXISTS `#__csc_overrides` (
  `dataset` VARCHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `record_key` VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `field` VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `value` LONGTEXT DEFAULT NULL,
  `modified_by` INT UNSIGNED NOT NULL,
  `modified_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`dataset`, `record_key`, `field`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
