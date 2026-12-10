<?php
/**
 * Shared ClubGo Ticket & Discount Pricing Engine.
 *
 * Business Rule:
 *   - "Discount Price" in `tbl_type_price` (`discount_price`, `discount_couple_price`,
 *     `discount_female_price`, `discount_male_price`) stores the FINAL DISCOUNTED
 *     SELLING PRICE (e.g., Original = 4000, Discount Price = 3000 => customer pays 3000).
 *   - A discount is valid ONLY when: original > 0 AND discount > 0 AND discount < original.
 *   - Invalid discounts (empty, 0, negative, or >= original) are ignored so original price applies.
 *   - Ticket discounts are applied ONCE at the unit-price level before coupons and wallet credits,
 *     preventing duplicate or negative discounting across Website, APIs, Checkout, and Mobile Apps.
 */

if (!function_exists('cg_parse_price')) {
    /**
     * Safely parse a raw price value into a non-negative float rounded to 2 decimals.
     */
    function cg_parse_price($raw) {
        if ($raw === null || $raw === '' || $raw === false) {
            return 0.0;
        }
        if (is_string($raw)) {
            $cleaned = trim($raw);
            if ($cleaned === '') {
                return 0.0;
            }
            // Strip commas and common currency symbols if accidentally pasted
            $cleaned = str_replace([',', '₹', '$', '€', '£', ' '], '', $cleaned);
            if (!is_numeric($cleaned)) {
                return 0.0;
            }
            $val = (float)$cleaned;
        } elseif (is_numeric($raw)) {
            $val = (float)$raw;
        } else {
            return 0.0;
        }

        if (!is_finite($val) || $val <= 0) {
            return 0.0;
        }
        return round($val, 2);
    }
}

if (!function_exists('cg_resolve_unit_price')) {
    /**
     * Resolve original, discount, effective price, savings, and percent off for a single price slot.
     *
     * @param mixed $originalRaw Original price value from DB or request
     * @param mixed $discountRaw Discounted selling price value from DB or request
     * @return array{original:float,discount:float,effective:float,has_discount:bool,savings:float,percent_off:int}
     */
    function cg_resolve_unit_price($originalRaw, $discountRaw) {
        $original = cg_parse_price($originalRaw);
        $rawDiscount = cg_parse_price($discountRaw);

        if ($original > 0 && $rawDiscount > 0 && $rawDiscount < $original) {
            $savings = round($original - $rawDiscount, 2);
            $pct = (int)round(($savings / $original) * 100);
            $pct = max(1, min(99, $pct));
            return [
                'original'     => $original,
                'discount'     => $rawDiscount,
                'effective'    => $rawDiscount,
                'has_discount' => true,
                'savings'      => $savings,
                'percent_off'  => $pct,
            ];
        }

        return [
            'original'     => $original,
            'discount'     => 0.0,
            'effective'    => $original,
            'has_discount' => false,
            'savings'      => 0.0,
            'percent_off'  => 0,
        ];
    }
}

if (!function_exists('cg_validate_discount_pair')) {
    /**
     * Validate an admin-submitted original price & discount price pair.
     * Returns an error message string if invalid, or null if valid.
     */
    function cg_validate_discount_pair($originalRaw, $discountRaw, $label = 'Discount Price') {
        $discStr = trim((string)($discountRaw ?? ''));
        if ($discStr === '' || $discStr === '0' || $discStr === '0.0' || $discStr === '0.00') {
            return null;
        }
        $discClean = str_replace([',', ' '], '', $discStr);
        if (!is_numeric($discClean)) {
            return $label . ' must be a valid number.';
        }
        $discVal = (float)$discClean;
        if ($discVal < 0) {
            return $label . ' cannot be negative.';
        }
        if ($discVal == 0.0) {
            return null;
        }

        $origVal = cg_parse_price($originalRaw);
        if ($origVal <= 0) {
            return $label . ' requires an original ticket price greater than 0.';
        }
        if ($discVal >= $origVal) {
            return $label . ' (' . cg_format_number($discVal) . ') must be less than the original ticket price (' . cg_format_number($origVal) . ').';
        }
        return null;
    }
}

