<?php
/**
 * BiharElection Admin Authentication & System Helper
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';

// Timezone Setup
date_default_timezone_set('Asia/Kolkata');

/**
 * Get MySQLi connection for admin scripts or fallback to PDO wrapper
 */
function getAdminDB() {
    static $conn = null;
    if ($conn !== null) {
        return $conn;
    }

    try {
        $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    } catch (Throwable $e) {
        $conn = null;
    }

    if (!$conn || $conn->connect_error) {
        // Local fallback attempt if default Laragon credentials
        try {
            $conn = @new mysqli('localhost', 'root', '', DB_NAME);
        } catch (Throwable $e) {
            $conn = null;
        }
        if (!$conn || $conn->connect_error) {
            try {
                $tmp = @new mysqli('localhost', 'root', '');
                if ($tmp && !$tmp->connect_error) {
                    $tmp->query("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    $conn = @new mysqli('localhost', 'root', '', DB_NAME);
                }
            } catch (Throwable $e) {
                $conn = null;
            }
        }
    }

    if ($conn && !$conn->connect_error) {
        try {
            $conn->set_charset(DB_CHARSET);
            $conn->query("SET time_zone = '+05:30'");
        } catch (Throwable $e) {
            error_log("DB charset/timezone warning in admin: " . $e->getMessage());
        }
        try {
            initAdminTables($conn);
        } catch (Throwable $e) {
            error_log("initAdminTables warning in admin: " . $e->getMessage());
        }
        return $conn;
    }

    $conn = null;
    return null;
}

/**
 * Ensure necessary admin tables exist
 */
function initAdminTables($conn) {
    if (!$conn) return;

    // Admin Users Table
    $conn->query("CREATE TABLE IF NOT EXISTS `admin_users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(100) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `name` VARCHAR(150) NOT NULL,
        `email` VARCHAR(150) DEFAULT NULL,
        `mobile` VARCHAR(20) DEFAULT NULL,
        `reset_otp` VARCHAR(255) DEFAULT NULL,
        `reset_otp_expiry` DATETIME DEFAULT NULL,
        `role` VARCHAR(50) DEFAULT 'admin',
        `status` VARCHAR(20) DEFAULT 'ACTIVE',
        `last_login` DATETIME DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    foreach ([
        'mobile' => "VARCHAR(20) DEFAULT NULL AFTER `email`",
        'reset_otp' => "VARCHAR(255) DEFAULT NULL AFTER `mobile`",
        'reset_otp_expiry' => "DATETIME DEFAULT NULL AFTER `reset_otp`",
    ] as $colName => $colDef) {
        $chkCol = $conn->query("SHOW COLUMNS FROM `admin_users` LIKE '{$colName}'");
        if ($chkCol && $chkCol->num_rows === 0) {
            @$conn->query("ALTER TABLE `admin_users` ADD COLUMN `{$colName}` {$colDef}");
        }
    }

    // Check if default admin exists
    $chk = $conn->query("SELECT id FROM `admin_users` WHERE `username` = 'admin'");
    if ($chk && $chk->num_rows === 0) {
        $init_pass = defined('DEFAULT_ADMIN_PASS') ? DEFAULT_ADMIN_PASS : 'Admin@ChangeMe2026';
        $default_pwd = password_hash($init_pass, PASSWORD_DEFAULT);
        $conn->query("INSERT INTO `admin_users` (`username`, `password`, `name`, `email`, `role`, `status`) 
                      VALUES ('admin', '$default_pwd', 'Bihar Election Admin', 'admin@biharelection.com', 'superadmin', 'ACTIVE')");
    }

    // Contacts / Leads Table
    $conn->query("CREATE TABLE IF NOT EXISTS `contacts` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(150) NOT NULL,
        `mobile` VARCHAR(50) NOT NULL,
        `email` VARCHAR(150) DEFAULT NULL,
        `district` VARCHAR(100) DEFAULT NULL,
        `constituency` VARCHAR(100) DEFAULT NULL,
        `inquiry_type` VARCHAR(100) DEFAULT 'GENERAL',
        `message` TEXT DEFAULT NULL,
        `status` VARCHAR(50) DEFAULT 'NEW',
        `notes` TEXT DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Advertisements Table
    $conn->query("CREATE TABLE IF NOT EXISTS `advertisements` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `product_type` VARCHAR(100) NOT NULL,
        `client_name` VARCHAR(150) NOT NULL,
        `contact_phone` VARCHAR(50) NOT NULL,
        `contact_email` VARCHAR(150) DEFAULT NULL,
        `target_entity` VARCHAR(100) DEFAULT NULL,
        `amount` DECIMAL(10,2) DEFAULT 0.00,
        `banner_url` VARCHAR(255) DEFAULT NULL,
        `status` VARCHAR(50) DEFAULT 'PENDING',
        `start_date` DATE DEFAULT NULL,
        `end_date` DATE DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Auto-repair advertisements.id if missing AUTO_INCREMENT (prevents id=0 rows on live)
    $adCol = $conn->query("SHOW COLUMNS FROM `advertisements` LIKE 'id'");
    if ($adCol && ($adColRow = $adCol->fetch_assoc())) {
        if (stripos((string)($adColRow['Extra'] ?? ''), 'auto_increment') === false) {
            $zeroChk = $conn->query("SELECT COUNT(*) AS c FROM `advertisements` WHERE `id` = 0");
            if ($zeroChk && ($zr = $zeroChk->fetch_assoc()) && (int)$zr['c'] > 0) {
                $maxRes = $conn->query("SELECT COALESCE(MAX(`id`), 0) + 1 AS next_id FROM `advertisements`");
                $nextId = ($maxRes && ($mr = $maxRes->fetch_assoc())) ? max(1, (int)$mr['next_id']) : 1;
                $conn->query("UPDATE `advertisements` SET `id` = {$nextId} WHERE `id` = 0");
            }
            @$conn->query("ALTER TABLE `advertisements` MODIFY `id` INT NOT NULL AUTO_INCREMENT");
        }
    }

    // WhatsApp Subscribers Table
    $conn->query("CREATE TABLE IF NOT EXISTS `whatsapp_subscribers` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `phone_number` VARCHAR(50) NOT NULL UNIQUE,
        `district` VARCHAR(100) DEFAULT NULL,
        `is_active` TINYINT(1) DEFAULT 1,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Panchayat Samiti (Tier-2 Block Level) Table
    $conn->query("CREATE TABLE IF NOT EXISTS `panchayat_samiti` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `district` VARCHAR(100) NOT NULL,
        `district_slug` VARCHAR(100) NOT NULL,
        `block` VARCHAR(100) NOT NULL,
        `pramukh_name` VARCHAR(150) DEFAULT NULL,
        `up_pramukh_name` VARCHAR(150) DEFAULT NULL,
        `gender` VARCHAR(20) DEFAULT 'Male',
        `category` VARCHAR(50) DEFAULT 'सामान्य वर्ग',
        `mobile` VARCHAR(50) DEFAULT NULL,
        `address` TEXT DEFAULT NULL,
        `tenure` VARCHAR(50) DEFAULT '2021-2026',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (`district`),
        INDEX (`block`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Panchayat Samiti Members (Tier-2 Territorial Members 2021) Table
    $conn->query("CREATE TABLE IF NOT EXISTS `panchayat_samiti_member_2021` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `sl_no` INT DEFAULT NULL,
        `post` VARCHAR(100) DEFAULT 'पंचायत समिति के सदस्य',
        `district` VARCHAR(100) NOT NULL,
        `district_hi` VARCHAR(100) DEFAULT NULL,
        `district_slug` VARCHAR(100) DEFAULT NULL,
        `block` VARCHAR(100) NOT NULL,
        `panchayat` VARCHAR(150) NOT NULL,
        `territory_no` VARCHAR(50) DEFAULT NULL,
        `reservation_status` VARCHAR(100) DEFAULT NULL,
        `candidate_name` VARCHAR(150) NOT NULL,
        `father_husband_name` VARCHAR(150) DEFAULT NULL,
        `gender` VARCHAR(20) DEFAULT NULL,
        `age` INT DEFAULT NULL,
        `category` VARCHAR(100) DEFAULT NULL,
        `address` TEXT DEFAULT NULL,
        `mobile` VARCHAR(50) DEFAULT NULL,
        `photo_url` VARCHAR(255) DEFAULT NULL,
        `affidavit_url` VARCHAR(255) DEFAULT NULL,
        `tenure` VARCHAR(50) DEFAULT '2021-2026',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (`district`),
        INDEX (`district_slug`),
        INDEX (`block`),
        INDEX (`panchayat`),
        INDEX (`candidate_name`),
        INDEX (`territory_no`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Gram Panchayat Ward Members 2021-2026 Table
    $conn->query("CREATE TABLE IF NOT EXISTS `ward_21_26` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `sl_no` INT DEFAULT NULL,
        `post` VARCHAR(100) DEFAULT 'ग्राम पंचायत के सदस्य',
        `district` VARCHAR(100) NOT NULL,
        `district_hi` VARCHAR(100) DEFAULT NULL,
        `district_slug` VARCHAR(100) DEFAULT NULL,
        `block` VARCHAR(100) NOT NULL,
        `panchayat` VARCHAR(150) NOT NULL,
        `ward_no` VARCHAR(50) DEFAULT NULL,
        `territory_no` VARCHAR(50) DEFAULT NULL,
        `reservation_status` VARCHAR(100) DEFAULT NULL,
        `candidate_name` VARCHAR(150) NOT NULL,
        `father_husband_name` VARCHAR(150) DEFAULT NULL,
        `gender` VARCHAR(20) DEFAULT NULL,
        `age` INT DEFAULT NULL,
        `category` VARCHAR(100) DEFAULT NULL,
        `address` TEXT DEFAULT NULL,
        `mobile` VARCHAR(50) DEFAULT NULL,
        `photo_url` VARCHAR(255) DEFAULT NULL,
        `affidavit_url` VARCHAR(255) DEFAULT NULL,
        `tenure` VARCHAR(50) DEFAULT '2021-2026',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (`district`),
        INDEX (`district_slug`),
        INDEX (`block`),
        INDEX (`panchayat`),
        INDEX (`ward_no`),
        INDEX (`candidate_name`),
        INDEX (`territory_no`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Gram Kutchery Panch Members 2021-2026 Table
    $conn->query("CREATE TABLE IF NOT EXISTS `panch_21_26` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `sl_no` INT DEFAULT NULL,
        `post` VARCHAR(100) DEFAULT 'ग्राम कचहरी के पंच',
        `district` VARCHAR(100) NOT NULL,
        `district_hi` VARCHAR(100) DEFAULT NULL,
        `district_slug` VARCHAR(100) DEFAULT NULL,
        `block` VARCHAR(100) NOT NULL,
        `panchayat` VARCHAR(150) NOT NULL,
        `ward_no` VARCHAR(50) DEFAULT NULL,
        `territory_no` VARCHAR(50) DEFAULT NULL,
        `reservation_status` VARCHAR(100) DEFAULT NULL,
        `candidate_name` VARCHAR(150) NOT NULL,
        `father_husband_name` VARCHAR(150) DEFAULT NULL,
        `gender` VARCHAR(20) DEFAULT NULL,
        `age` INT DEFAULT NULL,
        `category` VARCHAR(100) DEFAULT NULL,
        `address` TEXT DEFAULT NULL,
        `mobile` VARCHAR(50) DEFAULT NULL,
        `photo_url` VARCHAR(255) DEFAULT NULL,
        `affidavit_url` VARCHAR(255) DEFAULT NULL,
        `tenure` VARCHAR(50) DEFAULT '2021-2026',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (`district`),
        INDEX (`district_slug`),
        INDEX (`block`),
        INDEX (`panchayat`),
        INDEX (`ward_no`),
        INDEX (`candidate_name`),
        INDEX (`territory_no`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Public Registered Users / Citizens Table
    $conn->query("CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(150) DEFAULT NULL,
        `full_name` VARCHAR(100) DEFAULT NULL,
        `mobile` VARCHAR(20) NOT NULL UNIQUE,
        `whatsapp` VARCHAR(20) DEFAULT NULL,
        `email` VARCHAR(100) DEFAULT NULL,
        `password` VARCHAR(255) DEFAULT NULL,
        `password_hash` VARCHAR(255) DEFAULT NULL,
        `role` VARCHAR(50) DEFAULT 'voter',
        `type` VARCHAR(50) DEFAULT 'USER',
        `district` VARCHAR(100) DEFAULT NULL,
        `constituency` VARCHAR(100) DEFAULT NULL,
        `panchayat` VARCHAR(150) DEFAULT NULL,
        `business_name` VARCHAR(150) DEFAULT NULL,
        `designation` VARCHAR(100) DEFAULT NULL,
        `profession_category` VARCHAR(100) DEFAULT NULL,
        `specialization` VARCHAR(255) DEFAULT NULL,
        `education` VARCHAR(150) DEFAULT NULL,
        `gender` VARCHAR(20) DEFAULT NULL,
        `dob` DATE DEFAULT NULL,
        `languages` VARCHAR(255) DEFAULT NULL,
        `experience_years` VARCHAR(50) DEFAULT NULL,
        `office_hours` VARCHAR(150) DEFAULT NULL,
        `address` TEXT DEFAULT NULL,
        `pincode` VARCHAR(10) DEFAULT NULL,
        `bio` TEXT DEFAULT NULL,
        `about` TEXT DEFAULT NULL,
        `profile_image` VARCHAR(255) DEFAULT NULL,
        `profile_photo` VARCHAR(255) DEFAULT NULL,
        `photo` VARCHAR(255) DEFAULT NULL,
        `username_handle` VARCHAR(50) DEFAULT NULL,
        `public_url` VARCHAR(255) DEFAULT NULL,
        `profile_visibility` VARCHAR(20) DEFAULT 'PUBLIC',
        `mobile_visibility` VARCHAR(20) DEFAULT 'PUBLIC',
        `email_visibility` VARCHAR(20) DEFAULT 'PUBLIC',
        `address_visibility` VARCHAR(20) DEFAULT 'PUBLIC',
        `linkedin` VARCHAR(255) DEFAULT NULL,
        `twitter` VARCHAR(255) DEFAULT NULL,
        `facebook` VARCHAR(255) DEFAULT NULL,
        `instagram` VARCHAR(255) DEFAULT NULL,
        `status` VARCHAR(20) DEFAULT 'ACTIVE',
        `otp_code` VARCHAR(20) DEFAULT NULL,
        `otp_expiry` DATETIME DEFAULT NULL,
        `is_mobile_verified` TINYINT(1) DEFAULT 0,
        `mobile_status` VARCHAR(20) DEFAULT 'UNVERIFIED',
        `email_status` VARCHAR(20) DEFAULT 'UNVERIFIED',
        `last_login` TIMESTAMP NULL DEFAULT NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX (`mobile`),
        INDEX (`email`),
        INDEX (`district`),
        INDEX (`role`),
        INDEX (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Blog & Editorial Posts Table
    $conn->query("CREATE TABLE IF NOT EXISTS `posts` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `title` VARCHAR(500) NOT NULL,
        `slug` VARCHAR(300) NOT NULL,
        `excerpt` TEXT NULL,
        `content` LONGTEXT NULL,
        `featured_image` VARCHAR(500) NULL,
        `categories` VARCHAR(255) NULL,
        `tags` TEXT NULL,
        `author_name` VARCHAR(100) DEFAULT 'Bihar Election Editorial Team',
        `status` VARCHAR(20) DEFAULT 'published',
        `views_count` INT DEFAULT 0,
        `published_at` DATETIME NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_slug` (`slug`),
        INDEX `idx_published_at` (`published_at`),
        INDEX `idx_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Categories Table
    $conn->query("CREATE TABLE IF NOT EXISTS `categories` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(150) NOT NULL,
        `slug` VARCHAR(150) NOT NULL UNIQUE,
        `description` TEXT NULL,
        `posts_count` INT DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Site Updates & Datewise Bulletins Table
    $conn->query("CREATE TABLE IF NOT EXISTS `site_updates` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `update_date` DATE NOT NULL,
        `update_time` TIME DEFAULT '00:00:00',
        `title` VARCHAR(255) NOT NULL,
        `title_hi` VARCHAR(255) DEFAULT NULL,
        `category` VARCHAR(100) DEFAULT 'General Update',
        `target_scope` VARCHAR(150) DEFAULT 'Bihar Statewide',
        `description` TEXT DEFAULT NULL,
        `url` VARCHAR(255) DEFAULT NULL,
        `priority` VARCHAR(20) DEFAULT 'normal',
        `is_pinned` TINYINT(1) DEFAULT 0,
        `status` VARCHAR(20) DEFAULT 'published',
        `author` VARCHAR(100) DEFAULT 'Admin Editorial',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_update_date` (`update_date`),
        INDEX `idx_category` (`category`),
        INDEX `idx_priority` (`priority`),
        INDEX `idx_status` (`status`),
        INDEX `idx_pinned` (`is_pinned`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Seed sample datewise site updates if empty
    $chk_su = $conn->query("SELECT id FROM `site_updates` LIMIT 1");
    if ($chk_su && $chk_su->num_rows === 0) {
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $two_days_ago = date('Y-m-d', strtotime('-2 days'));
        $conn->query("INSERT INTO `site_updates` (`update_date`, `update_time`, `title`, `title_hi`, `category`, `target_scope`, `description`, `url`, `priority`, `is_pinned`, `status`) VALUES
        ('$today', '18:30:00', 'Vidhan Parishad: 6 Graduates & 6 Teachers Constituency Guides Launched', 'विधान परिषद: 6 स्नातक एवं 6 शिक्षक निर्वाचन क्षेत्र डायरेक्टरी गाइड प्रकाशित', 'MLC Election 2026', 'Bihar Statewide', 'Launched dedicated portals for 6 Graduates and 6 Teachers constituencies with interactive district finders, Form 18/19 voter manuals, and 2026 biennial election updates.', '/graduates-constituency', 'important', 1, 'published'),
        ('$today', '14:15:00', '2026 Biennial Election Hub & ECI Gazette Reference Released', '2026 द्विवार्षिक चुनाव हब एवं गजट अधिसूचना अपडेट', 'ECI Gazette & Notification', 'Patna, Tirhut, Darbhanga, Kosi, Saran', 'Comprehensive election hub covering 4 Graduates and 4 Teachers seats with polling on 23 Oct 2026 and counting on 27 Oct 2026.', '/vidhan-parishad-election', 'breaking', 1, 'published'),
        ('$yesterday', '11:00:00', 'MLC 75 Members Roster & 2026 Biennial Vacancy Remarks Updated', 'एमएलसी 75 सदस्यों की रोस्टर सूची एवं 2026 द्विवार्षिक चुनाव रिक्तियां अपडेट', 'Constituency & Candidate Data', 'Bihar Legislative Council', 'Updated sitting member profiles and vacancy status across all council seats undergoing 2026 election.', '/mlc', 'normal', 0, 'published'),
        ('$two_days_ago', '16:45:00', 'Voter Registration Form 18 & Form 19 Portal Integration Guide', 'मतदाता पंजीकरण फॉर्म 18 एवं फॉर्म 19 पोर्टल एकीकरण गाइड', 'Voter Registration', 'Bihar Statewide', 'Detailed steps for graduate and teacher electors to submit Form 18 and Form 19 online on voters.eci.gov.in and offline to ERO.', '/teachers-constituency', 'important', 0, 'published')");
    }

    // Seed panchayat_samiti from panchayat_samiti_2016 if table empty
    $chk_ps = $conn->query("SELECT id FROM `panchayat_samiti` LIMIT 1");
    if ($chk_ps && $chk_ps->num_rows === 0) {
        $conn->query("INSERT INTO `panchayat_samiti` (`district`, `district_slug`, `block`, `pramukh_name`, `up_pramukh_name`, `tenure`)
                      SELECT `district`, `district_slug`, `block`, `pramukh_2016`, `up_pramukh_2016`, '2021-2026' FROM `panchayat_samiti_2016`");
    }
}

// Global sanitization function
function sanitize($data) {
    $conn = getAdminDB();
    if ($conn) {
        return mysqli_real_escape_string($conn, htmlspecialchars(trim((string)$data)));
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['admin_auth']) && $_SESSION['admin_auth'] === true;
}

// Require admin login
function requireAdmin() {
    if (!isAdmin()) {
        header("Location: login.php");
        exit();
    }
}

// Flash messaging
function flash($name, $message = '', $class = 'alert alert-success') {
    if (!empty($message)) {
        $_SESSION[$name] = $message;
        $_SESSION[$name . '_class'] = $class;
    } elseif (isset($_SESSION[$name])) {
        $class = !empty($_SESSION[$name . '_class']) ? $_SESSION[$name . '_class'] : 'alert alert-success';
        echo '<div class="' . $class . ' alert-dismissible fade show" role="alert">' . 
             htmlspecialchars($_SESSION[$name]) . 
             '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
        unset($_SESSION[$name]);
        unset($_SESSION[$name . '_class']);
    }
}

// Format Currency in INR
function formatINR($amount) {
    return '₹' . number_format((float)$amount, 2);
}
