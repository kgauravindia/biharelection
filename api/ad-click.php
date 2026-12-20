<?php
/**
 * Tracks ad click in ad_impressions and redirects to client's WhatsApp or phone.
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/ad_helper.php';

$adId = (int)($_GET['id'] ?? 0);
$event = strtolower(trim((string)($_GET['event'] ?? 'click')));
$pageUrl = substr(trim((string)($_GET['page'] ?? '/')), 0, 255);
$pageType = substr(trim((string)($_GET['type'] ?? 'general')), 0, 60);
$targetCtx = substr(trim((string)($_GET['ctx'] ?? '')), 0, 150);

if ($adId <= 0) {
    if ($event === 'view') {
        http_response_code(204);
        exit;
    }
    header('Location: ' . SITE_URL . '/advertise');
    exit;
}

if ($event === 'view') {
    try {
        $pdo = Database::getConnection();
        logAdImpression($pdo, $adId, [
            'page_url'       => $pageUrl,
            'page_type'      => $pageType,
            'target_context' => $targetCtx,
        ], 'view');
    } catch (Throwable $e) {
    }
    http_response_code(204);
    exit;
}

try {
    $pdo = Database::getConnection();
    ensureAdTrackingTables($pdo);
    $stmt = $pdo->prepare("SELECT `id`, `client_name`, `contact_phone`, `website_url`, `cta_type`, `app_url` FROM `advertisements` WHERE `id` = ? LIMIT 1");
    $stmt->execute([$adId]);
    $ad = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($ad) {
        logAdImpression($pdo, $adId, [
            'page_url'       => $pageUrl,
            'page_type'      => $pageType,
            'target_context' => $targetCtx,
        ], 'click');

        $ctaType = strtoupper(trim((string)($ad['cta_type'] ?? 'AUTO')));
        $websiteUrl = trim((string)($ad['website_url'] ?? ''));
        $appUrl = trim((string)($ad['app_url'] ?? ''));
        $digits = preg_replace('/[^0-9]/', '', (string)($ad['contact_phone'] ?? ''));
        if (strlen($digits) === 10) {
            $digits = '91' . $digits;
        }

        if ($ctaType === 'CALL' && $digits !== '') {
            header("Location: tel:+" . $digits);
            exit;
        }

        if ($ctaType === 'APP_DOWNLOAD') {
            $dest = ($appUrl !== '' && preg_match('#^https?://#i', $appUrl)) ? $appUrl : $websiteUrl;
            if ($dest !== '' && preg_match('#^https?://#i', $dest)) {
                header("Location: " . $dest);
                exit;
            }
        }

        if ($ctaType === 'WHATSAPP' && $digits !== '') {
            $msg = urlencode("Hello " . ($ad['client_name'] ?? '') . ", I saw your sponsored listing on BiharElection.com");
            header("Location: https://wa.me/{$digits}?text={$msg}");
            exit;
        }

        if ($websiteUrl !== '' && preg_match('#^https?://#i', $websiteUrl)) {
            header("Location: " . $websiteUrl);
            exit;
        }

        $digits = preg_replace('/[^0-9]/', '', (string)($ad['contact_phone'] ?? ''));
        if (strlen($digits) === 10) {
            $digits = '91' . $digits;
        }
        if ($digits !== '') {
            $msg = urlencode("Hello " . ($ad['client_name'] ?? '') . ", I saw your sponsored listing on BiharElection.com");
            header("Location: https://wa.me/{$digits}?text={$msg}");
            exit;
        }
    }
} catch (Throwable $e) {
    // Fallback below
}

header('Location: ' . SITE_URL . '/advertise');
exit;