if (!function_exists('cg_resolve_ticket_tier_pricing')) {
    /**
     * Resolve all pricing slots for a `tbl_type_price` row.
     */
    function cg_resolve_ticket_tier_pricing(array $row) {
        $entryType = strtolower(trim((string)($row['entry_type'] ?? 'single')));
        if ($entryType !== 'couple' && $entryType !== 'single') {
            // Infer from populated fields if entry_type is unexpected
            $hasCouplePrices = cg_parse_price($row['couple_price'] ?? 0) > 0
                || cg_parse_price($row['male_price'] ?? 0) > 0
                || cg_parse_price($row['female_price'] ?? 0) > 0;
            $entryType = $hasCouplePrices ? 'couple' : 'single';
        }

        $single = cg_resolve_unit_price($row['price'] ?? 0, $row['discount_price'] ?? 0);
        $couple = cg_resolve_unit_price($row['couple_price'] ?? 0, $row['discount_couple_price'] ?? 0);
        $female = cg_resolve_unit_price($row['female_price'] ?? 0, $row['discount_female_price'] ?? 0);
        $male   = cg_resolve_unit_price($row['male_price'] ?? 0, $row['discount_male_price'] ?? 0);

        $hasDiscount = ($entryType === 'single')
            ? $single['has_discount']
            : ($couple['has_discount'] || $female['has_discount'] || $male['has_discount']);

        return [
            'entry_type'   => $entryType,
            'single'       => $single,
            'couple'       => $couple,
            'female'       => $female,
            'male'         => $male,
            'has_discount' => $hasDiscount,
        ];
    }
}

if (!function_exists('cg_tier_min_display_price')) {
    /**
     * Return the lowest positive effective unit-price array for a `tbl_type_price` row,
     * or null if all applicable slots are free (0).
     */
    function cg_tier_min_display_price(array $row) {
        $tier = cg_resolve_ticket_tier_pricing($row);
        $candidates = ($tier['entry_type'] === 'single')
            ? [$tier['single']]
            : [$tier['couple'], $tier['female'], $tier['male']];

        // Fallback if single slot was 0 but couple slots had values (or vice versa)
        $best = null;
        foreach ($candidates as $slot) {
            if ($slot['effective'] <= 0) {
                continue;
            }
            if ($best === null
                || $slot['effective'] < $best['effective']
                || ($slot['effective'] == $best['effective'] && $slot['has_discount'] && !$best['has_discount'])
            ) {
                $best = $slot;
            }
        }
        return $best;
    }
}

if (!function_exists('cg_event_min_display_price')) {
    /**
     * Given an array of `tbl_type_price` rows for an event, return the lowest positive
     * effective unit-price array (preserving original price & discount info), or null if Free.
     */
    function cg_event_min_display_price(array $rows) {
        $best = null;
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $tierMin = cg_tier_min_display_price($row);
            if ($tierMin === null) {
                continue;
            }
            if ($best === null
                || $tierMin['effective'] < $best['effective']
                || ($tierMin['effective'] == $best['effective'] && $tierMin['has_discount'] && !$best['has_discount'])
            ) {
                $best = $tierMin;
            }
        }
        return $best;
    }
}

if (!function_exists('cg_calculate_booking_totals')) {
    /**
     * Authoritative booking subtotal calculation for a selected `tbl_type_price` row and guest counts.
     * Ticket discounts are applied ONCE at the unit-price level.
     */
    function cg_calculate_booking_totals(array $tpRow, $guestsCouple = 0, $guestsMale = 0, $guestsFemale = 0, $singleQtyOverride = null) {
        $tier = cg_resolve_ticket_tier_pricing($tpRow);
        $gc = max(0, (int)$guestsCouple);
        $gm = max(0, (int)$guestsMale);
        $gf = max(0, (int)$guestsFemale);

        if ($tier['entry_type'] === 'single') {
            $qty = ($singleQtyOverride !== null) ? max(0, (int)$singleQtyOverride) : (($gc * 2) + $gm + $gf);
            $originalSubtotal = round($tier['single']['original'] * $qty, 2);
            $subtotal         = round($tier['single']['effective'] * $qty, 2);
            $unitBasePrice    = $tier['single']['effective'];
            $unitOrigPrice    = $tier['single']['original'];
            $totalTicket      = $qty;
        } else {
            $originalSubtotal = round(
                ($tier['couple']['original'] * $gc) +
                ($tier['male']['original'] * $gm) +
                ($tier['female']['original'] * $gf),
                2
            );
            $subtotal = round(
                ($tier['couple']['effective'] * $gc) +
                ($tier['male']['effective'] * $gm) +
                ($tier['female']['effective'] * $gf),
                2
            );
            $totalTicket = $gc + $gm + $gf;

            if ($gc > 0) {
                $unitBasePrice = $tier['couple']['effective'];
                $unitOrigPrice = $tier['couple']['original'];
            } elseif ($gm > 0) {
                $unitBasePrice = $tier['male']['effective'];
                $unitOrigPrice = $tier['male']['original'];
            } elseif ($gf > 0) {
                $unitBasePrice = $tier['female']['effective'];
                $unitOrigPrice = $tier['female']['original'];
            } else {
                $minSlot = cg_tier_min_display_price($tpRow);
                $unitBasePrice = $minSlot ? $minSlot['effective'] : 0.0;
                $unitOrigPrice = $minSlot ? $minSlot['original'] : 0.0;
            }
        }

        $discountSavings = max(0.0, round($originalSubtotal - $subtotal, 2));

        return [
            'entry_type'          => $tier['entry_type'],
            'total_ticket'        => $totalTicket,
            'unit_base_price'     => $unitBasePrice,
            'unit_original_price' => $unitOrigPrice,
            'original_subtotal'   => $originalSubtotal,
            'discount_savings'    => $discountSavings,
            'subtotal'            => $subtotal,
            'has_discount'        => ($discountSavings > 0),
            'tier'                => $tier,
        ];
    }
}

