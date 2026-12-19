<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/../config/razorpay.php';

$adPlans = getBiharAdPlans();
$currentUser = function_exists('getCurrentUser') ? getCurrentUser() : null;
$prefillName = $currentUser ? ($currentUser['full_name'] ?: ($currentUser['name'] ?? '')) : '';
$prefillPhone = $currentUser ? ($currentUser['mobile'] ?? '') : '';
$prefillEmail = $currentUser ? ($currentUser['email'] ?? '') : '';

$bookingSuccess = '';
$bookingError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'book_ad_plan') {
    $planKey = trim((string)($_POST['plan_key'] ?? ''));
    $clientName = trim((string)($_POST['client_name'] ?? ''));
    $contactPhone = preg_replace('/[^0-9+]/', '', (string)($_POST['contact_phone'] ?? ''));
    $contactEmail = trim((string)($_POST['contact_email'] ?? ''));
    $targetEntity = trim((string)($_POST['target_entity'] ?? ''));
    $notes = trim((string)($_POST['notes'] ?? ''));

    if (!isset($adPlans[$planKey])) {
        $bookingError = 'कृपया एक मान्य विज्ञापन प्लान चुनें।';
    } elseif ($clientName === '' || strlen(preg_replace('/[^0-9]/', '', $contactPhone)) < 10) {
        $bookingError = 'कृपया अपना नाम और 10 अंकों का मान्य मोबाइल नंबर दर्ज करें।';
    } else {
        $plan = $adPlans[$planKey];
        $productType = $plan['name_hi'] . ' (' . $plan['period_hi'] . ')';
        $amount = (float)$plan['price'];
        $targetCombined = $targetEntity !== '' ? $targetEntity : 'बिहार राज्यव्यापी';
        if ($notes !== '') {
            $targetCombined .= ' | ' . mb_substr($notes, 0, 120);
        }
        $startDate = date('Y-m-d');
        $endDate = date('Y-m-d', strtotime('+' . (int)$plan['duration_days'] . ' days'));

        $pdo = Database::getConnection();
        if ($pdo) {
            try {
                $stmt = $pdo->prepare("INSERT INTO `advertisements` (`product_type`, `client_name`, `contact_phone`, `contact_email`, `target_entity`, `amount`, `banner_url`, `status`, `start_date`, `end_date`) VALUES (?, ?, ?, ?, ?, ?, '', 'PENDING', ?, ?)");
                $stmt->execute([$productType, $clientName, $contactPhone, $contactEmail, $targetCombined, $amount, $startDate, $endDate]);
                $bookingSuccess = "धन्यवाद, " . htmlspecialchars($clientName) . "! आपका <strong>" . htmlspecialchars($plan['name_hi']) . " (₹" . number_format($amount) . ")</strong> का अनुरोध सहेजा गया है। हमारी टीम शीघ्र ही " . htmlspecialchars($contactPhone) . " पर संपर्क करेगी।";
            } catch (Throwable $e) {
                error_log("Hindi ad booking error: " . $e->getMessage());
                $bookingError = 'अभी अनुरोध सहेजा नहीं जा सका। कृपया व्हाट्सएप या संपर्क पृष्ठ के माध्यम से संपर्क करें।';
            }
        } else {
            $bookingError = 'डेटाबेस अस्थायी रूप से अनुपलब्ध है। कृपया थोड़ी देर बाद प्रयास करें।';
        }
    }
}

$pageTitle = 'विज्ञापन प्लान 2026 | विज्ञापन स्थान, तुलना व ऑनलाइन भुगतान — बिहार इलेक्शन';
$pageDescription = 'बिहार इलेक्शन 2026 का संपूर्ण विज्ञापन प्लान: जानें आपका विज्ञापन किन पेजों पर दिखेगा, प्लान का अंतर देखें और Razorpay से ऑनलाइन भुगतान करें।';
$pageKeywords = 'बिहार इलेक्शन विज्ञापन प्लान, पंचायत चुनाव प्रचार, मुखिया सरपंच विज्ञापन पैकेज';
$pageCanonical = HINDI_BASE_URL . 'advertise';
$activeNav = 'advertise';

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-section py-4 py-lg-5">
    <div class="container text-center py-2">
        <span class="hero-badge mb-3">💼 बिहार इलेक्शन 2026 — संपूर्ण विज्ञापन प्लान</span>
        <h1 class="hero-title display-5 fw-extrabold mb-3">
            लक्षित राजनीतिक एवं व्यावसायिक <br>
            <span>विज्ञापन पैकेज व ऑनलाइन बुकिंग</span>
        </h1>
        <p class="hero-subtitle lead text-white-50 mx-auto" style="max-width: 840px;">
            बिहार के <strong>38 जिलों, 243 विधानसभा, 56 सांसद प्रोफाइल, 534 प्रखंडों और 8,053+ ग्राम पंचायतों</strong> के मतदाताओं तक सीधे पहुँचें — Razorpay ऑनलाइन भुगतान के साथ।
        </p>
    </div>
