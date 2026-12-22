<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Admin Multi-Channel Notification Center (`/admin/notifications`) for
 * reviewing post-purchase notification drafts, sending custom customer
 * messages via Web Portal, Email, and WhatsApp, and auditing dispatch history.
 *
 * LOCATION:
 * app/Views/admin/notifications/
 */
$errors = session()->getFlashdata('errors') ?? [];
$mode   = $channelConfig['post_purchase_mode'] ?? 'manual';

$statusBadge = static function (string $status): string {
    return match ($status) {
        'sent'         => 'os-badge-success',
        'manual_ready' => 'os-badge-teal',
        'failed'       => 'os-badge-danger',
        'pending'      => 'os-badge-amber',
        default        => 'os-badge-navy',
    };
};
?>
<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('content') ?>

<!-- Channel Readiness & Workflow Toggle -->
<div class="os-card-grid os-grid-4">
    <div class="os-card os-kpi-card">
        <span class="os-badge os-badge-success">Web Portal</span>
        <h2 class="os-mt-sm">Live</h2>
        <p class="os-muted"><small>Delivers instantly to Customer Dashboard &amp; Alerts</small></p>
    </div>
    <div class="os-card os-kpi-card">
        <span class="os-badge <?= ! empty($channelConfig['email_enabled']) ? 'os-badge-success' : 'os-badge-teal' ?>">Email Mailer</span>
        <h2 class="os-mt-sm"><?= ! empty($channelConfig['email_enabled']) ? 'SMTP Live' : 'Manual Mailto' ?></h2>
        <p class="os-muted"><small><?= ! empty($channelConfig['email_enabled']) ? 'Auto-sending via .env SMTP' : 'Pre-fills Mail App link (`MAIL_ENABLED=false`)' ?></small></p>
    </div>
    <div class="os-card os-kpi-card">
        <span class="os-badge <?= ! empty($channelConfig['whatsapp_enabled']) ? 'os-badge-success' : 'os-badge-teal' ?>">WhatsApp</span>
        <h2 class="os-mt-sm"><?= ! empty($channelConfig['whatsapp_enabled']) ? 'Cloud API Live' : 'Click-to-Chat' ?></h2>
        <p class="os-muted"><small><?= ! empty($channelConfig['whatsapp_enabled']) ? 'Meta Cloud API configured' : 'Generates 1-click `wa.me` send link' ?></small></p>
    </div>
    <div class="os-card os-kpi-card">
        <span class="os-badge <?= $mode === 'manual' ? 'os-badge-amber' : 'os-badge-success' ?>">Post-Purchase Rule</span>
        <form action="<?= site_url('admin/notifications/mode') ?>" method="post" class="os-form os-mt-sm">
            <?= csrf_field() ?>
            <select name="post_purchase_mode" class="os-input">
                <option value="manual" <?= $mode === 'manual' ? 'selected' : '' ?>>Manual Review &amp; Send (Recommended)</option>
                <option value="auto" <?= $mode === 'auto' ? 'selected' : '' ?>>Automatic Send on Purchase</option>
            </select>
            <button type="submit" class="os-btn os-btn-outline os-btn-sm">Save Mode</button>
        </form>
    </div>
</div>

