<?php
// _nav.php - Advanced Contextual Animations
$current_page = basename($_SERVER['PHP_SELF']);

function isActive($page, $current) {
    return ($current === $page) ? 'active' : '';
}
?>

<nav class="glass-nav">
    <div class="nav-container">
        
        <a href="index.php" class="nav-brand">
            <?php if (!empty($GLOBALS['settings']['site_logo'])): ?>
                <img src="../assets/img/<?php echo sanitize($GLOBALS['settings']['site_logo']); ?>" alt="Logo" class="brand-logo">
            <?php else: ?>
                <div class="brand-text">
                    <span class="brand-icon anim-pulse">⚡</span>
                    <span><?php echo sanitize($GLOBALS['settings']['site_name'] ?? 'SubHub'); ?></span>
                </div>
            <?php endif; ?>
        </a>

        <button class="mobile-trigger" id="navToggle" aria-label="Toggle Menu">
            <div class="hamburger"><span></span><span></span><span></span></div>
        </button>

        <div class="nav-menu-wrapper" id="navMenu">
            <ul class="nav-links">
                
                <li class="nav-item" style="--i:1;">
                    <a href="index.php" class="nav-link <?= isActive('index.php', $current_page) ?>">
                        <div class="icon-box anim-float"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect></svg></div>
                        <span>Dashboard</span>
                    </a>
                </li>

                <li class="nav-item" style="--i:2;">
                    <a href="smm_order.php" class="nav-link highlight <?= isActive('smm_order.php', $current_page) ?>">
                        <div class="icon-box anim-pulse"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"></path></svg></div>
                        <span>New Order</span>
                    </a>
                </li>

                <li class="nav-item" style="--i:3;">
                    <a href="sub_orders.php" class="nav-link <?= isActive('sub_orders.php', $current_page) ?>">
                        <div class="icon-box anim-stack"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M9 17a2 2 0 01-2 2H5a2 2 0 01-2-2V9a2 2 0 012-2h2a2 2 0 012 2v8zM15 7a2 2 0 012 2v8a2 2 0 01-2 2h-2a2 2 0 01-2-2V9a2 2 0 012-2h2z"></path><path d="M15 5H9"></path></svg></div>
                        <span>Orders</span>
                    </a>
                </li>

                <li class="nav-item" style="--i:4;">
                    <a href="services.php" class="nav-link <?= isActive('services.php', $current_page) ?>">
                        <div class="icon-box anim-spin-slow"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-2 2 2 2 0 01-2-2v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 01-2-2 2 2 0 012-2h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 012-2 2 2 0 012 2v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 012 2 2 2 0 01-2 2h-.09a1.65 1.65 0 00-1.51 1z"></path></svg></div>
                        <span>Services</span>
                    </a>
                </li>

                <li class="nav-item" style="--i:5;">
                    <a href="add-funds.php" class="nav-link <?= isActive('add-funds.php', $current_page) ?>">
                        <div class="icon-box anim-bounce"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg></div>
                        <span>Deposit</span>
                    </a>
                </li>

                <li class="nav-item desktop-hidden" style="--i:6;">
                    <a href="tickets.php" class="nav-link <?= isActive('tickets.php', $current_page) ?>">
                         <div class="icon-box anim-wiggle"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path></svg></div>
                        <span>Support</span>
                    </a>
                </li>

                <li class="nav-item dropdown-trigger mobile-hidden">
                    <button class="nav-link">
                        <div class="icon-box anim-float"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="1"></circle><circle cx="12" cy="5" r="1"></circle><circle cx="12" cy="19" r="1"></circle></svg></div>
                        <span>More</span>
                    </button>
                    <div class="dropdown-menu">
                        <a href="mass_order.php"><span class="d-icon anim-stack">📚</span> Mass Order</a>
                        <a href="transfer.php"><span class="d-icon anim-transfer">⇆</span> Transfer Funds</a>
                        <a href="updates.php"><span class="d-icon anim-ring">🔔</span> Updates</a>
                        <a href="tools.php"><span class="d-icon anim-spin">⚙️</span> Tools</a>
                    </div>
                </li>

                <li class="nav-item desktop-hidden" style="--i:7;">
                    <a href="mass_order.php" class="nav-link">
                        <div class="icon-box anim-stack"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"></path></svg></div>
                        <span>Mass Order</span>
                    </a>
                </li>
                
                <li class="nav-item desktop-hidden" style="--i:8;">
                    <a href="transfer.php" class="nav-link">
                        <div class="icon-box anim-transfer"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg></div>
                        <span>Transfer</span>
                    </a>
                </li>

                <li class="nav-item desktop-hidden" style="--i:9;">
                    <a href="tools.php" class="nav-link">
                        <div class="icon-box anim-spin"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg></div>
                        <span>Tools</span>
                    </a>
                </li>

                <li class="nav-item desktop-hidden" style="--i:10;"><a href="../logout.php" class="nav-link logout-link">Logout</a></li>
                <li style="height: 60px; width:100%;" class="desktop-hidden"></li>
            </ul>
        </div>

        <div class="nav-actions">
            <a href="profile.php" class="action-btn profile-btn mobile-hidden">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
            </a>
            <a href="../logout.php" class="action-btn logout-btn mobile-hidden">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
            </a>
        </div>
    </div>
