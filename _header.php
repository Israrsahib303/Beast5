<?php
if (session_status() === PHP_SESSION_NONE) session_start();

// --- 1. REQUIRED FILES ---
// Apne file structure ke hisaab se path adjust karein
if (file_exists(__DIR__ . '/../includes/helpers.php')) {
    require_once __DIR__ . '/../includes/helpers.php';
}
if (file_exists(__DIR__ . '/../includes/db.php')) {
    require_once __DIR__ . '/../includes/db.php'; // Database connection
}

// Login Check (Optional: Agar aap chahte hain header sirf logged in users ke liye ho)
// requireLogin(); 

// --- 2. SITE SETTINGS & USER DATA ---
$site_name = $GLOBALS['settings']['site_name'] ?? 'SubHub';
$site_logo = $GLOBALS['settings']['site_logo'] ?? '';
$user_id = $_SESSION['user_id'] ?? 0;

// Theme Color (Screenshot Blue)
$primary_color = '#2563eb'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    
    <meta name="theme-color" content="<?php echo $primary_color; ?>">
    <meta name="msapplication-navbutton-color" content="<?php echo $primary_color; ?>">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

    <title><?php echo sanitize($site_name); ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            /* --- Theme Colors (Matches Screenshot) --- */
            --primary: #2563eb;         /* Royal Blue */
            --primary-dark: #1d4ed8;    /* Darker Blue for Hover */
            --primary-light: #eff6ff;   /* Light Blue for backgrounds */
            
            --bg-body: #f8fafc;         /* Light Grey Main Background */
            --bg-card: #ffffff;         /* White Card Background */
            
            --text-main: #0f172a;       /* Dark Black/Blue Text */
            --text-sub: #64748b;        /* Muted Grey Text */
            --border: #e2e8f0;          /* Light Border */
            
            /* --- Layout Dimensions --- */
            --nav-height: 70px;         /* Height of Fixed Navbar */
            --container-width: 1200px;  /* Max Width of content */
            
            /* --- Effects --- */
            --radius: 16px;
            --shadow: 0 4px 20px rgba(0,0,0,0.03);
            --transition: 0.2s ease-in-out;
        }

        /* --- CSS Reset --- */
        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; outline: none; }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-main);
            font-size: 15px;
            line-height: 1.6;
            
            /* CRITICAL: Pushing content down so Nav doesn't cover it */
            padding-top: calc(var(--nav-height) + 20px);
            
            min-height: 100vh;
            overflow-x: hidden; /* Prevent horizontal scroll */
        }

        /* --- Global Elements --- */
        a { text-decoration: none; color: inherit; transition: var(--transition); }
        ul { list-style: none; }
        button { font-family: inherit; cursor: pointer; }
        img { max-width: 100%; display: block; }

        /* --- Smooth Page Load Animation --- */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Apply animation to the main wrapper */
        .main-content-wrapper {
            animation: fadeIn 0.5s ease-out forwards;
            width: 100%;
            max-width: var(--container-width);
            margin: 0 auto;
            padding: 0 20px; /* Side padding for mobile */
        }

        /* --- Custom Scrollbar --- */
        ::-webkit-scrollbar { width: 7px; height: 7px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

    </style>
</head>
<body>

<?php include '_nav.php'; ?>

<div class="main-content-wrapper">