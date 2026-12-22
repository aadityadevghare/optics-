<?php

/**
 * FILE: Common.php
 *
 * PURPOSE:
 * Application-wide bootstrap helper file loaded early by CodeIgniter 4 before
 * the autoloader and core request lifecycle initialize.
 *
 * RESPONSIBILITIES:
 * 1. Load the pure-PHP `intl` fallback helper when `ext-intl` is unavailable.
 * 2. Host global procedural helpers shared safely across all Optical Stop panels.
 *
 * CONNECTED MODEL:
 * None (global bootstrap file).
 *
 * LOCATION:
 * app/
 */

require_once __DIR__ . '/Helpers/intl_fallback.php';

if (! function_exists('format_inr')) {
    /**
     * FUNCTION: format_inr()
     *
     * PURPOSE:
     * Formats a numeric amount into Indian Rupee notation (e.g. ₹1,250.00).
     *
     * WHY IT IS REQUIRED:
     * Provides consistent currency formatting across Customer, Staff, and Admin views.
     */
    function format_inr(float|int|string $amount, bool $showDecimals = true): string
    {
        $numeric  = (float) $amount;
        $decimals = $showDecimals ? 2 : 0;

        return '₹' . number_format($numeric, $decimals, '.', ',');
    }
}

if (! function_exists('inr_amount_in_words')) {
    /**
     * FUNCTION: inr_amount_in_words()
     *
     * PURPOSE:
     * Converts a numeric INR total into Indian-style English words for TAX INVOICE printing.
     *
     * WHY IT IS REQUIRED:
     * Matches standard GST Tax Invoice formatting ("Amount In Words: Rupees ... Only").
     */
    function inr_amount_in_words(float|int|string $amount): string
    {
        $whole = (int) round((float) $amount);
        if ($whole <= 0) {
            return 'Rupees Zero Only';
        }

        $ones = [
            '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
            'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen',
            'Seventeen', 'Eighteen', 'Nineteen',
        ];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        $convertBelow100 = static function (int $n) use ($ones, $tens): string {
            if ($n < 20) {
                return $ones[$n];
            }

            return trim($tens[(int) floor($n / 10)] . ($n % 10 > 0 ? ' ' . $ones[$n % 10] : ''));
        };

        $parts = [];
        $crores = (int) floor($whole / 10000000);
        $whole %= 10000000;
        $lakhs = (int) floor($whole / 100000);
        $whole %= 100000;
        $thousands = (int) floor($whole / 1000);
        $whole %= 1000;
        $hundreds = (int) floor($whole / 100);
        $rest = $whole % 100;

        if ($crores > 0) {
            $parts[] = $convertBelow100($crores) . ' Crore';
        }
        if ($lakhs > 0) {
            $parts[] = $convertBelow100($lakhs) . ' Lakh';
        }
        if ($thousands > 0) {
            $parts[] = $convertBelow100($thousands) . ' Thousand';
        }
        if ($hundreds > 0) {
            $parts[] = $ones[$hundreds] . ' Hundred';
        }
        if ($rest > 0) {
            $parts[] = ($parts !== [] ? 'And ' : '') . $convertBelow100($rest);
        }

        return 'Rupees ' . trim(implode(' ', $parts)) . ' Only';
    }
}

if (! function_exists('optical_whatsapp_order_url')) {
    /**
     * FUNCTION: optical_whatsapp_order_url()
     *
     * PURPOSE:
     * Builds the `https://wa.me/919808393393?text=...` URL pre-populated with
     * complete itemized order details for customer WhatsApp payment verification.
     *
     * WHY IT IS REQUIRED:
     * Redirects web checkout orders directly to Optical Stop's designated WhatsApp desk.
     *
     * @param array<string, mixed> $order
     */
    function optical_whatsapp_order_url(array $order, string $customerName = '', string $customerPhone = ''): string
    {
        $lines = [
            '*OPTICAL STOP — NEW ORDER CONFIRMATION*',
            'Order #: ' . ($order['order_number'] ?? ''),
        ];
        if ($customerName !== '') {
            $lines[] = 'Customer: ' . $customerName . ($customerPhone !== '' ? ' (' . $customerPhone . ')' : '');
        }
        $lines[] = 'Fulfillment: ' . ucwords(str_replace('_', ' ', (string) ($order['fulfillment_type'] ?? 'delivery')));
        if (! empty($order['shipping_address_text'])) {
            $lines[] = 'Address: ' . $order['shipping_address_text'];
        }
        $lines[] = '';
        $lines[] = '*Ordered Items:*';
        foreach ($order['items'] ?? [] as $idx => $item) {
            $lines[] = ($idx + 1) . '. ' . $item['product_name'] . ' [' . $item['sku'] . '] x ' . $item['quantity'] . ' = Rs. ' . number_format((float) $item['line_total'], 2);
        }
        $lines[] = '';
        $lines[] = 'Subtotal: Rs. ' . number_format((float) ($order['subtotal'] ?? 0), 2);
        if ((float) ($order['member_discount'] ?? 0) > 0) {
            $lines[] = 'Member Discount: -Rs. ' . number_format((float) $order['member_discount'], 2);
        }
        if ((float) ($order['points_discount'] ?? 0) > 0) {
            $lines[] = 'Loyalty Discount: -Rs. ' . number_format((float) $order['points_discount'], 2);
        }
        $lines[] = 'GST (12%): Rs. ' . number_format((float) ($order['tax_amount'] ?? 0), 2);
        $lines[] = '*Payable Total: Rs. ' . number_format((float) ($order['grand_total'] ?? 0), 2) . '*';
        $lines[] = '';
        $lines[] = 'Please share UPI/payment confirmation so Admin can approve this order and issue my Tax Invoice.';

        return 'https://wa.me/919808393393?text=' . rawurlencode(implode("\n", $lines));
    }
}
