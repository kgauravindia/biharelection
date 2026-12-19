<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/config/razorpay.php';
if (file_exists(__DIR__ . '/includes/auth_helper.php')) {
    require_once __DIR__ . '/includes/auth_helper.php';
}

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
        $bookingError = 'Please select a valid advertisement plan.';
    } elseif ($clientName === '' || strlen(preg_replace('/[^0-9]/', '', $contactPhone)) < 10) {
        $bookingError = 'Please provide your Name and a valid 10-digit Mobile Number.';
    } else {
        $plan = $adPlans[$planKey];
        $productType = $plan['name'] . ' (' . $plan['period'] . ')';
        $amount = (float)$plan['price'];
        $targetCombined = $targetEntity !== '' ? $targetEntity : 'Bihar Statewide';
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
                $bookingSuccess = "Thank you, " . htmlspecialchars($clientName) . "! Your request for <strong>" . htmlspecialchars($plan['name']) . " (₹" . number_format($amount) . ")</strong> has been saved as Pending. Our team will contact you shortly on " . htmlspecialchars($contactPhone) . ".";
            } catch (Throwable $e) {
                error_log("Ad plan booking error: " . $e->getMessage());
                $bookingError = 'Unable to submit booking right now. Please contact us via WhatsApp or Contact page.';
            }
        } else {
            $bookingError = 'Database temporarily unavailable. Please try again shortly.';
        }
    }
}

$pageTitle = 'Advertisement Plan 2026 | Placement Map, Plan Comparison & Online Payment — Bihar Election';
$pageDescription = 'Complete Bihar Election 2026 Advertisement Plan: see exactly which pages each ad appears on, compare plans side-by-side, and pay online via Razorpay.';
$pageKeywords = 'Bihar Election Advertisement Plan, Panchayat Election Promotion, Mukhiya Sarpanch Ad Package, Bihar Political Digital PR';
$pageCanonical = SITE_URL . '/advertise';
$activeNav = 'advertise';

require_once __DIR__ . '/header.php';
?>

