<?php
require_once __DIR__ . '/auth_check.php';
requireAdmin();

$conn = getAdminDB();
$message = '';
$error = '';

$hasIdParam = isset($_GET['id']) && $_GET['id'] !== '';
$id = $hasIdParam ? (int)$_GET['id'] : 0;
$isEditing = false;
$ad = [
    'id' => 0,
    'product_type' => 'AC_EXCLUSIVE',
    'client_name' => '',
    'contact_phone' => '',
    'contact_email' => '',
    'target_entity' => 'Patna Sahib',
    'amount' => '15000',
    'banner_url' => '',
    'status' => 'ACTIVE',
    'start_date' => date('Y-m-d'),
    'end_date' => date('Y-m-d', strtotime('+30 days'))
];

if ($hasIdParam && $id >= 0 && $conn) {
    $stmt = $conn->prepare("SELECT * FROM `advertisements` WHERE `id` = ?");
    if ($stmt) {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows === 1) {
            $ad = $res->fetch_assoc();
            $isEditing = true;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_type = sanitize($_POST['product_type'] ?? '');
    $client_name = sanitize($_POST['client_name'] ?? '');
    $contact_phone = sanitize($_POST['contact_phone'] ?? '');
    $contact_email = sanitize($_POST['contact_email'] ?? '');
    $target_entity = sanitize($_POST['target_entity'] ?? '');
    $amount = (float)($_POST['amount'] ?? 0);
    $banner_url = sanitize($_POST['banner_url'] ?? '');
    $website_url = sanitize($_POST['website_url'] ?? '');
    $cta_type = sanitize($_POST['cta_type'] ?? 'AUTO');
    $app_url = sanitize($_POST['app_url'] ?? '');
    $ad_code = trim((string)($_POST['ad_code'] ?? ''));
    $status = sanitize($_POST['status'] ?? 'PENDING');
    $raw_start = trim((string)($_POST['start_date'] ?? ''));
    $raw_end = trim((string)($_POST['end_date'] ?? ''));
    $start_date = sanitize($raw_start !== '' ? $raw_start : date('Y-m-d'));
    $end_date = sanitize($raw_end !== '' ? $raw_end : date('Y-m-d', strtotime('+30 days')));

    // Handle banner file upload
    if (isset($_FILES['banner_file']) && ($_FILES['banner_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $uploadCheck = validateUploadedFile($_FILES['banner_file'], ['jpg', 'jpeg', 'png', 'gif', 'webp'], 5 * 1024 * 1024);
        if (!$uploadCheck['valid']) {
            $error = $uploadCheck['error'];
        } else {
            $upload_dir = __DIR__ . '/../uploads/ads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $new_filename = 'ad_' . time() . '_' . rand(1000, 9999) . '.' . $uploadCheck['ext'];
            if (move_uploaded_file($_FILES['banner_file']['tmp_name'], $upload_dir . $new_filename)) {
                $banner_url = 'uploads/ads/' . $new_filename;
            } else {
                $error = "Failed to save uploaded banner image.";
            }
        }
    }

    if (!empty($error)) {
        // Upload validation failed; preserve $error
    } elseif (empty($client_name) || empty($contact_phone)) {
        $error = "Client Name and Contact Phone are required.";
    } elseif ($conn) {
        if ($isEditing) {
            $stmt = $conn->prepare("UPDATE `advertisements` SET `product_type`=?, `client_name`=?, `contact_phone`=?, `contact_email`=?, `target_entity`=?, `amount`=?, `banner_url`=?, `website_url`=?, `cta_type`=?, `app_url`=?, `ad_code`=?, `status`=?, `start_date`=?, `end_date`=? WHERE `id`=?");
            if ($stmt) {
                $stmt->bind_param("sssssdssssssssi", $product_type, $client_name, $contact_phone, $contact_email, $target_entity, $amount, $banner_url, $website_url, $cta_type, $app_url, $ad_code, $status, $start_date, $end_date, $id);
                if ($stmt->execute()) {
                    $message = "Ad campaign updated successfully!";
                } else {
                    $error = "Error updating ad: " . $conn->error;
                }
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO `advertisements` (`product_type`, `client_name`, `contact_phone`, `contact_email`, `target_entity`, `amount`, `banner_url`, `website_url`, `cta_type`, `app_url`, `ad_code`, `status`, `start_date`, `end_date`) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            if ($stmt) {
                $stmt->bind_param("sssssdssssssss", $product_type, $client_name, $contact_phone, $contact_email, $target_entity, $amount, $banner_url, $website_url, $cta_type, $app_url, $ad_code, $status, $start_date, $end_date);
                if ($stmt->execute()) {
                    $id = $stmt->insert_id;
                    $isEditing = true;
                    $message = "Ad campaign created successfully!";
                } else {
                    $error = "Error creating ad: " . $conn->error;
                }
            }
        }
    }

    $ad = array_merge($ad, [
        'product_type' => $product_type, 'client_name' => $client_name,
        'contact_phone' => $contact_phone, 'contact_email' => $contact_email,
        'target_entity' => $target_entity, 'amount' => $amount,
        'banner_url' => $banner_url, 'website_url' => $website_url, 'cta_type' => $cta_type, 'app_url' => $app_url, 'ad_code' => $ad_code, 'status' => $status,
        'start_date' => $start_date, 'end_date' => $end_date
    ]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ($id > 0) ? 'Edit Campaign' : 'Create Ad Campaign'; ?> — Bihar Election</title>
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
                <a href="manage-ads.php" class="text-decoration-none text-muted small mb-2 d-inline-block">
                    <i class="fas fa-arrow-left me-1"></i> Back to Advertisements
                </a>
                <h1 class="h3 fw-bold mb-1" style="font-family: 'Outfit', sans-serif;">
                    <?php echo ($id > 0) ? 'Edit Campaign Booking' : 'New Campaign Booking'; ?>
                </h1>
                <p class="text-muted mb-0">Set up campaign client, target entity, banner creative and active duration.</p>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i> <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i> <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data">
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="section-card mb-4">
                        <div class="section-card-header">
                            <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-rectangle-ad me-2 text-danger"></i> Campaign Details</h6>
                        </div>
                        <div class="section-card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted text-uppercase">Client / Candidate Name *</label>
                                    <input type="text" name="client_name" class="form-control" value="<?php echo htmlspecialchars($ad['client_name']); ?>" required placeholder="e.g. Bihar Jan Jagriti Morcha">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted text-uppercase">Contact Mobile Phone *</label>
                                    <input type="text" name="contact_phone" class="form-control" value="<?php echo htmlspecialchars($ad['contact_phone']); ?>" required placeholder="+91 9876543210">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted text-uppercase">Contact Email</label>
                                    <input type="email" name="contact_email" class="form-control" value="<?php echo htmlspecialchars($ad['contact_email'] ?? ''); ?>" placeholder="client@domain.com">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted text-uppercase">Target AC / District</label>
                                    <input type="text" name="target_entity" class="form-control" value="<?php echo htmlspecialchars($ad['target_entity'] ?? ''); ?>" placeholder="e.g. Danapur or Patna">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted text-uppercase">Product / Placement Type</label>
                                    <select name="product_type" class="form-select">
                                        <?php
                                        $knownTypes = [
                                            'Panchayat & Gram Kachahari Spotlight (3 Months)' => 'Panchayat & Gram Kachahari Spotlight (₹999 / 3 Mo)',
                                            'District & Local Business Sponsor (1 Year)' => 'District & Local Business Sponsor (₹2,499 / 1 Yr)',
                                            'VIP Candidate Spotlight (MP / MLA / MLC) (3 Months)' => 'VIP Candidate Spotlight — MP/MLA/MLC (₹14,999 / 3 Mo)',
                                            'Statewide Header / Homepage Banner (1 Month)' => 'Statewide Header / Homepage Banner (₹15,000 / 1 Mo)',
                                            'AC_EXCLUSIVE' => 'AC Exclusive Sponsorship',
                                            'DISTRICT_BANNER' => 'District Header Banner',
                                            'CANDIDATE_FEATURED' => 'Featured Candidate Showcase',
                                            'HOMEPAGE_TOP' => 'Homepage Top Banner',
                                            'FOOTER_DESKTOP' => 'Footer Desktop Ad (Below Telegram)',
                                            'FOOTER_BANNER' => 'Footer Banner (All Pages)',
                                            'WHATSAPP_BROADCAST' => 'WhatsApp Broadcast Sponsor',
                                        ];
                                        $curType = (string)($ad['product_type'] ?? '');
                                        if ($curType !== '' && !isset($knownTypes[$curType])) {
                                            $knownTypes = [$curType => $curType] + $knownTypes;
                                        }
                                        foreach ($knownTypes as $val => $label):
                                        ?>
                                            <option value="<?php echo htmlspecialchars($val); ?>" <?php echo ($curType === $val) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($label); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted text-uppercase">Campaign Amount (₹)</label>
                                    <input type="number" step="0.01" name="amount" class="form-control" value="<?php echo htmlspecialchars($ad['amount']); ?>" placeholder="15000">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted text-uppercase">Campaign Start Date</label>
                                    <input type="date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($ad['start_date'] ?? date('Y-m-d')); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted text-uppercase">Campaign End Date</label>
                                    <input type="date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($ad['end_date'] ?? date('Y-m-d', strtotime('+30 days'))); ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <!-- Banner Creative -->
                    <div class="section-card mb-4">
                        <div class="section-card-header">
                            <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-image me-2 text-primary"></i> Banner Creative</h6>
                        </div>
                        <div class="section-card-body">
                            <?php if (!empty($ad['banner_url'])): ?>
                                <div class="mb-3 rounded overflow-hidden border shadow-sm">
                                    <img src="../<?php echo htmlspecialchars($ad['banner_url']); ?>" alt="Banner" style="width: 100%; height: auto; max-height: 180px; object-fit: cover;">
                                </div>
                            <?php endif; ?>

                            <div class="mb-3">
                                <label class="form-label small fw-bold text-muted text-uppercase">Upload Banner Image</label>
                                <input type="file" name="banner_file" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.gif,.webp">
                                <div class="form-text small text-muted">Allowed: JPG, PNG, GIF, WEBP (Max 5MB)</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-muted text-uppercase">Or Creative URL</label>
                                <input type="text" name="banner_url" class="form-control form-control-sm" value="<?php echo htmlspecialchars($ad['banner_url'] ?? ''); ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-muted text-uppercase">Destination / Website URL</label>
                                <input type="url" name="website_url" class="form-control form-control-sm" value="<?php echo htmlspecialchars($ad['website_url'] ?? ''); ?>" placeholder="https://apprise.morg.in">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-muted text-uppercase">Click Action (CTA Option)</label>
                                <select name="cta_type" class="form-select form-select-sm">
                                    <?php $curCta = strtoupper((string)($ad['cta_type'] ?? 'AUTO')); ?>
                                    <option value="AUTO" <?php echo $curCta === 'AUTO' ? 'selected' : ''; ?>>Auto (Website / App / WhatsApp)</option>
                                    <option value="WEBSITE" <?php echo $curCta === 'WEBSITE' ? 'selected' : ''; ?>>Website Click</option>
                                    <option value="WHATSAPP" <?php echo $curCta === 'WHATSAPP' ? 'selected' : ''; ?>>WhatsApp Chat</option>
                                    <option value="CALL" <?php echo $curCta === 'CALL' ? 'selected' : ''; ?>>Call Now (Phone)</option>
                                    <option value="APP_DOWNLOAD" <?php echo $curCta === 'APP_DOWNLOAD' ? 'selected' : ''; ?>>Download App</option>
                                    <option value="VIEW" <?php echo $curCta === 'VIEW' ? 'selected' : ''; ?>>View More / Details</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-muted text-uppercase">Download App URL (Play Store / APK)</label>
                                <input type="url" name="app_url" class="form-control form-control-sm" value="<?php echo htmlspecialchars($ad['app_url'] ?? ''); ?>" placeholder="https://play.google.com/store/apps/...">
                            </div>
                            <div class="mb-0">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label small fw-bold text-muted text-uppercase mb-0">Google Ad Unit / Custom Code</label>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 0.72rem;" onclick="document.getElementById('adCodeInput').value='<ins class=&quot;adsbygoogle&quot; style=&quot;display:block&quot; data-ad-client=&quot;ca-pub-1272970612043134&quot; data-ad-slot=&quot;3341828567&quot; data-ad-format=&quot;auto&quot; data-full-width-responsive=&quot;true&quot;></ins>\n<script>(adsbygoogle = window.adsbygoogle || []).push({});</script>';">+ Use AdSense Unit</button>
                                </div>
                                <textarea id="adCodeInput" name="ad_code" rows="3" class="form-control form-control-sm font-monospace" placeholder="Optional: Paste Google <ins class='adsbygoogle'>...</ins> unit code"><?php echo htmlspecialchars($ad['ad_code'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Status -->
                    <div class="section-card mb-4">
                        <div class="section-card-header">
                            <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-toggle-on me-2 text-success"></i> Campaign Status</h6>
                        </div>
                        <div class="section-card-body">
                            <select name="status" class="form-select">
                                <option value="ACTIVE" <?php echo (($ad['status'] ?? '') === 'ACTIVE') ? 'selected' : ''; ?>>Active (Live)</option>
                                <option value="PENDING" <?php echo (($ad['status'] ?? '') === 'PENDING') ? 'selected' : ''; ?>>Pending Approval / Payment</option>
                                <option value="EXPIRED" <?php echo (($ad['status'] ?? '') === 'EXPIRED') ? 'selected' : ''; ?>>Expired / Completed</option>
                                <option value="CANCELLED" <?php echo (($ad['status'] ?? '') === 'CANCELLED') ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-danger btn-lg fw-bold shadow-sm rounded-3">
                            <i class="fas fa-save me-2"></i> Save Campaign
                        </button>
                        <a href="manage-ads.php" class="btn btn-light border btn-sm">Cancel</a>
                    </div>
                </div>
            </div>
        </form>

        <?php if ($isEditing && class_exists('Database')):
            require_once __DIR__ . '/../includes/ad_helper.php';
            $adStats = getAdAnalytics(Database::getConnection(), $id);
        ?>
        <div class="section-card mt-4" id="ad-analytics">
            <div class="section-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-chart-line me-2 text-success"></i> Ad Performance: Where &amp; How Many Times Seen</h6>
                <div class="d-flex gap-2">
                    <span class="badge bg-primary">Total Views: <?php echo number_format($adStats['total_views']); ?></span>
                    <span class="badge bg-info text-dark">Today: <?php echo number_format($adStats['today_views']); ?></span>
                    <span class="badge bg-secondary">Unique Visitors: <?php echo number_format($adStats['unique_ips']); ?></span>
                    <span class="badge bg-success">Clicks: <?php echo number_format($adStats['total_clicks']); ?></span>
                </div>
            </div>
            <div class="section-card-body">
                <?php if (!empty($adStats['by_page']) || !empty($adStats['daily_trend'])):
                    $topChartPages = array_slice($adStats['by_page'], 0, 8);
                    $pageLabels = array_map(function($r) { return $r['page_url']; }, $topChartPages);
                    $pageCounts = array_map(function($r) { return (int)$r['views']; }, $topChartPages);
                    $dayLabels  = array_map(function($r) { return !empty($r['day_date']) ? date('d M', strtotime((string)$r['day_date'])) : ''; }, $adStats['daily_trend']);
                    $dayViews   = array_map(function($r) { return (int)$r['views']; }, $adStats['daily_trend']);
                    $dayClicks  = array_map(function($r) { return (int)$r['clicks']; }, $adStats['daily_trend']);
                ?>
                <div class="row g-4 mb-4">
                    <div class="col-lg-6">
                        <div class="p-3 border rounded-3 bg-light bg-opacity-50 h-100">
                            <h6 class="small fw-bold text-uppercase text-muted mb-2">Daily Views &amp; Clicks (Last 14 Days)</h6>
                            <canvas id="adDailyChart" height="150"></canvas>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="p-3 border rounded-3 bg-light bg-opacity-50 h-100">
                            <h6 class="small fw-bold text-uppercase text-muted mb-2">Top Pages Where Ad Was Seen</h6>
                            <canvas id="adPagesChart" height="150"></canvas>
                        </div>
                    </div>
                </div>
                <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
                <script>
                (function() {
                    if (typeof Chart === 'undefined') return;
                    var dCtx = document.getElementById('adDailyChart');
                    if (dCtx) {
                        new Chart(dCtx, {
                            type: 'bar',
                            data: {
                                labels: <?php echo json_encode($dayLabels); ?>,
                                datasets: [
                                    { label: 'Views', data: <?php echo json_encode($dayViews); ?>, backgroundColor: 'rgba(13, 110, 253, 0.75)', borderRadius: 4 },
                                    { label: 'Clicks', data: <?php echo json_encode($dayClicks); ?>, backgroundColor: 'rgba(25, 135, 84, 0.85)', borderRadius: 4 }
                                ]
                            },
                            options: { responsive: true, plugins: { legend: { position: 'top' } }, scales: { y: { beginAtZero: true } } }
                        });
                    }
                    var pCtx = document.getElementById('adPagesChart');
                    if (pCtx) {
                        new Chart(pCtx, {
                            type: 'bar',
                            data: {
                                labels: <?php echo json_encode($pageLabels); ?>,
                                datasets: [{
                                    label: 'Views',
                                    data: <?php echo json_encode($pageCounts); ?>,
                                    backgroundColor: 'rgba(245, 158, 11, 0.82)',
                                    borderRadius: 4
                                }]
                            },
                            options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true } } }
                        });
                    }
                })();
                </script>
                <?php endif; ?>
                <div class="row g-4">
                    <div class="col-12">
                        <h6 class="small fw-bold text-uppercase text-muted mb-2">Pages Where This Ad Was Shown</h6>
                        <?php if (!empty($adStats['by_page'])): ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Page URL</th>
                                            <th>Section</th>
                                            <th>Target / District</th>
                                            <th class="text-end">Views</th>
                                            <th class="text-end text-nowrap">Last Seen</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($adStats['by_page'] as $pg): ?>
                                        <tr>
                                            <td><code class="small"><?php echo htmlspecialchars($pg['page_url']); ?></code></td>
                                            <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($pg['page_type']); ?></span></td>
                                            <td class="small text-muted"><?php echo htmlspecialchars($pg['target_context'] ?: '—'); ?></td>
                                            <td class="text-end fw-bold"><?php echo number_format((int)$pg['views']); ?></td>
                                            <td class="text-end small text-muted text-nowrap"><?php echo !empty($pg['last_seen']) ? date('d M, H:i', strtotime((string)$pg['last_seen'])) : '—'; ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted small mb-0">No impressions recorded yet. Once this ad is <strong>ACTIVE</strong> and within its validity dates, every page view is logged here.</p>
                        <?php endif; ?>
                    </div>
                    <div class="col-12">
                        <h6 class="small fw-bold text-uppercase text-muted mb-2">Recent Impressions &amp; Clicks</h6>
                        <?php if (!empty($adStats['recent_logs'])): ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Type</th>
                                            <th>Page</th>
                                            <th>Viewer IP</th>
                                            <th class="text-end text-nowrap">Time</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($adStats['recent_logs'] as $lg): ?>
                                        <tr>
                                            <td>
                                                <?php if ($lg['event_type'] === 'click'): ?>
                                                    <span class="badge bg-success">CLICK</span>
                                                <?php else: ?>
                                                    <span class="badge bg-primary bg-opacity-75">VIEW</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="small text-truncate" style="max-width: 260px;" title="<?php echo htmlspecialchars($lg['page_url']); ?>"><code class="small"><?php echo htmlspecialchars($lg['page_url']); ?></code></td>
                                            <td class="small font-monospace text-muted text-break"><?php echo htmlspecialchars($lg['viewer_ip'] ?: '—'); ?></td>
                                            <td class="text-end small text-muted text-nowrap"><?php echo !empty($lg['created_at']) ? date('d M, H:i', strtotime((string)$lg['created_at'])) : '—'; ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted small mb-0">No recent activity yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </main>

    <?php include 'admin-footer.php'; ?>
