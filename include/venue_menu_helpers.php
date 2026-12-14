<?php
/**
 * Secure Venue Menu Upload & Storage Helpers.
 *
 * - Adds `tbl_veneu.menu_file` idempotently.
 * - Validates uploaded files strictly by extension AND binary MIME signature
 *   (supports PDF, JPG, JPEG, PNG up to 10 MB).
 * - Stores files under `images/venue_menu/` with randomized safe filenames and
 *   an `.htaccess` rule disabling script execution inside the upload directory.
 */

if (!defined('CG_VENUE_MENU_REL_DIR')) {
    define('CG_VENUE_MENU_REL_DIR', 'images/venue_menu/');
}

if (!defined('CG_VENUE_MENU_MAX_BYTES')) {
    define('CG_VENUE_MENU_MAX_BYTES', 10 * 1024 * 1024); // 10 MB
}

if (!function_exists('cg_ensure_venue_menu_column')) {
    /**
     * Idempotently ensure `menu_file` column exists on `tbl_veneu`.
     */
    function cg_ensure_venue_menu_column($conn) {
        static $checked = false;
        if ($checked || !$conn || !($conn instanceof mysqli)) {
            return;
        }
        $checked = true;
        try {
            $res = @$conn->query("SHOW COLUMNS FROM tbl_veneu LIKE 'menu_file'");
            if (!$res || $res->num_rows === 0) {
                @$conn->query("ALTER TABLE tbl_veneu ADD COLUMN menu_file VARCHAR(500) NULL DEFAULT NULL AFTER floor_plan_img");
            }
        } catch (Throwable $e) {
            error_log('cg_ensure_venue_menu_column warning: ' . $e->getMessage());
        }
    }
}

if (!function_exists('cg_ensure_venue_menu_dir')) {
    /**
     * Ensure `images/venue_menu/` exists and contains a hardening `.htaccess`.
     */
    function cg_ensure_venue_menu_dir() {
        $absDir = dirname(__DIR__) . '/' . trim(CG_VENUE_MENU_REL_DIR, '/');
        if (!is_dir($absDir)) {
            @mkdir($absDir, 0755, true);
        }
        $htFile = $absDir . '/.htaccess';
        if (!file_exists($htFile)) {
            $rules = "# Prevent script execution inside uploaded menu files\n"
                . "Options -Indexes -ExecCGI\n"
                . "<FilesMatch \"\\.(php|php[0-9]|phtml|phar|pl|py|jsp|asp|sh|cgi)$\">\n"
                . "  Require all denied\n"
                . "</FilesMatch>\n"
                . "<IfModule mod_php7.c>\n"
                . "  php_flag engine off\n"
                . "</IfModule>\n"
                . "<IfModule mod_php.c>\n"
                . "  php_flag engine off\n"
                . "</IfModule>\n";
            @file_put_contents($htFile, $rules);
        }
        return $absDir;
    }
}

if (!function_exists('cg_detect_file_mime')) {
    /**
     * Detect real MIME type using fileinfo with magic-byte fallback.
     */
    function cg_detect_file_mime($tmpPath) {
        if (!is_string($tmpPath) || $tmpPath === '' || !is_readable($tmpPath)) {
            return '';
        }
        if (function_exists('finfo_open')) {
            $fi = @finfo_open(FILEINFO_MIME_TYPE);
            if ($fi) {
                $mime = @finfo_file($fi, $tmpPath);
                @finfo_close($fi);
                if (is_string($mime) && $mime !== '') {
                    return strtolower(trim($mime));
                }
            }
        }
        $fh = @fopen($tmpPath, 'rb');
        if (!$fh) {
            return '';
        }
        $head = (string)@fread($fh, 12);
        @fclose($fh);
        if (strncmp($head, '%PDF-', 5) === 0) {
            return 'application/pdf';
        }
        if (strncmp($head, "\xFF\xD8\xFF", 3) === 0) {
            return 'image/jpeg';
        }
        if (strncmp($head, "\x89PNG\r\n\x1A\n", 8) === 0) {
            return 'image/png';
        }
        if (strlen($head) >= 12 && strncmp($head, 'RIFF', 4) === 0 && substr($head, 8, 4) === 'WEBP') {
            return 'image/webp';
        }
        return '';
    }
}

if (!function_exists('cg_validate_venue_menu_file')) {
    /**
     * Validate a PHP $_FILES entry for Venue Menu upload (PDF, JPG, JPEG, PNG <= 10 MB).
     *
     * @param array $file
     * @return array{valid:bool,ext?:string,mime?:string,message?:string}
     */
    function cg_validate_venue_menu_file(array $file) {
        $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            return ['valid' => false, 'message' => 'Uploaded menu file exceeds the maximum allowed size (10 MB).'];
        }
        if ($err !== UPLOAD_ERR_OK) {
            return ['valid' => false, 'message' => 'Menu file upload failed (error code ' . $err . '). Please try again.'];
        }

        $origName = (string)($file['name'] ?? '');
        $tmpPath  = (string)($file['tmp_name'] ?? '');
        $size     = (int)($file['size'] ?? 0);

        if ($size <= 0 || $tmpPath === '' || !is_file($tmpPath)) {
            return ['valid' => false, 'message' => 'Uploaded menu file is empty or unreadable.'];
        }
        if ($size > CG_VENUE_MENU_MAX_BYTES) {
            return ['valid' => false, 'message' => 'Menu file is too large. Maximum allowed size is 10 MB.'];
        }

        $ext = strtolower((string)pathinfo($origName, PATHINFO_EXTENSION));
        $allowedMap = [
            'pdf'  => ['application/pdf', 'application/x-pdf'],
            'jpg'  => ['image/jpeg', 'image/pjpeg'],
            'jpeg' => ['image/jpeg', 'image/pjpeg'],
            'png'  => ['image/png'],
        ];

        if (!isset($allowedMap[$ext])) {
            return ['valid' => false, 'message' => 'Unsupported menu format. Please upload a PDF, JPG, JPEG, or PNG file.'];
        }

        $mime = cg_detect_file_mime($tmpPath);
        if ($mime === '' || !in_array($mime, $allowedMap[$ext], true)) {
            return ['valid' => false, 'message' => 'Invalid file contents. File must be a valid PDF, JPG, JPEG, or PNG document.'];
        }

        return ['valid' => true, 'ext' => $ext, 'mime' => $mime];
    }
}

if (!function_exists('cg_handle_venue_menu_upload')) {
    /**
     * Validate and securely move an uploaded Venue Menu file into `images/venue_menu/`.
     *
     * @param array $file
     * @return array{ok:bool,path?:string,ext?:string,message?:string}
     */
    function cg_handle_venue_menu_upload(array $file) {
        $check = cg_validate_venue_menu_file($file);
        if (!$check['valid']) {
            return ['ok' => false, 'message' => $check['message']];
        }

        $absDir = cg_ensure_venue_menu_dir();
        if (!is_dir($absDir) || !is_writable($absDir)) {
            return ['ok' => false, 'message' => 'Menu storage directory is not writable on the server.'];
        }

        try {
            $rand = bin2hex(random_bytes(8));
        } catch (Throwable $e) {
            $rand = uniqid('', true);
            $rand = preg_replace('/[^a-zA-Z0-9]/', '', $rand);
        }

        $safeFileName = 'menu_' . date('Ymd_His') . '_' . $rand . '.' . $check['ext'];
        $destPath = $absDir . '/' . $safeFileName;

        $tmpPath = (string)$file['tmp_name'];
        $moved = is_uploaded_file($tmpPath)
            ? @move_uploaded_file($tmpPath, $destPath)
            : @rename($tmpPath, $destPath);

        if (!$moved || !is_file($destPath)) {
            return ['ok' => false, 'message' => 'Failed to store the uploaded menu file securely.'];
        }

        @chmod($destPath, 0644);
        return [
            'ok'   => true,
            'path' => CG_VENUE_MENU_REL_DIR . $safeFileName,
            'ext'  => $check['ext'],
        ];
    }
}

