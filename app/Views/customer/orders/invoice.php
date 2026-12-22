<?php
/**
 * FILE: invoice.php
 *
 * PURPOSE:
 * Printable / save-as-PDF official GST TAX INVOICE formatted identically to
 * Optical Stop's statutory commercial invoice sheet (`TAX INVOICE`, Seller &
 * Statutory Info, Bill To / Ship To / Order Ref columns, HSN/MRP/Rate/Net/CGST/SGST
 * breakdown, Amount In Words, GST Details, Terms & Conditions, and Authorised Signatory).
 *
 * LOCATION:
 * app/Views/customer/orders/
 */
$isPaid       = ($invoice['payment_status'] ?? '') === 'paid';
$taxRate      = (float) ($invoice['tax_rate_percent'] ?? 12.0);
$halfTaxRate  = $taxRate / 2.0;
$subtotal     = (float) ($invoice['subtotal'] ?? 0);
$discount     = (float) ($invoice['discount_total'] ?? 0);
$netTaxable   = max(0.0, $subtotal - $discount);
$totalTax     = (float) ($invoice['tax_amount'] ?? 0);
$cgstTotal    = round($totalTax / 2.0, 2);
$sgstTotal    = round($totalTax - $cgstTotal, 2);
$exactGrand   = $netTaxable + $totalTax;
$roundedGrand = round($exactGrand);
$roundOff     = round($roundedGrand - $exactGrand, 2);
$grandTotal   = (float) ($invoice['grand_total'] ?? $exactGrand);
$discRatio    = $subtotal > 0 ? min(1.0, $discount / $subtotal) : 0.0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($pageTitle ?? 'TAX INVOICE — OPTICAL STOP') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/main.css') ?>">
    <style>
        .os-tax-sheet { background: #ffffff; border: 1.5px solid #1e293b; color: #0f172a; font-size: 12px; line-height: 1.38; }
        .os-tax-title { text-align: center; font-weight: 800; font-size: 15px; letter-spacing: 0.08em; padding: 7px 10px; border-bottom: 1.5px solid #1e293b; background: #f8fafc; text-transform: uppercase; }
        .os-tax-grid-2 { display: grid; grid-template-columns: 1.25fr 1fr; border-bottom: 1px solid #334155; }
        .os-tax-grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; border-bottom: 1px solid #334155; }
        .os-tax-box { padding: 8px 10px; border-right: 1px solid #334155; }
        .os-tax-box:last-child { border-right: 0; }
        .os-tax-box p { margin: 2px 0; }
        .os-tax-table { width: 100%; border-collapse: collapse; font-size: 11px; }
        .os-tax-table th, .os-tax-table td { border: 1px solid #334155; padding: 5px 6px; text-align: left; vertical-align: top; }
        .os-tax-table th { background: #f1f5f9; font-weight: 700; text-transform: none; font-size: 11px; }
        .os-tax-num { text-align: right !important; white-space: nowrap; }
        .os-tax-footer { display: grid; grid-template-columns: 1.35fr 1fr; }
        .os-tax-sign { min-height: 84px; display: flex; flex-direction: column; justify-content: space-between; text-align: right; }
        @media (max-width: 780px) {
            .os-tax-grid-2, .os-tax-grid-3, .os-tax-footer { grid-template-columns: 1fr; }
            .os-tax-box { border-right: 0; border-bottom: 1px solid #334155; }
            .os-tax-sheet { overflow-x: auto; }
        }
        @media print { .os-no-print { display: none !important; } body { background: #fff; } }
    </style>
</head>
<body class="os-body">
    <main class="os-container os-section" style="max-width: 1080px;">
        <div class="os-no-print os-health-header os-mt-sm" style="margin-bottom: 1rem;">
            <div>
                <span class="os-badge <?= $isPaid ? 'os-badge-success' : 'os-badge-amber' ?>">
                    <?= $isPaid ? 'Payment Verified & Admin Approved' : 'Proforma Copy — Awaiting Admin Approval' ?>
                </span>
            </div>
            <div class="os-hero-cta">
                <a href="<?= esc($backUrl ?? site_url('customer/orders/' . $invoice['order_number']), 'attr') ?>" class="os-btn os-btn-outline os-btn-sm">Back to Order</a>
                <?php if ($isPaid): ?>
                    <a href="javascript:window.print()" class="os-btn os-btn-primary os-btn-sm">Print / Save TAX INVOICE</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="os-tax-sheet os-invoice-sheet">
            <div class="os-tax-title">
                TAX INVOICE <?= ! $isPaid ? '(PROFORMA — PENDING ADMIN APPROVAL)' : '' ?>
            </div>

            <!-- Row 1: Seller Details & Statutory Numbers -->
            <div class="os-tax-grid-2">
                <div class="os-tax-box">
                    <p><strong>From: OPTICAL STOP</strong></p>
                    <p>Retail Studio Address: Shop No-8, Kesar Apartment, Sector-3, Opp. Bhagwati Hotel, Charkop Mkt, Kandivali West, Mumbai - 400067</p>
                    <p>Email: care@opticalstop.in</p>
                    <p>Mobile Number: <strong>+91 9808393393</strong></p>
                    <p>Bill No: <strong><?= esc($invoice['invoice_number']) ?></strong></p>
                    <p>Bill Date: <strong><?= esc(date('d-m-Y', strtotime((string) $invoice['issued_at']))) ?></strong></p>
                </div>
                <div class="os-tax-box">
                    <p><strong>GSTIN NO:</strong> 27AADCO1801A1ZM</p>
                    <p><strong>Optical Reg No:</strong> MH/MUM/OPT-2026/008</p>
                    <p><strong>PAN NO:</strong> AADCO1801A</p>
                    <p><strong>State Name:</strong> MAHARASHTRA</p>
                    <p><strong>State Code:</strong> MH</p>
                    <p><strong>Verification:</strong> <?= $isPaid ? 'APPROVED & VERIFIED' : 'PENDING PAYMENT CHECK' ?></p>
                </div>
            </div>

            <!-- Row 2: Bill To / Ship To / Order Reference -->
            <div class="os-tax-grid-3">
                <div class="os-tax-box">
                    <p><strong>Bill To: <?= esc($invoice['full_name']) ?></strong></p>
                    <p>Customer Code: <strong><?= esc($invoice['customer_code']) ?></strong></p>
                    <p>Customer Address: <?= esc($invoice['shipping_address_text'] ?? 'Optical Stop Studio Counter') ?></p>
                    <p>Customer Phone No: <?= esc($invoice['phone'] ?? 'N/A') ?></p>
                    <p>State: MAHARASHTRA &bull; Code: MH</p>
                </div>
                <div class="os-tax-box">
                    <p><strong>Ship To: <?= esc($invoice['full_name']) ?></strong></p>
                    <p>Customer Code: <strong><?= esc($invoice['customer_code']) ?></strong></p>
                    <p>Shipping Address: <?= esc($invoice['shipping_address_text'] ?? 'Store Pickup & Fitting') ?></p>
                    <p>Customer Email: <?= esc($invoice['email'] ?? '') ?></p>
                    <p>Fulfillment: <?= esc(ucwords(str_replace('_', ' ', (string) ($invoice['fulfillment_type'] ?? 'delivery')))) ?></p>
                </div>
                <div class="os-tax-box">
                    <p><strong>Branch Name:</strong> Kandivali West (Mumbai)</p>
                    <p><strong>Order No:</strong> <?= esc($invoice['order_number']) ?></p>
                    <p><strong>Customer ERP Id:</strong> <?= esc($invoice['customer_code']) ?></p>
                    <p><strong>Invoice Reference No:</strong> <?= esc($invoice['invoice_number']) ?></p>
                    <p><strong>Loyalty Credited:</strong> +<?= esc((string) ($invoice['points_earned'] ?? 0)) ?> pts</p>
                </div>
            </div>

            <!-- Row 3: Itemized Tax Table -->
            <table class="os-tax-table">
                <thead>
                    <tr>
                        <th>Sl No.</th>
                        <th>Product Name</th>
                        <th>SkuCode</th>
                        <th>HsnCode</th>
                        <th class="os-tax-num">Qty</th>
                        <th class="os-tax-num">Rate</th>
                        <th class="os-tax-num">Gross Amt</th>
                        <th class="os-tax-num">Disc. Amt</th>
                        <th class="os-tax-num">Net Tax Amt</th>
                        <th class="os-tax-num">CGST (<?= esc((string) $halfTaxRate) ?>%)</th>
                        <th class="os-tax-num">SGST (<?= esc((string) $halfTaxRate) ?>%)</th>
                        <th class="os-tax-num">Amt incl. GST</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        $sumQty      = 0;
                        $sumGross    = 0.0;
                        $sumDisc     = 0.0;
                        $sumNet      = 0.0;
                        $sumCgst     = 0.0;
                        $sumSgst     = 0.0;
                        $sumIncl     = 0.0;
                        $itemsList   = $invoice['items'] ?? [];
                        $itemCount   = count($itemsList);
                    ?>
                    <?php foreach ($itemsList as $idx => $item): ?>
                        <?php
                            $qty      = (int) ($item['quantity'] ?? 1);
                            $rate     = (float) ($item['unit_price'] ?? 0);
                            $gross    = round((float) ($item['line_total'] ?? ($rate * $qty)), 2);
                            $lineDisc = ($idx === $itemCount - 1)
                                ? round($discount - $sumDisc, 2)
                                : round($gross * $discRatio, 2);
                            $lineDisc = max(0.0, min($gross, $lineDisc));
                            $lineNet  = round($gross - $lineDisc, 2);
                            $lineCgst = round($lineNet * ($halfTaxRate / 100.0), 2);
                            $lineSgst = round($lineNet * ($halfTaxRate / 100.0), 2);
                            $lineIncl = round($lineNet + $lineCgst + $lineSgst, 2);
                            $hsn      = str_contains((string) $item['sku'], 'SG') ? '9004' : (str_contains((string) $item['sku'], 'CL') ? '9001' : '9003');

                            $sumQty   += $qty;
                            $sumGross += $gross;
                            $sumDisc  += $lineDisc;
                            $sumNet   += $lineNet;
                            $sumCgst  += $lineCgst;
                            $sumSgst  += $lineSgst;
                            $sumIncl  += $lineIncl;
                        ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td>
                                <strong><?= esc($item['product_name']) ?></strong>
                                <?php if (! empty($item['lens_option']) && $item['lens_option'] !== 'frame_only'): ?>
                                    <br><small><?= esc(\App\Models\OrderModel::LENS_OPTIONS[$item['lens_option']]['label'] ?? $item['lens_option']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= esc($item['sku']) ?></td>
                            <td><?= $hsn ?></td>
                            <td class="os-tax-num"><?= $qty ?></td>
                            <td class="os-tax-num"><?= number_format($rate, 2) ?></td>
                            <td class="os-tax-num"><?= number_format($gross, 2) ?></td>
                            <td class="os-tax-num"><?= number_format($lineDisc, 2) ?></td>
                            <td class="os-tax-num"><?= number_format($lineNet, 2) ?></td>
                            <td class="os-tax-num"><?= number_format($lineCgst, 2) ?></td>
                            <td class="os-tax-num"><?= number_format($lineSgst, 2) ?></td>
                            <td class="os-tax-num"><strong><?= number_format($lineIncl, 2) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" class="os-tax-num">Total</th>
                        <th class="os-tax-num"><?= $sumQty ?></th>
                        <th></th>
                        <th class="os-tax-num"><?= number_format($sumGross, 2) ?></th>
                        <th class="os-tax-num"><?= number_format($sumDisc, 2) ?></th>
                        <th class="os-tax-num"><?= number_format($netTaxable, 2) ?></th>
                        <th class="os-tax-num"><?= number_format($cgstTotal, 2) ?></th>
                        <th class="os-tax-num"><?= number_format($sgstTotal, 2) ?></th>
                        <th class="os-tax-num"><?= number_format($grandTotal, 2) ?></th>
                    </tr>
                    <tr>
                        <th colspan="11" class="os-tax-num">Round off</th>
                        <td class="os-tax-num"><?= number_format($roundOff, 2) ?></td>
                    </tr>
                    <tr>
                        <th colspan="11" class="os-tax-num">Grand Total (INR)</th>
                        <th class="os-tax-num" style="font-size: 13px;"><?= esc(format_inr($grandTotal)) ?></th>
                    </tr>
                </tfoot>
            </table>

            <!-- Row 4: Words, GST Details, Terms & Authorised Signatory -->
            <div class="os-tax-footer">
                <div class="os-tax-box">
                    <p><strong>Amount In Words:</strong> <?= esc(inr_amount_in_words($grandTotal)) ?></p>
                    <p class="os-mt-sm"><strong>GST Details:</strong></p>
                    <p><?= number_format($halfTaxRate, 2) ?>% on Amt <?= number_format($netTaxable, 2) ?> CGST: <?= number_format($cgstTotal, 2) ?></p>
                    <p><?= number_format($halfTaxRate, 2) ?>% on Amt <?= number_format($netTaxable, 2) ?> SGST: <?= number_format($sgstTotal, 2) ?></p>
                    <p class="os-mt-sm"><strong>Declaration:</strong> Subject to MAHARASHTRA Jurisdiction.</p>
                </div>
                <div class="os-tax-box">
                    <p><strong>Terms &amp; Conditions:</strong></p>
                    <p>1) Subject to Mumbai / Maharashtra Jurisdiction as mentioned above.</p>
                    <p>2) Warranty &amp; servicing covered under Optical Stop Digital Frame Passport.</p>
                    <p>3) 14-Day frame adjustment &amp; exchange support across studios.</p>
                    <hr style="border:0; border-top:1px solid #cbd5e1; margin: 6px 0;">
                    <div class="os-tax-sign">
                        <p style="text-align:left;"><strong>Payment Mode:</strong> <?= esc(ucwords(str_replace('_', ' ', (string) $invoice['payment_method']))) ?> (<?= $isPaid ? 'PAID' : 'PENDING' ?>)</p>
                        <div>
                            <p><strong>For OPTICAL STOP</strong></p>
                            <p style="margin-top: 16px;">Authorised Signatory</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
