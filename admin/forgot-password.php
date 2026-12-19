<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../includes/sms_helper.php';

$error = '';
$success = '';
$step = $_GET['step'] ?? 'request';
$maskedMobile = '';
$resetUserId = (int)($_SESSION['admin_reset_uid'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $conn = getAdminDB();

    if ($action === 'request_reset') {
        $identifier = trim((string)($_POST['identifier'] ?? ''));
        if ($identifier === '') {
            $error = "Please enter your admin username, email, or registered mobile number.";
        } elseif (!$conn) {
            $error = "Database connection unavailable.";
        } else {
            $digits = preg_replace('/[^0-9]/', '', $identifier);
            $last10 = strlen($digits) >= 10 ? substr($digits, -10) : '';
            $userFound = null;

            if ($last10 !== '') {
                $likeMobile = '%' . $last10;
                $stmt = $conn->prepare("SELECT * FROM `admin_users` WHERE (`username` = ? OR `email` = ? OR `mobile` LIKE ?) AND (`status` = 'ACTIVE' OR `status` IS NULL OR `status` = '') LIMIT 1");
                if ($stmt) {
                    $stmt->bind_param("sss", $identifier, $identifier, $likeMobile);
                }
            } else {
                $stmt = $conn->prepare("SELECT * FROM `admin_users` WHERE (`username` = ? OR `email` = ?) AND (`status` = 'ACTIVE' OR `status` IS NULL OR `status` = '') LIMIT 1");
                if ($stmt) {
                    $stmt->bind_param("ss", $identifier, $identifier);
                }
            }

            if (!empty($stmt)) {
                $stmt->execute();
                $res = $stmt->get_result();
                if ($res && $res->num_rows === 1) {
                    $userFound = $res->fetch_assoc();
                }
            }

            if (!$userFound) {
                $error = "No active administrator account found matching those details.";
            } else {
                $rawMobile = preg_replace('/[^0-9]/', '', (string)($userFound['mobile'] ?? ''));
                $mobile10 = strlen($rawMobile) >= 10 ? substr($rawMobile, -10) : '';
                if ($mobile10 === '') {
                    $error = "No recovery mobile number is registered on this admin account. Please add a mobile number in admin_users or Account Security.";
                } else {
                    $otp = (string)random_int(100000, 999999);
                    $otpHash = password_hash($otp, PASSWORD_DEFAULT);
                    $uid = (int)$userFound['id'];
                    $upd = $conn->prepare("UPDATE `admin_users` SET `reset_otp` = ?, `reset_otp_expiry` = DATE_ADD(NOW(), INTERVAL 10 MINUTE) WHERE `id` = ?");
                    if ($upd) {
                        $upd->bind_param("si", $otpHash, $uid);
                        $upd->execute();
                    }

                    $adminName = !empty($userFound['name']) ? $userFound['name'] : $userFound['username'];
                    $smsRes = sendOTP($mobile10, $adminName, $otp);

                    if (!empty($smsRes['status']) || !empty($smsRes['response'])) {
                        $_SESSION['admin_reset_uid'] = $uid;
                        $resetUserId = $uid;
                        $maskedMobile = '******' . substr($mobile10, -4);
                        $success = "A 6-digit verification OTP has been sent via SMS to {$maskedMobile} (valid for 10 minutes).";
                        $step = 'verify';
                    } else {
                        $error = "Failed to dispatch SMS OTP. Please verify SMS gateway settings.";
                    }
                }
            }
        }
    } elseif ($action === 'verify_reset') {
        $step = 'verify';
        $otpInput = trim((string)($_POST['otp'] ?? ''));
        $newPwd = (string)($_POST['new_password'] ?? '');
        $confirmPwd = (string)($_POST['confirm_password'] ?? '');
        $resetUserId = (int)($_SESSION['admin_reset_uid'] ?? ($_POST['reset_uid'] ?? 0));

        if ($resetUserId <= 0 || !$conn) {
            $error = "Reset session expired. Please request a new SMS OTP.";
            $step = 'request';
        } elseif ($otpInput === '' || $newPwd === '' || $confirmPwd === '') {
            $error = "Please enter the SMS OTP and both password fields.";
        } elseif ($newPwd !== $confirmPwd) {
            $error = "New password and confirmation do not match.";
        } elseif (strlen($newPwd) < 6) {
            $error = "New password must be at least 6 characters long.";
        } else {
            $stmt = $conn->prepare("SELECT `id`, `reset_otp`, `reset_otp_expiry` FROM `admin_users` WHERE `id` = ? AND (`status` = 'ACTIVE' OR `status` IS NULL OR `status` = '') LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("i", $resetUserId);
                $stmt->execute();
                $res = $stmt->get_result();
                $u = ($res && $res->num_rows === 1) ? $res->fetch_assoc() : null;

                if (!$u || empty($u['reset_otp']) || empty($u['reset_otp_expiry'])) {
                    $error = "No active OTP request found. Please request a new SMS OTP.";
                    $step = 'request';
                } elseif (strtotime($u['reset_otp_expiry']) < time()) {
                    $error = "This SMS OTP has expired. Please request a new one.";
                    $step = 'request';
                } elseif (!password_verify($otpInput, $u['reset_otp'])) {
                    $error = "Invalid SMS OTP. Please check your phone and try again.";
                } else {
                    $newHash = password_hash($newPwd, PASSWORD_DEFAULT);
                    $upd = $conn->prepare("UPDATE `admin_users` SET `password` = ?, `reset_otp` = NULL, `reset_otp_expiry` = NULL WHERE `id` = ?");
                    if ($upd) {
                        $upd->bind_param("si", $newHash, $resetUserId);
                        if ($upd->execute()) {
                            unset($_SESSION['admin_reset_uid']);
                            $success = "Your admin password has been reset successfully. You can now sign in.";
                            $step = 'done';
                        } else {
                            $error = "Database error while updating password.";
                        }
                    }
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
    <title>Forgot Password — Admin Portal | Bihar Election</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="admin.css">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #0f172a 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .login-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 1.5rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
            max-width: 440px;
            width: 100%;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .login-header {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            padding: 2.25rem 2rem 2rem;
            color: white;
            text-align: center;
            position: relative;
        }
        .login-body {
            padding: 2.25rem 2rem;
        }
        .form-control {
            border-radius: 0.75rem;
            padding: 0.75rem 1rem;
            border-color: #cbd5e1;
            font-size: 0.95rem;
        }
        .btn-reset {
            background: linear-gradient(135deg, #d31027 0%, #b10a1e 100%);
            border: none;
            color: white;
            border-radius: 0.75rem;
            padding: 0.85rem;
            font-weight: 600;
            font-size: 1rem;
            width: 100%;
            transition: all 0.3s;
        }
        .btn-reset:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(211, 16, 39, 0.35);
            color: white;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="login-header">
        <img src="../assets/image/logo.png" alt="Bihar Election" height="50" class="bg-white p-2 rounded-3 shadow-sm mb-2">
        <h3 class="fw-bold mb-1" style="font-family: 'Outfit', sans-serif;">Reset Password</h3>
        <p class="mb-0 text-white-50 small">Admin Account Recovery</p>
    </div>
    
    <div class="login-body">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger d-flex align-items-center mb-4 rounded-3" role="alert">
                <i class="fas fa-circle-exclamation me-2"></i>
                <div class="small fw-semibold"><?php echo htmlspecialchars($error); ?></div>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success d-flex align-items-center mb-4 rounded-3" role="alert">
                <i class="fas fa-circle-check me-2"></i>
                <div class="small fw-semibold"><?php echo htmlspecialchars($success); ?></div>
            </div>
        <?php endif; ?>

        <?php if ($step === 'done'): ?>
            <div class="text-center py-3">
                <a href="login.php" class="btn btn-primary rounded-3 w-100 fw-bold py-2">
                    <i class="fas fa-arrow-left me-1"></i> Sign In to Admin Panel
                </a>
            </div>
        <?php elseif ($step === 'verify'): ?>
            <form method="POST" action="forgot-password.php">
                <input type="hidden" name="action" value="verify_reset">
                <input type="hidden" name="reset_uid" value="<?php echo (int)$resetUserId; ?>">

                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted text-uppercase">6-Digit SMS OTP</label>
                    <input type="text" name="otp" class="form-control" maxlength="6" pattern="[0-9]{6}" placeholder="Enter 6-digit OTP" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted text-uppercase">New Password</label>
                    <input type="password" name="new_password" class="form-control" minlength="6" placeholder="Minimum 6 characters" required>
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-bold text-muted text-uppercase">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" minlength="6" placeholder="Repeat new password" required>
                </div>

                <button type="submit" class="btn btn-reset mb-3">
                    <i class="fas fa-key me-2"></i> Verify OTP &amp; Reset Password
                </button>
            </form>
            <div class="text-center mt-2">
                <a href="forgot-password.php" class="text-decoration-none small text-muted">
                    <i class="fas fa-redo me-1"></i> Request New OTP
                </a>
            </div>
        <?php else: ?>
            <form method="POST" action="forgot-password.php">
                <input type="hidden" name="action" value="request_reset">
                
                <div class="mb-4">
                    <label class="form-label small fw-bold text-muted text-uppercase">Admin Username, Email, or Mobile</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-mobile-screen-button text-muted"></i></span>
                        <input type="text" name="identifier" class="form-control border-start-0" placeholder="admin, email, or 10-digit mobile" required autofocus>
                    </div>
                    <div class="form-text small text-muted">A 6-digit OTP will be sent via SMS to the registered admin mobile number.</div>
                </div>

                <button type="submit" class="btn btn-reset mb-3">
                    <i class="fas fa-sms me-2"></i> Send SMS OTP
                </button>
            </form>

            <div class="text-center mt-3 pt-3 border-top d-flex justify-content-between align-items-center">
                <a href="login.php" class="text-decoration-none small text-muted">
                    <i class="fas fa-arrow-left me-1"></i> Sign In
                </a>
                <a href="../forgot-password.php" class="text-decoration-none small text-primary">
                    Citizen Reset &rarr;
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