if (!function_exists('cg_delete_venue_menu_file')) {
    /**
     * Safely delete an uploaded menu file strictly within `images/venue_menu/`.
     */
    function cg_delete_venue_menu_file($relPath) {
        $clean = ltrim(str_replace('\\', '/', trim((string)$relPath)), '/');
        if ($clean === '' || strpos($clean, CG_VENUE_MENU_REL_DIR) !== 0) {
            return false;
        }
        $baseDir = realpath(dirname(__DIR__) . '/' . trim(CG_VENUE_MENU_REL_DIR, '/'));
        $target  = realpath(dirname(__DIR__) . '/' . $clean);
        if ($baseDir === false || $target === false) {
            return false;
        }
        $normBase = rtrim(str_replace('\\', '/', $baseDir), '/') . '/';
        $normTarget = str_replace('\\', '/', $target);
        if (strpos($normTarget, $normBase) !== 0 || !is_file($target)) {
            return false;
        }
        return @unlink($target);
    }
}

if (!function_exists('cg_venue_menu_info')) {
    /**
     * Return structured metadata & URLs for a venue's uploaded `menu_file` column value.
     */
    function cg_venue_menu_info($menuPath) {
        $raw = trim((string)($menuPath ?? ''));
        if ($raw === '') {
            return [
                'exists'       => false,
                'path'         => '',
                'url'          => '',
                'absolute_url' => '',
                'ext'          => '',
                'file_type'    => '',
                'is_pdf'       => false,
                'is_image'     => false,
                'filename'     => '',
            ];
        }

        $cleanPath = preg_match('/^https?:\/\//i', $raw) ? $raw : ltrim($raw, '/');
        $ext = strtolower((string)pathinfo((string)parse_url($cleanPath, PHP_URL_PATH), PATHINFO_EXTENSION));
        $isPdf = ($ext === 'pdf');
        $isImg = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
        $url = function_exists('get_image_url') ? get_image_url($cleanPath, '') : $cleanPath;
        $absUrl = preg_match('/^https?:\/\//i', $cleanPath)
            ? $cleanPath
            : (function_exists('cg_absolute_url') ? cg_absolute_url($cleanPath) : $url);

        return [
            'exists'       => true,
            'path'         => $cleanPath,
            'url'          => $url,
            'absolute_url' => $absUrl,
            'ext'          => $ext,
            'file_type'    => $isPdf ? 'pdf' : ($isImg ? 'image' : $ext),
            'is_pdf'       => $isPdf,
            'is_image'     => $isImg,
            'filename'     => basename((string)parse_url($cleanPath, PHP_URL_PATH)),
        ];
    }
}

/* =========================================================================
 * Categorized Multi-Photo Albums (Menu: Food/Bar/Drinks & Dress Code: Men/Women)
 * ========================================================================= */