</nav>

<style>
/* --- VARIABLES --- */
:root {
    --nav-h: 65px;
    --primary: #4f46e5;
    --bg: rgba(255, 255, 255, 0.92);
    --border: 1px solid rgba(229, 231, 235, 0.6);
    --txt: #1f2937;
    --txt-light: #6b7280;
}

/* --- 🔥 SPECIFIC ANIMATIONS 🔥 --- */

/* 1. Spin (For Settings/Tools) */
@keyframes spin { 100% { transform: rotate(360deg); } }
.anim-spin svg { animation: spin 4s linear infinite; }
.anim-spin-slow svg { animation: spin 10s linear infinite; } /* For services gear feel */

/* 2. Wiggle (For Support/Messages) */
@keyframes wiggle {
    0%, 100% { transform: rotate(0deg); }
    10% { transform: rotate(15deg); }
    20% { transform: rotate(-10deg); }
    30% { transform: rotate(10deg); }
    40% { transform: rotate(-5deg); }
    50% { transform: rotate(0deg); }
}
.anim-wiggle svg { animation: wiggle 3s ease-in-out infinite; transform-origin: bottom center; }

/* 3. Pulse (For New Order/Logo) */
@keyframes pulse-fade {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.7; transform: scale(1.1); }
}
.anim-pulse svg, .anim-pulse { animation: pulse-fade 2s ease-in-out infinite; color: var(--primary); }

/* 4. Transfer (Left-Right) */
@keyframes transfer-move {
    0%, 100% { transform: translateX(0); }
    50% { transform: translateX(3px); }
}
.anim-transfer svg, .anim-transfer { animation: transfer-move 1.5s ease-in-out infinite; }

/* 5. Stack (For Orders/Mass) */
@keyframes stack-up {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-2px); }
}
.anim-stack svg, .anim-stack { animation: stack-up 2s ease-in-out infinite; }

/* 6. Bounce (For Deposit) */
@keyframes bounce-drop {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-3px); }
}
.anim-bounce svg { animation: bounce-drop 2s ease infinite; }

/* 7. Ring (Notifications) */
@keyframes ring {
    0%, 100% { transform: rotate(0); }
    10% { transform: rotate(20deg); }
    20% { transform: rotate(-20deg); }
    30% { transform: rotate(0); }
}
.anim-ring { animation: ring 4s ease infinite; display:inline-block; }

/* 8. Float (Generic) */
@keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-3px); } }
.anim-float svg { animation: float 3s ease-in-out infinite; }


/* --- BASE LAYOUT --- */
.glass-nav {
    position: fixed; top: 0; left: 0; width: 100%; height: var(--nav-h);
    background: var(--bg); backdrop-filter: blur(15px); -webkit-backdrop-filter: blur(15px);
    border-bottom: var(--border); z-index: 9999;
}
.nav-container {
    max-width: 1200px; margin: 0 auto; height: 100%; padding: 0 15px;
    display: flex; align-items: center; justify-content: space-between;
}
.nav-brand { text-decoration: none; display: flex; align-items: center; z-index: 1002; }
.brand-logo { height: 32px; width: auto; }
.brand-text { display: flex; align-items: center; gap: 5px; font-size: 1.3rem; font-weight: 800; color: var(--txt); }

.nav-links { display: flex; list-style: none; gap: 5px; margin: 0; padding: 0; align-items: center; }

