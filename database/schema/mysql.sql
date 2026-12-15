-- ------------------------------------------------------------------
-- پارسی بیت — ساختار دیتابیس MySQL/MariaDB (هاست اشتراکی)
-- اجرا: php bin/migrate.php
-- ------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `settings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(64) NOT NULL,
    `value` TEXT NOT NULL,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_settings_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `mobile` VARCHAR(20) NOT NULL,
    `first_name` VARCHAR(80) NOT NULL DEFAULT '',
    `last_name` VARCHAR(120) NOT NULL DEFAULT '',
    `password_hash` VARCHAR(255) NOT NULL,
    `role` VARCHAR(16) NOT NULL DEFAULT 'user',
    `plan` VARCHAR(16) NOT NULL DEFAULT 'free',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `font_weight` SMALLINT UNSIGNED NOT NULL DEFAULT 400,
    `chat_daily_limit` INT UNSIGNED NOT NULL DEFAULT 10,
    `api_daily_limit` INT UNSIGNED NOT NULL DEFAULT 10,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    `last_login_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_users_mobile` (`mobile`),
    KEY `idx_users_role` (`role`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `remember_tokens` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `selector` VARCHAR(32) NOT NULL,
    `validator_hash` VARCHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_remember_selector` (`selector`),
    KEY `idx_remember_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `api_keys` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(80) NOT NULL DEFAULT '',
    `token_prefix` VARCHAR(24) NOT NULL DEFAULT '',
    `token_hash` CHAR(64) NOT NULL,
    `token_enc` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `last_used_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_api_keys_hash` (`token_hash`),
    KEY `idx_api_keys_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `providers` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name_fa` VARCHAR(160) NOT NULL,
    `slug` VARCHAR(64) NOT NULL,
    `driver_type` VARCHAR(32) NOT NULL DEFAULT 'openai',
    `base_url` VARCHAR(255) NOT NULL DEFAULT '',
    `site_url` VARCHAR(255) NOT NULL DEFAULT '',
    `extra_config` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `health_status` VARCHAR(16) NOT NULL DEFAULT 'healthy',
    `cooldown_until` DATETIME NULL,
    `consecutive_failures` INT UNSIGNED NOT NULL DEFAULT 0,
    `last_error_code` INT NULL,
    `last_error_message` TEXT NULL,
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 100,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_providers_slug` (`slug`),
    KEY `idx_providers_active` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `provider_keys` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `provider_id` INT UNSIGNED NOT NULL,
    `label` VARCHAR(80) NOT NULL DEFAULT '',
    `key_enc` TEXT NOT NULL,
    `key_hint` VARCHAR(64) NOT NULL DEFAULT '',
    `extra_config` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `health_status` VARCHAR(16) NOT NULL DEFAULT 'healthy',
    `cooldown_until` DATETIME NULL,
    `consecutive_failures` INT UNSIGNED NOT NULL DEFAULT 0,
    `last_error_code` INT NULL,
    `last_error_message` TEXT NULL,
    `last_used_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_keys_provider` (`provider_id`, `is_active`, `health_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `models` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `provider_id` INT UNSIGNED NOT NULL,
    `model_code` VARCHAR(200) NOT NULL,
    `display_name` VARCHAR(200) NOT NULL DEFAULT '',
    `display_name_fa` VARCHAR(200) NOT NULL DEFAULT '',
    `supports_json` TINYINT(1) NOT NULL DEFAULT 0,
    `supports_stream` TINYINT(1) NOT NULL DEFAULT 1,
    `context_window` INT UNSIGNED NOT NULL DEFAULT 0,
    `max_output_tokens` INT UNSIGNED NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `is_direct` TINYINT(1) NOT NULL DEFAULT 1,
    `health_status` VARCHAR(16) NOT NULL DEFAULT 'healthy',
    `cooldown_until` DATETIME NULL,
    `consecutive_failures` INT UNSIGNED NOT NULL DEFAULT 0,
    `last_error_code` INT NULL,
    `last_error_message` TEXT NULL,
    `notes` TEXT NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_models_provider` (`provider_id`, `is_active`),
    KEY `idx_models_code` (`model_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug` VARCHAR(64) NOT NULL,
    `name_fa` VARCHAR(160) NOT NULL,
    `description` VARCHAR(500) NOT NULL DEFAULT '',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 100,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `category_models` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_id` INT UNSIGNED NOT NULL,
    `model_id` INT UNSIGNED NOT NULL,
    `priority` INT UNSIGNED NOT NULL DEFAULT 100,
    `created_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_category_model` (`category_id`, `model_id`),
    KEY `idx_category_priority` (`category_id`, `priority`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NULL,
    `api_key_id` INT UNSIGNED NULL,
    `provider_id` INT UNSIGNED NULL,
    `provider_key_id` INT UNSIGNED NULL,
    `model_id` INT UNSIGNED NULL,
    `model_code` VARCHAR(200) NOT NULL DEFAULT '',
    `virtual_model` VARCHAR(64) NOT NULL DEFAULT '',
    `source` VARCHAR(16) NOT NULL DEFAULT 'api',
    `status` VARCHAR(16) NOT NULL DEFAULT 'success',
    `prompt` MEDIUMTEXT NOT NULL,
    `response` MEDIUMTEXT NOT NULL,
    `prompt_tokens` INT UNSIGNED NOT NULL DEFAULT 0,
    `completion_tokens` INT UNSIGNED NOT NULL DEFAULT 0,
    `total_tokens` INT UNSIGNED NOT NULL DEFAULT 0,
    `attempts` INT UNSIGNED NOT NULL DEFAULT 1,
    `duration_ms` INT UNSIGNED NOT NULL DEFAULT 0,
    `error_code` VARCHAR(64) NULL,
    `error_message` VARCHAR(1000) NULL,
    `ip` VARCHAR(45) NOT NULL DEFAULT '',
    `created_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_logs_created` (`created_at`),
    KEY `idx_logs_user` (`user_id`, `id`),
    KEY `idx_logs_source` (`source`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `usage_daily` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `day` DATE NOT NULL,
    `kind` VARCHAR(16) NOT NULL DEFAULT 'api',
    `count` INT UNSIGNED NOT NULL DEFAULT 0,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_usage_day` (`user_id`, `day`, `kind`),
    KEY `idx_usage_day` (`day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