if (!function_exists('cg_ensure_dress_code_tables')) {
    /**
     * Idempotently create `tbl_event_dress_code` and `tbl_venue_dress_code`.
     */
    function cg_ensure_dress_code_tables($conn) {
        static $checked = false;
        if ($checked || !$conn || !($conn instanceof mysqli)) {
            return;
        }
        $checked = true;
        try {
            @$conn->query("CREATE TABLE IF NOT EXISTS `tbl_event_dress_code` (
                `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `eid` INT(11) NOT NULL,
                `category` VARCHAR(100) NOT NULL DEFAULT 'General',
                `img` VARCHAR(500) NOT NULL,
                `sort_order` INT(11) NOT NULL DEFAULT 0,
                `status` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_eid_status` (`eid`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            @$conn->query("CREATE TABLE IF NOT EXISTS `tbl_venue_dress_code` (
                `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `vid` INT(11) NOT NULL,
                `category` VARCHAR(100) NOT NULL DEFAULT 'General',
                `img` VARCHAR(500) NOT NULL,
                `sort_order` INT(11) NOT NULL DEFAULT 0,
                `status` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_vid_status` (`vid`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (Throwable $e) {
            error_log('cg_ensure_dress_code_tables warning: ' . $e->getMessage());
        }
    }
}

if (!function_exists('cg_ensure_album_dir')) {
    /**
     * Ensure an image album upload directory exists and blocks PHP execution.
     */
    function cg_ensure_album_dir($relDir) {
        $cleanRel = trim(str_replace('\\', '/', (string)$relDir), '/');
        $absDir = dirname(__DIR__) . '/' . $cleanRel;
        if (!is_dir($absDir)) {
            @mkdir($absDir, 0755, true);
        }
        $htFile = $absDir . '/.htaccess';
        if (!file_exists($htFile)) {
            $rules = "# Prevent script execution inside uploaded album images\n"
                . "Options -Indexes -ExecCGI\n"
                . "<FilesMatch \"\\.(php|php[0-9]|phtml|phar|pl|py|jsp|asp|sh|cgi)$\">\n"
                . "  Require all denied\n"
                . "</FilesMatch>\n"
                . "<IfModule mod_php7.c>\n"
                . "  php_flag engine off\n"
                . "</IfModule>\n"
                . "<IfModule mod_php.c>\n"
                . "  php_flag engine off\n"
                . "</IfModule>\n";
            @file_put_contents($htFile, $rules);
        }
        return $absDir;
    }
}

if (!function_exists('cg_normalize_files_array')) {
    /**
     * Normalize a single or multiple $_FILES entry into a flat list of file arrays.
     */
    function cg_normalize_files_array($filesField) {
        if (!is_array($filesField) || !isset($filesField['name'])) {
            return [];
        }
        $list = [];
        if (is_array($filesField['name'])) {
            $count = count($filesField['name']);
            for ($i = 0; $i < $count; $i++) {
                $name = (string)($filesField['name'][$i] ?? '');
                $err  = (int)($filesField['error'][$i] ?? UPLOAD_ERR_NO_FILE);
                if ($name === '' && $err === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $list[] = [
                    'name'     => $name,
                    'type'     => (string)($filesField['type'][$i] ?? ''),
                    'tmp_name' => (string)($filesField['tmp_name'][$i] ?? ''),
                    'error'    => $err,
                    'size'     => (int)($filesField['size'][$i] ?? 0),
                ];
            }
        } else {
            $name = (string)($filesField['name'] ?? '');
            $err  = (int)($filesField['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($name !== '' || $err !== UPLOAD_ERR_NO_FILE) {
                $list[] = $filesField;
            }
        }
        return $list;
    }
}

if (!function_exists('cg_validate_album_image')) {
    /**
     * Validate an album photo (JPG, JPEG, PNG, WEBP <= 10 MB) by extension + MIME signature.
     */
    function cg_validate_album_image(array $file) {
        $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            return ['valid' => false, 'message' => 'Image "' . basename((string)($file['name'] ?? '')) . '" exceeds the 10 MB size limit.'];
        }
        if ($err !== UPLOAD_ERR_OK) {
            return ['valid' => false, 'message' => 'Image upload failed (code ' . $err . '). Please try again.'];
        }
        $origName = (string)($file['name'] ?? '');
        $tmpPath  = (string)($file['tmp_name'] ?? '');
        $size     = (int)($file['size'] ?? 0);
        if ($size <= 0 || $tmpPath === '' || !is_file($tmpPath)) {
            return ['valid' => false, 'message' => 'Uploaded image "' . basename($origName) . '" is empty or unreadable.'];
        }
        if ($size > CG_VENUE_MENU_MAX_BYTES) {
            return ['valid' => false, 'message' => 'Image "' . basename($origName) . '" exceeds the 10 MB limit.'];
        }
        $ext = strtolower((string)pathinfo($origName, PATHINFO_EXTENSION));
        $allowedMap = [
            'jpg'  => ['image/jpeg', 'image/pjpeg'],
            'jpeg' => ['image/jpeg', 'image/pjpeg'],
            'png'  => ['image/png'],
            'webp' => ['image/webp'],
        ];
        if (!isset($allowedMap[$ext])) {
            return ['valid' => false, 'message' => 'Unsupported photo format for "' . basename($origName) . '". Allowed: JPG, JPEG, PNG, WEBP.'];
        }
        $mime = cg_detect_file_mime($tmpPath);
        if ($mime === '' || !in_array($mime, $allowedMap[$ext], true)) {
            return ['valid' => false, 'message' => 'Invalid image contents for "' . basename($origName) . '".'];
        }
        return ['valid' => true, 'ext' => $ext, 'mime' => $mime];
    }
}

if (!function_exists('cg_handle_album_image_upload')) {
    /**
     * Validate and store an album image safely into the requested relative directory.
     */
    function cg_handle_album_image_upload(array $file, $relDir = 'images/menu/', $prefix = 'menu') {
        $check = cg_validate_album_image($file);
        if (!$check['valid']) {
            return ['ok' => false, 'message' => $check['message']];
        }
        $cleanRel = trim(str_replace('\\', '/', (string)$relDir), '/') . '/';
        $absDir = cg_ensure_album_dir($cleanRel);
        if (!is_dir($absDir) || !is_writable($absDir)) {
            return ['ok' => false, 'message' => 'Upload directory "' . $cleanRel . '" is not writable.'];
        }
        try {
            $rand = bin2hex(random_bytes(8));
        } catch (Throwable $e) {
            $rand = preg_replace('/[^a-zA-Z0-9]/', '', uniqid('', true));
        }
        $safePrefix = preg_replace('/[^a-z0-9_-]/i', '', (string)$prefix) ?: 'img';
        $safeName = $safePrefix . '_' . date('Ymd_His') . '_' . $rand . '.' . $check['ext'];
        $destPath = $absDir . '/' . $safeName;
        $tmpPath = (string)$file['tmp_name'];
        $moved = is_uploaded_file($tmpPath)
            ? @move_uploaded_file($tmpPath, $destPath)
            : @rename($tmpPath, $destPath);

        if (!$moved || !is_file($destPath)) {
            return ['ok' => false, 'message' => 'Failed to save uploaded image "' . basename((string)($file['name'] ?? '')) . '".'];
        }
        @chmod($destPath, 0644);
        return [
            'ok'   => true,
            'path' => $cleanRel . $safeName,
            'ext'  => $check['ext'],
        ];
    }
}

if (!function_exists('cg_delete_album_image_file')) {
    /**
     * Safely unlink an album photo strictly inside permitted image directories.
     */
    function cg_delete_album_image_file($relPath, array $allowedDirs = ['images/menu/', 'images/dress/', 'images/venue_menu/', 'images/event/', 'images/cover/', 'images/gallery/', 'images/floor/']) {
        $clean = ltrim(str_replace('\\', '/', trim((string)$relPath)), '/');
        if ($clean === '') {
            return false;
        }
        $matchedDir = null;
        foreach ($allowedDirs as $d) {
            $normD = trim(str_replace('\\', '/', $d), '/') . '/';
            if (strpos($clean, $normD) === 0) {
                $matchedDir = $normD;
                break;
            }
        }
        if ($matchedDir === null) {
            return false;
        }
        $baseDir = realpath(dirname(__DIR__) . '/' . rtrim($matchedDir, '/'));
        $target  = realpath(dirname(__DIR__) . '/' . $clean);
        if ($baseDir === false || $target === false) {
            return false;
        }
        $normBase   = rtrim(str_replace('\\', '/', $baseDir), '/') . '/';
        $normTarget = str_replace('\\', '/', $target);
        if (strpos($normTarget, $normBase) !== 0 || !is_file($target)) {
            return false;
        }
        return @unlink($target);
    }
}

if (!function_exists('cg_resolve_or_create_menu_category')) {
    /**
     * Resolve a menu category name (e.g. "Food", "Bar", "Drinks") to a `menu_category.id`,
     * matching existing titles case-insensitively or creating a new active category if needed.
     */
    function cg_resolve_or_create_menu_category($conn, $rawLabel) {
        if (!$conn || !($conn instanceof mysqli)) {
            return 0;
        }
        $label = trim(preg_replace('/\s+/', ' ', (string)$rawLabel));
        if ($label === '') {
            $label = 'Menu';
        }
        $label = mb_substr($label, 0, 80);

        // If numeric ID was passed directly, verify it exists
        if (ctype_digit($label) && (int)$label > 0) {
            $idCheck = (int)$label;
            $r = @$conn->query("SELECT id FROM menu_category WHERE id = $idCheck LIMIT 1");
            if ($r && $r->num_rows > 0) {
                return $idCheck;
            }
        }

        $esc = $conn->real_escape_string($label);
        $res = @$conn->query("SELECT id FROM menu_category WHERE LOWER(TRIM(title)) = LOWER('$esc') LIMIT 1");
        if ($res && ($row = $res->fetch_assoc())) {
            return (int)$row['id'];
        }

        // Also try matching e.g. "Food" <-> "Food Menu" or "Bar" <-> "BAR Menu"
        $altLabel = preg_match('/\bmenu$/i', $label)
            ? trim(preg_replace('/\s+menu$/i', '', $label))
            : ($label . ' Menu');
        $escAlt = $conn->real_escape_string($altLabel);
        $resAlt = @$conn->query("SELECT id FROM menu_category WHERE LOWER(TRIM(title)) = LOWER('$escAlt') LIMIT 1");
        if ($resAlt && ($row = $resAlt->fetch_assoc())) {
            return (int)$row['id'];
        }

        // Create new category cleanly
        $stmt = $conn->prepare("INSERT INTO menu_category (title, status) VALUES (?, 1)");
        if ($stmt) {
            $stmt->bind_param('s', $label);
            if ($stmt->execute()) {
                $newId = (int)$conn->insert_id;
                $stmt->close();
                return $newId;
            }
            $stmt->close();
        }
        return 0;
    }
}

if (!function_exists('cg_get_menu_category_presets')) {
    /**
     * Return active menu categories from DB merged with helpful default presets (Food, Bar, Drinks, Desserts).
     */
    function cg_get_menu_category_presets($conn) {
        $list = [];
        $seen = [];
        if ($conn && ($conn instanceof mysqli)) {
            $res = @$conn->query("SELECT id, title FROM menu_category WHERE status = 1 ORDER BY id ASC");
            if ($res) {
                while ($r = $res->fetch_assoc()) {
                    $t = trim((string)($r['title'] ?? ''));
                    if ($t !== '') {
                        $norm = strtolower(preg_replace('/\s+menu$/i', '', $t));
                        $seen[$norm] = true;
                        $list[] = $t;
                    }
                }
            }
        }
        foreach (['Food', 'Bar', 'Drinks', 'Desserts', 'Shisha & Hookah'] as $preset) {
            $norm = strtolower($preset);
            if (!isset($seen[$norm])) {
                $seen[$norm] = true;
                $list[] = $preset;
            }
        }
        return $list;
    }
}

if (!function_exists('cg_group_media_albums')) {
    /**
     * Group flat media rows into Zomato-style stacked album objects.
     *
     * @param array  $rows    Array of associative rows containing category & image path
     * @param string $catKey  Key for category title
     * @param string $imgKey  Key for image path
     * @param string $idKey   Optional key for row ID
     * @return array<int, array{category:string,count:int,cover_img:string,images:array<int,string>,items:array<int,array{id:int,img:string}>}>
     */
    function cg_group_media_albums(array $rows, $catKey = 'category', $imgKey = 'img', $idKey = 'id') {
        $map = [];
        foreach ($rows as $row) {
            $img = trim((string)($row[$imgKey] ?? ''));
            if ($img === '') {
                continue;
            }
            $cat = trim((string)($row[$catKey] ?? ''));
            if ($cat === '') {
                $cat = 'General';
            }
            $normKey = strtolower($cat);
            if (!isset($map[$normKey])) {
                $map[$normKey] = [
                    'category'  => $cat,
                    'count'     => 0,
                    'cover_img' => $img,
                    'images'    => [],
                    'items'     => [],
                ];
            }
            $map[$normKey]['images'][] = $img;
            $map[$normKey]['items'][] = [
                'id'  => (int)($row[$idKey] ?? 0),
                'img' => $img,
            ];
            $map[$normKey]['count'] = count($map[$normKey]['images']);
        }
        return array_values($map);
    }
}

if (!function_exists('cg_fetch_venue_menu_albums')) {
    /**
     * Fetch grouped Venue Menu albums + flat rows for APIs, Website, and Admin.
     */
    function cg_fetch_venue_menu_albums($conn, $vid, $activeOnly = true) {
        $vid = (int)$vid;
        $flat = [];
        if ($vid <= 0 || !$conn || !($conn instanceof mysqli)) {
            return ['albums' => [], 'flat' => []];
        }
        $statusSql = $activeOnly ? "AND vm.status = 1" : "";
        $sql = "SELECT vm.id, vm.img, vm.menu_cat_id, COALESCE(mc.title, 'Menu') AS menu_category_title
                FROM tbl_venue_menu vm
                LEFT JOIN menu_category mc ON vm.menu_cat_id = mc.id
                WHERE vm.vid = $vid $statusSql
                ORDER BY vm.menu_cat_id ASC, vm.id ASC";
        $res = @$conn->query($sql);
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $flat[] = [
                    'id'         => (int)$r['id'],
                    'menu_id'    => (string)$r['id'],
                    'menu_img'   => (string)$r['img'],
                    'menu_title' => (string)($r['menu_category_title'] ?: 'Menu'),
                    'cat_id'     => (int)($r['menu_cat_id'] ?? 0),
                ];
            }
        }
        $albums = cg_group_media_albums($flat, 'menu_title', 'menu_img', 'id');
        return ['albums' => $albums, 'flat' => $flat];
    }
}

if (!function_exists('cg_fetch_event_menu_albums')) {
    /**
     * Fetch grouped Event Menu albums + flat rows for APIs, Website, and Admin.
     */
    function cg_fetch_event_menu_albums($conn, $eid, $activeOnly = true) {
        $eid = (int)$eid;
        $flat = [];
        if ($eid <= 0 || !$conn || !($conn instanceof mysqli)) {
            return ['albums' => [], 'flat' => []];
        }
        $statusSql = $activeOnly ? "AND vm.status = 1" : "";
        $sql = "SELECT vm.id, vm.img, vm.menu_cat_id, COALESCE(mc.title, 'Menu') AS menu_category_title
                FROM tbl_menu vm
                LEFT JOIN menu_category mc ON vm.menu_cat_id = mc.id
                WHERE vm.eid = $eid $statusSql
                ORDER BY vm.menu_cat_id ASC, vm.id ASC";
        $res = @$conn->query($sql);
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $flat[] = [
                    'id'         => (int)$r['id'],
                    'menu_id'    => (string)$r['id'],
                    'menu_img'   => (string)$r['img'],
                    'menu_title' => (string)($r['menu_category_title'] ?: 'Menu'),
                    'cat_id'     => (int)($r['menu_cat_id'] ?? 0),
                ];
            }
        }
        $albums = cg_group_media_albums($flat, 'menu_title', 'menu_img', 'id');
        return ['albums' => $albums, 'flat' => $flat];
    }
}

if (!function_exists('cg_fetch_event_dress_albums')) {
    /**
     * Fetch grouped Event Dress Code albums (Men, Women, etc.), falling back seamlessly to legacy `tbl_event.dress_img`.
     */
    function cg_fetch_event_dress_albums($conn, $eid, $legacyDressImg = '', $activeOnly = true) {
        $eid = (int)$eid;
        $flat = [];
        if ($conn && ($conn instanceof mysqli)) {
            cg_ensure_dress_code_tables($conn);
            if ($eid > 0) {
                $statusSql = $activeOnly ? "AND status = 1" : "";
                $res = @$conn->query("SELECT id, category, img FROM tbl_event_dress_code WHERE eid = $eid $statusSql ORDER BY sort_order ASC, id ASC");
                if ($res) {
                    while ($r = $res->fetch_assoc()) {
                        $flat[] = [
                            'id'          => (int)$r['id'],
                            'dress_id'    => (string)$r['id'],
                            'dress_img'   => (string)$r['img'],
                            'dress_title' => trim((string)($r['category'] ?? '')) ?: 'General',
                        ];
                    }
                }
            }
        }
        // Include legacy single `dress_img` if not already in the table
        $legacy = trim((string)$legacyDressImg);
        if ($legacy !== '') {
            $alreadyIncluded = false;
            foreach ($flat as $item) {
                if (trim((string)$item['dress_img']) === $legacy) {
                    $alreadyIncluded = true;
                    break;
                }
            }
            if (!$alreadyIncluded) {
                array_unshift($flat, [
                    'id'          => 0,
                    'dress_id'    => '0',
                    'dress_img'   => $legacy,
                    'dress_title' => 'Dress Code',
                ]);
            }
        }
        $albums = cg_group_media_albums($flat, 'dress_title', 'dress_img', 'id');
        return ['albums' => $albums, 'flat' => $flat];
    }
}

if (!function_exists('cg_fetch_venue_dress_albums')) {
    /**
     * Fetch grouped Venue Dress Code albums (Men, Women, etc.).
     */
    function cg_fetch_venue_dress_albums($conn, $vid, $activeOnly = true) {
        $vid = (int)$vid;
        $flat = [];
        if ($vid <= 0 || !$conn || !($conn instanceof mysqli)) {
            return ['albums' => [], 'flat' => []];
        }
        cg_ensure_dress_code_tables($conn);
        $statusSql = $activeOnly ? "AND status = 1" : "";
        $res = @$conn->query("SELECT id, category, img FROM tbl_venue_dress_code WHERE vid = $vid $statusSql ORDER BY sort_order ASC, id ASC");
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $flat[] = [
                    'id'          => (int)$r['id'],
                    'dress_id'    => (string)$r['id'],
                    'dress_img'   => (string)$r['img'],
                    'dress_title' => trim((string)($r['category'] ?? '')) ?: 'General',
                ];
            }
        }
        $albums = cg_group_media_albums($flat, 'dress_title', 'dress_img', 'id');
        return ['albums' => $albums, 'flat' => $flat];
    }
}

