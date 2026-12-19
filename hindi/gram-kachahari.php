<?php
require_once __DIR__ . '/includes/functions.php';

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

if ($pdo) {
    try {
        $totalSarpanchCount = (int)$pdo->query("SELECT COUNT(*) FROM `panchayats` WHERE `current_sarpanch` IS NOT NULL AND `current_sarpanch` != ''")->fetchColumn();
        $totalPanchCount = (int)$pdo->query("SELECT COUNT(*) FROM `panch_21_26` WHERE `candidate_name` IS NOT NULL AND `candidate_name` != ''")->fetchColumn();

        if ($selectedDistrict !== '') {
            $stmtB = $pdo->prepare("SELECT DISTINCT `block` FROM `panchayats` WHERE `district_slug` = ? AND `block` IS NOT NULL AND `block` != '' ORDER BY `block` ASC");
            $stmtB->execute([$selectedDistrict]);
            $blocksList = $stmtB->fetchAll(PDO::FETCH_COLUMN) ?: [];
        }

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
            $stmtS = $pdo->prepare("SELECT `panchayat_name`, `panchayat_hi`, `district`, `district_slug`, `block`, `current_sarpanch`, `sarpanch_mobile`, `sarpanch_category` FROM `panchayats` WHERE {$sWhereSql} ORDER BY `district` ASC, `block` ASC, `panchayat_name` ASC LIMIT {$perPage} OFFSET {$offset}");
            $stmtS->execute($sParams);
            $sarpanchRows = $stmtS->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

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
            $stmtP = $pdo->prepare("SELECT `candidate_name`, `father_husband_name`, `ward_no`, `panchayat`, `block`, `district`, `district_slug`, `mobile`, `reservation_status`, `category` FROM `panch_21_26` WHERE {$pWhereSql} ORDER BY `district` ASC, `block` ASC, `panchayat` ASC, CAST(`ward_no` AS UNSIGNED) ASC LIMIT {$perPage} OFFSET {$offset}");
            $stmtP->execute($pParams);
            $panchRows = $stmtP->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    } catch (Throwable $e) {
        error_log("Hindi Gram Kachahari error: " . $e->getMessage());
    }
}

$activeTotal = $activeTab === 'sarpanch' ? $filteredSarpanchTotal : $filteredPanchTotal;
$totalPages = max(1, (int)ceil($activeTotal / $perPage));

$pageTitle = "बिहार ग्राम कचहरी निर्देशिका: सरपंच एवं वार्ड पंच सूची | बिहार इलेक्शन";
$pageDescription = "बिहार ग्राम कचहरी प्रणाली का संक्षिप्त परिचय तथा सभी 38 जिलों के निर्वाचित सरपंच एवं वार्ड पंचों की आधिकारिक सूची।";
$pageCanonical = HINDI_BASE_URL . "gram-kachahari";

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-section py-4 py-lg-5">
    <div class="container text-start">
        <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="badge bg-warning text-dark fw-bold px-3 py-2 rounded-pill shadow-sm">
                ⚖️ बिहार ग्राम कचहरी (ग्रामीण न्यायालय प्रणाली)
            </span>
            <span class="badge bg-white bg-opacity-25 text-white fw-bold px-3 py-2 rounded-pill">
                बिहार पंचायत राज अधिनियम, 2006
            </span>
        </div>

        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb bg-white bg-opacity-10 px-3 py-2 rounded-pill mb-0 small border border-white border-opacity-10 d-inline-flex">
                <li class="breadcrumb-item"><a href="<?php echo hindi_base_url(); ?>" class="text-white-50 text-decoration-none">होम</a></li>
                <li class="breadcrumb-item"><a href="<?php echo getPanchayatUrl(); ?>" class="text-white-50 text-decoration-none">पंचायती राज</a></li>
                <li class="breadcrumb-item active text-warning fw-bold" aria-current="page">ग्राम कचहरी (सरपंच एवं पंच)</li>
            </ol>
        </nav>

        <h1 class="display-6 fw-extrabold text-white mb-2">
            बिहार ग्राम कचहरी निर्देशिका <br>
            <span style="color: var(--accent-saffron);">निर्वाचित सरपंच एवं वार्ड पंच सूची</span>
        </h1>
        <p class="lead text-white-50 mb-4" style="max-width: 850px; font-size: 1.05rem;">
            बिहार के सभी 38 जिलों एवं 534 प्रखंडों की ग्राम कचहरियों के निर्वाचित <strong>सरपंचों</strong> एवं <strong>वार्ड पंचों</strong> की संपूर्ण सूची।
        </p>

        <div class="d-flex flex-wrap gap-2">
            <a href="https://egramkachari.bihar.gov.in/" target="_blank" rel="noopener noreferrer" class="btn btn-warning fw-bold px-3 py-2 text-dark shadow-sm rounded-pill">
                <i class="bi bi-box-arrow-up-right me-1"></i> आधिकारिक e-Gram Kachahari पोर्टल (bihar.gov.in)
            </a>
            <a href="<?php echo getPanchayatUrl(); ?>" class="btn btn-outline-light fw-semibold px-3 py-2 rounded-pill">
                <i class="bi bi-houses me-1"></i> सभी ग्राम पंचायतें
            </a>
        </div>
    </div>
