<?php
/**
 * BiharElection.com - Advertisement Display & Impression/Location Tracking Helper
 */

if (!function_exists('ensureAdTrackingTables')) {
    function ensureAdTrackingTables(?PDO $pdo): void
    {
        if (!$pdo) {
            return;
        }
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `ad_impressions` (
                `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
                `ad_id` INT NOT NULL,
                `event_type` VARCHAR(20) NOT NULL DEFAULT 'view',
                `page_url` VARCHAR(255) NOT NULL,
                `page_type` VARCHAR(60) NOT NULL DEFAULT 'general',
                `target_context` VARCHAR(150) DEFAULT NULL,
                `viewer_ip` VARCHAR(45) DEFAULT NULL,
                `user_agent` VARCHAR(255) DEFAULT NULL,
                `referer` VARCHAR(255) DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_ad_id` (`ad_id`),
                INDEX `idx_event_type` (`event_type`),
                INDEX `idx_page_type` (`page_type`),
                INDEX `idx_created_at` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $colChk = $pdo->query("SHOW COLUMNS FROM `advertisements` LIKE 'website_url'");
            if ($colChk && $colChk->rowCount() === 0) {
                $pdo->exec("ALTER TABLE `advertisements` ADD COLUMN `website_url` VARCHAR(255) DEFAULT NULL AFTER `banner_url`");
            }
            $ctaChk = $pdo->query("SHOW COLUMNS FROM `advertisements` LIKE 'cta_type'");
            if ($ctaChk && $ctaChk->rowCount() === 0) {
                $pdo->exec("ALTER TABLE `advertisements` ADD COLUMN `cta_type` VARCHAR(30) NOT NULL DEFAULT 'AUTO' AFTER `website_url`");
            }
            $appChk = $pdo->query("SHOW COLUMNS FROM `advertisements` LIKE 'app_url'");
            if ($appChk && $appChk->rowCount() === 0) {
                $pdo->exec("ALTER TABLE `advertisements` ADD COLUMN `app_url` VARCHAR(255) DEFAULT NULL AFTER `cta_type`");
            }
            $adCodeChk = $pdo->query("SHOW COLUMNS FROM `advertisements` LIKE 'ad_code'");
            if ($adCodeChk && $adCodeChk->rowCount() === 0) {
                $pdo->exec("ALTER TABLE `advertisements` ADD COLUMN `ad_code` LONGTEXT DEFAULT NULL AFTER `app_url`");
            }

            $pdo->exec("CREATE TABLE IF NOT EXISTS `site_settings` (
                `setting_key` VARCHAR(100) PRIMARY KEY,
                `setting_value` LONGTEXT DEFAULT NULL,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            // Seed first advertisement for https://apprise.morg.in if not already present
            $appriseChk = $pdo->query("SELECT `id`, `banner_url` FROM `advertisements` WHERE `website_url` LIKE '%apprise.morg.in%' OR `client_name` LIKE '%APPRISE%' LIMIT 1");
            $appriseRow = $appriseChk ? $appriseChk->fetch(PDO::FETCH_ASSOC) : null;
            if (!$appriseRow) {
                $stmtSeed = $pdo->prepare("INSERT INTO `advertisements` (`product_type`, `client_name`, `contact_phone`, `contact_email`, `target_entity`, `amount`, `banner_url`, `website_url`, `status`, `start_date`, `end_date`)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'ACTIVE', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR))");
                $stmtSeed->execute([
                    'Statewide Header / Homepage Banner (1 Month)',
                    'APPRISE ERP — Offerplant Technologies',
                    '9431400000',
                    'info@apprise.morg.in',
                    'All Bihar (Education & Training ERP)',
                    15000.00,
                    'uploads/ads/apprise-erp-banner.jpg',
                    'https://apprise.morg.in'
                ]);
            } elseif (empty($appriseRow['banner_url'])) {
                $pdo->prepare("UPDATE `advertisements` SET `banner_url` = 'uploads/ads/apprise-erp-banner.jpg' WHERE `id` = ?")
                    ->execute([(int)$appriseRow['id']]);
            }

            // Seed second advertisement for https://localneta.com (Website Click)
            $localnetaChk = $pdo->query("SELECT `id`, `banner_url` FROM `advertisements` WHERE `website_url` LIKE '%localneta.com%' OR `client_name` LIKE '%LocalNeta%' LIMIT 1");
            $localnetaRow = $localnetaChk ? $localnetaChk->fetch(PDO::FETCH_ASSOC) : null;
            if (!$localnetaRow) {
                $stmtLn = $pdo->prepare("INSERT INTO `advertisements` (`product_type`, `client_name`, `contact_phone`, `contact_email`, `target_entity`, `amount`, `banner_url`, `website_url`, `cta_type`, `status`, `start_date`, `end_date`)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'WEBSITE', 'ACTIVE', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR))");
                $stmtLn->execute([
                    'Statewide Header / Homepage Banner (1 Month)',
                    'LocalNeta.com — Local Leaders & Civic Network',
                    '9431400000',
                    'contact@localneta.com',
                    'All Bihar (Hyperlocal Civic Portal)',
                    15000.00,
                    'uploads/ads/localneta-banner.jpg',
                    'https://localneta.com'
                ]);
            } elseif (empty($localnetaRow['banner_url'])) {
                $pdo->prepare("UPDATE `advertisements` SET `banner_url` = 'uploads/ads/localneta-banner.jpg', `cta_type` = 'WEBSITE' WHERE `id` = ?")
                    ->execute([(int)$localnetaRow['id']]);
            }
        } catch (Throwable $e) {
            // Ignore table creation errors on read-only fallback
        }
    }
}

if (!function_exists('detectAdPageContext')) {
    function detectAdPageContext(): array
    {
        $script = strtolower(basename((string)($_SERVER['PHP_SELF'] ?? 'index.php')));
        $uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
        $pathOnly = parse_url($uri, PHP_URL_PATH) ?: '/';

        $panchayatScripts = [
            'panchayat.php', 'gram-kachahari.php', 'mukhiya.php',
            'panchayat-samiti-members.php', 'panchayat-samiti.php',
            'ward-member.php', 'sarpanch.php', 'panch.php'
        ];
        $districtScripts = [
            'district.php', 'block.php', 'village.php', 'town.php', 'zila-parishad.php'
        ];
        $vipScripts = [
            'constituency.php', 'mla.php', 'mp.php', 'mlc.php',
            'vidhan-parishad-election.php', 'graduates-constituency.php', 'teachers-constituency.php'
        ];

        $pageType = 'statewide';
        if (in_array($script, $panchayatScripts, true)) {
            $pageType = 'panchayat';
        } elseif (in_array($script, $districtScripts, true)) {
            $pageType = 'district';
        } elseif (in_array($script, $vipScripts, true)) {
            $pageType = 'vip';
        }

        $target = '';
        foreach (['panchayat', 'constituency', 'district', 'block', 'slug'] as $param) {
            if (!empty($_GET[$param])) {
                $target = trim((string)$_GET[$param]);
                break;
            }
        }
        if ($target === '') {
            $target = 'Bihar Statewide';
        }

        return [
            'script'         => $script,
            'page_url'       => substr($pathOnly, 0, 255),
            'page_type'      => $pageType,
            'target_context' => substr($target, 0, 150),
        ];
    }
}

if (!function_exists('adMatchesPageType')) {
    function adMatchesPageType(string $productType, string $pageType): bool
    {
        $pt = strtolower($productType);

        if ($pageType === 'footer_desktop') {
            return strpos($pt, 'footer_desktop') !== false || strpos($pt, 'footer desktop') !== false;
        }
        if ($pageType === 'footer_banner') {
            return strpos($pt, 'footer_banner') !== false || strpos($pt, 'footer banner') !== false || strpos($pt, 'statewide') !== false;
        }

        // Statewide / Homepage Banner shows everywhere (except dedicated footer_desktop slot)
        if (strpos($pt, 'statewide') !== false || strpos($pt, 'homepage') !== false || strpos($pt, 'homepage_top') !== false) {
            return true;
        }

        if ($pageType === 'panchayat') {
            return strpos($pt, 'panchayat') !== false || strpos($pt, 'kachahari') !== false;
        }
        if ($pageType === 'district') {
            return strpos($pt, 'district') !== false || strpos($pt, 'local business') !== false;
        }
        if ($pageType === 'vip') {
            return strpos($pt, 'vip') !== false
                || strpos($pt, 'candidate') !== false
                || strpos($pt, 'ac_exclusive') !== false
                || strpos($pt, 'mp') !== false
                || strpos($pt, 'mla') !== false
                || strpos($pt, 'mlc') !== false;
        }

        return false;
    }
}

if (!function_exists('getMatchingActiveAds')) {
    function getMatchingActiveAds(?PDO $pdo, string $pageType, string $targetContext): array
    {
        if (!$pdo) {
            return [];
        }
        try {
            ensureAdTrackingTables($pdo);
            $stmt = $pdo->query("
                SELECT * FROM `advertisements`
                WHERE `status` = 'ACTIVE'
                  AND (`start_date` IS NULL OR `start_date` <= CURDATE())
                  AND (`end_date` IS NULL OR `end_date` >= CURDATE())
                ORDER BY `id` DESC
            ");
            if (!$stmt) {
                return [];
            }
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (empty($rows)) {
                return [];
            }

            $exactMatches = [];
            $generalMatches = [];
            $normTarget = strtolower(str_replace(['-', '_'], ' ', $targetContext));

            foreach ($rows as $ad) {
                if (!adMatchesPageType((string)($ad['product_type'] ?? ''), $pageType)) {
                    continue;
                }
                $adTarget = strtolower(trim((string)($ad['target_entity'] ?? '')));
                $adTargetNorm = str_replace(['-', '_'], ' ', $adTarget);

                if ($adTargetNorm !== '' && $normTarget !== '' && $normTarget !== 'bihar statewide' &&
                    (strpos($adTargetNorm, $normTarget) !== false || strpos($normTarget, $adTargetNorm) !== false)) {
                    $exactMatches[] = $ad;
                } else {
                    $generalMatches[] = $ad;
                }
            }

            return !empty($exactMatches) ? array_merge($exactMatches, $generalMatches) : $generalMatches;
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('getMatchingActiveAd')) {
    function getMatchingActiveAd(?PDO $pdo, string $pageType, string $targetContext): ?array
    {
        $pool = getMatchingActiveAds($pdo, $pageType, $targetContext);
        if (empty($pool)) {
            return null;
        }
        return $pool[array_rand($pool)];
    }
}

if (!function_exists('isStaticAssetUrl')) {
    function isStaticAssetUrl(string $urlPath): bool
    {
        $path = strtolower((string)parse_url($urlPath, PHP_URL_PATH));
        if ($path === '') {
            return false;
        }
        if (preg_match('/\.(jpg|jpeg|png|gif|webp|svg|ico|css|js|woff2?|ttf|eot|map|xml|txt|json|pdf)$/i', $path)) {
            return true;
        }
        return false;
    }
}

if (!function_exists('logAdImpression')) {
    function logAdImpression(?PDO $pdo, int $adId, array $ctx, string $eventType = 'view'): void
    {
        if (!$pdo || $adId <= 0) {
            return;
        }
        if (function_exists('http_response_code') && http_response_code() === 404) {
            return;
        }
        if (isStaticAssetUrl((string)($ctx['page_url'] ?? ''))) {
            return;
        }
        $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        if ($ua !== '' && preg_match('/bot|crawl|spider|slurp|curl|wget|python-requests|headless/i', $ua)) {
            return;
        }

        try {
            ensureAdTrackingTables($pdo);
            $ip = (string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '');
            if (strpos($ip, ',') !== false) {
                $ip = trim(explode(',', $ip)[0]);
            }
            $ref = (string)($_SERVER['HTTP_REFERER'] ?? '');

            $stmt = $pdo->prepare("
                INSERT INTO `ad_impressions` (`ad_id`, `event_type`, `page_url`, `page_type`, `target_context`, `viewer_ip`, `user_agent`, `referer`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $adId,
                $eventType === 'click' ? 'click' : 'view',
                substr((string)($ctx['page_url'] ?? '/'), 0, 255),
                substr((string)($ctx['page_type'] ?? 'general'), 0, 60),
                substr((string)($ctx['target_context'] ?? ''), 0, 150),
                substr($ip, 0, 45),
                substr($ua, 0, 255),
                substr($ref, 0, 255),
            ]);
        } catch (Throwable $e) {
            // Never break page rendering on analytics failure
        }
    }
}

if (!function_exists('getAdAnalytics')) {
    function getAdAnalytics(?PDO $pdo, int $adId): array
    {
        $result = [
            'total_views'  => 0,
            'today_views'  => 0,
            'unique_ips'   => 0,
            'total_clicks' => 0,
            'by_page'      => [],
            'daily_trend'  => [],
            'recent_logs'  => [],
        ];
        if (!$pdo || $adId <= 0) {
            return $result;
        }

        try {
            ensureAdTrackingTables($pdo);
            $assetFilter = " AND `page_url` NOT REGEXP '\\\\.(jpg|jpeg|png|gif|webp|svg|ico|css|js|woff2?|ttf|eot|map|xml|txt|json|pdf)$' ";

            $stmtSum = $pdo->prepare("
                SELECT
                    SUM(CASE WHEN `event_type` = 'view' THEN 1 ELSE 0 END) AS total_views,
                    SUM(CASE WHEN `event_type` = 'view' AND DATE(`created_at`) = CURDATE() THEN 1 ELSE 0 END) AS today_views,
                    COUNT(DISTINCT CASE WHEN `event_type` = 'view' AND `viewer_ip` IS NOT NULL AND `viewer_ip` != '' THEN `viewer_ip` END) AS unique_ips,
                    SUM(CASE WHEN `event_type` = 'click' THEN 1 ELSE 0 END) AS total_clicks
                FROM `ad_impressions`
                WHERE `ad_id` = ? {$assetFilter}
            ");
            $stmtSum->execute([$adId]);
            $sumRow = $stmtSum->fetch(PDO::FETCH_ASSOC);
            if ($sumRow) {
                $result['total_views']  = (int)($sumRow['total_views'] ?? 0);
                $result['today_views']  = (int)($sumRow['today_views'] ?? 0);
                $result['unique_ips']   = (int)($sumRow['unique_ips'] ?? 0);
                $result['total_clicks'] = (int)($sumRow['total_clicks'] ?? 0);
            }

            $stmtPages = $pdo->prepare("
                SELECT `page_url`, `page_type`, `target_context`,
                       COUNT(*) AS views,
                       COUNT(DISTINCT `viewer_ip`) AS unique_visitors,
                       MAX(`created_at`) AS last_seen
                FROM `ad_impressions`
                WHERE `ad_id` = ? AND `event_type` = 'view' {$assetFilter}
                GROUP BY `page_url`, `page_type`, `target_context`
                ORDER BY views DESC, last_seen DESC
                LIMIT 20
            ");
            $stmtPages->execute([$adId]);
            $result['by_page'] = $stmtPages->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $stmtRecent = $pdo->prepare("
                SELECT `event_type`, `page_url`, `page_type`, `target_context`, `viewer_ip`, `created_at`
                FROM `ad_impressions`
                WHERE `ad_id` = ? {$assetFilter}
                ORDER BY `id` DESC
                LIMIT 15
            ");
            $stmtRecent->execute([$adId]);
            $result['recent_logs'] = $stmtRecent->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $stmtDaily = $pdo->prepare("
                SELECT DATE(`created_at`) AS day_date,
                       SUM(CASE WHEN `event_type` = 'view' THEN 1 ELSE 0 END) AS views,
                       SUM(CASE WHEN `event_type` = 'click' THEN 1 ELSE 0 END) AS clicks
                FROM `ad_impressions`
                WHERE `ad_id` = ? AND `created_at` >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) {$assetFilter}
                GROUP BY DATE(`created_at`)
                ORDER BY day_date ASC
            ");
            $stmtDaily->execute([$adId]);
            $result['daily_trend'] = $stmtDaily->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            // Return defaults
        }

        return $result;
    }
}

if (!function_exists('resolveAdCtaMeta')) {
    function resolveAdCtaMeta(array $ad, bool $isHindi = false): array
    {
        $ctaType = strtoupper(trim((string)($ad['cta_type'] ?? 'AUTO')));
        $websiteUrl = trim((string)($ad['website_url'] ?? ''));
        $appUrl = trim((string)($ad['app_url'] ?? ''));

        if ($ctaType === 'AUTO' || $ctaType === '') {
            if ($appUrl !== '') {
                $ctaType = 'APP_DOWNLOAD';
            } elseif ($websiteUrl !== '') {
                $ctaType = 'WEBSITE';
            } else {
                $ctaType = 'WHATSAPP';
            }
        }

        switch ($ctaType) {
            case 'CALL':
                return [
                    'type'  => 'CALL',
                    'label' => $isHindi ? 'कॉल करें' : 'Call Now',
                    'icon'  => 'bi-telephone-fill',
                    'btn'   => 'btn-primary',
                ];
            case 'APP_DOWNLOAD':
                return [
                    'type'  => 'APP_DOWNLOAD',
                    'label' => $isHindi ? 'ऐप डाउनलोड करें' : 'Download App',
                    'icon'  => 'bi-google-play',
                    'btn'   => 'btn-dark',
                ];
            case 'WEBSITE':
                return [
                    'type'  => 'WEBSITE',
                    'label' => $isHindi ? 'वेबसाइट देखें' : 'Visit Website',
                    'icon'  => 'bi-box-arrow-up-right',
                    'btn'   => 'btn-primary',
                ];
            case 'VIEW':
                return [
                    'type'  => 'VIEW',
                    'label' => $isHindi ? 'देखें / विवरण' : 'View More',
                    'icon'  => 'bi-eye-fill',
                    'btn'   => 'btn-info text-white',
                ];
            case 'WHATSAPP':
            default:
                return [
                    'type'  => 'WHATSAPP',
                    'label' => $isHindi ? 'व्हाट्सएप करें' : 'WhatsApp',
                    'icon'  => 'bi-whatsapp',
                    'btn'   => 'btn-success',
                ];
        }
    }
}

if (!function_exists('renderSponsoredBanner')) {
    function renderSponsoredBanner(bool $isHindi = false): void
    {
        $ctx = detectAdPageContext();
        if (isStaticAssetUrl($ctx['page_url'])) {
            return;
        }
        $skipScripts = ['advertise.php', 'login.php', 'register.php', 'edit-profile.php', 'dashboard.php', 'forgot-password.php', 'reset-password.php'];
        if (in_array($ctx['script'], $skipScripts, true)) {
            return;
        }
        if (strpos((string)($_SERVER['PHP_SELF'] ?? ''), '/admin/') !== false) {
            return;
        }

        if (!class_exists('Database') || !defined('SITE_URL')) {
            return;
        }

        try {
            $pdo = Database::getConnection();
            $ads = getMatchingActiveAds($pdo, $ctx['page_type'], $ctx['target_context']);
            // Keep Google AdSense / ad_code units and footer-only ads out of the 5-second top carousel
            $ads = array_values(array_filter($ads, function ($item) {
                $pt = strtoupper(trim((string)($item['product_type'] ?? '')));
                return trim((string)($item['ad_code'] ?? '')) === ''
                    && strpos($pt, 'FOOTER_DESKTOP') === false
                    && strpos($pt, 'FOOTER DESKTOP') === false;
            }));
            if (empty($ads)) {
                return;
            }

            // Log initial impression for the first displayed ad
            logAdImpression($pdo, (int)$ads[0]['id'], $ctx, 'view');

            $sponsoredLabel = $isHindi ? 'प्रायोजित विज्ञापन' : 'Sponsored';
            $advertiseHereUrl = $isHindi ? SITE_URL . '/hindi/advertise' : SITE_URL . '/advertise';
            $advertiseHereLabel = $isHindi ? 'यहाँ विज्ञापन दें' : 'Advertise Here';
            $carouselId = 'beAdCarousel_' . substr(md5((string)mt_rand()), 0, 6);
            $adCount = count($ads);
            ?>
            <style>
                .be-sponsored-card {
                    border: 1px solid rgba(245, 158, 11, 0.45);
                    box-shadow: 0 6px 22px -6px rgba(15, 23, 42, 0.22), 0 0 0 1px rgba(255, 255, 255, 0.08) inset;
                    transition: transform 0.22s ease, box-shadow 0.22s ease;
                }
                .be-sponsored-card:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 12px 28px -8px rgba(15, 23, 42, 0.32), 0 0 0 1px rgba(245, 158, 11, 0.45);
                }
                .be-sponsored-pill {
                    background: rgba(15, 23, 42, 0.78);
                    backdrop-filter: blur(6px);
                    -webkit-backdrop-filter: blur(6px);
                    border: 1px solid rgba(245, 158, 11, 0.45);
                    font-size: 0.66rem;
                    letter-spacing: 0.03em;
                }
                .be-ad-slide {
                    display: none;
                    animation: beAdFadeIn 0.45s ease;
                }
                .be-ad-slide.is-active {
                    display: block;
                }
                @keyframes beAdFadeIn {
                    from { opacity: 0.35; }
                    to { opacity: 1; }
                }
                .be-ad-dots {
                    display: flex;
                    gap: 5px;
                    align-items: center;
                    background: rgba(15, 23, 42, 0.65);
                    padding: 3px 7px;
                    border-radius: 999px;
                }
                .be-ad-dot {
                    width: 7px;
                    height: 7px;
                    border-radius: 50%;
                    background: rgba(255, 255, 255, 0.45);
                    border: 0;
                    padding: 0;
                    cursor: pointer;
                    transition: background 0.2s, transform 0.2s;
                }
                .be-ad-dot.is-active {
                    background: #f59e0b;
                    transform: scale(1.25);
                }
            </style>
            <div class="container my-2">
                <div id="<?php echo $carouselId; ?>" class="rounded-4 overflow-hidden bg-white be-sponsored-card position-relative">
                    <?php foreach ($ads as $idx => $ad):
                        $adId = (int)$ad['id'];
                        $clientName = htmlspecialchars((string)($ad['client_name'] ?? 'Sponsored'), ENT_QUOTES, 'UTF-8');
                        $productType = htmlspecialchars((string)($ad['product_type'] ?? ''), ENT_QUOTES, 'UTF-8');
                        $targetEntity = htmlspecialchars((string)($ad['target_entity'] ?: 'Bihar'), ENT_QUOTES, 'UTF-8');
                        $bannerUrl = trim((string)($ad['banner_url'] ?? ''));
                        $adCode = trim((string)($ad['ad_code'] ?? ''));
                        $websiteUrl = trim((string)($ad['website_url'] ?? ''));
                        $ctaMeta = resolveAdCtaMeta($ad, $isHindi);
                        $clickUrl = SITE_URL . '/api/ad-click.php?id=' . $adId . '&page=' . urlencode($ctx['page_url']) . '&type=' . urlencode($ctx['page_type']) . '&ctx=' . urlencode($ctx['target_context']);
                        $viewPingUrl = SITE_URL . '/api/ad-click.php?event=view&id=' . $adId . '&page=' . urlencode($ctx['page_url']) . '&type=' . urlencode($ctx['page_type']) . '&ctx=' . urlencode($ctx['target_context']);
                        $contactLabel = $ctaMeta['label'];
                        $btnIcon = $ctaMeta['icon'];
                        $btnClass = $ctaMeta['btn'];
                    ?>
                    <div class="be-ad-slide <?php echo $idx === 0 ? 'is-active' : ''; ?>" data-ad-id="<?php echo $adId; ?>" data-view-url="<?php echo htmlspecialchars($viewPingUrl); ?>">
                        <?php if ($adCode !== ''): ?>
                            <div class="p-2 text-center bg-white">
                                <?php echo $adCode; ?>
                            </div>
                        <?php elseif ($bannerUrl !== ''): ?>
                            <?php $imgSrc = (strpos($bannerUrl, 'http') === 0) ? $bannerUrl : SITE_URL . '/' . ltrim($bannerUrl, '/'); ?>
                            <div class="position-relative">
                                <a href="<?php echo htmlspecialchars($clickUrl); ?>" <?php echo $ctaMeta['type'] === 'CALL' ? '' : 'target="_blank"'; ?> rel="noopener sponsored" class="d-block text-decoration-none">
                                    <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo $clientName; ?>" class="w-100 d-block" style="height: auto; max-height: 115px; object-fit: cover; object-position: center;">
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="p-3 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: linear-gradient(90deg, #fffbeb 0%, #ffffff 55%, #f8fafc 100%);">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="badge bg-warning text-dark fw-bold px-2.5 py-1 rounded-pill" style="font-size: 0.72rem;">
                                        <i class="bi bi-megaphone-fill me-1"></i><?php echo $sponsoredLabel; ?>
                                    </span>
                                    <div>
                                        <div class="fw-bold text-dark" style="font-size: 0.98rem;">
                                            <?php echo $clientName; ?>
                                            <span class="badge bg-primary bg-opacity-10 text-primary ms-1 fw-semibold" style="font-size: 0.72rem;"><?php echo $targetEntity; ?></span>
                                        </div>
                                        <div class="text-muted" style="font-size: 0.78rem;">
                                            <?php echo $websiteUrl !== '' ? htmlspecialchars(parse_url($websiteUrl, PHP_URL_HOST) ?: $websiteUrl) . ' &bull; ' : ''; ?><?php echo $productType; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <a href="<?php echo htmlspecialchars($clickUrl); ?>" <?php echo $ctaMeta['type'] === 'CALL' ? '' : 'target="_blank"'; ?> rel="noopener sponsored" class="btn btn-sm <?php echo $btnClass; ?> rounded-pill px-3 fw-bold">
                                        <i class="bi <?php echo $btnIcon; ?> me-1"></i><?php echo $contactLabel; ?>
                                    </a>
                                    <a href="<?php echo htmlspecialchars($advertiseHereUrl); ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-2.5" style="font-size: 0.75rem;">
                                        <?php echo $advertiseHereLabel; ?>
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>

                    <span class="badge text-warning position-absolute top-0 end-0 m-2 px-2 py-1 rounded-pill be-sponsored-pill">
                        <i class="bi bi-stars me-1"></i><?php echo $sponsoredLabel; ?>
                    </span>
                    <a href="<?php echo htmlspecialchars($advertiseHereUrl); ?>" class="badge text-white-50 text-decoration-none position-absolute bottom-0 end-0 m-2 px-2 py-1 rounded-pill d-none d-sm-inline-block be-sponsored-pill" style="font-size: 0.62rem;">
                        <?php echo $advertiseHereLabel; ?> &rarr;
                    </a>

                    <?php if ($adCount > 1): ?>
                    <div class="be-ad-dots position-absolute bottom-0 start-0 m-2">
                        <?php for ($i = 0; $i < $adCount; $i++): ?>
                            <button type="button" class="be-ad-dot <?php echo $i === 0 ? 'is-active' : ''; ?>" data-idx="<?php echo $i; ?>" aria-label="Show ad <?php echo $i + 1; ?>"></button>
                        <?php endfor; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($adCount > 1): ?>
            <script>
            (function() {
                var box = document.getElementById('<?php echo $carouselId; ?>');
                if (!box) return;
                var slides = box.querySelectorAll('.be-ad-slide');
                var dots = box.querySelectorAll('.be-ad-dot');
                if (slides.length < 2) return;
                var cur = 0, paused = false, seen = {};
                if (slides[0]) seen[slides[0].getAttribute('data-ad-id')] = true;

                function showSlide(nextIdx) {
                    slides[cur].classList.remove('is-active');
                    if (dots[cur]) dots[cur].classList.remove('is-active');
                    cur = (nextIdx + slides.length) % slides.length;
                    slides[cur].classList.add('is-active');
                    if (dots[cur]) dots[cur].classList.add('is-active');
                    var adId = slides[cur].getAttribute('data-ad-id');
                    var viewUrl = slides[cur].getAttribute('data-view-url');
                    if (adId && viewUrl && !seen[adId] && window.fetch) {
                        seen[adId] = true;
                        fetch(viewUrl, { method: 'GET', keepalive: true }).catch(function(){});
                    }
                }

                dots.forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        showSlide(parseInt(btn.getAttribute('data-idx') || '0', 10));
                    });
                });
                box.addEventListener('mouseenter', function() { paused = true; });
                box.addEventListener('mouseleave', function() { paused = false; });
                setInterval(function() { if (!paused) showSlide(cur + 1); }, 5000);
            })();
            </script>
            <?php endif; ?>
            <?php
        } catch (Throwable $e) {
            // Fail silently if DB unavailable
        }
    }
}

if (!function_exists('getAdSettings')) {
    function getAdSettings(?PDO $pdo = null): array
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        $defaults = [
            'google_ads_enabled'        => (defined('GOOGLE_ADS_ENABLED') && GOOGLE_ADS_ENABLED) ? '1' : '0',
            'google_adsense_client'     => defined('GOOGLE_ADSENSE_CLIENT') ? GOOGLE_ADSENSE_CLIENT : 'ca-pub-XXXXXXXXXXXXXXXX',
            'google_ad_slot_header'     => defined('GOOGLE_AD_SLOT_HEADER') ? GOOGLE_AD_SLOT_HEADER : '1001001001',
            'google_ad_slot_infeed'     => defined('GOOGLE_AD_SLOT_INFEED') ? GOOGLE_AD_SLOT_INFEED : '1002002002',
            'google_ad_slot_sidebar'    => defined('GOOGLE_AD_SLOT_SIDEBAR') ? GOOGLE_AD_SLOT_SIDEBAR : '1003003003',
            'google_ad_slot_table'      => defined('GOOGLE_AD_SLOT_TABLE') ? GOOGLE_AD_SLOT_TABLE : '1004004004',
            'google_ad_slot_footer'     => defined('GOOGLE_AD_SLOT_FOOTER') ? GOOGLE_AD_SLOT_FOOTER : '1005005005',
            'custom_google_ads_fallback'=> '1',
            'custom_ad_code_header'     => '',
            'custom_ad_code_infeed'     => '',
            'custom_ad_code_sidebar'    => '',
            'custom_ad_code_table'      => '',
            'custom_ad_code_footer'     => '',
        ];

        try {
            if ($pdo === null && class_exists('Database')) {
                $pdo = Database::getConnection();
            }
            if ($pdo) {
                ensureAdTrackingTables($pdo);
                $stmt = $pdo->query("SELECT `setting_key`, `setting_value` FROM `site_settings` WHERE `setting_key` LIKE 'google_%' OR `setting_key` LIKE 'custom_ad_%' OR `setting_key` = 'custom_google_ads_fallback'");
                if ($stmt) {
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $k = (string)$row['setting_key'];
                        if (array_key_exists($k, $defaults)) {
                            $defaults[$k] = (string)($row['setting_value'] ?? '');
                        }
                    }
                }
            }
        } catch (Throwable $e) {
            // Use defaults
        }

        $cached = $defaults;
        return $cached;
    }
}

