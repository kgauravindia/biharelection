<?php
/**
 * BiharElection.com - Global Platform Configuration & Database Provider
 */

define('SITE_NAME', 'Bihar Election');
define('SITE_TAGLINE', 'Bihar\'s Premier Election Data & Political Intelligence Platform');
define('APP_VERSION', '3.3');
define('SITE_VERSION', '3.3');

// =========================================================================
// Environment & Dynamic Base URL (Online Production vs Offline Localhost)
// =========================================================================
$serverHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$isLocalEnv = in_array($serverHost, ['localhost', '127.0.0.1', '::1']) 
    || (function_exists('str_ends_with') && (str_ends_with($serverHost, '.test') || str_ends_with($serverHost, '.local') || str_ends_with($serverHost, '.laragon')))
    || (substr($serverHost, -5) === '.test' || substr($serverHost, -6) === '.local');

define('IS_LOCAL', $isLocalEnv);

if ($isLocalEnv) {
    // Offline / Localhost / Laragon Environment
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') 
        || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) 
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    $protocol = $isHttps ? 'https://' : 'http://';
    
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $reqUri = str_replace('\\', '/', $_SERVER['REQUEST_URI'] ?? '');
    
    $basePath = '';
    // If accessed via localhost or 127.0.0.1, default subfolder is /biharelection
    if (in_array($serverHost, ['localhost', '127.0.0.1', '::1']) || strpos($scriptDir, '/biharelection') !== false || strpos($reqUri, '/biharelection') !== false) {
        if (!str_ends_with($serverHost, '.test') && !str_ends_with($serverHost, '.local') && !str_ends_with($serverHost, '.laragon')) {
            $basePath = '/biharelection';
        }
    }
    $computedBase = rtrim($protocol . $serverHost . $basePath, '/');
} else {
    // Online / Live Production Environment
    $computedBase = 'https://biharelection.com';
}

if (!defined('SITE_URL')) {
    define('SITE_URL', $computedBase);
}
if (!defined('BASE_URL')) {
    define('BASE_URL', SITE_URL);
}

/**
 * Universal Base URL helper function
 * Usage: base_url('assets/image/logo.png') -> http://localhost/biharelection/assets/image/logo.png
 *
 * @param string $path
 * @return string
 */
function base_url(string $path = ''): string {
    if (empty($path)) {
        return SITE_URL;
    }
    return SITE_URL . '/' . ltrim($path, '/');
}

// Official Channels & Social Media
define('WHATSAPP_CHANNEL_URL', 'https://whatsapp.com/channel/0029VaoSYQlBadmZzfwQMy0q');
define('INSTAGRAM_URL', 'https://instagram.com/BiharElectionAI');
define('FACEBOOK_URL', 'https://facebook.com/BiharElectionAI');
define('TWITTER_URL', 'https://x.com/BiharElectionAI');
define('YOUTUBE_URL', 'https://youtube.com/@BiharElectionAI');
define('TELEGRAM_URL', 'https://t.me/BiharElectionAI');

define('CONTACT_PHONE', '+91 98765 43210');
define('CONTACT_EMAIL', 'contact@biharelection.com');

// =========================================================================
// Load Local / Environment Configuration Overrides (if present)
// =========================================================================
if (file_exists(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

// Google AdSense Configuration
if (!defined('GOOGLE_ADS_ENABLED')) define('GOOGLE_ADS_ENABLED', filter_var(getenv('GOOGLE_ADS_ENABLED') !== false ? getenv('GOOGLE_ADS_ENABLED') : 'true', FILTER_VALIDATE_BOOLEAN));
if (!defined('GOOGLE_ADSENSE_CLIENT')) define('GOOGLE_ADSENSE_CLIENT', getenv('GOOGLE_ADSENSE_CLIENT') ?: 'ca-pub-1272970612043134');
if (!defined('GOOGLE_AD_SLOT_HEADER')) define('GOOGLE_AD_SLOT_HEADER', getenv('GOOGLE_AD_SLOT_HEADER') ?: '3341828567');
if (!defined('GOOGLE_AD_SLOT_INFEED')) define('GOOGLE_AD_SLOT_INFEED', getenv('GOOGLE_AD_SLOT_INFEED') ?: '3341828567');
if (!defined('GOOGLE_AD_SLOT_SIDEBAR')) define('GOOGLE_AD_SLOT_SIDEBAR', getenv('GOOGLE_AD_SLOT_SIDEBAR') ?: '3341828567');
if (!defined('GOOGLE_AD_SLOT_TABLE')) define('GOOGLE_AD_SLOT_TABLE', getenv('GOOGLE_AD_SLOT_TABLE') ?: '3341828567');
if (!defined('GOOGLE_AD_SLOT_FOOTER')) define('GOOGLE_AD_SLOT_FOOTER', getenv('GOOGLE_AD_SLOT_FOOTER') ?: '3341828567');

// SMS Gateway & DLT Template Configuration (OfferPlant Engine)
if (!defined('SMS_AUTH_KEY')) define('SMS_AUTH_KEY', getenv('SMS_AUTH_KEY') ?: 'b0e99bea1fa7d15e27e1c5fd8e3c868');
if (!defined('SMS_SENDER_ID')) define('SMS_SENDER_ID', getenv('SMS_SENDER_ID') ?: 'BIHELE');
if (!defined('SMS_TEMPLATE_NAME')) define('SMS_TEMPLATE_NAME', getenv('SMS_TEMPLATE_NAME') ?: 'BIHELE_OTP');
if (!defined('SMS_API_URL')) define('SMS_API_URL', getenv('SMS_API_URL') ?: 'http://msg.morg.in/rest/services/sendSMS/sendGroupSms');
if (!defined('SMS_OTP_TEMPLATE')) define('SMS_OTP_TEMPLATE', getenv('SMS_OTP_TEMPLATE') ?: "Dear {#var#},\nYour OTP / EVC / Password is: {#var#}\nVisit https://biharelection.com\n  \nRegards\nBIHELE\nOfferPlant");

if (!defined('DEFAULT_ADMIN_PASS')) define('DEFAULT_ADMIN_PASS', getenv('DEFAULT_ADMIN_PASS') ?: 'Admin@ChangeMe2026');

// Database Credentials
if (!defined('IS_LOCAL') || !IS_LOCAL) {
    if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
    if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: 'u216129624_biharelection');
    if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: 'u216129624_biharelection');
    if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'Election@@2026');
    if (!defined('DB_CHARSET')) define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');
} else {
    if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
    if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: 'biharelection_db');
    if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: 'root');
    if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
    if (!defined('DB_CHARSET')) define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');
}

// Load SMS helper
if (file_exists(__DIR__ . '/includes/sms_helper.php')) {
    require_once __DIR__ . '/includes/sms_helper.php';
}

// Load Caste Census Data Provider
if (file_exists(__DIR__ . '/includes/caste_data.php')) {
    require_once __DIR__ . '/includes/caste_data.php';
}

// Load Bihar Acts Data Provider (1937 - 2026)
if (file_exists(__DIR__ . '/includes/acts_data.php')) {
    require_once __DIR__ . '/includes/acts_data.php';
}

// Load Upload Validation Helper
if (file_exists(__DIR__ . '/includes/upload_helper.php')) {
    require_once __DIR__ . '/includes/upload_helper.php';
}

class Database {
    private static $pdo = null;
    private static $connectionAttempted = false;

    public static function getConnection() {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        if (self::$connectionAttempted) {
            return null;
        }

        self::$connectionAttempted = true;

        try {
            $host = defined('DB_HOST') ? DB_HOST : 'localhost';
            $dbname = defined('DB_NAME') ? DB_NAME : '';
            $user = defined('DB_USER') ? DB_USER : 'root';
            $pass = defined('DB_PASS') ? DB_PASS : '';
            $charset = defined('DB_CHARSET') ? DB_CHARSET : 'utf8mb4';

            if (empty($dbname)) {
                return null;
            }

            $dsn = "mysql:host=" . $host . ";dbname=" . $dbname . ";charset=" . $charset;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            self::$pdo = new PDO($dsn, $user, $pass, $options);
            try {
                self::$pdo->exec("SET time_zone = '+05:30'");
            } catch (Throwable $tzEx) {
                // Ignore if server disallows time_zone change
            }
            return self::$pdo;
        } catch (Throwable $e) {
            // Local fallback attempt if on local machine
            if (defined('IS_LOCAL') && IS_LOCAL) {
                try {
                    $dsn = "mysql:host=localhost;dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
                    self::$pdo = new PDO($dsn, 'root', '', [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]);
                    return self::$pdo;
                } catch (Throwable $e2) {}
            }
            error_log('Database connection error: ' . $e->getMessage());
            return null;
        }
    }
}

/**
 * DataCache - High Performance File & Memory Cache Engine
 * Dramatically reduces database queries, eliminates duplicate lookups, and boosts page loads.
 */
class DataCache {
    private static $cacheDir = null;
    private static $memory = [];
    private static $enabled = true;

    public static function getCacheDir(): string {
        if (self::$cacheDir === null) {
            self::$cacheDir = __DIR__ . '/cache';
            if (!is_dir(self::$cacheDir)) {
                @mkdir(self::$cacheDir, 0755, true);
                $htaccess = self::$cacheDir . '/.htaccess';
                if (!file_exists($htaccess)) {
                    @file_put_contents($htaccess, "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n");
                }
            }
        }
        return self::$cacheDir;
    }

    public static function get(string $key, $default = null) {
        if (!self::$enabled) return $default;
        if (array_key_exists($key, self::$memory)) {
            return self::$memory[$key];
        }
        $file = self::getCacheDir() . '/' . md5($key) . '.cache';
        if (!file_exists($file)) {
            return $default;
        }
        $content = @file_get_contents($file);
        if ($content === false || strlen($content) < 10) {
            return $default;
        }
        $expires = (int)substr($content, 0, 10);
        if ($expires > 0 && time() > $expires) {
            @unlink($file);
            return $default;
        }
        $raw = substr($content, 10);
        $data = @unserialize($raw);
        if ($data === false && $raw !== serialize(false)) {
            return $default;
        }
        self::$memory[$key] = $data;
        return $data;
    }

    public static function set(string $key, $value, int $ttl = 86400): bool {
        if (!self::$enabled) return false;
        self::$memory[$key] = $value;
        $file = self::getCacheDir() . '/' . md5($key) . '.cache';
        $expires = $ttl > 0 ? (time() + $ttl) : 0;
        $payload = sprintf('%010d', $expires) . serialize($value);
        return (bool)@file_put_contents($file, $payload, LOCK_EX);
    }

    public static function remember(string $key, int $ttl, callable $callback) {
        $cached = self::get($key);
        if ($cached !== null) {
            return $cached;
        }
        $value = $callback();
        if ($value !== null) {
            self::set($key, $value, $ttl);
        }
        return $value;
    }

    public static function delete(string $key): void {
        unset(self::$memory[$key]);
        $file = self::getCacheDir() . '/' . md5($key) . '.cache';
        if (file_exists($file)) {
            @unlink($file);
        }
    }

    public static function flush(): int {
        self::$memory = [];
        $files = @glob(self::getCacheDir() . '/*.cache');
        $count = 0;
        if ($files) {
            foreach ($files as $f) {
                if (@unlink($f)) {
                    $count++;
                }
            }
        }
        return $count;
    }

    public static function stats(): array {
        $files = @glob(self::getCacheDir() . '/*.cache') ?: [];
        $bytes = 0;
        foreach ($files as $f) {
            $bytes += (int)@filesize($f);
        }
        return [
            'count' => count($files),
            'bytes' => $bytes,
            'size_kb' => round($bytes / 1024, 2),
            'memory_items' => count(self::$memory)
        ];
    }
}

class DataProvider {
    private static $districts = null;
    private static $constituencies = null;
    private static $candidates = null;
    private static $panchayats = null;
    private static $mukhiya = null;
    private static $sarpanch = null;
    private static $panchayatSummary = null;
    private static $zilaMembers = null;
    private static $zilaOfficials = null;
    private static $zilaSummary = null;
    private static $zila2016 = null;
    private static $panchayatSamiti2016 = null;
    private static $mukhiyas2016 = null;
    private static $mpsLokSabha = null;
    private static $mpsRajyaSabha = null;
    private static $mlcs = null;
    private static $mlas2015 = null;
    private static $news = null;
    private static $censusBihar = null;
    private static $censusDistricts = null;
    private static $censusSubDistricts = null;

    public static function getDistricts() {
        if (self::$districts !== null) {
            return self::$districts;
        }
        self::$districts = DataCache::remember('provider_districts', 86400, function() {
            $pdo = Database::getConnection();
            if (!$pdo) return [];
            try {
                $stmt = $pdo->query("SELECT * FROM districts ORDER BY id ASC");
                if ($stmt) {
                    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    if (!empty($rows)) {
                        foreach ($rows as &$r) {
                            if (isset($r['ac_list']) && is_string($r['ac_list'])) {
                                $r['ac_list'] = json_decode($r['ac_list'], true) ?: [];
                            }
                        }
                        return $rows;
                    }
                }
            } catch (Throwable $e) {
                error_log("Error fetching districts: " . $e->getMessage());
            }
            return [];
        });
        return self::$districts ?: [];
    }

