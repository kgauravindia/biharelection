<?php
require_once __DIR__ . '/auth_check.php';
requireAdmin();
require_once __DIR__ . '/../includes/ad_helper.php';

$conn = getAdminDB();
$message = '';
$error = '';

// Handle Google AdSense quick toggle
if (isset($_GET['toggle_google_ads'])) {
    $newState = ($_GET['toggle_google_ads'] === '1') ? '1' : '0';
    if (saveAdSettings(['google_ads_enabled' => $newState], Database::getConnection())) {
        header("Location: manage-ads.php?msg=" . ($newState === '1' ? 'gads_on' : 'gads_off'));
        exit();
    }
}

// Handle Delete
if (isset($_GET['delete_id']) && $_GET['delete_id'] !== '' && $conn) {
    $del_id = (int)$_GET['delete_id'];
    if ($del_id >= 0) {
        $stmt = $conn->prepare("DELETE FROM `advertisements` WHERE `id` = ?");
        if ($stmt) {
            $stmt->bind_param("i", $del_id);
            if ($stmt->execute()) {
                $message = "Ad campaign deleted successfully.";
            } else {
                $error = "Error deleting ad campaign.";
            }
        }
    }
}

// Handle Status Change (Activate / Pause / Expire)
if (isset($_GET['set_status']) && isset($_GET['id']) && $_GET['id'] !== '' && $conn) {
    $set_id = (int)$_GET['id'];
    $set_status = strtoupper(trim((string)$_GET['set_status']));
    if ($set_id >= 0 && in_array($set_status, ['ACTIVE', 'PENDING', 'PAUSED', 'EXPIRED'], true)) {
        $stmtUpd = $conn->prepare("UPDATE `advertisements` SET `status` = ? WHERE `id` = ?");
        if ($stmtUpd) {
            $stmtUpd->bind_param("si", $set_status, $set_id);
            $stmtUpd->execute();
        }
    }
    header("Location: manage-ads.php?msg=status_updated");
    exit();
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'status_updated') {
        $message = "Campaign status updated successfully.";
    } elseif ($_GET['msg'] === 'gads_off') {
        $message = "Google AdSense has been disabled across the site.";
    } elseif ($_GET['msg'] === 'gads_on') {
        $message = "Google AdSense has been enabled across the site.";
    }
}

$adSettings = getAdSettings(Database::getConnection());
$isGoogleAdsOn = (($adSettings['google_ads_enabled'] ?? '0') === '1');

$ads = [];
$paymentsByAdId = [];
$total_revenue = 0;