if (!function_exists('cg_process_categorized_album_uploads')) {
    /**
     * Process dynamic categorized multi-photo album uploads from admin forms.
     *
     * Expects POST keys `{fieldPrefix}_keys[]`, `{fieldPrefix}_cat[key]`, and FILES `{fieldPrefix}_files_{key}[]`.
     *
     * @param mysqli $conn
     * @param string $entityType  'venue_menu' | 'event_menu' | 'event_dress' | 'venue_dress'
     * @param int    $entityId    Venue ID or Event ID
     * @param string $fieldPrefix 'menu_album' | 'dress_album'
     * @param array  $postData
     * @param array  $filesData
     * @return array{ok:bool,uploaded:int,first_path:string,message?:string}
     */
    function cg_process_categorized_album_uploads($conn, $entityType, $entityId, $fieldPrefix, array $postData, array $filesData) {
        $entityId = (int)$entityId;
        if ($entityId <= 0 || !$conn || !($conn instanceof mysqli)) {
            return ['ok' => true, 'uploaded' => 0, 'first_path' => ''];
        }

        $keys = $postData[$fieldPrefix . '_keys'] ?? [];
        $cats = $postData[$fieldPrefix . '_cat'] ?? [];
        if (!is_array($keys) || empty($keys)) {
            return ['ok' => true, 'uploaded' => 0, 'first_path' => ''];
        }

        $isMenu  = in_array($entityType, ['venue_menu', 'event_menu'], true);
        $isDress = in_array($entityType, ['event_dress', 'venue_dress'], true);
        if (!$isMenu && !$isDress) {
            return ['ok' => true, 'uploaded' => 0, 'first_path' => ''];
        }
        if ($isDress) {
            cg_ensure_dress_code_tables($conn);
        }

        $relDir = $isMenu ? 'images/menu/' : 'images/dress/';
        $prefix = $isMenu ? 'menu' : 'dress';

        // 1. Validate ALL uploaded files first before writing DB rows
        $pending = [];
        foreach ($keys as $rawKey) {
            $k = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$rawKey);
            if ($k === '') {
                continue;
            }
            $fileField = $fieldPrefix . '_files_' . $k;
            if (empty($filesData[$fileField])) {
                continue;
            }
            $normalized = cg_normalize_files_array($filesData[$fileField]);
            if (empty($normalized)) {
                continue;
            }
            $catLabel = trim((string)(is_array($cats) ? ($cats[$k] ?? '') : ''));
            if ($catLabel === '') {
                $catLabel = $isMenu ? 'Food' : 'General';
            }
            foreach ($normalized as $f) {
                $check = cg_validate_album_image($f);
                if (!$check['valid']) {
                    return ['ok' => false, 'uploaded' => 0, 'first_path' => '', 'message' => $check['message']];
                }
                $pending[] = [
                    'category' => $catLabel,
                    'file'     => $f,
                ];
            }
        }

        if (empty($pending)) {
            return ['ok' => true, 'uploaded' => 0, 'first_path' => ''];
        }

        // 2. Move files and insert rows
        $uploadedPaths = [];
        $uploadedCount = 0;
        foreach ($pending as $idx => $item) {
            $up = cg_handle_album_image_upload($item['file'], $relDir, $prefix);
            if (!$up['ok']) {
                foreach ($uploadedPaths as $p) {
                    cg_delete_album_image_file($p);
                }
                return ['ok' => false, 'uploaded' => 0, 'first_path' => '', 'message' => $up['message']];
            }
            $savedPath = $up['path'];
            $uploadedPaths[] = $savedPath;

            if ($entityType === 'venue_menu') {
                $catId = cg_resolve_or_create_menu_category($conn, $item['category']);
                $stmt = $conn->prepare("INSERT INTO tbl_venue_menu (img, status, vid, menu_cat_id) VALUES (?, 1, ?, ?)");
                if ($stmt) {
                    $stmt->bind_param('sii', $savedPath, $entityId, $catId);
                    $stmt->execute();
                    $stmt->close();
                    $uploadedCount++;
                }
            } elseif ($entityType === 'event_menu') {
                $catId = cg_resolve_or_create_menu_category($conn, $item['category']);
                $stmt = $conn->prepare("INSERT INTO tbl_menu (img, status, eid, menu_cat_id) VALUES (?, 1, ?, ?)");
                if ($stmt) {
                    $stmt->bind_param('sii', $savedPath, $entityId, $catId);
                    $stmt->execute();
                    $stmt->close();
                    $uploadedCount++;
                }
            } elseif ($entityType === 'event_dress') {
                $catClean = mb_substr(trim((string)$item['category']), 0, 100);
                $stmt = $conn->prepare("INSERT INTO tbl_event_dress_code (eid, category, img, sort_order, status) VALUES (?, ?, ?, ?, 1)");
                if ($stmt) {
                    $stmt->bind_param('issi', $entityId, $catClean, $savedPath, $idx);
                    $stmt->execute();
                    $stmt->close();
                    $uploadedCount++;
                }
            } elseif ($entityType === 'venue_dress') {
                $catClean = mb_substr(trim((string)$item['category']), 0, 100);
                $stmt = $conn->prepare("INSERT INTO tbl_venue_dress_code (vid, category, img, sort_order, status) VALUES (?, ?, ?, ?, 1)");
                if ($stmt) {
                    $stmt->bind_param('issi', $entityId, $catClean, $savedPath, $idx);
                    $stmt->execute();
                    $stmt->close();
                    $uploadedCount++;
                }
            }
        }

        return [
            'ok'         => true,
            'uploaded'   => $uploadedCount,
            'first_path' => $uploadedPaths[0] ?? '',
        ];
    }
}