    public static function getDistrictBySlug($slug) {
        if (empty($slug)) return null;
        $slugClean = strtolower(trim((string)$slug));
        $slugClean = preg_replace('/^ac-/', '', $slugClean);
        $districts = self::getDistricts();
        foreach ($districts as $d) {
            $dSlug = strtolower($d['slug'] ?? '');
            $dName = strtolower(str_replace(' ', '-', $d['name'] ?? ''));
            $dHq = strtolower(str_replace(' ', '-', $d['headquarters'] ?? ''));
            if ($dSlug === $slugClean || $dName === $slugClean || $dHq === $slugClean) {
                return $d;
            }
        }
        // Aliases & HQ mapping (e.g. chapra / chhapra -> saran)
        if ($slugClean === 'chapra' || $slugClean === 'chhapra') {
            foreach ($districts as $d) {
                if (($d['slug'] ?? '') === 'saran') return $d;
            }
        }
        return null;
    }

    public static function getConstituencies() {
        if (self::$constituencies !== null) {
            return self::$constituencies;
        }
        self::$constituencies = DataCache::remember('provider_constituencies', 86400, function() {
            $pdo = Database::getConnection();
            if (!$pdo) return [];
            try {
                $stmt = $pdo->query("SELECT * FROM constituencies ORDER BY ac_no ASC");
                if ($stmt) {
                    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    if (!empty($rows)) {
                        foreach ($rows as &$r) {
                            if (isset($r['election_2020']) && is_string($r['election_2020'])) $r['election_2020'] = json_decode($r['election_2020'], true);
                            if (isset($r['election_2015']) && is_string($r['election_2015'])) $r['election_2015'] = json_decode($r['election_2015'], true);
                            if (isset($r['key_issues']) && is_string($r['key_issues'])) $r['key_issues'] = json_decode($r['key_issues'], true);
                            if (isset($r['blocks']) && is_string($r['blocks'])) $r['blocks'] = json_decode($r['blocks'], true);
                            if (isset($r['candidates_2026_expected']) && is_string($r['candidates_2026_expected'])) $r['candidates_2026_expected'] = json_decode($r['candidates_2026_expected'], true);
                        }
                        return $rows;
                    }
                }
            } catch (Throwable $e) {
                error_log("Error fetching constituencies: " . $e->getMessage());
            }
            return [];
        });
        return self::$constituencies ?: [];
    }

    public static function getConstituencyByAcNumber($acNumber) {
        $acs = self::getConstituencies();
        foreach ($acs as $ac) {
            if ((int)$ac['ac_no'] === (int)$acNumber) {
                return $ac;
            }
        }
        return null;
    }

    public static function getConstituencyBySlug($slug) {
        if (empty($slug)) return null;
        $slugClean = strtolower(trim((string)$slug));
        $slugClean = preg_replace('/^ac-/', '', $slugClean);

        // Check if starts with numeric AC number e.g. "118-chapra"
        if (preg_match('/^(\d+)(?:-.*)?$/', $slugClean, $matches)) {
            $ac = self::getConstituencyByAcNumber((int)$matches[1]);
            if ($ac) return $ac;
        }

        $acs = self::getConstituencies();
        // Exact slug / name match
        foreach ($acs as $ac) {
            $acSlug = strtolower($ac['slug'] ?? '');
            $acName = strtolower(str_replace(' ', '-', $ac['name'] ?? ''));
            if ($acSlug === $slugClean || $acName === $slugClean || (string)($ac['ac_no'] ?? '') === $slugClean) {
                return $ac;
            }
        }
        // Substring / alias check
        foreach ($acs as $ac) {
            $acSlug = strtolower($ac['slug'] ?? '');
            if (strpos($slugClean, $acSlug) !== false || strpos($acSlug, $slugClean) !== false) {
                return $ac;
            }
        }
        return null;
    }

    public static function getConstituenciesByDistrict($districtName) {
        $acs = self::getConstituencies();
        $filtered = [];
        foreach ($acs as $ac) {
            if (strcasecmp($ac['district'], $districtName) === 0) {
                $filtered[] = $ac;
            }
        }
        return $filtered;
    }

    public static function getCandidates() {
        if (self::$candidates !== null) {
            return self::$candidates;
        }
        self::$candidates = DataCache::remember('provider_candidates', 86400, function() {
            $pdo = Database::getConnection();
            if (!$pdo) return [];
            try {
                $stmt = $pdo->query("SELECT * FROM candidates ORDER BY id ASC");
                if ($stmt) {
                    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    if (!empty($rows)) {
                        foreach ($rows as &$r) {
                            if (isset($r['social_links']) && is_string($r['social_links'])) $r['social_links'] = json_decode($r['social_links'], true);
                            if (isset($r['election_record']) && is_string($r['election_record'])) $r['election_record'] = json_decode($r['election_record'], true);
                        }
                        return $rows;
                    }
                }
            } catch (Throwable $e) {
                error_log("Error fetching candidates: " . $e->getMessage());
            }
            return [];
        });
        return self::$candidates ?: [];
    }

    public static function getCandidateBySlug($slug) {
        if (empty($slug)) return null;
        $slugClean = strtolower(trim((string)$slug));
        $candidates = self::getCandidates();
        foreach ($candidates as $c) {
            if (strtolower($c['slug'] ?? '') === $slugClean) {
                return $c;
            }
        }
        return null;
    }

    public static function getByeElectionDetailedResults($acNo = null, $year = null) {
        $pdo = Database::getConnection();
        if (!$pdo) return [];
        try {
            $sql = "SELECT * FROM bye_election_detailed_results WHERE 1=1";
            $params = [];
            if ($acNo !== null) {
                $sql .= " AND ac_no = :ac_no";
                $params[':ac_no'] = (int)$acNo;
            }
            if ($year !== null) {
                $sql .= " AND year = :year";
                $params[':year'] = (int)$year;
            }
            $sql .= " ORDER BY year DESC, votes_total DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log("Error fetching bye_election_detailed_results: " . $e->getMessage());
            return [];
        }
    }

    public static function getElectionDetailedResults($acNo = null, $year = null) {
        $pdo = Database::getConnection();
        if (!$pdo) return [];
        try {
            $sql = "SELECT * FROM election_detailed_results WHERE 1=1";
            $params = [];
            if ($acNo !== null) {
                $sql .= " AND ac_no = :ac_no";
                $params[':ac_no'] = (int)$acNo;
            }
            if ($year !== null) {
                $sql .= " AND year = :year";
                $params[':year'] = (int)$year;
            }
            $sql .= " ORDER BY year DESC, votes_total DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log("Error fetching election_detailed_results: " . $e->getMessage());
            return [];
        }
    }

    public static function getElectionSuccessfulCandidates($acNo = null, $year = null) {
        $pdo = Database::getConnection();
        if (!$pdo) return [];
        try {
            $sql = "SELECT * FROM election_successful_candidates WHERE 1=1";
            $params = [];
            if ($acNo !== null) {
                $sql .= " AND ac_no = :ac_no";
                $params[':ac_no'] = (int)$acNo;
            }
            if ($year !== null) {
                $sql .= " AND year = :year";
                $params[':year'] = (int)$year;
            }
            $sql .= " ORDER BY year DESC, ac_no ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $acNo !== null ? $stmt->fetch(PDO::FETCH_ASSOC) : $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log("Error fetching election_successful_candidates: " . $e->getMessage());
            return [];
        }
    }

    public static function getElectionAcSummary($acNo = null, $year = null) {
        $pdo = Database::getConnection();
        if (!$pdo) return [];
        try {
            $sql = "SELECT * FROM election_ac_summary WHERE 1=1";
            $params = [];
            if ($acNo !== null) {
                $sql .= " AND ac_no = :ac_no";
                $params[':ac_no'] = (int)$acNo;
            }
            if ($year !== null) {
                $sql .= " AND year = :year";
                $params[':year'] = (int)$year;
            }
            $sql .= " ORDER BY year DESC, ac_no ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $acNo !== null ? $stmt->fetch(PDO::FETCH_ASSOC) : $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log("Error fetching election_ac_summary: " . $e->getMessage());
            return [];
        }
    }

    public static function getElectionPartyPerformance($year = null) {
        $pdo = Database::getConnection();
        if (!$pdo) return [];
        try {
            $sql = "SELECT * FROM election_party_performance WHERE 1=1";
            $params = [];
            if ($year !== null) {
                $sql .= " AND year = :year";
                $params[':year'] = (int)$year;
            }
            $sql .= " ORDER BY year DESC, won DESC, votes_polled DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log("Error fetching election_party_performance: " . $e->getMessage());
            return [];
        }
    }

    public static function getPanchayats($districtSlug = null) {
        if ($districtSlug !== null) {
            $needle = strtolower(trim((string)$districtSlug));
            return DataCache::remember('panchayats_dist_' . $needle, 86400, function() use ($needle) {
                $pdo = Database::getConnection();
                if (!$pdo) return [];
                try {
                    $stmt = $pdo->prepare("SELECT * FROM panchayats WHERE district_slug = :dslug OR district = :dname ORDER BY id ASC");
                    $stmt->execute([':dslug' => $needle, ':dname' => $needle]);
                    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                } catch (Throwable $e) {
                    error_log("Error fetching panchayats: " . $e->getMessage());
                    return [];
                }
            });
        }

        if (self::$panchayats === null) {
            self::$panchayats = DataCache::remember('all_panchayats', 86400, function() {
                $pdo = Database::getConnection();
                if (!$pdo) return [];
                try {
                    $stmt = $pdo->query("SELECT * FROM panchayats ORDER BY id ASC");
                    return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
                } catch (Throwable $e) {
                    error_log("Error fetching panchayats: " . $e->getMessage());
                    return [];
                }
            });
        }
        return self::$panchayats ?: [];
    }

    public static function getPanchayatData($districtSlugOrName = null, $blockName = null) {
        $results = self::getPanchayats($districtSlugOrName);
        if ($blockName !== null) {
            $bNeedle = strtolower(trim($blockName));
            $results = array_values(array_filter($results, function($p) use ($bNeedle) {
                return strtolower($p['block'] ?? '') === $bNeedle;
            }));
        }
        return $results;
    }

    public static function getMukhiyaData($districtSlugOrName = null) {
        if ($districtSlugOrName !== null) {
            $needle = strtolower(trim((string)$districtSlugOrName));
            return DataCache::remember('mukhiya_dist_' . $needle, 86400, function() use ($needle) {
                $pdo = Database::getConnection();
                if (!$pdo) return [];
                try {
                    $stmt = $pdo->prepare("SELECT * FROM mukhiyas WHERE district_slug = :dslug OR district = :dname ORDER BY id ASC");
                    $stmt->execute([':dslug' => $needle, ':dname' => $needle]);
                    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                } catch (Throwable $e) {
                    return [];
                }
            });
        }

        if (self::$mukhiya === null) {
            self::$mukhiya = DataCache::remember('all_mukhiyas', 86400, function() {
                $pdo = Database::getConnection();
                if (!$pdo) return [];
                try {
                    $stmt = $pdo->query("SELECT * FROM mukhiyas ORDER BY id ASC");
                    return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
                } catch (Throwable $e) {
                    return [];
                }
            });
        }
        return self::$mukhiya ?: [];
    }

    public static function getSarpanchData($districtSlugOrName = null) {
        if ($districtSlugOrName !== null) {
            $needle = strtolower(trim((string)$districtSlugOrName));
            return DataCache::remember('sarpanch_dist_' . $needle, 86400, function() use ($needle) {
                $pdo = Database::getConnection();
                if (!$pdo) return [];
                try {
                    $stmt = $pdo->prepare("SELECT * FROM sarpanchs WHERE district_slug = :dslug OR district = :dname ORDER BY id ASC");
                    $stmt->execute([':dslug' => $needle, ':dname' => $needle]);
                    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                } catch (Throwable $e) {
                    return [];
                }
            });
        }

        if (self::$sarpanch === null) {
            self::$sarpanch = DataCache::remember('all_sarpanchs', 86400, function() {
                $pdo = Database::getConnection();
                if (!$pdo) return [];
                try {
                    $stmt = $pdo->query("SELECT * FROM sarpanchs ORDER BY id ASC");
                    return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
                } catch (Throwable $e) {
                    return [];
                }
            });
        }
        return self::$sarpanch ?: [];
    }

    public static function getPanchayatSummary($districtSlug = null) {
        if (self::$panchayatSummary === null) {
            self::$panchayatSummary = DataCache::remember('panchayat_summary', 86400, function() {
                $pdo = Database::getConnection();
                $res = [];
                if ($pdo) {
                    try {
                        $stmt = $pdo->query("SELECT * FROM be_panchayat_summary");
                        if ($stmt) {
                            while ($r = $stmt->fetch()) {
                                $slugKey = strtolower($r['district_slug'] ?? $r['slug'] ?? '');
                                if ($slugKey) $res[$slugKey] = $r;
                            }
                        }
                    } catch (Throwable $e) {}
                }
                return $res;
            });
        }

        if ($districtSlug === null) {
            return self::$panchayatSummary ?: [];
        }

        $slug = strtolower(trim($districtSlug));
        return self::$panchayatSummary[$slug] ?? null;
    }

    public static function getZilaParishadMembers($districtSlugOrName = null) {
        if ($districtSlugOrName !== null) {
            $needle = strtolower(trim((string)$districtSlugOrName));
            return DataCache::remember('zp_members_dist_' . $needle, 86400, function() use ($needle) {
                $pdo = Database::getConnection();
                if (!$pdo) return [];
                try {
                    $stmt = $pdo->prepare("SELECT * FROM zila_parishad_members WHERE district_slug = :dslug OR district = :dname ORDER BY id ASC");
                    $stmt->execute([':dslug' => $needle, ':dname' => $needle]);
                    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                } catch (Throwable $e) {
                    return [];
                }
            });
        }

        if (self::$zilaMembers === null) {
            self::$zilaMembers = DataCache::remember('all_zp_members', 86400, function() {
                $pdo = Database::getConnection();
                if (!$pdo) return [];
                try {
                    $stmt = $pdo->query("SELECT * FROM zila_parishad_members ORDER BY id ASC");
                    return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
                } catch (Throwable $e) {
                    return [];
                }
            });
        }
        return self::$zilaMembers ?: [];
    }

