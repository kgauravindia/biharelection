<?php
require_once __DIR__ . '/auth_check.php';
requireAdmin();
require_once __DIR__ . '/../includes/ad_helper.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'clear_cache') {
    if (class_exists('DataCache')) {
        $cleared = DataCache::flush();
        $message = "Cache successfully cleared! {$cleared} cache files were removed.";
    } else {
        $error = "Cache engine not initialized.";
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_google_ads') {
    $toSave = [
        'google_ads_enabled'         => isset($_POST['google_ads_enabled']) ? '1' : '0',
        'google_adsense_client'      => trim((string)($_POST['google_adsense_client'] ?? 'ca-pub-XXXXXXXXXXXXXXXX')),
        'google_ad_slot_header'      => trim((string)($_POST['google_ad_slot_header'] ?? '1001001001')),
        'google_ad_slot_infeed'      => trim((string)($_POST['google_ad_slot_infeed'] ?? '1002002002')),
        'google_ad_slot_sidebar'     => trim((string)($_POST['google_ad_slot_sidebar'] ?? '1003003003')),
        'google_ad_slot_table'       => trim((string)($_POST['google_ad_slot_table'] ?? '1004004004')),
        'google_ad_slot_footer'      => trim((string)($_POST['google_ad_slot_footer'] ?? '1005005005')),
        'custom_google_ads_fallback' => isset($_POST['custom_google_ads_fallback']) ? '1' : '0',
        'custom_ad_code_header'      => trim((string)($_POST['custom_ad_code_header'] ?? '')),
        'custom_ad_code_infeed'      => trim((string)($_POST['custom_ad_code_infeed'] ?? '')),
        'custom_ad_code_sidebar'     => trim((string)($_POST['custom_ad_code_sidebar'] ?? '')),
        'custom_ad_code_table'       => trim((string)($_POST['custom_ad_code_table'] ?? '')),
        'custom_ad_code_footer'      => trim((string)($_POST['custom_ad_code_footer'] ?? '')),
    ];
    if (saveAdSettings($toSave, Database::getConnection())) {
        $message = "Google AdSense & Custom Ad settings saved successfully!";
    } else {
        $error = "Failed to save Google Ad settings.";
    }
}