</section>

<main class="container my-4 my-lg-5">
    <div id="adPaymentAlertContainer"></div>
    <?php if ($bookingSuccess !== ''): ?>
        <div class="alert alert-success border-success rounded-4 shadow-sm p-4 mb-4">
            <i class="bi bi-check-circle-fill me-2 fs-5"></i> <?php echo $bookingSuccess; ?>
        </div>
    <?php endif; ?>
    <?php if ($bookingError !== ''): ?>
        <div class="alert alert-danger border-danger rounded-4 shadow-sm p-4 mb-4">
            <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i> <?php echo htmlspecialchars($bookingError); ?>
        </div>
    <?php endif; ?>

    <div class="mb-4 pb-2 border-bottom d-flex flex-wrap justify-content-between align-items-end gap-2">
        <div>
            <h2 class="h4 fw-bold mb-1 text-navy">📢 अपना 2026 विज्ञापन प्लान चुनें</h2>
            <p class="small text-muted mb-0">नीचे प्लान चुनें, देखें आपका विज्ञापन किन पेजों पर दिखेगा और तुरंत ऑनलाइन भुगतान करें</p>
        </div>
        <a href="#bookAdForm" class="btn btn-warning text-dark fw-bold btn-sm rounded-pill px-3">
            <i class="bi bi-credit-card-2-front me-1"></i> ऑनलाइन बुक व भुगतान करें
        </a>
    </div>

    <div class="row g-4 mb-5">
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 d-flex flex-column justify-content-between bg-white border-top border-4 border-success">
                <div>
                    <span class="badge bg-success bg-opacity-10 text-success fw-bold mb-2">ग्रामीण 2026</span>
                    <h3 class="h5 fw-bold text-navy mb-1">पंचायत व ग्राम कचहरी</h3>
                    <div class="h3 fw-extrabold text-success mb-1">₹999 <span class="fs-6 fw-normal text-muted">/ 3 महीने</span></div>
                    <p class="small text-muted mb-3">मुखिया, सरपंच, वार्ड सदस्य, पंच, पंचायत समिति व जिला परिषद प्रत्याशियों के लिए।</p>
                    <ul class="list-unstyled small text-muted lh-lg mb-4">
                        <li>✓ पंचायत व ग्राम कचहरी पेज पर दिखेगा</li>
                        <li>✓ फोटो, परिचय व घोषणापत्र</li>
                        <li>✓ सीधे कॉल व व्हाट्सएप बटन</li>
                        <li>✓ हिंदी + अंग्रेज़ी दोनों पर</li>
                    </ul>
                </div>
                <button type="button" onclick="selectAdPlan('panchayat_starter')" class="btn btn-outline-success w-100 fw-bold rounded-pill py-2">
                    चुनें (₹999) &rarr;
                </button>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 d-flex flex-column justify-content-between bg-white border-top border-4 border-primary">
                <div>
                    <span class="badge bg-primary bg-opacity-10 text-primary fw-bold mb-2">स्थानीय व्यवसाय</span>
                    <h3 class="h5 fw-bold text-navy mb-1">जिला व्यवसाय प्रायोजक</h3>
                    <div class="h3 fw-extrabold text-primary mb-1">₹2,499 <span class="fs-6 fw-normal text-muted">/ वर्ष</span></div>
                    <p class="small text-muted mb-3">कोचिंग, अस्पताल, अधिवक्ता, रियल एस्टेट व प्रिंटिंग व्यवसाय के लिए।</p>
                    <ul class="list-unstyled small text-muted lh-lg mb-4">
                        <li>✓ 38 जिला व 534 प्रखंड हब पर दिखेगा</li>
                        <li>✓ गांव व शहर पेजों पर भी दृश्य</li>
                        <li>✓ वेबसाइट व व्हाट्सएप लिंक</li>
                        <li>✓ पूरे 1 वर्ष (365 दिन) वैधता</li>
                    </ul>
                </div>
                <button type="button" onclick="selectAdPlan('district_business')" class="btn btn-outline-primary w-100 fw-bold rounded-pill py-2">
                    चुनें (₹2,499) &rarr;
                </button>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="card border border-2 border-warning shadow-lg rounded-4 p-4 h-100 d-flex flex-column justify-content-between bg-white position-relative">
                <span class="badge bg-warning text-dark fw-bold position-absolute top-0 end-0 m-3 px-2.5 py-1">लोकप्रिय</span>
                <div>
                    <span class="badge bg-warning bg-opacity-25 text-dark fw-bold mb-2">विधानसभा / संसद VIP</span>
                    <h3 class="h5 fw-bold text-navy mb-1">सांसद / विधायक / MLC</h3>
                    <div class="h3 fw-extrabold text-warning mb-1">₹14,999 <span class="fs-6 fw-normal text-muted">/ 3 महीने</span></div>
                    <p class="small text-muted mb-3">विधान सभा, विधान परिषद एवं लोक सभा नेताओं व प्रत्याशियों के लिए।</p>
                    <ul class="list-unstyled small text-muted lh-lg mb-4">
                        <li>✓ क्षेत्र पेज पर शीर्ष पिन स्थान</li>
                        <li>✓ वेरीफाइड लीडर बैज व बायोग्राफी</li>
                        <li>✓ कार्य रिपोर्ट व सोशल मीडिया लिंक</li>
                        <li>✓ जिला हब में प्राथमिकता</li>
                    </ul>
                </div>
                <button type="button" onclick="selectAdPlan('vip_candidate')" class="btn btn-warning text-dark w-100 fw-bold rounded-pill py-2 shadow-sm">
                    VIP चुनें (₹14,999) &rarr;
                </button>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 d-flex flex-column justify-content-between bg-white border-top border-4 border-danger">
                <div>
                    <span class="badge bg-danger bg-opacity-10 text-danger fw-bold mb-2">अधिकतम पहुँच</span>
                    <h3 class="h5 fw-bold text-navy mb-1">राज्यव्यापी बैनर</h3>
                    <div class="h3 fw-extrabold text-danger mb-1">₹15,000 <span class="fs-6 fw-normal text-muted">/ माह</span></div>
                    <p class="small text-muted mb-3">होमपेज तथा 1,500+ अंग्रेज़ी व हिंदी पेजों पर प्रमुख बैनर।</p>
                    <ul class="list-unstyled small text-muted lh-lg mb-4">
                        <li>✓ सभी पेजों पर हेडर / लीडरबोर्ड बैनर</li>
                        <li>✓ हिंदी व अंग्रेज़ी होमपेज पर दृश्य</li>
                        <li>✓ मोबाइल व डेस्कटॉप रिस्पॉन्सिव</li>
                        <li>✓ प्राथमिकता सेटअप सहायता</li>
                    </ul>
                </div>
                <button type="button" onclick="selectAdPlan('statewide_banner')" class="btn btn-outline-danger w-100 fw-bold rounded-pill py-2">
                    चुनें (₹15,000) &rarr;
                </button>
            </div>
        </div>
    </div>

    <!-- Where Will Ad Show -->
    <section class="card border-0 shadow-sm rounded-4 p-4 mb-5 bg-white">
        <div class="mb-3 pb-2 border-bottom">
            <h2 class="h5 fw-bold text-navy mb-1">📍 आपका विज्ञापन कहाँ और किन पेजों पर दिखेगा?</h2>
            <p class="small text-muted mb-0">प्रत्येक प्लान के अनुसार BiharElection.com (हिंदी व अंग्रेज़ी) के पेज स्थान</p>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <div class="p-3 rounded-3 bg-light border h-100">
                    <div class="fw-bold text-success mb-1">1. पंचायत व ग्राम कचहरी स्पॉटलाइट (₹999)</div>
                    <ul class="small text-muted mb-0 ps-3">
                        <li>ग्राम पंचायत प्रोफाइल: <code>/{district}/{block}/{panchayat}</code></li>
                        <li>ग्राम कचहरी सूची: <code>/gram-kachahari</code> एवं <code>/hindi/gram-kachahari</code></li>
                        <li>मुखिया व पंचायत समिति पेज: <code>/mukhiya</code>, <code>/panchayat-samiti-members</code></li>
                    </ul>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3 bg-light border h-100">
                    <div class="fw-bold text-primary mb-1">2. जिला व्यवसाय प्रायोजक (₹2,499 / वर्ष)</div>
                    <ul class="small text-muted mb-0 ps-3">
                        <li>38 जिला हब: <code>/district/{district}</code> व <code>/hindi/district/{district}</code></li>
                        <li>534 प्रखंड पेज: <code>/block/{district}/{block}</code></li>
                        <li>44,874 गांव व 199 शहर निर्देशिका पेज</li>
                    </ul>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3 bg-light border h-100">
                    <div class="fw-bold text-warning text-dark mb-1">3. VIP सांसद / विधायक / MLC स्पॉटलाइट (₹14,999)</div>
                    <ul class="small text-muted mb-0 ps-3">
                        <li>243 विधानसभा क्षेत्र: <code>/mla</code> एवं <code>/mla/{constituency}</code></li>
                        <li>56 संसद (MP) प्रोफाइल: <code>/lok-sabha/{slug}</code> व <code>/rajya-sabha/{slug}</code></li>
                        <li>75 विधान परिषद (MLC) पेज: <code>/mlc</code></li>
                    </ul>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3 bg-light border h-100">
                    <div class="fw-bold text-danger mb-1">4. राज्यव्यापी हेडर / होमपेज बैनर (₹15,000 / माह)</div>
                    <ul class="small text-muted mb-0 ps-3">
                        <li>मुख्य होमपेज: <code>/</code> (अंग्रेज़ी) व <code>/hindi/</code> (हिंदी)</li>
                        <li>ब्लॉग व समाचार लेख: <code>/blog</code></li>
                        <li>सभी 1,500+ जिला, विधानसभा, संसद व पंचायत पेज</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- Difference Between Plans -->
    <section class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-5 bg-white">
        <div class="mb-3 pb-2 border-bottom">
            <h2 class="h5 fw-bold text-navy mb-1">⚖️ प्लान के बीच अंतर (सुविधाओं की तुलना)</h2>
            <p class="small text-muted mb-0">पहुँच, अवधि, विज्ञापन प्रारूप और सुविधाओं की सीधी तुलना</p>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0 small text-center">
                <thead class="table-light">
                    <tr>
                        <th class="text-start py-3">विशेषता</th>
                        <th class="py-3 text-success">पंचायत स्पॉटलाइट<br><span class="fw-normal">₹999 / 3 माह</span></th>
                        <th class="py-3 text-primary">जिला व्यवसाय<br><span class="fw-normal">₹2,499 / 1 वर्ष</span></th>
                        <th class="py-3 bg-warning bg-opacity-10 text-dark">VIP सांसद/विधायक<br><span class="fw-normal">₹14,999 / 3 माह</span></th>
                        <th class="py-3 text-danger">राज्यव्यापी बैनर<br><span class="fw-normal">₹15,000 / 1 माह</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="text-start fw-bold">वैधता अवधि</td>
                        <td>90 दिन (3 महीने)</td>
                        <td><strong>365 दिन (1 वर्ष)</strong></td>
                        <td>90 दिन (3 महीने)</td>
                        <td>30 दिन (1 महीना)</td>
                    </tr>
                    <tr>
                        <td class="text-start fw-bold">कवरेज क्षेत्र</td>
                        <td>1 पंचायत / वार्ड / प्रखंड</td>
                        <td>1 जिला + सभी प्रखंड</td>
                        <td>विधानसभा / लोक सभा / MLC सीट</td>
                        <td><strong>सभी 38 जिले (पूरा बिहार)</strong></td>
                    </tr>
                    <tr>
                        <td class="text-start fw-bold">विज्ञापन प्रारूप</td>
                        <td>फीचर्ड कार्ड</td>
                        <td>प्रायोजित जिला बैनर</td>
                        <td>शीर्ष पिन VIP प्रोफाइल</td>
                        <td>ग्लोबल लीडरबोर्ड बैनर</td>
                    </tr>
                    <tr>
                        <td class="text-start fw-bold">होमपेज पर प्रदर्शन</td>
                        <td><span class="text-muted">—</span></td>
                        <td><span class="text-muted">—</span></td>
                        <td>रोटेशन में</td>
                        <td><span class="badge bg-success">हाँ (शीर्ष स्लॉट)</span></td>
                    </tr>
                    <tr>
                        <td class="text-start fw-bold">ऑनलाइन भुगतान (Razorpay)</td>
                        <td>✓ तुरंत सक्रिय</td>
                        <td>✓ तुरंत सक्रिय</td>
                        <td>✓ तुरंत सक्रिय</td>
                        <td>✓ तुरंत सक्रिय</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Direct Booking & Online Payment Form -->
    <section class="card border-0 shadow-sm rounded-4 p-4 p-lg-5 bg-white mb-5 border-top border-4 border-warning" id="bookAdForm">
        <div class="row g-4 align-items-center">
            <div class="col-lg-5">
                <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill mb-2">💳 ऑनलाइन भुगतान उपलब्ध</span>
                <h2 class="h3 fw-bold text-navy mb-2">बुक करें और ऑनलाइन भुगतान करें</h2>
                <p class="text-muted small mb-3">
                    अपना पसंदीदा पैकेज चुनें और <strong>UPI, डेबिट/क्रेडिट कार्ड या नेटबैंकिंग (Razorpay)</strong> से तुरंत भुगतान करके विज्ञापन सक्रिय करें।
                </p>
                <div class="p-3 rounded-3 bg-light border small">
                    <div class="fw-bold text-navy mb-1"><i class="bi bi-headset text-primary me-1"></i> विज्ञापन सहायता डेस्क</div>
                    <div class="text-muted">ईमेल: <strong><?php echo htmlspecialchars(CONTACT_EMAIL); ?></strong></div>
                    <div class="text-muted">फोन: <strong><?php echo htmlspecialchars(CONTACT_PHONE); ?></strong></div>
                </div>
            </div>
            <div class="col-lg-7">
                <form method="POST" action="<?php echo hindi_base_url('advertise'); ?>#bookAdForm" class="row g-3">
                    <input type="hidden" name="action" value="book_ad_plan">
                    <div class="col-12">
                        <label class="form-label small fw-bold text-muted text-uppercase">प्लान चुनें *</label>
                        <select name="plan_key" id="planKeySelect" class="form-select" required>
                            <?php foreach ($adPlans as $k => $p): ?>
                                <option value="<?php echo htmlspecialchars($k); ?>">
                                    <?php echo htmlspecialchars($p['name_hi']); ?> — ₹<?php echo number_format($p['price']); ?> (<?php echo htmlspecialchars($p['period_hi']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-muted text-uppercase">प्रत्याशी / व्यवसाय का नाम *</label>
                        <input type="text" name="client_name" id="adClientName" class="form-control" value="<?php echo htmlspecialchars($prefillName); ?>" required placeholder="जैसे: राजेश कुमार / एबीसी अकादमी">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-muted text-uppercase">मोबाइल / व्हाट्सएप नंबर *</label>
                        <input type="tel" name="contact_phone" id="adContactPhone" class="form-control" value="<?php echo htmlspecialchars($prefillPhone); ?>" required placeholder="10 अंकों का मोबाइल नंबर">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-muted text-uppercase">ईमेल (रसीद के लिए)</label>
                        <input type="email" name="contact_email" id="adContactEmail" class="form-control" value="<?php echo htmlspecialchars($prefillEmail); ?>" placeholder="name@example.com">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-muted text-uppercase">लक्षित जिला / विधानसभा / पंचायत *</label>
                        <input type="text" name="target_entity" id="adTargetEntity" class="form-control" required placeholder="जैसे: पटना साहिब / दानापुर / बिहटा">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold text-muted text-uppercase">अतिरिक्त जानकारी / संदेश</label>
                        <textarea name="notes" id="adNotes" rows="2" class="form-control" placeholder="बैनर लिंक या प्रारंभ तिथि लिखें..."></textarea>
                    </div>
                    <div class="col-12 d-flex flex-wrap gap-2 pt-2">
                        <button type="button" id="payOnlineBtn" onclick="startRazorpayAdPayment()" class="btn btn-success fw-bold px-4 py-2 rounded-pill shadow-sm">
                            <i class="bi bi-credit-card-fill me-1"></i> अभी ऑनलाइन भुगतान करें (UPI / कार्ड)
                        </button>
                        <button type="submit" class="btn btn-outline-secondary fw-semibold px-4 py-2 rounded-pill">
                            <i class="bi bi-send me-1"></i> कॉलबैक अनुरोध भेजें
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</main>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
function selectAdPlan(planKey) {
    const sel = document.getElementById('planKeySelect');
    const formEl = document.getElementById('bookAdForm');
    if (sel) sel.value = planKey;
    if (formEl) formEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function showAdAlert(type, htmlMsg) {
    const box = document.getElementById('adPaymentAlertContainer');
    if (!box) return;
    box.innerHTML = `<div class="alert alert-${type} rounded-4 shadow-sm p-4 mb-4">${htmlMsg}</div>`;
    box.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

async function startRazorpayAdPayment() {
    const planKey = document.getElementById('planKeySelect').value;
    const clientName = document.getElementById('adClientName').value.trim();
    const contactPhone = document.getElementById('adContactPhone').value.trim();
    const contactEmail = document.getElementById('adContactEmail').value.trim();
    const targetEntity = document.getElementById('adTargetEntity').value.trim();
    const notes = document.getElementById('adNotes').value.trim();

    if (!clientName || contactPhone.replace(/\D/g, '').length < 10) {
        alert('कृपया अपना नाम और 10 अंकों का मान्य मोबाइल नंबर दर्ज करें।');
        return;
    }

    const btn = document.getElementById('payOnlineBtn');
    const origHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> ऑर्डर बन रहा है...';

    try {
        const res = await fetch('<?php echo SITE_URL; ?>/api/ad-payment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'create_order',
                plan_key: planKey,
                client_name: clientName,
                contact_phone: contactPhone,
                contact_email: contactEmail,
                target_entity: targetEntity,
                notes: notes
            })
        });
        const data = await res.json();
        btn.disabled = false;
        btn.innerHTML = origHtml;

        if (!data.success) {
            showAdAlert('warning', '<i class="bi bi-exclamation-triangle-fill me-2"></i>' + (data.message || 'ऑनलाइन भुगतान शुरू नहीं हो सका।'));
            return;
        }

        const options = {
            key: data.key_id,
            amount: data.amount,
            currency: data.currency,
            name: data.company_name,
            description: data.description,
            image: data.company_logo,
            order_id: data.order_id,
            prefill: { name: clientName, email: contactEmail, contact: contactPhone },
            theme: { color: '#0b1a30' },
            handler: async function (response) {
                const verifyRes = await fetch('<?php echo SITE_URL; ?>/api/ad-payment.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'verify_payment',
                        ad_id: data.ad_id,
                        razorpay_payment_id: response.razorpay_payment_id,
                        razorpay_order_id: response.razorpay_order_id,
                        razorpay_signature: response.razorpay_signature
                    })
                });
                const vData = await verifyRes.json();
                if (vData.success) {
                    showAdAlert('success', `<i class="bi bi-check-circle-fill me-2"></i><strong>भुगतान सफल!</strong> आपका विज्ञापन अभियान अब <strong>सक्रिय (ACTIVE)</strong> है। पेमेंट ID: <code>${vData.payment_id}</code>`);
                } else {
                    showAdAlert('danger', '<i class="bi bi-x-circle-fill me-2"></i>' + (vData.message || 'भुगतान सत्यापन विफल रहा।'));
                }
            }
        };
        const rzp = new Razorpay(options);
        rzp.open();
    } catch (e) {
        btn.disabled = false;
        btn.innerHTML = origHtml;
        showAdAlert('danger', '<i class="bi bi-exclamation-triangle-fill me-2"></i>नेटवर्क त्रुटि। कृपया पुनः प्रयास करें।');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