if (!function_exists('cg_ensure_event_floor_plan_table')) {
    /**
     * Idempotently create `tbl_event_floor_plan` for storing multiple floor plan photos per event.
     */
    function cg_ensure_event_floor_plan_table($conn) {
        static $checked = false;
        if ($checked || !$conn || !($conn instanceof mysqli)) {
            return;
        }
        $checked = true;
        try {
            @$conn->query("CREATE TABLE IF NOT EXISTS `tbl_event_floor_plan` (
                `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `eid` INT(11) NOT NULL,
                `img` VARCHAR(500) NOT NULL,
                `sort_order` INT(11) NOT NULL DEFAULT 0,
                `status` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_eid_status` (`eid`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (Throwable $e) {
            error_log('cg_ensure_event_floor_plan_table warning: ' . $e->getMessage());
        }
    }
}

if (!function_exists('cg_fetch_event_floor_plans')) {
    /**
     * Fetch all floor plan photos for an event, including legacy `tbl_event.floor_img` without duplicates.
     */
    function cg_fetch_event_floor_plans($conn, $eid, $legacyFloorImg = '', $activeOnly = true) {
        $eid = (int)$eid;
        $items = [];
        $images = [];
        $seen = [];

        if ($conn && ($conn instanceof mysqli)) {
            cg_ensure_event_floor_plan_table($conn);
            if ($eid > 0) {
                $statusSql = $activeOnly ? "AND status = 1" : "";
                $res = @$conn->query("SELECT id, img FROM tbl_event_floor_plan WHERE eid = $eid $statusSql ORDER BY sort_order ASC, id ASC");
                if ($res) {
                    while ($r = $res->fetch_assoc()) {
                        $p = trim((string)($r['img'] ?? ''));
                        if ($p !== '' && !isset($seen[$p])) {
                            $seen[$p] = true;
                            $items[] = ['id' => (int)$r['id'], 'img' => $p];
                            $images[] = $p;
                        }
                    }
                }
            }
        }

        $legacy = trim((string)$legacyFloorImg);
        if ($legacy !== '' && !isset($seen[$legacy])) {
            array_unshift($items, ['id' => 0, 'img' => $legacy]);
            array_unshift($images, $legacy);
        }

        return ['items' => $items, 'images' => $images];
    }
}

if (!function_exists('cg_fetch_event_extra_media')) {
    /**
     * Fetch existing extra gallery (`tbl_gallery`) or cover (`tbl_cover`) items for an event.
     */
    function cg_fetch_event_extra_media($conn, $eid, $table) {
        $eid = (int)$eid;
        $items = [];
        if ($eid <= 0 || !$conn || !($conn instanceof mysqli)) {
            return $items;
        }
        if (!in_array($table, ['tbl_gallery', 'tbl_cover'], true)) {
            return $items;
        }
        $res = @$conn->query("SELECT id, img FROM `$table` WHERE eid = $eid ORDER BY id ASC");
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $p = trim((string)($r['img'] ?? ''));
                if ($p !== '') {
                    $items[] = ['id' => (int)$r['id'], 'img' => $p];
                }
            }
        }
        return $items;
    }
}

if (!function_exists('cg_fetch_event_complete_media')) {
    /**
     * Collect all media for an Event Details view (Website + Mobile API):
     * - Event covers (`cover_img`, `tbl_cover`), main image (`img`), and gallery (`tbl_gallery`)
     * - Linked Venue images (`tbl_veneu.loc_image`, `banner_image`, `tbl_venue_gallery`)
     * - Merged Event Menu (`tbl_menu`) + Linked Venue Menu (`tbl_venue_menu`) + Venue `menu_file`
     * - Event Dress Code albums (`tbl_event_dress_code` + legacy `dress_img`)
     * - Event Floor Plans (`tbl_event_floor_plan` + legacy `floor_img`)
     */
    function cg_fetch_event_complete_media($conn, array $ev) {
        $eid   = (int)($ev['id'] ?? 0);
        $locId = (int)($ev['loc_id'] ?? 0);

        cg_ensure_venue_menu_column($conn);
        cg_ensure_venue_location_columns($conn);
        cg_ensure_dress_code_tables($conn);
        cg_ensure_event_floor_plan_table($conn);

        // 1. Linked Venue record
        $venueRow = null;
        if ($locId > 0 && $conn instanceof mysqli) {
            $vr = @$conn->query("SELECT loc_id, loc_title, slug, place_name, loc_address, latitude, longtitude, loc_open_close, loc_image, banner_image, menu_file FROM tbl_veneu WHERE loc_id = $locId LIMIT 1");
            if ($vr && $vr->num_rows > 0) {
                $venueRow = $vr->fetch_assoc();
            }
        }

        // 2. Event Images (covers + main img + tbl_gallery)
        $coverImages = [];
        $addUnique = function (array &$arr, $path) {
            $p = trim((string)$path);
            if ($p !== '' && !in_array($p, $arr, true)) {
                $arr[] = $p;
            }
        };

        $addUnique($coverImages, $ev['cover_img'] ?? '');
        if ($eid > 0 && $conn instanceof mysqli) {
            $cr = @$conn->query("SELECT img FROM tbl_cover WHERE eid = $eid AND status = 1 ORDER BY id ASC");
            if ($cr) {
                while ($r = $cr->fetch_assoc()) {
                    $addUnique($coverImages, $r['img'] ?? '');
                }
            }
        }

        $eventImages = $coverImages;
        $addUnique($eventImages, $ev['img'] ?? '');
        $eventGalleryOnly = [];
        if ($eid > 0 && $conn instanceof mysqli) {
            $gr = @$conn->query("SELECT img FROM tbl_gallery WHERE eid = $eid AND status = 1 ORDER BY id ASC");
            if ($gr) {
                while ($r = $gr->fetch_assoc()) {
                    $addUnique($eventGalleryOnly, $r['img'] ?? '');
                    $addUnique($eventImages, $r['img'] ?? '');
                }
            }
        }

        // 3. Linked Venue Images (loc_image + banner_image + tbl_venue_gallery)
        $venueImages = [];
        if ($venueRow) {
            $addUnique($venueImages, $venueRow['loc_image'] ?? '');
            $addUnique($venueImages, $venueRow['banner_image'] ?? '');
            if ($locId > 0 && $conn instanceof mysqli) {
                $vgr = @$conn->query("SELECT img FROM tbl_venue_gallery WHERE vid = $locId AND status = 1 ORDER BY id ASC");
                if ($vgr) {
                    while ($r = $vgr->fetch_assoc()) {
                        $addUnique($venueImages, $r['img'] ?? '');
                    }
                }
            }
        }

        // 4. Combined Hero/Gallery list (Event photos first, then Venue photos, deduplicated)
        $allGallery = $eventImages;
        foreach ($venueImages as $vImg) {
            $addUnique($allGallery, $vImg);
        }

        $galleryAlbums = [];
        if (!empty($eventImages)) {
            $galleryAlbums[] = [
                'category'  => 'Event Photos',
                'count'     => count($eventImages),
                'cover_img' => $eventImages[0],
                'images'    => $eventImages,
            ];
        }
        if (!empty($venueImages)) {
            $galleryAlbums[] = [
                'category'  => 'Venue Photos',
                'count'     => count($venueImages),
                'cover_img' => $venueImages[0],
                'images'    => $venueImages,
            ];
        }

        // 5. Event Menu Priority Logic:
        //    Priority 1: Event Menu Images (tbl_menu) — overrides Venue Menu Images for this event only
        //    Priority 2: Venue Menu Images (tbl_venue_menu + venue menu_file) — auto-inherited if event has no menu images
        //    Priority 3: None (admin sees Upload Option)
        $evMenuData = cg_fetch_event_menu_albums($conn, $eid, true);
        $venMenuData = $locId > 0 ? cg_fetch_venue_menu_albums($conn, $locId, true) : ['albums' => [], 'flat' => []];
        $rawVenueMenuFile = cg_venue_menu_info($venueRow['menu_file'] ?? '');

        $resolvedMenuFlat = [];
        $seenMenuImgs = [];
        $menuSource = 'none';
        $effectiveVenueMenuFile = cg_venue_menu_info('');

        if (!empty($evMenuData['flat'])) {
            $menuSource = 'event';
            foreach ($evMenuData['flat'] as $mRow) {
                $mPath = trim((string)($mRow['menu_img'] ?? ''));
                if ($mPath !== '' && !isset($seenMenuImgs[$mPath])) {
                    $seenMenuImgs[$mPath] = true;
                    $resolvedMenuFlat[] = [
                        'id'         => (int)($mRow['id'] ?? 0),
                        'menu_id'    => (string)($mRow['menu_id'] ?? $mRow['id'] ?? '0'),
                        'menu_img'   => $mPath,
                        'menu_title' => (string)($mRow['menu_title'] ?? 'Menu'),
                    ];
                }
            }
        } else {
            foreach ($venMenuData['flat'] as $mRow) {
                $mPath = trim((string)($mRow['menu_img'] ?? ''));
                if ($mPath !== '' && !isset($seenMenuImgs[$mPath])) {
                    $seenMenuImgs[$mPath] = true;
                    $resolvedMenuFlat[] = [
                        'id'         => (int)($mRow['id'] ?? 0),
                        'menu_id'    => (string)($mRow['menu_id'] ?? $mRow['id'] ?? '0'),
                        'menu_img'   => $mPath,
                        'menu_title' => (string)($mRow['menu_title'] ?? 'Menu'),
                    ];
                }
            }
            if (!empty($rawVenueMenuFile['exists'])) {
                $effectiveVenueMenuFile = $rawVenueMenuFile;
                if (!empty($rawVenueMenuFile['is_image'])) {
                    $mfPath = trim((string)$rawVenueMenuFile['path']);
                    if ($mfPath !== '' && !isset($seenMenuImgs[$mfPath])) {
                        $seenMenuImgs[$mfPath] = true;
                        $resolvedMenuFlat[] = [
                            'id'         => 0,
                            'menu_id'    => 'venue_file',
                            'menu_img'   => $mfPath,
                            'menu_title' => 'Venue Menu',
                        ];
                    }
                }
            }
            if (!empty($resolvedMenuFlat) || !empty($effectiveVenueMenuFile['exists'])) {
                $menuSource = 'venue';
            }
        }
        $resolvedMenuAlbums = cg_group_media_albums($resolvedMenuFlat, 'menu_title', 'menu_img', 'id');

        // 6. Dress Code Albums & Floor Plans
        $dressData  = cg_fetch_event_dress_albums($conn, $eid, (string)($ev['dress_img'] ?? ''), true);
        $floorData  = cg_fetch_event_floor_plans($conn, $eid, (string)($ev['floor_img'] ?? ''), true);

        return [
            'venue_row'       => $venueRow,
            'cover_images'    => $coverImages,
            'event_images'    => $eventImages,
            'event_gallery'   => $eventGalleryOnly,
            'venue_images'    => $venueImages,
            'all_gallery'     => $allGallery,
            'gallery_albums'  => $galleryAlbums,
            'menu_flat'       => $resolvedMenuFlat,
            'menu_albums'     => $resolvedMenuAlbums,
            'menu_source'     => $menuSource,
            'venue_menu_file' => $effectiveVenueMenuFile,
            'dress_flat'      => $dressData['flat'],
            'dress_albums'    => $dressData['albums'],
            'floor_items'     => $floorData['items'],
            'floor_images'    => $floorData['images'],
        ];
    }
}

if (!function_exists('cg_get_venue_menu_preview_payload')) {
    /**
     * Build a structured JSON-ready preview payload of a Venue's Menu Images (and optional menu file)
     * for Admin Add/Edit Event automatic Venue -> Event menu inheritance.
     */
    function cg_get_venue_menu_preview_payload($conn, $venueId) {
        $venueId = (int)$venueId;
        $empty = [
            'venue_id'     => $venueId,
            'venue_name'   => '',
            'has_menu'     => false,
            'total_photos' => 0,
            'albums'       => [],
            'menu_file'    => [
                'exists'   => false,
                'is_pdf'   => false,
                'is_image' => false,
                'url'      => '',
                'filename' => '',
            ],
        ];
        if ($venueId <= 0 || !$conn || !($conn instanceof mysqli)) {
            return $empty;
        }

        cg_ensure_venue_menu_column($conn);
        $vr = @$conn->query("SELECT loc_id, loc_title, menu_file FROM tbl_veneu WHERE loc_id = $venueId LIMIT 1");
        if (!$vr || $vr->num_rows === 0) {
            return $empty;
        }
        $vRow = $vr->fetch_assoc();
        $venueName = trim((string)($vRow['loc_title'] ?? ''));

        $venMenuData = cg_fetch_venue_menu_albums($conn, $venueId, true);
        $menuFileInfo = cg_venue_menu_info($vRow['menu_file'] ?? '');

        $albumsOut = [];
        $seenImgs = [];
        $totalPhotos = 0;

        foreach ($venMenuData['albums'] as $alb) {
            $itemsOut = [];
            foreach (($alb['items'] ?? []) as $it) {
                $p = trim((string)($it['img'] ?? ''));
                if ($p === '' || isset($seenImgs[$p])) {
                    continue;
                }
                $seenImgs[$p] = true;
                $itemsOut[] = [
                    'id'  => (int)($it['id'] ?? 0),
                    'img' => $p,
                    'url' => function_exists('get_image_url') ? get_image_url($p, '') : $p,
                ];
            }
            if (!empty($itemsOut)) {
                $totalPhotos += count($itemsOut);
                $albumsOut[] = [
                    'category' => (string)($alb['category'] ?? 'Menu'),
                    'count'    => count($itemsOut),
                    'items'    => $itemsOut,
                ];
            }
        }

        if (!empty($menuFileInfo['exists']) && !empty($menuFileInfo['is_image'])) {
            $mfPath = trim((string)$menuFileInfo['path']);
            if ($mfPath !== '' && !isset($seenImgs[$mfPath])) {
                $seenImgs[$mfPath] = true;
                $totalPhotos++;
                $albumsOut[] = [
                    'category' => 'Venue Menu',
                    'count'    => 1,
                    'items'    => [[
                        'id'  => 0,
                        'img' => $mfPath,
                        'url' => $menuFileInfo['url'],
                    ]],
                ];
            }
        }

        $hasMenu = ($totalPhotos > 0) || (!empty($menuFileInfo['exists']) && !empty($menuFileInfo['is_pdf']));

        return [
            'venue_id'     => $venueId,
            'venue_name'   => $venueName,
            'has_menu'     => $hasMenu,
            'total_photos' => $totalPhotos,
            'albums'       => $albumsOut,
            'menu_file'    => [
                'exists'   => !empty($menuFileInfo['exists']),
                'is_pdf'   => !empty($menuFileInfo['is_pdf']),
                'is_image' => !empty($menuFileInfo['is_image']),
                'url'      => (string)($menuFileInfo['url'] ?? ''),
                'filename' => (string)($menuFileInfo['filename'] ?? ''),
            ],
        ];
    }
}

if (!function_exists('cg_fetch_venue_gallery_items')) {
    /**
     * Fetch existing extra gallery photos (`tbl_venue_gallery`) for a venue.
     */
    function cg_fetch_venue_gallery_items($conn, $vid, $activeOnly = false) {
        $vid = (int)$vid;
        $items = [];
        if ($vid <= 0 || !$conn || !($conn instanceof mysqli)) {
            return $items;
        }
        $statusSql = $activeOnly ? "AND status = 1" : "";
        $res = @$conn->query("SELECT id, img FROM tbl_venue_gallery WHERE vid = $vid $statusSql ORDER BY id ASC");
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $p = trim((string)($r['img'] ?? ''));
                if ($p !== '') {
                    $items[] = ['id' => (int)$r['id'], 'img' => $p];
                }
            }
        }
        return $items;
    }
}

