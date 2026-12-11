<?php
/**
 * Chronological Time Slot Helpers for ClubGo (Website + Mobile API)
 *
 * Sorts event time slots in ascending chronological order for display only
 * (never mutates stored DB values). Supports both 12-hour (AM/PM) and 24-hour
 * time strings, and handles overnight nightlife schedules (e.g. 11:59 PM -> 2:00 AM)
 * as well as standard daytime schedules (e.g. 11:59 AM -> 2:00 PM -> 6:00 PM -> 11:59 PM).
 */

if (!function_exists('cg_parse_time_to_seconds')) {
    function cg_parse_time_to_seconds($timeStr) {
        $raw = trim((string)$timeStr);
        if ($raw === '') {
            return null;
        }

        // Match 12-hour or 24-hour formats: "11:59 PM", "2:00 AM", "23:59:00", "14:30", "6 PM"
        if (preg_match('/^(\d{1,2})(?::(\d{1,2}))?(?::(\d{1,2}))?\s*([AaPp][Mm])?$/', $raw, $m)) {
            $hour = (int)$m[1];
            $min  = (isset($m[2]) && $m[2] !== '') ? (int)$m[2] : 0;
            $sec  = (isset($m[3]) && $m[3] !== '') ? (int)$m[3] : 0;
            $ampm = isset($m[4]) ? strtoupper($m[4]) : '';

            if ($ampm !== '') {
                if ($hour < 1 || $hour > 12 || $min > 59 || $sec > 59) {
                    return null;
                }
                if ($ampm === 'AM') {
                    $hour = ($hour === 12) ? 0 : $hour;
                } else {
                    $hour = ($hour === 12) ? 12 : ($hour + 12);
                }
            } else {
                if ($hour > 23 || $min > 59 || $sec > 59) {
                    return null;
                }
            }

            return ($hour * 3600) + ($min * 60) + $sec;
        }

        $ts = strtotime('1970-01-01 ' . $raw);
        if ($ts !== false) {
            return ((int)date('H', $ts) * 3600) + ((int)date('i', $ts) * 60) + (int)date('s', $ts);
        }

        return null;
    }
}

if (!function_exists('cg_is_overnight_time_set')) {
    function cg_is_overnight_time_set(array $timeStrings, $eventStartTime = '') {
        $evSecs = cg_parse_time_to_seconds($eventStartTime);
        if ($evSecs !== null && $evSecs >= 18 * 3600) {
            return true;
        }
        foreach ($timeStrings as $t) {
            $s = cg_parse_time_to_seconds($t);
            if ($s !== null && $s >= 18 * 3600) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('cg_time_sort_key')) {
    function cg_time_sort_key($timeStr, $isOvernight = false) {
        $secs = cg_parse_time_to_seconds($timeStr);
        if ($secs === null) {
            return PHP_INT_MAX;
        }
        // In overnight/nightlife schedules, post-midnight hours (00:00 - 05:59) occur after 11:59 PM
        if ($isOvernight && $secs < 6 * 3600) {
            $secs += 24 * 3600;
        }
        return $secs;
    }
}

if (!function_exists('cg_row_min_effective_price')) {
    function cg_row_min_effective_price(array $row) {
        if (isset($row['couple_price']) || isset($row['female_price']) || isset($row['male_price']) || isset($row['price'])) {
            if (function_exists('cg_tier_min_display_price')) {
                $minInfo = cg_tier_min_display_price($row);
                return $minInfo ? (float)$minInfo['effective'] : 0.0;
            }
        }
        $et = strtolower(trim((string)($row['entry_type'] ?? 'single')));
        if ($et === 'couple') {
            $vals = [];
            foreach (['ticket_ceffective_price', 'ticket_feffective_price', 'ticket_meffective_price'] as $k) {
                if (array_key_exists($k, $row)) {
                    $vals[] = max(0.0, (float)$row[$k]);
                }
            }
            return !empty($vals) ? min($vals) : 0.0;
        }
        if (array_key_exists('ticket_effective_price', $row)) {
            return max(0.0, (float)$row['ticket_effective_price']);
        }
        return 0.0;
    }
}

if (!function_exists('cg_sort_ticket_rows_by_time')) {
    function cg_sort_ticket_rows_by_time(array $rows, $timeKey = 'start_time', $eventStartTime = '', $idKey = 'id') {
        if (count($rows) <= 1) {
            return array_values($rows);
        }

        $allTimes = [];
        foreach ($rows as $row) {
            if (isset($row[$timeKey]) && trim((string)$row[$timeKey]) !== '') {
                $allTimes[] = $row[$timeKey];
            }
        }
        $isOvernight = cg_is_overnight_time_set($allTimes, $eventStartTime);

        usort($rows, function ($a, $b) use ($timeKey, $idKey, $isOvernight) {
            $ka = cg_time_sort_key($a[$timeKey] ?? '', $isOvernight);
            $kb = cg_time_sort_key($b[$timeKey] ?? '', $isOvernight);
            if ($ka !== $kb) {
                return $ka <=> $kb;
            }
            $pa = cg_row_min_effective_price($a);
            $pb = cg_row_min_effective_price($b);
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }
            $ida = isset($a[$idKey]) ? (int)$a[$idKey] : 0;
            $idb = isset($b[$idKey]) ? (int)$b[$idKey] : 0;
            return $ida <=> $idb;
        });

        return $rows;
    }
}