</section>

<main class="container my-4 my-lg-5">
    <!-- Brief Introduction in Hindi -->
    <section class="card border-0 shadow-sm rounded-4 bg-white mb-4 overflow-hidden">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h2 class="h5 fw-bold text-navy mb-0">
                    <i class="bi bi-bank2 text-primary me-2"></i> बिहार में ग्राम कचहरी प्रणाली का संक्षिप्त परिचय
                </h2>
                <small class="text-muted">बिहार पंचायत राज अधिनियम, 2006 (अध्याय VI, धारा 90–122) के अंतर्गत वैधानिक ग्राम न्यायालय</small>
            </div>
            <span class="badge bg-primary bg-opacity-10 text-primary fw-bold px-3 py-2 rounded-pill">ग्रामीण न्याय व्यवस्था</span>
        </div>
        <div class="card-body p-4">
            <p class="text-dark mb-4">
                <strong>ग्राम कचहरी</strong> बिहार पंचायत राज अधिनियम, 2006 के तहत प्रत्येक ग्राम पंचायत में स्थापित एक निर्वाचित वैधानिक न्यायिक संस्था है। इसका मुख्य उद्देश्य ग्रामीण नागरिकों को बिना महंगे न्यायालयी खर्च के गांव स्तर पर ही त्वरित, सुलभ और आपसी सहमति से न्याय प्रदान करना है।
            </p>
            <div class="row g-3">
                <div class="col-md-6 col-lg-3">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="fw-bold text-navy mb-1"><i class="bi bi-people-fill text-warning me-1"></i> संरचना</div>
                        <p class="small text-muted mb-0">इसके प्रमुख प्रत्यक्ष रूप से निर्वाचित <strong>सरपंच</strong> (एवं उप-सरपंच) होते हैं, साथ ही प्रत्येक वार्ड से एक निर्वाचित <strong>पंच</strong> होता है। सहायता हेतु <em>न्याय मित्र</em> व <em>ग्राम कचहरी सचिव</em> नियुक्त रहते हैं।</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="fw-bold text-navy mb-1"><i class="bi bi-handshake text-success me-1"></i> सुलह-समझौता</div>
                        <p class="small text-muted mb-0">ग्राम कचहरी सर्वप्रथम दोनों पक्षों के बीच आपसी सुलह और समझौते से विवाद निपटाने का प्रयास करती है, जिसके बाद 5 सदस्यीय न्यायपीठ द्वारा सुनवाई होती है।</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="fw-bold text-navy mb-1"><i class="bi bi-briefcase-fill text-primary me-1"></i> दीवानी अधिकार</div>
                        <p class="small text-muted mb-0">अनुबंध, चल संपत्ति की वसूली या क्षतिपूर्ति से जुड़े <strong>₹10,000</strong> तक के दीवानी मामलों की सुनवाई करने का अधिकार प्राप्त है।</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="fw-bold text-navy mb-1"><i class="bi bi-shield-check text-danger me-1"></i> फौजदारी अधिकार</div>
                        <p class="small text-muted mb-0">साधारण मारपीट, अतिक्रमण, मानहानि जैसे छोटे समझौता-योग्य मामलों में सुनवाई कर <strong>₹1,000</strong> तक जुर्माना लगाने का अधिकार है।</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Metrics -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-3.5 bg-white border-start border-4 border-warning">
                <span class="text-muted small fw-bold text-uppercase">ग्राम कचहरी प्रमुख</span>
                <div class="h3 fw-bold text-navy mb-0"><?php echo number_format($totalSarpanchCount); ?>+ सरपंच</div>
                <small class="text-muted">बिहार की ग्राम पंचायतों के प्रत्यक्ष निर्वाचित सरपंच</small>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-3.5 bg-white border-start border-4 border-primary">
                <span class="text-muted small fw-bold text-uppercase">वार्ड न्याय प्रतिनिधि</span>
                <div class="h3 fw-bold text-navy mb-0"><?php echo number_format($totalPanchCount); ?>+ वार्ड पंच</div>
                <small class="text-muted">ग्राम कचहरी न्यायपीठ के निर्वाचित वार्ड पंच</small>
            </div>
        </div>
    </div>

    <!-- Filter Form -->
    <form method="GET" action="<?php echo hindi_base_url('gram-kachahari'); ?>" class="card border-0 shadow-sm rounded-4 p-3 p-lg-4 mb-4 bg-white border-top border-4 border-warning">
        <input type="hidden" name="tab" id="gkTabInput" value="<?php echo htmlspecialchars($activeTab); ?>">
        <div class="row g-3 align-items-end">
            <div class="col-12 col-lg-4">
                <label class="form-label small fw-bold text-muted text-uppercase">पद चुनें</label>
                <div class="btn-group w-100" role="group">
                    <button type="submit" onclick="document.getElementById('gkTabInput').value='sarpanch'" class="btn <?php echo $activeTab === 'sarpanch' ? 'btn-warning text-dark fw-bold' : 'btn-outline-warning text-dark fw-semibold'; ?>">
                        ⚖️ सरपंच (<?php echo number_format($filteredSarpanchTotal); ?>)
                    </button>
                    <button type="submit" onclick="document.getElementById('gkTabInput').value='panch'" class="btn <?php echo $activeTab === 'panch' ? 'btn-primary fw-bold' : 'btn-outline-primary fw-semibold'; ?>">
                        🧑‍⚖️ वार्ड पंच (<?php echo number_format($filteredPanchTotal); ?>)
                    </button>
                </div>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small fw-bold text-muted text-uppercase">जिला</label>
                <select name="district" class="form-select" onchange="if(this.form.block){this.form.block.value='';} this.form.submit();">
                    <?php foreach ($districts as $d):
                        $dSlug = $d['slug'] ?? slugify($d['name'] ?? '');
                    ?>
                        <option value="<?php echo htmlspecialchars($dSlug); ?>" <?php echo $selectedDistrict === $dSlug ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($d['name_hi'] ?? $d['name'] ?? ''); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small fw-bold text-muted text-uppercase">प्रखंड</label>
                <select name="block" class="form-select" onchange="this.form.submit()" <?php echo empty($blocksList) ? 'disabled' : ''; ?>>
                    <option value="">सभी प्रखंड</option>
                    <?php foreach ($blocksList as $blk): ?>
                        <option value="<?php echo htmlspecialchars($blk); ?>" <?php echo $selectedBlock === $blk ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($blk); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-8 col-md-4 col-lg-3">
                <label class="form-label small fw-bold text-muted text-uppercase">नाम / पंचायत / वार्ड खोजें</label>
                <input type="text" name="q" class="form-control" value="<?php echo htmlspecialchars($searchQuery); ?>" placeholder="सरपंच, पंच या पंचायत का नाम...">
            </div>
            <div class="col-4 col-md-2 col-lg-1 d-grid">
                <button type="submit" class="btn btn-dark fw-bold"><i class="bi bi-search"></i></button>
            </div>
        </div>
    </form>

    <?php if ($activeTab === 'sarpanch'): ?>
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
            <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h3 class="h5 fw-bold text-navy mb-0">⚖️ ग्राम कचहरी सरपंच सूची</h3>
                    <small class="text-muted">कुल <?php echo number_format($filteredSarpanchTotal); ?> में से <?php echo number_format(count($sarpanchRows)); ?> प्रदर्शित</small>
                </div>
                <span class="badge bg-warning text-dark fw-bold px-3 py-2 rounded-pill">पृष्ठ <?php echo $page; ?> / <?php echo $totalPages; ?></span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">#</th>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">सरपंच का नाम</th>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">ग्राम पंचायत</th>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">प्रखंड व जिला</th>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">श्रेणी</th>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">संपर्क</th>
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
                                        <div class="text-muted small">सरपंच (ग्राम कचहरी)</div>
                                    </td>
                                    <td>
                                        <a href="<?php echo htmlspecialchars($pUrl); ?>" class="fw-semibold text-primary text-decoration-none">
                                            <?php echo htmlspecialchars($s['panchayat_hi'] ?: $s['panchayat_name']); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold text-dark"><?php echo htmlspecialchars($s['block']); ?></div>
                                        <div class="text-muted small"><?php echo htmlspecialchars($s['district']); ?></div>
                                    </td>
                                    <td><span class="badge bg-light text-dark border small"><?php echo htmlspecialchars($s['sarpanch_category'] ?: 'सामान्य'); ?></span></td>
                                    <td>
                                        <?php if (!empty($s['sarpanch_mobile'])): ?>
                                            <?php echo renderMaskedPhoneButton($s['sarpanch_mobile'], $s['current_sarpanch'] . ' (सरपंच)'); ?>
                                        <?php else: ?>
                                            <span class="text-muted small">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center py-5 text-muted">कोई सरपंच रिकॉर्ड नहीं मिला।</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
            <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h3 class="h5 fw-bold text-navy mb-0">🧑‍⚖️ ग्राम कचहरी वार्ड पंच सूची</h3>
                    <small class="text-muted">कुल <?php echo number_format($filteredPanchTotal); ?> में से <?php echo number_format(count($panchRows)); ?> प्रदर्शित</small>
                </div>
                <span class="badge bg-primary text-white fw-bold px-3 py-2 rounded-pill">पृष्ठ <?php echo $page; ?> / <?php echo $totalPages; ?></span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase text-center">वार्ड सं.</th>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">वार्ड पंच का नाम</th>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">ग्राम पंचायत</th>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">प्रखंड व जिला</th>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">आरक्षण / श्रेणी</th>
                            <th class="py-3 px-3 text-navy fw-bold small text-uppercase">संपर्क</th>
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
                                        <span class="badge bg-primary bg-opacity-10 text-primary fw-bold px-2.5 py-1 rounded-pill">वार्ड <?php echo htmlspecialchars($p['ward_no']); ?></span>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-navy"><?php echo htmlspecialchars($p['candidate_name']); ?></div>
                                        <?php if (!empty($p['father_husband_name'])): ?>
                                            <div class="text-muted small">पिता/पति: <?php echo htmlspecialchars($p['father_husband_name']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?php echo htmlspecialchars($pUrl); ?>" class="fw-semibold text-primary text-decoration-none">
                                            <?php echo htmlspecialchars($p['panchayat']); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold text-dark"><?php echo htmlspecialchars($p['block']); ?></div>
                                        <div class="text-muted small"><?php echo htmlspecialchars($p['district']); ?></div>
                                    </td>
                                    <td><span class="badge bg-light text-dark border small"><?php echo htmlspecialchars($p['reservation_status'] ?: ($p['category'] ?: 'सामान्य')); ?></span></td>
                                    <td>
                                        <?php if (!empty($p['mobile'])): ?>
                                            <?php echo renderMaskedPhoneButton($p['mobile'], $p['candidate_name'] . ' (वार्ड ' . $p['ward_no'] . ' पंच)'); ?>
                                        <?php else: ?>
                                            <span class="text-muted small">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center py-5 text-muted">कोई वार्ड पंच रिकॉर्ड नहीं मिला।</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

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
                    <a class="page-link" href="?<?php echo $baseQuery . '&page=' . max(1, $page - 1); ?>">&laquo; पिछला</a>
                </li>
                <li class="page-item disabled"><span class="page-link text-dark fw-semibold">पृष्ठ <?php echo $page; ?> / <?php echo number_format($totalPages); ?></span></li>
                <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?<?php echo $baseQuery . '&page=' . min($totalPages, $page + 1); ?>">अगला &raquo;</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
