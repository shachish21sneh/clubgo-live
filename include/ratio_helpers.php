<?php
/**
 * Shared ClubGo Couple & Male Stag Ratio Validation Engine.
 *
 * Admin configures `couple_ratio` per ticket tier in `tbl_type_price` as "C:M"
 * (e.g. "1:3" => 1 Couple allows up to 3 Male Stags, "1:5" => 1 Couple allows up to 5 Male Stags,
 * "2:1" => 2 Couples allow 1 Male Stag, "1:0" => Male Stags not permitted).
 *
 * Rules:
 *   - Ratios are always read dynamically from the admin-configured tier value (never hardcoded).
 *   - If no ratio is configured (empty), no ratio restriction is enforced.
 *   - For configured ratio C:M (C >= 1, M >= 0):
 *       - If M == 0 or selected couples < C => max allowed male stags = 0.
 *       - Otherwise => max allowed male stags = floor((selected_couples * M) / C).
 *   - Enforced identically across Website UI, Mobile App UI, Website Checkout (`auth_handler.php`),
 *     and Mobile Checkout API (`eapi/e_book_ticket.php`).
 */

if (!function_exists('cg_parse_couple_ratio')) {
    /**
     * Parse an admin-configured couple_ratio string (e.g. "1:3", "1:5", "2:1", "1:0").
     *
     * @param mixed $rawRatio
     * @return array{enabled:bool,raw:string,couple_ratio:int,male_ratio:int}
     */
    function cg_parse_couple_ratio($rawRatio) {
        $str = trim((string)($rawRatio ?? ''));
        if ($str === '') {
            return [
                'enabled'      => false,
                'raw'          => '',
                'couple_ratio' => 0,
                'male_ratio'   => 0,
            ];
        }

        if (!preg_match('/^(\d+)\s*:\s*(\d+)$/', $str, $m)) {
            return [
                'enabled'      => false,
                'raw'          => '',
                'couple_ratio' => 0,
                'male_ratio'   => 0,
            ];
        }

        $cr = (int)$m[1];
        $mr = (int)$m[2];
        if ($cr <= 0 || $mr < 0) {
            return [
                'enabled'      => false,
                'raw'          => '',
                'couple_ratio' => 0,
                'male_ratio'   => 0,
            ];
        }

        return [
            'enabled'      => true,
            'raw'          => $cr . ':' . $mr,
            'couple_ratio' => $cr,
            'male_ratio'   => $mr,
        ];
    }
}

if (!function_exists('cg_validate_couple_ratio_format')) {
    /**
     * Validate admin-submitted couple_ratio format ("C:M", C >= 1, M >= 0).
     * Returns an error message string if invalid, or null if valid.
     */
    function cg_validate_couple_ratio_format($rawRatio) {
        $str = trim((string)($rawRatio ?? ''));
        if ($str === '') {
            return null;
        }
        if (!preg_match('/^(\d+)\s*:\s*(\d+)$/', $str, $m)) {
            return 'Couple Ratio must be in Couples:Males format (e.g., 1:3 or 1:2).';
        }
        $cr = (int)$m[1];
        $mr = (int)$m[2];
        if ($cr <= 0) {
            return 'Couple count in Couple Ratio (first number) must be at least 1 (e.g., 1:3).';
        }
        if ($mr < 0) {
            return 'Male stag count in Couple Ratio (second number) cannot be negative.';
        }
        return null;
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
        $mr = (int)$ratioInfo['male_ratio'];

        if ($cr <= 0 || $mr <= 0 || $couples < $cr) {
            return 0;
        }
        return (int)floor(($couples * $mr) / $cr);
    }
}

if (!function_exists('cg_validate_guest_ratio')) {
    /**
     * Validate selected couple and male stag counts against the tier's admin-configured ratio.
     *
     * @param mixed $rawRatio
     * @param int   $guestsCouple
     * @param int   $guestsMale
     * @return array{valid:bool,scenario:string,max_males:?int,ratio:array,title:string,message:string}
     */
    function cg_validate_guest_ratio($rawRatio, $guestsCouple, $guestsMale) {
        $ratio = cg_parse_couple_ratio($rawRatio);
        $couples = max(0, (int)$guestsCouple);
        $males   = max(0, (int)$guestsMale);

        if (!$ratio['enabled']) {
            return [
                'valid'     => true,
                'scenario'  => 'ok',
                'max_males' => null,
                'ratio'     => $ratio,
                'title'     => '',
                'message'   => '',
            ];
        }

        $maxMales = cg_max_allowed_males($couples, $ratio);
        if ($males <= $maxMales) {
            return [
                'valid'     => true,
                'scenario'  => 'ok',
                'max_males' => $maxMales,
                'ratio'     => $ratio,
                'title'     => '',
                'message'   => '',
            ];
        }

        $cr = $ratio['couple_ratio'];
        $mr = $ratio['male_ratio'];
        $cWord = ($cr === 1) ? 'couple' : 'couples';
        $mWord = ($mr === 1) ? 'male stag' : 'male stags';

        if ($mr === 0) {
            return [
                'valid'     => false,
                'scenario'  => 'no_stags',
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
                'max_males' => 0,
                'ratio'     => $ratio,
                'title'     => 'Couple Required for Male Stag Entry',
                'message'   => "Male stag entry is allowed only with the required couple ratio ({$cr}:{$mr}). You must have at least {$cr} {$cWord} with up to {$mr} {$mWord}, as per the event entry policy.",
            ];
        }

        $selCWord = ($couples === 1) ? 'couple' : 'couples';
        $selMWord = ($males === 1) ? 'male stag' : 'male stags';
        $maxMWord = ($maxMales === 1) ? 'male stag is' : 'male stags are';

        return [
            'valid'     => false,
            'scenario'  => 'ratio_exceeded',
            'max_males' => $maxMales,
            'ratio'     => $ratio,
            'title'     => 'Entry Ratio Limit Exceeded',
            'message'   => "Your selection of {$males} {$selMWord} exceeds the permitted entry ratio ({$cr}:{$mr}). With {$couples} {$selCWord}, a maximum of {$maxMales} {$maxMWord} allowed as per the event entry policy. Please reduce male stags or add more couples to proceed.",
        ];
    }
}