.nav-link {
    display: flex; align-items: center; gap: 8px; padding: 8px 12px;
    border-radius: 10px; color: var(--txt-light); text-decoration: none;
    font-size: 0.9rem; font-weight: 600; transition: 0.2s;
    border: 1px solid transparent;
}
.nav-link:hover { background: #f3f4f6; color: var(--primary); }
.nav-link.active { background: #eef2ff; color: var(--primary); border-color: rgba(79, 70, 229, 0.15); }
.nav-link.highlight.active { background: var(--primary); color: #fff; }
.nav-link.highlight.active .icon-box { color: #fff; } /* Keep icon white in highlight */

.dropdown-trigger { position: relative; }
.dropdown-trigger button { background: none; border: none; cursor: pointer; }
.dropdown-menu {
    position: absolute; top: 110%; right: 0; width: 180px;
    background: #fff; border: 1px solid #eee; border-radius: 10px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.08); padding: 5px;
    opacity: 0; visibility: hidden; transform: translateY(10px); transition: 0.2s;
}
.dropdown-trigger:hover .dropdown-menu { opacity: 1; visibility: visible; transform: translateY(0); }
.dropdown-menu a { display: flex; align-items:center; gap:8px; padding: 10px; color: var(--txt-light); text-decoration: none; font-size: 0.85rem; border-radius: 6px; }
.dropdown-menu a:hover { background: #f9fafb; color: var(--primary); }
.d-icon { font-size: 1.1rem; } /* Emoji size in dropdown */

.nav-actions { display: flex; gap: 10px; align-items: center; }
.action-btn {
    width: 38px; height: 38px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    color: var(--txt-light); border: 1px solid #eee;
}
.action-btn:hover { border-color: var(--primary); color: var(--primary); }

.mobile-trigger { display: none; background: none; border: none; cursor: pointer; padding: 5px; z-index: 1002; }
.hamburger { width: 24px; height: 18px; position: relative; }
.hamburger span { display: block; position: absolute; height: 2px; width: 100%; background: var(--txt); border-radius: 2px; transition: .25s; }
.hamburger span:nth-child(1) { top: 0px; }
.hamburger span:nth-child(2) { top: 8px; }
.hamburger span:nth-child(3) { top: 16px; }
.mobile-trigger.open .hamburger span:nth-child(1) { top: 8px; transform: rotate(45deg); }
.mobile-trigger.open .hamburger span:nth-child(2) { opacity: 0; }
.mobile-trigger.open .hamburger span:nth-child(3) { top: 8px; transform: rotate(-45deg); }

@media (max-width: 1100px) {
    .mobile-hidden { display: none !important; }
    .desktop-hidden { display: block !important; }
    .mobile-trigger { display: block; }

    .nav-menu-wrapper {
        position: fixed; top: 0; left: 0; width: 100%; height: 100vh;
        background: rgba(255, 255, 255, 0.98); 
        padding-top: 80px; padding-bottom: 40px;
        clip-path: inset(0 0 100% 0); transition: clip-path 0.4s ease;
        overflow-y: auto; -webkit-overflow-scrolling: touch;
    }
    .nav-menu-wrapper.active { clip-path: inset(0 0 0 0); }

    .nav-links { flex-direction: column; gap: 8px; padding: 0 15px; width: 100%; align-items: stretch; }
    .nav-link { padding: 12px; background: #fff; border: 1px solid #f3f4f6; font-size: 0.95rem; justify-content: flex-start; }
    .nav-link.active { background: var(--primary); color: #fff; border-color: var(--primary); }
    .nav-link.active .icon-box, .nav-link.active .anim-pulse, .nav-link.active svg { color: #fff; } /* Force white icons on active mobile */
    
    .logout-link { margin-top: 15px; background: #fef2f2; color: #dc2626; border-color: #fee2e2; justify-content: center; }

    .nav-item { opacity: 0; transform: translateY(10px); transition: 0.3s ease; transition-delay: calc(var(--i) * 0.05s); }
    .nav-menu-wrapper.active .nav-item { opacity: 1; transform: translateY(0); }
}
</style>

<script>
const navToggle = document.getElementById('navToggle');
const navMenu = document.getElementById('navMenu');
const body = document.body;

navToggle.addEventListener('click', (e) => {
    e.stopPropagation();
    navToggle.classList.toggle('open');
    navMenu.classList.toggle('active');
    
    if (navMenu.classList.contains('active')) {
        body.style.overflow = 'hidden'; 
    } else {
        body.style.overflow = '';
    }
});

document.querySelectorAll('.nav-link').forEach(l => {
    l.addEventListener('click', () => {
        navToggle.classList.remove('open');
        navMenu.classList.remove('active');
        body.style.overflow = '';
    });
});

document.addEventListener('click', (e) => {
    if (navMenu.classList.contains('active') && !navMenu.contains(e.target) && !navToggle.contains(e.target)) {
        navToggle.classList.remove('open');
        navMenu.classList.remove('active');
        body.style.overflow = '';
    }
});
</script>