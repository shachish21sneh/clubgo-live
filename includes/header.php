<?php
if (!isset($event)) {
    require_once dirname(__DIR__) . '/include/eventconfig.php';
}

// Fetch Cities
$citiesQuery = $event->query("SELECT * FROM tbl_city WHERE status='A' ORDER BY id ASC");
$cities = [];
while ($c = $citiesQuery->fetch_assoc()) {
    $cities[] = $c;
}

// Fetch Active Country Codes from Admin tbl_code (fallback +91)
$countryCodes = [];
$ccRes = @$event->query("SELECT ccode FROM tbl_code WHERE status=1 ORDER BY (ccode='+91') DESC, id ASC");
if ($ccRes) {
    while ($ccRow = $ccRes->fetch_assoc()) {
        $ccVal = trim((string)($ccRow['ccode'] ?? ''));
        if ($ccVal !== '' && !in_array($ccVal, $countryCodes, true)) {
            $countryCodes[] = $ccVal;
        }
    }
}
if (empty($countryCodes)) {
    $countryCodes = ['+91'];
} elseif (!in_array('+91', $countryCodes, true)) {
    array_unshift($countryCodes, '+91');
}

// Determine Current Selected City
$selectedCityId = isset($_GET['city']) ? (int)$_GET['city'] : (isset($_COOKIE['selected_city_id']) ? (int)$_COOKIE['selected_city_id'] : 1);
$selectedCityName = 'DelhiNCR';
foreach ($cities as $city) {
    if ((int)$city['id'] === $selectedCityId) {
        $selectedCityName = $city['name'];
        break;
    }
}