    public static function getZilaParishadOfficials($districtSlugOrName = null) {
        if (self::$zilaOfficials === null) {
            self::$zilaOfficials = [];
            $pdo = Database::getConnection();
            if ($pdo) {
                try {
                    $stmt = $pdo->query("SELECT * FROM zila_parishad_officials ORDER BY id ASC");
                    if ($stmt) {
                        $rows = $stmt->fetchAll();
                        if (!empty($rows)) {
                            self::$zilaOfficials = $rows;
                        }
                    }
                } catch (Throwable $e) {
                    error_log("Error fetching ZP officials: " . $e->getMessage());
                }
            }
        }

        if ($districtSlugOrName === null) {
            return self::$zilaOfficials;
        }

        $needle = strtolower(trim($districtSlugOrName));
        return array_values(array_filter(self::$zilaOfficials, function($o) use ($needle) {
            return strtolower($o['district_slug'] ?? '') === $needle
                || strtolower($o['district'] ?? '') === $needle
                || strtolower($o['district_hi'] ?? '') === $needle;
        }));
    }

    public static function getZilaParishadSummary($districtSlug = null) {
        if (self::$zilaSummary === null) {
            self::$zilaSummary = [];
            $pdo = Database::getConnection();
            if ($pdo) {
                try {
                    $stmt = $pdo->query("SELECT * FROM be_zila_parishad_summary");
                    if ($stmt) {
                        while ($r = $stmt->fetch()) {
                            $slugKey = strtolower($r['district_slug'] ?? $r['slug'] ?? '');
                            if ($slugKey) self::$zilaSummary[$slugKey] = $r;
                        }
                    }
                } catch (Throwable $e) {}
            }
        }

        if ($districtSlug === null) {
            return self::$zilaSummary;
        }

        $slug = strtolower(trim($districtSlug));
        return self::$zilaSummary[$slug] ?? null;
    }

    public static function getZilaParishad2016($districtSlugOrName = null) {
        if (self::$zila2016 === null) {
            self::$zila2016 = [];
            $pdo = Database::getConnection();
            if ($pdo) {
                try {
                    $stmt = $pdo->query("SELECT * FROM zila_parishad_2016 ORDER BY id ASC");
                    if ($stmt) {
                        $rows = $stmt->fetchAll();
                        if (!empty($rows)) {
                            self::$zila2016 = $rows;
                        }
                    }
                } catch (Throwable $e) {
                    error_log("Error fetching ZP 2016: " . $e->getMessage());
                }
            }
        }

        if ($districtSlugOrName === null) {
            return self::$zila2016;
        }

        $needle = strtolower(trim($districtSlugOrName));
        return array_values(array_filter(self::$zila2016, function($z) use ($needle) {
            return strtolower($z['district_slug'] ?? '') === $needle
                || strtolower($z['district'] ?? '') === $needle
                || strtolower($z['district_hi'] ?? '') === $needle;
        }));
    }

    public static function getPanchayatSamiti2016($districtSlugOrName = null) {
        if (self::$panchayatSamiti2016 === null) {
            self::$panchayatSamiti2016 = [];
            $pdo = Database::getConnection();
            if ($pdo) {
                try {
                    $stmt = $pdo->query("SELECT * FROM panchayat_samiti_2016 ORDER BY id ASC");
                    if ($stmt) {
                        $rows = $stmt->fetchAll();
                        if (!empty($rows)) {
                            self::$panchayatSamiti2016 = $rows;
                        }
                    }
                } catch (Throwable $e) {
                    error_log("Error fetching Samiti 2016: " . $e->getMessage());
                }
            }
        }

        if ($districtSlugOrName === null) {
            return self::$panchayatSamiti2016;
        }

        $needle = strtolower(trim($districtSlugOrName));
        return array_values(array_filter(self::$panchayatSamiti2016, function($b) use ($needle) {
            return strtolower($b['district_slug'] ?? '') === $needle
                || strtolower($b['district'] ?? '') === $needle
                || strtolower($b['district_hi'] ?? '') === $needle;
        }));
    }

    public static function getPanchayatSamitiMembers2021($districtSlugOrName = null, $block = null, $panchayat = null) {
        $key = 'psm2021_' . strtolower(trim((string)$districtSlugOrName)) . '_' . strtolower(trim((string)$block)) . '_' . strtolower(trim((string)$panchayat));
        return DataCache::remember($key, 86400, function() use ($districtSlugOrName, $block, $panchayat) {
            $pdo = Database::getConnection();
            if (!$pdo) return [];
            try {
                $sql = "SELECT * FROM panchayat_samiti_member_2021 WHERE 1=1";
                $params = [];
                if ($districtSlugOrName) {
                    $needle = strtolower(trim($districtSlugOrName));
                    $sql .= " AND (district_slug = :dslug OR district = :dname OR district_hi = :dhi)";
                    $params[':dslug'] = $needle;
                    $params[':dname'] = $needle;
                    $params[':dhi'] = $needle;
                }
                if ($block) {
                    $sql .= " AND block = :block";
                    $params[':block'] = trim($block);
                }
                if ($panchayat) {
                    $sql .= " AND (panchayat = :pname OR panchayat LIKE :plike)";
                    $params[':pname'] = trim($panchayat);
                    $params[':plike'] = '%' . trim($panchayat) . '%';
                }
                $sql .= " ORDER BY CAST(territory_no AS UNSIGNED) ASC, id ASC";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                return $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable $e) {
                error_log("Error fetching Panchayat Samiti Members 2021: " . $e->getMessage());
                return [];
            }
        }) ?: [];
    }

    public static function getMukhiyas2016($districtSlugOrName = null, $block = null) {
        if (self::$mukhiyas2016 === null) {
            self::$mukhiyas2016 = DataCache::remember('all_mukhiyas_2016', 86400, function() {
                $pdo = Database::getConnection();
                if (!$pdo) return [];
                try {
                    $stmt = $pdo->query("SELECT * FROM mukhiyas_2016 ORDER BY id ASC");
                    return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
                } catch (Throwable $e) {
                    error_log("Error fetching Mukhiyas 2016: " . $e->getMessage());
                    return [];
                }
            });
        }

        if ($districtSlugOrName === null && $block === null) {
            return self::$mukhiyas2016 ?: [];
        }

        $needle = $districtSlugOrName ? strtolower(trim($districtSlugOrName)) : null;
        $needleBlock = $block ? strtolower(trim($block)) : null;

        return array_values(array_filter(self::$mukhiyas2016 ?: [], function($m) use ($needle, $needleBlock) {
            $matchD = true;
            if ($needle !== null) {
                $matchD = strtolower($m['district_slug'] ?? '') === $needle
                    || strtolower($m['district'] ?? '') === $needle
                    || strtolower($m['district_hi'] ?? '') === $needle;
            }

            $matchB = true;
            if ($needleBlock !== null) {
                $matchB = strtolower($m['block'] ?? '') === $needleBlock;
            }

            return $matchD && $matchB;
        }));
    }

    public static function getLokSabhaMps() {
        if (self::$mpsLokSabha !== null) {
            return self::$mpsLokSabha;
        }
        $jsonFile = __DIR__ . '/assets/data/mps_loksabha.json';
        $cacheKey = 'provider_mps_loksabha_' . (@filemtime($jsonFile) ?: 0);
        self::$mpsLokSabha = DataCache::remember($cacheKey, 86400, function() use ($jsonFile) {
            $pdo = Database::getConnection();
            if ($pdo) {
                try {
                    $stmt = $pdo->query("SELECT * FROM mps_loksabha ORDER BY pc_no ASC");
                    $rows = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
                    if (!empty($rows) && !empty($rows[0]['sansad_url'])) {
                        return $rows;
                    }
                } catch (Throwable $e) {}
            }
            if (file_exists($jsonFile)) {
                $decoded = json_decode(file_get_contents($jsonFile), true);
                if (is_array($decoded) && !empty($decoded)) {
                    if ($pdo) {
                        try {
                            $cols = $pdo->query("SHOW COLUMNS FROM `mps_loksabha`")->fetchAll(PDO::FETCH_COLUMN);
                            $needed = [
                                'margin' => 'INT DEFAULT 0',
                                'district' => 'VARCHAR(100) DEFAULT NULL',
                                'mobile' => 'VARCHAR(30) DEFAULT NULL',
                                'email' => 'VARCHAR(150) DEFAULT NULL',
                                'sansad_mpsno' => 'INT DEFAULT NULL',
                                'sansad_url' => 'VARCHAR(255) DEFAULT NULL',
                                'image_url' => 'VARCHAR(255) DEFAULT NULL',
                                'qualification' => 'VARCHAR(150) DEFAULT NULL',
                                'profession' => 'VARCHAR(255) DEFAULT NULL',
                                'age' => 'INT DEFAULT NULL',
                                'dob' => 'VARCHAR(50) DEFAULT NULL',
                                'terms' => 'VARCHAR(100) DEFAULT NULL',
                                'delhi_address' => 'TEXT DEFAULT NULL',
                                'permanent_address' => 'TEXT DEFAULT NULL'
                            ];
                            foreach ($needed as $col => $def) {
                                if (!in_array($col, $cols, true)) {
                                    $pdo->exec("ALTER TABLE `mps_loksabha` ADD COLUMN `$col` $def");
                                }
                            }
                            $pdo->exec("TRUNCATE TABLE `mps_loksabha`");
                            $ins = $pdo->prepare("INSERT INTO `mps_loksabha` (`pc_no`, `pc_name`, `slug`, `mp_name`, `party`, `margin`, `district`, `mobile`, `email`, `sansad_mpsno`, `sansad_url`, `image_url`, `qualification`, `profession`, `age`, `dob`, `terms`, `delhi_address`, `permanent_address`, `criminal_cases`, `house`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                            foreach ($decoded as $u) {
                                $ins->execute([
                                    $u['pc_no'] ?? 0, $u['pc_name'] ?? '', $u['slug'] ?? '', $u['mp_name'] ?? '', $u['party'] ?? '',
                                    $u['margin'] ?? 0, $u['district'] ?? '', $u['mobile'] ?? '', $u['email'] ?? '',
                                    $u['sansad_mpsno'] ?? null, $u['sansad_url'] ?? '', $u['image_url'] ?? '', $u['qualification'] ?? '',
                                    $u['profession'] ?? '', $u['age'] ?? null, $u['dob'] ?? '', $u['terms'] ?? '',
                                    $u['delhi_address'] ?? '', $u['permanent_address'] ?? '', $u['criminal_cases'] ?? 0, 'Lok Sabha'
                                ]);
                            }
                        } catch (Throwable $e) {
                            error_log("Auto-sync mps_loksabha failed: " . $e->getMessage());
                        }
                    }
                    return $decoded;
                }
            }
            return [];
        });
        return self::$mpsLokSabha ?: [];
    }

    public static function getRajyaSabhaMps() {
        if (self::$mpsRajyaSabha !== null) {
            return self::$mpsRajyaSabha;
        }
        $jsonFile = __DIR__ . '/assets/data/mps_rajyasabha.json';
        $cacheKey = 'provider_mps_rajyasabha_' . (@filemtime($jsonFile) ?: 0);
        self::$mpsRajyaSabha = DataCache::remember($cacheKey, 86400, function() use ($jsonFile) {
            $pdo = Database::getConnection();
            if ($pdo) {
                try {
                    $stmt = $pdo->query("SELECT * FROM mps_rajyasabha ORDER BY sno ASC, id ASC");
                    $rows = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
                    if (!empty($rows) && !empty($rows[0]['sansad_url'])) {
                        return $rows;
                    }
                } catch (Throwable $e) {}
            }
            if (file_exists($jsonFile)) {
                $decoded = json_decode(file_get_contents($jsonFile), true);
                if (is_array($decoded) && !empty($decoded)) {
                    if ($pdo) {
                        try {
                            $cols = $pdo->query("SHOW COLUMNS FROM `mps_rajyasabha`")->fetchAll(PDO::FETCH_COLUMN);
                            $needed = [
                                'sno' => 'INT DEFAULT 0',
                                'slug' => 'VARCHAR(150) DEFAULT NULL',
                                'mobile' => 'VARCHAR(30) DEFAULT NULL',
                                'email' => 'VARCHAR(150) DEFAULT NULL',
                                'sansad_mpsno' => 'INT DEFAULT NULL',
                                'sansad_url' => 'VARCHAR(255) DEFAULT NULL',
                                'image_url' => 'VARCHAR(255) DEFAULT NULL',
                                'qualification' => 'VARCHAR(150) DEFAULT NULL',
                                'profession' => 'VARCHAR(255) DEFAULT NULL',
                                'age' => 'INT DEFAULT NULL',
                                'dob' => 'VARCHAR(50) DEFAULT NULL',
                                'terms' => 'VARCHAR(100) DEFAULT NULL',
                                'delhi_address' => 'TEXT DEFAULT NULL',
                                'permanent_address' => 'TEXT DEFAULT NULL'
                            ];
                            foreach ($needed as $col => $def) {
                                if (!in_array($col, $cols, true)) {
                                    $pdo->exec("ALTER TABLE `mps_rajyasabha` ADD COLUMN `$col` $def");
                                }
                            }
                            $pdo->exec("TRUNCATE TABLE `mps_rajyasabha`");
                            $ins = $pdo->prepare("INSERT INTO `mps_rajyasabha` (`sno`, `slug`, `mp_name`, `party`, `tenure`, `mobile`, `email`, `sansad_mpsno`, `sansad_url`, `image_url`, `qualification`, `profession`, `age`, `dob`, `terms`, `delhi_address`, `permanent_address`, `house`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                            foreach ($decoded as $idx => $u) {
                                $ins->execute([
                                    $u['sno'] ?? ($idx + 1), $u['slug'] ?? '', $u['mp_name'] ?? '', $u['party'] ?? '', $u['tenure'] ?? '',
                                    $u['mobile'] ?? '', $u['email'] ?? '', $u['sansad_mpsno'] ?? null, $u['sansad_url'] ?? '',
                                    $u['image_url'] ?? '', $u['qualification'] ?? '', $u['profession'] ?? '', $u['age'] ?? null,
                                    $u['dob'] ?? '', $u['terms'] ?? '', $u['delhi_address'] ?? '', $u['permanent_address'] ?? '', 'Rajya Sabha'
                                ]);
                            }
                        } catch (Throwable $e) {
                            error_log("Auto-sync mps_rajyasabha failed: " . $e->getMessage());
                        }
                    }
                    return $decoded;
                }
            }
            return [];
        });
        return self::$mpsRajyaSabha ?: [];
    }

