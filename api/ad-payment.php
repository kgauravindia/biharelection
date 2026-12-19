<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../config/razorpay.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pdo = Database::getConnection();
if (!$pdo) {
    echo json_encode(['success' => false, 'message' => 'Database connection unavailable.']);
    exit;
}

// Ensure ad_payment_logs table exists
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `ad_payment_logs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT DEFAULT NULL,
        `ad_id` INT DEFAULT NULL,
        `plan_key` VARCHAR(60) NOT NULL,
        `plan_name` VARCHAR(150) NOT NULL,
        `client_name` VARCHAR(150) NOT NULL,
        `contact_phone` VARCHAR(30) NOT NULL,
        `contact_email` VARCHAR(150) DEFAULT NULL,
        `target_entity` VARCHAR(255) DEFAULT NULL,
        `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        `currency` VARCHAR(10) NOT NULL DEFAULT 'INR',
        `razorpay_order_id` VARCHAR(100) DEFAULT NULL,
        `razorpay_payment_id` VARCHAR(100) DEFAULT NULL,
        `razorpay_signature` VARCHAR(255) DEFAULT NULL,
        `status` VARCHAR(30) NOT NULL DEFAULT 'created',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_rzp_order` (`razorpay_order_id`),
        INDEX `idx_ad_id` (`ad_id`),
        INDEX `idx_phone` (`contact_phone`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Throwable $e) {
    error_log("ad_payment_logs create error: " . $e->getMessage());
}

$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true) ?: $_POST;
$action = $input['action'] ?? '';
$plans = getBiharAdPlans();
$userId = !empty($_SESSION['public_user_id']) ? (int)$_SESSION['public_user_id'] : null;

// 1. Create Razorpay Order
if ($action === 'create_order') {
    $planKey = trim((string)($input['plan_key'] ?? ''));
    $clientName = trim((string)($input['client_name'] ?? ''));
    $contactPhone = preg_replace('/[^0-9+]/', '', (string)($input['contact_phone'] ?? ''));
    $contactEmail = trim((string)($input['contact_email'] ?? ''));
    $targetEntity = trim((string)($input['target_entity'] ?? ''));
    $notes = trim((string)($input['notes'] ?? ''));

    if (!isset($plans[$planKey])) {
        echo json_encode(['success' => false, 'message' => 'Invalid advertisement plan selected.']);
        exit;
    }
    if ($clientName === '' || strlen(preg_replace('/[^0-9]/', '', $contactPhone)) < 10) {
        echo json_encode(['success' => false, 'message' => 'Please enter your Name and a valid 10-digit Mobile Number.']);
        exit;
    }

    $plan = $plans[$planKey];
    $targetCombined = $targetEntity !== '' ? $targetEntity : 'Bihar Statewide';
    if ($notes !== '') {
        $targetCombined .= ' | ' . mb_substr($notes, 0, 120);
    }
    $startDate = date('Y-m-d');
    $endDate = date('Y-m-d', strtotime('+' . (int)$plan['duration_days'] . ' days'));
    $productType = $plan['name'] . ' (' . $plan['period'] . ')';

    // Insert initial PENDING ad row
    $adId = null;
    try {
        $stmtAd = $pdo->prepare("INSERT INTO `advertisements` (`product_type`, `client_name`, `contact_phone`, `contact_email`, `target_entity`, `amount`, `banner_url`, `status`, `start_date`, `end_date`) VALUES (?, ?, ?, ?, ?, ?, '', 'PENDING', ?, ?)");
        $stmtAd->execute([$productType, $clientName, $contactPhone, $contactEmail, $targetCombined, (float)$plan['price'], $startDate, $endDate]);
        $adId = (int)$pdo->lastInsertId();
    } catch (Throwable $e) {
        error_log("Create ad row error: " . $e->getMessage());
    }

    $orderData = [
        'receipt' => 'be_ad_' . ($adId ?: time()) . '_' . time(),
        'amount' => (int)$plan['amount_paise'],
        'currency' => RAZORPAY_CURRENCY,
        'notes' => [
            'ad_id' => (string)$adId,
            'plan_key' => $planKey,
            'client_name' => $clientName,
            'contact_phone' => $contactPhone,
            'target_entity' => $targetEntity,
        ],
    ];

    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
    curl_setopt($ch, CURLOPT_USERPWD, RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($orderData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $response = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($httpCode === 200 && $response) {
        $order = json_decode($response, true);
        $orderId = $order['id'] ?? '';
        if ($orderId !== '') {
            $stmtLog = $pdo->prepare("INSERT INTO `ad_payment_logs` (`user_id`, `ad_id`, `plan_key`, `plan_name`, `client_name`, `contact_phone`, `contact_email`, `target_entity`, `amount`, `currency`, `razorpay_order_id`, `status`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'created')");
            $stmtLog->execute([$userId, $adId, $planKey, $plan['name'], $clientName, $contactPhone, $contactEmail, $targetCombined, (float)$plan['price'], RAZORPAY_CURRENCY, $orderId]);

            echo json_encode([
                'success' => true,
                'key_id' => RAZORPAY_KEY_ID,
                'order_id' => $orderId,
                'ad_id' => $adId,
                'amount' => (int)$plan['amount_paise'],
                'currency' => RAZORPAY_CURRENCY,
                'company_name' => RAZORPAY_COMPANY_NAME,
                'company_logo' => RAZORPAY_COMPANY_LOGO,
                'plan_name' => $plan['name'],
                'description' => $plan['name'] . ' (' . $plan['period'] . ')',
            ]);
            exit;
        }
    }

    error_log("Razorpay order creation failed: HTTP $httpCode | $curlErr | $response");
    echo json_encode([
        'success' => false,
        'message' => 'Could not initiate online payment gateway. Your campaign request was saved as Pending — our team will contact you.'
    ]);
    exit;
}

// 2. Verify Razorpay Payment Signature
if ($action === 'verify_payment') {
    $paymentId = trim((string)($input['razorpay_payment_id'] ?? ''));
    $orderId   = trim((string)($input['razorpay_order_id'] ?? ''));
    $signature = trim((string)($input['razorpay_signature'] ?? ''));
    $adId      = (int)($input['ad_id'] ?? 0);

    if ($paymentId === '' || $orderId === '' || $signature === '') {
        echo json_encode(['success' => false, 'message' => 'Missing payment verification details.']);
        exit;
    }

    $expectedSig = hash_hmac('sha256', $orderId . '|' . $paymentId, RAZORPAY_KEY_SECRET);
    if (!hash_equals($expectedSig, $signature)) {
        $pdo->prepare("UPDATE `ad_payment_logs` SET `status` = 'failed', `razorpay_payment_id` = ? WHERE `razorpay_order_id` = ?")->execute([$paymentId, $orderId]);
        echo json_encode(['success' => false, 'message' => 'Payment signature verification failed.']);
        exit;
    }

    $pdo->prepare("UPDATE `ad_payment_logs` SET `status` = 'paid', `razorpay_payment_id` = ?, `razorpay_signature` = ? WHERE `razorpay_order_id` = ?")->execute([$paymentId, $signature, $orderId]);
    if ($adId > 0) {
        $pdo->prepare("UPDATE `advertisements` SET `status` = 'ACTIVE' WHERE `id` = ?")->execute([$adId]);
    }

    echo json_encode([
        'success' => true,
        'payment_id' => $paymentId,
        'order_id' => $orderId,
        'ad_id' => $adId,
        'message' => 'Payment verified and advertisement campaign activated!'
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action.']);