if (!function_exists('cg_ensure_venue_location_columns')) {
    /**
     * Idempotently ensure `place_name`, `loc_address`, `latitude`, `longtitude`
     * columns exist on `tbl_veneu` so venues store structured location + coordinates
     * and events can automatically inherit them when a venue is selected.
     */
    function cg_ensure_venue_location_columns($conn) {
        static $checked = false;
        if ($checked || !$conn || !($conn instanceof mysqli)) {
            return;
        }
        $checked = true;
        try {
            $cols = [
                'place_name'  => "ALTER TABLE tbl_veneu ADD COLUMN place_name VARCHAR(255) NULL DEFAULT NULL AFTER loc_title",
                'loc_address' => "ALTER TABLE tbl_veneu ADD COLUMN loc_address TEXT NULL DEFAULT NULL AFTER place_name",
                'latitude'    => "ALTER TABLE tbl_veneu ADD COLUMN latitude VARCHAR(64) NULL DEFAULT NULL AFTER loc_address",
                'longtitude'  => "ALTER TABLE tbl_veneu ADD COLUMN longtitude VARCHAR(64) NULL DEFAULT NULL AFTER latitude",
            ];
            foreach ($cols as $colName => $ddl) {
                $res = @$conn->query("SHOW COLUMNS FROM tbl_veneu LIKE '$colName'");
                if (!$res || $res->num_rows === 0) {
                    @$conn->query($ddl);
                }
            }
        } catch (Throwable $e) {
            error_log('cg_ensure_venue_location_columns warning: ' . $e->getMessage());
        }
    }
}

