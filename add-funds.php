<?php
// --- YEH POORA LOGIC BLOCK TOP PAR MOVE HO GAYA HAI (Blank Page Fix) ---
require_once __DIR__ . '/../includes/helpers.php'; // Helpers pehle load karein
requireLogin(); // Login check pehle karein
require_once __DIR__ . '/../includes/wallet.class.php';

$wallet = new Wallet($db);
$error = '';
$success = '';

// Auto-Refresh Fix (Part 1)
if (isset($_GET['success']) && $_GET['success'] == 'claimed') {
    $success = 'Payment verified! ' . formatCurrency($_GET['amount']) . ' has been added to your wallet.';
}
if (isset($_GET['success']) && $_GET['success'] == 'manual') {
    $success = 'Deposit submitted for approval! Please wait for admin.';
}

// LOGIC 1: NayaPay Auto-Claim Logic
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'claim_payment') {
    
    $txn_id = sanitize($_POST['nayapay_txn_id']);
    $amount = (float)($_POST['nayapay_amount']);
    $user_id = $_SESSION['user_id'];

    if (empty($txn_id) || $amount <= 0) {
        $error = 'Please enter a valid TXN ID and Amount.';
    } else {
        try {
            $stmt = $db->prepare("SELECT * FROM email_payments WHERE txn_id = ? AND status = 'pending' FOR UPDATE");
            $stmt->execute([$txn_id]);
            $unclaimed_payment = $stmt->fetch();

            if (!$unclaimed_payment) {
                $error = 'Transaction ID not found or already claimed. Please wait 5 minutes if you just paid.';
            } 
            elseif (abs((float)$unclaimed_payment['amount'] - $amount) > 0.01) {
                $error = 'The amount (PKR ' . $amount . ') does not match the transaction amount (PKR ' . $unclaimed_payment['amount'] . ').';
            } else {
                $stmt_method = $db->prepare("SELECT min_amount, max_amount FROM payment_methods WHERE name LIKE ?");
                $stmt_method->execute(['%NayaPay%']);
                $method_limits = $stmt_method->fetch();
                
                if ($method_limits && $method_limits['min_amount'] > 0 && $amount < $method_limits['min_amount']) {
                     $error = 'Minimum deposit is ' . formatCurrency($method_limits['min_amount']);
                } elseif ($method_limits && $method_limits['max_amount'] > 0 && $amount > $method_limits['max_amount']) {
                     $error = 'Maximum deposit is ' . formatCurrency($method_limits['max_amount']);
                } else {
                    $db->beginTransaction();
                    $wallet->addCredit($user_id, $amount, 'payment', $unclaimed_payment['id'], 'NayaPay Claim: ' . $txn_id);
                    $stmt_claim = $db->prepare("UPDATE email_payments SET status = 'claimed', claimed_by_user_id = ?, claimed_at = NOW() WHERE id = ?");
                    $stmt_claim->execute([$user_id, $unclaimed_payment['id']]);
                    $stmt_log = $db->prepare("INSERT INTO payments (user_id, method, amount, txn_id, status, gateway_ref, created_at, approved_at) VALUES (?, 'NayaPay-Auto', ?, ?, 'approved', ?, NOW(), NOW())");
                    $stmt_log->execute([$user_id, $amount, $txn_id, 'email_payment_id:' . $unclaimed_payment['id']]);
                    $db->commit();
                    
                    // Auto-Refresh Fix (Part 2)
                    redirect("add-funds.php?success=claimed&amount=" . $amount);
                }
            }
        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            $error = 'An error occurred: ' . $e->getMessage();
        }
    }
}