<section class="hero-section py-4 py-lg-5">
    <div class="container text-center py-2">
        <span class="hero-badge mb-3">💼 Bihar Election 2026 — Complete Advertisement Plan</span>
        <h1 class="hero-title display-5 fw-extrabold mb-3">
            Targeted Political &amp; Commercial <br>
            <span>Advertisement Plans &amp; Online Booking</span>
        </h1>
        <p class="hero-subtitle lead text-white-50 mx-auto" style="max-width: 840px;">
            Promote your candidacy or business across <strong>38 Districts, 243 Assembly Constituencies, 56 Parliament Profiles, 534 Blocks, and 8,053+ Gram Panchayats</strong> — with instant online Razorpay payment.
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

    <!-- 1. 4 Plan Cards -->
    <div class="mb-4 pb-2 border-bottom d-flex flex-wrap justify-content-between align-items-end gap-2">
        <div>
            <h2 class="h4 fw-bold mb-1 text-navy">📢 Choose Your 2026 Advertisement Plan</h2>
            <p class="small text-muted mb-0">Select a plan below to see where it shows and pay online instantly</p>
        </div>
        <a href="#bookAdForm" class="btn btn-warning text-dark fw-bold btn-sm rounded-pill px-3">
            <i class="bi bi-credit-card-2-front me-1"></i> Book &amp; Pay Online
        </a>
    </div>

    <div class="row g-4 mb-5">
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 d-flex flex-column justify-content-between bg-white border-top border-4 border-success">
                <div>
                    <span class="badge bg-success bg-opacity-10 text-success fw-bold mb-2">Grassroots 2026</span>
                    <h3 class="h5 fw-bold text-navy mb-1">Panchayat &amp; Gram Kachahari</h3>
                    <div class="h3 fw-extrabold text-success mb-1">₹999 <span class="fs-6 fw-normal text-muted">/ 3 Months</span></div>
                    <p class="small text-muted mb-3">For Mukhiya, Sarpanch, Ward Member, Panch, Samiti &amp; Zila Parishad aspirants.</p>
                    <ul class="list-unstyled small text-muted lh-lg mb-4">
                        <li>✓ Shows on Panchayat &amp; Gram Kachahari pages</li>
                        <li>✓ Candidate photo, slogan &amp; manifesto</li>
                        <li>✓ Direct Call &amp; WhatsApp inquiry button</li>
                        <li>✓ English + Hindi dual listing</li>
                    </ul>
                </div>
                <button type="button" onclick="selectAdPlan('panchayat_starter')" class="btn btn-outline-success w-100 fw-bold rounded-pill py-2">
                    Select Plan (₹999) &rarr;
                </button>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 d-flex flex-column justify-content-between bg-white border-top border-4 border-primary">
                <div>
                    <span class="badge bg-primary bg-opacity-10 text-primary fw-bold mb-2">Local Business</span>
                    <h3 class="h5 fw-bold text-navy mb-1">District Business Sponsor</h3>
                    <div class="h3 fw-extrabold text-primary mb-1">₹2,499 <span class="fs-6 fw-normal text-muted">/ Year</span></div>
                    <p class="small text-muted mb-3">For coaching centers, hospitals, advocates, real estate &amp; campaign print vendors.</p>
                    <ul class="list-unstyled small text-muted lh-lg mb-4">
                        <li>✓ Shows on 38 District &amp; 534 Block Hubs</li>
                        <li>✓ Also shown on Village &amp; Town pages</li>
                        <li>✓ Direct website / WhatsApp CTA link</li>
                        <li>✓ Full 1-Year (365 Days) validity</li>
                    </ul>
                </div>
                <button type="button" onclick="selectAdPlan('district_business')" class="btn btn-outline-primary w-100 fw-bold rounded-pill py-2">
                    Select Plan (₹2,499) &rarr;
                </button>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="card border border-2 border-warning shadow-lg rounded-4 p-4 h-100 d-flex flex-column justify-content-between bg-white position-relative">
                <span class="badge bg-warning text-dark fw-bold position-absolute top-0 end-0 m-3 px-2.5 py-1 text-uppercase">Popular</span>
                <div>
                    <span class="badge bg-warning bg-opacity-25 text-dark fw-bold mb-2">Constituency VIP</span>
                    <h3 class="h5 fw-bold text-navy mb-1">MP / MLA / MLC Spotlight</h3>
                    <div class="h3 fw-extrabold text-warning mb-1">₹14,999 <span class="fs-6 fw-normal text-muted">/ 3 Months</span></div>
                    <p class="small text-muted mb-3">High-visibility digital PR for Vidhan Sabha, Vidhan Parishad &amp; Lok Sabha leaders.</p>
                    <ul class="list-unstyled small text-muted lh-lg mb-4">
                        <li>✓ Top pinned slot on Constituency / MP / MLC page</li>
                        <li>✓ Verified Leader badge &amp; full biography</li>
                        <li>✓ Manifesto, work report &amp; social links</li>
                        <li>✓ Priority placement in district hub</li>
                    </ul>
                </div>
                <button type="button" onclick="selectAdPlan('vip_candidate')" class="btn btn-warning text-dark w-100 fw-bold rounded-pill py-2 shadow-sm">
                    Select VIP (₹14,999) &rarr;
                </button>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 d-flex flex-column justify-content-between bg-white border-top border-4 border-danger">
                <div>
                    <span class="badge bg-danger bg-opacity-10 text-danger fw-bold mb-2">Maximum Reach</span>
                    <h3 class="h5 fw-bold text-navy mb-1">Statewide Banner</h3>
                    <div class="h3 fw-extrabold text-danger mb-1">₹15,000 <span class="fs-6 fw-normal text-muted">/ Month</span></div>
                    <p class="small text-muted mb-3">Display banner across Homepage and 1,500+ English &amp; Hindi pages statewide.</p>
                    <ul class="list-unstyled small text-muted lh-lg mb-4">
                        <li>✓ Header / Leaderboard across all pages</li>
                        <li>✓ English Homepage &amp; Hindi Homepage</li>
                        <li>✓ Desktop + Mobile responsive creative</li>
                        <li>✓ Priority creative setup &amp; support</li>
                    </ul>
                </div>
                <button type="button" onclick="selectAdPlan('statewide_banner')" class="btn btn-outline-danger w-100 fw-bold rounded-pill py-2">
                    Select Banner (₹15,000) &rarr;
                </button>
            </div>
        </div>
    </div>

    <!-- 2. Where / In Which Pages Your Ad Will Show -->
    <section class="card border-0 shadow-sm rounded-4 p-4 mb-5 bg-white">
        <div class="mb-3 pb-2 border-bottom">
            <h2 class="h5 fw-bold text-navy mb-1">📍 Where Your Ad Will Show (Page Placement Map)</h2>
            <p class="small text-muted mb-0">Exact pages and sections on BiharElection.com (English &amp; Hindi) where each plan is displayed</p>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <div class="p-3 rounded-3 bg-light border h-100">
                    <div class="fw-bold text-success mb-1">1. Panchayat &amp; Gram Kachahari Spotlight (₹999)</div>
                    <div class="small text-dark mb-1"><strong>Pages Shown:</strong></div>
                    <ul class="small text-muted mb-0 ps-3">
                        <li>Gram Panchayat Profile: <code>/{district}/{block}/{panchayat}</code></li>
                        <li>Gram Kachahari Directory: <code>/gram-kachahari</code> &amp; <code>/gram-kachahari/{district}</code></li>
                        <li>Mukhiya, Ward Member &amp; Samiti pages: <code>/mukhiya</code>, <code>/panchayat-samiti-members</code></li>
                    </ul>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3 bg-light border h-100">
                    <div class="fw-bold text-primary mb-1">2. District Business Sponsor (₹2,499 / Yr)</div>
                    <div class="small text-dark mb-1"><strong>Pages Shown:</strong></div>
                    <ul class="small text-muted mb-0 ps-3">
                        <li>38 District Hubs: <code>/district/{district}</code> &amp; <code>/hindi/district/{district}</code></li>
                        <li>534 Block Pages: <code>/block/{district}/{block}</code></li>
                        <li>44,874 Village &amp; 199 Town Directory Pages: <code>/village</code>, <code>/town</code></li>
                    </ul>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3 bg-light border h-100">
                    <div class="fw-bold text-warning text-dark mb-1">3. VIP Candidate Spotlight — MP / MLA / MLC (₹14,999)</div>
                    <div class="small text-dark mb-1"><strong>Pages Shown:</strong></div>
                    <ul class="small text-muted mb-0 ps-3">
                        <li>243 Vidhan Sabha Pages: <code>/mla</code> &amp; <code>/mla/{constituency}</code></li>
                        <li>56 Parliament MP Pages: <code>/lok-sabha/{slug}</code> &amp; <code>/rajya-sabha/{slug}</code></li>
                        <li>75 Vidhan Parishad MLC Pages: <code>/mlc</code> &amp; <code>/mlc/{slug}</code></li>
                    </ul>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3 bg-light border h-100">
                    <div class="fw-bold text-danger mb-1">4. Statewide Header / Homepage Banner (₹15,000 / Mo)</div>
                    <div class="small text-dark mb-1"><strong>Pages Shown:</strong></div>
                    <ul class="small text-muted mb-0 ps-3">
                        <li>Main Homepages: <code>/</code> (English) &amp; <code>/hindi/</code> (Hindi)</li>
                        <li>Editorial &amp; News Blog: <code>/blog</code> &amp; all article pages</li>
                        <li>All 1,500+ District, Assembly, Parliament, Caste Survey &amp; Panchayat pages</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. Difference Between Plans (Comparison Table) -->
    <section class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-5 bg-white">
        <div class="mb-3 pb-2 border-bottom">
            <h2 class="h5 fw-bold text-navy mb-1">⚖️ Difference Between Plans (Feature Comparison)</h2>
            <p class="small text-muted mb-0">Compare reach, validity, ad format, and included features side by side</p>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0 small text-center">
                <thead class="table-light">
                    <tr>
                        <th class="text-start py-3">Feature</th>
                        <th class="py-3 text-success">Panchayat Spotlight<br><span class="fw-normal">₹999 / 3 Mo</span></th>
                        <th class="py-3 text-primary">District Business<br><span class="fw-normal">₹2,499 / 1 Yr</span></th>
                        <th class="py-3 bg-warning bg-opacity-10 text-dark">VIP MP/MLA/MLC<br><span class="fw-normal">₹14,999 / 3 Mo</span></th>
                        <th class="py-3 text-danger">Statewide Banner<br><span class="fw-normal">₹15,000 / 1 Mo</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="text-start fw-bold">Validity Duration</td>
                        <td>90 Days (3 Months)</td>
                        <td><strong>365 Days (1 Year)</strong></td>
                        <td>90 Days (3 Months)</td>
                        <td>30 Days (1 Month)</td>
                    </tr>
                    <tr>
                        <td class="text-start fw-bold">Target Scope</td>
                        <td>1 Panchayat / Ward / Block</td>
                        <td>1 District + All Blocks</td>
                        <td>Assembly / Lok Sabha / MLC Seat</td>
                        <td><strong>All 38 Districts (Statewide)</strong></td>
                    </tr>
                    <tr>
                        <td class="text-start fw-bold">Ad Placement Format</td>
                        <td>Featured Card</td>
                        <td>Sponsored District Banner</td>
                        <td>Top Pinned VIP Profile</td>
                        <td>Global Leaderboard Banner</td>
                    </tr>
                    <tr>
                        <td class="text-start fw-bold">Homepage Visibility</td>
                        <td><span class="text-muted">—</span></td>
                        <td><span class="text-muted">—</span></td>
                        <td>Featured Rotation</td>
                        <td><span class="badge bg-success">Yes (Fixed Top Slot)</span></td>
                    </tr>
                    <tr>
                        <td class="text-start fw-bold">Verified Leader Badge</td>
                        <td>✓</td>
                        <td>Business Badge</td>
                        <td><strong>✓ Gold VIP Badge</strong></td>
                        <td>✓ Brand Banner</td>
                    </tr>
                    <tr>
                        <td class="text-start fw-bold">Direct Call &amp; WhatsApp CTA</td>
                        <td>✓</td>
                        <td>✓</td>
                        <td>✓</td>
                        <td>✓ Custom Landing URL</td>
                    </tr>
                    <tr>
                        <td class="text-start fw-bold">English + Hindi Dual Coverage</td>
                        <td>✓</td>
                        <td>✓</td>
                        <td>✓</td>
                        <td>✓</td>
                    </tr>
                    <tr>
                        <td class="text-start fw-bold">Instant Online Activation</td>
                        <td>✓ Razorpay</td>
                        <td>✓ Razorpay</td>
                        <td>✓ Razorpay</td>
                        <td>✓ Razorpay</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- 4. Online Payment & Booking Form -->
    <section class="card border-0 shadow-sm rounded-4 p-4 p-lg-5 bg-white mb-5 border-top border-4 border-warning" id="bookAdForm">
        <div class="row g-4 align-items-center">
            <div class="col-lg-5">
                <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill mb-2">💳 Online Payment Enabled</span>
                <h2 class="h3 fw-bold text-navy mb-2">Book &amp; Pay Online</h2>
                <p class="text-muted small mb-3">
                    Select your plan, enter your target Panchayat, District, or Constituency, and pay securely via <strong>UPI, Debit/Credit Card, or NetBanking (Razorpay)</strong> for instant activation.
                </p>
                <div class="p-3 rounded-3 bg-light border small mb-3">
                    <div class="fw-bold text-navy mb-1"><i class="bi bi-shield-lock-fill text-success me-1"></i> Instant Activation Guarantee</div>
                    <div class="text-muted">Online payments automatically verify via Razorpay and activate your campaign immediately.</div>
                </div>
                <div class="p-3 rounded-3 bg-light border small">
                    <div class="fw-bold text-navy mb-1"><i class="bi bi-headset text-primary me-1"></i> Direct Advertising Desk</div>
                    <div class="text-muted">Email: <strong><?php echo htmlspecialchars(CONTACT_EMAIL); ?></strong></div>
                    <div class="text-muted">Phone: <strong><?php echo htmlspecialchars(CONTACT_PHONE); ?></strong></div>
                </div>
            </div>
            <div class="col-lg-7">
                <form method="POST" action="<?php echo SITE_URL; ?>/advertise#bookAdForm" id="adBookingFormEl" class="row g-3">
                    <input type="hidden" name="action" value="book_ad_plan">
                    <div class="col-12">
                        <label class="form-label small fw-bold text-muted text-uppercase">Select Plan *</label>
                        <select name="plan_key" id="planKeySelect" class="form-select" required>
                            <?php foreach ($adPlans as $k => $p): ?>
                                <option value="<?php echo htmlspecialchars($k); ?>">
                                    <?php echo htmlspecialchars($p['name']); ?> — ₹<?php echo number_format($p['price']); ?> (<?php echo htmlspecialchars($p['period']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-muted text-uppercase">Candidate / Business Name *</label>
                        <input type="text" name="client_name" id="adClientName" class="form-control" value="<?php echo htmlspecialchars($prefillName); ?>" required placeholder="e.g. Rajesh Kumar / ABC Academy">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-muted text-uppercase">Mobile / WhatsApp Number *</label>
                        <input type="tel" name="contact_phone" id="adContactPhone" class="form-control" value="<?php echo htmlspecialchars($prefillPhone); ?>" required placeholder="10-digit mobile number">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-muted text-uppercase">Email (For Receipt)</label>
                        <input type="email" name="contact_email" id="adContactEmail" class="form-control" value="<?php echo htmlspecialchars($prefillEmail); ?>" placeholder="name@example.com">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-muted text-uppercase">Target District / AC / Panchayat *</label>
                        <input type="text" name="target_entity" id="adTargetEntity" class="form-control" required placeholder="e.g. Patna Sahib / Danapur / Bihta">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold text-muted text-uppercase">Campaign Message / Notes</label>
                        <textarea name="notes" id="adNotes" rows="2" class="form-control" placeholder="Banner URL, slogan, or preferred start date..."></textarea>
                    </div>
                    <div class="col-12 d-flex flex-wrap gap-2 pt-2">
                        <button type="button" id="payOnlineBtn" onclick="startRazorpayAdPayment()" class="btn btn-success fw-bold px-4 py-2 rounded-pill shadow-sm">
                            <i class="bi bi-credit-card-fill me-1"></i> Pay Online Now (UPI / Card)
                        </button>
                        <button type="submit" class="btn btn-outline-secondary fw-semibold px-4 py-2 rounded-pill">
                            <i class="bi bi-send me-1"></i> Request Callback &amp; Pay Later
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
        alert('Please enter your Name and a valid 10-digit Mobile Number.');
        return;
    }

    const btn = document.getElementById('payOnlineBtn');
    const origHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Creating Order...';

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
            showAdAlert('warning', '<i class="bi bi-exclamation-triangle-fill me-2"></i>' + (data.message || 'Unable to initiate online payment.'));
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
            prefill: {
                name: clientName,
                email: contactEmail,
                contact: contactPhone
            },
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
                    showAdAlert('success', `<i class="bi bi-check-circle-fill me-2"></i><strong>Payment Successful!</strong> Your campaign <strong>${data.plan_name}</strong> is now <strong>ACTIVE</strong>. Payment ID: <code>${vData.payment_id}</code>`);
                } else {
                    showAdAlert('danger', '<i class="bi bi-x-circle-fill me-2"></i>' + (vData.message || 'Payment verification failed.'));
                }
            }
        };
        const rzp = new Razorpay(options);
        rzp.open();
    } catch (e) {
        btn.disabled = false;
        btn.innerHTML = origHtml;
        showAdAlert('danger', '<i class="bi bi-exclamation-triangle-fill me-2"></i>Network error initiating payment. Please try again.');
    }
}
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
