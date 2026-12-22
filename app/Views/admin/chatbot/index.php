<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Admin Chatbot Knowledge Base & Escalated Inquiries console (`/admin/chatbot`).
 *
 * LOCATION:
 * app/Views/admin/chatbot/
 */
$errors = session()->getFlashdata('errors') ?? [];
?>
<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('content') ?>

<div class="os-alert <?= ! empty($liveAiActive) ? 'os-alert-success' : 'os-alert-info' ?>">
    <span class="os-alert-badge">CHATBOT ENGINE</span>
    <p class="os-alert-text">
        <?= ! empty($liveAiActive)
            ? 'Live External AI (ChatGPT / Gemini API) is active via .env with saved history, multilingual detection, and Optical Stop catalog grounding.'
            : 'Currently using Built-in Multilingual Optical & Catalog Assistant (`CHATBOT_AI_ENABLED=false` in .env). Add an OpenAI, OpenRouter, Groq, or Google Gemini key in `.env` for full open-domain ChatGPT-style answers across every topic.' ?>
    </p>
</div>

<section class="os-card os-mt-sm">
    <h3>Live AI Provider Configuration (`.env`)</h3>
    <p class="os-muted">
        To unlock full ChatGPT / Gemini open-domain &amp; any-language intelligence while keeping store guardrails active,
        configure <code>CHATBOT_AI_ENABLED=true</code>, <code>CHATBOT_AI_PROVIDER</code> (<code>openai</code> or <code>gemini</code>),
        <code>CHATBOT_AI_API_KEY</code>, and <code>CHATBOT_AI_MODEL</code> in <code>.env</code>. Voice-to-Text works automatically via browser Speech Recognition.
    </p>
</section>

<div class="os-card-grid os-grid-2 os-mt-sm">
    <section class="os-card">
        <h2>Add Approved Chatbot FAQ / Policy</h2>
        <form action="<?= site_url('admin/chatbot/faq') ?>" method="post" class="os-form os-mt-sm" novalidate>
            <?= csrf_field() ?>
            <div class="os-card-grid os-grid-2">
                <select name="category" class="os-input">
                    <?php foreach (['store_info', 'product_info', 'membership', 'offers', 'delivery', 'policies', 'navigation', 'services'] as $cat): ?>
                        <option value="<?= $cat ?>"><?= ucwords(str_replace('_', ' ', $cat)) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="number" name="sort_order" class="os-input" value="10" placeholder="Sort order">
            </div>
            <input type="text" name="question" class="os-input" placeholder="Customer Question *" required>
            <input type="text" name="keywords" class="os-input" placeholder="Comma-separated match keywords (e.g. lens,warranty,delivery) *" required>
            <textarea name="answer" rows="3" class="os-input" placeholder="Approved Optical Stop Answer *" required></textarea>
            <?php if (! empty($errors)): ?><span class="os-field-error"><?= esc(implode(' ', $errors)) ?></span><?php endif; ?>
            <button type="submit" class="os-btn os-btn-primary os-btn-sm">Save FAQ Entry</button>
        </form>
    </section>

    <section class="os-card">
        <h2>Staff Escalated Inquiries</h2>
        <?php if (empty($escalations)): ?>
            <p class="os-muted os-mt-sm">No escalated chatbot conversations pending.</p>
        <?php else: ?>
            <table class="os-table os-mt-sm">
                <thead><tr><th>Contact</th><th>Note</th><th>Updated</th></tr></thead>
                <tbody>
                    <?php foreach ($escalations as $esc): ?>
                        <tr>
                            <td><strong><?= esc($esc['escalation_contact'] ?? '-') ?></strong><br><small class="os-muted"><?= esc($esc['full_name'] ?? 'Guest Visitor') ?></small></td>
                            <td><?= esc($esc['escalation_note'] ?? '') ?></td>
                            <td><small><?= esc($esc['updated_at']) ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>

<section class="os-card os-mt-md">
    <h2>Approved Knowledge Base (<?= esc((string) count($faqs ?? [])) ?>)</h2>
    <table class="os-table os-mt-sm">
        <thead><tr><th>Category</th><th>Question &amp; Answer</th><th>Keywords</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
            <?php foreach ($faqs ?? [] as $faq): ?>
                <tr>
                    <td><span class="os-badge os-badge-navy"><?= esc($faq['category']) ?></span></td>
                    <td><strong><?= esc($faq['question']) ?></strong><br><small class="os-muted"><?= esc($faq['answer']) ?></small></td>
                    <td><code><?= esc($faq['keywords']) ?></code></td>
                    <td><span class="os-badge <?= (int) $faq['is_active'] === 1 ? 'os-badge-success' : 'os-badge-danger' ?>"><?= (int) $faq['is_active'] === 1 ? 'Active' : 'Disabled' ?></span></td>
                    <td>
                        <div class="os-action-row">
                            <details class="os-inline-edit">
                                <summary class="os-btn os-btn-outline os-btn-sm">Edit</summary>
                                <form action="<?= site_url('admin/chatbot/faq/update/' . $faq['id']) ?>" method="post" class="os-form os-inline-edit-panel">
                                    <?= csrf_field() ?>
                                    <select name="category" class="os-input">
                                        <?php foreach (['store_info', 'product_info', 'membership', 'offers', 'delivery', 'policies', 'navigation', 'services'] as $cat): ?>
                                            <option value="<?= $cat ?>" <?= $faq['category'] === $cat ? 'selected' : '' ?>><?= esc(ucwords(str_replace('_', ' ', $cat))) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="text" name="question" class="os-input" value="<?= esc($faq['question'], 'attr') ?>" required>
                                    <input type="text" name="keywords" class="os-input" value="<?= esc($faq['keywords'], 'attr') ?>" required>
                                    <textarea name="answer" rows="3" class="os-input" required><?= esc($faq['answer']) ?></textarea>
                                    <button type="submit" class="os-btn os-btn-primary os-btn-sm">Save FAQ</button>
                                </form>
                            </details>
                            <form action="<?= site_url('admin/chatbot/faq/toggle/' . $faq['id']) ?>" method="post" class="os-inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="os-btn os-btn-warn os-btn-sm"><?= (int) $faq['is_active'] === 1 ? 'Revoke' : 'Enable' ?></button>
                            </form>
                            <form action="<?= site_url('admin/chatbot/faq/delete/' . $faq['id']) ?>" method="post" class="os-inline-form">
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

<?= $this->endSection() ?>
