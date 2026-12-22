<?php
/**
 * FILE: _visual_charts.php
 *
 * PURPOSE:
 * Zero-dependency pure HTML5/CSS3 + inline SVG Business Intelligence Graphs for
 * Admin Reports & Analytics and the Owner Dashboard:
 * 1. 14-Day Revenue & Order Trend Line/Area SVG Graph
 * 2. Order Approval & Fulfillment Lifecycle SVG Donut Chart
 * 3. Top-Selling Eyewear Frames SVG Column Graph (Analytics full view)
 * 4. Stock Deadlock Ageing Distribution Bar Graph (Analytics full view)
 *
 * LOCATION:
 * app/Views/admin/analytics/
 */
$dailySeries  = $dailySeries ?? [];
$orderMix     = $orderMix ?? ['approved_done' => 0, 'awaiting_wa' => 0, 'in_progress' => 0, 'cancelled_returned' => 0, 'total' => 0];
$showExtended = $showExtended ?? true;

// Build SVG polyline points for 14-day revenue
$svgW    = 560;
$svgH    = 190;
$padL    = 46;
$padR    = 16;
$padT    = 18;
$padB    = 32;
$plotW   = $svgW - $padL - $padR;
$plotH   = $svgH - $padT - $padB;
$maxRev  = 100.0;
foreach ($dailySeries as $pt) {
    $maxRev = max($maxRev, (float) $pt['revenue']);
}
$maxRev *= 1.15;

$nPts       = max(1, count($dailySeries));
$polyPoints = [];
$dotNodes   = [];
foreach ($dailySeries as $i => $pt) {
    $x = $nPts > 1 ? $padL + ($i / ($nPts - 1)) * $plotW : $padL + ($plotW * 0.5);
    $y = $padT + $plotH - (((float) $pt['revenue'] / $maxRev) * $plotH);
    $polyPoints[] = round($x, 1) . ',' . round($y, 1);
    $dotNodes[]   = [
        'x'       => round($x, 1),
        'y'       => round($y, 1),
        'label'   => $pt['label'],
        'revenue' => (float) $pt['revenue'],
        'orders'  => (int) $pt['orders'],
        'showLbl' => ($i === 0 || $i === (int) floor($nPts / 2) || $i === $nPts - 1),
    ];
}
$baseY      = $padT + $plotH;
$areaPoints = $dotNodes !== []
    ? ($dotNodes[0]['x'] . ',' . $baseY . ' ' . implode(' ', $polyPoints) . ' ' . $dotNodes[count($dotNodes) - 1]['x'] . ',' . $baseY)
    : '';