    public static function getMlcs() {
        if (self::$mlcs !== null) {
            return self::$mlcs;
        }
        self::$mlcs = DataCache::remember('provider_mlcs', 86400, function() {
            $pdo = Database::getConnection();
            if ($pdo) {
                try {
                    $stmt = $pdo->query("SELECT * FROM mlcs ORDER BY id ASC");
                    $rows = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
                    if (!empty($rows)) return $rows;
                } catch (Throwable $e) {
                    error_log("Error fetching mlcs: " . $e->getMessage());
                }
            }
            $jsonFile = __DIR__ . '/assets/data/mlcs.json';
            if (file_exists($jsonFile)) {
                $decoded = json_decode(file_get_contents($jsonFile), true);
                if (is_array($decoded)) return $decoded;
            }
            return [];
        });
        return self::$mlcs ?: [];
    }

    public static function getMlas2015($acNoOrSlug = null) {
        if (self::$mlas2015 === null) {
            self::$mlas2015 = DataCache::remember('provider_mlas2015', 86400, function() {
                $pdo = Database::getConnection();
                if (!$pdo) return [];
                try {
                    $stmt = $pdo->query("SELECT * FROM mlas_2015 ORDER BY ac_no ASC");
                    return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
                } catch (Throwable $e) {
                    return [];
                }
            });
        }

        if ($acNoOrSlug === null) {
            return self::$mlas2015 ?: [];
        }

        $needle = strtolower(trim((string)$acNoOrSlug));
        foreach ((self::$mlas2015 ?: []) as $m) {
            if ((string)$m['ac_no'] === $needle || strtolower($m['slug'] ?? '') === $needle) {
                return $m;
            }
        }
        return null;
    }

    public static function getNews() {
        if (self::$news === null) {
            self::$news = [];
            $pdo = Database::getConnection();
            if ($pdo) {
                try {
                    $stmt = $pdo->query("SELECT * FROM be_news ORDER BY published_date DESC LIMIT 50");
                    if ($stmt) self::$news = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                } catch (Throwable $e) {}
            }
        }
        return self::$news;
    }

    public static function getCensusBiharSummary() {
        if (self::$censusBihar !== null) {
            return self::$censusBihar;
        }
        self::$censusBihar = DataCache::remember('census_bihar_summary', 86400, function() {
            $pdo = Database::getConnection();
            if (!$pdo) return [];
            try {
                $stmt = $pdo->query("SELECT * FROM census_districts WHERE district_slug = 'bihar' OR slug = 'bihar' LIMIT 1");
                return $stmt ? ($stmt->fetch(PDO::FETCH_ASSOC) ?: []) : [];
            } catch (Throwable $e) {
                return [];
            }
        });
        return self::$censusBihar ?: [];
    }