$adSettings = getAdSettings(Database::getConnection());
$cacheStats = class_exists('DataCache') ? DataCache::stats() : ['count' => 0, 'size_kb' => 0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Platform Settings — Bihar Election Admin</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="admin.css">
</head>
<body>

<div class="admin-layout">
    <?php include 'admin-menu.php'; ?>
    
    <main class="main-content">
        <?php include 'admin-header.php'; ?>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                <i class="fas fa-check-circle me-2"></i> <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i> <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1" style="font-family: 'Outfit', sans-serif;">Platform Configurations</h1>
                <p class="text-muted mb-0">Global site constants, contact information & official social channels.</p>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="section-card mb-4">
                    <div class="section-card-header">
                        <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-sliders me-2 text-danger"></i> System Identity & URLs</h6>
                    </div>
                    <div class="section-card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted text-uppercase">Platform Name</label>
                                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars(SITE_NAME); ?>" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted text-uppercase">Base URL</label>
                                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars(SITE_URL); ?>" readonly>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold text-muted text-uppercase">Platform Tagline</label>
                                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars(SITE_TAGLINE); ?>" readonly>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="section-card mb-4">
                    <div class="section-card-header">
                        <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-share-nodes me-2 text-primary"></i> Official Channels</h6>
                    </div>
                    <div class="section-card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted text-uppercase"><i class="fab fa-whatsapp text-success me-1"></i> WhatsApp Channel</label>
                                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars(WHATSAPP_CHANNEL_URL); ?>" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted text-uppercase"><i class="fab fa-x-twitter me-1"></i> Twitter / X</label>
                                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars(TWITTER_URL); ?>" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted text-uppercase"><i class="fab fa-instagram text-danger me-1"></i> Instagram</label>
                                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars(INSTAGRAM_URL); ?>" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted text-uppercase"><i class="fab fa-youtube text-danger me-1"></i> YouTube Channel</label>
                                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars(YOUTUBE_URL); ?>" readonly>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="section-card mb-4">
                    <div class="section-card-header d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-ad me-2 text-warning"></i> Google AdSense &amp; Custom Google Ad Slots</h6>
                        <span class="badge <?php echo (($adSettings['google_ads_enabled'] ?? '0') === '1') ? 'bg-success' : 'bg-secondary'; ?>">
                            <?php echo (($adSettings['google_ads_enabled'] ?? '0') === '1') ? 'AdSense Enabled' : 'Custom / Fallback Mode'; ?>
                        </span>
                    </div>
                    <div class="section-card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="save_google_ads">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-check form-switch mt-1">
                                        <input class="form-check-input" type="checkbox" id="googleAdsEnabled" name="google_ads_enabled" value="1" <?php echo (($adSettings['google_ads_enabled'] ?? '0') === '1') ? 'checked' : ''; ?>>
                                        <label class="form-check-label fw-bold small" for="googleAdsEnabled">Enable Google AdSense</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check form-switch mt-1">
                                        <input class="form-check-input" type="checkbox" id="customFallback" name="custom_google_ads_fallback" value="1" <?php echo (($adSettings['custom_google_ads_fallback'] ?? '1') === '1') ? 'checked' : ''; ?>>
                                        <label class="form-check-label fw-bold small" for="customFallback">Show Active Custom Ads in Empty Ad Slots</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted text-uppercase">AdSense Publisher ID</label>
                                    <input type="text" name="google_adsense_client" class="form-control" value="<?php echo htmlspecialchars($adSettings['google_adsense_client'] ?? ''); ?>" placeholder="ca-pub-1234567890123456">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted text-uppercase">Header Leaderboard Slot ID</label>
                                    <input type="text" name="google_ad_slot_header" class="form-control" value="<?php echo htmlspecialchars($adSettings['google_ad_slot_header'] ?? ''); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold text-muted text-uppercase">In-Feed Slot ID</label>
                                    <input type="text" name="google_ad_slot_infeed" class="form-control" value="<?php echo htmlspecialchars($adSettings['google_ad_slot_infeed'] ?? ''); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold text-muted text-uppercase">Sidebar Slot ID</label>
                                    <input type="text" name="google_ad_slot_sidebar" class="form-control" value="<?php echo htmlspecialchars($adSettings['google_ad_slot_sidebar'] ?? ''); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold text-muted text-uppercase">Table Slot ID</label>
                                    <input type="text" name="google_ad_slot_table" class="form-control" value="<?php echo htmlspecialchars($adSettings['google_ad_slot_table'] ?? ''); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold text-muted text-uppercase">Footer Slot ID</label>
                                    <input type="text" name="google_ad_slot_footer" class="form-control" value="<?php echo htmlspecialchars($adSettings['google_ad_slot_footer'] ?? ''); ?>">
                                </div>

                                <div class="col-12">
                                    <hr class="my-2">
                                    <div class="small fw-bold text-dark mb-2"><i class="fas fa-code me-1 text-primary"></i> Custom Google Ad / HTML-JS Snippets (Optional — overrides slot when AdSense is off)</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted text-uppercase">Custom Header / Leaderboard Code</label>
                                    <textarea name="custom_ad_code_header" rows="2" class="form-control font-monospace small" placeholder="<ins class='adsbygoogle' ...></ins> or custom HTML"><?php echo htmlspecialchars($adSettings['custom_ad_code_header'] ?? ''); ?></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted text-uppercase">Custom Sidebar Code</label>
                                    <textarea name="custom_ad_code_sidebar" rows="2" class="form-control font-monospace small" placeholder="<ins class='adsbygoogle' ...></ins> or custom HTML"><?php echo htmlspecialchars($adSettings['custom_ad_code_sidebar'] ?? ''); ?></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted text-uppercase">Custom In-Feed / Table Code</label>
                                    <textarea name="custom_ad_code_infeed" rows="2" class="form-control font-monospace small" placeholder="<ins class='adsbygoogle' ...></ins> or custom HTML"><?php echo htmlspecialchars($adSettings['custom_ad_code_infeed'] ?? ''); ?></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted text-uppercase">Custom Footer Banner Code</label>
                                    <textarea name="custom_ad_code_footer" rows="2" class="form-control font-monospace small" placeholder="<ins class='adsbygoogle' ...></ins> or custom HTML"><?php echo htmlspecialchars($adSettings['custom_ad_code_footer'] ?? ''); ?></textarea>
                                </div>
                                <div class="col-12 text-end">
                                    <button type="submit" class="btn btn-warning text-dark fw-bold px-4 rounded-3 shadow-sm">
                                        <i class="fas fa-save me-1"></i> Save Google &amp; Custom Ad Settings
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="section-card mb-4">
                    <div class="section-card-header d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-sms me-2 text-info"></i> SMS Gateway & DLT Template (OfferPlant)</h6>
                        <span class="badge bg-success">Active</span>
                    </div>
                    <div class="section-card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted text-uppercase">Sender ID (DLT Header)</label>
                                <input type="text" class="form-control bg-light fw-bold" value="<?php echo htmlspecialchars(defined('SMS_SENDER_ID') ? SMS_SENDER_ID : 'BIHELE'); ?>" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted text-uppercase">DLT Template Name</label>
                                <input type="text" class="form-control bg-light fw-bold" value="<?php echo htmlspecialchars(defined('SMS_TEMPLATE_NAME') ? SMS_TEMPLATE_NAME : 'BIHELE_OTP'); ?>" readonly>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold text-muted text-uppercase">DLT Approved SMS Template Text</label>
                                <textarea class="form-control bg-light font-monospace small" rows="5" readonly><?php echo htmlspecialchars(defined('SMS_OTP_TEMPLATE') ? SMS_OTP_TEMPLATE : "Dear {#var#},\nYour OTP / EVC / Password is: {#var#}\nVisit https://biharelection.com\n  \nRegards\nBIHELE\nOfferPlant"); ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted text-uppercase">Gateway API Endpoint</label>
                                <input type="text" class="form-control bg-light small" value="<?php echo htmlspecialchars(defined('SMS_API_URL') ? SMS_API_URL : 'http://msg.morg.in/rest/services/sendSMS/sendGroupSms'); ?>" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted text-uppercase">Gateway Auth Key</label>
                                <input type="text" class="form-control bg-light font-monospace" value="<?php echo htmlspecialchars(defined('SMS_AUTH_KEY') && !empty(SMS_AUTH_KEY) ? substr(SMS_AUTH_KEY, 0, 4) . '...' . substr(SMS_AUTH_KEY, -4) : '••••••••••••••••'); ?>" readonly>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="section-card mb-4">
                    <div class="section-card-header">
                        <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-bolt me-2 text-warning"></i> Performance & Cache</h6>
                    </div>
                    <div class="section-card-body">
                        <div class="mb-3">
                            <span class="small text-muted text-uppercase fw-bold d-block">Cache Engine</span>
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="fas fa-microchip me-1"></i> DataCache (Disk & Memory)</span>
                        </div>
                        <div class="mb-3">
                            <span class="small text-muted text-uppercase fw-bold d-block">Cached Objects</span>
                            <span class="fw-bold text-dark fs-5"><?php echo number_format($cacheStats['count']); ?></span> <span class="small text-muted">files (<?php echo $cacheStats['size_kb']; ?> KB)</span>
                        </div>
                        <div class="mb-3">
                            <span class="small text-muted text-uppercase fw-bold d-block">Query Acceleration</span>
                            <p class="small text-muted mb-0">Reduces MySQL load by serving pre-computed districts, panchayats, mukhiyas, and census statistics directly from cache.</p>
                        </div>
                        <div class="border-top pt-3">
                            <form method="POST" onsubmit="return confirm('Clear entire application cache? Cached DB queries will regenerate on next visitor request.');">
                                <input type="hidden" name="action" value="clear_cache">
                                <button type="submit" class="btn btn-outline-danger btn-sm w-100 fw-bold">
                                    <i class="fas fa-broom me-1"></i> Clear System Cache
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="section-card mb-4">
                    <div class="section-card-header">
                        <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-database me-2 text-warning"></i> Database Environment</h6>
                    </div>
                    <div class="section-card-body">
                        <div class="mb-3">
                            <span class="small text-muted text-uppercase fw-bold d-block">Host</span>
                            <span class="fw-bold text-dark"><?php echo htmlspecialchars(DB_HOST); ?></span>
                        </div>
                        <div class="mb-3">
                            <span class="small text-muted text-uppercase fw-bold d-block">Database Name</span>
                            <code><?php echo htmlspecialchars(DB_NAME); ?></code>
                        </div>
                        <div class="mb-3">
                            <span class="small text-muted text-uppercase fw-bold d-block">Database User</span>
                            <code><?php echo htmlspecialchars(DB_USER); ?></code>
                        </div>
                        <div class="border-top pt-3">
                            <a href="sync_db.php" target="_blank" class="btn btn-outline-danger btn-sm w-100 fw-bold">
                                <i class="fas fa-database me-1"></i> Run Migration / Seeder
                            </a>
                        </div>
                    </div>
                </div>

                <div class="section-card mb-4">
                    <div class="section-card-header">
                        <h6 class="fw-bold mb-0 text-dark"><i class="fab fa-git-alt me-2 text-danger"></i> Git Repository & Deployment</h6>
                    </div>
                    <div class="section-card-body">
                        <div class="mb-3">
                            <span class="small text-muted text-uppercase fw-bold d-block">Remote Repository</span>
                            <span class="small font-monospace text-dark text-break">https://github.com/kgauravindia/biharelection.git</span>
                        </div>
                        <div class="mb-3">
                            <span class="small text-muted text-uppercase fw-bold d-block">Target Branch</span>
                            <span class="badge bg-dark font-monospace">main</span>
                        </div>
                        <div class="border-top pt-3">
                            <a href="git-push.php" class="btn btn-danger btn-sm w-100 fw-bold">
                                <i class="fas fa-cloud-arrow-up me-1"></i> Open Git Push Console
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </main>

    <?php include 'admin-footer.php'; ?>