if (!function_exists('cg_apply_checkout_adjustments')) {
    /**
     * Apply coupon, tax, and wallet cleanly on top of the discounted subtotal.
     * Guarantees no negative totals, no over-discounting, and no duplicate discount subtraction.
     */
    function cg_apply_checkout_adjustments($subtotal, $couponAmount = 0.0, $tax = 0.0, $walletRequested = 0.0, $walletAvailable = null) {
        $sub = max(0.0, round((float)$subtotal, 2));
        $cou = max(0.0, min(round((float)$couponAmount, 2), $sub));
        $tx  = max(0.0, round((float)$tax, 2));

        $afterCoupon = max(0.0, round($sub - $cou + $tx, 2));

        $walReq = max(0.0, round((float)$walletRequested, 2));
        $walCap = ($walletAvailable !== null) ? max(0.0, round((float)$walletAvailable, 2)) : $afterCoupon;
        $wal    = max(0.0, min($walReq, $afterCoupon, $walCap));

        $total = max(0.0, round($afterCoupon - $wal, 2));

        return [
            'subtotal'       => $sub,
            'coupon_applied' => $cou,
            'tax'            => $tx,
            'wallet_applied' => $wal,
            'total_amt'      => $total,
        ];
    }
}

if (!function_exists('cg_format_number')) {
    /**
     * Format numeric amount cleanly: integer without decimals, fractional with 2 decimals.
     */
    function cg_format_number($amount, $thousandsSep = ',') {
        $val = round((float)$amount, 2);
        if (abs($val - round($val)) < 0.005) {
            return number_format($val, 0, '.', $thousandsSep);
        }
        return number_format($val, 2, '.', $thousandsSep);
    }
}

if (!function_exists('cg_format_money')) {
    /**
     * Format currency + amount cleanly (e.g., ₹1,000 or ₹1,000.50).
     */
    function cg_format_money($amount, $currency = '₹') {
        return $currency . cg_format_number($amount);
    }
}

if (!function_exists('cg_api_price_string')) {
    /**
     * Format numeric price cleanly as a string for mobile API responses (e.g., "1000" or "1000.50").
     */
    function cg_api_price_string($amount) {
        $val = round((float)$amount, 2);
        if ($val <= 0) {
            return '0';
        }
        if (abs($val - round($val)) < 0.005) {
            return (string)(int)round($val);
        }
        return number_format($val, 2, '.', '');
    }
}

if (!function_exists('cg_render_price_html')) {
    /**
     * Render standardized HTML showing struck-through original price, effective discounted price,
     * and optional percentage-off badge.
     */
    function cg_render_price_html(array $unitPrice, $currency = '₹', $freeLabel = 'Free', $showBadge = true) {
        $eff = isset($unitPrice['effective']) ? (float)$unitPrice['effective'] : 0.0;
        if ($eff <= 0) {
            return '<span class="cg-price-free">' . htmlspecialchars($freeLabel, ENT_QUOTES, 'UTF-8') . '</span>';
        }

        $currEsc = htmlspecialchars($currency, ENT_QUOTES, 'UTF-8');
        if (!empty($unitPrice['has_discount'])) {
            $origHtml = '<span class="cg-price-orig">' . $currEsc . cg_format_number($unitPrice['original']) . '</span>';
            $nowHtml  = '<span class="cg-price-now">' . $currEsc . cg_format_number($eff) . '</span>';
            $badgeHtml = ($showBadge && !empty($unitPrice['percent_off']))
                ? ' <span class="cg-price-off-badge">' . (int)$unitPrice['percent_off'] . '% OFF</span>'
                : '';
            return '<span class="cg-price-wrap">' . $origHtml . ' ' . $nowHtml . $badgeHtml . '</span>';
        }

        return '<span class="cg-price-now">' . $currEsc . cg_format_number($eff) . '</span>';
    }
}
