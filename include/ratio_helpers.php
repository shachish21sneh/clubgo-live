<?php
/**
 * Shared ClubGo Couple & Male Stag Ratio Validation Engine.
 *
 * Admin configures per Couple ticket tier (not required/shown for Single entry type):
 *   - `couple_ratio`: backward-compatible "C:Max" string (e.g. "1:3", "1:5", "1:0")
 *   - `min_stag_qty`: configurable minimum male stag quantity per ratio unit (INT >= 0)
 *   - `max_stag_qty`: configurable maximum male stag quantity per ratio unit (INT >= min_stag_qty)
 *
 * Rules:
 *   - Ratios are read dynamically from admin-configured DB fields (never hardcoded).
 *   - For configured ratio (C couples, min M_min, max M_max):
 *       - If M_max == 0 => male stags are not permitted (0 allowed).
 *       - If selected couples < C => max allowed male stags = 0 (Scenario A: Couple required).
 *       - If selected couples >= C => max allowed male stags = floor((selected_couples * M_max) / C).
 *       - When M_min > 0 and selected male stags > 0 => selected male stags must be >= M_min.
 *       - Couple-only bookings (0 male stags) remain allowed.
 *   - Enforced identically across Admin, Website UI, Mobile App UI, Website Checkout
 *     (`auth_handler.php`), and Mobile Checkout API (`eapi/e_book_ticket.php`).
 */