// LOGIC 2: Manual Deposit Logic (Screenshot wala)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'manual_deposit') {
    $amount = (float)($_POST['manual_amount'] ?? 0);
    $method = sanitize($_POST['manual_method'] ?? '');
    $txn_id = sanitize($_POST['txn_id'] ?? '');
    $screenshot = $_FILES['screenshot'];

    $stmt_method = $db->prepare("SELECT min_amount, max_amount FROM payment_methods WHERE name = ?");
    $stmt_method->execute([$method]);
    $method_limits = $stmt_method->fetch();

    if ($amount <= 0 || empty($method) || empty($txn_id) || $screenshot['error'] == 4) {
        $error = 'Please fill all manual deposit fields and upload a screenshot.';
    } elseif ($method_limits && $method_limits['min_amount'] > 0 && $amount < $method_limits['min_amount']) {
         $error = 'Minimum deposit for '.$method.' is ' . formatCurrency($method_limits['min_amount']);
    } elseif ($method_limits && $method_limits['max_amount'] > 0 && $amount > $method_limits['max_amount']) {
         $error = 'Maximum deposit for '.$method.' is ' . formatCurrency($method_limits['max_amount']);
    } elseif ($screenshot['size'] > 2 * 1024 * 1024) {
        $error = 'Screenshot file is too large (Max 2MB).';
    } else {
        $upload_dir = __DIR__ . '/../assets/uploads/';
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $file_type = mime_content_type($screenshot['tmp_name']);
        
        if (in_array($file_type, $allowed_types)) {
            $file_ext = pathinfo($screenshot['name'], PATHINFO_EXTENSION);
            $file_name = uniqid('ss_', true) . '.' . $file_ext;
            $upload_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($screenshot['tmp_name'], $upload_path)) {
                try {
                    $stmt = $db->prepare("INSERT INTO payments (user_id, method, amount, txn_id, screenshot_path, status) VALUES (?, ?, ?, ?, ?, 'pending')");
                    $stmt->execute([$_SESSION['user_id'], $method, $amount, $txn_id, $file_name]);
                    
                    // Auto-Refresh Fix (Part 3)
                    redirect("add-funds.php?success=manual");

                } catch (PDOException $e) { $error = 'Database error. ' . $e->getMessage(); }
            } else { $error = 'Failed to upload screenshot. Check folder permissions.'; }
        } else { $error = 'Invalid file type. Only JPG, PNG, GIF, and WEBP are allowed.'; }
    }
}
// --- POORA PHP LOGIC BLOCK YAHAN KHATAM HOTA HAI ---


// Ab HTML shuru ho ga
include '_header.php';

// Manual payment methods (JazzCash, etc.) yahan show honge (instructions ke liye)
$stmt_methods = $db->query("SELECT * FROM payment_methods WHERE is_active = 1");
$methods = $stmt_methods->fetchAll();

// NayaPay ke limits pehle se fetch kar lein (Form mein dikhane ke liye)
$nayapay_limits = null;
foreach ($methods as $m) {
    if ($m['is_auto'] == 1) { // Pehla auto method (NayaPay)
        $nayapay_limits = $m;
        break;
    }
}
?>

