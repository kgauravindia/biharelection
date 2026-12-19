<?php
/**
 * Bihar Election - Global Header Component (Bootstrap 5.3)
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth_helper.php';

$pageTitle = $pageTitle ?? 'Bihar Election 2026: 243 Assembly Data, 38 Districts & Panchayat Hub';
$pageDescription = $pageDescription ?? 'Bihar\'s comprehensive non-government election data platform covering 243 Assembly Constituencies, 38 Districts, and 2026 Panchayat Delimitation.';
$pageKeywords = $pageKeywords ?? 'Bihar Election 2026, 243 Bihar Assembly Constituencies, Patna Vidhan Sabha, Bihar Election Results, Bihar Panchayat 2026, Bihar MLA list, Bihar Political Hub';
$pageCanonical = $pageCanonical ?? SITE_URL;
$pageImage = $pageImage ?? ($pageOgImage ?? ($ogImage ?? ($thumbnail ?? '')));
$activeNav = $activeNav ?? 'home';
?>
<!DOCTYPE html>
<html lang="en" prefix="og: http://ogp.me/ns#">
<head>
    <!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-Z71DH969QS"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'G-Z71DH969QS');
</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <meta name="theme-color" content="#0b192c">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <?php renderSeoMeta($pageTitle, $pageDescription, $pageKeywords, $pageCanonical, $pageImage); ?>
    <?php echo getSiteHreflangTags(getSiteCanonicalUrl($pageCanonical ?? null)); ?>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?php echo SITE_URL; ?>/assets/image/logo.png">

    <!-- Preconnect for Google Web Fonts (Eliminates CLS / FOUT) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Noto+Sans+Devanagari:wght@400;500;600;700;800&family=Outfit:wght@400;500;600;700;800;900&display=swap">
    
    <!-- Bootstrap 5.3 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom Theme Styling -->
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css?v=<?php echo defined('APP_VERSION') ? APP_VERSION : '3.2'; ?>">
    
    <?php if (defined('GOOGLE_ADS_ENABLED') && GOOGLE_ADS_ENABLED && defined('GOOGLE_ADSENSE_CLIENT') && GOOGLE_ADSENSE_CLIENT !== 'ca-pub-XXXXXXXXXXXXXXXX'): ?>
    <!-- Google AdSense Official Script -->
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=<?php echo htmlspecialchars(GOOGLE_ADSENSE_CLIENT); ?>" crossorigin="anonymous"></script>
    <?php endif; ?>
    
    <!-- Global Schema.org JSON-LD Structured Data -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "WebSite",
      "name": "<?php echo SITE_NAME; ?>",
      "url": "<?php echo SITE_URL; ?>/",
      "potentialAction": {
        "@type": "SearchAction",
        "target": "<?php echo SITE_URL; ?>/vidhan-sabha?q={search_term_string}",
        "query-input": "required name=search_term_string"
      },
      "description": "Bihar's Premier Non-Government Election Data & Political Intelligence Platform covering Panchayat to Parliament."
    }
    </script>
    <!-- Global JS Site URL Definition -->
    <script>
      window.SITE_URL = "<?php echo SITE_URL; ?>";
    </script>
</head>
<body>

    <?php if (!empty($_SESSION['impersonated_by_admin'])): ?>
    <!-- Admin Impersonation Notification Bar -->
    <div class="bg-dark text-white py-1.5 px-3 border-bottom border-warning border-3 sticky-top" style="z-index: 1090; font-size: 0.85rem; background: linear-gradient(90deg, #0f172a 0%, #1e293b 100%);">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-warning text-dark fw-bold px-2 py-1"><i class="bi bi-person-badge me-1"></i> Admin Login As</span>
                <span>You are currently viewing portal as <strong><?php echo htmlspecialchars($_SESSION['public_user_name'] ?? 'Citizen'); ?></strong> (+91 <?php echo htmlspecialchars($_SESSION['public_user_mobile'] ?? ''); ?>)</span>
            </div>
            <div class="d-flex gap-2">
                <a href="<?php echo SITE_URL; ?>/admin/citizens.php" class="btn btn-sm btn-outline-light py-0.5 px-2.5 fw-semibold" style="font-size: 0.8rem;">
                    <i class="bi bi-shield-check me-1"></i> Admin CRM
                </a>
                <a href="<?php echo SITE_URL; ?>/logout.php?exit_impersonation=1" class="btn btn-sm btn-warning text-dark py-0.5 px-2.5 fw-bold" style="font-size: 0.8rem;">
                    <i class="bi bi-box-arrow-right me-1"></i> Exit Login As
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Top Daily Broadcast Ticker -->
    <div class="top-ticker py-2">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2 overflow-hidden text-truncate">
                <span class="badge-live">Live 2026</span>
                <span class="text-truncate small">
                    <strong>Bihar Panchayat Election Parisiman 2026:</strong> 
                    <a href="<?php echo getPanchayatUrl(); ?>" class="text-decoration-none text-white fw-bold hover-underline">
                        New Gram Panchayat, Ward &amp; Block Delimitation Updates Across 38 Districts &rarr;
                    </a>
                </span>
            </div>
            <div>
                <a href="<?php echo SITE_URL; ?>/whatsapp" class="small text-decoration-none text-warning fw-semibold">
                    <span>📲 Daily WhatsApp Digest &rarr;</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Main Navigation Bar (Bootstrap 5.3 Responsive Navbar) -->
    <header class="navbar navbar-expand-lg navbar-light bg-white sticky-top border-bottom shadow-sm">
        <div class="container">
            <a href="<?php echo SITE_URL; ?>/" class="brand-logo text-decoration-none me-lg-4 d-flex align-items-center gap-2 text-nowrap">
                <img src="<?php echo SITE_URL; ?>/assets/image/logo.png" alt="Bihar Election Logo" class="brand-logo-img" width="40" height="40">
                <span class="brand-title h5 mb-0 fw-bold text-nowrap" style="font-family: 'Outfit', sans-serif;">Bihar <span style="color: var(--accent-saffron);">Election</span></span>
            </a>

            <!-- Mobile Hamburger Toggle Button -->
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbarNav" aria-controls="mainNavbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Navbar Links -->
            <div class="collapse navbar-collapse mt-3 mt-lg-0" id="mainNavbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-1 gap-lg-1">
                    <!-- Home -->
                    <li class="nav-item">
                        <a href="<?php echo SITE_URL; ?>/" class="nav-link px-2 px-lg-3 fw-semibold <?php echo $activeNav === 'home' ? 'active text-warning' : ''; ?>">Home</a>
                    </li>

                    <!-- District & Block Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle px-2 px-lg-3 fw-semibold <?php echo in_array($activeNav, ['districts', 'district', 'blocks', 'block', 'census', 'caste', 'village', 'town']) ? 'active text-warning' : ''; ?>" href="#" id="districtBlockDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            District &amp; Block
                        </a>
                        <ul class="dropdown-menu shadow-sm border-0 mt-2" aria-labelledby="districtBlockDropdown">
                            <li><h6 class="dropdown-header text-uppercase small fw-bold">Administrative &amp; Census</h6></li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo SITE_URL; ?>/district">
                                    <span>🏢</span>
                                    <div>
                                        <div class="fw-bold">All 38 Districts Hub</div>
                                        <small class="text-muted">District profile, HQ &amp; demographics</small>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo getBlockUrl(); ?>">
                                    <span>📍</span>
                                    <div>
                                        <div class="fw-bold text-primary">534 CD Blocks Directory</div>
                                        <small class="text-muted">Sub-districts &amp; Block Administration</small>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo getVillageUrl(); ?>">
                                    <span>🏡</span>
                                    <div>
                                        <div class="fw-bold text-success">44,874 Villages Directory</div>
                                        <small class="text-muted">Census 2011 Rural Profiles &amp; Demographics</small>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo getTownUrl(); ?>">
                                    <span>🏙️</span>
                                    <div>
                                        <div class="fw-bold text-info">198 Towns &amp; Slums Directory</div>
                                        <small class="text-muted">Urban Census 2011 &amp; Slum Profiles</small>
                                    </div>
                                </a>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo getCensusUrl(); ?>">
                                    <span>📊</span>
                                    <div>
                                        <div class="fw-bold text-primary">Census 2011 &amp; Demographics</div>
                                        <small class="text-muted">38 Districts &amp; 534 Blocks Census Hub</small>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo getCasteSurveyUrl(); ?>">
                                    <span>📋</span>
                                    <div>
                                        <div class="fw-bold text-warning">2022 Caste Survey &amp; Codes</div>
                                        <small class="text-muted">215+ Official Caste Codes Directory</small>
                                    </div>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- MLA (Vidhan Sabha) Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle px-2 px-lg-3 fw-semibold <?php echo in_array($activeNav, ['assembly', 'mla']) ? 'active text-warning' : ''; ?>" href="#" id="mlaDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            MLA
                        </a>
                        <ul class="dropdown-menu shadow-sm border-0 mt-2" aria-labelledby="mlaDropdown">
                            <li><h6 class="dropdown-header text-uppercase small fw-bold">Vidhan Sabha (विधान सभा)</h6></li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo SITE_URL; ?>/mla">
                                    <span>🗳️</span>
                                    <div>
                                        <div class="fw-bold">243 Assembly Constituencies</div>
                                        <small class="text-muted">Current MLAs, polling data &amp; results</small>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo SITE_URL; ?>/representatives?tab=mla2015">
                                    <span>📜</span>
                                    <div>
                                        <div class="fw-bold">Historical 2015–2020 MLAs</div>
                                        <small class="text-muted">All 243 Ex-MLAs &amp; contact roster</small>
                                    </div>
                                </a>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo getBiharActsUrl(); ?>">
                                    <span>⚖️</span>
                                    <div>
                                        <div class="fw-bold text-success">Bihar Acts (1937–2026)</div>
                                        <small class="text-muted">1,723+ Enacted Vidhan Sabha Laws</small>
                                    </div>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- MP & MLC (Parliament & Council) Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle px-2 px-lg-3 fw-semibold <?php echo in_array($activeNav, ['representatives', 'mp', 'mlc']) ? 'active text-warning' : ''; ?>" href="#" id="repDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            MP &amp; MLC
                        </a>
                        <ul class="dropdown-menu shadow-sm border-0 mt-2" aria-labelledby="repDropdown">
                            <li><h6 class="dropdown-header text-uppercase small fw-bold">Parliament &amp; State Council</h6></li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo getMpUrl(); ?>">
                                    <span>🏛️</span>
                                    <div>
                                        <div class="fw-bold">40 Lok Sabha MPs</div>
                                        <small class="text-muted">Parliamentary constituency MPs</small>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo SITE_URL; ?>/rajya-sabha">
                                    <span>👑</span>
                                    <div>
                                        <div class="fw-bold">16 Rajya Sabha MPs</div>
                                        <small class="text-muted">Upper house members from Bihar</small>
                                    </div>
                                </a>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo getMlcUrl(); ?>">
                                    <span>📜</span>
                                    <div>
                                        <div class="fw-bold">75 Vidhan Parishad MLCs</div>
                                        <small class="text-muted">Legislative Council members</small>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo getVidhanParishadElectionUrl(); ?>">
                                    <span>🗳️</span>
                                    <div>
                                        <div class="fw-bold text-danger">Vidhan Parishad Election 2026 <span class="badge bg-danger text-white ms-1" style="font-size: 10px;">LIVE</span></div>
                                        <small class="text-muted">4 Graduates &amp; 4 Teachers Seats Gazette &amp; Schedule</small>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo SITE_URL; ?>/teachers-constituency">
                                    <span>📚</span>
                                    <div>
                                        <div class="fw-bold text-success">Teachers' Constituencies (Form 19)</div>
                                        <small class="text-muted">Saran, Patna, Tirhut, Darbhanga Booths &amp; Rolls</small>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo SITE_URL; ?>/graduates-constituency">
                                    <span>🎓</span>
                                    <div>
                                        <div class="fw-bold text-primary">Graduates' Constituencies (Form 18)</div>
                                        <small class="text-muted">Patna, Tirhut, Darbhanga, Kosi Booths &amp; Rolls</small>
                                    </div>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- Panchayat (3-Tier Local Bodies) Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle px-2 px-lg-3 fw-semibold <?php echo in_array($activeNav, ['panchayat', 'mukhiya', 'sarpanch', 'gram-kachahari', 'zila-parishad', 'samiti', 'panchayat-samiti']) ? 'active text-warning' : ''; ?>" href="#" id="panchayatDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Panchayat
                        </a>
                        <ul class="dropdown-menu shadow-sm border-0 mt-2" aria-labelledby="panchayatDropdown">
                            <li><h6 class="dropdown-header text-uppercase small fw-bold">Panchayati Raj (3 Tiers)</h6></li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo getZilaParishadUrl(); ?>">
                                    <span>🏛️</span>
                                    <div>
                                        <div class="fw-bold text-dark">District: Zila Parishad Boards</div>
                                        <small class="text-muted">38 District Boards &amp; 1,099+ Wards</small>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo getPanchayatSamitiUrl(); ?>">
                                    <span>🌾</span>
                                    <div>
                                        <div class="fw-bold text-primary">Block: Panchayat Samiti &amp; Pramukh</div>
                                        <small class="text-muted">389 Blocks &amp; Samiti Leadership</small>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo SITE_URL; ?>/panchayat-samiti-members">
                                    <span>👥</span>
                                    <div>
                                        <div class="fw-bold text-success">Panchayat Samiti Members (2021–2026)</div>
                                        <small class="text-muted">8,752 Elected Members Across 534 Blocks</small>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo SITE_URL; ?>/mukhiya">
                                    <span>👑</span>
                                    <div>
                                        <div class="fw-bold text-warning">Gram Mukhiyas Directory (7,346+)</div>
                                        <small class="text-muted">Elected Mukhiyas, Contact &amp; Panchayat Roster</small>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo SITE_URL; ?>/gram-kachahari">
                                    <span>⚖️</span>
                                    <div>
                                        <div class="fw-bold text-danger">Gram Kachahari (Sarpanch &amp; Panch)</div>
                                        <small class="text-muted">Village Courts, 6,617+ Sarpanchs &amp; 96,938+ Panchs</small>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo getPanchayatUrl(); ?>">
                                    <span>🏡</span>
                                    <div>
                                        <div class="fw-bold text-success">Village: Gram Panchayats</div>
                                        <small class="text-muted">8,400+ Gram Panchayats (Mukhiya &amp; Sarpanch)</small>
                                    </div>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- Blog -->
                    <li class="nav-item">
                        <a href="<?php echo getBlogUrl(); ?>" class="nav-link px-2 px-lg-3 fw-semibold <?php echo $activeNav === 'blog' ? 'active text-warning' : ''; ?>">Blog</a>
                    </li>


                    <?php if (isUserLoggedIn()): 
                        $currUser = getCurrentUser();
                    ?>
                    <!-- Logged In User Dropdown -->
                    <li class="nav-item dropdown ms-lg-2 mt-2 mt-lg-0">
                        <a class="btn btn-outline-dark rounded-pill px-3 py-2 fw-bold dropdown-toggle d-inline-flex align-items-center gap-1 shadow-sm w-100 justify-content-center" href="#" id="userAccountDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" style="border-color: #0b192c;">
                            <i class="bi bi-person-circle text-primary"></i> 
                            <span class="text-truncate" style="max-width: 110px;"><?php echo htmlspecialchars($currUser['name'] ?? 'Citizen'); ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2" aria-labelledby="userAccountDropdown">
                            <li class="px-3 py-2 border-bottom">
                                <div class="fw-bold text-dark text-truncate"><?php echo htmlspecialchars($currUser['name'] ?? 'Citizen'); ?></div>
                                <div class="small text-muted">+91 <?php echo htmlspecialchars(maskMobileNumber($currUser['mobile'] ?? '')); ?></div>
                                <span class="badge bg-warning text-dark small text-uppercase mt-1"><?php echo htmlspecialchars($currUser['role'] ?? 'VOTER'); ?></span>
                            </li>
                            <li><a class="dropdown-item py-2" href="<?php echo SITE_URL; ?>/dashboard"><i class="bi bi-speedometer2 me-2 text-primary"></i> My Dashboard</a></li>
                            <li><a class="dropdown-item py-2" href="<?php echo SITE_URL; ?>/dashboard"><i class="bi bi-person-gear me-2 text-secondary"></i> Profile Settings</a></li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li><a class="dropdown-item py-2 text-danger fw-semibold" href="<?php echo SITE_URL; ?>/logout"><i class="bi bi-box-arrow-right me-2"></i> Sign Out</a></li>
                        </ul>
                    </li>
                    <?php else: ?>
                    <!-- Public Citizen Login Button -->
                    <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                        <a href="<?php echo SITE_URL; ?>/login" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-2 fw-bold d-inline-flex align-items-center gap-1 shadow-sm w-100 justify-content-center">
                            <i class="bi bi-person-circle"></i> Citizen Login
                        </a>
                    </li>
                    <?php endif; ?>

                    <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                        <a href="<?php echo WHATSAPP_CHANNEL_URL; ?>" target="_blank" class="btn btn-success rounded-pill px-3 py-2 fw-bold d-inline-flex align-items-center gap-1 shadow-sm w-100 justify-content-center">
                            <i class="bi bi-whatsapp"></i> WhatsApp
                        </a>
                    </li>

                    <?php
                    if (!isset($langSwitchUrl)) {
                        $currentScript = basename($_SERVER['PHP_SELF'] ?? 'index.php');
                        $queryString = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
                        $cleanScript = str_replace('.php', '', $currentScript);
                        $langSwitchUrl = SITE_URL . '/hindi/' . ($cleanScript === 'index' ? '' : $cleanScript) . $queryString;
                    }
                    ?>
                    <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                        <a href="<?php echo htmlspecialchars($langSwitchUrl); ?>" class="btn btn-outline-warning text-dark border-warning rounded-pill px-3 py-2 fw-bold d-inline-flex align-items-center gap-1 shadow-sm w-100 justify-content-center bg-warning bg-opacity-10" title="हिंदी में देखें">
                            <i class="bi bi-translate text-primary"></i> <span>हिंदी</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </header>
<?php
require_once __DIR__ . '/includes/ad_helper.php';
renderSponsoredBanner(false);
?>
