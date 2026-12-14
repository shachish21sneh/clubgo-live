<?php 
require_once 'eventconfig.php';
require_once 'eventmania.php';

// Conditional per-page plugin loading (only load heavy CSS/JS where actually used)
$_adminPage = basename($_SERVER['PHP_SELF'] ?? '');
$_assetVer = '20261214c';

$_adminNeedDataTables = in_array($_adminPage, [
    'list_category.php', 'list_ccode.php', 'list_city.php', 'list_code.php',
    'list_cover.php', 'list_cuisines.php', 'list_facilities.php', 'list_faq.php',
    'list_fcat.php', 'list_gallery.php', 'list_knowfor.php', 'list_menu.php',
    'list_menu_cat.php', 'list_package.php', 'list_package_item.php', 'list_pages.php',
    'list_sponsore.php', 'list_tickets.php', 'list_venue_category.php',
    'list_venue_gallery.php', 'list_venue_menu.php'
], true);

$_adminNeedSelect2 = in_array($_adminPage, [
    'add_cover.php', 'add_events.php', 'add_faq.php', 'add_gallery.php',
    'add_menu.php', 'add_sponsore.php', 'add_type.php', 'add_venue.php',
    'add_venue_gallery.php', 'add_venue_menu.php'
], true);

$_adminNeedSummernote = in_array($_adminPage, [
    'add_blog.php', 'add_ccode.php', 'add_events.php', 'add_pages.php', 'add_venue.php'
], true);

$_adminNeedTagsInput = ($_adminPage === 'edit_payment.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- PAGE TITLE HERE -->
    <title><?php echo htmlspecialchars(($set['webname'] ?? 'ClubGo') . ' Dashboard'); ?></title>

    <!-- FAVICONS ICON -->
    <link rel="shortcut icon" type="image/png" href="<?php echo htmlspecialchars($set['weblogo'] ?? ''); ?>" />

    <!-- Non-blocking Google Fonts (replaces 5 render-blocking CSS @imports) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">

    <!-- Core Icon & Layout CSS (loaded in parallel instead of nested @imports) -->
    <link href="icons-new/fontawesome/css/all.min.css" rel="stylesheet">
    <link href="icons-new/flaticon/flaticon.css" rel="stylesheet">
    <link href="icons-new/flaticon_1/flaticon_1.css" rel="stylesheet">
    <link href="vendor/perfect-scrollbar/css/perfect-scrollbar.css" rel="stylesheet">
    <link href="vendor/metismenu/css/metisMenu.min.css" rel="stylesheet">
    <link href="vendor/toastr/css/toastr.min.css" rel="stylesheet">

    <!-- Page-Specific Plugin CSS (loaded ONLY on pages that need them) -->
    <?php if ($_adminNeedDataTables): ?>
    <link href="vendor/datatables/css/jquery.dataTables.min.css" rel="stylesheet">
    <?php endif; ?>
    <?php if ($_adminNeedSelect2): ?>
    <link href="vendor/select2/select2.min.css" rel="stylesheet">
    <?php endif; ?>
    <?php if ($_adminNeedSummernote): ?>
    <link href="vendor/summernote/summernote-bs4.min.css" rel="stylesheet">
    <?php endif; ?>
    <?php if ($_adminNeedTagsInput): ?>
    <link href="vendor/bootstrap-tagsinput/bootstrap-tagsinput.css" rel="stylesheet">
    <?php endif; ?>

    <!-- Minified Main Admin Style (19 render-blocking @imports removed) -->
    <link href="css/admin-style.min.css?v=<?php echo $_assetVer; ?>" rel="stylesheet">
    <!-- Compact Spacing, Table Density & Icon Status Badges -->
    <link href="css/admin-compact.css?v=<?php echo $_assetVer; ?>" rel="stylesheet">
</head>
<body>

    <!--**********************************
        Main wrapper start (instant paint, no blocking preloader)
    ***********************************-->
    <div id="main-wrapper" class="show">

        <!--**********************************
            Nav header start
        ***********************************-->
        <div class="nav-header">
            <a href="dashboard.php" class="brand-logo" title="<?php echo htmlspecialchars($set['webname'] ?? 'ClubGo'); ?> Admin">
               <img class="adm-brand-logo" src="<?php echo htmlspecialchars(!empty($set['weblogo']) ? $set['weblogo'] : 'images/website/logo-red.svg'); ?>" alt="<?php echo htmlspecialchars($set['webname'] ?? 'ClubGo'); ?>">
            </a>
            <div class="nav-control">
                <div class="hamburger">
                    <span class="line"></span><span class="line"></span><span class="line"></span>
                </div>
            </div>
        </div>
        <!--**********************************
            Nav header end
        ***********************************-->

        <!--**********************************
            Header start
        ***********************************-->
        <div class="header">
            <div class="header-content">
                <nav class="navbar navbar-expand">
                    <div class="collapse navbar-collapse justify-content-between">
                        <div class="header-left"></div>
                        <ul class="navbar-nav header-right">
                            <li class="nav-item dropdown header-profile">
                                <a class="nav-link" href="javascript:void(0);" role="button" data-bs-toggle="dropdown">
                                    <div class="header-info me-3">
                                        <span class="fs-16 font-w600 ">Admin</span>
                                        <small class="text-end fs-14 font-w400">Super Admin</small>
                                    </div>
                                    <img src="images/profile/pic1.jpg" width="20" alt="Admin" loading="lazy" decoding="async"/>
                                </a>
                                <div class="dropdown-menu dropdown-menu-end">
                                    <a href="profile.php" class="dropdown-item ai-icon">
                                        <svg id="icon-user1" xmlns="http://www.w3.org/2000/svg" class="text-primary" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                        <span class="ms-2">Profile </span>
                                    </a>
                                    <a href="logout.php" class="dropdown-item ai-icon">
                                        <svg id="icon-logout" xmlns="http://www.w3.org/2000/svg" class="text-danger" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                                        <span class="ms-2">Logout </span>
                                    </a>
                                </div>
                            </li>
                        </ul>
                    </div>
                </nav>
            </div>
        </div>