// Build Donut ring strokes (circumference = 2 * pi * 54 = 339.29)
$circ       = 339.29;
$mixTotal   = max(1, (int) $orderMix['total']);
$segments   = [
    ['label' => 'Delivered / Completed', 'count' => (int) $orderMix['approved_done'], 'color' => '#0f766e'],
    ['label' => 'In Crafting / Shipped', 'count' => (int) $orderMix['in_progress'], 'color' => '#0a344a'],
    ['label' => 'Awaiting WhatsApp Approval', 'count' => (int) $orderMix['awaiting_wa'], 'color' => '#d97706'],
    ['label' => 'Cancelled / Returned', 'count' => (int) $orderMix['cancelled_returned'], 'color' => '#dc2626'],
];
?>
<div class="os-card-grid os-grid-2 os-mt-md">
    <!-- Graph 1: 14-Day Revenue Trend SVG Area & Line Chart -->
    <section class="os-card">
        <div class="os-health-header">
            <div>
                <span class="os-badge os-badge-teal">Live Revenue Graph</span>
                <h3 class="os-mt-sm">14-Day Daily Sales Trend</h3>
            </div>
            <small class="os-muted">Peak: <?= esc(format_inr($maxRev / 1.15, false)) ?></small>
        </div>

        <svg viewBox="0 0 <?= $svgW ?> <?= $svgH ?>" style="width:100%; height:auto; display:block; margin-top:0.5rem;" role="img" aria-label="14-Day Daily Revenue Trend Graph">
            <defs>
                <linearGradient id="osRevFill" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#0b3d56" stop-opacity="0.28"/>
                    <stop offset="100%" stop-color="#0b3d56" stop-opacity="0.02"/>
                </linearGradient>
            </defs>

            <?php for ($g = 0; $g <= 3; $g++): ?>
                <?php
                    $gy   = round($padT + ($plotH * ($g / 3)), 1);
                    $gVal = round($maxRev * (1 - ($g / 3)));
                ?>
                <line x1="<?= $padL ?>" y1="<?= $gy ?>" x2="<?= $svgW - $padR ?>" y2="<?= $gy ?>" stroke="#e2e8f0" stroke-dasharray="3,3" stroke-width="1"/>
                <text x="<?= $padL - 6 ?>" y="<?= $gy + 4 ?>" text-anchor="end" font-size="9.5" fill="#64748b">₹<?= number_format($gVal) ?></text>
            <?php endfor; ?>

            <?php if ($areaPoints !== ''): ?>
                <polygon points="<?= esc($areaPoints, 'attr') ?>" fill="url(#osRevFill)"/>
                <polyline fill="none" stroke="#0b3d56" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" points="<?= esc(implode(' ', $polyPoints), 'attr') ?>"/>
            <?php endif; ?>

            <?php foreach ($dotNodes as $dn): ?>
                <circle cx="<?= $dn['x'] ?>" cy="<?= $dn['y'] ?>" r="3.6" fill="<?= $dn['revenue'] > 0 ? '#0f766e' : '#94a3b8' ?>" stroke="#ffffff" stroke-width="1.5">
                    <title><?= esc($dn['label'] . ': ' . format_inr($dn['revenue'], false) . ' (' . $dn['orders'] . ' orders)') ?></title>
                </circle>
                <?php if ($dn['showLbl']): ?>
                    <text x="<?= $dn['x'] ?>" y="<?= $svgH - 8 ?>" text-anchor="middle" font-size="9.5" fill="#526473"><?= esc($dn['label']) ?></text>
                <?php endif; ?>
            <?php endforeach; ?>
        </svg>
    </section>

    <!-- Graph 2: Order Approval & Fulfillment Lifecycle Donut Chart -->
    <section class="os-card">
        <div class="os-health-header">
            <div>
                <span class="os-badge os-badge-navy">Fulfillment Mix</span>
                <h3 class="os-mt-sm">Order Status Breakdown</h3>
            </div>
            <small class="os-muted"><?= esc((string) $orderMix['total']) ?> total orders</small>
        </div>

        <div style="display:flex; align-items:center; gap:1.5rem; flex-wrap:wrap; margin-top:0.75rem;">
            <svg width="146" height="146" viewBox="0 0 140 140" role="img" aria-label="Order Status Donut Chart" style="flex-shrink:0;">
                <circle cx="70" cy="70" r="54" fill="none" stroke="#eef3f7" stroke-width="18"/>
                <?php if ((int) $orderMix['total'] > 0): ?>
                    <?php $offset = 0.0; ?>
                    <?php foreach ($segments as $seg): ?>
                        <?php if ($seg['count'] > 0): ?>
                            <?php $segLen = ($seg['count'] / $mixTotal) * $circ; ?>
                            <circle cx="70" cy="70" r="54" fill="none"
                                    stroke="<?= esc($seg['color'], 'attr') ?>"
                                    stroke-width="18"
                                    stroke-dasharray="<?= round($segLen, 2) ?> <?= round($circ - $segLen, 2) ?>"
                                    stroke-dashoffset="-<?= round($offset, 2) ?>"
                                    transform="rotate(-90 70 70)"/>
                            <?php $offset += $segLen; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
                <text x="70" y="67" text-anchor="middle" font-size="20" font-weight="800" fill="#0a344a"><?= esc((string) $orderMix['total']) ?></text>
                <text x="70" y="83" text-anchor="middle" font-size="9.5" fill="#526473">ORDERS</text>
            </svg>

            <div style="flex:1; min-width:180px; display:flex; flex-direction:column; gap:0.55rem;">
                <?php foreach ($segments as $seg): ?>
                    <?php $pct = (int) round(($seg['count'] / $mixTotal) * 100); ?>
                    <div class="os-form-row-between" style="font-size:0.84rem;">
                        <span style="display:inline-flex; align-items:center; gap:0.45rem;">
                            <span style="width:10px; height:10px; border-radius:50%; background:<?= esc($seg['color'], 'attr') ?>; display:inline-block;"></span>
                            <?= esc($seg['label']) ?>
                        </span>
                        <strong><?= esc((string) $seg['count']) ?> (<?= $orderMix['total'] > 0 ? $pct : 0 ?>%)</strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</div>