if (!function_exists('cg_is_valid_lat_lng')) {
    function cg_is_valid_lat_lng($lat, $lng) {
        $latStr = trim((string)$lat);
        $lngStr = trim((string)$lng);
        if ($latStr === '' || $lngStr === '' || !is_numeric($latStr) || !is_numeric($lngStr)) {
            return false;
        }
        $latF = (float)$latStr;
        $lngF = (float)$lngStr;
        if ($latF < -90.0 || $latF > 90.0 || $lngF < -180.0 || $lngF > 180.0) {
            return false;
        }
        if (abs($latF) < 0.00001 && abs($lngF) < 0.00001) {
            return false;
        }
        return true;
    }
}

if (!function_exists('cg_resolve_venue_location')) {
    /**
     * Resolve normalized location fields for a `tbl_veneu` row.
     */
    function cg_resolve_venue_location(array $venueRow) {
        $locTitle = trim((string)($venueRow['loc_title'] ?? ''));
        $placeName = trim((string)($venueRow['place_name'] ?? ''));
        $address = trim((string)($venueRow['loc_address'] ?? ''));
        if ($address === '') {
            $rawOpenClose = trim((string)($venueRow['loc_open_close'] ?? ''));
            $looksLikeHours = ($rawOpenClose !== '' && preg_match('/\b(monday|tuesday|wednesday|thursday|friday|saturday|sunday|\d{1,2}\s*(am|pm))\b/i', $rawOpenClose));
            if ($rawOpenClose !== '' && !$looksLikeHours) {
                $address = $rawOpenClose;
            }
        }
        $lat = trim((string)($venueRow['latitude'] ?? ''));
        $lng = trim((string)($venueRow['longtitude'] ?? ''));
        $hasCoords = cg_is_valid_lat_lng($lat, $lng);

        $effectivePlace = ($placeName !== '') ? $placeName : $locTitle;
        $cityName = trim((string)($venueRow['city_name'] ?? ($venueRow['cityName'] ?? '')));
        $mapQuery = $hasCoords
            ? ($lat . ',' . $lng)
            : ($address !== '' ? $address : trim($effectivePlace . ($cityName !== '' ? (', ' . $cityName) : ''), ', '));

        return [
            'place_name'   => $effectivePlace,
            'raw_place'    => $placeName,
            'address'      => $address,
            'latitude'     => $hasCoords ? $lat : '',
            'longtitude'   => $hasCoords ? $lng : '',
            'has_coords'   => $hasCoords,
            'map_query'    => $mapQuery,
        ];
    }
}

