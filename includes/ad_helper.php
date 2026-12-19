<?php
/**
 * BiharElection.com - Advertisement Display & Impression/Location Tracking Helper
 */

if (!function_exists('ensureAdTrackingTables')) {
    function ensureAdTrackingTables(PDO $pdo): void
    {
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

        // Statewide / Homepage Banner shows everywhere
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

if (!function_exists('getMatchingActiveAd')) {
    function getMatchingActiveAd(PDO $pdo, string $pageType, string $targetContext): ?array
    {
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
                return null;
            }
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (empty($rows)) {
                return null;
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
                } elseif ($adTarget === '' || strpos($adTarget, 'all') !== false || strpos($adTarget, 'bihar') !== false || strpos($adTarget, 'statewide') !== false) {
                    $generalMatches[] = $ad;
                } else {
                    // Still eligible if no exact match exists for that district/AC
                    $generalMatches[] = $ad;
                }
            }

            $pool = !empty($exactMatches) ? $exactMatches : $generalMatches;
            if (empty($pool)) {
                return null;
            }
            return $pool[array_rand($pool)];
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('logAdImpression')) {
    function logAdImpression(PDO $pdo, int $adId, array $ctx, string $eventType = 'view'): void
    {
        if ($adId <= 0) {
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
    function getAdAnalytics(PDO $pdo, int $adId): array
    {
        $result = [
            'total_views'  => 0,
            'today_views'  => 0,
            'unique_ips'   => 0,
            'total_clicks' => 0,
            'by_page'      => [],
            'recent_logs'  => [],
        ];
        if ($adId <= 0) {
            return $result;
        }

        try {
            ensureAdTrackingTables($pdo);

            $stmtSum = $pdo->prepare("
                SELECT
                    SUM(CASE WHEN `event_type` = 'view' THEN 1 ELSE 0 END) AS total_views,
                    SUM(CASE WHEN `event_type` = 'view' AND DATE(`created_at`) = CURDATE() THEN 1 ELSE 0 END) AS today_views,
                    COUNT(DISTINCT CASE WHEN `event_type` = 'view' AND `viewer_ip` IS NOT NULL AND `viewer_ip` != '' THEN `viewer_ip` END) AS unique_ips,
                    SUM(CASE WHEN `event_type` = 'click' THEN 1 ELSE 0 END) AS total_clicks
                FROM `ad_impressions`
                WHERE `ad_id` = ?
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
                WHERE `ad_id` = ? AND `event_type` = 'view'
                GROUP BY `page_url`, `page_type`, `target_context`
                ORDER BY views DESC, last_seen DESC
                LIMIT 20
            ");
            $stmtPages->execute([$adId]);
            $result['by_page'] = $stmtPages->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $stmtRecent = $pdo->prepare("
                SELECT `event_type`, `page_url`, `page_type`, `target_context`, `viewer_ip`, `created_at`
                FROM `ad_impressions`
                WHERE `ad_id` = ?
                ORDER BY `id` DESC
                LIMIT 15
            ");
            $stmtRecent->execute([$adId]);
            $result['recent_logs'] = $stmtRecent->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            // Return defaults
        }

        return $result;
    }
}

if (!function_exists('renderSponsoredBanner')) {
    function renderSponsoredBanner(bool $isHindi = false): void
    {
        $ctx = detectAdPageContext();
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
            $ad = getMatchingActiveAd($pdo, $ctx['page_type'], $ctx['target_context']);
            if (!$ad) {
                return;
            }

            $adId = (int)$ad['id'];
            logAdImpression($pdo, $adId, $ctx, 'view');

            $clientName = htmlspecialchars((string)($ad['client_name'] ?? 'Sponsored'), ENT_QUOTES, 'UTF-8');
            $productType = htmlspecialchars((string)($ad['product_type'] ?? ''), ENT_QUOTES, 'UTF-8');
            $targetEntity = htmlspecialchars((string)($ad['target_entity'] ?: 'Bihar'), ENT_QUOTES, 'UTF-8');
            $bannerUrl = trim((string)($ad['banner_url'] ?? ''));
            $websiteUrl = trim((string)($ad['website_url'] ?? ''));
            $clickUrl = SITE_URL . '/api/ad-click.php?id=' . $adId . '&page=' . urlencode($ctx['page_url']) . '&type=' . urlencode($ctx['page_type']) . '&ctx=' . urlencode($ctx['target_context']);
            $sponsoredLabel = $isHindi ? 'प्रायोजित विज्ञापन' : 'Sponsored';
            $contactLabel = $websiteUrl !== ''
                ? ($isHindi ? 'वेबसाइट देखें' : 'Visit Website')
                : ($isHindi ? 'संपर्क करें' : 'Contact / WhatsApp');
            $btnIcon = $websiteUrl !== '' ? 'bi-box-arrow-up-right' : 'bi-whatsapp';
            $advertiseHereUrl = $isHindi ? SITE_URL . '/hindi/advertise' : SITE_URL . '/advertise';
            $advertiseHereLabel = $isHindi ? 'यहाँ विज्ञापन दें' : 'Advertise Here';
            ?>
            <div class="container my-2">
                <div class="rounded-4 border shadow-sm overflow-hidden bg-white" style="border-color: rgba(245, 158, 11, 0.35) !important;">
                    <?php if ($bannerUrl !== ''): ?>
                        <?php $imgSrc = (strpos($bannerUrl, 'http') === 0) ? $bannerUrl : SITE_URL . '/' . ltrim($bannerUrl, '/'); ?>
                        <div class="position-relative">
                            <a href="<?php echo htmlspecialchars($clickUrl); ?>" target="_blank" rel="noopener sponsored" class="d-block text-decoration-none">
                                <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo $clientName; ?>" class="w-100" style="max-height: 140px; object-fit: cover;">
                            </a>
                            <span class="badge bg-dark bg-opacity-75 text-warning position-absolute top-0 end-0 m-2 px-2 py-1" style="font-size: 0.7rem;">
                                <i class="bi bi-megaphone-fill me-1"></i><?php echo $sponsoredLabel; ?>
                            </span>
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
                                <a href="<?php echo htmlspecialchars($clickUrl); ?>" target="_blank" rel="noopener sponsored" class="btn btn-sm btn-success rounded-pill px-3 fw-bold">
                                    <i class="bi <?php echo $btnIcon; ?> me-1"></i><?php echo $contactLabel; ?>
                                </a>
                                <a href="<?php echo htmlspecialchars($advertiseHereUrl); ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-2.5" style="font-size: 0.75rem;">
                                    <?php echo $advertiseHereLabel; ?>
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php
        } catch (Throwable $e) {
            // Fail silently if DB unavailable
        }
    }
}
