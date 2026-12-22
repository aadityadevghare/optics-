<?php
/**
 * FILE: index.php
 *
 * PURPOSE:
 * Full-page conversational Optical Stop Support Chatbot (`/chatbot`) with
 * saved conversation history, New Chat control, multilingual selector,
 * Voice-to-Text microphone input, engine mode indicator, and staff escalation.
 *
 * LOCATION:
 * app/Views/chatbot/
 */
$errors = session()->getFlashdata('errors') ?? [];
$languages = [
    'en-IN' => 'English / Auto',
    'hi-IN' => 'हिन्दी (Hindi)',
    'mr-IN' => 'मराठी (Marathi)',
    'ta-IN' => 'தமிழ் (Tamil)',
    'bn-IN' => 'বাংলা (Bengali)',
    'es-ES' => 'Español (Spanish)',
    'fr-FR' => 'Français (French)',
    'de-DE' => 'Deutsch (German)',
    'ar-SA' => 'العربية (Arabic)',
    'ja-JP' => '日本語 (Japanese)',
];
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<section class="os-section">
    <div class="os-container">
        <div class="os-health-header">
            <div>
                <span class="os-eyebrow">Multilingual AI &amp; Voice Care</span>
                <h1>Optical Stop Assistant</h1>
            </div>
            <div class="os-hero-cta">
                <span class="os-badge <?= ! empty($liveAiActive) ? 'os-badge-success' : 'os-badge-teal' ?>">
                    <?= ! empty($liveAiActive) ? 'Live AI Active (ChatGPT / Gemini API)' : 'Built-In Smart Assistant (Fallback Engine)' ?>
                </span>
                <form action="<?= site_url('chatbot/new') ?>" method="post" class="os-inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="os-btn os-btn-outline os-btn-sm">+ New Conversation</button>
                </form>
            </div>
        </div>

        <div class="os-catalog-layout os-mt-md">
            <!-- Saved Conversation History Sidebar -->
            <aside class="os-card os-filter-sidebar">
                <h2>Saved Chat History</h2>
                <p class="os-muted"><small>Every thread is saved to the database so you can revisit past questions anytime.</small></p>
                <div class="os-history-list os-mt-sm">
                    <?php foreach ($savedConversations ?? [] as $item): ?>
                        <?php $isCurrent = (int) ($conversation['id'] ?? 0) === (int) $item['id']; ?>
                        <a href="<?= site_url('chatbot/session/' . $item['id']) ?>" class="os-history-item <?= $isCurrent ? 'is-current' : '' ?>">
                            <strong><?= esc(mb_strimwidth((string) ($item['preview'] ?? 'Conversation'), 0, 42, '...')) ?></strong>
                            <small><?= esc(date('d M, H:i', strtotime((string) ($item['updated_at'] ?? $item['created_at'])))) ?></small>
                        </a>
                    <?php endforeach; ?>
                </div>
            </aside>

            <!-- Active Conversational Thread -->
            <div class="os-card">
                <div class="os-chat-thread" aria-live="polite">
                    <?php foreach ($messages ?? [] as $msg): ?>
                        <div class="os-chat-bubble os-chat-<?= esc($msg['sender_role'], 'attr') ?>">
                            <div class="os-chat-meta">
                                <strong><?= $msg['sender_role'] === 'user' ? 'You' : ($msg['sender_role'] === 'system' ? 'Support Desk' : 'Optical Assistant') ?></strong>
                                <small class="os-muted"><?= esc(date('H:i', strtotime((string) $msg['created_at']))) ?></small>
                                <?php if ($msg['sender_role'] === 'assistant'): ?>
                                    <small class="os-muted">(<?= esc(str_replace('_', ' ', (string) $msg['engine_mode'])) ?>)</small>
                                <?php endif; ?>
                            </div>
                            <p><?= preg_replace(
                                '#(https?://[^\s<]+)#',
                                '<a href="$1" target="_blank" rel="noopener" class="os-chat-link">$1</a>',
                                esc($msg['message_text'])
                            ) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>

                <form action="<?= site_url('chatbot/ask') ?>" method="post" class="os-form os-mt-md" novalidate>
                    <?= csrf_field() ?>
                    <div class="os-form-row-between">
                        <label for="chat_message" class="os-label">Ask any question by typing or speaking in any language</label>
                        <div class="os-voice-controls">
                            <select name="language" id="os-chat-lang" class="os-input os-lang-select" aria-label="Chat language">
                                <?php foreach ($languages as $code => $label): ?>
                                    <option value="<?= esc($code, 'attr') ?>"><?= esc($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="button" id="os-chat-mic" class="os-btn os-btn-outline os-btn-sm" title="Voice to Text">🎙️ Speak</button>
                            <button type="button" id="os-chat-speak" class="os-btn os-btn-outline os-btn-sm" title="Read last reply aloud">🔊 Listen</button>
                        </div>
                    </div>
                    <div class="os-header-search">
                        <input type="text" id="chat_message" name="message" class="os-input" placeholder="e.g. Titanium frames, oval face frames, or ask anything..." required autofocus>
                        <button type="submit" class="os-btn os-btn-primary">Send</button>
                    </div>
                    <small id="os-chat-voice-status" class="os-muted"></small>
                    <?php if (! empty($errors['message'])): ?><span class="os-field-error"><?= esc($errors['message']) ?></span><?php endif; ?>
                </form>

                <!-- Quick One-Click Questions -->
                <div class="os-mt-sm">
                    <small class="os-muted"><strong>Quick Questions:</strong></small>
                    <div class="os-hero-cta os-mt-sm">
                        <?php foreach (['Show me titanium frames', 'Show best sellers', 'Which frames fit an oval face?', 'What are your store hours?'] as $quick): ?>
                            <form action="<?= site_url('chatbot/ask') ?>" method="post" class="os-inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="message" value="<?= esc($quick, 'attr') ?>">
                                <button type="submit" class="os-btn os-btn-outline os-btn-sm"><?= esc($quick) ?></button>
                            </form>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Staff Escalation & Safety Notice -->
        <div class="os-card-grid os-grid-2 os-mt-md">
            <section class="os-card">
                <h3>Need Human Store Staff?</h3>
                <p class="os-muted">Escalate your question so an Optical Stop optician can reach back during store hours.</p>
                <form action="<?= site_url('chatbot/escalate') ?>" method="post" class="os-form os-mt-sm" novalidate>
                    <?= csrf_field() ?>
                    <input type="text" name="escalation_contact" class="os-input" placeholder="Your Phone or Email *" value="<?= esc($currentUser['email'] ?? old('escalation_contact')) ?>" required>
                    <?php if (! empty($errors['escalation_contact'])): ?><span class="os-field-error"><?= esc($errors['escalation_contact']) ?></span><?php endif; ?>
                    <textarea name="escalation_note" rows="2" class="os-input" placeholder="Briefly describe how our staff can assist *" required><?= esc(old('escalation_note')) ?></textarea>
                    <?php if (! empty($errors['escalation_note'])): ?><span class="os-field-error"><?= esc($errors['escalation_note']) ?></span><?php endif; ?>
                    <button type="submit" class="os-btn os-btn-outline os-btn-sm">Request Staff Assistance</button>
                </form>
            </section>

            <section class="os-card">
                <h3>Care &amp; Privacy Guardrails</h3>
                <p class="os-muted">
                    &bull; Full Live AI (OpenAI ChatGPT / Google Gemini) activates automatically when <code>CHATBOT_AI_API_KEY</code> is configured in <code>.env</code>.<br>
                    &bull; Never provides medical eye diagnoses or discloses private orders/prescriptions without authentication.
                </p>
                <?php if (! empty($faqs)): ?>
                    <h4 class="os-mt-sm">Popular Store Topics</h4>
                    <ul class="os-muted">
                        <?php foreach (array_slice($faqs, 0, 4) as $faq): ?>
                            <li><small><?= esc($faq['question']) ?></small></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>
    </div>
</section>

<?= $this->endSection() ?>