<!-- Post-Purchase Queue (Waiting for Manual Admin Send) -->
<section class="os-card os-mt-md">
    <div class="os-health-header">
        <div>
            <h2>Post-Purchase Notification Queue (<?= esc((string) count($pendingQueue ?? [])) ?> Pending Review)</h2>
            <p class="os-muted">Orders placed online or at the store counter appear here ready to send across Web, Email, and WhatsApp.</p>
        </div>
    </div>

    <?php if (empty($pendingQueue)): ?>
        <p class="os-muted os-mt-sm">No post-purchase drafts waiting for review right now. New checkouts or POS bills will queue here automatically.</p>
    <?php else: ?>
        <div class="os-form os-mt-sm">
            <?php foreach ($pendingQueue as $draft): ?>
                <form action="<?= site_url('admin/notifications/dispatch-draft/' . $draft['id']) ?>" method="post" class="os-card os-form">
                    <?= csrf_field() ?>
                    <div class="os-form-row-between">
                        <div>
                            <strong><?= esc($draft['customer_name']) ?></strong>
                            <span class="os-badge os-badge-navy"><?= esc($draft['customer_code']) ?></span>
                            <?php if (! empty($draft['order_number'])): ?>
                                <span class="os-badge os-badge-teal">Order <?= esc($draft['order_number']) ?></span>
                            <?php endif; ?>
                            <small class="os-muted">&bull; <?= esc($draft['customer_email'] ?? '-') ?> &bull; <?= esc($draft['customer_phone'] ?? 'No phone') ?></small>
                        </div>
                        <small class="os-muted">Queued: <?= esc($draft['created_at']) ?></small>
                    </div>

                    <input type="text" name="title" class="os-input" value="<?= esc($draft['title'], 'attr') ?>" required>
                    <textarea name="message" rows="2" class="os-input" required><?= esc($draft['message']) ?></textarea>

                    <div class="os-form-row-between">
                        <div class="os-hero-cta">
                            <label class="os-checkbox-label"><input type="checkbox" name="send_web" value="1" checked><span>Web Portal</span></label>
                            <label class="os-checkbox-label"><input type="checkbox" name="send_email" value="1" checked><span>Email</span></label>
                            <label class="os-checkbox-label"><input type="checkbox" name="send_whatsapp" value="1" checked><span>WhatsApp</span></label>
                        </div>
                        <div class="os-action-row">
                            <?php if (! empty($draft['whatsapp_url'])): ?>
                                <a href="<?= esc($draft['whatsapp_url'], 'attr') ?>" target="_blank" rel="noopener" class="os-btn os-btn-outline os-btn-sm">Preview WhatsApp</a>
                            <?php endif; ?>
                            <button type="submit" class="os-btn os-btn-primary os-btn-sm">Generate &amp; Send Now</button>
                            <button type="submit" formaction="<?= site_url('admin/notifications/revoke/' . $draft['id']) ?>" formnovalidate class="os-btn os-btn-warn os-btn-sm">Revoke</button>
                            <button type="submit" formaction="<?= site_url('admin/notifications/delete/' . $draft['id']) ?>" formnovalidate class="os-btn os-btn-danger os-btn-sm">Trash</button>
                        </div>
                    </div>
                </form>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Manual Custom Notification Generator -->
