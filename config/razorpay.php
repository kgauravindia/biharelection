<?php
/**
 * BiharElection - Razorpay Payment Gateway Configuration
 */
if (!defined('RAZORPAY_KEY_ID')) {
    define('RAZORPAY_KEY_ID', getenv('RAZORPAY_KEY_ID') ?: 'rzp_live_RUcX3vW4ZEbY47');
}
if (!defined('RAZORPAY_KEY_SECRET')) {
    define('RAZORPAY_KEY_SECRET', getenv('RAZORPAY_KEY_SECRET') ?: 'HaH57gsIQcvVGK8PLmkdF61o');
}
if (!defined('RAZORPAY_COMPANY_NAME')) {
    define('RAZORPAY_COMPANY_NAME', 'Bihar Election');
}
if (!defined('RAZORPAY_COMPANY_LOGO')) {
    define('RAZORPAY_COMPANY_LOGO', (defined('SITE_URL') ? SITE_URL : 'https://biharelection.com') . '/assets/image/logo.png');
}
if (!defined('RAZORPAY_CURRENCY')) {
    define('RAZORPAY_CURRENCY', 'INR');
}

function getBiharAdPlans(): array {
    return [
        'panchayat_starter' => [
            'name' => 'Panchayat & Gram Kachahari Spotlight',
            'name_hi' => 'पंचायत एवं ग्राम कचहरी स्पॉटलाइट',
            'price' => 999,
            'amount_paise' => 99900,
            'period' => '3 Months',
            'period_hi' => '3 महीने',
            'duration_days' => 90,
            'badge' => 'Grassroots 2026',
            'badge_hi' => 'ग्रामीण 2026',
            'pages' => 'Gram Panchayat, Gram Kachahari, Mukhiya, Sarpanch & Ward Pages',
            'pages_hi' => 'ग्राम पंचायत, ग्राम कचहरी, मुखिया, सरपंच एवं वार्ड पेज',
            'format' => 'Featured Candidate Card + Call/WhatsApp CTA',
            'format_hi' => 'फीचर्ड प्रत्याशी कार्ड + कॉल/व्हाट्सएप बटन',
            'target' => 'Mukhiya, Sarpanch, Ward Member, Panch, Samiti & Zila Parishad',
        ],
        'district_business' => [
            'name' => 'District & Local Business Sponsor',
            'name_hi' => 'जिला एवं स्थानीय व्यवसाय प्रायोजक',
            'price' => 2499,
            'amount_paise' => 249900,
            'period' => '1 Year',
            'period_hi' => '1 वर्ष',
            'duration_days' => 365,
            'badge' => 'Local Reach',
            'badge_hi' => 'स्थानीय व्यवसाय',
            'pages' => '38 District Hubs, 534 Block Hubs, Village & Town Pages',
            'pages_hi' => '38 जिला हब, 534 प्रखंड हब, गांव एवं शहर पेज',
            'format' => 'Sponsored Directory Banner + Website/WhatsApp Link',
            'format_hi' => 'प्रायोजित निर्देशिका बैनर + वेबसाइट/व्हाट्सएप लिंक',
            'target' => 'Coaching, Hospitals, Advocates, Real Estate & Print Vendors',
        ],
        'vip_candidate' => [
            'name' => 'VIP Candidate Spotlight (MP / MLA / MLC)',
            'name_hi' => 'VIP प्रत्याशी (सांसद / विधायक / MLC) स्पॉटलाइट',
            'price' => 14999,
            'amount_paise' => 1499900,
            'period' => '3 Months',
            'period_hi' => '3 महीने',
            'duration_days' => 90,
            'badge' => 'Most Popular',
            'badge_hi' => 'लोकप्रिय',
            'pages' => '243 Vidhan Sabha, 40 Lok Sabha, 16 Rajya Sabha & 75 MLC Pages',
            'pages_hi' => '243 विधानसभा, 40 लोक सभा, 16 राज्य सभा एवं 75 MLC पेज',
            'format' => 'Top Pinned VIP Profile + Verified Badge + Manifesto',
            'format_hi' => 'शीर्ष पिन VIP प्रोफाइल + वेरीफाइड बैज + घोषणापत्र',
            'target' => 'MLA, MLC, MP & 2026 Assembly/Council Aspirants',
        ],
        'statewide_banner' => [
            'name' => 'Statewide Header / Homepage Banner',
            'name_hi' => 'राज्यव्यापी हेडर / होमपेज बैनर',
            'price' => 15000,
            'amount_paise' => 1500000,
            'period' => '1 Month',
            'period_hi' => '1 महीना',
            'duration_days' => 30,
            'badge' => 'Maximum Reach',
            'badge_hi' => 'अधिकतम पहुँच',
            'pages' => 'English & Hindi Homepages + All 1,500+ Platform Pages',
            'pages_hi' => 'अंग्रेज़ी व हिंदी होमपेज + सभी 1,500+ प्लेटफॉर्म पेज',
            'format' => 'Global Leaderboard Banner (Desktop + Mobile)',
            'format_hi' => 'ग्लोबल लीडरबोर्ड बैनर (डेस्कटॉप + मोबाइल)',
            'target' => 'Statewide Campaigns, Media Houses & Major Brands',
        ],
    ];
}
