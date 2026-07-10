-- Table for Users
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `phone` VARCHAR(20) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `balance` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
  `commission` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
  `vip_status` VARCHAR(20) NOT NULL DEFAULT 'Regular',
  `vip_expiry` DATETIME DEFAULT NULL,
  `is_admin` TINYINT(1) NOT NULL DEFAULT 0,
  `status` VARCHAR(20) NOT NULL DEFAULT 'Active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `two_factor` TINYINT(1) DEFAULT 0,
  `avatar` VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table for Payment Gateways
CREATE TABLE IF NOT EXISTS `gateways` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL,
  `logo` VARCHAR(255) DEFAULT NULL, -- Path to image or icon name
  `type` ENUM('deposit', 'withdraw', 'both') NOT NULL DEFAULT 'both',
  `currency` VARCHAR(10) NOT NULL DEFAULT 'BDT',
  `rate` DECIMAL(10, 4) NOT NULL DEFAULT 1.0000, -- 1 USD = X BDT
  `charge_percent` DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
  `charge_fixed` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `min_limit` DECIMAL(15, 2) NOT NULL DEFAULT 100.00,
  `max_limit` DECIMAL(15, 2) NOT NULL DEFAULT 50000.00,
  `account_number` VARCHAR(255) NOT NULL, -- e.g. Admin Bkash Agent number
  `instructions` TEXT DEFAULT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'Active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table for Balance Requests (Deposits)
CREATE TABLE IF NOT EXISTS `balance_requests` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `gateway_id` INT NOT NULL,
  `amount` DECIMAL(15, 2) NOT NULL,
  `charge` DECIMAL(15, 2) NOT NULL,
  `payable` DECIMAL(15, 2) NOT NULL,
  `sender_number` VARCHAR(100) DEFAULT NULL,
  `transaction_id` VARCHAR(100) NOT NULL UNIQUE,
  `status` ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
  `admin_feedback` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`gateway_id`) REFERENCES `gateways`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table for Withdrawal Requests
CREATE TABLE IF NOT EXISTS `withdrawal_requests` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `gateway_id` INT NOT NULL,
  `balance_type` ENUM('main', 'commission') NOT NULL DEFAULT 'main',
  `amount` DECIMAL(15, 2) NOT NULL,
  `charge` DECIMAL(15, 2) NOT NULL,
  `receive_amount` DECIMAL(15, 2) NOT NULL,
  `receiver_number_or_address` VARCHAR(255) NOT NULL,
  `status` ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
  `admin_feedback` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`gateway_id`) REFERENCES `gateways`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table for Transactions (History ledger)
CREATE TABLE IF NOT EXISTS `transactions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `type` VARCHAR(20) NOT NULL, -- e.g. 'deposit', 'withdraw', 'transfer_send', 'transfer_receive', 'vip_upgrade'
  `amount` DECIMAL(15, 2) NOT NULL,
  `charge` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
  `post_balance` DECIMAL(15, 2) NOT NULL,
  `txid` VARCHAR(50) NOT NULL UNIQUE,
  `description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table for Support Tickets / User Requests
CREATE TABLE IF NOT EXISTS `user_requests` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('Pending', 'Answered', 'Closed') NOT NULL DEFAULT 'Pending',
  `admin_reply` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table for Password Resets
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(100) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table for Saved User Payment Gateways / Methods
CREATE TABLE IF NOT EXISTS `user_gateways` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `gateway_name` VARCHAR(50) NOT NULL, -- e.g. bKash, Nagad, Rocket
  `account_type` VARCHAR(50) NOT NULL, -- e.g. Personal, Agent, Merchant
  `owner_name` VARCHAR(100) DEFAULT NULL,
  `account_number` VARCHAR(100) DEFAULT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'Deactive',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table for KYC Submissions
CREATE TABLE IF NOT EXISTS `kyc_submissions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `address` VARCHAR(255) NOT NULL,
  `document_type` VARCHAR(50) NOT NULL,
  `document_number` VARCHAR(100) NOT NULL,
  `front_image` VARCHAR(255) NOT NULL,
  `back_image` VARCHAR(255) NOT NULL,
  `status` ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
  `admin_feedback` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table for Feedbacks
CREATE TABLE IF NOT EXISTS `feedbacks` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `rating` INT NOT NULL,
  `message` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed Initial Users (Default Customer & Admin)
INSERT INTO `users` (`id`, `username`, `full_name`, `email`, `phone`, `password`, `balance`, `commission`, `vip_status`, `is_admin`, `status`) VALUES
(1, 'rahul', 'MD Rahul Islam', 'mdrahulislammri@gmail.com', '01789456321', '$2y$10$ZHIs784dsbkqmoCPR7pRp.rGGJcGKnpxU5qDeQT..XYBSyHtdDZg6', 50000.00, 1250.00, 'Bronze', 0, 'Active'),
(2, 'admin', 'System Administrator', 'admin@ewallet.com', '01700000000', '$2y$12$w.eLgqSf4GAsboDaB/cix.cEhr8ZBpnVmIygyxx8bYQr2ZlQ.jEtO', 0.00, 0.00, 'Regular', 1, 'Active');

-- Seed Initial Payment Gateways
INSERT INTO `gateways` (`id`, `name`, `logo`, `currency`, `min_limit`, `max_limit`, `charge_percent`, `charge_fixed`, `account_number`, `instructions`, `type`, `status`) VALUES
(1, 'bKash Personal', 'bkash.jpg', 'BDT', 20000.00, 50000.00, 0.00, 0.00, '01357059230', 'অনুগ্রহ করে শুধুমাত্র Send Money অথবা Cash In অপশন ব্যবহার করুন।', 'both', 'Active'),
(2, 'Nagad Personal', 'nagad.jpg', 'BDT', 20000.00, 50000.00, 0.00, 0.00, '01357059230', 'অনুগ্রহ করে শুধুমাত্র Send Money অথবা Cash In অপশন ব্যবহার করুন।', 'both', 'Active'),
(3, 'Rocket Personal', 'rocket.jpg', 'BDT', 20000.00, 50000.00, 0.00, 0.00, '01357059230', 'অনুগ্রহ করে শুধুমাত্র Send Money অথবা Cash In অপশন ব্যবহার করুন।', 'both', 'Active'),
(4, 'Binance Pay', 'binance.jpg', 'BDT', 20000.00, 50000.00, 0.00, 0.00, '01357059230', 'অনুগ্রহ করে শুধুমাত্র Send Money অথবা Cash In অপশন ব্যবহার করুন।', 'both', 'Active');

-- Table for System Settings (Telegram bot, etc.)
CREATE TABLE IF NOT EXISTS `settings` (
  `id`            INT AUTO_INCREMENT PRIMARY KEY,
  `setting_key`   VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT,
  `updated_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed default settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('telegram_bot_token', ''),
('telegram_chat_id',   ''),
('telegram_enabled',   '0');
-- Table for User Notifications
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
