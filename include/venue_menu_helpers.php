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