<section class="os-card os-mt-md">
    <h2>Generate Manual Customer Notification</h2>
    <p class="os-muted">Send order updates, ready-for-pickup alerts, lens care reminders, or offers directly via Web, Email, and WhatsApp.</p>

    <form action="<?= site_url('admin/notifications/send') ?>" method="post" class="os-form os-mt-sm" novalidate>
        <?= csrf_field() ?>
        <div class="os-card-grid os-grid-3">
            <div class="os-form-group">
                <label class="os-label" for="notif_customer">Customer *</label>
                <select id="notif_customer" name="customer_id" class="os-input" required>
                    <option value="">-- Select Customer --</option>
                    <?php foreach ($customers ?? [] as $cust): ?>
                        <option value="<?= esc((string) $cust['id'], 'attr') ?>" <?= (string) old('customer_id') === (string) $cust['id'] ? 'selected' : '' ?>>
                            <?= esc($cust['full_name']) ?> (<?= esc($cust['customer_code']) ?> &bull; <?= esc($cust['phone'] ?: $cust['email']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="os-form-group">
                <label class="os-label" for="notif_order">Link Recent Order (Optional)</label>
                <select id="notif_order" name="order_id" class="os-input">
                    <option value="">None / General Message</option>
                    <?php foreach ($recentOrders ?? [] as $ord): ?>
                        <option value="<?= esc((string) $ord['id'], 'attr') ?>">
                            <?= esc($ord['order_number']) ?> &mdash; <?= esc($ord['customer_name']) ?> (<?= esc(format_inr($ord['grand_total'], false)) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="os-form-group">
                <label class="os-label" for="notif_category">Category *</label>
                <select id="notif_category" name="category" class="os-input">
                    <option value="order">Order Confirmation / Pickup</option>
                    <option value="care">Lens Care Reminder</option>
                    <option value="offer">Promotional Offer</option>
                    <option value="warranty">Warranty / Repair Update</option>
                    <option value="general">General Store Notice</option>
                </select>
            </div>
        </div>

        <div class="os-form-group">
            <label class="os-label" for="notif_title">Notification Title / Email Subject *</label>
            <input type="text" id="notif_title" name="title" class="os-input" value="<?= esc(old('title')) ?>" placeholder="e.g. Your Eyewear is Ready for Pickup at Optical Stop!" required>
        </div>

        <div class="os-form-group">
            <label class="os-label" for="notif_message">Message Body *</label>
            <textarea id="notif_message" name="message" rows="3" class="os-input" placeholder="Write the customer message to send across Web, Email, and WhatsApp..." required><?= esc(old('message')) ?></textarea>
        </div>

        <?php if (! empty($errors)): ?><span class="os-field-error"><?= esc(implode(' ', $errors)) ?></span><?php endif; ?>

        <div class="os-form-row-between">
            <div class="os-hero-cta">
                <label class="os-checkbox-label"><input type="checkbox" name="send_web" value="1" checked><span>Send on Web Portal</span></label>
                <label class="os-checkbox-label"><input type="checkbox" name="send_email" value="1" checked><span>Send via Email</span></label>
                <label class="os-checkbox-label"><input type="checkbox" name="send_whatsapp" value="1" checked><span>Send via WhatsApp</span></label>
            </div>
            <button type="submit" class="os-btn os-btn-primary">Generate &amp; Dispatch Notification</button>
        </div>
    </form>
</section>

<!-- Multi-Channel Dispatch History -->
<section class="os-card os-mt-md">
    <h2>Recent Multi-Channel Dispatches</h2>
    <?php if (empty($dispatches)): ?>
        <p class="os-muted os-mt-sm">No notifications dispatched yet.</p>
    <?php else: ?>
        <table class="os-table os-mt-sm">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Title &amp; Message</th>
                    <th>Web</th>
                    <th>Email</th>
                    <th>WhatsApp</th>
                    <th>Quick Send Links</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($dispatches as $row): ?>
                    <tr>
                        <td>
                            <strong><?= esc($row['customer_name']) ?></strong><br>
                            <small class="os-muted"><?= esc($row['order_number'] ?? $row['customer_code']) ?></small>
                        </td>
                        <td>
                            <strong><?= esc($row['title']) ?></strong><br>
                            <small class="os-muted"><?= esc(mb_strimwidth((string) $row['message'], 0, 110, '...')) ?></small>
                        </td>
                        <td><span class="os-badge <?= $statusBadge((string) $row['web_status']) ?>"><?= esc(ucfirst(str_replace('_', ' ', (string) $row['web_status']))) ?></span></td>
                        <td><span class="os-badge <?= $statusBadge((string) $row['email_status']) ?>"><?= esc(ucfirst(str_replace('_', ' ', (string) $row['email_status']))) ?></span></td>
                        <td><span class="os-badge <?= $statusBadge((string) $row['whatsapp_status']) ?>"><?= esc(ucfirst(str_replace('_', ' ', (string) $row['whatsapp_status']))) ?></span></td>
                        <td>
                            <div class="os-action-row">
                                <?php if (! empty($row['whatsapp_url'])): ?>
                                    <a href="<?= esc($row['whatsapp_url'], 'attr') ?>" target="_blank" rel="noopener" class="os-btn os-btn-outline os-btn-sm">WhatsApp</a>
                                <?php endif; ?>
                                <?php if (! empty($row['mailto_url'])): ?>
                                    <a href="<?= esc($row['mailto_url'], 'attr') ?>" class="os-btn os-btn-outline os-btn-sm">Mail App</a>
                                <?php endif; ?>
                                <?php if (($row['dispatch_status'] ?? '') !== 'revoked'): ?>
                                    <form action="<?= site_url('admin/notifications/revoke/' . $row['id']) ?>" method="post" class="os-inline-form">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="os-btn os-btn-warn os-btn-sm">Revoke</button>
                                    </form>
                                <?php endif; ?>
                                <form action="<?= site_url('admin/notifications/delete/' . $row['id']) ?>" method="post" class="os-inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="os-btn os-btn-danger os-btn-sm">Trash</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>