if ($conn) {
    $r = $conn->query("SELECT * FROM `advertisements` ORDER BY `id` DESC");
    if ($r) {
        while ($row = $r->fetch_assoc()) {
            $ads[] = $row;
            if (($row['status'] ?? '') === 'ACTIVE') {
                $total_revenue += (float)($row['amount'] ?? 0);
            }
        }
    }
    $pCheck = $conn->query("SHOW TABLES LIKE 'ad_payment_logs'");
    if ($pCheck && $pCheck->num_rows > 0) {
        $pr = $conn->query("SELECT `ad_id`, `razorpay_payment_id`, `status` FROM `ad_payment_logs` WHERE `ad_id` IS NOT NULL ORDER BY `id` DESC");
        if ($pr) {
            while ($prow = $pr->fetch_assoc()) {
                $aid = (int)$prow['ad_id'];
                if (!isset($paymentsByAdId[$aid])) {
                    $paymentsByAdId[$aid] = $prow;
                }
            }
        }
    }
    $adViewsByAdId = [];
    $adTopPagesByAdId = [];
    $impCheck = $conn->query("SHOW TABLES LIKE 'ad_impressions'");
    if ($impCheck && $impCheck->num_rows > 0) {
        $assetFilterSql = " WHERE `page_url` NOT REGEXP '\\\\.(jpg|jpeg|png|gif|webp|svg|ico|css|js|woff2?|ttf|eot|map|xml|txt|json|pdf)$' ";
        $vr = $conn->query("SELECT `ad_id`,
            SUM(CASE WHEN `event_type`='view' THEN 1 ELSE 0 END) AS total_views,
            SUM(CASE WHEN `event_type`='click' THEN 1 ELSE 0 END) AS total_clicks
            FROM `ad_impressions` {$assetFilterSql} GROUP BY `ad_id`");
        if ($vr) {
            while ($vrow = $vr->fetch_assoc()) {
                $adViewsByAdId[(int)$vrow['ad_id']] = $vrow;
            }
        }
        $pr2 = $conn->query("SELECT `ad_id`, `page_url`, COUNT(*) AS c FROM `ad_impressions` WHERE `event_type`='view' AND `page_url` NOT REGEXP '\\\\.(jpg|jpeg|png|gif|webp|svg|ico|css|js|woff2?|ttf|eot|map|xml|txt|json|pdf)$' GROUP BY `ad_id`, `page_url` ORDER BY c DESC");
        if ($pr2) {
            while ($prow2 = $pr2->fetch_assoc()) {
                $aid2 = (int)$prow2['ad_id'];
                if (!isset($adTopPagesByAdId[$aid2])) {
                    $adTopPagesByAdId[$aid2] = [];
                }
                if (count($adTopPagesByAdId[$aid2]) < 3) {
                    $adTopPagesByAdId[$aid2][] = $prow2['page_url'] . ' (' . (int)$prow2['c'] . ')';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Advertisements — Bihar Election Admin</title>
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
        
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1" style="font-family: 'Outfit', sans-serif;">Campaigns & Advertisements</h1>
                <p class="text-muted mb-0">Manage AC sponsorships, candidate banners, promotional packages & campaign revenue.</p>
            </div>
            <div class="mt-3 mt-md-0 d-flex flex-wrap gap-2">
                <?php if ($isGoogleAdsOn): ?>
                    <a href="manage-ads.php?toggle_google_ads=0" class="btn btn-outline-danger fw-semibold px-3 py-2 rounded-3 shadow-sm bg-white" onclick="return confirm('Disable Google AdSense across the site?');">
                        <i class="fas fa-ban me-1"></i> Disable Google Ads
                    </a>
                <?php else: ?>
                    <a href="manage-ads.php?toggle_google_ads=1" class="btn btn-outline-success fw-semibold px-3 py-2 rounded-3 shadow-sm bg-white">
                        <i class="fab fa-google me-1"></i> Enable Google Ads
                    </a>
                <?php endif; ?>
                <a href="edit-ad.php" class="btn btn-danger fw-semibold px-3 py-2 rounded-3 shadow-sm">
                    <i class="fas fa-plus me-1"></i> New Ad Campaign
                </a>
                <a href="../advertise.php" target="_blank" class="btn btn-outline-dark fw-semibold px-3 py-2 rounded-3 shadow-sm bg-white">
                    <i class="fas fa-bullhorn me-1"></i> View Pricing Page
                </a>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i> <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Ad Metrics Cards -->
        <div class="row g-3 mb-4">
            <div class="col-sm-4">
                <div class="stat-card-v2">
                    <span class="stat-label">Total Bookings</span>
                    <div class="stat-value text-dark"><?php echo count($ads); ?></div>
                    <small class="text-muted">Campaign Requests</small>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="stat-card-v2">
                    <span class="stat-label">Active Campaigns</span>
                    <div class="stat-value text-success">
                        <?php 
                        $active_count = count(array_filter($ads, function($a) { return ($a['status'] ?? '') === 'ACTIVE'; }));
                        echo $active_count;
                        ?>
                    </div>
                    <small class="text-muted">Currently Displayed</small>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="stat-card-v2">
                    <span class="stat-label">Realized Ad Revenue</span>
                    <div class="stat-value text-danger"><?php echo formatINR($total_revenue); ?></div>
                    <small class="text-muted">Active Placements</small>
                </div>
            </div>
        </div>

        <!-- Advertisements Table -->
        <div class="section-card">
            <div class="section-card-header d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-rectangle-ad me-2 text-danger"></i> Advertising Campaigns</h6>
                <span class="badge bg-light text-dark border"><?php echo count($ads); ?> Campaigns</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Client / Contact</th>
                            <th>Package / Placement</th>
                            <th>Target Entity (AC/District)</th>
                            <th>Amount</th>
                            <th>Views &amp; Where Seen</th>
                            <th>Campaign Validity</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($ads)): ?>
                            <?php foreach ($ads as $ad): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($ad['client_name']); ?></div>
                                        <small class="text-muted">
                                            <a href="tel:<?php echo htmlspecialchars($ad['contact_phone']); ?>" class="text-decoration-none text-muted">
                                                <i class="fas fa-phone text-success me-1"></i><?php echo htmlspecialchars($ad['contact_phone']); ?>
                                            </a>
                                        </small>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary"><?php echo htmlspecialchars($ad['product_type']); ?></span>
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-secondary"><?php echo htmlspecialchars($ad['target_entity'] ?? 'Statewide'); ?></span>
                                    </td>
                                    <td>
                                        <strong class="text-dark"><?php echo formatINR($ad['amount'] ?? 0); ?></strong>
                                        <?php
                                        $payInfo = $paymentsByAdId[(int)$ad['id']] ?? null;
                                        if ($payInfo && ($payInfo['status'] ?? '') === 'paid'): ?>
                                            <div class="small text-success fw-semibold"><i class="fas fa-check-circle me-1"></i>Paid Online</div>
                                            <?php if (!empty($payInfo['razorpay_payment_id'])): ?>
                                                <div class="text-muted font-monospace" style="font-size: 0.7rem;"><?php echo htmlspecialchars($payInfo['razorpay_payment_id']); ?></div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="text-muted" style="font-size: 0.72rem;">Manual / Pending Pay</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $vInfo = $adViewsByAdId[(int)$ad['id']] ?? ['total_views' => 0, 'total_clicks' => 0];
                                        $topPgs = $adTopPagesByAdId[(int)$ad['id']] ?? [];
                                        ?>
                                        <div class="small fw-bold text-primary">
                                            <i class="fas fa-eye me-1"></i><?php echo number_format((int)$vInfo['total_views']); ?> views
                                            <span class="text-success ms-1"><i class="fas fa-mouse-pointer me-1"></i><?php echo number_format((int)$vInfo['total_clicks']); ?></span>
                                        </div>
                                        <?php if (!empty($topPgs)): ?>
                                            <div class="text-muted" style="font-size: 0.7rem; max-width: 210px;" title="<?php echo htmlspecialchars(implode(', ', $topPgs)); ?>">
                                                <?php echo htmlspecialchars(implode(', ', $topPgs)); ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="text-muted" style="font-size: 0.7rem;">Not seen yet</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="small">
                                            <?php echo !empty($ad['start_date']) ? date('d M Y', strtotime($ad['start_date'])) : '—'; ?>
                                            to
                                            <?php echo !empty($ad['end_date']) ? date('d M Y', strtotime($ad['end_date'])) : '—'; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php 
                                        $st = $ad['status'] ?? 'PENDING';
                                        if ($st === 'ACTIVE') echo '<span class="badge badge-soft-success"><i class="fas fa-circle-check me-1"></i> Active</span>';
                                        elseif ($st === 'PENDING') echo '<span class="badge badge-soft-warning"><i class="fas fa-clock me-1"></i> Pending</span>';
                                        else echo '<span class="badge badge-soft-secondary"><i class="fas fa-ban me-1"></i> ' . htmlspecialchars($st) . '</span>';
                                        ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex align-items-center gap-1 flex-wrap justify-content-end">
                                            <?php if (($ad['status'] ?? '') !== 'ACTIVE'): ?>
                                                <a href="manage-ads.php?set_status=ACTIVE&id=<?php echo (int)$ad['id']; ?>" class="btn btn-sm btn-success fw-semibold px-2.5" onclick="return confirm('Activate this advertisement plan now?');" title="Activate Plan">
                                                    <i class="fas fa-check me-1"></i> Activate
                                                </a>
                                            <?php else: ?>
                                                <a href="manage-ads.php?set_status=PAUSED&id=<?php echo (int)$ad['id']; ?>" class="btn btn-sm btn-outline-warning text-dark fw-semibold px-2.5" onclick="return confirm('Pause this active campaign?');" title="Pause Plan">
                                                    <i class="fas fa-pause me-1"></i> Pause
                                                </a>
                                            <?php endif; ?>
                                            <a href="edit-ad.php?id=<?php echo (int)$ad['id']; ?>#ad-analytics" class="btn btn-sm btn-light border text-info" title="View Analytics &amp; Preview">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="https://wa.me/91<?php echo preg_replace('/[^0-9]/', '', $ad['contact_phone']); ?>" target="_blank" class="btn btn-sm btn-light border text-success" title="WhatsApp Client">
                                                <i class="fab fa-whatsapp"></i>
                                            </a>
                                            <a href="edit-ad.php?id=<?php echo (int)$ad['id']; ?>" class="btn btn-sm btn-light border text-primary" title="Edit Campaign">
                                                <i class="fas fa-pen"></i>
                                            </a>
                                            <a href="manage-ads.php?delete_id=<?php echo (int)$ad['id']; ?>" class="btn btn-sm btn-light border text-danger" onclick="return confirm('Delete this ad?');" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="fas fa-bullhorn fa-3x mb-3 d-block text-muted"></i>
                                    No advertising campaigns booked yet.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>

    <?php include 'admin-footer.php'; ?>