if (!function_exists('saveAdSettings')) {
    function saveAdSettings(array $values, ?PDO $pdo = null): bool
    {
        try {
            if ($pdo === null && class_exists('Database')) {
                $pdo = Database::getConnection();
            }
            if (!$pdo) {
                return false;
            }
            ensureAdTrackingTables($pdo);
            $stmt = $pdo->prepare("INSERT INTO `site_settings` (`setting_key`, `setting_value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)");
            foreach ($values as $k => $v) {
                $stmt->execute([(string)$k, (string)$v]);
            }
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('renderAdSenseHeadScript')) {
    function renderAdSenseHeadScript(): void
    {
        $cfg = getAdSettings();
        $enabled = ($cfg['google_ads_enabled'] ?? '0') === '1';
        $client = trim((string)($cfg['google_adsense_client'] ?? ''));
        if ($enabled && $client !== '' && $client !== 'ca-pub-XXXXXXXXXXXXXXXX') {
            echo '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . htmlspecialchars($client) . '" crossorigin="anonymous"></script>' . "\n";
        }
    }
}

if (!function_exists('renderFooterDesktopAd')) {
    function renderFooterDesktopAd(bool $isHindi = false): void
    {
        try {
            if (class_exists('Database')) {
                $pdo = Database::getConnection();
                $ctx = detectAdPageContext();
                $footerAds = getMatchingActiveAds($pdo, 'footer_desktop', $ctx['target_context']);
                if (!empty($footerAds)) {
                    $ad = $footerAds[array_rand($footerAds)];
                    $adId = (int)$ad['id'];
                    logAdImpression($pdo, $adId, $ctx, 'view');

                    $adCode = trim((string)($ad['ad_code'] ?? ''));
                    if ($adCode !== '') {
                        echo '<div class="rounded-3 bg-white p-2 text-center">' . $adCode . '</div>';
                        return;
                    }

                    $clientName = htmlspecialchars((string)($ad['client_name'] ?? 'Sponsored'), ENT_QUOTES, 'UTF-8');
                    $bannerUrl = trim((string)($ad['banner_url'] ?? ''));
                    $ctaMeta = resolveAdCtaMeta($ad, $isHindi);
                    $clickUrl = SITE_URL . '/api/ad-click.php?id=' . $adId . '&page=' . urlencode($ctx['page_url']) . '&type=footer_desktop&ctx=' . urlencode($ctx['target_context']);
                    $sponsoredLabel = $isHindi ? 'प्रायोजित' : 'Sponsored';
                    ?>
                    <div class="rounded-3 overflow-hidden border border-warning border-opacity-50 shadow-sm bg-dark bg-opacity-50">
                        <?php if ($bannerUrl !== ''): ?>
                            <?php $imgSrc = (strpos($bannerUrl, 'http') === 0) ? $bannerUrl : SITE_URL . '/' . ltrim($bannerUrl, '/'); ?>
                            <a href="<?php echo htmlspecialchars($clickUrl); ?>" <?php echo $ctaMeta['type'] === 'CALL' ? '' : 'target="_blank"'; ?> rel="noopener sponsored" class="d-block position-relative text-decoration-none">
                                <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo $clientName; ?>" class="w-100 d-block" style="max-height: 120px; object-fit: cover;">
                                <span class="badge bg-dark bg-opacity-75 text-warning position-absolute top-0 end-0 m-1" style="font-size: 0.62rem;"><?php echo $sponsoredLabel; ?></span>
                            </a>
                        <?php else: ?>
                            <div class="p-2.5 text-white">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge bg-warning text-dark" style="font-size: 0.62rem;"><?php echo $sponsoredLabel; ?></span>
                                </div>
                                <div class="fw-bold small mb-2"><?php echo $clientName; ?></div>
                                <a href="<?php echo htmlspecialchars($clickUrl); ?>" <?php echo $ctaMeta['type'] === 'CALL' ? '' : 'target="_blank"'; ?> rel="noopener sponsored" class="btn btn-sm <?php echo $ctaMeta['btn']; ?> w-100 rounded-pill fw-bold" style="font-size: 0.75rem;">
                                    <i class="bi <?php echo $ctaMeta['icon']; ?> me-1"></i><?php echo $ctaMeta['label']; ?>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php
                    return;
                }
            }
        } catch (Throwable $e) {
            // Fallback to Google AdSense slot below
        }

        if (function_exists('renderGoogleAd')) {
            renderGoogleAd('sidebar', defined('GOOGLE_AD_SLOT_SIDEBAR') ? GOOGLE_AD_SLOT_SIDEBAR : '', 'footer-desktop-ad');
        }
    }
}

if (!function_exists('renderDedicatedGoogleAdPlace')) {
    function renderDedicatedGoogleAdPlace(): void
    {
        if (!empty($GLOBALS['be_google_ad_rendered_count'])) {
            return;
        }
        $ctx = detectAdPageContext();
        if (isStaticAssetUrl($ctx['page_url'])) {
            return;
        }
        $skipScripts = ['advertise.php', 'login.php', 'register.php', 'edit-profile.php', 'dashboard.php', 'forgot-password.php', 'reset-password.php'];
        if (in_array($ctx['script'], $skipScripts, true)) {
            return;
        }
        if (strpos((string)($_SERVER['PHP_SELF'] ?? ''), '/admin/') !== false) {
            return;
        }
        if (!function_exists('renderGoogleAd')) {
            return;
        }

        // Check if an active campaign has a dedicated Google Ad Unit (ad_code)
        $customAdUnit = '';
        try {
            if (class_exists('Database')) {
                $pdo = Database::getConnection();
                if ($pdo) {
                    ensureAdTrackingTables($pdo);
                    $stmt = $pdo->query("
                        SELECT `id`, `ad_code` FROM `advertisements`
                        WHERE `status` = 'ACTIVE'
                          AND `ad_code` IS NOT NULL AND TRIM(`ad_code`) != ''
                          AND (`start_date` IS NULL OR `start_date` <= CURDATE())
                          AND (`end_date` IS NULL OR `end_date` >= CURDATE())
                        ORDER BY `id` DESC LIMIT 1
                    ");
                    if ($stmt && ($row = $stmt->fetch(PDO::FETCH_ASSOC))) {
                        $customAdUnit = trim((string)$row['ad_code']);
                        logAdImpression($pdo, (int)$row['id'], $ctx, 'view');
                    }
                }
            }
        } catch (Throwable $e) {
            // Fallback to default AdSense slot
        }

        if ($customAdUnit !== '') {
            $GLOBALS['be_google_ad_rendered_count'] = ($GLOBALS['be_google_ad_rendered_count'] ?? 0) + 1;
            echo '<div class="container my-3 be-google-ad-place"><div class="rounded-3 border bg-white p-2 text-center shadow-xs">' . $customAdUnit . '</div></div>';
            return;
        }

        ob_start();
        $slot = defined('GOOGLE_AD_SLOT_FOOTER') ? GOOGLE_AD_SLOT_FOOTER : '3341828567';
        renderGoogleAd('footer_banner', $slot, 'my-2');
        $out = ob_get_clean();
        if (trim($out) !== '') {
            echo '<div class="container my-3 be-google-ad-place">' . $out . '</div>';
        }
    }
}

if (!function_exists('renderCustomGoogleSlotAd')) {
    function renderCustomGoogleSlotAd(string $slotType = 'leaderboard', string $customClass = ''): void
    {
        $cfg = getAdSettings();
        $slotMap = [
            'leaderboard'   => 'custom_ad_code_header',
            'in_feed'       => 'custom_ad_code_infeed',
            'sidebar'       => 'custom_ad_code_sidebar',
            'table_banner'  => 'custom_ad_code_table',
            'footer_banner' => 'custom_ad_code_footer',
        ];
        $codeKey = $slotMap[$slotType] ?? 'custom_ad_code_header';
        $customCode = trim((string)($cfg[$codeKey] ?? ''));

        if ($customCode !== '') {
            echo '<div class="ad-slot-wrapper custom-google-ad-slot ' . htmlspecialchars($customClass) . '">';
            echo $customCode;
            echo '</div>';
            return;
        }

        if (($cfg['custom_google_ads_fallback'] ?? '1') !== '1') {
            return;
        }

        // Avoid duplicating the header banner in the top leaderboard slot right below navbar
        if ($slotType === 'leaderboard') {
            return;
        }

        if (!class_exists('Database') || !defined('SITE_URL')) {
            return;
        }

        try {
            $ctx = detectAdPageContext();
            $pdo = Database::getConnection();
            $ad = getMatchingActiveAd($pdo, $ctx['page_type'], $ctx['target_context']);
            if (!$ad) {
                return;
            }

            $adId = (int)$ad['id'];
            logAdImpression($pdo, $adId, $ctx, 'view');

            $clientName = htmlspecialchars((string)($ad['client_name'] ?? 'Sponsored'), ENT_QUOTES, 'UTF-8');
            $productType = htmlspecialchars((string)($ad['product_type'] ?? ''), ENT_QUOTES, 'UTF-8');
            $bannerUrl = trim((string)($ad['banner_url'] ?? ''));
            $websiteUrl = trim((string)($ad['website_url'] ?? ''));
            $isHindi = strpos((string)($_SERVER['PHP_SELF'] ?? ''), '/hindi/') !== false;
            $ctaMeta = resolveAdCtaMeta($ad, $isHindi);
            $clickUrl = SITE_URL . '/api/ad-click.php?id=' . $adId . '&page=' . urlencode($ctx['page_url']) . '&type=' . urlencode($ctx['page_type']) . '&ctx=' . urlencode($ctx['target_context']);
            $ctaLabel = $ctaMeta['label'];
            $ctaIcon = $ctaMeta['icon'];
            $sponsoredLabel = $isHindi ? 'प्रायोजित' : 'Sponsored';
            ?>
            <div class="ad-slot-wrapper custom-ad-fallback <?php echo htmlspecialchars($customClass); ?>">
                <div class="rounded-4 border shadow-sm overflow-hidden bg-white" style="border-color: rgba(245, 158, 11, 0.35) !important;">
                    <?php if ($bannerUrl !== '' && $slotType !== 'sidebar'): ?>
                        <?php $imgSrc = (strpos($bannerUrl, 'http') === 0) ? $bannerUrl : SITE_URL . '/' . ltrim($bannerUrl, '/'); ?>
                        <div class="position-relative">
                            <a href="<?php echo htmlspecialchars($clickUrl); ?>" target="_blank" rel="noopener sponsored" class="d-block text-decoration-none">
                                <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo $clientName; ?>" class="w-100 d-block" style="height: auto; max-height: 110px; object-fit: cover; object-position: center;">
                            </a>
                            <span class="badge bg-dark bg-opacity-75 text-warning position-absolute top-0 end-0 m-2 px-2 py-1" style="font-size: 0.68rem;">
                                <?php echo $sponsoredLabel; ?>
                            </span>
                        </div>
                    <?php else: ?>
                        <div class="p-3 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: linear-gradient(90deg, #0f172a 0%, #1e293b 100%); color: #fff;">
                            <div>
                                <span class="badge bg-warning text-dark fw-bold mb-1" style="font-size: 0.65rem;"><?php echo $sponsoredLabel; ?></span>
                                <div class="fw-bold" style="font-size: 0.95rem;"><?php echo $clientName; ?></div>
                                <div class="text-white-50" style="font-size: 0.75rem;"><?php echo $websiteUrl !== '' ? htmlspecialchars(parse_url($websiteUrl, PHP_URL_HOST) ?: $websiteUrl) : $productType; ?></div>
                            </div>
                            <a href="<?php echo htmlspecialchars($clickUrl); ?>" <?php echo $ctaMeta['type'] === 'CALL' ? '' : 'target="_blank"'; ?> rel="noopener sponsored" class="btn btn-sm btn-warning text-dark rounded-pill px-3 fw-bold">
                                <i class="bi <?php echo $ctaIcon; ?> me-1"></i><?php echo $ctaLabel; ?>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php
        } catch (Throwable $e) {
            // Fail silently
        }
    }
}