if (!function_exists('cg_resolve_event_location')) {
    /**
     * Resolve an event's effective location with automatic fallback to its linked venue:
     * Priority: Event's own saved field -> Linked Venue's saved field -> Venue title.
     */
    function cg_resolve_event_location($conn, array $eventRow, $venueRow = null) {
        static $venueCache = [];

        $evPlace = trim((string)($eventRow['place_name'] ?? ''));
        $evAddr  = trim((string)($eventRow['address'] ?? ''));
        $evLat   = trim((string)($eventRow['latitude'] ?? ''));
        $evLng   = trim((string)($eventRow['longtitude'] ?? ''));
        $evHasCoords = cg_is_valid_lat_lng($evLat, $evLng);

        $locId = (int)($eventRow['loc_id'] ?? 0);
        $vRow = is_array($venueRow) ? $venueRow : null;

        $needsVenue = ($evPlace === '' || $evAddr === '' || !$evHasCoords);
        if ($needsVenue && $vRow === null && $locId > 0 && $conn && ($conn instanceof mysqli)) {
            if (array_key_exists($locId, $venueCache)) {
                $vRow = $venueCache[$locId];
            } else {
                cg_ensure_venue_location_columns($conn);
                $res = @$conn->query("SELECT loc_id, loc_title, slug, place_name, loc_address, latitude, longtitude, loc_open_close FROM tbl_veneu WHERE loc_id = $locId LIMIT 1");
                $vRow = ($res && $res->num_rows > 0) ? $res->fetch_assoc() : null;
                $venueCache[$locId] = $vRow;
            }
        }

        if (is_array($vRow)) {
            $vLoc = cg_resolve_venue_location($vRow);
            if ($evPlace === '' && $vLoc['place_name'] !== '') {
                $evPlace = $vLoc['place_name'];
            }
            if ($evAddr === '' && $vLoc['address'] !== '') {
                $evAddr = $vLoc['address'];
            }
            if (!$evHasCoords && $vLoc['has_coords']) {
                $evLat = $vLoc['latitude'];
                $evLng = $vLoc['longtitude'];
                $evHasCoords = true;
            }
        }

        $mapQuery = $evHasCoords ? ($evLat . ',' . $evLng) : ($evAddr !== '' ? $evAddr : $evPlace);

        return [
            'place_name' => $evPlace,
            'address'    => $evAddr,
            'latitude'   => $evHasCoords ? $evLat : $evLat,
            'longtitude' => $evHasCoords ? $evLng : $evLng,
            'has_coords' => $evHasCoords,
            'map_query'  => $mapQuery,
            'venue_row'  => $vRow,
        ];
    }
}

if (!function_exists('cg_fill_event_location_from_venue')) {
    /**
     * Fill any blank event location fields from the linked venue on save.
     * Explicit admin-entered event values always take precedence.
     */
    function cg_fill_event_location_from_venue($conn, $locId, &$placeName, &$address, &$latitude, &$longtitude) {
        $locId = (int)$locId;
        if ($locId <= 0 || !$conn || !($conn instanceof mysqli)) {
            return;
        }
        $pTrim = trim((string)$placeName);
        $aTrim = trim((string)$address);
        $hasCoords = cg_is_valid_lat_lng($latitude, $longtitude);
        if ($pTrim !== '' && $aTrim !== '' && $hasCoords) {
            return;
        }
        cg_ensure_venue_location_columns($conn);
        $res = @$conn->query("SELECT loc_id, loc_title, place_name, loc_address, latitude, longtitude, loc_open_close FROM tbl_veneu WHERE loc_id = $locId LIMIT 1");
        if (!$res || $res->num_rows === 0) {
            return;
        }
        $vLoc = cg_resolve_venue_location($res->fetch_assoc());
        if ($pTrim === '' && $vLoc['place_name'] !== '') {
            $placeName = $vLoc['place_name'];
        }
        if ($aTrim === '' && $vLoc['address'] !== '') {
            $address = $vLoc['address'];
        }
        if (!$hasCoords && $vLoc['has_coords']) {
            $latitude = $vLoc['latitude'];
            $longtitude = $vLoc['longtitude'];
        }
    }
}
