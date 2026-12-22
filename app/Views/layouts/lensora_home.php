<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="base-url" content="<?= esc(base_url()) ?>">
    <meta name="csrf-name" content="<?= esc(csrf_token()) ?>">
    <meta name="csrf-hash" content="<?= esc(csrf_hash()) ?>">
    <?php $store = $storeConfig ?? config('Store'); ?>
    <title><?= esc($pageTitle ?? ($store->brandName . ' — Premium Eyewear & Optical Care')) ?></title>
    <meta name="description" content="Discover handcrafted eyeglasses, UV400 polarized sunglasses, blue-light computer glasses, kids frames, and free digital eye tests.">

    <!-- Google Fonts: Plus Jakarta Sans + Playfair Display -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 + Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Lenskart-Benchmark Storefront UI Stylesheet Bundle -->
    <link rel="stylesheet" href="<?= base_url('assets/lensora/css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/lensora/css/main.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/lensora/css/components.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/lensora/css/harmony.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/lensora/css/commercial.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/lensora/css/motion.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/lensora/css/animations.css') ?>">
    <style>
        /* Scoped Optical Stop Floating Chatbot Dock Compatibility */
        .os-chatbot-dock{position:fixed;right:1.25rem;bottom:1.25rem;z-index:1060;display:flex;flex-direction:column;align-items:flex-end;gap:.75rem}
        .os-chatbot-checkbox{display:none}
        .os-chatbot-drawer{display:none;width:370px;max-width:calc(100vw - 2rem);background:#fff;border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 24px 50px rgba(15,23,42,.24);overflow:hidden;flex-direction:column}
        .os-chatbot-checkbox:checked ~ .os-chatbot-drawer{display:flex}
        .os-widget-head{background:linear-gradient(135deg,#0a344a 0%,#175270 100%);color:#fff;padding:.9rem 1rem;display:flex;justify-content:space-between;align-items:center;gap:.75rem}
        .os-widget-head strong{display:block;font-size:.95rem}
        .os-widget-head small{font-size:.74rem;color:#cce3f0}
        .os-widget-head-actions{display:flex;align-items:center;gap:.6rem}
        .os-widget-expand{font-size:.74rem;font-weight:600;color:#e2e8f0;background:rgba(255,255,255,.14);padding:.22rem .55rem;border-radius:999px;border:0;text-decoration:none}
        .os-widget-expand:hover{color:#fff;background:rgba(255,255,255,.24)}
        .os-widget-close{width:28px;height:28px;display:inline-grid;place-items:center;border-radius:50%;background:rgba(255,255,255,.14);color:#fff;font-size:1.15rem;line-height:1;cursor:pointer}
        .os-widget-messages{padding:.85rem;background:#f8fafc;max-height:280px;min-height:180px;overflow-y:auto;display:flex;flex-direction:column;gap:.6rem}
        .os-widget-msg{padding:.65rem .8rem;border-radius:12px;font-size:.84rem;line-height:1.45;max-width:88%;border:1px solid #e2e8f0;background:#fff}
        .os-widget-msg strong{display:block;font-size:.72rem;margin-bottom:.18rem;color:#64748b}
        .os-widget-msg p{margin:0;word-break:break-word}
        .os-widget-msg-user{align-self:flex-end;background:#000042;color:#fff;border-color:#000042}
        .os-widget-msg-user strong{color:#99f6e4}
        .os-widget-chips{display:flex;flex-wrap:wrap;gap:.35rem;padding:.55rem .85rem;background:#fff;border-top:1px solid #e2e8f0}
        .os-widget-chip{font-size:.73rem;font-weight:600;padding:.25rem .6rem;border-radius:999px;border:1px solid #cbd5e1;background:#f8fafc;color:#000042;cursor:pointer}
        .os-widget-chip:hover{border-color:#11daac;background:#f0fdfa}
        .os-widget-form{display:flex;gap:.45rem;padding:.65rem .85rem .8rem;background:#fff;border-top:1px solid #e2e8f0}
        .os-widget-input{flex:1;min-width:0;padding:.48rem .75rem;border:1px solid #cbd5e1;border-radius:8px;font-size:.85rem}
        .os-widget-langbar{display:flex;justify-content:space-between;align-items:center;gap:.5rem;padding:.45rem .85rem;background:#f1f5f9;border-bottom:1px solid #e2e8f0}
        .os-widget-lang-select{flex:1;padding:.28rem .5rem;border:1px solid #cbd5e1;border-radius:6px;font-size:.76rem;background:#fff;color:#000042}
        .os-widget-tool-btn,.os-widget-mic-btn{border:1px solid #cbd5e1;background:#f8fafc;border-radius:8px;padding:.35rem .55rem;cursor:pointer;font-size:.9rem;line-height:1}
        .os-widget-voice-status{padding:.3rem .85rem .55rem;font-size:.74rem;color:#0f766e;background:#f0fdfa;border-top:1px solid #ccfbf1}
        .os-chatbot-pill{display:inline-flex;align-items:center;gap:.55rem;background:#000042;color:#f8fafc;padding:.72rem 1.15rem;border-radius:999px;font-size:.84rem;font-weight:600;box-shadow:0 12px 28px rgba(15,23,42,.24);border:1px solid rgba(255,255,255,.16);cursor:pointer}
        .os-dot-standby{width:8px;height:8px;border-radius:50%;background:#11daac;display:inline-block}
    </style>
    <?= $this->renderSection('styles') ?>
</head>
<body>

<?= view('components/lensora/header') ?>

<main class="page-content">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="container-xl-custom pt-3">
            <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-0 d-flex align-items-center gap-2">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <div><?= esc(session()->getFlashdata('success')) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="container-xl-custom pt-3">
            <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm mb-0 d-flex align-items-center gap-2">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                <div><?= esc(session()->getFlashdata('error')) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    <?php endif; ?>

    <?= $this->renderSection('content') ?>
</main>

<?= view('components/lensora/footer') ?>

<!-- Quick View Product Modal (Client-Side Instant Preview) -->
<div class="modal fade" id="quickViewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <div class="modal-header border-0 pb-0">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-0 px-4 pb-4" id="quickViewModalBody"></div>
        </div>
    </div>
</div>

<!-- Optical Stop Live Support Chatbot Dock -->
<aside class="os-chatbot-dock" aria-label="Customer Support Chatbot">
    <input type="checkbox" id="os-chatbot-toggle" class="os-chatbot-checkbox" aria-label="Toggle Optical Assistant">
    <div id="os-chatbot-drawer"
         class="os-chatbot-drawer"
         role="dialog"
         aria-label="Optical Stop Assistant"
         data-state-url="<?= esc(site_url('chatbot/widget-state'), 'attr') ?>"
         data-ask-url="<?= esc(site_url('chatbot/widget-ask'), 'attr') ?>"
         data-new-url="<?= esc(site_url('chatbot/widget-new'), 'attr') ?>">
        <div class="os-widget-head">
            <div>
                <strong><?= esc($store->brandName) ?> Assistant</strong>
                <small id="os-widget-mode">Multilingual &amp; Voice Ready</small>
            </div>
            <div class="os-widget-head-actions">
                <button type="button" id="os-widget-new" class="os-widget-expand" title="Start a new chat">+ New</button>
                <a href="<?= site_url('chatbot') ?>" class="os-widget-expand" title="View full chat &amp; saved history">History</a>
                <label for="os-chatbot-toggle" class="os-widget-close" aria-label="Close Optical Assistant">&times;</label>
            </div>
        </div>
        <div class="os-widget-langbar">
            <select id="os-widget-lang" class="os-widget-lang-select" aria-label="Select voice and response language">
                <option value="en-IN">English / Auto</option>
                <option value="hi-IN">हिन्दी (Hindi)</option>
                <option value="mr-IN">मराठी (Marathi)</option>
                <option value="ta-IN">தமிழ் (Tamil)</option>
                <option value="bn-IN">বাংলা (Bengali)</option>
                <option value="es-ES">Español</option>
                <option value="fr-FR">Français</option>
                <option value="de-DE">Deutsch</option>
            </select>
            <button type="button" id="os-widget-speak" class="os-widget-tool-btn" title="Read last reply aloud"><i class="bi bi-volume-up"></i></button>
        </div>
        <div id="os-widget-messages" class="os-widget-messages" aria-live="polite">
            <div class="os-widget-msg">
                <strong>Optical Assistant</strong>
                <p>Welcome to <?= esc($store->brandName) ?>! Ask anything about frames, sizing, or offers.</p>
            </div>
        </div>
        <div class="os-widget-chips">
            <button type="button" class="os-widget-chip" data-os-quick-ask="Show me titanium frames">Titanium frames</button>
            <button type="button" class="os-widget-chip" data-os-quick-ask="Show best sellers">Best sellers</button>
            <button type="button" class="os-widget-chip" data-os-quick-ask="Which frames fit an oval face?">Face fit guide</button>
        </div>
        <form id="os-widget-form" action="<?= site_url('chatbot/ask') ?>" method="post" class="os-widget-form">
            <?= csrf_field() ?>
            <input type="hidden" id="os-widget-lang-hidden" name="language" value="en-IN">
            <button type="button" id="os-widget-mic" class="os-widget-mic-btn" title="Voice to Text" aria-label="Speak your question"><i class="bi bi-mic"></i></button>
            <input type="text" id="os-widget-input" name="message" class="os-widget-input" placeholder="Ask about frames or eye test..." required autocomplete="off">
            <button type="submit" class="btn btn-dark btn-sm rounded-3">Send</button>
        </form>
        <div id="os-widget-voice-status" class="os-widget-voice-status" hidden></div>
    </div>
    <label for="os-chatbot-toggle" class="os-chatbot-pill" role="button" tabindex="0">
        <span class="os-dot-standby" aria-hidden="true"></span>
        <span>Optical Assistant</span>
    </label>
</aside>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= base_url('assets/lensora/js/app.js') ?>"></script>
<script src="<?= base_url('assets/lensora/js/cinema.js') ?>"></script>
<script src="<?= base_url('assets/js/chatbot-widget.js') ?>" defer></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>