<?php if ($showExtended): ?>
<div class="os-card-grid os-grid-2 os-mt-md">
    <!-- Graph 3: Top Best-Selling Products SVG Column Chart -->
    <section class="os-card">
        <div class="os-health-header">
            <div>
                <span class="os-badge os-badge-success">Product Demand Graph</span>
                <h3 class="os-mt-sm">Top Selling Eyewear &amp; Lenses (Units Sold)</h3>
            </div>
        </div>
        <?php
            $chartTop  = array_slice($topProducts ?? [], 0, 6);
            $maxUnit   = 1;
            foreach ($chartTop as $ct) {
                $maxUnit = max($maxUnit, (int) $ct['units_sold']);
            }
            $barW      = 540;
            $barH      = 190;
            $colCount  = max(1, count($chartTop));
            $slotW     = ($barW - 40) / $colCount;
        ?>
        <svg viewBox="0 0 <?= $barW ?> <?= $barH ?>" style="width:100%; height:auto; display:block; margin-top:0.5rem;" role="img" aria-label="Top Products Units Sold Bar Graph">
            <line x1="20" y1="145" x2="<?= $barW - 20 ?>" y2="145" stroke="#cbd5e1" stroke-width="1"/>
            <?php foreach ($chartTop as $idx => $ct): ?>
                <?php
                    $sold  = (int) $ct['units_sold'];
                    $hPx   = max(6, (int) round(($sold / $maxUnit) * 110));
                    $bx    = 26 + ($idx * $slotW) + ($slotW - 44) * 0.5;
                    $by    = 145 - $hPx;
                    $short = mb_strlen((string) $ct['name']) > 12 ? mb_substr((string) $ct['name'], 0, 11) . '…' : $ct['name'];
                ?>
                <rect x="<?= round($bx, 1) ?>" y="<?= $by ?>" width="44" height="<?= $hPx ?>" rx="6" fill="<?= $idx === 0 ? '#0f766e' : '#0a344a' ?>">
                    <title><?= esc($ct['name'] . ': ' . $sold . ' units sold') ?></title>
                </rect>
                <text x="<?= round($bx + 22, 1) ?>" y="<?= $by - 6 ?>" text-anchor="middle" font-size="10.5" font-weight="700" fill="#0a344a"><?= $sold ?></text>
                <text x="<?= round($bx + 22, 1) ?>" y="164" text-anchor="middle" font-size="9" fill="#526473"><?= esc($short) ?></text>
            <?php endforeach; ?>
        </svg>
    </section>

    <!-- Graph 4: Stock Ageing & Deadlock Distribution Bars -->
    <section class="os-card">
        <div class="os-health-header">
            <div>
                <span class="os-badge os-badge-amber">Inventory Ageing Graph</span>
                <h3 class="os-mt-sm">Stock Health vs Deadlock Risk</h3>
            </div>
            <a href="<?= site_url('admin/dead-stock') ?>" class="os-btn os-btn-outline os-btn-sm">Deadlock Tool</a>
        </div>
        <?php
            $deadSum  = $deadStockSummary ?? [];
            $buckets  = [
                ['label' => 'Active / Fresh Stock SKUs', 'val' => max(0, (int) ($deadSum['total_skus'] ?? 0) - (int) ($deadSum['slow_count'] ?? 0) - (int) ($deadSum['critical_count'] ?? 0)), 'color' => '#0f766e'],
                ['label' => 'Slow-Moving SKUs (61–90d)', 'val' => (int) ($deadSum['slow_count'] ?? 0), 'color' => '#d97706'],
                ['label' => 'Dead Risk / Critical SKUs (91d+)', 'val' => (int) ($deadSum['critical_count'] ?? 0), 'color' => '#dc2626'],
            ];
            $maxB = 1;
            foreach ($buckets as $bk) {
                $maxB = max($maxB, $bk['val']);
            }
        ?>
        <div class="os-form os-mt-sm">
            <?php foreach ($buckets as $bk): ?>
                <?php $w = (int) round(($bk['val'] / $maxB) * 100); ?>
                <div>
                    <div class="os-form-row-between" style="font-size:0.86rem;">
                        <strong><?= esc($bk['label']) ?></strong>
                        <span><?= esc((string) $bk['val']) ?> SKUs</span>
                    </div>
                    <div class="os-bar-track os-mt-sm" style="height:12px;">
                        <div class="os-bar-fill" style="width: <?= $w ?>%; background: <?= esc($bk['color'], 'attr') ?>;"></div>
                    </div>
                </div>
            <?php endforeach; ?>
            <p class="os-muted os-mt-sm" style="margin-bottom:0;">
                <small>Dead-stock inventory value blocked: <strong><?= esc(format_inr($deadSum['dead_stock_value'] ?? 0, false)) ?></strong></small>
            </p>
        </div>
    </section>
</div>
<?php endif; ?>
