<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

// --- PHPMailer ko yahaan globally include karein ---
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';
require_once __DIR__ . '/PHPMailer/Exception.php';
// --- Includes End ---

// --- Global Settings ---
$GLOBALS['settings'] = [];
try {
    $stmt = $db->query("SELECT setting_key, setting_value FROM settings");
    while ($row = $stmt->fetch()) {
        $GLOBALS['settings'][$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {
    // Settings table might not exist during install
}

// --- NAYA FUNCTION: Email bhejne ka Markazi (Central) Function ---
/**
 * Website se email bhejta hai (SMTP settings ka istemaal karke)
 *
 * @param string $to_email - Jisko email bhej rahe hain
 * @param string $to_name - Uska naam
 * @param string $subject - Email ka subject
 * @param string $body - Email ka HTML message
 * @return array ['success' => true/false, 'message' => '...']
 */
function sendEmail($to_email, $to_name, $subject, $body) {
    global $settings;
    
    // Check karein ke SMTP settings mojood hain
    // (settings.php [p1] ke mutabik names)
    if (empty($settings['smtp_host']) || empty($settings['smtp_user']) || empty($settings['smtp_pass'])) {
        return ['success' => false, 'message' => 'SMTP settings are not configured in Admin Panel.'];
    }

    $mail = new PHPMailer(true);
    try {
        // Server settings
        // $mail->SMTPDebug = SMTP::DEBUG_SERVER; // Debug ke liye (baad mein comment kar dein)
        $mail->isSMTP();
        $mail->Host       = $settings['smtp_host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $settings['smtp_user'];
        $mail->Password   = $settings['smtp_pass'];
        $mail->SMTPSecure = $settings['smtp_secure'] ?? PHPMailer::ENCRYPTION_STARTTLS; // 'tls' or 'ssl'
        $mail->Port       = (int)$settings['smtp_port'] ?? 587;

        // Recipients
        $mail->setFrom($settings['smtp_from_email'] ?? $settings['smtp_user'], $settings['smtp_from_name'] ?? $settings['site_name']);
        $mail->addAddress($to_email, $to_name);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body);

        $mail->send();
        return ['success' => true, 'message' => 'Email has been sent successfully.'];
    } catch (Exception $e) {
        // Error ko log karein (optional)
        error_log("PHPMailer Error: " . $mail->ErrorInfo);
        return ['success' => false, 'message' => 'Message could not be sent. Mailer Error: ' . $mail->ErrorInfo];
    }
}
// --- NAYA FUNCTION END ---


// --- Security & Input ---
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken($token) {
    if (!empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token)) {
        unset($_SESSION['csrf_token']); // One-time use
        return true;
    }
    return false;
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

// --- Authentication ---
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return (isLoggedIn() && isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1);
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect(SITE_URL . '/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    }
}

function requireAdmin() {
    if (!isAdmin()) {
        // *** YEH HAI ASAL FIX ***
        // Yeh /login.php par redirect karta hai (jo sahi hai)
        // /admin/login.php par nahi (jo ghalat hai)
        redirect(SITE_URL . '/login.php?error=auth');
    }
}

// --- Formatting ---
function formatCurrency($amount, $symbol = null) {
    global $settings;
    $symbol = $symbol ?? $settings['currency_symbol'] ?? 'PKR';
    return $symbol . ' ' . number_format($amount, 2);
}

function formatDate($timestamp) {
    return date('d M, Y h:i A', strtotime($timestamp));
}

function generateCode($prefix = 'SH-') {
    return $prefix . strtoupper(bin2hex(random_bytes(4)));
}

// --- User & Wallet ---
function getUserBalance($user_id) {
    global $db;
    $stmt = $db->prepare("SELECT balance FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    return $user ? (float)$user['balance'] : 0.0;
}

// --- WhatsApp ---
function generateWhatsAppLink($order_data, $product_name) {
    global $settings;
    $admin_phone = $settings['whatsapp_number'] ?? '';
    
    $message = "🎉 *Order Receipt - SubHub* 🎉\n\n";
    $message .= "Order ID: *#" . $order_data['code'] . "*\n";
    $message .= "Service: *" . $product_name . "*\n";
    $message .= "Duration: *" . $order_data['duration_months'] . " Month(s)*\n";
    $message .= "Total Paid: *" . formatCurrency($order_data['total_price']) . "*\n";
    $message .= "Starts: *" . formatDate($order_data['start_at']) . "*\n";
    $message .= "Ends: *" . formatDate($order_data['end_at']) . "*\n\n";
    $message .= "Status: *Active*";

    $encoded_message = urlencode($message);
    return "https://wa.me/{$admin_phone}?text={$encoded_message}";
}

// --- NAYA FUNCTION: SMM Average Time ko format karne ke liye ---
function formatSmmAvgTime($minutesStr) {
    if (empty($minutesStr) || !is_numeric($minutesStr)) {
        return sanitize($minutesStr ?? 'N/A');
    }

    $totalMinutes = (int)$minutesStr;
    if ($totalMinutes == 0) {
        return 'N/A';
    }

    $days = floor($totalMinutes / 1440); // 1 din = 1440 minutes
    $remainingMinutes = $totalMinutes % 1440;
    $hours = floor($remainingMinutes / 60);
    $minutes = $remainingMinutes % 60;

    $result = '';
    if ($days > 0) {
        $result .= $days . 'd ';
    }
    if ($hours > 0) {
        $result .= $hours . 'h ';
    }
    if ($minutes > 0 || ($days == 0 && $hours == 0)) {
        $result .= $minutes . 'm';
    }

    return trim($result);
}
// --- NAYA FUNCTION KHATAM ---
?>