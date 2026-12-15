-- ------------------------------------------------------------------
-- پارسی بیت — ساختار دیتابیس SQLite (محیط توسعه/آزمایش)
-- اجرا: php bin/migrate.php
-- ------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `settings` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `name` TEXT NOT NULL UNIQUE,
    `value` TEXT NOT NULL DEFAULT '',
    `updated_at` TEXT NULL
);

CREATE TABLE IF NOT EXISTS `users` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `mobile` TEXT NOT NULL UNIQUE,
    `first_name` TEXT NOT NULL DEFAULT '',
    `last_name` TEXT NOT NULL DEFAULT '',
    `password_hash` TEXT NOT NULL,
    `role` TEXT NOT NULL DEFAULT 'user',
    `plan` TEXT NOT NULL DEFAULT 'free',
    `is_active` INTEGER NOT NULL DEFAULT 1,
    `font_weight` INTEGER NOT NULL DEFAULT 400,
    `chat_daily_limit` INTEGER NOT NULL DEFAULT 10,
    `api_daily_limit` INTEGER NOT NULL DEFAULT 10,
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL,
    `last_login_at` TEXT NULL
);

CREATE TABLE IF NOT EXISTS `remember_tokens` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `user_id` INTEGER NOT NULL,
    `selector` TEXT NOT NULL UNIQUE,
    `validator_hash` TEXT NOT NULL,
    `expires_at` TEXT NOT NULL,
    `created_at` TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS `idx_remember_user` ON `remember_tokens` (`user_id`);

CREATE TABLE IF NOT EXISTS `api_keys` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `user_id` INTEGER NOT NULL,
    `name` TEXT NOT NULL DEFAULT 'کلید اصلی',
    `token_prefix` TEXT NOT NULL DEFAULT '',
    `token_hash` TEXT NOT NULL UNIQUE,
    `token_enc` TEXT NULL,
    `is_active` INTEGER NOT NULL DEFAULT 1,
    `last_used_at` TEXT NULL,
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS `idx_api_keys_user` ON `api_keys` (`user_id`);

CREATE TABLE IF NOT EXISTS `providers` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `name_fa` TEXT NOT NULL,
    `slug` TEXT NOT NULL UNIQUE,
    `driver_type` TEXT NOT NULL DEFAULT 'openai',
    `base_url` TEXT NOT NULL DEFAULT '',
    `site_url` TEXT NOT NULL DEFAULT '',
    `extra_config` TEXT NULL,
    `is_active` INTEGER NOT NULL DEFAULT 1,
    `health_status` TEXT NOT NULL DEFAULT 'healthy',
    `cooldown_until` TEXT NULL,
    `consecutive_failures` INTEGER NOT NULL DEFAULT 0,
    `last_error_code` INTEGER NULL,
    `last_error_message` TEXT NULL,
    `sort_order` INTEGER NOT NULL DEFAULT 100,
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS `provider_keys` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `provider_id` INTEGER NOT NULL,
    `label` TEXT NOT NULL DEFAULT '',
    `key_enc` TEXT NOT NULL,
    `key_hint` TEXT NOT NULL DEFAULT '',
    `extra_config` TEXT NULL,
    `is_active` INTEGER NOT NULL DEFAULT 1,
    `health_status` TEXT NOT NULL DEFAULT 'healthy',
    `cooldown_until` TEXT NULL,
    `consecutive_failures` INTEGER NOT NULL DEFAULT 0,
    `last_error_code` INTEGER NULL,
    `last_error_message` TEXT NULL,
    `last_used_at` TEXT NULL,
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS `idx_keys_provider` ON `provider_keys` (`provider_id`, `is_active`);

CREATE TABLE IF NOT EXISTS `models` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `provider_id` INTEGER NOT NULL,
    `model_code` TEXT NOT NULL,
    `display_name` TEXT NOT NULL DEFAULT '',
    `display_name_fa` TEXT NOT NULL DEFAULT '',
    `supports_json` INTEGER NOT NULL DEFAULT 0,
    `supports_stream` INTEGER NOT NULL DEFAULT 1,
    `context_window` INTEGER NOT NULL DEFAULT 0,
    `max_output_tokens` INTEGER NOT NULL DEFAULT 0,
    `is_active` INTEGER NOT NULL DEFAULT 1,
    `is_direct` INTEGER NOT NULL DEFAULT 1,
    `health_status` TEXT NOT NULL DEFAULT 'healthy',
    `cooldown_until` TEXT NULL,
    `consecutive_failures` INTEGER NOT NULL DEFAULT 0,
    `last_error_code` INTEGER NULL,
    `last_error_message` TEXT NULL,
    `notes` TEXT NOT NULL DEFAULT '',
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS `idx_models_provider` ON `models` (`provider_id`, `is_active`);
CREATE INDEX IF NOT EXISTS `idx_models_code` ON `models` (`model_code`);

CREATE TABLE IF NOT EXISTS `categories` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `slug` TEXT NOT NULL UNIQUE,
    `name_fa` TEXT NOT NULL,
    `description` TEXT NOT NULL DEFAULT '',
    `is_active` INTEGER NOT NULL DEFAULT 1,
    `sort_order` INTEGER NOT NULL DEFAULT 100,
    `created_at` TEXT NOT NULL,
    `updated_at` TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS `category_models` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `category_id` INTEGER NOT NULL,
    `model_id` INTEGER NOT NULL,
    `priority` INTEGER NOT NULL DEFAULT 100,
    `created_at` TEXT NOT NULL,
    UNIQUE (`category_id`, `model_id`)
);
CREATE INDEX IF NOT EXISTS `idx_category_models` ON `category_models` (`category_id`, `priority`);

CREATE TABLE IF NOT EXISTS `logs` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `user_id` INTEGER NULL,
    `api_key_id` INTEGER NULL,
    `provider_id` INTEGER NULL,
    `provider_key_id` INTEGER NULL,
    `model_id` INTEGER NULL,
    `model_code` TEXT NOT NULL DEFAULT '',
    `virtual_model` TEXT NOT NULL DEFAULT '',
    `source` TEXT NOT NULL DEFAULT 'api',
    `status` TEXT NOT NULL DEFAULT 'success',
    `prompt` TEXT NOT NULL DEFAULT '',
    `response` TEXT NOT NULL DEFAULT '',
    `prompt_tokens` INTEGER NOT NULL DEFAULT 0,
    `completion_tokens` INTEGER NOT NULL DEFAULT 0,
    `total_tokens` INTEGER NOT NULL DEFAULT 0,
    `attempts` INTEGER NOT NULL DEFAULT 1,
    `duration_ms` INTEGER NOT NULL DEFAULT 0,
    `error_code` TEXT NULL,
    `error_message` TEXT NULL,
    `ip` TEXT NOT NULL DEFAULT '',
    `created_at` TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS `idx_logs_created` ON `logs` (`created_at`);
CREATE INDEX IF NOT EXISTS `idx_logs_user` ON `logs` (`user_id`, `id`);
CREATE INDEX IF NOT EXISTS `idx_logs_source` ON `logs` (`source`, `status`);

CREATE TABLE IF NOT EXISTS `usage_daily` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `user_id` INTEGER NOT NULL,
    `day` TEXT NOT NULL,
    `kind` TEXT NOT NULL DEFAULT 'api',
    `count` INTEGER NOT NULL DEFAULT 0,
    `updated_at` TEXT NOT NULL,
    UNIQUE (`user_id`, `day`, `kind`)
);
CREATE INDEX IF NOT EXISTS `idx_usage_day` ON `usage_daily` (`day`);
