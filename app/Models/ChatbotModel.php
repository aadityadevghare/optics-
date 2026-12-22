<?php

/**
 * FILE: ChatbotModel.php
 *
 * PURPOSE:
 * Powers Optical Stop's Customer Support Chatbot engine (FAQ fallback + optional
 * server-side AI API integration + live catalog search) and Admin FAQ Knowledge
 * Base management.
 *
 * RESPONSIBILITIES:
 * 1. Enforce strict privacy (no unauthenticated orders/prescriptions) and medical
 *    safety guardrails (never diagnose eye conditions).
 * 2. Match customer queries against Admin-approved `chatbot_faqs`, live catalog
 *    products, active coupons, and store settings.
 * 3. Invoke an external AI API server-side ONLY when `CHATBOT_AI_ENABLED=true`
 *    and `CHATBOT_AI_API_KEY` is configured in `.env`, otherwise use FAQ fallback.
 * 4. Persist conversation history and staff escalation tickets.
 *
 * CONNECTED MODEL:
 * ProductModel.php, AuditLogModel.php
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Model;
use Config\Services;
use Throwable;

/**
 * Chatbot knowledge base, guardrail, and conversation model.
 */
class ChatbotModel extends Model
{
    protected $table            = 'chatbot_faqs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'category',
        'question',
        'keywords',
        'answer',
        'is_active',
        'sort_order',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * FUNCTION: isLiveAiConfigured()
     *
     * PURPOSE:
     * Reports whether an external AI API is explicitly enabled and configured in `.env`.
     *
     * WHY IT IS REQUIRED:
     * Distinguishes live AI integration transparently from the FAQ fallback engine.
     */
    public function isLiveAiConfigured(): bool
    {
        $enabled = filter_var(env('CHATBOT_AI_ENABLED', false), FILTER_VALIDATE_BOOL);
        $apiKey  = trim((string) env('CHATBOT_AI_API_KEY', ''));

        return $enabled && $apiKey !== '';
    }

