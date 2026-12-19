<?php
require_once __DIR__ . '/config.php';

$activeNav = 'gram-kachahari';
$pdo = Database::getConnection();
$districts = DataProvider::getDistricts();
usort($districts, fn($a, $b) => strcmp($a['name'] ?? '', $b['name'] ?? ''));

$selectedDistrict = trim((string)($_GET['district'] ?? ''));
if ($selectedDistrict === '' && !empty($districts)) {
    $selectedDistrict = $districts[0]['slug'] ?? slugify($districts[0]['name'] ?? '');
}
$selectedBlock = trim((string)($_GET['block'] ?? ''));
$selectedPanchayat = trim((string)($_GET['panchayat'] ?? ''));
$searchQuery = trim((string)($_GET['q'] ?? ''));
$activeTab = strtolower(trim((string)($_GET['tab'] ?? 'sarpanch')));
if (!in_array($activeTab, ['sarpanch', 'panch'], true)) {
    $activeTab = 'sarpanch';
}
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 30;
$offset = ($page - 1) * $perPage;

$totalSarpanchCount = 0;
$totalPanchCount = 0;
$filteredSarpanchTotal = 0;
$filteredPanchTotal = 0;
$sarpanchRows = [];
$panchRows = [];
$blocksList = [];
$panchayatsList = [];

