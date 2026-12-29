CREATE TABLE IF NOT EXISTS `#__csc_import_queue` (
  `id` tinyint unsigned NOT NULL,
  `token` char(32) NOT NULL DEFAULT '',
  `source` varchar(8) NOT NULL DEFAULT '',
  `phase` varchar(12) NOT NULL DEFAULT 'idle',
  `attempts` tinyint unsigned NOT NULL DEFAULT 0,
  `progress` bigint unsigned NOT NULL DEFAULT 0,
  `total` bigint unsigned NOT NULL DEFAULT 0,
  `release_tag` varchar(100) NOT NULL DEFAULT '',
  `error` text DEFAULT NULL,
  `queued_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `installed_source` varchar(8) NOT NULL DEFAULT '',
  `installed_release_tag` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
