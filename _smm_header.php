<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$user_balance = getUserBalance($_SESSION['user_id']);
$current_page = basename($_SERVER['PHP_SELF']);
$site_name = $GLOBALS['settings']['site_name'] ?? 'SubHub';
$logo = $GLOBALS['settings']['site_logo'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= sanitize($site_name) ?></title>
    
    <link rel="stylesheet" href="../assets/css/smm_style.css?v=3.2">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --app-primary: #4f46e5;
            --app-bg: #f8fafc;
            --app-text: #1e293b;
        }

        body {
            background-color: var(--app-bg);
            color: var(--app-text);
            font-family: 'Outfit', sans-serif;
            margin: 0; padding: 0;
        }

        /* --- FLOATING ROUNDED HEADER --- */
        .smm-header-wrapper {
            padding: 15px;
            position: sticky; top: 0; z-index: 1000;
        }

        .smm-header-inner {
            display: flex; justify-content: space-between; align-items: center;
            padding: 12px 20px; 
            background: var(--app-primary); 
            color: #fff;
            border-radius: 50px; /* Fully Rounded */
            box-shadow: 0 10px 25px -5px rgba(79, 70, 229, 0.4);
            margin: 0 auto; max-width: 1200px;
        }

        /* Left Area: Back Button + Logo */
        .logo-area { display: flex; align-items: center; gap: 15px; }
        
        .btn-back-home {
            display: flex; align-items: center; justify-content: center;
            background: rgba(255,255,255,0.2); color: #fff;
            width: 40px; height: 40px; border-radius: 50%; 
            text-decoration: none; backdrop-filter: blur(5px);
            border: 1px solid rgba(255,255,255,0.15); 
            transition: 0.2s;
        }
        .btn-back-home:hover { background: #fff; color: var(--app-primary); transform: scale(1.05); }
        .btn-back-home svg { width: 20px; height: 20px; stroke-width: 2.5; }

        .site-logo-img { height: 30px; object-fit: contain; }
        .site-title-text { font-size: 1.2rem; font-weight: 800; letter-spacing: -0.5px; }

        /* Right Area: Profile */
        .user-profile-icon {
            width: 40px; height: 40px; 
            background: rgba(255,255,255,0.2); 
            border-radius: 50%; 
            display: flex; align-items: center; justify-content: center; 
            color: #fff; text-decoration: none;
            border: 1px solid rgba(255,255,255,0.15);
            transition: 0.2s;
        }
        .user-profile-icon:hover { background: #fff; color: var(--app-primary); transform: scale(1.05); }
        .user-profile-icon svg { width: 22px; height: 22px; }

        /* Content Wrapper */
        .smm-content-wrapper {
            padding: 10px 20px 80px 20px; /* Bottom padding for footer nav */
            max-width: 1200px; margin: 0 auto;
        }
    </style>
</head>
<body class="smm-app-theme">

<div class="smm-header-wrapper">
    <div class="smm-header-inner">
        
        <div class="logo-area">
            <a href="index.php" class="btn-back-home" title="Back to Home">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M19 12H5m7 7l-7-7 7-7" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
            
            <?php if($logo): ?>
                <img src="../assets/img/<?= sanitize($logo) ?>" class="site-logo-img" alt="Logo">
            <?php else: ?>
                <span class="site-title-text"><?= sanitize($site_name) ?></span>
            <?php endif; ?>
        </div>

        <a href="profile.php" class="user-profile-icon">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
        </a>
        
    </div>
</div>
<div class="smm-content-wrapper">