<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Admin Staff Management, Permission Assignment, Sales Performance, and
 * Repair & Warranty Ticket Oversight console.
 *
 * LOCATION:
 * app/Views/admin/staff/
 */
$errors = session()->getFlashdata('errors') ?? [];
?>
<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('content') ?>

<div class="os-card-grid os-grid-2">
    <section class="os-card">
        <h2>Store Staff Directory &amp; Sales</h2>
        <table class="os-table os-mt-sm">
            <thead><tr><th>Code</th><th>Staff Member</th><th>Bills / Sales</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($staffList ?? [] as $st): ?>
                    <tr>
                        <td><code><?= esc($st['staff_code']) ?></code></td>
                        <td><strong><?= esc($st['full_name']) ?></strong><br><small class="os-muted"><?= esc($st['designation']) ?> (<?= esc($st['email']) ?>)</small></td>
                        <td><?= esc((string) $st['orders_handled']) ?> bills<br><small><?= esc(format_inr($st['sales_total'], false)) ?></small></td>
                        <td><span class="os-badge <?= (int) $st['is_active'] === 1 ? 'os-badge-success' : 'os-badge-danger' ?>"><?= (int) $st['is_active'] === 1 ? 'Active' : 'Revoked' ?></span></td>
                        <td>
                            <div class="os-action-row">
                                <a href="<?= site_url('admin/hrms/staff/' . $st['user_id']) ?>" class="os-btn os-btn-primary os-btn-sm">HRMS Dossier</a>
                                <a href="<?= site_url('admin/staff/edit/' . $st['user_id']) ?>" class="os-btn os-btn-outline os-btn-sm">Edit &amp; Perms</a>
                                <form action="<?= site_url('admin/staff/revoke/' . $st['user_id']) ?>" method="post" class="os-inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="os-btn os-btn-warn os-btn-sm"><?= (int) $st['is_active'] === 1 ? 'Revoke' : 'Restore Access' ?></button>
                                </form>
                                <form action="<?= site_url('admin/staff/delete/' . $st['user_id']) ?>" method="post" class="os-inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="os-btn os-btn-danger os-btn-sm">Trash</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="os-card">
        <h2>Create New Staff Account</h2>
        <form action="<?= site_url('admin/staff/store') ?>" method="post" class="os-form os-mt-sm" novalidate>
            <?= csrf_field() ?>
            <div class="os-card-grid os-grid-2">
                <input type="text" name="full_name" class="os-input" placeholder="Full Name *" required>
                <input type="email" name="email" class="os-input" placeholder="Staff Email *" required>
            </div>
            <div class="os-card-grid os-grid-2">
                <input type="text" name="phone" class="os-input" placeholder="Phone">
                <input type="password" name="password" class="os-input" placeholder="Temp Password (8+ chars, A1) *" required>
            </div>
            <div class="os-card-grid os-grid-2">
                <input type="text" name="designation" class="os-input" value="Optical Associate" placeholder="Designation *" required>
                <input type="text" name="department" class="os-input" value="Retail Floor" placeholder="Department *" required>
            </div>
            <?php if (! empty($errors)): ?><span class="os-field-error"><?= esc(implode(' ', $errors)) ?></span><?php endif; ?>

            <strong class="os-label">Assign Staff Permissions:</strong>
            <div class="os-card-grid os-grid-2">
                <?php foreach ($staffPermissions ?? [] as $perm): ?>
                    <label class="os-checkbox-label">
                        <input type="checkbox" name="permissions[]" value="<?= esc((string) $perm['id'], 'attr') ?>" checked>
                        <span><?= esc($perm['name']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <button type="submit" class="os-btn os-btn-primary os-btn-sm">Create Staff Account</button>
        </form>
    </section>
</div>

<section class="os-card os-mt-md">
    <h2>Repair &amp; Warranty Requests Oversight</h2>
    <?php if (empty($serviceRequests)): ?>
        <p class="os-muted os-mt-sm">No repair or warranty tickets recorded yet.</p>
    <?php else: ?>
        <table class="os-table os-mt-sm">
            <thead><tr><th>Ticket</th><th>Customer</th><th>Type &amp; Issue</th><th>Assign &amp; Status</th></tr></thead>
            <tbody>
                <?php foreach ($serviceRequests as $req): ?>
                    <tr>
                        <td><strong><?= esc($req['ticket_number']) ?></strong><br><small class="os-muted"><?= esc($req['order_number'] ?? 'In-Store') ?></small></td>
                        <td><?= esc($req['customer_name']) ?></td>
                        <td><strong><?= esc($req['service_type']) ?></strong><br><small class="os-muted"><?= esc($req['issue_description']) ?></small></td>
                        <td>
                            <form action="<?= site_url('admin/services/update/' . $req['id']) ?>" method="post" class="os-form">
                                <?= csrf_field() ?>
                                <div class="os-card-grid os-grid-3">
                                    <select name="assigned_staff_id" class="os-input">
                                        <option value="0">Unassigned</option>
                                        <?php foreach ($staffList ?? [] as $st): ?>
                                            <option value="<?= esc((string) $st['user_id'], 'attr') ?>" <?= (string) $req['assigned_staff_id'] === (string) $st['user_id'] ? 'selected' : '' ?>>
                                                <?= esc($st['full_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select name="status" class="os-input">
                                        <?php foreach (['pending', 'assigned', 'in_progress', 'completed', 'cancelled'] as $stOpt): ?>
                                            <option value="<?= $stOpt ?>" <?= $req['status'] === $stOpt ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $stOpt)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="os-btn os-btn-outline os-btn-sm">Save</button>
                                </div>
                                <input type="text" name="resolution_notes" class="os-input" value="<?= esc($req['resolution_notes'] ?? '') ?>" placeholder="Service / completion notes">
                            </form>
                            <div class="os-action-row os-mt-sm">
                                <?php if ($req['status'] !== 'cancelled'): ?>
                                    <form action="<?= site_url('admin/services/revoke/' . $req['id']) ?>" method="post" class="os-inline-form">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="os-btn os-btn-warn os-btn-sm">Revoke Ticket</button>
                                    </form>
                                <?php endif; ?>
                                <form action="<?= site_url('admin/services/delete/' . $req['id']) ?>" method="post" class="os-inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="os-btn os-btn-danger os-btn-sm">Trash Ticket</button>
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