<style>
/* === NAYA CSS FIX: Dark Body ko override karein === */
body, .main-content {
    background: linear-gradient(135deg, #faf5ff 0%, #f3e8ff 30%, #e9d5ff 60%, #ddd6fe 100%) !important;
    padding: 0 !important; /* Header ki extra padding bhi hata dein */
}
/* === FIX END === */

@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}
@keyframes borderGlow {
    0%, 100% { 
        border-color: #10b981; 
        box-shadow: 0 0 25px rgba(147, 51, 234, 0.4), 0 0 50px rgba(16, 185, 129, 0.2); 
    }
    50% { 
        border-color: #9333ea; 
        box-shadow: 0 0 40px rgba(147, 51, 234, 0.6), 0 0 70px rgba(16, 185, 129, 0.3); 
    }
}
@keyframes pulse {
    0%, 100% { transform: scale(1); opacity: 0.5; }
    50% { transform: scale(1.15); opacity: 0.8; }
}
@keyframes shimmer {
    0% { background-position: -1000px 0; }
    100% { background-position: 1000px 0; }
}
@keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-25px); }
}
@keyframes rotate {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
@keyframes slideIn {
    from { transform: translateX(-100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}
</style>

<div style="min-height: 100vh; padding: 1.5rem; position: relative; overflow: hidden;">
    
    <div style="position: absolute; top: 10%; left: 5%; width: 350px; height: 350px; background: radial-gradient(circle, rgba(147,51,234,0.25) 0%, rgba(16,185,129,0.15) 50%, transparent 70%); border-radius: 50%; animation: pulse 4s ease-in-out infinite; filter: blur(60px);"></div>
    <div style="position: absolute; bottom: 10%; right: 5%; width: 450px; height: 450px; background: radial-gradient(circle, rgba(16,185,129,0.25) 0%, rgba(168,85,247,0.15) 50%, transparent 70%); border-radius: 50%; animation: pulse 6s ease-in-out infinite 1s; filter: blur(70px);"></div>
    <div style="position: absolute; top: 50%; left: 50%; width: 300px; height: 300px; background: radial-gradient(circle, rgba(139,92,246,0.2) 0%, transparent 70%); border-radius: 50%; animation: float 8s ease-in-out infinite; margin-left: -150px; margin-top: -150px; filter: blur(50px);"></div>
    
    <div style="width: 100%; position: relative; z-index: 1;">
        
        <div style="text-align: center; margin-bottom: 2rem; animation: fadeInUp 0.6s ease-out;">
            <h1 style="font-size: clamp(1.8rem, 5vw, 3rem); font-weight: 800; background: linear-gradient(135deg, #9333ea 0%, #10b981 50%, #059669 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; margin-bottom: 0.5rem; text-shadow: 0 4px 15px rgba(147, 51, 234, 0.3); filter: drop-shadow(0 2px 8px rgba(16, 185, 129, 0.2));">
                💰 Add Funds to Wallet
            </h1>
            <p style="color: #6b7280; font-size: clamp(0.9rem, 2.5vw, 1.1rem); max-width: 600px; margin: 0 auto; font-weight: 500;">Choose your preferred payment method and deposit instantly</p>
        </div>

        <?php if ($error): ?>
        <div style="background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%); padding: 1rem 1.5rem; border-radius: 12px; margin-bottom: 1.5rem; border-left: 4px solid #ef4444; box-shadow: 0 4px 20px rgba(239, 68, 68, 0.2); animation: fadeInUp 0.6s ease-out 0.1s backwards, slideIn 0.6s ease-out; display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
            <svg style="width: 24px; height: 24px; flex-shrink: 0; color: #dc2626;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span style="color: #991b1b; font-weight: 600; font-size: clamp(0.85rem, 2vw, 1rem); flex: 1;"><?php echo sanitize($error); ?></span>
        </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
        <div style="background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); padding: 1rem 1.5rem; border-radius: 12px; margin-bottom: 1.5rem; border-left: 4px solid #10b981; box-shadow: 0 4px 20px rgba(16, 185, 129, 0.2); animation: fadeInUp 0.6s ease-out 0.1s backwards, slideIn 0.6s ease-out; display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
            <svg style="width: 24px; height: 24px; flex-shrink: 0; color: #059669;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span style="color: #065f46; font-weight: 600; font-size: clamp(0.85rem, 2vw, 1rem); flex: 1;"><?php echo sanitize($success); ?></span>
        </div>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: 1fr; gap: 1.5rem; animation: fadeInUp 0.6s ease-out 0.2s backwards;">
            
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                
                <div style="background: linear-gradient(135deg, #ffffff 0%, #faf5ff 50%, #f3e8ff 100%); border-radius: 20px; padding: 1.8rem; border: 2px solid #9333ea; box-shadow: 0 15px 50px rgba(147,51,234,0.25), 0 0 0 1px rgba(147,51,234,0.1), inset 0 1px 0 rgba(255,255,255,0.8); animation: borderGlow 3s ease-in-out infinite; position: relative; overflow: hidden; transition: all 0.3s ease; backdrop-filter: blur(10px); max-width: 100%; box-sizing: border-box;">
                    
                    <div style="position: absolute; top: 0; left: 0; right: 0; height: 3px; background: linear-gradient(90deg, transparent, rgba(147,51,234,0.8), rgba(16,185,129,0.6), transparent); animation: shimmer 3s linear infinite;"></div>
                    
                    <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1.2rem; flex-wrap: wrap;">
                        <div style="background: linear-gradient(135deg, #9333ea 0%, #10b981 100%); padding: 0.9rem; border-radius: 14px; box-shadow: 0 6px 20px rgba(147,51,234,0.4); transition: all 0.3s ease;">
                            <svg style="width: 30px; height: 30px; color: #fff;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                        </div>
                        <div style="flex: 1; min-width: 200px;">
                            <h3 style="background: linear-gradient(135deg, #9333ea 0%, #10b981 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; font-size: clamp(1.2rem, 3vw, 1.5rem); font-weight: 700; margin: 0;">NayaPay Auto Verification</h3>
                            <p style="color: #7c3aed; font-size: clamp(0.8rem, 2vw, 0.9rem); margin: 0; font-weight: 600;">⚡ Instant Credit - Verified in Seconds</p>
                        </div>
                    </div>
                    
                    <div style="background: linear-gradient(135deg, #faf5ff 0%, #f3e8ff 100%); border-radius: 14px; padding: 1.3rem; margin-bottom: 1.2rem; border-left: 4px solid #9333ea; transition: all 0.3s ease; box-shadow: 0 2px 10px rgba(147,51,234,0.1);">
                        <h4 style="background: linear-gradient(135deg, #7c3aed 0%, #10b981 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; font-size: clamp(0.9rem, 2.2vw, 1rem); margin: 0 0 0.8rem 0; font-weight: 700;">📋 Quick Steps:</h4>
                        <ol style="color: #6b7280; font-size: clamp(0.85rem, 2vw, 0.95rem); margin: 0; padding-left: 1.5rem; line-height: 1.9; font-weight: 500;">
                            <li style="margin-bottom: 0.5rem;">Send payment to our NayaPay account (details below ↓)</li>
                            <li style="margin-bottom: 0.5rem;">Copy your <strong style="background: linear-gradient(135deg, #9333ea 0%, #10b981 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">Transaction ID</strong> and <strong style="background: linear-gradient(135deg, #9333ea 0%, #10b981 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">Exact Amount</strong></li>
                            <li>Enter them below to claim your funds instantly ⚡</li>
                        </ol>
                    </div>
                    
                    <?php if ($nayapay_limits && ($nayapay_limits['min_amount'] > 0 || $nayapay_limits['max_amount'] > 0)): ?>
                    <div style="background: linear-gradient(135deg, #fed7aa 0%, #fdba74 100%); padding: 0.8rem 1.2rem; border-radius: 10px; margin-bottom: 1.2rem; display: flex; align-items: center; gap: 0.8rem; box-shadow: 0 4px 15px rgba(251,146,60,0.2); flex-wrap: wrap;">
                        <svg style="width: 20px; height: 20px; color: #9a3412; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span style="color: #9a3412; font-weight: 600; font-size: clamp(0.85rem, 2vw, 0.95rem);">
                            <?php if ($nayapay_limits['min_amount'] > 0): ?>
                                Min: <?php echo formatCurrency($nayapay_limits['min_amount']); ?>
                            <?php endif; ?>
                            <?php if ($nayapay_limits['max_amount'] > 0): ?>
                                <?php if ($nayapay_limits['min_amount'] > 0): ?> | <?php endif; ?>
                                Max: <?php echo formatCurrency($nayapay_limits['max_amount']); ?>
                            <?php endif; ?>
                        </span>
                    </div>
                    <?php endif; ?>
                    
                    <form action="add-funds.php" method="POST">
                        <input type="hidden" name="action" value="claim_payment">
                        
                        <div style="margin-bottom: 1.2rem;">
                            <label style="display: block; background: linear-gradient(135deg, #7c3aed 0%, #10b981 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; font-weight: 700; margin-bottom: 0.6rem; font-size: clamp(0.85rem, 2vw, 0.95rem);">
                                <svg style="width: 16px; height: 16px; display: inline-block; vertical-align: middle; margin-right: 0.3rem; color: #9333ea;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"></path></svg>
                                NayaPay Transaction ID (TID)
                            </label>
                            <input type="text" name="nayapay_txn_id" id="nayapay_txn_id" placeholder="e.g., 123456789" required
                                style="width: 100%; padding: 1rem 1.3rem; background: rgba(255,255,255,0.9); border: 2px solid #e9d5ff; border-radius: 12px; color: #1f2937; font-size: clamp(0.9rem, 2vw, 1rem); transition: all 0.3s ease; font-family: 'Courier New', monospace; box-shadow: 0 2px 15px rgba(147,51,234,0.1); backdrop-filter: blur(10px); box-sizing: border-box;"
                                onfocus="this.style.borderColor='#9333ea'; this.style.boxShadow='0 0 0 4px rgba(147,51,234,0.15), 0 8px 25px rgba(147,51,234,0.2)'; this.style.transform='translateY(-2px)'; this.style.background='rgba(255,255,255,1)'"
                                onblur="this.style.borderColor='#e9d5ff'; this.style.boxShadow='0 2px 15px rgba(147,51,234,0.1)'; this.style.transform='translateY(0)'; this.style.background='rgba(255,255,255,0.9)'">
                        </div>
                        
                        <div style="margin-bottom: 1.2rem;">
                            <label style="display: block; background: linear-gradient(135deg, #7c3aed 0%, #10b981 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; font-weight: 700; margin-bottom: 0.6rem; font-size: clamp(0.85rem, 2vw, 0.95rem);">
                                <svg style="width: 16px; height: 16px; display: inline-block; vertical-align: middle; margin-right: 0.3rem; color: #9333ea;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                Exact Amount Sent (PKR)
                            </label>
                            <input type="number" name="nayapay_amount" id="nayapay_amount" placeholder="e.g., 500" min="1" step="0.01" required
                                style="width: 100%; padding: 1rem 1.3rem; background: rgba(255,255,255,0.9); border: 2px solid #e9d5ff; border-radius: 12px; color: #1f2937; font-size: clamp(0.9rem, 2vw, 1rem); transition: all 0.3s ease; box-shadow: 0 2px 15px rgba(147,51,234,0.1); backdrop-filter: blur(10px); box-sizing: border-box;"
                                onfocus="this.style.borderColor='#9333ea'; this.style.boxShadow='0 0 0 4px rgba(147,51,234,0.15), 0 8px 25px rgba(147,51,234,0.2)'; this.style.transform='translateY(-2px)'; this.style.background='rgba(255,255,255,1)'"
                                onblur="this.style.borderColor='#e9d5ff'; this.style.boxShadow='0 2px 15px rgba(147,51,234,0.1)'; this.style.transform='translateY(0)'; this.style.background='rgba(255,255,255,0.9)'">
                        </div>
                        
                        <button type="submit" style="width: 100%; padding: 1.2rem; background: linear-gradient(135deg, #9333ea 0%, #10b981 100%); border: none; border-radius: 14px; color: #fff; font-size: clamp(1rem, 2.5vw, 1.15rem); font-weight: 700; cursor: pointer; transition: all 0.3s ease; box-shadow: 0 8px 30px rgba(147,51,234,0.35), 0 4px 15px rgba(16,185,129,0.2); display: flex; align-items: center; justify-content: center; gap: 0.8rem; position: relative; overflow: hidden; box-sizing: border-box;"
                            onmouseover="this.style.transform='translateY(-3px) scale(1.02)'; this.style.boxShadow='0 12px 40px rgba(147,51,234,0.5), 0 6px 20px rgba(16,185,129,0.3)'; this.style.background='linear-gradient(135deg, #7c3aed 0%, #059669 100%)'"
                            onmouseout="this.style.transform='translateY(0) scale(1)'; this.style.boxShadow='0 8px 30px rgba(147,51,234,0.35), 0 4px 15px rgba(16,185,129,0.2)'; this.style.background='linear-gradient(135deg, #9333ea 0%, #10b981 100%)'"
                            onmousedown="this.style.transform='translateY(-1px) scale(0.98)'"
                            onmouseup="this.style.transform='translateY(-3px) scale(1.02)'">
                            <svg style="width: 24px; height: 24px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                            Verify & Claim Payment Instantly
                        </button>
                    </form>
                </div>

                <div style="background: linear-gradient(135deg, #ffffff 0%, #faf5ff 50%, #fef3c7 100%); border-radius: 20px; padding: 1.8rem; border: 2px solid #f59e0b; box-shadow: 0 15px 50px rgba(245,158,11,0.25), 0 0 0 1px rgba(245,158,11,0.1), inset 0 1px 0 rgba(255,255,255,0.8); position: relative; overflow: hidden; transition: all 0.3s ease; backdrop-filter: blur(10px); max-width: 100%; box-sizing: border-box;">
                    
                    <div style="position: absolute; top: 0; left: 0; right: 0; height: 3px; background: linear-gradient(90deg, transparent, rgba(245,158,11,0.8), rgba(168,85,247,0.6), transparent); animation: shimmer 3s linear infinite 1s;"></div>
                    
                    <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1.2rem; flex-wrap: wrap;">
                        <div style="background: linear-gradient(135deg, #f59e0b 0%, #a855f7 100%); padding: 0.9rem; border-radius: 14px; box-shadow: 0 6px 20px rgba(245,158,11,0.4); transition: all 0.3s ease;">
                            <svg style="width: 30px; height: 30px; color: #fff;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        </div>
                        <div style="flex: 1; min-width: 200px;">
                            <h3 style="background: linear-gradient(135deg, #f59e0b 0%, #a855f7 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; font-size: clamp(1.2rem, 3vw, 1.5rem); font-weight: 700; margin: 0;">Manual Deposit</h3>
                            <p style="color: #d97706; font-size: clamp(0.8rem, 2vw, 0.9rem); margin: 0; font-weight: 600;">📸 JazzCash, Easypaisa & Other Methods</p>
                        </div>
                    </div>
                    
                    <div style="background: linear-gradient(135deg, #fef3c7 0%, #fae8ff 100%); border-radius: 14px; padding: 1.1rem; margin-bottom: 1.2rem; border-left: 4px solid #f59e0b; transition: all 0.3s ease; box-shadow: 0 2px 10px rgba(245,158,11,0.1);">
                        <p style="color: #92400e; font-size: clamp(0.85rem, 2vw, 0.9rem); margin: 0; line-height: 1.7; font-weight: 600;">
                            ⏱️ <strong>Admin Approval Required:</strong> Deposits are verified manually and credited within 1-24 hours.
                        </p>
                    </div>
                    
                    <form action="add-funds.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="manual_deposit">
                        
                        <div style="margin-bottom: 1.2rem;">
                            <label style="display: block; color: #d97706; font-weight: 600; margin-bottom: 0.5rem; font-size: clamp(0.85rem, 2vw, 0.95rem);">
                                💳 Payment Method Used
                            </label>
                            <select name="manual_method" id="manual_method" required
                                style="width: 100%; padding: 0.9rem 1.2rem; background: #fff; border: 2px solid #d1d5db; border-radius: 10px; color: #1f2937; font-size: clamp(0.9rem, 2vw, 1rem); transition: all 0.3s ease; cursor: pointer; box-shadow: 0 2px 10px rgba(0,0,0,0.05);"
                                onfocus="this.style.borderColor='#f59e0b'; this.style.boxShadow='0 0 0 3px rgba(245,158,11,0.1), 0 4px 15px rgba(0,0,0,0.08)'; this.style.transform='translateY(-2px)'"
                                onblur="this.style.borderColor='#d1d5db'; this.style.boxShadow='0 2px 10px rgba(0,0,0,0.05)'; this.style.transform='translateY(0)'">
                                <option value="" style="background: #fff;">-- Select Method --</option>
                                <?php foreach ($methods as $method): ?>
                                    <?php if($method['is_auto'] == 0): ?>
                                    <option value="<?php echo sanitize($method['name']); ?>" style="background: #fff;"><?php echo sanitize($method['name']); ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div style="margin-bottom: 1.2rem;">
                            <label style="display: block; color: #d97706; font-weight: 600; margin-bottom: 0.5rem; font-size: clamp(0.85rem, 2vw, 0.95rem);">
                                💰 Amount Sent (PKR)
                            </label>
                            <input type="number" name="manual_amount" id="manual_amount" placeholder="e.g., 1000" min="1" step="1" required
                                style="width: 100%; padding: 0.9rem 1.2rem; background: #fff; border: 2px solid #d1d5db; border-radius: 10px; color: #1f2937; font-size: clamp(0.9rem, 2vw, 1rem); transition: all 0.3s ease; box-shadow: 0 2px 10px rgba(0,0,0,0.05);"
                                onfocus="this.style.borderColor='#f59e0b'; this.style.boxShadow='0 0 0 3px rgba(245,158,11,0.1), 0 4px 15px rgba(0,0,0,0.08)'; this.style.transform='translateY(-2px)'"
                                onblur="this.style.borderColor='#d1d5db'; this.style.boxShadow='0 2px 10px rgba(0,0,0,0.05)'; this.style.transform='translateY(0)'">
                        </div>
                        
                        <div style="margin-bottom: 1.2rem;">
                            <label style="display: block; background: linear-gradient(135deg, #f59e0b 0%, #a855f7 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; font-weight: 700; margin-bottom: 0.6rem; font-size: clamp(0.85rem, 2vw, 0.95rem);">
                                🔢 Transaction ID (TID / TXN ID)
                            </label>
                            <input type="text" name="txn_id" id="txn_id" placeholder="e.g., 81273618273" required
                                style="width: 100%; padding: 1rem 1.3rem; background: rgba(255,255,255,0.9); border: 2px solid #fde68a; border-radius: 12px; color: #1f2937; font-size: clamp(0.9rem, 2vw, 1rem); transition: all 0.3s ease; font-family: 'Courier New', monospace; box-shadow: 0 2px 15px rgba(245,158,11,0.1); backdrop-filter: blur(10px); box-sizing: border-box;"
                                onfocus="this.style.borderColor='#f59e0b'; this.style.boxShadow='0 0 0 4px rgba(245,158,11,0.15), 0 8px 25px rgba(245,158,11,0.2)'; this.style.transform='translateY(-2px)'; this.style.background='rgba(255,255,255,1)'"
                                onblur="this.style.borderColor='#fde68a'; this.style.boxShadow='0 2px 15px rgba(245,158,11,0.1)'; this.style.transform='translateY(0)'; this.style.background='rgba(255,255,255,0.9)'">
                        </div>
                        
                        <div style="margin-bottom: 1.2rem;">
                            <label style="display: block; background: linear-gradient(135deg, #f59e0b 0%, #a855f7 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; font-weight: 700; margin-bottom: 0.6rem; font-size: clamp(0.85rem, 2vw, 0.95rem);">
                                📷 Payment Screenshot (Max 2MB)
                            </label>
                            <input type="file" name="screenshot" id="screenshot" accept="image/*" required
                                style="width: 100%; padding: 1rem 1.3rem; background: rgba(255,255,255,0.9); border: 2px solid #fde68a; border-radius: 12px; color: #1f2937; font-size: clamp(0.9rem, 2vw, 1rem); transition: all 0.3s ease; cursor: pointer; box-shadow: 0 2px 15px rgba(245,158,11,0.1); backdrop-filter: blur(10px); box-sizing: border-box;"
                                onfocus="this.style.borderColor='#f59e0b'; this.style.boxShadow='0 0 0 4px rgba(245,158,11,0.15), 0 8px 25px rgba(245,158,11,0.2)'; this.style.transform='translateY(-2px)'; this.style.background='rgba(255,255,255,1)'"
                                onblur="this.style.borderColor='#fde68a'; this.style.boxShadow='0 2px 15px rgba(245,158,11,0.1)'; this.style.transform='translateY(0)'; this.style.background='rgba(255,255,255,0.9)'">
                        </div>
                        
                        <button type="submit" style="width: 100%; padding: 1.2rem; background: linear-gradient(135deg, #f59e0b 0%, #a855f7 100%); border: none; border-radius: 14px; color: #fff; font-size: clamp(1rem, 2.5vw, 1.15rem); font-weight: 700; cursor: pointer; transition: all 0.3s ease; box-shadow: 0 8px 30px rgba(245,158,11,0.35), 0 4px 15px rgba(168,85,247,0.2); display: flex; align-items: center; justify-content: center; gap: 0.8rem; position: relative; overflow: hidden; box-sizing: border-box;"
                            onmouseover="this.style.transform='translateY(-3px) scale(1.02)'; this.style.boxShadow='0 12px 40px rgba(245,158,11,0.5), 0 6px 20px rgba(168,85,247,0.3)'"
                            onmouseout="this.style.transform='translateY(0) scale(1)'; this.style.boxShadow='0 8px 30px rgba(245,158,11,0.35), 0 4px 15px rgba(168,85,247,0.2)'"
                            onmousedown="this.style.transform='translateY(-1px) scale(0.98)'"
                            onmouseup="this.style.transform='translateY(-3px) scale(1.02)'">
                            <svg style="width: 24px; height: 24px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            Submit for Approval
                        </button>
                    </form>
                </div>
            </div>
            
            <div style="animation: fadeInUp 0.6s ease-out 0.3s backwards;">
                <div style="background: linear-gradient(135deg, #ffffff 0%, #e0e7ff 100%); border-radius: 20px; padding: 1.5rem; border: 2px solid #818cf8; box-shadow: 0 10px 40px rgba(0,0,0,0.1), 0 0 0 1px rgba(129,140,248,0.1); position: sticky; top: 1.5rem; transition: all 0.3s ease;">
                    
                    <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem; padding-bottom: 1.2rem; border-bottom: 2px solid #e0e7ff; flex-wrap: wrap;">
                        <div style="background: linear-gradient(135deg, #818cf8 0%, #6366f1 100%); padding: 0.8rem; border-radius: 12px; box-shadow: 0 4px 15px rgba(129,140,248,0.3); transition: all 0.3s ease;">
                            <svg style="width: 28px; height: 28px; color: #fff;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                        </div>
                        <h3 style="color: #4338ca; font-size: clamp(1.2rem, 3vw, 1.5rem); font-weight: 700; margin: 0; flex: 1;">Payment Accounts</h3>
                    </div>
                    
                    <div style="display: flex; flex-direction: column; gap: 1.2rem;">
                        <?php foreach ($methods as $method): ?>
                        <div style="background: #fff; border-radius: 15px; padding: 1.2rem; border: 2px solid #e0e7ff; transition: all 0.3s ease; box-shadow: 0 2px 10px rgba(0,0,0,0.05); cursor: pointer;"
                            onmouseover="this.style.background='#fafafa'; this.style.transform='translateX(5px)'; this.style.borderColor='#818cf8'; this.style.boxShadow='0 6px 20px rgba(129,140,248,0.15)'"
                            onmouseout="this.style.background='#fff'; this.style.transform='translateX(0)'; this.style.borderColor='#e0e7ff'; this.style.boxShadow='0 2px 10px rgba(0,0,0,0.05)'">
                            
                            <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem; flex-wrap: wrap;">
                                <img src="../assets/img/methods/<?php echo sanitize($method['icon_path']); ?>" 
                                     alt="<?php echo sanitize($method['name']); ?>" 
                                     style="width: 50px; height: 50px; border-radius: 10px; object-fit: cover; box-shadow: 0 4px 10px rgba(0,0,0,0.15); transition: all 0.3s ease;"
                                     onmouseover="this.style.transform='scale(1.1) rotate(5deg)'; this.style.boxShadow='0 6px 15px rgba(0,0,0,0.25)'"
                                     onmouseout="this.style.transform='scale(1) rotate(0deg)'; this.style.boxShadow='0 4px 10px rgba(0,0,0,0.15)'">
                                <span style="color: #1f2937; font-size: clamp(1rem, 2.5vw, 1.2rem); font-weight: 700; flex: 1;"><?php echo sanitize($method['name']); ?></span>
                                <?php if ($method['is_auto'] == 1): ?>
                                <span style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 0.3rem 0.8rem; border-radius: 20px; font-size: clamp(0.7rem, 1.8vw, 0.75rem); font-weight: 700; color: #fff; box-shadow: 0 2px 8px rgba(16,185,129,0.3); animation: pulse 2s ease-in-out infinite;">⚡ AUTO</span>
                                <?php endif; ?>
                            </div>
                            
                            <div style="background: #f9fafb; border-radius: 10px; padding: 1rem; margin-bottom: 0.8rem; border: 1px solid #e5e7eb; transition: all 0.3s ease;">
                                <p style="color: #6b7280; font-size: clamp(0.8rem, 2vw, 0.85rem); margin: 0 0 0.5rem 0;">Account Holder:</p>
                                <p style="color: #1f2937; font-size: clamp(0.9rem, 2.2vw, 1rem); font-weight: 600; margin: 0; word-break: break-all;">
                                    <?php echo sanitize($method['account_name']); ?>
                                </p>
                            </div>
                            
                            <div style="background: #f0f9ff; border-radius: 10px; padding: 1rem; margin-bottom: 0.8rem; border: 1px solid #bfdbfe; transition: all 0.3s ease;">
                                <p style="color: #6b7280; font-size: clamp(0.8rem, 2vw, 0.85rem); margin: 0 0 0.5rem 0;">Account Number:</p>
                                <p style="color: #0284c7; font-size: clamp(1rem, 2.5vw, 1.1rem); font-weight: 700; margin: 0; font-family: 'Courier New', monospace; letter-spacing: 1px; word-break: break-all;">
                                    <?php echo sanitize($method['account_number']); ?>
                                </p>
                            </div>
                            
                            <?php if ($method['min_amount'] > 0 || $method['max_amount'] > 0): ?>
                            <div style="background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); border-radius: 10px; padding: 0.8rem; margin-bottom: 0.8rem; border-left: 3px solid #f59e0b; display: flex; align-items: center; gap: 0.8rem; flex-wrap: wrap;">
                                <svg style="width: 18px; height: 18px; color: #92400e; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <span style="color: #92400e; font-size: clamp(0.8rem, 2vw, 0.9rem); font-weight: 600;">
                                    <?php if ($method['min_amount'] > 0): ?>
                                        Min: <?php echo formatCurrency($method['min_amount']); ?>
                                    <?php endif; ?>
                                    <?php if ($method['max_amount'] > 0): ?>
                                        <?php if ($method['min_amount'] > 0): ?> | <?php endif; ?>
                                        Max: <?php echo formatCurrency($method['max_amount']); ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($method['note']): ?>
                            <div style="background: #dbeafe; border-radius: 10px; padding: 0.8rem; border-left: 3px solid #3b82f6; display: flex; gap: 0.8rem;">
                                <svg style="width: 18px; height: 18px; color: #1e40af; flex-shrink: 0; margin-top: 0.2rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <p style="color: #1e40af; font-size: clamp(0.8rem, 2vw, 0.9rem); margin: 0; line-height: 1.5; font-style: italic;">
                                    <?php echo sanitize($method['note']); ?>
                                </p>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Desktop - 2 columns */
@media (min-width: 1024px) {
    div[style*="grid-template-columns: 1fr"] {
        /* Yeh 2 column layout ko enable karega */
        grid-template-columns: 1.3fr 1fr !important;
    }
}

/* Tablet - Single column */
@media (max-width: 1023px) {
    div[style*="position: sticky"] {
        position: relative !important;
        top: 0 !important;
    }
}

/* Mobile - Smaller padding and font sizes handled by clamp() */
@media (max-width: 640px) {
    div[style*="padding: 1.5rem"] {
        padding: 1rem !important;
    }
    div[style*="padding: 1.8rem"] { /* Card padding */
        padding: 1.2rem !important;
    }
}
</style>

<?php include '_footer.php'; ?>