    public static function getCensusDistricts() {
        if (self::$censusDistricts !== null) {
            return self::$censusDistricts;
        }
        self::$censusDistricts = DataCache::remember('census_districts_all', 86400, function() {
            $pdo = Database::getConnection();
            $res = [];
            if ($pdo) {
                try {
                    $stmt = $pdo->query("SELECT * FROM census_districts");
                    if ($stmt) {
                        while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                            $k = strtolower($r['district_slug'] ?? $r['slug'] ?? '');
                            if ($k) $res[$k] = $r;
                        }
                    }
                } catch (Throwable $e) {}
            }
            return $res;
        });
        return self::$censusDistricts ?: [];
    }

    public static function getCensusDistrict($districtSlugOrName) {
        $districts = self::getCensusDistricts();
        $needle = strtolower(trim((string)$districtSlugOrName));
        foreach ($districts as $slug => $data) {
            if ($slug === $needle || strtolower($data['name'] ?? $data['district_name'] ?? '') === $needle) {
                return $data;
            }
        }
        return null;
    }

    public static function getCensusSubDistricts($districtSlugOrName = null) {
        if (self::$censusSubDistricts === null) {
            self::$censusSubDistricts = DataCache::remember('census_subdistricts_grouped', 86400, function() {
                $pdo = Database::getConnection();
                $grouped = [];
                if ($pdo) {
                    try {
                        $stmt = $pdo->query("SELECT * FROM census_subdistricts ORDER BY sub_district ASC");
                        if ($stmt) {
                            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                $dSlug = strtolower($r['district_slug'] ?? '');
                                if ($dSlug) {
                                    $grouped[$dSlug][] = $r;
                                }
                            }
                        }
                    } catch (Throwable $e) {}
                }
                return $grouped;
            });
        }
        if ($districtSlugOrName === null) {
            return self::$censusSubDistricts ?: [];
        }
        $needle = strtolower(trim((string)$districtSlugOrName));
        return (self::$censusSubDistricts ?: [])[$needle] ?? [];
    }

    public static function getCensusTownsList($districtSlug = null, $civicStatus = null, $search = null, $page = 1, $limit = 50) {
        $pdo = Database::getConnection();
        if (!$pdo) return ['total' => 0, 'data' => []];

        $where = [];
        $params = [];

        if (!empty($districtSlug)) {
            $where[] = "district_slug = :dslug";
            $params[':dslug'] = strtolower(trim($districtSlug));
        }
        if (!empty($civicStatus)) {
            $where[] = "civic_status = :civic";
            $params[':civic'] = trim($civicStatus);
        }
        if (!empty($search)) {
            $where[] = "(town_name LIKE :q OR district_name LIKE :q OR cd_block_name LIKE :q OR town_code LIKE :q)";
            $params[':q'] = '%' . trim($search) . '%';
        }

        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM census_towns_2011 $whereSql");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $limit);
        $stmt = $pdo->prepare("SELECT * FROM census_towns_2011 $whereSql ORDER BY district_name ASC, town_name ASC LIMIT :limit OFFSET :offset");
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return ['total' => $total, 'data' => $rows];
    }

    public static function getCensusVillagesList($districtSlug = null, $subDistrictSlug = null, $gpSlug = null, $search = null, $page = 1, $limit = 50) {
        $pdo = Database::getConnection();
        if (!$pdo) return ['total' => 0, 'data' => []];

        $where = [];
        $params = [];

        if (!empty($districtSlug)) {
            $where[] = "district_slug = :dslug";
            $params[':dslug'] = strtolower(trim($districtSlug));
        }
        if (!empty($subDistrictSlug)) {
            $where[] = "(sub_district_slug = :sbslug OR cd_block_name LIKE :sbslug_like)";
            $params[':sbslug'] = strtolower(trim($subDistrictSlug));
            $params[':sbslug_like'] = '%' . trim($subDistrictSlug) . '%';
        }
        if (!empty($gpSlug)) {
            $where[] = "gram_panchayat_slug = :gpslug";
            $params[':gpslug'] = strtolower(trim($gpSlug));
        }
        if (!empty($search)) {
            $where[] = "(village_name LIKE :q OR village_code LIKE :q OR gram_panchayat_name LIKE :q OR cd_block_name LIKE :q OR district_name LIKE :q)";
            $params[':q'] = '%' . trim($search) . '%';
        }

        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM census_villages_2011 $whereSql");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $limit);
        $stmt = $pdo->prepare("SELECT * FROM census_villages_2011 $whereSql ORDER BY district_name ASC, sub_district_name ASC, village_name ASC LIMIT :limit OFFSET :offset");
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return ['total' => $total, 'data' => $rows];
    }

    public static function getCensusTownCivicStatuses() {
        $pdo = Database::getConnection();
        if (!$pdo) return [];
        try {
            $stmt = $pdo->query("SELECT civic_status, COUNT(*) as count FROM census_towns_2011 GROUP BY civic_status ORDER BY count DESC");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function getVillageByCode($code) {
        $pdo = Database::getConnection();
        if (!$pdo || empty($code)) return null;
        try {
            $stmt = $pdo->prepare("SELECT * FROM census_villages_2011 WHERE village_code = :code LIMIT 1");
            $stmt->execute([':code' => trim($code)]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    public static function getVillageBySlug($districtSlug, $blockSlug, $villageSlug) {
        $pdo = Database::getConnection();
        if (!$pdo) return null;
        try {
            $stmt = $pdo->prepare("SELECT * FROM census_villages_2011 WHERE district_slug = :dslug AND (sub_district_slug = :bslug OR cd_block_name LIKE :bslug_like) AND village_slug = :vslug LIMIT 1");
            $stmt->execute([
                ':dslug' => strtolower(trim($districtSlug)),
                ':bslug' => strtolower(trim($blockSlug)),
                ':bslug_like' => '%' . trim($blockSlug) . '%',
                ':vslug' => strtolower(trim($villageSlug))
            ]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) return $row;

            // Fallback: match village_slug across district
            $stmt2 = $pdo->prepare("SELECT * FROM census_villages_2011 WHERE district_slug = :dslug AND village_slug = :vslug LIMIT 1");
            $stmt2->execute([
                ':dslug' => strtolower(trim($districtSlug)),
                ':vslug' => strtolower(trim($villageSlug))
            ]);
            return $stmt2->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    public static function getNearbyVillages($districtSlug, $blockSlug = null, $gpSlug = null, $excludeId = 0, $limit = 8) {
        $pdo = Database::getConnection();
        if (!$pdo) return [];
        try {
            $where = ["id != :exId", "district_slug = :dslug"];
            $params = [':exId' => (int)$excludeId, ':dslug' => strtolower(trim($districtSlug))];
            
            if (!empty($gpSlug)) {
                $where[] = "gram_panchayat_slug = :gpslug";
                $params[':gpslug'] = strtolower(trim($gpSlug));
            } elseif (!empty($blockSlug)) {
                $where[] = "(sub_district_slug = :bslug OR cd_block_name LIKE :bslug_like)";
                $params[':bslug'] = strtolower(trim($blockSlug));
                $params[':bslug_like'] = '%' . trim($blockSlug) . '%';
            }
            
            $whereSql = implode(' AND ', $where);
            $stmt = $pdo->prepare("SELECT * FROM census_villages_2011 WHERE $whereSql ORDER BY population DESC LIMIT :limit");
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function getCensusVillages1991List($districtSlug = null, $subDistrictSlug = null, $search = null, $page = 1, $limit = 50) {
        $pdo = Database::getConnection();
        if (!$pdo) return ['total' => 0, 'data' => []];

        $where = [];
        $params = [];

        if (!empty($districtSlug)) {
            $where[] = "district_slug = :dslug";
            $params[':dslug'] = strtolower(trim($districtSlug));
        }
        if (!empty($subDistrictSlug)) {
            $where[] = "(sub_district_slug = :sbslug OR sub_district_name LIKE :sbslug_like)";
            $params[':sbslug'] = strtolower(trim($subDistrictSlug));
            $params[':sbslug_like'] = '%' . trim($subDistrictSlug) . '%';
        }
        if (!empty($search)) {
            $where[] = "(village_name LIKE :q OR village_code LIKE :q OR sub_district_name LIKE :q OR district_name LIKE :q)";
            $params[':q'] = '%' . trim($search) . '%';
        }

        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM census_villages_1991 $whereSql");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $limit);
        $stmt = $pdo->prepare("SELECT * FROM census_villages_1991 $whereSql ORDER BY district_name ASC, sub_district_name ASC, village_name ASC LIMIT :limit OFFSET :offset");
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return ['total' => $total, 'data' => $rows];
    }

    public static function getVillage1991BySlug($districtSlug, $blockSlug, $villageSlug) {
        $pdo = Database::getConnection();
        if (!$pdo) return null;
        try {
            $stmt = $pdo->prepare("SELECT * FROM census_villages_1991 WHERE district_slug = :dslug AND (sub_district_slug = :bslug OR sub_district_name LIKE :bslug_like) AND village_slug = :vslug LIMIT 1");
            $stmt->execute([
                ':dslug' => strtolower(trim($districtSlug)),
                ':bslug' => strtolower(trim($blockSlug)),
                ':bslug_like' => '%' . trim($blockSlug) . '%',
                ':vslug' => strtolower(trim($villageSlug))
            ]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) return $row;

            $stmt2 = $pdo->prepare("SELECT * FROM census_villages_1991 WHERE district_slug = :dslug AND village_slug = :vslug LIMIT 1");
            $stmt2->execute([
                ':dslug' => strtolower(trim($districtSlug)),
                ':vslug' => strtolower(trim($villageSlug))
            ]);
            return $stmt2->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    public static function get1991DataForPanchayat($districtSlug, $panchayatName, $blockName = '') {
        $pdo = Database::getConnection();
        if (!$pdo || empty($panchayatName)) return ['villages' => [], 'summary' => null];

        try {
            $dSlug = strtolower(trim($districtSlug));
            $pSlug = slugify($panchayatName);
            $pClean = trim($panchayatName);

            $sql = "SELECT * FROM census_villages_1991 WHERE district_slug = :dslug AND (village_slug = :pslug OR village_name LIKE :pclean";
            $params = [':dslug' => $dSlug, ':pslug' => $pSlug, ':pclean' => '%' . $pClean . '%'];

            if (!empty($blockName)) {
                $sql .= " OR (sub_district_slug = :bslug AND village_name LIKE :pclean2)";
                $params[':bslug'] = slugify($blockName);
                $params[':pclean2'] = '%' . $pClean . '%';
            }
            $sql .= ") ORDER BY population DESC LIMIT 20";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $villages = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $summary = null;
            if (!empty($villages)) {
                $totPop = 0; $totMale = 0; $totFemale = 0; $totHh = 0; $totSc = 0; $totSt = 0; $totLit = 0;
                foreach ($villages as $v) {
                    $totPop += (int)$v['population'];
                    $totMale += (int)$v['male'];
                    $totFemale += (int)$v['female'];
                    $totHh += (int)$v['households'];
                    $totSc += (int)$v['sc_population'];
                    $totSt += (int)$v['st_population'];
                    $totLit += (int)$v['literates_total'];
                }
                $summary = [
                    'count' => count($villages),
                    'population' => $totPop,
                    'male' => $totMale,
                    'female' => $totFemale,
                    'households' => $totHh,
                    'sc_population' => $totSc,
                    'st_population' => $totSt,
                    'literates' => $totLit,
                    'sex_ratio' => ($totMale > 0) ? round(($totFemale / $totMale) * 1000) : 0,
                    'literacy_rate' => ($totPop > 0) ? round(($totLit / $totPop) * 100, 2) : 0
                ];
            }

            return ['villages' => $villages, 'summary' => $summary];
        } catch (Throwable $e) {
            return ['villages' => [], 'summary' => null];
        }
    }

    public static function getTownByCode($code) {
        $pdo = Database::getConnection();
        if (!$pdo || empty($code)) return null;
        try {
            $stmt = $pdo->prepare("SELECT * FROM census_towns_2011 WHERE town_code = :code LIMIT 1");
            $stmt->execute([':code' => trim($code)]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    public static function getTownBySlug($districtSlug, $townSlug = '') {
        $pdo = Database::getConnection();
        if (!$pdo) return null;
        try {
            $dSlug = strtolower(trim($districtSlug ?? ''));
            $tSlug = strtolower(trim($townSlug ?? ''));

            if (!empty($dSlug) && !empty($tSlug)) {
                $stmt = $pdo->prepare("SELECT * FROM census_towns_2011 WHERE district_slug = :dslug AND town_slug = :tslug LIMIT 1");
                $stmt->execute([
                    ':dslug' => $dSlug,
                    ':tslug' => $tSlug
                ]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) return $row;
            }

            $searchSlug = !empty($tSlug) ? $tSlug : $dSlug;
            if (!empty($searchSlug)) {
                if (is_numeric($searchSlug) && strlen($searchSlug) >= 5) {
                    $stmtCode = $pdo->prepare("SELECT * FROM census_towns_2011 WHERE town_code = :code LIMIT 1");
                    $stmtCode->execute([':code' => $searchSlug]);
                    $row = $stmtCode->fetch(PDO::FETCH_ASSOC);
                    if ($row) return $row;
                }

                // Fallback: search by town_slug across all districts
                $stmt2 = $pdo->prepare("SELECT * FROM census_towns_2011 WHERE town_slug = :tslug LIMIT 1");
                $stmt2->execute([':tslug' => $searchSlug]);
                $row = $stmt2->fetch(PDO::FETCH_ASSOC);
                if ($row) return $row;

                // Fallback: search by town_name slugified
                $stmt3 = $pdo->prepare("SELECT * FROM census_towns_2011 WHERE LOWER(REPLACE(REPLACE(REPLACE(REPLACE(town_name, '(', ''), ')', ''), '.', ''), ' ', '-')) LIKE :tslug LIMIT 1");
                $stmt3->execute([':tslug' => '%' . $searchSlug . '%']);
                $row = $stmt3->fetch(PDO::FETCH_ASSOC);
                if ($row) return $row;
            }

            return null;
        } catch (Throwable $e) {
            return null;
        }
    }

    public static function getTownSlums($townCode) {
        $pdo = Database::getConnection();
        if (!$pdo || empty($townCode)) return [];
        try {
            $stmt = $pdo->prepare("SELECT * FROM census_town_slums_2011 WHERE town_code = :code ORDER BY slum_population DESC, households DESC");
            $stmt->execute([':code' => trim($townCode)]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function getSlumById($id) {
        $pdo = Database::getConnection();
        if (!$pdo || empty($id)) return null;
        try {
            $stmt = $pdo->prepare("SELECT * FROM census_town_slums_2011 WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => (int)$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    public static function getSlumBySlug($districtSlug, $townSlug, $slumSlugOrId) {
        $pdo = Database::getConnection();
        if (!$pdo) return null;
        try {
            if (is_numeric($slumSlugOrId)) {
                return self::getSlumById((int)$slumSlugOrId);
            }
            $stmt = $pdo->prepare("SELECT * FROM census_town_slums_2011 WHERE district_slug = :dslug AND town_slug = :tslug AND (slum_slug = :sslug OR id = :sid) LIMIT 1");
            $stmt->execute([
                ':dslug' => strtolower(trim($districtSlug)),
                ':tslug' => strtolower(trim($townSlug)),
                ':sslug' => strtolower(trim($slumSlugOrId)),
                ':sid' => (int)$slumSlugOrId
            ]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) return $row;

            // Fallback: match town_slug and slum_slug
            $stmt2 = $pdo->prepare("SELECT * FROM census_town_slums_2011 WHERE town_slug = :tslug AND slum_slug = :sslug LIMIT 1");
            $stmt2->execute([
                ':tslug' => strtolower(trim($townSlug)),
                ':sslug' => strtolower(trim($slumSlugOrId))
            ]);
            return $stmt2->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    public static function getNearbyTowns($districtSlug, $excludeId = 0, $limit = 6) {
        $pdo = Database::getConnection();
        if (!$pdo) return [];
        try {
            $stmt = $pdo->prepare("SELECT * FROM census_towns_2011 WHERE id != :exId AND district_slug = :dslug ORDER BY population DESC LIMIT :limit");
            $stmt->bindValue(':exId', (int)$excludeId, PDO::PARAM_INT);
            $stmt->bindValue(':dslug', strtolower(trim($districtSlug)));
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    // =========================================================================
    // 1991 URBAN CENSUS DATA METHODS (3,160 Wards across 279 Towns)
    // =========================================================================

    public static function getCensusTowns1991List($districtSlug = null, $search = null, $page = 1, $limit = 50) {
        $pdo = Database::getConnection();
        if (!$pdo) return ['total' => 0, 'data' => []];

        try {
            $where = [];
            $params = [];

            if (!empty($districtSlug)) {
                $where[] = "district_slug = :dslug";
                $params[':dslug'] = strtolower(trim($districtSlug));
            }
            if (!empty($search)) {
                $where[] = "(town_name LIKE :q OR name LIKE :q OR town_code LIKE :q OR district_name LIKE :q)";
                $params[':q'] = '%' . trim($search) . '%';
            }

            $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

            $countSql = "SELECT COUNT(DISTINCT district_slug, town_slug) FROM census_towns_1991 $whereSql";
            $countStmt = $pdo->prepare($countSql);
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $offset = max(0, ($page - 1) * $limit);
            $sql = "SELECT 
                        district_name, district_slug, sub_district_name, sub_district_slug,
                        town_code, town_name, town_slug, civic_status,
                        COUNT(*) as ward_count,
                        SUM(households) as total_households,
                        SUM(population) as total_population,
                        SUM(male) as total_male,
                        SUM(female) as total_female,
                        SUM(sc_population) as total_sc,
                        SUM(st_population) as total_st,
                        SUM(literates_total) as total_literates,
                        SUM(workers_total) as total_workers
                    FROM census_towns_1991
                    $whereSql
                    GROUP BY district_name, district_slug, sub_district_name, sub_district_slug, town_code, town_name, town_slug, civic_status
                    ORDER BY total_population DESC
                    LIMIT :limit OFFSET :offset";

            $stmt = $pdo->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            return ['total' => $total, 'data' => $data];
        } catch (Throwable $e) {
            return ['total' => 0, 'data' => []];
        }
    }

    public static function getTown1991BySlug($districtSlug, $townSlugOrName) {
        $pdo = Database::getConnection();
        if (!$pdo || empty($townSlugOrName)) return null;

        try {
            $dSlug = strtolower(trim($districtSlug));
            $tSlug = strtolower(trim($townSlugOrName));
            $tClean = trim($townSlugOrName);
            $tCleanName = trim(preg_replace('/\(.*?\)/', '', $tClean));
            $tRootSlug = preg_replace('/-(m-corp|m-cl|np|ct|og|na|m|cantt|cb)(-og)?$/i', '', $tSlug);
            $firstWordSlug = explode('-', $tSlug)[0];

            $whereDistrict = !empty($dSlug) ? "(district_slug = :dslug OR district_name LIKE :dname)" : "1=1";
            $params = [
                ':tslug' => $tSlug,
                ':trootslug' => $tRootSlug,
                ':tcode' => $tSlug,
                ':tname' => '%' . $tCleanName . '%',
                ':rname' => '%' . $tClean . '%'
            ];
            if (!empty($dSlug)) {
                $params[':dslug'] = $dSlug;
                $params[':dname'] = '%' . $districtSlug . '%';
            }

            $firstWordCondition = "";
            if (strlen($firstWordSlug) >= 4) {
                $params[':tfirstword'] = $firstWordSlug;
                $firstWordCondition = "OR town_slug = :tfirstword";
            }

            // Fetch aggregate town summary and all wards
            $sql = "SELECT * FROM census_towns_1991 
                    WHERE $whereDistrict 
                    AND (town_slug = :tslug OR town_slug = :trootslug $firstWordCondition OR town_code = :tcode OR town_name LIKE :tname OR name LIKE :rname)
                    ORDER BY CAST(ward_no AS UNSIGNED) ASC, id ASC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $wards = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            if (empty($wards)) return null;

            $first = $wards[0];
            $totPop = 0; $totMale = 0; $totFemale = 0; $totHh = 0; $totHouses = 0;
            $totSc = 0; $totSt = 0; $totLit = 0; $totWorkers = 0;
            $totCult = 0; $totAgri = 0; $totHhInd = 0; $totNonHhInd = 0;
            $totTrade = 0; $totTrans = 0; $totOther = 0; $totNonWork = 0;

            foreach ($wards as $w) {
                $totPop += (int)$w['population'];
                $totMale += (int)$w['male'];
                $totFemale += (int)$w['female'];
                $totHh += (int)$w['households'];
                $totHouses += (int)$w['res_houses'];
                $totSc += (int)$w['sc_population'];
                $totSt += (int)$w['st_population'];
                $totLit += (int)$w['literates_total'];
                $totWorkers += (int)$w['workers_total'];
                $totCult += (int)($w['m_cultivators'] + $w['f_cultivators']);
                $totAgri += (int)($w['m_agri_labour'] + $w['f_agri_labour']);
                $totHhInd += (int)($w['m_household_ind'] + $w['f_household_ind']);
                $totNonHhInd += (int)($w['m_non_household_ind'] + $w['f_non_household_ind']);
                $totTrade += (int)($w['m_trade'] + $w['f_trade']);
                $totTrans += (int)($w['m_transport'] + $w['f_transport']);
                $totOther += (int)($w['m_other_services'] + $w['f_other_services']);
                $totNonWork += (int)$w['non_workers_total'];
            }

            return [
                'town_name' => $first['town_name'],
                'town_slug' => $first['town_slug'],
                'town_code' => $first['town_code'],
                'civic_status' => $first['civic_status'],
                'district_name' => $first['district_name'],
                'district_slug' => $first['district_slug'],
                'sub_district_name' => $first['sub_district_name'],
                'ward_count' => count($wards),
                'population' => $totPop,
                'male' => $totMale,
                'female' => $totFemale,
                'households' => $totHh,
                'res_houses' => $totHouses,
                'sc_population' => $totSc,
                'st_population' => $totSt,
                'literates' => $totLit,
                'sex_ratio' => ($totMale > 0) ? round(($totFemale / $totMale) * 1000) : 0,
                'literacy_rate' => ($totPop > 0) ? round(($totLit / $totPop) * 100, 2) : 0,
                'workers' => $totWorkers,
                'cultivators' => $totCult,
                'agri_labour' => $totAgri,
                'household_ind' => $totHhInd,
                'non_household_ind' => $totNonHhInd,
                'trade' => $totTrade,
                'transport' => $totTrans,
                'other_services' => $totOther,
                'non_workers' => $totNonWork,
                'wards' => $wards
            ];
        } catch (Throwable $e) {
            return null;
        }
    }

    public static function getCensusTowns1991Districts() {
        $pdo = Database::getConnection();
        if (!$pdo) return [];
        try {
            $stmt = $pdo->query("SELECT district_name as name, district_slug as slug, COUNT(DISTINCT town_slug) as town_count, SUM(population) as total_pop FROM census_towns_1991 GROUP BY district_name, district_slug ORDER BY district_name ASC");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function getCensusTowns1991CivicStatuses() {
        $pdo = Database::getConnection();
        if (!$pdo) return [];
        try {
            $stmt = $pdo->query("SELECT civic_status, COUNT(DISTINCT CONCAT(district_slug, town_slug)) as count FROM census_towns_1991 WHERE civic_status IS NOT NULL AND civic_status != '' GROUP BY civic_status ORDER BY count DESC");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }
}

/**
 * Resolves Open Graph / Social Media Thumbnail Image URL for link sharing.
 * If image is empty, missing, or local file does not exist, defaults to site logo.
 *
 * @param string $ogImage
 * @return string Full absolute URL to the image
 */
function resolveOgImage($ogImage = '') {
    $defaultLogo = base_url('assets/image/logo.png');
    $ogImage = trim((string)$ogImage);

    if (empty($ogImage)) {
        return $defaultLogo;
    }

    // Relative path -> verify and make absolute
    if (!preg_match('/^https?:\/\//i', $ogImage)) {
        $cleanPath = ltrim($ogImage, '/');
        $localFile = __DIR__ . '/' . $cleanPath;
        if (file_exists($localFile)) {
            return base_url($cleanPath);
        }
        return $defaultLogo;
    }

    // If pointing to our own SITE_URL or domain, verify local file exists
    $siteBase = rtrim(SITE_URL, '/');
    if (str_starts_with($ogImage, $siteBase)) {
        $rel = ltrim(substr($ogImage, strlen($siteBase)), '/');
        $cleanRel = explode('?', $rel)[0];
        $localFile = __DIR__ . '/' . $cleanRel;
        if (!empty($cleanRel) && !file_exists($localFile)) {
            return $defaultLogo;
        }
    }

    return $ogImage;
}

// Meta helper for SEO & Social Link Sharing (WhatsApp, Facebook, Twitter, LinkedIn)
function renderSeoMeta($title, $description, $keywords = '', $canonical = '', $ogImage = '') {
    $title = htmlspecialchars($title . ' | ' . SITE_NAME);
    $description = htmlspecialchars($description);
    $keywords = htmlspecialchars($keywords ?: 'Bihar Election 2026, Bihar Assembly Election, 243 Constituencies, Bihar Panchayat Election, Bihar MLA list, Bihar Political Data');
    $canonical = $canonical ?: SITE_URL;
    $ogImage = htmlspecialchars(resolveOgImage($ogImage));
    $siteName = htmlspecialchars(SITE_NAME);

    echo <<<HTML
    <title>{$title}</title>
    <meta name="description" content="{$description}">
    <meta name="keywords" content="{$keywords}">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{$canonical}">
    
    <!-- Open Graph / Social Media / WhatsApp & Facebook Share Thumbnail -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{$siteName}">
    <meta property="og:url" content="{$canonical}">
    <meta property="og:title" content="{$title}">
    <meta property="og:description" content="{$description}">
    <meta property="og:image" content="{$ogImage}">
    <meta property="og:image:secure_url" content="{$ogImage}">
    <meta property="og:image:alt" content="{$title}">
    
    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="{$canonical}">
    <meta name="twitter:title" content="{$title}">
    <meta name="twitter:description" content="{$description}">
    <meta name="twitter:image" content="{$ogImage}">

    <!-- Standard Link Share Thumbnail fallback -->
    <link rel="image_src" href="{$ogImage}">
HTML;
}

/**
 * Render Responsive Google AdSense Placement Slot
 * 
 * @param string $slotType 'leaderboard'|'in_feed'|'sidebar'|'table_banner'|'footer_banner'
 * @param string $slotId Custom slot ID if overriding
 * @param string $customClass Additional CSS class
 */
function renderGoogleAd($slotType = 'leaderboard', $slotId = '', $customClass = '') {
    if (file_exists(__DIR__ . '/includes/ad_helper.php')) {
        require_once __DIR__ . '/includes/ad_helper.php';
    }

    $adCfg = function_exists('getAdSettings') ? getAdSettings() : [];
    $isEnabled = !empty($adCfg)
        ? (($adCfg['google_ads_enabled'] ?? '0') === '1')
        : (defined('GOOGLE_ADS_ENABLED') && GOOGLE_ADS_ENABLED);

    $client = !empty($adCfg['google_adsense_client'])
        ? (string)$adCfg['google_adsense_client']
        : (defined('GOOGLE_ADSENSE_CLIENT') ? GOOGLE_ADSENSE_CLIENT : '');

    $isLive = ($isEnabled && !empty($client) && $client !== 'ca-pub-XXXXXXXXXXXXXXXX');

    $slotKeyMap = [
        'leaderboard'   => 'google_ad_slot_header',
        'in_feed'       => 'google_ad_slot_infeed',
        'sidebar'       => 'google_ad_slot_sidebar',
        'table_banner'  => 'google_ad_slot_table',
        'footer_banner' => 'google_ad_slot_footer',
    ];
    $cfgSlotKey = $slotKeyMap[$slotType] ?? 'google_ad_slot_header';
    $dbSlotId = trim((string)($adCfg[$cfgSlotKey] ?? ''));
    $resolvedSlotId = $slotId ?: ($dbSlotId !== '' ? $dbSlotId : (defined('GOOGLE_AD_SLOT_' . strtoupper($slotType)) ? constant('GOOGLE_AD_SLOT_' . strtoupper($slotType)) : ''));

    $placeholderSlots = ['1001001001', '1002002002', '1003003003', '1004004004', '1005005005'];
    $hasValidSlot = (!empty($resolvedSlotId) && !in_array($resolvedSlotId, $placeholderSlots, true));

    if (!$isLive || !$hasValidSlot) {
        if (function_exists('renderCustomGoogleSlotAd')) {
            renderCustomGoogleSlotAd((string)$slotType, (string)$customClass);
        }
        return;
    }

    $styles = [
        'leaderboard' => [
            'class' => 'ad-leaderboard-slot',
            'style' => 'display:block;',
            'format' => 'auto'
        ],
        'in_feed' => [
            'class' => 'ad-infeed-slot',
            'style' => 'display:block;',
            'format' => 'fluid'
        ],
        'sidebar' => [
            'class' => 'ad-sidebar-slot',
            'style' => 'display:block;',
            'format' => 'rectangle'
        ],
        'table_banner' => [
            'class' => 'ad-table-slot',
            'style' => 'display:block;',
            'format' => 'horizontal'
        ],
        'footer_banner' => [
            'class' => 'ad-footer-slot',
            'style' => 'display:block;',
            'format' => 'auto'
        ],
    ];

    $cfg = $styles[$slotType] ?? $styles['leaderboard'];
    $GLOBALS['be_google_ad_rendered_count'] = ($GLOBALS['be_google_ad_rendered_count'] ?? 0) + 1;

    echo '<div class="ad-slot-wrapper ' . htmlspecialchars($cfg['class']) . ' ' . htmlspecialchars($customClass) . '">';
    echo '<div class="ad-slot-inner">';
    echo '<ins class="adsbygoogle"
             style="' . $cfg['style'] . '"
             data-ad-client="' . htmlspecialchars($client) . '"
             data-ad-slot="' . htmlspecialchars($resolvedSlotId) . '"
             data-ad-format="' . htmlspecialchars($cfg['format']) . '"
             data-full-width-responsive="true"></ins>';
    echo '<script>(adsbygoogle = window.adsbygoogle || []).push({});</script>';
    echo '</div>';
    echo '</div>';
}

/**
 * Unconditionally masks all mobile numbers everywhere across the platform (e.g. 98******10)
 */
function maskMobileNumber($phone, $forceMask = true) {
    if (empty($phone)) return '';
    $clean = preg_replace('/[^0-9]/', '', (string)$phone);
    if (empty($clean)) return '';

    $len = strlen($clean);
    if ($len >= 10) {
        $last10 = substr($clean, -10);
        return substr($last10, 0, 2) . '******' . substr($last10, -2);
    } elseif ($len >= 6) {
        return substr($clean, 0, 2) . str_repeat('*', $len - 4) . substr($clean, -2);
    } elseif ($len > 0) {
        return substr($clean, 0, 1) . str_repeat('*', max(1, $len - 1));
    }
    return '';
}

/**
 * Masks an email address for privacy (e.g. nitish.kumar@bihar.gov.in -> ni*****r@bihar.gov.in)
 */
function maskEmailAddress($email) {
    $email = trim((string)$email);
    if (empty($email)) return '';
    if (strpos($email, '@') === false) return '******';
    
    list($user, $domain) = explode('@', $email, 2);
    $uLen = strlen($user);
    if ($uLen <= 2) {
        $maskedUser = substr($user, 0, 1) . '***';
    } elseif ($uLen <= 4) {
        $maskedUser = substr($user, 0, 1) . '**' . substr($user, -1);
    } else {
        $maskedUser = substr($user, 0, 2) . str_repeat('*', min(6, $uLen - 3)) . substr($user, -1);
    }
    return $maskedUser . '@' . $domain;
}

/**
 * Renders interactive phone reveal badge:
 * - When guest clicks: Prompts Citizen Login Modal
 * - When logged-in citizen clicks: Instantly reveals full contact number & enables 1-click calling
 */
function renderMaskedPhoneButton($phone, $targetName = '') {
    if (empty($phone)) return '';
    $clean = preg_replace('/[^0-9]/', '', (string)$phone);
    if (empty($clean)) return '';
    
    $masked = maskMobileNumber($clean);
    $isLoggedIn = (function_exists('isUserLoggedIn') && isUserLoggedIn())
               || !empty($_SESSION['public_user_id'])
               || !empty($_SESSION['admin_logged_in']);

    $loginUrl = SITE_URL . "/login?redirect=" . urlencode($_SERVER['REQUEST_URI'] ?? '');
    
    if ($isLoggedIn) {
        $fullNumber = strlen($clean) >= 10 ? substr($clean, -10) : $clean;
        return '
        <div class="contact-reveal-container d-inline-block">
            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-2.5 py-0.5 small d-inline-flex align-items-center gap-1 reveal-phone-btn shadow-none" 
                    data-phone="' . htmlspecialchars($fullNumber, ENT_QUOTES) . '" 
                    data-name="' . htmlspecialchars($targetName, ENT_QUOTES) . '"
                    onclick="revealPhoneNumber(this)" 
                    title="Click to reveal full phone number">
                <i class="bi bi-telephone-fill"></i>
                <span class="phone-text font-monospace">' . htmlspecialchars($masked) . '</span>
                <i class="bi bi-eye-fill ms-1 opacity-75"></i>
            </button>
        </div>';
    } else {
        return '
        <div class="contact-reveal-container d-inline-block">
            <a href="' . htmlspecialchars($loginUrl, ENT_QUOTES) . '" 
               class="btn btn-sm btn-light border rounded-pill px-2.5 py-0.5 small text-secondary d-inline-flex align-items-center gap-1 text-decoration-none guest-phone-btn" 
               data-bs-toggle="modal" 
               data-bs-target="#citizenLoginPhoneModal"
               data-target-name="' . htmlspecialchars($targetName, ENT_QUOTES) . '"
               title="Login to view full contact number">
                <i class="bi bi-lock-fill text-warning"></i>
                <span class="phone-text font-monospace text-muted">' . htmlspecialchars($masked) . '</span>
                <span class="badge bg-warning bg-opacity-25 text-dark" style="font-size: 0.65rem;">Login</span>
            </a>
        </div>';
    }
}

/**
 * Renders interactive email reveal badge:
 * - Guest: Shows masked email + prompts Citizen Login Modal
 * - Logged-in citizen/admin: Click to reveal full email & open mailto link
 */
function renderMaskedEmailButton($email, $targetName = '') {
    $email = trim((string)$email);
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) return '';

    $masked = maskEmailAddress($email);
    $isLoggedIn = (function_exists('isUserLoggedIn') && isUserLoggedIn())
               || !empty($_SESSION['public_user_id'])
               || !empty($_SESSION['admin_logged_in']);

    $loginUrl = SITE_URL . "/login?redirect=" . urlencode($_SERVER['REQUEST_URI'] ?? '');

    if ($isLoggedIn) {
        $encoded = base64_encode($email);
        return '
        <div class="contact-reveal-container d-inline-block">
            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-0.5 small d-inline-flex align-items-center gap-1 shadow-none"
                    data-email-b64="' . htmlspecialchars($encoded, ENT_QUOTES) . '"
                    data-name="' . htmlspecialchars($targetName, ENT_QUOTES) . '"
                    onclick="if(this.dataset.revealed){window.location.href=\'mailto:\'+atob(this.dataset.emailB64);return;}this.dataset.revealed=\'1\';const em=atob(this.dataset.emailB64);this.querySelector(\'.email-text\').textContent=em;this.classList.remove(\'btn-outline-primary\');this.classList.add(\'btn-primary\',\'text-white\');"
                    title="Click to reveal full email address">
                <i class="bi bi-envelope-fill"></i>
                <span class="email-text font-monospace">' . htmlspecialchars($masked) . '</span>
                <i class="bi bi-eye-fill ms-1 opacity-75"></i>
            </button>
        </div>';
    } else {
        return '
        <div class="contact-reveal-container d-inline-block">
            <a href="' . htmlspecialchars($loginUrl, ENT_QUOTES) . '"
               class="btn btn-sm btn-light border rounded-pill px-2.5 py-0.5 small text-secondary d-inline-flex align-items-center gap-1 text-decoration-none guest-phone-btn"
               data-bs-toggle="modal"
               data-bs-target="#citizenLoginPhoneModal"
               data-target-name="' . htmlspecialchars($targetName, ENT_QUOTES) . '"
               title="Login to view full email address">
                <i class="bi bi-lock-fill text-warning"></i>
                <span class="email-text font-monospace text-muted">' . htmlspecialchars($masked) . '</span>
                <span class="badge bg-warning bg-opacity-25 text-dark" style="font-size: 0.65rem;">Login</span>
            </a>
        </div>';
    }
}

/**
 * Fetch contacts seen/revealed by a citizen user
 */
function getUserPhoneReveals($userId, $limit = 100, $onlyToday = false) {
    $pdo = Database::getConnection();
    if (!$pdo || empty($userId)) return [];
    try {
        if ($onlyToday) {
            $today = date('Y-m-d');
            $stmt = $pdo->prepare("SELECT * FROM phone_reveals WHERE user_id = :uid AND revealed_date = :dt ORDER BY id DESC LIMIT :lim");
            $stmt->bindValue(':dt', $today, PDO::PARAM_STR);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM phone_reveals WHERE user_id = :uid ORDER BY id DESC LIMIT :lim");
        }
        $stmt->bindValue(':uid', (int)$userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log("Error fetching user phone reveals: " . $e->getMessage());
        return [];
    }
}

/**
 * Count distinct phone numbers revealed today by a user
 */
function getUserTodayRevealCount($userId) {
    $pdo = Database::getConnection();
    if (!$pdo || empty($userId)) return 0;
    try {
        $today = date('Y-m-d');
        $stmt = $pdo->prepare("SELECT COUNT(DISTINCT phone_number) FROM phone_reveals WHERE user_id = :uid AND revealed_date = :dt");
        $stmt->execute([':uid' => (int)$userId, ':dt' => $today]);
        return intval($stmt->fetchColumn() ?: 0);
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * Count total distinct phone numbers revealed by a user across all time
 */
function getUserTotalRevealCount($userId) {
    $pdo = Database::getConnection();
    if (!$pdo || empty($userId)) return 0;
    try {
        $stmt = $pdo->prepare("SELECT COUNT(DISTINCT phone_number) FROM phone_reveals WHERE user_id = :uid");
        $stmt->execute([':uid' => (int)$userId]);
        return intval($stmt->fetchColumn() ?: 0);
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * Resolve the profile/details URL for a seen representative contact (MP, MLA, MLC, Mukhiya, Sarpanch, ZP, Ward, Panch)
 */
function resolveRepresentativeProfileUrl($phone, $targetName = '', $isHindi = false) {
    static $cache = [];
    $clean = preg_replace('/[^0-9]/', '', (string)$phone);
    $p10 = strlen($clean) >= 10 ? substr($clean, -10) : $clean;
    $cacheKey = $p10 . '|' . ($isHindi ? 'hi' : 'en');
    if ($p10 !== '' && isset($cache[$cacheKey])) {
        return $cache[$cacheKey];
    }

    $prefix = $isHindi ? (SITE_URL . '/hindi') : SITE_URL;
    $pdo = Database::getConnection();
    if ($pdo && strlen($p10) >= 8) {
        $like = '%' . $p10 . '%';
        try {
            $st = $pdo->prepare("SELECT `slug` FROM `mps_loksabha` WHERE `mobile` LIKE ? LIMIT 1");
            $st->execute([$like]);
            if ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                return $cache[$cacheKey] = $prefix . '/lok-sabha/' . urlencode($r['slug']);
            }
        } catch (Throwable $e) {}

        try {
            $st = $pdo->prepare("SELECT `slug`, `mp_name` FROM `mps_rajyasabha` WHERE `mobile` LIKE ? LIMIT 1");
            $st->execute([$like]);
            if ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $sl = !empty($r['slug']) ? $r['slug'] : slugify($r['mp_name'] ?? '');
                return $cache[$cacheKey] = $prefix . '/rajya-sabha/' . urlencode($sl);
            }
        } catch (Throwable $e) {}

        try {
            $st = $pdo->prepare("SELECT `slug`, `id`, `name` FROM `mlcs` WHERE `mobile` LIKE ? LIMIT 1");
            $st->execute([$like]);
            if ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $sl = !empty($r['slug']) ? $r['slug'] : slugify($r['name'] ?? (string)$r['id']);
                return $cache[$cacheKey] = $prefix . '/mlc/' . urlencode($sl);
            }
        } catch (Throwable $e) {}

        try {
            $st = $pdo->prepare("SELECT `panchayat_name`, `district`, `district_slug`, `block` FROM `panchayats` WHERE `mukhiya_mobile` LIKE ? OR `sarpanch_mobile` LIKE ? OR `mukhiya_2016_mobile` LIKE ? LIMIT 1");
            $st->execute([$like, $like, $like]);
            if ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $dSlug = $r['district_slug'] ?: slugify($r['district']);
                $bSlug = slugify($r['block']);
                $pSlug = slugify($r['panchayat_name']);
                return $cache[$cacheKey] = $prefix . '/' . urlencode($dSlug) . '/' . urlencode($bSlug) . '/' . urlencode($pSlug);
            }
        } catch (Throwable $e) {}

        try {
            $st = $pdo->prepare("SELECT `panchayat`, `panchayat_en`, `district`, `district_slug`, `block`, `block_en` FROM `mukhiyas` WHERE `mobile` LIKE ? LIMIT 1");
            $st->execute([$like]);
            if ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $dSlug = $r['district_slug'] ?: slugify($r['district']);
                $bSlug = slugify($r['block_en'] ?: $r['block']);
                $pSlug = slugify($r['panchayat_en'] ?: $r['panchayat']);
                return $cache[$cacheKey] = $prefix . '/' . urlencode($dSlug) . '/' . urlencode($bSlug) . '/' . urlencode($pSlug);
            }
        } catch (Throwable $e) {}

        try {
            $st = $pdo->prepare("SELECT `district`, `district_slug`, `territory_no` FROM `zila_parishad_members` WHERE `mobile` LIKE ? LIMIT 1");
            $st->execute([$like]);
            if ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $dSlug = $r['district_slug'] ?: slugify($r['district']);
                $tNo = $r['territory_no'] ?: '1';
                return $cache[$cacheKey] = $prefix . '/zila-parishad/' . urlencode($dSlug) . '/' . urlencode($tNo);
            }
        } catch (Throwable $e) {}

        try {
            $st = $pdo->prepare("SELECT `panchayat`, `district`, `district_slug`, `block` FROM `panch_21_26` WHERE `mobile` LIKE ? LIMIT 1");
            $st->execute([$like]);
            if ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $dSlug = $r['district_slug'] ?: slugify($r['district']);
                $bSlug = slugify($r['block']);
                $pSlug = slugify($r['panchayat']);
                return $cache[$cacheKey] = $prefix . '/' . urlencode($dSlug) . '/' . urlencode($bSlug) . '/' . urlencode($pSlug) . '#tab-panch';
            }
        } catch (Throwable $e) {}

        try {
            $st = $pdo->prepare("SELECT `panchayat`, `district`, `district_slug`, `block` FROM `ward_21_26` WHERE `mobile` LIKE ? LIMIT 1");
            $st->execute([$like]);
            if ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $dSlug = $r['district_slug'] ?: slugify($r['district']);
                $bSlug = slugify($r['block']);
                $pSlug = slugify($r['panchayat']);
                return $cache[$cacheKey] = $prefix . '/' . urlencode($dSlug) . '/' . urlencode($bSlug) . '/' . urlencode($pSlug) . '#tab-wards';
            }
        } catch (Throwable $e) {}
    }

    $lower = strtolower((string)$targetName);
    if (strpos($lower, 'sarpanch') !== false || strpos($lower, 'panch') !== false) {
        return $cache[$cacheKey] = $prefix . '/gram-kachahari';
    }
    if (strpos($lower, 'mukhiya') !== false) {
        return $cache[$cacheKey] = $prefix . '/mukhiya';
    }
    if (strpos($lower, 'zila parishad') !== false || strpos($lower, 'zp ') !== false) {
        return $cache[$cacheKey] = $prefix . '/zila-parishad';
    }
    if (strpos($lower, 'samiti') !== false) {
        return $cache[$cacheKey] = $prefix . '/panchayat-samiti-members';
    }
    if (strpos($lower, 'mla') !== false) {
        return $cache[$cacheKey] = $prefix . '/mla';
    }
    if (strpos($lower, 'mlc') !== false) {
        return $cache[$cacheKey] = $prefix . '/mlc';
    }
    return $cache[$cacheKey] = $prefix . '/representatives';
}

/**
 * Site Base URL Provider supporting Multi-language (English and Hindi)
 */
function getSiteBaseUrl($isHindi = null) {
    if ($isHindi === true || ($isHindi === null && defined('IS_HINDI') && IS_HINDI)) {
        return SITE_URL . '/hindi';
    }
    return SITE_URL;
}

/**
 * Global Multi-language Canonical URL Provider
 */
function getSiteCanonicalUrl($customCanonical = null, $isHindi = null) {
    if (!empty($customCanonical)) {
        $clean = trim((string)$customCanonical);
        $clean = preg_replace('#^http://#i', 'https://', $clean);
        return $clean;
    }
    $base = getSiteBaseUrl($isHindi);
    $reqUri = $_SERVER['REQUEST_URI'] ?? '/';
    $cleanPath = strtok($reqUri, '?');
    if (!empty($_SERVER['HTTP_HOST'])) {
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        if (strpos($scriptDir, '/biharelection') !== false) {
            $cleanPath = preg_replace('#^/biharelection#', '', $cleanPath);
        }
    }
    if (defined('IS_HINDI') && IS_HINDI) {
        $cleanPath = preg_replace('#^/hindi#', '', $cleanPath);
    }
    return rtrim($base, '/') . '/' . ltrim($cleanPath, '/');
}

/**
 * Multilingual Hreflang Tags Provider
 */
function getSiteHreflangTags($canonicalUrl) {
    $siteUrlClean = rtrim(SITE_URL, '/');
    if (strpos($canonicalUrl, '/hindi') !== false) {
        $hiUrl = $canonicalUrl;
        $enUrl = str_replace($siteUrlClean . '/hindi', $siteUrlClean, $canonicalUrl);
        if ($enUrl === $siteUrlClean || $enUrl === $siteUrlClean . '/') {
            $enUrl = $siteUrlClean . '/';
        }
    } else {
        $enUrl = $canonicalUrl;
        $suffix = substr($canonicalUrl, strlen($siteUrlClean));
        $hiUrl = $siteUrlClean . '/hindi' . ($suffix === '/' ? '/' : $suffix);
    }
    $tags = '';
    $tags .= '    <link rel="alternate" hreflang="en" href="' . htmlspecialchars($enUrl) . '">' . "\n";
    $tags .= '    <link rel="alternate" hreflang="hi" href="' . htmlspecialchars($hiUrl) . '">' . "\n";
    $tags .= '    <link rel="alternate" hreflang="x-default" href="' . htmlspecialchars($enUrl) . '">' . "\n";
    return $tags;
}

/**
 * Clean SEO URL Routing Helpers
 */
function getMlaUrl($ac) {
    $base = getSiteBaseUrl();
    if (is_array($ac)) {
        $acNo = (int)($ac['ac_no'] ?? 0);
        $slug = $ac['slug'] ?? strtolower(str_replace(' ', '-', $ac['name'] ?? ''));
        return $base . "/mla/{$acNo}-{$slug}";
    } elseif (is_numeric($ac)) {
        $acObj = DataProvider::getConstituencyByAcNumber($ac);
        if ($acObj) {
            $slug = $acObj['slug'] ?? strtolower(str_replace(' ', '-', $acObj['name'] ?? ''));
            return $base . "/mla/{$ac}-{$slug}";
        }
        return $base . "/mla/{$ac}";
    }
    return $base . "/mla/" . trim((string)$ac, '/');
}

function getConstituencyUrl($ac) {
    return getMlaUrl($ac);
}

function getMpUrl($slug = '') {
    $base = getSiteBaseUrl();
    return $slug ? $base . "/mp/{$slug}" : $base . "/mp";
}

/**
 * Helper function to slugify text including Hindi/Devanagari scripts
 */
function slugify($text) {
    if (empty($text)) return '';

    // If string is already plain ASCII / alphanumeric with spaces/hyphens
    if (preg_match('/^[a-zA-Z0-9\s_-]+$/', (string)$text)) {
        return strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', (string)$text), '-'));
    }

    static $vowels = [
        'अ' => 'a', 'आ' => 'aa', 'इ' => 'i', 'ई' => 'ee', 'उ' => 'u', 'ऊ' => 'oo',
        'ऋ' => 'ri', 'ए' => 'e', 'ऐ' => 'ai', 'ओ' => 'o', 'औ' => 'au',
        'अं' => 'an', 'अः' => 'ah', 'ऑ' => 'o', 'ऍ' => 'e'
    ];
    static $matras = [
        'ा' => 'a', 'ि' => 'i', 'ी' => 'i', 'ु' => 'u', 'ू' => 'u', 'ृ' => 'ri',
        'े' => 'e', 'ै' => 'ai', 'ो' => 'o', 'ौ' => 'au', 'ं' => 'n', 'ँ' => 'n',
        'ः' => 'h', '्' => '', 'ॉ' => 'o', 'ॅ' => 'e', '़' => ''
    ];
    static $consonants = [
        'क' => 'k', 'ख' => 'kh', 'ग' => 'g', 'घ' => 'gh', 'ङ' => 'ng',
        'च' => 'ch', 'छ' => 'chh', 'ज' => 'j', 'झ' => 'jh', 'ञ' => 'ny',
        'ट' => 't', 'ठ' => 'th', 'ड' => 'd', 'ढ' => 'dh', 'ण' => 'n',
        'त' => 't', 'थ' => 'th', 'द' => 'd', 'ध' => 'dh', 'न' => 'n',
        'प' => 'p', 'फ' => 'ph', 'ब' => 'b', 'भ' => 'bh', 'म' => 'm',
        'य' => 'y', 'र' => 'r', 'ल' => 'l', 'व' => 'v', 'श' => 'sh',
        'ष' => 'sh', 'स' => 's', 'ह' => 'h', 'क्ष' => 'ksh', 'त्र' => 'tr', 'ज्ञ' => 'gy',
        'ड़' => 'r', 'ढ़' => 'rh', 'फ़' => 'f', 'फ़' => 'f', 'ज़' => 'z', 'ज़' => 'z', 
        'क़' => 'q', 'ख़' => 'kh', 'ग़' => 'gh', 'ड़' => 'r', 'ढ़' => 'rh'
    ];

    $chars = preg_split('//u', (string)$text, -1, PREG_SPLIT_NO_EMPTY);
    $out = '';
    $len = count($chars);

    for ($i = 0; $i < $len; $i++) {
        $c = $chars[$i];
        if (isset($vowels[$c])) {
            $out .= $vowels[$c];
        } elseif (isset($consonants[$c])) {
            $next = $chars[$i + 1] ?? '';
            $out .= $consonants[$c];
            if (!isset($matras[$next]) && $next !== '्' && $i + 1 < $len && $next !== ' ' && $next !== '-' && $next !== '_' && $next !== '(' && $next !== ')' && $next !== '.' && $next !== '/') {
                $out .= 'a';
            }
        } elseif (isset($matras[$c])) {
            $out .= $matras[$c];
        } elseif (preg_match('/[a-zA-Z0-9]/', $c)) {
            $out .= strtolower($c);
        } elseif ($c === ' ' || $c === '-' || $c === '_' || $c === '/' || $c === ',' || $c === '.') {
            $out .= '-';
        }
    }

    return strtolower(trim(preg_replace('/-+/', '-', $out), '-'));
}

function getMlcUrl($slug = '') {
    $base = getSiteBaseUrl();
    return $slug ? $base . "/mlc/{$slug}" : $base . "/mlc";
}

function getVidhanParishadElectionUrl() {
    $base = getSiteBaseUrl();
    return $base . "/vidhan-parishad-election";
}

function getGraduatesConstituencyUrl($slug = '') {
    $base = getSiteBaseUrl();
    return $slug ? $base . "/graduates-constituency#{$slug}" : $base . "/graduates-constituency";
}

function getTeachersConstituencyUrl($slug = '') {
    $base = getSiteBaseUrl();
    return $slug ? $base . "/teachers-constituency#{$slug}" : $base . "/teachers-constituency";
}

function getDistrictUrl($slug, $subpath = '') {
    $base = getSiteBaseUrl();
    $slugClean = strtolower(trim((string)$slug));
    if ($subpath) {
        $subClean = strtolower(trim((string)$subpath));
        return $base . "/district/{$slugClean}/{$subClean}";
    }
    return $base . "/district/{$slugClean}";
}

function getPanchayatUrl($districtSlug = '', $blockSlugOrPanchayat = '', $panchayatSlug = '') {
    $base = getSiteBaseUrl();
    $d = slugify($districtSlug);
    if ($panchayatSlug) {
        $b = slugify($blockSlugOrPanchayat);
        $p = slugify($panchayatSlug);
        if ($d && $b && $p) {
            return $base . "/{$d}/{$b}/{$p}";
        }
    }
    $p = slugify($blockSlugOrPanchayat);
    if ($d && $p) {
        return $base . "/panchayat/{$d}/{$p}";
    } elseif ($d) {
        return $base . "/panchayat/{$d}";
    }
    return $base . "/panchayat";
}

function getMukhiyaUrl($districtSlug = '', $panchayatSlug = '') {
    return getPanchayatUrl($districtSlug, $panchayatSlug);
}

function getSarpanchUrl($districtSlug = '', $panchayatSlug = '') {
    return getPanchayatUrl($districtSlug, $panchayatSlug);
}

function getZilaParishadUrl($districtSlug = '', $wardNo = '') {
    $base = getSiteBaseUrl();
    $d = slugify($districtSlug);
    $w = trim((string)$wardNo);
    if ($d && $w !== '') {
        return $base . "/zila-parishad/{$d}/{$w}";
    } elseif ($d) {
        return $base . "/zila-parishad/{$d}";
    }
    return $base . "/zila-parishad";
}

function getPanchayatSamitiUrl($districtSlug = '', $blockSlug = '') {
    $base = getSiteBaseUrl();
    $d = slugify($districtSlug);
    $b = slugify($blockSlug);
    if ($d && $b) {
        return $base . "/panchayat-samiti/{$d}/{$b}";
    } elseif ($d) {
        return $base . "/panchayat-samiti/{$d}";
    }
    return $base . "/panchayat-samiti";
}

function getBlockUrl($districtSlug = '', $blockSlug = '') {
    $base = getSiteBaseUrl();
    $d = slugify($districtSlug);
    $b = slugify($blockSlug);
    if ($d && $b) {
        return $base . "/block/{$d}/{$b}";
    } elseif ($b) {
        return $base . "/block/{$b}";
    } elseif ($d) {
        return $base . "/blocks?district={$d}";
    }
    return $base . "/blocks";
}

function getCensusUrl($districtSlug = '', $subdistrictSlug = '') {
    $base = getSiteBaseUrl();
    if ($districtSlug && $subdistrictSlug) {
        return $base . "/census/{$districtSlug}/{$subdistrictSlug}";
    } elseif ($districtSlug) {
        return $base . "/census/{$districtSlug}";
    }
    return $base . "/census";
}

function getVillageUrl($districtSlug = '', $blockSlug = '', $villageSlugOrCode = '') {
    $base = getSiteBaseUrl();
    $d = slugify($districtSlug);
    $b = slugify($blockSlug);
    $v = is_numeric($villageSlugOrCode) ? (string)$villageSlugOrCode : slugify($villageSlugOrCode);
    
    if (is_numeric($villageSlugOrCode) && empty($d)) {
        return $base . "/village/{$villageSlugOrCode}";
    }
    if ($d && $b && $v) {
        return $base . "/village/{$d}/{$b}/{$v}";
    } elseif ($d && $b) {
        return $base . "/village/{$d}/{$b}";
    } elseif ($d) {
        return $base . "/village/{$d}";
    }
    return $base . "/village";
}

function getTownUrl($districtSlug = '', $townSlugOrCode = '', $slumSlugOrId = '') {
    $base = getSiteBaseUrl();
    $d = slugify($districtSlug);
    $t = is_numeric($townSlugOrCode) ? (string)$townSlugOrCode : slugify($townSlugOrCode);
    $s = is_numeric($slumSlugOrId) ? (string)$slumSlugOrId : slugify($slumSlugOrId);
    
    if ($d && $t && $s) {
        return $base . "/town/{$d}/{$t}/{$s}";
    }
    if (is_numeric($townSlugOrCode) && empty($d)) {
        return $base . "/town/{$townSlugOrCode}";
    }
    if ($d && $t) {
        return $base . "/town/{$d}/{$t}";
    } elseif ($d) {
        return $base . "/town/{$d}";
    }
    return $base . "/town";
}

function getSlumUrl($districtSlug = '', $townSlug = '', $slumSlugOrId = '') {
    return getTownUrl($districtSlug, $townSlug, $slumSlugOrId);
}

function getCasteSurveyUrl($codeOrSlug = '') {
    $base = getSiteBaseUrl();
    if ($codeOrSlug !== '') {
        return $base . "/caste-survey/" . urlencode((string)$codeOrSlug);
    }
    return $base . "/caste-survey";
}

function getBiharActsUrl($year = null, $category = null) {
    $base = getSiteBaseUrl();
    $params = [];
    if ($year !== null && $year !== '') {
        $params['year'] = $year;
    }
    if ($category !== null && $category !== '') {
        $params['category'] = $category;
    }
    if (!empty($params)) {
        return $base . "/bihar-acts?" . http_build_query($params);
    }
    return $base . "/bihar-acts";
}

function getAdvertiseUrl($params = []) {
    $base = getSiteBaseUrl();
    $baseUrl = $base . "/advertise";
    if (!empty($params)) {
        if (is_array($params)) {
            return $baseUrl . '?' . http_build_query($params);
        } elseif (is_string($params) || is_numeric($params)) {
            return $baseUrl . '?' . ltrim((string)$params, '?');
        }
    }
    return $baseUrl;
}

function getBlogUrl($slug = '') {
    $base = getSiteBaseUrl();
    return $slug ? $base . "/blog/" . ltrim($slug, '/') : $base . "/blog/";
}

/**
 * Fuzzy and phonetic block/subdistrict matching across Hindi/English transliterations
 */
if (!function_exists('isBlockMatch')) {
    function isBlockMatch($b1, $b2) {
        if (empty($b1) || empty($b2)) return false;

        static $aliases = [
            'fatwah' => 'phatuha', 'daniawan' => 'daniyova', 'phulwari' => 'phulavari',
            'dinapur' => 'danapur', 'arrah' => 'ara', 'biharsharif' => 'bihar',
            'sasaram' => 'sahasaram', 'deori' => 'devari', 'marhaura' => 'madhaura',
            'rohtas' => 'rohatas', 'bagaha' => 'bagaha', 'narkatiaganj' => 'narakatiyaganj'
        ];

        $s1 = str_replace(['ph', 'aa', 'ee', 'oo', 'w', 'v', 'chh', 'dh', 'rh', 'sh'], ['f', 'a', 'i', 'u', 'v', 'v', 'ch', 'd', 'r', 's'], slugify($b1));
        $s2 = str_replace(['ph', 'aa', 'ee', 'oo', 'w', 'v', 'chh', 'dh', 'rh', 'sh'], ['f', 'a', 'i', 'u', 'v', 'v', 'ch', 'd', 'r', 's'], slugify($b2));
        
        if ($s1 === $s2) return true;
        if (strcasecmp($b1, $b2) === 0) return true;

        // Check aliases
        $a1 = $aliases[slugify($b1)] ?? $aliases[$s1] ?? null;
        $a2 = $aliases[slugify($b2)] ?? $aliases[$s2] ?? null;
        if (($a1 && ($a1 === $s2 || strpos($s2, $a1) !== false || strpos($a1, $s2) !== false)) ||
            ($a2 && ($a2 === $s1 || strpos($s1, $a2) !== false || strpos($a2, $s1) !== false))) {
            return true;
        }
        
        // Substring match
        if (strlen($s1) >= 4 && strlen($s2) >= 4 && (strpos($s1, $s2) !== false || strpos($s2, $s1) !== false)) return true;
        
        // Consonant skeletal exact match (also normalize w/v and silent h/y)
        $c1 = preg_replace('/[aeiouwyh\-_]+/', '', $s1);
        $c2 = preg_replace('/[aeiouwyh\-_]+/', '', $s2);
        if ($c1 === $c2 && strlen($c1) >= 2) return true;
        
        // Hyphenated parts (e.g. Dinapur in Dinapur-Cum-Khagaul)
        $parts1 = explode('-', $s1);
        $parts2 = explode('-', $s2);
        foreach ($parts1 as $p1) {
            foreach ($parts2 as $p2) {
                if (strlen($p1) >= 4 && strlen($p2) >= 4) {
                    if ($p1 === $p2 || strpos($p1, $p2) !== false || strpos($p2, $p1) !== false) return true;
                    $cp1 = preg_replace('/[aeiouwyh\-_]+/', '', $p1);
                    $cp2 = preg_replace('/[aeiouwyh\-_]+/', '', $p2);
                    if ($cp1 === $cp2 && strlen($cp1) >= 2) return true;
                }
            }
        }

        if (strlen($s1) >= 5 && strlen($s2) >= 5 && levenshtein($s1, $s2) <= 1) return true;
        return false;
    }
}

/**
 * Fuzzy and phonetic panchayat name matching across Hindi/English transliterations
 */
if (!function_exists('isPanchayatMatch')) {
    function isPanchayatMatch($p1, $p2) {
        if (empty($p1) || empty($p2)) return false;
        $s1 = str_replace(['ph', 'aa', 'ee', 'oo', 'w', 'v', 'chh', 'dh', 'rh', 'sh'], ['f', 'a', 'i', 'u', 'v', 'v', 'ch', 'd', 'r', 's'], slugify($p1));
        $s2 = str_replace(['ph', 'aa', 'ee', 'oo', 'w', 'v', 'chh', 'dh', 'rh', 'sh'], ['f', 'a', 'i', 'u', 'v', 'v', 'ch', 'd', 'r', 's'], slugify($p2));
        if ($s1 === $s2) return true;
        if (strcasecmp($p1, $p2) === 0) return true;
        if (strpos($s1, $s2) !== false || strpos($s2, $s1) !== false) return true;
        
        $c1 = preg_replace('/[aeiou\-_]+/', '', $s1);
        $c2 = preg_replace('/[aeiou\-_]+/', '', $s2);
        if ($c1 === $c2 && strlen($c1) >= 2) return true;
        if (strlen($c1) >= 3 && strlen($c2) >= 3 && (strpos($c1, $c2) !== false || strpos($c2, $c1) !== false)) return true;
        
        if (levenshtein($s1, $s2) <= 2) return true;
        if (strlen($c1) >= 3 && strlen($c2) >= 3 && levenshtein($c1, $c2) <= 1) return true;
        return false;
    }
}




