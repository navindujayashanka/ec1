<?php
// Makes sure extra tables (offers and claims) exist even on an older DB import
declare(strict_types=1);

function ensure_extended_schema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `offers` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `title` VARCHAR(160) NOT NULL,
              `badge` VARCHAR(60) NOT NULL DEFAULT 'LIMITED OFFER',
              `subtitle` VARCHAR(255) NOT NULL,
              `coupon_code` VARCHAR(40) DEFAULT NULL,
              `discount_text` VARCHAR(60) NOT NULL DEFAULT 'UP TO 50% OFF',
              `theme_gradient` VARCHAR(180) NOT NULL DEFAULT 'linear-gradient(135deg, #ec4899 0%, #f59e0b 100%)',
              `icon` VARCHAR(60) NOT NULL DEFAULT 'fa-gift',
              `link_url` VARCHAR(255) NOT NULL DEFAULT 'category.php?flash=1',
              `is_active` TINYINT(1) NOT NULL DEFAULT 1,
              `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `after_sales_claims` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `claim_number` VARCHAR(40) NOT NULL,
              `order_id` INT UNSIGNED NOT NULL,
              `user_id` INT UNSIGNED NOT NULL,
              `type` ENUM('refund','warranty') NOT NULL DEFAULT 'refund',
              `reason` VARCHAR(160) NOT NULL,
              `description` TEXT NOT NULL,
              `refund_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
              `evidence_image` VARCHAR(255) DEFAULT NULL,
              `status` ENUM('submitted','under_review','approved','processing','completed','rejected') NOT NULL DEFAULT 'submitted',
              `resolution_note` VARCHAR(255) DEFAULT NULL,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_claim_number` (`claim_number`),
              KEY `idx_claims_order` (`order_id`),
              KEY `idx_claims_user` (`user_id`),
              CONSTRAINT `fk_claims_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
              CONSTRAINT `fk_claims_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `claim_tracking_logs` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `claim_id` INT UNSIGNED NOT NULL,
              `status` VARCHAR(40) NOT NULL,
              `note` VARCHAR(255) NOT NULL,
              `updated_by` INT UNSIGNED DEFAULT NULL,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_ctl_claim` (`claim_id`),
              CONSTRAINT `fk_ctl_claim` FOREIGN KEY (`claim_id`) REFERENCES `after_sales_claims` (`id`) ON DELETE CASCADE,
              CONSTRAINT `fk_ctl_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
        // Add province & district columns for Sri Lankan addresses if missing
        $cols = $pdo->query("SHOW COLUMNS FROM `addresses` LIKE 'province'")->fetch();
        if (!$cols) {
            $pdo->exec("ALTER TABLE `addresses` ADD COLUMN `province` VARCHAR(80) DEFAULT NULL AFTER `street_address`, ADD COLUMN `district` VARCHAR(80) DEFAULT NULL AFTER `province`");
        }
        $oCols = $pdo->query("SHOW COLUMNS FROM `orders` LIKE 'province'")->fetch();
        if (!$oCols) {
            $pdo->exec("ALTER TABLE `orders` ADD COLUMN `province` VARCHAR(80) DEFAULT NULL AFTER `shipping_address`, ADD COLUMN `district` VARCHAR(80) DEFAULT NULL AFTER `province`");
        }

        // Add 'staff' role to users.role enum if missing
        $roleCol = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'role'")->fetch();
        if ($roleCol && !str_contains((string)($roleCol['Type'] ?? ''), "'staff'")) {
            $pdo->exec("ALTER TABLE `users` MODIFY `role` ENUM('customer','seller','rider','staff','admin') NOT NULL DEFAULT 'customer'");
        }
    } catch (Throwable $e) {
        error_log('ensure_extended_schema: ' . $e->getMessage());
    }
}

function get_claim_status_meta(string $status): array
{
    return match ($status) {
        'submitted'    => ['label' => 'Submitted',             'badge' => 'amber',   'step' => 1],
        'under_review' => ['label' => 'Under Review',          'badge' => 'cyan',    'step' => 2],
        'approved'     => ['label' => 'Approved / Inspection', 'badge' => 'indigo',  'step' => 3],
        'processing'   => ['label' => 'Processing',            'badge' => 'magenta', 'step' => 4],
        'completed'    => ['label' => 'Completed',             'badge' => 'green',   'step' => 5],
        'rejected'     => ['label' => 'Rejected',              'badge' => 'red',     'step' => 0],
        default        => ['label' => ucfirst($status),        'badge' => 'slate',   'step' => 1],
    };
}