    /**
     * FUNCTION: getOrCreateConversation()
     *
     * PURPOSE:
     * Retrieves or creates a persistent chatbot conversation row for a session token.
     *
     * WHY IT IS REQUIRED:
     * Maintains multi-turn conversation history across page loads without JS.
     *
     * @return array<string, mixed>
     */
    public function getOrCreateConversation(string $sessionToken, ?int $userId = null): array
    {
        $conv = $this->db->table('chatbot_conversations')->where('session_token', $sessionToken)->get()->getRowArray();
        if ($conv) {
            if ($userId !== null && empty($conv['user_id'])) {
                $this->db->table('chatbot_conversations')
                    ->where('id', (int) $conv['id'])
                    ->update(['user_id' => $userId, 'updated_at' => date('Y-m-d H:i:s')]);
                $conv['user_id'] = $userId;
            }

            return $conv;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('chatbot_conversations')->insert([
            'session_token' => $sessionToken,
            'user_id'       => $userId,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
        $convId = (int) $this->db->insertID();

        $this->db->table('chatbot_messages')->insert([
            'conversation_id' => $convId,
            'sender_role'     => 'assistant',
            'engine_mode'     => $this->isLiveAiConfigured() ? 'live_ai' : 'faq_fallback',
            'message_text'    => 'Welcome to Optical Stop! Ask me anything in any language (text or voice): frames, face-shape styling, lens options, offers, store hours, or general questions.',
            'created_at'      => $now,
        ]);

        return $this->db->table('chatbot_conversations')->where('id', $convId)->get()->getRowArray();
    }

    /**
     * FUNCTION: getSavedConversations()
     *
     * PURPOSE:
     * Retrieves saved chatbot threads owned by the authenticated user or matching
     * the visitor's PHP session token list, including a short title preview.
     *
     * WHY IT IS REQUIRED:
     * Allows users to revisit and resume prior saved chatbot conversations.
     *
     * @param list<string> $sessionTokens
     *
     * @return list<array<string, mixed>>
     */
    public function getSavedConversations(array $sessionTokens, ?int $userId = null, int $limit = 8): array
    {
        $builder = $this->db->table('chatbot_conversations cc')
            ->select('cc.*');

        $builder->groupStart();
        if ($userId !== null) {
            $builder->where('cc.user_id', $userId);
        }
        if ($sessionTokens !== []) {
            $method = $userId !== null ? 'orWhereIn' : 'whereIn';
            $builder->{$method}('cc.session_token', $sessionTokens);
        } elseif ($userId === null) {
            $builder->where('1 = 0', null, false);
        }
        $builder->groupEnd();

        $rows = $builder->orderBy('cc.updated_at', 'DESC')->limit($limit)->get()->getResultArray();
        foreach ($rows as &$row) {
            $firstUser = $this->db->table('chatbot_messages')
                ->select('message_text')
                ->where('conversation_id', (int) $row['id'])
                ->where('sender_role', 'user')
                ->orderBy('id', 'ASC')
                ->limit(1)
                ->get()
                ->getRowArray();
            $row['preview'] = $firstUser['message_text'] ?? 'New Conversation';
        }
        unset($row);

        return $rows;
    }

    /**
     * FUNCTION: getMessages()
     *
     * PURPOSE:
     * Fetches ordered messages belonging to `$conversationId`.
     *
     * WHY IT IS REQUIRED:
     * Renders the conversational chat thread inside `/chatbot`.
     *
     * @return list<array<string, mixed>>
     */
    public function getMessages(int $conversationId): array
    {
        return $this->db->table('chatbot_messages')
            ->where('conversation_id', $conversationId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: processUserMessage()
     *
     * PURPOSE:
     * Logs the user's question, applies medical & privacy guardrails, searches
     * approved FAQs/catalog/offers (or calls configured external AI API), and
     * persists the assistant reply.
     *
     * WHY IT IS REQUIRED:
     * Keeps all chatbot reasoning, guardrails, and persistence strictly server-side.
     *
     * @return array{engine_mode: string, reply: string}
     */
    public function processUserMessage(int $conversationId, string $question, bool $isAuthenticated, string $language = 'auto'): array
    {
        $cleanQuestion = trim($question);
        $now           = date('Y-m-d H:i:s');

        $this->db->table('chatbot_messages')->insert([
            'conversation_id' => $conversationId,
            'sender_role'     => 'user',
            'engine_mode'     => 'user',
            'message_text'    => $cleanQuestion,
            'created_at'      => $now,
        ]);

        $replyData = $this->generateSafeResponse($conversationId, $cleanQuestion, $isAuthenticated, $language);

        $this->db->table('chatbot_messages')->insert([
            'conversation_id' => $conversationId,
            'sender_role'     => 'assistant',
            'engine_mode'     => $replyData['engine_mode'],
            'message_text'    => $replyData['reply'],
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        $this->db->table('chatbot_conversations')
            ->where('id', $conversationId)
            ->update(['updated_at' => date('Y-m-d H:i:s')]);

        return $replyData;
    }

    /**
     * FUNCTION: escalateToStaff()
     *
     * PURPOSE:
     * Marks a chatbot conversation as escalated to human store staff with contact info.
     *
     * WHY IT IS REQUIRED:
     * Guarantees customers with unresolved questions can reach Optical Stop staff.
     */
    public function escalateToStaff(int $conversationId, string $contact, string $note): void
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('chatbot_conversations')
            ->where('id', $conversationId)
            ->update([
                'escalated_to_staff' => 1,
                'escalation_contact' => $contact,
                'escalation_note'    => $note,
                'updated_at'         => $now,
            ]);

        $this->db->table('chatbot_messages')->insert([
            'conversation_id' => $conversationId,
            'sender_role'     => 'system',
            'engine_mode'     => 'escalation',
            'message_text'    => 'Your question has been escalated to Optical Stop store staff (' . $contact . '). Our team will follow up during store hours (10:00 AM – 8:30 PM).',
            'created_at'      => $now,
        ]);
    }

    /**
     * FUNCTION: getAllFaqsAdmin()
     *
     * PURPOSE:
     * Lists all FAQs (active & inactive) for Admin Knowledge Management.
     *
     * WHY IT IS REQUIRED:
     * Lets Admins edit store answers, policies, and delivery details.
     *
     * @return list<array<string, mixed>>
     */
    public function getAllFaqsAdmin(): array
    {
        return $this->orderBy('sort_order', 'ASC')->orderBy('id', 'DESC')->findAll();
    }

    /**
     * FUNCTION: getEscalatedConversations()
     *
     * PURPOSE:
     * Lists chatbot conversations escalated for human staff follow-up.
     *
     * WHY IT IS REQUIRED:
     * Surfaces unresolved customer queries inside `/admin/chatbot`.
     *
     * @return list<array<string, mixed>>
     */
    public function getEscalatedConversations(int $limit = 20): array
    {
        return $this->db->table('chatbot_conversations cc')
            ->select('cc.*, u.full_name, u.email')
            ->join('users u', 'u.id = cc.user_id', 'left')
            ->where('cc.escalated_to_staff', 1)
            ->orderBy('cc.updated_at', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * @return array{engine_mode: string, reply: string}
     */
    private function generateSafeResponse(int $conversationId, string $question, bool $isAuthenticated, string $language = 'auto'): array
    {
        $lower = function_exists('mb_strtolower') ? mb_strtolower($question, 'UTF-8') : strtolower($question);
        $langTag = strtolower(trim($language));
        $isHindi = str_starts_with($langTag, 'hi')
            || preg_match('/[\x{0900}-\x{097F}]/u', $question) === 1
            || str_contains($lower, 'namaste')
            || str_contains($lower, 'chashma')
            || str_contains($lower, 'kimat')
            || str_contains($lower, 'kitne')
            || str_contains($lower, 'dikhaye');

        // 1. Medical safety guardrail (never diagnose or prescribe)
        $medicalTerms = ['diagnos', 'pain', 'infection', 'blurry', 'blur', 'headache', 'red eye', 'swelling', 'cataract', 'glaucoma', 'floaters', 'eye disease', 'what power do i need', 'prescribe'];
        foreach ($medicalTerms as $term) {
            if (str_contains($lower, $term)) {
                return [
                    'engine_mode' => 'guardrail',
                    'reply'       => 'Optical Stop Assistant cannot provide medical diagnoses, eye-health evaluations, or replace a professional eye exam. Please visit a licensed optometrist or ophthalmologist—or stop by Optical Stop Retail Studio for an in-person optician consultation.',
                ];
            }
        }

        // 2. Privacy guardrail (never expose prescriptions, personal info, or order details without authentication)
        $privateTerms = ['prescription', 'my power', 'sph', 'cyl', 'my order', 'order status', 'track my order', 'invoice', 'phone number', 'email', 'address', 'points balance'];
        foreach ($privateTerms as $term) {
            if (str_contains($lower, $term)) {
                if (! $isAuthenticated) {
                    return [
                        'engine_mode' => 'guardrail',
                        'reply'       => 'For your privacy and security, Optical Stop never shares personal details, prescriptions, loyalty balances, or order status without authentication. Please sign in at ' . site_url('login') . ' to view your protected account pages.',
                    ];
                }

                return [
                    'engine_mode' => 'faq_fallback',
                    'reply'       => 'Because you are signed in, you can securely view your private records directly in your Customer Panel: My Orders & Invoices (' . site_url('customer/orders') . '), My Protected Prescriptions (' . site_url('customer/prescriptions') . '), or Loyalty Wallet (' . site_url('customer/loyalty') . ').',
                ];
            }
        }

        // 3. Optional server-side Live AI API (OpenAI / OpenRouter / Groq / Google Gemini)
        if ($this->isLiveAiConfigured()) {
            $aiReply = $this->callExternalAiApi($conversationId, $question, $language);
            if ($aiReply !== null) {
                return ['engine_mode' => 'live_ai', 'reply' => $aiReply];
            }
        }

        // 3.5 Greetings & Multilingual Store Shortcuts
        $trimmedLower = trim($lower, " \t\n\r\0\x0B!?.,");
        if (in_array($trimmedLower, ['hi', 'hello', 'hey', 'hii', 'namaste', 'hola', 'bonjour', 'hallo', 'good morning', 'good afternoon', 'good evening', 'नमस्ते', 'हेलो'], true)) {
            if ($isHindi) {
                return [
                    'engine_mode' => 'faq_fallback',
                    'reply'       => 'नमस्ते! Optical Stop में आपका स्वागत है। आप किसी भी भाषा में चश्मे, धूप के चश्मे, कॉन्टैक्ट लेंस, फ्रेम साइज, ऑफर या स्टोर समय के बारे में पूछ सकते हैं (माइक से बोलकर भी)।',
                ];
            }

            return [
                'engine_mode' => 'faq_fallback',
                'reply'       => 'Hello and welcome to Optical Stop! I can help with frames (Titanium, Acetate, TR90), face-shape styling, polarized sunglasses, lens coatings, active offers, Style DNA, 3D inspection, and store hours. Type or speak in any language!',
            ];
        }

        // Face shape & styling guidance
        if (str_contains($lower, 'face') || str_contains($lower, 'oval') || str_contains($lower, 'square face') || str_contains($lower, 'round face') || str_contains($lower, 'heart face')) {
            return [
                'engine_mode' => 'faq_fallback',
                'reply'       => 'Face-Shape Frame Guide: Round faces pair best with angular Rectangle or Wayfarer frames; Square faces soften with Round or Cat-Eye frames; Heart faces balance cleanly with Aviator or Rimless styles; Oval faces suit nearly every silhouette! Browse by shape at ' . site_url('shop'),
            ];
        }

        // Price / budget filter queries (e.g. "under 2500", "cheap", "kimat")
        if (preg_match('/(?:under|below|less than|budget|upto)\s*₹?\s*(\d{3,5})/i', $question, $m)) {
            $budget = (float) $m[1];
            $cheap  = $this->db->table('products p')
                ->select('p.name, p.slug, p.selling_price, p.frame_material')
                ->where('p.is_active', 1)
                ->where('p.deleted_at IS NULL', null, false)
                ->where('p.selling_price <=', $budget)
                ->orderBy('p.selling_price', 'ASC')
                ->limit(4)
                ->get()
                ->getResultArray();
            if ($cheap !== []) {
                $list = array_map(static fn (array $p): string => $p['name'] . ' (' . format_inr($p['selling_price'], false) . ') -> ' . site_url('product/' . $p['slug']), $cheap);

                return [
                    'engine_mode' => 'product_lookup',
                    'reply'       => 'Eyewear under ₹' . number_format($budget, 0) . ': ' . implode(' | ', $list),
                ];
            }
        }

        if (str_contains($lower, 'best seller') || str_contains($lower, 'bestseller') || str_contains($lower, 'popular') || str_contains($lower, 'top frame')) {
            $best = $this->db->table('products p')
                ->select('p.name, p.slug, p.selling_price, b.name AS brand_name')
                ->join('brands b', 'b.id = p.brand_id')
                ->where('p.is_active', 1)
                ->where('p.is_best_seller', 1)
                ->where('p.deleted_at IS NULL', null, false)
                ->orderBy('p.units_sold', 'DESC')
                ->limit(3)
                ->get()
                ->getResultArray();

            if ($best !== []) {
                $items = array_map(
                    static fn (array $p): string => $p['name'] . ' by ' . $p['brand_name'] . ' (' . format_inr($p['selling_price'], false) . ') -> ' . site_url('product/' . $p['slug']),
                    $best
                );

                return [
                    'engine_mode' => 'product_lookup',
                    'reply'       => 'Our top-rated best sellers right now: ' . implode(' | ', $items),
                ];
            }
        }

        if (str_contains($lower, 'brand')) {
            $brands = $this->db->table('brands')->select('name, country')->where('is_active', 1)->where('deleted_at IS NULL', null, false)->get()->getResultArray();
            if ($brands !== []) {
                $names = array_map(static fn (array $b): string => $b['name'] . ' (' . $b['country'] . ')', $brands);

                return [
                    'engine_mode' => 'faq_fallback',
                    'reply'       => 'We carry curated eyewear houses: ' . implode(', ', $names) . '. Browse any collection at ' . site_url('shop') . '.',
                ];
            }
        }

        if (str_contains($lower, '360') || str_contains($lower, 'style dna') || str_contains($lower, 'voting') || str_contains($lower, 'passport')) {
            return [
                'engine_mode' => 'faq_fallback',
                'reply'       => 'Optical Stop features 360° Interactive Frame Turntable inspection on product pages, Personal Style DNA profiles & Family Frame Voting polls in your Customer Panel (' . site_url('login') . '), and QR-verified Digital Frame Passports for authenticity & warranty.',
            ];
        }

        // 4. Active offers / coupons check
        if (str_contains($lower, 'offer') || str_contains($lower, 'coupon') || str_contains($lower, 'discount') || str_contains($lower, 'promo')) {
            $coupons = $this->db->table('coupons')
                ->where('is_active', 1)
                ->where('valid_until >=', date('Y-m-d'))
                ->limit(4)
                ->get()
                ->getResultArray();

            if ($coupons !== []) {
                $lines = array_map(static fn (array $c): string => $c['code'] . ' (' . $c['title'] . ')', $coupons);

                return [
                    'engine_mode' => 'faq_fallback',
                    'reply'       => 'Active Optical Stop offers: ' . implode('; ', $lines) . '. Members also receive tier discounts (5% Silver, 8% Gold, 12% Platinum).',
                ];
            }
        }

        // 5. Live catalog product matching
        $catalogKeywords = ['frame', 'spectacle', 'sunglass', 'contact lens', 'titanium', 'acetate', 'tr90', 'round', 'rectangle', 'aviator', 'cat-eye', 'wayfarer', 'rimless', 'kids', 'price', 'cheap', 'under'];
        foreach ($catalogKeywords as $kw) {
            if (str_contains($lower, $kw)) {
                $matches = $this->searchCatalogForChat($lower);
                if ($matches !== []) {
                    $summaries = array_map(
                        static fn (array $p): string => $p['name'] . ' (' . $p['frame_material'] . ', ' . format_inr($p['selling_price'], false) . ') -> ' . site_url('product/' . $p['slug']),
                        $matches
                    );

                    return [
                        'engine_mode' => 'product_lookup',
                        'reply'       => 'Here are matching Optical Stop items in stock: ' . implode(' | ', $summaries) . '. Browse all filters at ' . site_url('shop') . '.',
                    ];
                }
            }
        }

        // 6. Approved FAQ keyword scoring
        $faqs      = $this->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll();
        $bestScore = 0;
        $bestFaq   = null;
        $tokens    = array_filter(preg_split('/[^a-z0-9]+/', $lower) ?: [], static fn (string $w): bool => strlen($w) >= 3);

        foreach ($faqs as $faq) {
            $haystack = strtolower($faq['question'] . ' ' . $faq['keywords'] . ' ' . $faq['category']);
            $score    = 0;
            foreach ($tokens as $tok) {
                if (str_contains($haystack, $tok)) {
                    $score++;
                }
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestFaq   = $faq;
            }
        }

        if ($bestFaq !== null && $bestScore > 0) {
            return [
                'engine_mode' => 'faq_fallback',
                'reply'       => (string) $bestFaq['answer'],
            ];
        }

        if ($isHindi) {
            return [
                'engine_mode' => 'faq_fallback',
                'reply'       => 'मैं फ्रेम, मटीरियल (Titanium, Acetate, TR90), लेंस पैकेज, मेंबरशिप पॉइंट्स और स्टोर समय के बारे में मदद कर सकता हूँ। उदाहरण: "Show me titanium frames", "Best sellers", या नीचे Staff Escalation से हमारे ऑप्टिशियन से जुड़ें। (पूर्ण ChatGPT/Gemini उत्तर के लिए .env में CHATBOT_AI_API_KEY सेट करें।)',
            ];
        }

        return [
            'engine_mode' => 'faq_fallback',
            'reply'       => 'I can help with frames, materials, face-shape fit, lens coatings, membership rewards, store hours, and active offers. Ask e.g. "Show me titanium frames", "Frames under 2500", or "Oval face frames". Note: Open-domain ChatGPT/Gemini answers activate automatically once CHATBOT_AI_API_KEY is added in .env.',
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function searchCatalogForChat(string $lower): array
    {
        $builder = $this->db->table('products p')
            ->select('p.name, p.slug, p.selling_price, p.frame_material, p.frame_shape')
            ->join('categories c', 'c.id = p.category_id')
            ->join('product_stock ps', 'ps.product_id = p.id', 'left')
            ->where('p.is_active', 1)
            ->where('p.deleted_at IS NULL', null, false)
            ->where('COALESCE(ps.quantity_on_hand, 0) >', 0);

        $matchedAttr = false;
        foreach (['titanium', 'acetate', 'tr90', 'round', 'rectangle', 'aviator', 'cat-eye', 'wayfarer', 'rimless'] as $attr) {
            if (str_contains($lower, $attr)) {
                $matchedAttr = true;
                $builder->groupStart()
                    ->like('p.frame_material', $attr)
                    ->orLike('p.frame_shape', $attr)
                    ->orLike('p.name', $attr)
                    ->groupEnd();
                break;
            }
        }

        if (! $matchedAttr) {
            if (str_contains($lower, 'sunglass') || str_contains($lower, 'gafas') || str_contains($lower, 'sol')) {
                $builder->where('c.slug', 'sunglasses');
            } elseif (str_contains($lower, 'contact')) {
                $builder->where('c.slug', 'contact-lenses');
            } elseif (str_contains($lower, 'spectacle') || str_contains($lower, 'chashma') || str_contains($lower, 'lunettes')) {
                $builder->where('c.slug', 'spectacles');
            }
        }

        return $builder->orderBy('p.is_featured', 'DESC')->limit(3)->get()->getResultArray();
    }

    private function callExternalAiApi(int $conversationId, string $question, string $language = 'auto'): ?string
    {
        $apiKey   = trim((string) env('CHATBOT_AI_API_KEY', ''));
        $provider = strtolower(trim((string) env('CHATBOT_AI_PROVIDER', 'openai')));
        $endpoint = trim((string) env('CHATBOT_AI_ENDPOINT', ''));
        $model    = trim((string) env('CHATBOT_AI_MODEL', ''));

        if ($apiKey === '') {
            return null;
        }

        try {
            $faqs = $this->where('is_active', 1)->findAll();
            $kb   = implode("\n", array_map(static fn (array $f): string => 'Q: ' . $f['question'] . ' A: ' . $f['answer'], $faqs));

            $catalogRows = $this->db->table('products p')
                ->select('p.name, p.selling_price, p.frame_shape, p.frame_material, b.name AS brand')
                ->join('brands b', 'b.id = p.brand_id')
                ->where('p.is_active', 1)
                ->where('p.deleted_at IS NULL', null, false)
                ->limit(15)
                ->get()
                ->getResultArray();
            $catalogSummary = implode('; ', array_map(
                static fn (array $p): string => $p['name'] . ' by ' . $p['brand'] . ' (' . $p['frame_shape'] . ', ' . $p['frame_material'] . ', ₹' . $p['selling_price'] . ')',
                $catalogRows
            ));

            $langRule     = ($language !== '' && strtolower($language) !== 'auto')
                ? "Respond in language code '{$language}' matching the user's request."
                : 'Detect the user message language and reply fluently in that same language.';
            $systemPrompt = "You are Optical Stop's intelligent AI Assistant (multilingual, helpful like ChatGPT). You may answer both general knowledge questions and Optical Stop retail questions accurately. {$langRule} Never diagnose medical eye diseases and never invent personal order/prescription data.\n\nStore Knowledge:\n{$kb}\n\nLive Catalog:\n{$catalogSummary}";

            $historyRows = $this->db->table('chatbot_messages')
                ->where('conversation_id', $conversationId)
                ->orderBy('id', 'DESC')
                ->limit(10)
                ->get()
                ->getResultArray();
            $historyRows = array_reverse($historyRows);

            $client = Services::curlrequest(['timeout' => 15]);

            // Google Gemini REST API support
            if ($provider === 'gemini' || str_contains($endpoint, 'generativelanguage.googleapis.com')) {
                $geminiModel = $model !== '' ? $model : 'gemini-2.0-flash';
                $geminiUrl   = $endpoint !== ''
                    ? $endpoint
                    : 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($geminiModel) . ':generateContent?key=' . rawurlencode($apiKey);

                $contents = [];
                foreach ($historyRows as $h) {
                    if ($h['sender_role'] === 'system') {
                        continue;
                    }
                    $contents[] = [
                        'role'  => $h['sender_role'] === 'user' ? 'user' : 'model',
                        'parts' => [['text' => (string) $h['message_text']]],
                    ];
                }
                if ($contents === []) {
                    $contents[] = ['role' => 'user', 'parts' => [['text' => $question]]];
                }

                $response = $client->post($geminiUrl, [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json'    => [
                        'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
                        'contents'          => $contents,
                    ],
                ]);
                $body = json_decode($response->getBody(), true);

                return $body['candidates'][0]['content']['parts'][0]['text'] ?? null;
            }

            // OpenAI / OpenRouter / Groq compatible Chat Completions
            $openAiUrl   = $endpoint !== '' ? $endpoint : 'https://api.openai.com/v1/chat/completions';
            $openAiModel = $model !== '' ? $model : 'gpt-4o-mini';

            $messages = [['role' => 'system', 'content' => $systemPrompt]];
            foreach ($historyRows as $h) {
                if ($h['sender_role'] === 'system') {
                    continue;
                }
                $messages[] = [
                    'role'    => $h['sender_role'] === 'user' ? 'user' : 'assistant',
                    'content' => (string) $h['message_text'],
                ];
            }

            $response = $client->post($openAiUrl, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type'  => 'application/json',
                ],
                'json' => [
                    'model'    => $openAiModel,
                    'messages' => $messages,
                ],
            ]);
            $body = json_decode($response->getBody(), true);

            return $body['choices'][0]['message']['content'] ?? null;
        } catch (Throwable $e) {
            log_message('error', '[ChatbotAI] External AI API call failed, falling back to FAQ engine: {msg}', ['msg' => $e->getMessage()]);

            return null;
        }
    }
}