if ($pdo) {
    try {
        $totalSarpanchCount = (int)$pdo->query("SELECT COUNT(*) FROM `panchayats` WHERE `current_sarpanch` IS NOT NULL AND `current_sarpanch` != ''")->fetchColumn();
        $totalPanchCount = (int)$pdo->query("SELECT COUNT(*) FROM `panch_21_26` WHERE `candidate_name` IS NOT NULL AND `candidate_name` != ''")->fetchColumn();

        if ($selectedDistrict !== '') {
            $stmtB = $pdo->prepare("SELECT DISTINCT `block` FROM `panchayats` WHERE `district_slug` = ? AND `block` IS NOT NULL AND `block` != '' ORDER BY `block` ASC");
            $stmtB->execute([$selectedDistrict]);
            $blocksList = $stmtB->fetchAll(PDO::FETCH_COLUMN) ?: [];

            $pDropSql = "SELECT DISTINCT `panchayat_name` FROM `panchayats` WHERE `district_slug` = ?";
            $pDropParams = [$selectedDistrict];
            if ($selectedBlock !== '') {
                $pDropSql .= " AND `block` = ?";
                $pDropParams[] = $selectedBlock;
            }
            $pDropSql .= " ORDER BY `panchayat_name` ASC";
            $stmtPd = $pdo->prepare($pDropSql);
            $stmtPd->execute($pDropParams);
            $panchayatsList = $stmtPd->fetchAll(PDO::FETCH_COLUMN) ?: [];
        }

        // Build Sarpanch query
        $sWhere = ["`current_sarpanch` IS NOT NULL", "`current_sarpanch` != ''"];
        $sParams = [];
        if ($selectedDistrict !== '') {
            $sWhere[] = "`district_slug` = ?";
            $sParams[] = $selectedDistrict;
        }
        if ($selectedBlock !== '') {
            $sWhere[] = "`block` = ?";
            $sParams[] = $selectedBlock;
        }
        if ($selectedPanchayat !== '') {
            $sWhere[] = "`panchayat_name` = ?";
            $sParams[] = $selectedPanchayat;
        }
        if ($searchQuery !== '') {
            $qLike = "%{$searchQuery}%";
            $sWhere[] = "(`current_sarpanch` LIKE ? OR `panchayat_name` LIKE ? OR `panchayat_hi` LIKE ? OR `block` LIKE ? OR `district` LIKE ?)";
            array_push($sParams, $qLike, $qLike, $qLike, $qLike, $qLike);
        }
        $sWhereSql = implode(' AND ', $sWhere);
        $stmtSCnt = $pdo->prepare("SELECT COUNT(*) FROM `panchayats` WHERE {$sWhereSql}");
        $stmtSCnt->execute($sParams);
        $filteredSarpanchTotal = (int)$stmtSCnt->fetchColumn();

        if ($activeTab === 'sarpanch') {
            $stmtS = $pdo->prepare("SELECT `panchayat_name`, `panchayat_hi`, `district`, `district_slug`, `block`, `current_sarpanch`, `sarpanch_mobile`, `sarpanch_category`, `total_wards` FROM `panchayats` WHERE {$sWhereSql} ORDER BY `district` ASC, `block` ASC, `panchayat_name` ASC LIMIT {$perPage} OFFSET {$offset}");
            $stmtS->execute($sParams);
            $sarpanchRows = $stmtS->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        // Build Panch query
        $pWhere = ["`candidate_name` IS NOT NULL", "`candidate_name` != ''"];
        $pParams = [];
        if ($selectedDistrict !== '') {
            $pWhere[] = "`district_slug` = ?";
            $pParams[] = $selectedDistrict;
        }
        if ($selectedBlock !== '') {
            $pWhere[] = "`block` = ?";
            $pParams[] = $selectedBlock;
        }
        if ($selectedPanchayat !== '') {
            $pWhere[] = "`panchayat` = ?";
            $pParams[] = $selectedPanchayat;
        }
        if ($searchQuery !== '') {
            $qLike = "%{$searchQuery}%";
            $pWhere[] = "(`candidate_name` LIKE ? OR `panchayat` LIKE ? OR `block` LIKE ? OR `district` LIKE ? OR `ward_no` = ?)";
            array_push($pParams, $qLike, $qLike, $qLike, $qLike, $searchQuery);
        }
        $pWhereSql = implode(' AND ', $pWhere);
        $stmtPCnt = $pdo->prepare("SELECT COUNT(*) FROM `panch_21_26` WHERE {$pWhereSql}");
        $stmtPCnt->execute($pParams);
        $filteredPanchTotal = (int)$stmtPCnt->fetchColumn();

        if ($activeTab === 'panch') {
            $stmtP = $pdo->prepare("SELECT `candidate_name`, `father_husband_name`, `ward_no`, `panchayat`, `block`, `district`, `district_slug`, `mobile`, `reservation_status`, `category`, `gender`, `age` FROM `panch_21_26` WHERE {$pWhereSql} ORDER BY `district` ASC, `block` ASC, `panchayat` ASC, CAST(`ward_no` AS UNSIGNED) ASC LIMIT {$perPage} OFFSET {$offset}");
            $stmtP->execute($pParams);
            $panchRows = $stmtP->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    } catch (Throwable $e) {
        error_log("Gram Kachahari page error: " . $e->getMessage());
    }
}

$activeTotal = $activeTab === 'sarpanch' ? $filteredSarpanchTotal : $filteredPanchTotal;
$totalPages = max(1, (int)ceil($activeTotal / $perPage));

$pageTitle = "Bihar Gram Kachahari Directory: Sarpanch & Ward Panch List | Bihar Election";
$pageDescription = "Official directory of Bihar Gram Kachahari (Village Courts) featuring elected Sarpanchs and Ward Panchs across 38 districts, plus an overview of the Gram Kachahari system under the Bihar Panchayat Raj Act, 2006.";
$pageCanonical = SITE_URL . "/gram-kachahari";

require_once __DIR__ . '/header.php';
?>

<section class="hero-section py-4 py-lg-5">
    <div class="container text-start">
        <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="badge bg-warning text-dark fw-bold px-3 py-2 rounded-pill shadow-sm">
                ⚖️ Bihar Gram Kachahari (Village Court System)
            </span>
            <span class="badge bg-white bg-opacity-25 text-white fw-bold px-3 py-2 rounded-pill">
                Bihar Panchayat Raj Act, 2006
            </span>
        </div>

        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb bg-white bg-opacity-10 px-3 py-2 rounded-pill mb-0 small border border-white border-opacity-10 d-inline-flex">
                <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>/" class="text-white-50 text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="<?php echo getPanchayatUrl(); ?>" class="text-white-50 text-decoration-none">Panchayati Raj</a></li>
                <li class="breadcrumb-item active text-warning fw-bold" aria-current="page">Gram Kachahari (Sarpanch &amp; Panch)</li>
            </ol>
        </nav>

        <h1 class="display-6 fw-extrabold text-white mb-2">
            Bihar Gram Kachahari Directory <br>
            <span style="color: var(--accent-saffron);">Elected Sarpanch &amp; Ward Panch Roster</span>
        </h1>
        <p class="lead text-white-50 mb-4" style="max-width: 850px; font-size: 1.05rem;">
            Explore Bihar's grassroots village court representatives — elected <strong>Sarpanchs</strong> and <strong>Ward Panchs</strong> — across all 38 districts and 534 blocks.
        </p>

        <div class="d-flex flex-wrap gap-2">
            <a href="https://egramkachari.bihar.gov.in/" target="_blank" rel="noopener noreferrer" class="btn btn-warning fw-bold px-3 py-2 text-dark shadow-sm rounded-pill">
                <i class="bi bi-box-arrow-up-right me-1"></i> Official e-Gram Kachahari Portal (bihar.gov.in)
            </a>
            <a href="<?php echo getPanchayatUrl(); ?>" class="btn btn-outline-light fw-semibold px-3 py-2 rounded-pill">
                <i class="bi bi-houses me-1"></i> All Gram Panchayats
            </a>
        </div>
    </div>
</section>

<main class="container my-4 my-lg-5">
    <!-- Brief Introduction of Gram Kachahari System in Bihar -->
    <section class="card border-0 shadow-sm rounded-4 bg-white mb-4 overflow-hidden">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h2 class="h5 fw-bold text-navy mb-0">
                    <i class="bi bi-bank2 text-primary me-2"></i> Brief Introduction: Gram Kachahari System in Bihar
                </h2>
                <small class="text-muted">Grassroots Dispute Resolution &amp; Village Justice under Chapter VI (Sections 90–122), Bihar Panchayat Raj Act, 2006</small>
            </div>
            <span class="badge bg-primary bg-opacity-10 text-primary fw-bold px-3 py-2 rounded-pill">Statutory Village Court</span>
        </div>
        <div class="card-body p-4">
            <p class="text-dark mb-4">
                The <strong>Gram Kachahari</strong> is an elected, statutory village-level judicial institution established in every Gram Panchayat of Bihar under the <strong>Bihar Panchayat Raj Act, 2006</strong>. Its primary purpose is to deliver speedy, affordable, and amicable justice at the doorstep of rural citizens without requiring expensive litigation in regular courts.
            </p>
            <div class="row g-3">
                <div class="col-md-6 col-lg-3">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="fw-bold text-navy mb-1"><i class="bi bi-people-fill text-warning me-1"></i> Composition</div>
                        <p class="small text-muted mb-0">Headed by a directly elected <strong>Sarpanch</strong> (assisted by an Up-Sarpanch) and one elected <strong>Panch</strong> from each ward, supported by a <em>Nyaya Mitra</em> and <em>Gram Kachahari Sachiv</em>.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="fw-bold text-navy mb-1"><i class="bi bi-handshake text-success me-1"></i> Amicable Settlement</div>
                        <p class="small text-muted mb-0">First attempts conciliation and compromise (<em>Sulh-Samjhauta</em>) between disputing parties before conducting formal hearings by a 5-member bench.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="fw-bold text-navy mb-1"><i class="bi bi-briefcase-fill text-primary me-1"></i> Civil Jurisdiction</div>
                        <p class="small text-muted mb-0">Hears civil suits involving money due on contracts, recovery of movable property, or compensation for damages up to <strong>₹10,000</strong>.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="fw-bold text-navy mb-1"><i class="bi bi-shield-check text-danger me-1"></i> Criminal Jurisdiction</div>
                        <p class="small text-muted mb-0">Tries petty compoundable offences (simple hurt, wrongful restraint, trespass, defamation) and may impose fines up to <strong>₹1,000</strong> (no imprisonment).</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Metrics Summary -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-3.5 bg-white border-start border-4 border-warning">
                <span class="text-muted small fw-bold text-uppercase">Elected Heads of Gram Kachahari</span>
                <div class="h3 fw-bold text-navy mb-0"><?php echo number_format($totalSarpanchCount); ?>+ Sarpanchs</div>
                <small class="text-muted">Directly elected Gram Kachahari chairpersons across Bihar Panchayats</small>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-3.5 bg-white border-start border-4 border-primary">
                <span class="text-muted small fw-bold text-uppercase">Judicial Ward Representatives</span>
                <div class="h3 fw-bold text-navy mb-0"><?php echo number_format($totalPanchCount); ?>+ Ward Panchs</div>
                <small class="text-muted">Elected Ward Panch members serving on Gram Kachahari benches</small>
            </div>
        </div>
    </div>

    <!-- Filter & Role Toggle -->
    <form method="GET" action="<?php echo SITE_URL; ?>/gram-kachahari" class="card border-0 shadow-sm rounded-4 p-3 p-lg-4 mb-4 bg-white border-top border-4 border-warning">
        <input type="hidden" name="tab" id="gkTabInput" value="<?php echo htmlspecialchars($activeTab); ?>">
        <div class="row g-3 align-items-end">
            <div class="col-12 col-lg-4">
                <label class="form-label small fw-bold text-muted text-uppercase">Select Judicial Role</label>
                <div class="btn-group w-100" role="group">
                    <button type="submit" onclick="document.getElementById('gkTabInput').value='sarpanch'" class="btn <?php echo $activeTab === 'sarpanch' ? 'btn-warning text-dark fw-bold' : 'btn-outline-warning text-dark fw-semibold'; ?>">
                        ⚖️ Sarpanch (<?php echo number_format($filteredSarpanchTotal); ?>)
                    </button>
                    <button type="submit" onclick="document.getElementById('gkTabInput').value='panch'" class="btn <?php echo $activeTab === 'panch' ? 'btn-primary fw-bold' : 'btn-outline-primary fw-semibold'; ?>">
                        🧑‍⚖️ Ward Panch (<?php echo number_format($filteredPanchTotal); ?>)
                    </button>
                </div>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small fw-bold text-muted text-uppercase">District</label>
                <select name="district" class="form-select" onchange="if(this.form.block){this.form.block.value='';} this.form.submit();">
                    <?php foreach ($districts as $d):
                        $dSlug = $d['slug'] ?? slugify($d['name'] ?? '');
                    ?>
                        <option value="<?php echo htmlspecialchars($dSlug); ?>" <?php echo $selectedDistrict === $dSlug ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($d['name'] ?? ''); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small fw-bold text-muted text-uppercase">Block</label>
                <select name="block" class="form-select" onchange="this.form.submit()" <?php echo empty($blocksList) ? 'disabled' : ''; ?>>
                    <option value="">All Blocks</option>
                    <?php foreach ($blocksList as $blk): ?>
                        <option value="<?php echo htmlspecialchars($blk); ?>" <?php echo $selectedBlock === $blk ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($blk); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-8 col-md-4 col-lg-3">
                <label class="form-label small fw-bold text-muted text-uppercase">Search Name / Panchayat / Ward</label>
                <input type="text" name="q" class="form-control" value="<?php echo htmlspecialchars($searchQuery); ?>" placeholder="Search Sarpanch, Panch, Panchayat...">
            </div>
            <div class="col-4 col-md-2 col-lg-1 d-grid">
                <button type="submit" class="btn btn-dark fw-bold"><i class="bi bi-search"></i></button>
            </div>
        </div>
        <?php if ($selectedDistrict !== '' || $selectedBlock !== '' || $selectedPanchayat !== '' || $searchQuery !== ''): ?>
            <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center small">
                <span class="text-muted">Showing filtered results for <strong><?php echo strtoupper($activeTab); ?></strong> (<?php echo number_format($activeTotal); ?> matches)</span>
                <a href="<?php echo SITE_URL; ?>/gram-kachahari?tab=<?php echo urlencode($activeTab); ?>" class="text-danger text-decoration-none fw-semibold">
                    <i class="bi bi-x-circle me-1"></i> Reset Filters
                </a>
            </div>
        <?php endif; ?>
    </form>

    <!-- Directory Table -->
    <?php if ($activeTab === 'sarpanch'): ?>
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
            <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h3 class="h5 fw-bold text-navy mb-0">⚖️ Gram Kachahari Sarpanch Directory</h3>
                    <small class="text-muted">Showing <?php echo number_format(count($sarpanchRows)); ?> of <?php echo number_format($filteredSarpanchTotal); ?> Sarpanchs</small>
                </div>
                <span class="badge bg-warning text-dark fw-bold px-3 py-2 rounded-pill">Page <?php echo $page; ?> / <?php echo $totalPages; ?></span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">#</th>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">Sarpanch Name</th>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">Gram Panchayat</th>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">Block &amp; District</th>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">Category</th>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">Contact</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($sarpanchRows)): ?>
                            <?php foreach ($sarpanchRows as $idx => $s):
                                $dSlug = $s['district_slug'] ?: slugify($s['district']);
                                $bSlug = slugify($s['block']);
                                $pSlug = slugify($s['panchayat_name']);
                                $pUrl = getPanchayatUrl($dSlug, $bSlug, $pSlug);
                            ?>
                                <tr>
                                    <td class="text-muted small fw-semibold"><?php echo $offset + $idx + 1; ?></td>
                                    <td>
                                        <div class="fw-bold text-navy"><?php echo htmlspecialchars($s['current_sarpanch']); ?></div>
                                        <div class="text-muted small">Sarpanch (Gram Kachahari)</div>
                                    </td>
                                    <td>
                                        <a href="<?php echo htmlspecialchars($pUrl); ?>" class="fw-semibold text-primary text-decoration-none">
                                            <?php echo htmlspecialchars($s['panchayat_name']); ?>
                                        </a>
                                        <?php if (!empty($s['panchayat_hi']) && $s['panchayat_hi'] !== $s['panchayat_name']): ?>
                                            <div class="text-muted small"><?php echo htmlspecialchars($s['panchayat_hi']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold text-dark"><?php echo htmlspecialchars($s['block']); ?> Block</div>
                                        <div class="text-muted small"><?php echo htmlspecialchars($s['district']); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border small"><?php echo htmlspecialchars($s['sarpanch_category'] ?: 'General'); ?></span>
                                    </td>
                                    <td>
                                        <?php if (!empty($s['sarpanch_mobile'])): ?>
                                            <?php echo renderMaskedPhoneButton($s['sarpanch_mobile'], $s['current_sarpanch'] . ' (Sarpanch)'); ?>
                                        <?php else: ?>
                                            <span class="text-muted small">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center py-5 text-muted">No Sarpanch records found matching your criteria.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
            <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h3 class="h5 fw-bold text-navy mb-0">🧑‍⚖️ Gram Kachahari Ward Panch Directory</h3>
                    <small class="text-muted">Showing <?php echo number_format(count($panchRows)); ?> of <?php echo number_format($filteredPanchTotal); ?> Ward Panchs</small>
                </div>
                <span class="badge bg-primary text-white fw-bold px-3 py-2 rounded-pill">Page <?php echo $page; ?> / <?php echo $totalPages; ?></span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase text-center">Ward No.</th>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">Ward Panch Name</th>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">Gram Panchayat</th>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">Block &amp; District</th>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">Reservation / Category</th>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">Contact</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($panchRows)): ?>
                            <?php foreach ($panchRows as $p):
                                $dSlug = $p['district_slug'] ?: slugify($p['district']);
                                $bSlug = slugify($p['block']);
                                $pSlug = slugify($p['panchayat']);
                                $pUrl = getPanchayatUrl($dSlug, $bSlug, $pSlug) . '#tab-panch';
                            ?>
                                <tr>
                                    <td class="text-center">
                                        <span class="badge bg-primary bg-opacity-10 text-primary fw-bold px-2.5 py-1 rounded-pill">
                                            Ward <?php echo htmlspecialchars($p['ward_no']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-navy"><?php echo htmlspecialchars($p['candidate_name']); ?></div>
                                        <?php if (!empty($p['father_husband_name'])): ?>
                                            <div class="text-muted small">S/O, W/O: <?php echo htmlspecialchars($p['father_husband_name']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?php echo htmlspecialchars($pUrl); ?>" class="fw-semibold text-primary text-decoration-none">
                                            <?php echo htmlspecialchars($p['panchayat']); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold text-dark"><?php echo htmlspecialchars($p['block']); ?> Block</div>
                                        <div class="text-muted small"><?php echo htmlspecialchars($p['district']); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border small"><?php echo htmlspecialchars($p['reservation_status'] ?: ($p['category'] ?: 'General')); ?></span>
                                    </td>
                                    <td>
                                        <?php if (!empty($p['mobile'])): ?>
                                            <?php echo renderMaskedPhoneButton($p['mobile'], $p['candidate_name'] . ' (Ward ' . $p['ward_no'] . ' Panch)'); ?>
                                        <?php else: ?>
                                            <span class="text-muted small">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center py-5 text-muted">No Ward Panch records found matching your criteria.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Pagination -->
    <?php if ($totalPages > 1):
        $baseQuery = http_build_query(array_filter([
            'tab' => $activeTab,
            'district' => $selectedDistrict,
            'block' => $selectedBlock,
            'panchayat' => $selectedPanchayat,
            'q' => $searchQuery,
        ], fn($v) => $v !== ''));
    ?>
        <nav aria-label="Gram Kachahari Pagination" class="mt-4 d-flex justify-content-center">
            <ul class="pagination shadow-sm">
                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?<?php echo $baseQuery . '&page=' . max(1, $page - 1); ?>">&laquo; Prev</a>
                </li>
                <li class="page-item disabled"><span class="page-link text-dark fw-semibold">Page <?php echo $page; ?> of <?php echo number_format($totalPages); ?></span></li>
                <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?<?php echo $baseQuery . '&page=' . min($totalPages, $page + 1); ?>">Next &raquo;</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/footer.php'; ?>