if (!function_exists('cg_ensure_ratio_columns')) {
    /**
     * Idempotently ensure `min_stag_qty` and `max_stag_qty` columns exist on `tbl_type_price`,
     * and backfill `max_stag_qty` from existing `couple_ratio` values if NULL.
     */
    function cg_ensure_ratio_columns($conn) {
        static $checked = false;
        if ($checked || !$conn || !($conn instanceof mysqli)) {
            return;
        }
        $checked = true;

        try {
            $cols = [];
            $res = @$conn->query("SHOW COLUMNS FROM tbl_type_price");
            if ($res) {
                while ($r = $res->fetch_assoc()) {
                    $cols[$r['Field']] = true;
                }
            }
            $addedMax = false;
            if (!isset($cols['min_stag_qty'])) {
                @$conn->query("ALTER TABLE tbl_type_price ADD COLUMN min_stag_qty INT(11) NOT NULL DEFAULT 0 AFTER couple_ratio");
            }
            if (!isset($cols['max_stag_qty'])) {
                @$conn->query("ALTER TABLE tbl_type_price ADD COLUMN max_stag_qty INT(11) DEFAULT NULL AFTER min_stag_qty");
                $addedMax = true;
            }
            if ($addedMax) {
                // Backfill max_stag_qty cleanly from existing couple_ratio strings (e.g. "1:3" -> 3)
                @$conn->query("UPDATE tbl_type_price
                    SET max_stag_qty = CAST(TRIM(SUBSTRING_INDEX(couple_ratio, ':', -1)) AS UNSIGNED)
                    WHERE max_stag_qty IS NULL
                      AND couple_ratio REGEXP '^[0-9]+[[:space:]]*:[[:space:]]*[0-9]+$'");
            }
        } catch (Throwable $e) {
            error_log('cg_ensure_ratio_columns warning: ' . $e->getMessage());
        }
    }
}

if (!function_exists('cg_parse_couple_ratio')) {
    /**
     * Parse an admin-configured couple ratio from either a `tbl_type_price` row array
     * or a raw ratio string (e.g. "1:3", "1:2-3", "2:1", "1:0") with optional min/max overrides.
     *
     * @param mixed    $ratioSource Row array or raw string
     * @param int|null $minStagRaw
     * @param int|null $maxStagRaw
     * @return array{enabled:bool,raw:string,display_ratio:string,couple_ratio:int,min_stag_qty:int,max_stag_qty:int,male_ratio:int}
     */
    function cg_parse_couple_ratio($ratioSource, $minStagRaw = null, $maxStagRaw = null) {
        if (is_array($ratioSource)) {
            if (isset($ratioSource['entry_type']) && strtolower(trim((string)$ratioSource['entry_type'])) === 'single') {
                return [
                    'enabled'       => false,
                    'raw'           => '',
                    'display_ratio' => '',
                    'couple_ratio'  => 0,
                    'min_stag_qty'  => 0,
                    'max_stag_qty'  => 0,
                    'male_ratio'    => 0,
                ];
            }
            $rawStr = trim((string)($ratioSource['couple_ratio'] ?? ''));
            if ($minStagRaw === null && array_key_exists('min_stag_qty', $ratioSource) && $ratioSource['min_stag_qty'] !== '' && $ratioSource['min_stag_qty'] !== null) {
                $minStagRaw = $ratioSource['min_stag_qty'];
            }
            if ($maxStagRaw === null && array_key_exists('max_stag_qty', $ratioSource) && $ratioSource['max_stag_qty'] !== '' && $ratioSource['max_stag_qty'] !== null) {
                $maxStagRaw = $ratioSource['max_stag_qty'];
            }
        } else {
            $rawStr = trim((string)($ratioSource ?? ''));
        }

        $cr = 0;
        $minFromStr = null;
        $maxFromStr = null;

        if ($rawStr !== '') {
            if (preg_match('/^(\d+)\s*:\s*(\d+)\s*-\s*(\d+)$/', $rawStr, $m)) {
                $cr = (int)$m[1];
                $minFromStr = (int)$m[2];
                $maxFromStr = (int)$m[3];
            } elseif (preg_match('/^(\d+)\s*:\s*(\d+)$/', $rawStr, $m)) {
                $cr = (int)$m[1];
                $minFromStr = 0;
                $maxFromStr = (int)$m[2];
            }
        }

        $minQty = ($minStagRaw !== null && $minStagRaw !== '' && is_numeric($minStagRaw))
            ? max(0, (int)$minStagRaw)
            : ($minFromStr !== null ? max(0, $minFromStr) : 0);

        $maxQty = ($maxStagRaw !== null && $maxStagRaw !== '' && is_numeric($maxStagRaw))
            ? max(0, (int)$maxStagRaw)
            : $maxFromStr;

        if ($cr <= 0 || $maxQty === null || $maxQty < 0) {
            return [
                'enabled'       => false,
                'raw'           => '',
                'display_ratio' => '',
                'couple_ratio'  => 0,
                'min_stag_qty'  => 0,
                'max_stag_qty'  => 0,
                'male_ratio'    => 0,
            ];
        }

        if ($minQty > $maxQty) {
            $minQty = $maxQty;
        }

        $rawCompat = $cr . ':' . $maxQty;
        $displayRatio = ($minQty > 0 && $minQty < $maxQty)
            ? ($cr . ':' . $minQty . '-' . $maxQty)
            : $rawCompat;

        return [
            'enabled'       => true,
            'raw'           => $rawCompat,
            'display_ratio' => $displayRatio,
            'couple_ratio'  => $cr,
            'min_stag_qty'  => $minQty,
            'max_stag_qty'  => $maxQty,
            'male_ratio'    => $maxQty,
        ];
    }
}

if (!function_exists('cg_validate_admin_ratio_config')) {
    /**
     * Mandatory admin validation for Couple ticket ratio configuration
     * (applies to Couple entry type; Single entry type skips ratio validation).
     *
     * Supports structured inputs (`ratio_couples`, `min_stag_qty`, `max_stag_qty`)
     * as well as legacy `couple_ratio` strings ("1:3" or "1:2-3").
     *
     * @return array{valid:bool,message?:string,couple_ratio?:string,display_ratio?:string,ratio_couples?:int,min_stag_qty?:int,max_stag_qty?:int}
     */
    function cg_validate_admin_ratio_config($couplesRaw, $minRaw, $maxRaw, $legacyRatioRaw = '') {
        $cStr = trim((string)($couplesRaw ?? ''));
        $minStr = trim((string)($minRaw ?? ''));
        $maxStr = trim((string)($maxRaw ?? ''));
        $legacyStr = trim((string)($legacyRatioRaw ?? ''));

        // If structured inputs were all omitted, fall back to parsing legacy couple_ratio string
        if ($cStr === '' && $minStr === '' && $maxStr === '') {
            if ($legacyStr === '') {
                return [
                    'valid'   => false,
                    'message' => 'Couple Ratio configuration is mandatory. Please enter Required Couples, Minimum Male Stags, and Maximum Male Stags.',
                ];
            }
            if (preg_match('/^(\d+)\s*:\s*(\d+)\s*-\s*(\d+)$/', $legacyStr, $m)) {
                $cStr = $m[1];
                $minStr = $m[2];
                $maxStr = $m[3];
            } elseif (preg_match('/^(\d+)\s*:\s*(\d+)$/', $legacyStr, $m)) {
                $cStr = $m[1];
                $minStr = '0';
                $maxStr = $m[2];
            } else {
                return [
                    'valid'   => false,
                    'message' => 'Couple Ratio must be in Couples:Males format (e.g., 1:3 or 1:2-3).',
                ];
            }
        }

        if ($cStr === '' || !preg_match('/^\d+$/', $cStr) || (int)$cStr < 1) {
            return [
                'valid'   => false,
                'message' => 'Required Couples is mandatory and must be a whole number of at least 1.',
            ];
        }
        if ($minStr === '' || !preg_match('/^\d+$/', $minStr)) {
            return [
                'valid'   => false,
                'message' => 'Minimum Male Stags per Couple is mandatory and must be 0 or a positive whole number.',
            ];
        }
        if ($maxStr === '' || !preg_match('/^\d+$/', $maxStr)) {
            return [
                'valid'   => false,
                'message' => 'Maximum Male Stags per Couple is mandatory and must be 0 or a positive whole number.',
            ];
        }

        $cr = (int)$cStr;
        $minQty = (int)$minStr;
        $maxQty = (int)$maxStr;

        if ($minQty > $maxQty) {
            return [
                'valid'   => false,
                'message' => "Minimum Male Stags ({$minQty}) cannot be greater than Maximum Male Stags ({$maxQty}).",
            ];
        }

        $rawCompat = $cr . ':' . $maxQty;
        $displayRatio = ($minQty > 0 && $minQty < $maxQty)
            ? ($cr . ':' . $minQty . '-' . $maxQty)
            : $rawCompat;

        return [
            'valid'         => true,
            'couple_ratio'  => $rawCompat,
            'display_ratio' => $displayRatio,
            'ratio_couples' => $cr,
            'min_stag_qty'  => $minQty,
            'max_stag_qty'  => $maxQty,
        ];
    }
}

if (!function_exists('cg_validate_couple_ratio_format')) {
    /**
     * Validate a raw couple_ratio string (now strictly mandatory).
     * Returns an error message string if missing/invalid, or null if valid.
     */
    function cg_validate_couple_ratio_format($rawRatio) {
        $res = cg_validate_admin_ratio_config('', '', '', $rawRatio);
        return $res['valid'] ? null : ($res['message'] ?? 'Invalid Couple Ratio.');
    }
}

if (!function_exists('cg_max_allowed_males')) {
    /**
     * Calculate maximum allowed male stags for a given couple count and parsed ratio.
     * Returns null when ratio enforcement is not enabled for the tier.
     */
    function cg_max_allowed_males($guestsCouple, array $ratioInfo) {
        if (empty($ratioInfo['enabled'])) {
            return null;
        }
        $couples = max(0, (int)$guestsCouple);
        $cr = (int)$ratioInfo['couple_ratio'];
        $maxQty = (int)$ratioInfo['max_stag_qty'];

        if ($cr <= 0 || $maxQty <= 0 || $couples < $cr) {
            return 0;
        }
        return (int)floor(($couples * $maxQty) / $cr);
    }
}

if (!function_exists('cg_ratio_stag_range_text')) {
    /**
     * Human-friendly description of allowed male stags per couple unit.
     */
    function cg_ratio_stag_range_text(array $ratioInfo) {
        $minQty = (int)($ratioInfo['min_stag_qty'] ?? 0);
        $maxQty = (int)($ratioInfo['max_stag_qty'] ?? 0);

        if ($maxQty <= 0) {
            return 'no male stags';
        }
        if ($minQty > 0 && $minQty < $maxQty) {
            return "{$minQty} to {$maxQty} male stags";
        }
        if ($minQty > 0 && $minQty === $maxQty) {
            return 'exactly ' . $maxQty . ' ' . ($maxQty === 1 ? 'male stag' : 'male stags');
        }
        return 'up to ' . $maxQty . ' ' . ($maxQty === 1 ? 'male stag' : 'male stags');
    }
}

if (!function_exists('cg_validate_guest_ratio')) {
    /**
     * Validate selected couple and male stag counts against the tier's admin-configured ratio
     * (including configurable min_stag_qty and max_stag_qty).
     *
     * @param mixed    $ratioSource `tbl_type_price` row array or raw ratio string
     * @param int      $guestsCouple
     * @param int      $guestsMale
     * @param int|null $minStagRaw
     * @param int|null $maxStagRaw
     * @return array{valid:bool,scenario:string,min_males:int,max_males:?int,ratio:array,title:string,message:string}
     */
    function cg_validate_guest_ratio($ratioSource, $guestsCouple, $guestsMale, $minStagRaw = null, $maxStagRaw = null) {
        $ratio = cg_parse_couple_ratio($ratioSource, $minStagRaw, $maxStagRaw);
        $couples = max(0, (int)$guestsCouple);
        $males   = max(0, (int)$guestsMale);

        if (!$ratio['enabled']) {
            return [
                'valid'     => true,
                'scenario'  => 'ok',
                'min_males' => 0,
                'max_males' => null,
                'ratio'     => $ratio,
                'title'     => '',
                'message'   => '',
            ];
        }

        $cr = $ratio['couple_ratio'];
        $minQty = $ratio['min_stag_qty'];
        $maxQty = $ratio['max_stag_qty'];
        $display = $ratio['display_ratio'];
        $maxMales = cg_max_allowed_males($couples, $ratio);
        $cWord = ($cr === 1) ? 'couple' : 'couples';
        $rangeText = cg_ratio_stag_range_text($ratio);

        // Couple-only or female-only booking (0 male stags) is always permitted
        if ($males === 0) {
            return [
                'valid'     => true,
                'scenario'  => 'ok',
                'min_males' => $minQty,
                'max_males' => $maxMales,
                'ratio'     => $ratio,
                'title'     => '',
                'message'   => '',
            ];
        }

        if ($maxQty === 0) {
            return [
                'valid'     => false,
                'scenario'  => 'no_stags',
                'min_males' => 0,
                'max_males' => 0,
                'ratio'     => $ratio,
                'title'     => 'Male Stag Entry Not Permitted',
                'message'   => "Male stag entries are not permitted for this ticket tier (configured entry policy: {$cr}:0). Please select a Couple or Female pass instead.",
            ];
        }

        if ($couples < $cr) {
            return [
                'valid'     => false,
                'scenario'  => 'no_couple',
                'min_males' => $minQty,
                'max_males' => 0,
                'ratio'     => $ratio,
                'title'     => 'Couple Required for Male Stag Entry',
                'message'   => "Male stag entry is allowed only with the required couple ratio ({$display}). You must have at least {$cr} {$cWord} with {$rangeText}, as per the event entry policy.",
            ];
        }

        if ($minQty > 0 && $males < $minQty) {
            $selMWord = ($males === 1) ? 'male stag' : 'male stags';
            $minMWord = ($minQty === 1) ? 'male stag is' : 'male stags are';
            return [
                'valid'     => false,
                'scenario'  => 'below_min',
                'min_males' => $minQty,
                'max_males' => $maxMales,
                'ratio'     => $ratio,
                'title'     => 'Minimum Male Stag Requirement Not Met',
                'message'   => "Your selection of {$males} {$selMWord} is below the configured minimum ({$display}). At least {$minQty} {$minMWord} required (up to {$maxMales} allowed for {$couples} " . ($couples === 1 ? 'couple' : 'couples') . ") when booking male stags. Please add more male stags or set male stags to 0.",
            ];
        }

        if ($males > $maxMales) {
            $selCWord = ($couples === 1) ? 'couple' : 'couples';
            $selMWord = ($males === 1) ? 'male stag' : 'male stags';
            $maxMWord = ($maxMales === 1) ? 'male stag is' : 'male stags are';

            return [
                'valid'     => false,
                'scenario'  => 'ratio_exceeded',
                'min_males' => $minQty,
                'max_males' => $maxMales,
                'ratio'     => $ratio,
                'title'     => 'Entry Ratio Limit Exceeded',
                'message'   => "Your selection of {$males} {$selMWord} exceeds the permitted entry ratio ({$display}). With {$couples} {$selCWord}, a maximum of {$maxMales} {$maxMWord} allowed as per the event entry policy. Please reduce male stags or add more couples to proceed.",
            ];
        }

        return [
            'valid'     => true,
            'scenario'  => 'ok',
            'min_males' => $minQty,
            'max_males' => $maxMales,
            'ratio'     => $ratio,
            'title'     => '',
            'message'   => '',
        ];
    }
}