// Check Logged in User & refresh wallet balance
$loggedInUser = null;
if (!empty($_SESSION['user_id'])) {
    $uRes = $event->query("SELECT * FROM tbl_user WHERE id=" . (int)$_SESSION['user_id'])->fetch_assoc();
    if ($uRes) {
        $loggedInUser = $uRes;
        $_SESSION['user_wallet'] = $uRes['wallet'];
        $_SESSION['user_name'] = $uRes['name'];
    }
}
?>
<?php
$_webName   = $set['webname'] ?? 'ClubGo';
$_seo       = isset($seoMeta) && is_array($seoMeta) ? $seoMeta : [];
$_metaTitle = !empty($_seo['title']) ? $_seo['title'] : ($pageTitle ?? ($_webName . ' - Event Booking & Nightlife Management'));
$_metaDesc  = !empty($_seo['description']) ? $_seo['description'] : ($pageDescription ?? 'Discover and book the best parties, DJ nights, live music, club passes, and nightlife events in your city with ClubGo.');
$_metaKeys  = !empty($_seo['keywords']) ? $_seo['keywords'] : ($pageKeywords ?? '');
$_metaRobot = !empty($_seo['robots']) ? $_seo['robots'] : ($metaRobots ?? 'index, follow');
$_canonUrl  = !empty($_seo['canonical']) ? $_seo['canonical'] : ($canonicalUrl ?? '');
$_ogTitle   = !empty($_seo['og_title']) ? $_seo['og_title'] : ($ogTitle ?? $_metaTitle);
$_ogDesc    = !empty($_seo['og_description']) ? $_seo['og_description'] : ($ogDescription ?? $_metaDesc);
$_ogType    = !empty($_seo['og_type']) ? $_seo['og_type'] : ($ogType ?? 'website');
$_ogImg     = !empty($_seo['og_image']) ? $_seo['og_image'] : ($ogImage ?? '');
if ($_ogImg !== '' && !preg_match('/^https?:\/\//i', $_ogImg)) {
    $_ogImg = cg_absolute_url(ltrim($_ogImg, '/'));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <base href="<?php echo htmlspecialchars(cg_base_path()); ?>">
    <title><?php echo htmlspecialchars($_metaTitle); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($_metaDesc); ?>">
    <?php if ($_metaKeys !== ''): ?>
    <meta name="keywords" content="<?php echo htmlspecialchars($_metaKeys); ?>">
    <?php endif; ?>
    <meta name="robots" content="<?php echo htmlspecialchars($_metaRobot); ?>">
    <?php if ($_canonUrl !== ''): ?>
    <link rel="canonical" href="<?php echo htmlspecialchars($_canonUrl); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($_canonUrl); ?>">
    <?php endif; ?>
    <meta property="og:type" content="<?php echo htmlspecialchars($_ogType); ?>">
    <meta property="og:site_name" content="<?php echo htmlspecialchars($_webName); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($_ogTitle); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($_ogDesc); ?>">
    <?php if ($_ogImg !== ''): ?>
    <meta property="og:image" content="<?php echo htmlspecialchars($_ogImg); ?>">
    <?php endif; ?>
    <meta name="twitter:card" content="<?php echo $_ogImg !== '' ? 'summary_large_image' : 'summary'; ?>">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($_ogTitle); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($_ogDesc); ?>">
    <?php if ($_ogImg !== ''): ?>
    <meta name="twitter:image" content="<?php echo htmlspecialchars($_ogImg); ?>">
    <?php endif; ?>
    <link rel="shortcut icon" type="image/png" href="<?php echo htmlspecialchars(get_image_url($set['weblogo'] ?? 'images/website/clubgoimg.webp')); ?>" />
    
    <!-- Non-blocking Google Fonts (replaces render-blocking @import in frontend.css) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&display=swap" rel="stylesheet">

    <!-- CSS Design System -->
    <link rel="stylesheet" href="css/frontend.css?v=<?php echo @filemtime(__DIR__ . '/../css/frontend.css') ?: '20261214d'; ?>">
</head>
<body>

    <!-- Main Navigation Header -->
    <header class="site-header">
        <div class="container header-container">
            <!-- Left: Brand Logo & Location -->
            <div class="header-left">
                <a href="./" class="brand-logo" id="siteLogo">
                    <img src="<?php echo htmlspecialchars(get_image_url($set['weblogo'] ?? 'images/website/logo-red.svg')); ?>" alt="ClubGo">
                    <span style="display:none; font-weight:800; letter-spacing:-0.5px;">Club<span style="color:var(--primary);">Go</span></span>
                </a>

                <!-- City Selector Pill -->
                <button type="button" class="city-picker-btn" onclick="openModal('cityModal')" id="cityPickerTrigger">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span id="currentCityLabel"><?php echo htmlspecialchars($selectedCityName); ?></span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
            </div>

            <!-- Center: Search Bar -->
            <div class="header-search">
                <svg class="search-icon" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" id="globalSearchInput" placeholder="Search events, clubs, artists, or venues..." autocomplete="off">
                <div class="search-suggestions" id="searchSuggestions"></div>
            </div>

            <!-- Right: Nav Links & User Actions -->
            <div class="header-right">
                <nav class="nav-links">
                    <a href="./" class="nav-link" data-nav="home">Home</a>
                    <a href="events" class="nav-link" data-nav="events">Events</a>
                    <a href="venues" class="nav-link" data-nav="venues">Clubs</a>
                    <a href="news" class="nav-link" data-nav="news">News</a>
                </nav>

                <?php if ($loggedInUser): ?>
                    <!-- Mobile Search Toggle (< 768px) -->
                    <button type="button" class="mobile-icon-btn mobile-search-toggle" id="mobileSearchToggle" aria-label="Search events and clubs">
                        <svg width="19" height="19" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </button>

                    <!-- Wallet Pill -->
                    <a href="wallet" class="wallet-badge-btn" title="Your ClubGo Wallet">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        <span>₹ <?php echo number_format($loggedInUser['wallet'] ?? 0); ?></span>
                    </a>

                    <!-- User Profile Dropdown -->
                    <div class="user-dropdown">
                        <div class="user-profile-trigger">
                            <img src="<?php echo htmlspecialchars(get_image_url($loggedInUser['pro_pic'] ?? 'images/profile/pic1.jpg')); ?>" alt="<?php echo htmlspecialchars($loggedInUser['name']); ?>">
                            <span class="user-trigger-name" style="font-weight:600; font-size:13px; max-width:90px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                <?php echo htmlspecialchars(explode(' ', $loggedInUser['name'])[0]); ?>
                            </span>
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                        <div class="user-dropdown-menu">
                            <div style="padding:10px 14px; border-bottom:1px solid var(--border-light);">
                                <div style="font-weight:700; font-size:14px;"><?php echo htmlspecialchars($loggedInUser['name']); ?></div>
                                <div style="font-size:12px; color:var(--text-muted);"><?php echo htmlspecialchars($loggedInUser['mobile']); ?></div>
                            </div>
                            <a href="my-tickets" class="user-menu-item">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
                                My Bookings / Passes
                            </a>
                            <a href="wallet" class="user-menu-item">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                                ClubGo Wallet
                            </a>
                            <a href="saved" class="user-menu-item">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                                Saved Events
                            </a>
                            <a href="profile" class="user-menu-item">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                Profile Settings
                            </a>
                            <div class="user-menu-divider"></div>
                            <a href="javascript:void(0);" onclick="fetch('auth_handler.php?action=logout').then(() => window.location.reload());" class="user-menu-item text-danger">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                Sign Out
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Mobile Search Toggle (< 768px) -->
                    <button type="button" class="mobile-icon-btn mobile-search-toggle" id="mobileSearchToggle" aria-label="Search events and clubs">
                        <svg width="19" height="19" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </button>

                    <button type="button" class="btn btn-primary btn-sm btn-pill header-auth-btn" onclick="openModal('authModal')" id="loginTriggerBtn">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                        <span class="auth-label-full">Sign In / Register</span>
                        <span class="auth-label-short">Sign In</span>
                    </button>
                <?php endif; ?>

                <!-- Mobile Navigation Drawer Trigger (< 992px) -->
                <button type="button" class="mobile-icon-btn mobile-menu-toggle" id="mobileMenuToggle" aria-label="Open menu">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
            </div>
        </div>

        <!-- Expandable Mobile Search Bar (< 768px) -->
        <div class="mobile-search-bar" id="mobileSearchBar">
            <div class="container">
                <div class="mobile-search-field">
                    <svg class="search-icon" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" id="mobileSearchInput" placeholder="Search events, clubs, DJs, venues..." autocomplete="off">
                    <button type="button" class="mobile-search-close" id="mobileSearchClose" aria-label="Close search">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                    <div class="search-suggestions" id="mobileSearchSuggestions"></div>
                </div>
            </div>
        </div>
    </header>

    <!-- Mobile Slide-Out Navigation Drawer -->
    <div class="mobile-drawer-backdrop" id="mobileDrawerBackdrop"></div>
    <aside class="mobile-nav-drawer" id="mobileNavDrawer" aria-label="Mobile navigation">
        <div class="mobile-drawer-head">
            <a href="./" class="brand-logo">
                <img src="<?php echo htmlspecialchars(get_image_url($set['weblogo'] ?? 'images/website/logo-red.svg')); ?>" alt="ClubGo">
            </a>
            <button type="button" class="modal-close-btn" id="mobileMenuClose" aria-label="Close menu">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="mobile-drawer-body">
            <button type="button" class="mobile-drawer-city" onclick="closeMobileMenu(); openModal('cityModal');">
                <svg width="18" height="18" fill="none" stroke="var(--primary)" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span>City: <strong><?php echo htmlspecialchars($selectedCityName); ?></strong></span>
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="margin-left:auto;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </button>

            <div class="mobile-drawer-section-label">Explore</div>
            <nav class="mobile-drawer-links">
                <a href="./" class="mobile-drawer-link" data-nav="home">Home</a>
                <a href="events" class="mobile-drawer-link" data-nav="events">Upcoming Events</a>
                <a href="venues" class="mobile-drawer-link" data-nav="venues">Clubs &amp; Lounges</a>
                <a href="news" class="mobile-drawer-link" data-nav="news">News</a>
            </nav>

            <div class="mobile-drawer-section-label">Your Account</div>
            <nav class="mobile-drawer-links">
                <?php if ($loggedInUser): ?>
                    <a href="my-tickets" class="mobile-drawer-link" data-nav="tickets">My Bookings / Passes</a>
                    <a href="saved" class="mobile-drawer-link" data-nav="saved">Saved Events &amp; Clubs</a>
                    <a href="wallet" class="mobile-drawer-link">ClubGo Wallet (₹<?php echo number_format($loggedInUser['wallet'] ?? 0); ?>)</a>
                    <a href="profile" class="mobile-drawer-link">Profile Settings</a>
                    <a href="javascript:void(0);" onclick="fetch('auth_handler.php?action=logout').then(() => window.location.reload());" class="mobile-drawer-link text-danger">Sign Out</a>
                <?php else: ?>
                    <button type="button" class="btn btn-primary w-100 btn-pill" onclick="closeMobileMenu(); openModal('authModal');" style="margin-top:6px;">
                        Sign In / Register with OTP
                    </button>
                <?php endif; ?>
            </nav>

            <div class="mobile-drawer-section-label">Support</div>
            <nav class="mobile-drawer-links">
                <a href="page/contact-us" class="mobile-drawer-link">Contact &amp; Support</a>
                <a href="page/privacy-policy" class="mobile-drawer-link">Privacy Policy</a>
                <a href="page/terms-and-conditions" class="mobile-drawer-link">Terms &amp; Conditions</a>
            </nav>
        </div>
    </aside>

    <!-- City Selection Modal -->
    <div class="modal-backdrop" id="cityModal">
        <div class="modal-box">
            <div class="modal-header">
                <div class="modal-title">Select Your City</div>
                <button type="button" class="modal-close-btn" onclick="closeModal('cityModal')">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="modal-body">
                <p style="font-size:13px; color:var(--text-muted); margin-bottom:16px;">Choose your city to discover upcoming events, clubs, and parties near you.</p>
                <div class="city-grid">
                    <?php foreach ($cities as $ct): ?>
                        <button type="button" class="city-card-btn <?php echo ((int)$ct['id'] === $selectedCityId) ? 'active' : ''; ?>" data-city-id="<?php echo $ct['id']; ?>" data-city-name="<?php echo htmlspecialchars($ct['name']); ?>">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            <span><?php echo htmlspecialchars($ct['name']); ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Auth Modal (OTP Sign In, Password Sign In & Sign Up - mirrors mobile app OTP login) -->
    <div class="modal-backdrop" id="authModal">
        <div class="modal-box">
            <div class="modal-header" style="border-bottom:1px solid var(--border-light); padding-bottom:0;">
                <div style="display:flex; gap:14px; overflow-x:auto;">
                    <button type="button" class="tab-btn auth-tab-btn active" data-target="otpLoginPanel">OTP Login</button>
                    <button type="button" class="tab-btn auth-tab-btn" data-target="loginPanel">Password</button>
                    <button type="button" class="tab-btn auth-tab-btn" data-target="registerPanel">Sign Up</button>
                </div>
                <button type="button" class="modal-close-btn" onclick="closeModal('authModal')">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="modal-body">
                <!-- OTP Login Panel (exact mirror of loginwithotp.dart & OtpPopupWidget.dart) -->
                <div class="auth-form-panel" id="otpLoginPanel">
                    <div id="otpErrorMsg" style="display:none; padding:10px 14px; background:var(--danger-subtle); color:var(--danger); border-radius:var(--radius-sm); font-size:13px; font-weight:600; margin-bottom:14px;"></div>
                    <div id="otpInfoMsg" style="display:none; padding:10px 14px; background:var(--success-subtle); color:#065f46; border-radius:var(--radius-sm); font-size:13px; font-weight:600; margin-bottom:14px;"></div>

                    <!-- Step 1: Enter Mobile Number -->
                    <form id="otpSendForm">
                        <p style="font-size:13px; color:var(--text-muted); margin-bottom:16px;">Enter your 10-digit mobile number to receive a one-time verification code, just like the ClubGo app.</p>
                        <div class="form-group">
                            <label class="form-label" for="otpMobileInput">Mobile Number</label>
                            <div style="display:flex; gap:8px;">
                                <select id="otpCcodeInput" aria-label="Country Code" class="form-control" style="width:86px; text-align:center; font-weight:700; flex-shrink:0; padding:0 8px;">
                                    <?php foreach ($countryCodes as $ccOpt): ?>
                                        <option value="<?php echo htmlspecialchars($ccOpt); ?>" <?php echo ($ccOpt === '+91') ? 'selected' : ''; ?>><?php echo htmlspecialchars($ccOpt); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="tel" id="otpMobileInput" name="mobile" autocomplete="tel-national" class="form-control" placeholder="10-digit mobile number" maxlength="10" pattern="[0-9]{10}" required>
                            </div>
                        </div>
                        <label for="otpTermsCheck" style="display:flex; align-items:flex-start; gap:8px; font-size:12px; color:var(--text-muted); margin-bottom:16px; cursor:pointer;">
                            <input type="checkbox" id="otpTermsCheck" checked style="margin-top:2px; accent-color:var(--primary);">
                            <span>I agree to ClubGo's Terms of Service &amp; Privacy Policy.</span>
                        </label>
                        <button type="submit" id="otpSendBtn" class="btn btn-primary btn-block w-100">Send OTP</button>
                    </form>

                    <!-- Step 2: Verify OTP -->
                    <form id="otpVerifyForm" style="display:none;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; font-size:13px;">
                            <span style="color:var(--text-muted);">OTP sent to <strong id="otpDisplayPhone"></strong></span>
                            <button type="button" id="otpChangeNumberBtn" style="background:none; border:none; color:var(--primary); font-weight:700; cursor:pointer; font-size:12px;">Change</button>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="otpCodeInput">Enter 6-Digit OTP</label>
                            <input type="text" id="otpCodeInput" name="otp" autocomplete="one-time-code" class="form-control" placeholder="Enter OTP" maxlength="6" inputmode="numeric" style="letter-spacing:4px; font-size:18px; font-weight:800; text-align:center;" required>
                        </div>
                        <!-- Shown automatically for new numbers -->
                        <div id="otpNewUserFields" style="display:none;">
                            <div class="form-group">
                                <label class="form-label" for="otpNameInput">Full Name (New Account)</label>
                                <input type="text" id="otpNameInput" autocomplete="name" class="form-control" placeholder="e.g. Alex Sharma">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="otpEmailInput">Email Address (Optional)</label>
                                <input type="email" id="otpEmailInput" autocomplete="email" class="form-control" placeholder="e.g. alex@example.com">
                            </div>
                        </div>
                        <button type="submit" id="otpVerifyBtn" class="btn btn-primary btn-block w-100">Verify &amp; Continue</button>
                        <div style="text-align:center; margin-top:12px;">
                            <button type="button" id="otpResendBtn" style="background:none; border:none; color:var(--primary); font-size:13px; font-weight:700; cursor:pointer;">Resend OTP</button>
                        </div>
                    </form>
                </div>

                <!-- Password Login Panel -->
                <div class="auth-form-panel" id="loginPanel" style="display:none;">
                    <div id="loginErrorMsg" style="display:none; padding:10px 14px; background:var(--danger-subtle); color:var(--danger); border-radius:var(--radius-sm); font-size:13px; font-weight:600; margin-bottom:14px;"></div>
                    <form id="userLoginForm">
                        <div class="form-group">
                            <label class="form-label" for="loginMobileInput">Mobile Number or Email</label>
                            <input type="text" id="loginMobileInput" name="mobile" autocomplete="username" class="form-control" placeholder="e.g. 9876543210" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="loginPasswordInput">Password</label>
                            <input type="password" id="loginPasswordInput" name="password" autocomplete="current-password" class="form-control" placeholder="Enter your password" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block w-100" style="margin-top:8px;">Sign In</button>
                    </form>
                </div>

                <!-- Register Panel -->
                <div class="auth-form-panel" id="registerPanel" style="display:none;">
                    <div id="registerErrorMsg" style="display:none; padding:10px 14px; background:var(--danger-subtle); color:var(--danger); border-radius:var(--radius-sm); font-size:13px; font-weight:600; margin-bottom:14px;"></div>
                    <form id="userRegisterForm">
                        <div class="form-group">
                            <label class="form-label" for="regNameInput">Full Name</label>
                            <input type="text" id="regNameInput" name="name" autocomplete="name" class="form-control" placeholder="e.g. Alex Sharma" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="regEmailInput">Email Address</label>
                            <input type="email" id="regEmailInput" name="email" autocomplete="email" class="form-control" placeholder="e.g. alex@example.com" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="regMobileInput">Mobile Number</label>
                            <input type="tel" id="regMobileInput" name="mobile" autocomplete="tel" class="form-control" placeholder="e.g. 9876543210" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="regPasswordInput">Create Password</label>
                            <input type="password" id="regPasswordInput" name="password" autocomplete="new-password" class="form-control" placeholder="Minimum 6 characters" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="regReferralInput">Referral Code (Optional)</label>
                            <input type="text" id="regReferralInput" name="referral" autocomplete="off" class="form-control" placeholder="Enter friend's invite code">
                        </div>
                        <button type="submit" class="btn btn-primary btn-block w-100" style="margin-top:8px;">Create Account</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
