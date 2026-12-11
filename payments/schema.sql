-- Explicit, additive payment migration. Never import player rows.

CREATE TABLE IF NOT EXISTS `web_payment_methods` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `display_name` varchar(100) NOT NULL,
  `bank_code` varchar(30) NOT NULL,
  `bank_bin` varchar(12) DEFAULT NULL,
  `bank_account_number` varchar(40) NOT NULL,
  `bank_account_name` varchar(150) NOT NULL,
  `verification_mode` enum('manual','trusted_provider') NOT NULL DEFAULT 'manual',
  `provider_code` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime(3) NOT NULL DEFAULT current_timestamp(3),
  `updated_at` datetime(3) NOT NULL DEFAULT current_timestamp(3) ON UPDATE current_timestamp(3),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_web_payment_methods_code` (`code`),
  KEY `idx_web_payment_methods_active` (`is_active`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `web_products` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sku` varchar(64) NOT NULL,
  `name` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `price_vnd` bigint(20) unsigned NOT NULL,
  `max_quantity_per_order` int(10) unsigned NOT NULL DEFAULT 1,
  `status` enum('draft','active','hidden','archived') NOT NULL DEFAULT 'draft',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `starts_at` datetime(3) DEFAULT NULL,
  `ends_at` datetime(3) DEFAULT NULL,
  `revision` int(10) unsigned NOT NULL DEFAULT 1,
  `created_at` datetime(3) NOT NULL DEFAULT current_timestamp(3),
  `updated_at` datetime(3) NOT NULL DEFAULT current_timestamp(3) ON UPDATE current_timestamp(3),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_web_products_sku` (`sku`),
  KEY `idx_web_products_active` (`status`,`sort_order`),
  CONSTRAINT `chk_web_products_price` CHECK (`price_vnd` > 0),
  CONSTRAINT `chk_web_products_quantity` CHECK (`max_quantity_per_order` >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `web_orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_code` varchar(48) NOT NULL,
  `game_account_id` int(11) NOT NULL,
  `game_player_id` int(11) DEFAULT NULL,
  `total_vnd` bigint(20) unsigned NOT NULL,
  `status` enum('pending_payment','paid','pending_delivery','completed','expired','cancelled','failed','refund_pending','refunded') NOT NULL DEFAULT 'pending_payment',
  `expires_at` datetime(3) NOT NULL,
  `paid_at` datetime(3) DEFAULT NULL,
  `completed_at` datetime(3) DEFAULT NULL,
  `cancelled_at` datetime(3) DEFAULT NULL,
  `notes_internal` varchar(500) DEFAULT NULL,
  `version` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime(3) NOT NULL DEFAULT current_timestamp(3),
  `updated_at` datetime(3) NOT NULL DEFAULT current_timestamp(3) ON UPDATE current_timestamp(3),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_web_orders_code` (`order_code`),
  KEY `idx_web_orders_account_created` (`game_account_id`,`created_at`),
  KEY `idx_web_orders_status_expiry` (`status`,`expires_at`),
  CONSTRAINT `chk_web_orders_total` CHECK (`total_vnd` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `web_order_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `sku_snapshot` varchar(64) NOT NULL,
  `name_snapshot` varchar(180) NOT NULL,
  `unit_price_vnd` bigint(20) unsigned NOT NULL,
  `quantity` int(10) unsigned NOT NULL,
  `line_total_vnd` bigint(20) unsigned NOT NULL,
  `created_at` datetime(3) NOT NULL DEFAULT current_timestamp(3),
  PRIMARY KEY (`id`),
  KEY `idx_web_order_items_order` (`order_id`),
  KEY `idx_web_order_items_product` (`product_id`),
  CONSTRAINT `fk_web_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `web_orders` (`id`),
  CONSTRAINT `fk_web_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `web_products` (`id`),
  CONSTRAINT `chk_web_order_items_quantity` CHECK (`quantity` > 0),
  CONSTRAINT `chk_web_order_items_total` CHECK (`unit_price_vnd` > 0 and `line_total_vnd` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `web_order_rewards` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_item_id` bigint(20) unsigned NOT NULL,
  `reward_code_snapshot` varchar(64) NOT NULL,
  `game_item_template_id_snapshot` int(11) DEFAULT NULL,
  `quantity_snapshot` bigint(20) unsigned NOT NULL,
  `target_type_snapshot` enum('account','player') NOT NULL,
  `item_options_snapshot_json` longtext DEFAULT NULL,
  `created_at` datetime(3) NOT NULL DEFAULT current_timestamp(3),
  PRIMARY KEY (`id`),
  KEY `idx_web_order_rewards_item` (`order_item_id`),
  CONSTRAINT `fk_web_order_rewards_item` FOREIGN KEY (`order_item_id`) REFERENCES `web_order_items` (`id`),
  CONSTRAINT `chk_web_order_rewards_quantity` CHECK (`quantity_snapshot` > 0),
  CONSTRAINT `chk_web_order_rewards_json` CHECK (`item_options_snapshot_json` is null or json_valid(`item_options_snapshot_json`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `web_bank_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payment_method_id` bigint(20) unsigned DEFAULT NULL,
  `source_provider` varchar(50) NOT NULL,
  `source_transaction_key` varchar(160) NOT NULL,
  `bank_reference` varchar(160) DEFAULT NULL,
  `direction` enum('credit','debit') NOT NULL,
  `amount_vnd` bigint(20) unsigned NOT NULL,
  `transfer_content` varchar(255) DEFAULT NULL,
  `transaction_at` datetime(3) NOT NULL,
  `verification_status` enum('manual_pending','verified','rejected') NOT NULL DEFAULT 'manual_pending',
  `created_at` datetime(3) NOT NULL DEFAULT current_timestamp(3),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_web_bank_transactions_source` (`source_provider`,`source_transaction_key`),
  KEY `idx_web_bank_transactions_content` (`transfer_content`(80)),
  KEY `idx_web_bank_transactions_method_time` (`payment_method_id`,`transaction_at`),
  KEY `idx_web_bank_transactions_review` (`verification_status`,`transaction_at`),
  CONSTRAINT `fk_web_bank_transactions_method` FOREIGN KEY (`payment_method_id`) REFERENCES `web_payment_methods` (`id`),
  CONSTRAINT `chk_web_bank_transactions_amount` CHECK (`amount_vnd` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `web_payment_attempts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `payment_method_id` bigint(20) unsigned NOT NULL,
  `attempt_code` varchar(48) NOT NULL,
  `transfer_content` varchar(80) NOT NULL,
  `expected_amount_vnd` bigint(20) unsigned NOT NULL,
  `bank_code_snapshot` varchar(30) NOT NULL,
  `bank_account_number_snapshot` varchar(40) NOT NULL,
  `bank_account_name_snapshot` varchar(150) NOT NULL,
  `qr_payload` text DEFAULT NULL,
  `status` enum('created','waiting','matched','expired','failed','cancelled') NOT NULL DEFAULT 'created',
  `expires_at` datetime(3) NOT NULL,
  `matched_at` datetime(3) DEFAULT NULL,
  `created_at` datetime(3) NOT NULL DEFAULT current_timestamp(3),
  `updated_at` datetime(3) NOT NULL DEFAULT current_timestamp(3) ON UPDATE current_timestamp(3),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_web_payment_attempts_code` (`attempt_code`),
  UNIQUE KEY `uq_web_payment_attempts_content` (`transfer_content`),
  KEY `idx_web_payment_attempts_order` (`order_id`),
  KEY `idx_web_payment_attempts_method` (`payment_method_id`),
  KEY `idx_web_payment_attempts_expiry` (`status`,`expires_at`),
  CONSTRAINT `fk_web_payment_attempts_method` FOREIGN KEY (`payment_method_id`) REFERENCES `web_payment_methods` (`id`),
  CONSTRAINT `fk_web_payment_attempts_order` FOREIGN KEY (`order_id`) REFERENCES `web_orders` (`id`),
  CONSTRAINT `chk_web_payment_attempts_amount` CHECK (`expected_amount_vnd` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `web_payment_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `provider_code` varchar(50) NOT NULL,
  `event_key` varchar(160) NOT NULL,
  `event_type` varchar(80) NOT NULL,
  `external_reference` varchar(160) DEFAULT NULL,
  `signature_valid` tinyint(1) NOT NULL DEFAULT 0,
  `processing_status` enum('received','verified','processed','ignored','rejected','error') NOT NULL DEFAULT 'received',
  `safe_payload_json` longtext DEFAULT NULL,
  `payload_sha256` char(64) DEFAULT NULL,
  `error_code` varchar(100) DEFAULT NULL,
  `received_at` datetime(3) NOT NULL DEFAULT current_timestamp(3),
  `processed_at` datetime(3) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_web_payment_events_provider_key` (`provider_code`,`event_key`),
  KEY `idx_web_payment_events_status_time` (`processing_status`,`received_at`),
  CONSTRAINT `chk_web_payment_events_json` CHECK (`safe_payload_json` is null or json_valid(`safe_payload_json`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `web_payment_matches` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `payment_attempt_id` bigint(20) unsigned NOT NULL,
  `bank_transaction_id` bigint(20) unsigned NOT NULL,
  `matched_amount_vnd` bigint(20) unsigned NOT NULL,
  `match_method` enum('automatic','manual') NOT NULL,
  `match_status` enum('pending_review','confirmed','rejected') NOT NULL DEFAULT 'pending_review',
  `reviewed_by_game_account_id` int(11) DEFAULT NULL,
  `review_notes` varchar(500) DEFAULT NULL,
  `matched_at` datetime(3) NOT NULL DEFAULT current_timestamp(3),
  `reviewed_at` datetime(3) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_web_payment_matches_bank_transaction` (`bank_transaction_id`),
  UNIQUE KEY `uq_web_payment_matches_payment_attempt` (`payment_attempt_id`),
  KEY `idx_web_payment_matches_order` (`order_id`),
  KEY `idx_web_payment_matches_status` (`match_status`,`matched_at`),
  CONSTRAINT `fk_web_payment_matches_attempt` FOREIGN KEY (`payment_attempt_id`) REFERENCES `web_payment_attempts` (`id`),
  CONSTRAINT `fk_web_payment_matches_bank` FOREIGN KEY (`bank_transaction_id`) REFERENCES `web_bank_transactions` (`id`),
  CONSTRAINT `fk_web_payment_matches_order` FOREIGN KEY (`order_id`) REFERENCES `web_orders` (`id`),
  CONSTRAINT `chk_web_payment_matches_amount` CHECK (`matched_amount_vnd` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `web_reward_deliveries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_reward_id` bigint(20) unsigned NOT NULL,
  `game_account_id` int(11) NOT NULL,
  `game_player_id` int(11) DEFAULT NULL,
  `delivery_key` varchar(80) NOT NULL,
  `status` enum('pending','processing','retry','delivered','failed','cancelled') NOT NULL DEFAULT 'pending',
  `attempt_count` int(10) unsigned NOT NULL DEFAULT 0,
  `next_retry_at` datetime(3) DEFAULT NULL,
  `last_error_code` varchar(120) DEFAULT NULL,
  `game_receipt_id` varchar(120) DEFAULT NULL,
  `created_at` datetime(3) NOT NULL DEFAULT current_timestamp(3),
  `updated_at` datetime(3) NOT NULL DEFAULT current_timestamp(3) ON UPDATE current_timestamp(3),
  `delivered_at` datetime(3) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_web_reward_deliveries_reward` (`order_reward_id`),
  UNIQUE KEY `uq_web_reward_deliveries_key` (`delivery_key`),
  KEY `idx_web_reward_deliveries_account` (`game_account_id`,`created_at`),
  KEY `idx_web_reward_deliveries_retry` (`status`,`next_retry_at`),
  CONSTRAINT `fk_web_reward_deliveries_reward` FOREIGN KEY (`order_reward_id`) REFERENCES `web_order_rewards` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `web_delivery_attempts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `delivery_id` bigint(20) unsigned NOT NULL,
  `request_id` varchar(80) NOT NULL,
  `attempt_number` int(10) unsigned NOT NULL,
  `result` enum('sent','acknowledged','retryable_error','terminal_error','timeout') NOT NULL DEFAULT 'sent',
  `server_response_code` varchar(120) DEFAULT NULL,
  `created_at` datetime(3) NOT NULL DEFAULT current_timestamp(3),
  `finished_at` datetime(3) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_web_delivery_attempts_request` (`request_id`),
  UNIQUE KEY `uq_web_delivery_attempts_sequence` (`delivery_id`,`attempt_number`),
  CONSTRAINT `fk_web_delivery_attempts_delivery` FOREIGN KEY (`delivery_id`) REFERENCES `web_reward_deliveries` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `web_game_delivery_receipts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `delivery_key` varchar(80) NOT NULL,
  `game_account_id` int(11) NOT NULL,
  `game_player_id` int(11) DEFAULT NULL,
  `reward_code` varchar(64) NOT NULL,
  `game_item_template_id` int(11) DEFAULT NULL,
  `quantity` bigint(20) unsigned NOT NULL,
  `status` enum('reserved','applied','failed') NOT NULL DEFAULT 'reserved',
  `result_code` varchar(120) DEFAULT NULL,
  `reserved_at` datetime(3) NOT NULL DEFAULT current_timestamp(3),
  `applied_at` datetime(3) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_web_game_delivery_receipts_key` (`delivery_key`),
  KEY `idx_web_game_receipts_game_account` (`game_account_id`,`reserved_at`),
  CONSTRAINT `chk_web_game_receipts_quantity` CHECK (`quantity` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `web_audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `actor_game_account_id` int(11) DEFAULT NULL,
  `actor_type` enum('user','admin','system','payment_provider','game_server') NOT NULL,
  `action` varchar(100) NOT NULL,
  `target_type` varchar(48) DEFAULT NULL,
  `target_id` varchar(80) DEFAULT NULL,
  `request_id` varchar(64) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `details_json` longtext DEFAULT NULL,
  `created_at` datetime(3) NOT NULL DEFAULT current_timestamp(3),
  PRIMARY KEY (`id`),
  KEY `idx_web_audit_actor_time` (`actor_game_account_id`,`created_at`),
  KEY `idx_web_audit_target` (`target_type`,`target_id`),
  KEY `idx_web_audit_action_time` (`action`,`created_at`),
  CONSTRAINT `chk_web_audit_json` CHECK (`details_json` is null or json_valid(`details_json`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;