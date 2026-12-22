<?php

/**
 * FILE: ChatbotController.php
 *
 * PURPOSE:
 * Handles the public Optical Stop Customer Support Chatbot interface,
 * server-side message processing, FAQ/catalog responses, optional external AI
 * integration, and human staff escalation.
 *
 * RESPONSIBILITIES:
 * 1. Maintain a session-scoped chatbot conversation (`index()`).
 * 2. Validate and process customer messages server-side (`ask()`).
 * 3. Escalate unresolved questions to human store staff (`escalate()`).
 *
 * CONNECTED MODEL:
 * ChatbotModel.php
 *
 * LOCATION:
 * app/Controllers/
 */

namespace App\Controllers;

use App\Models\ChatbotModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Public Optical Stop customer support chatbot controller.
 */
class ChatbotController extends BaseController
{
    private ChatbotModel $chatbotModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `ChatbotModel`.
     *
     * WHY IT IS REQUIRED:
     * Connects public chatbot endpoints to FAQ, catalog lookup, and guardrail logic.
     */
    public function __construct()
    {
        $this->chatbotModel = new ChatbotModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Renders the conversational Optical Stop Support Chatbot interface (`/chatbot`).
     *
     * WHY IT IS REQUIRED:
     * Provides an accessible pure-HTML/CSS support assistant across the storefront.
     */
    public function index(): string
    {
        $conv          = $this->resolveSessionConversation();
        $sessionTokens = (array) ($this->session->get('chatbot_history_tokens') ?? []);
        if (! in_array((string) $conv['session_token'], $sessionTokens, true)) {
            $sessionTokens[] = (string) $conv['session_token'];
            $this->session->set('chatbot_history_tokens', $sessionTokens);
        }

        $userId = $this->isLoggedIn() ? (int) $this->session->get('user_id') : null;
        $faqs   = $this->chatbotModel->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll(6);

        $faqEntities = [];
        foreach ($faqs as $faq) {
            $q = trim(strip_tags((string) ($faq['question'] ?? '')));
            $a = str_replace('Optical Stop', 'OptiVista', trim(strip_tags((string) ($faq['answer'] ?? ''))));
            if ($q !== '' && $a !== '') {
                $faqEntities[] = [
                    '@type'          => 'Question',
                    'name'           => $q,
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a],
                ];
            }
        }

        return $this->renderView('chatbot/index', [
            'pageTitle'          => 'OptiVista Optical Assistant & FAQs — Support Chatbot',
            'metaDescription'    => 'Ask the multilingual OptiVista Optical Assistant about eyeglasses, lens coatings, frame care, loyalty rewards, warranties, or store timings.',
            'canonicalUrl'       => site_url('chatbot'),
            'jsonLdSchemas'      => ! empty($faqEntities) ? [[
                '@context'   => 'https://schema.org',
                '@type'      => 'FAQPage',
                'mainEntity' => $faqEntities,
            ]] : [],
            'conversation'       => $conv,
            'messages'           => $this->chatbotModel->getMessages((int) $conv['id']),
            'savedConversations' => $this->chatbotModel->getSavedConversations($sessionTokens, $userId, 10),
            'liveAiActive'       => $this->chatbotModel->isLiveAiConfigured(),
            'faqs'               => $faqs,
        ]);
    }

    /**
     * FUNCTION: ask()
     *
     * PURPOSE:
     * Processes a customer's chatbot question with strict privacy and medical guardrails.
     *
     * WHY IT IS REQUIRED:
     * Handles form submissions safely on the server without exposing API keys.
     */
    public function ask(): RedirectResponse
    {
        if (! $this->validate(['message' => 'required|min_length[2]|max_length[500]'])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $conv     = $this->resolveSessionConversation();
        $question = trim((string) $this->request->getPost('message'));
        $language = trim((string) ($this->request->getPost('language') ?? 'auto'));

        $this->chatbotModel->processUserMessage(
            (int) $conv['id'],
            $question,
            $this->isLoggedIn(),
            $language
        );

        return redirect()->to(site_url('chatbot'));
    }

    /**
     * FUNCTION: newChat()
     *
     * PURPOSE:
     * Starts a fresh saved chatbot conversation while preserving older chats in history.
     *
     * WHY IT IS REQUIRED:
     * Gives visitors an organized conversation history with one-click New Chat creation.
     */
    public function newChat(): RedirectResponse
    {
        $this->rotateConversationToken();

        return redirect()->to(site_url('chatbot'));
    }

    /**
     * FUNCTION: switchConversation()
     *
     * PURPOSE:
     * Resumes a previously saved chatbot conversation owned by the current user or session.
     *
     * WHY IT IS REQUIRED:
     * Lets users revisit saved conversation threads securely without IDOR exposure.
     */
    public function switchConversation(int $conversationId): RedirectResponse
    {
        $sessionTokens = (array) ($this->session->get('chatbot_history_tokens') ?? []);
        $userId        = $this->isLoggedIn() ? (int) $this->session->get('user_id') : null;
        $saved         = $this->chatbotModel->getSavedConversations($sessionTokens, $userId, 20);

        foreach ($saved as $row) {
            if ((int) $row['id'] === $conversationId) {
                $this->session->set('chatbot_token', (string) $row['session_token']);

                return redirect()->to(site_url('chatbot'));
            }
        }

        $this->setFlash('error', 'Conversation not found or unavailable.');

        return redirect()->to(site_url('chatbot'));
    }

    /**
     * FUNCTION: widgetState()
     *
     * PURPOSE:
     * Returns the current session chatbot thread as JSON for the floating
     * storefront assistant drawer when JavaScript enhancement is enabled.
     *
     * WHY IT IS REQUIRED:
     * Synchronizes the floating widget messages with persistent DB conversation history.
     */
    public function widgetState(): ResponseInterface
    {
        $conv = $this->resolveSessionConversation();

        return $this->response->setJSON([
            'ok'           => true,
            'liveAiActive' => $this->chatbotModel->isLiveAiConfigured(),
            'messages'     => $this->chatbotModel->getMessages((int) $conv['id']),
            'csrfName'     => csrf_token(),
            'csrfHash'     => csrf_hash(),
        ]);
    }

    /**
     * FUNCTION: widgetAsk()
     *
     * PURPOSE:
     * Processes an interactive chat submission via JSON for the storefront floating
     * assistant drawer while enforcing identical server-side validation and guardrails.
     *
     * WHY IT IS REQUIRED:
     * Lets customers ask questions from any page without leaving their shopping flow.
     */
    public function widgetAsk(): ResponseInterface
    {
        if (! $this->validate(['message' => 'required|min_length[2]|max_length[500]'])) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'       => false,
                'error'    => implode(' ', $this->validator->getErrors()),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $conv     = $this->resolveSessionConversation();
        $question = trim((string) $this->request->getPost('message'));
        $language = trim((string) ($this->request->getPost('language') ?? 'auto'));

        $this->chatbotModel->processUserMessage(
            (int) $conv['id'],
            $question,
            $this->isLoggedIn(),
            $language
        );

        return $this->response->setJSON([
            'ok'           => true,
            'liveAiActive' => $this->chatbotModel->isLiveAiConfigured(),
            'messages'     => $this->chatbotModel->getMessages((int) $conv['id']),
            'csrfName'     => csrf_token(),
            'csrfHash'     => csrf_hash(),
        ]);
    }

    /**
     * FUNCTION: widgetNew()
     *
     * PURPOSE:
     * Starts a fresh conversation thread inside the floating widget while saving the previous thread.
     *
     * WHY IT IS REQUIRED:
     * Supports resetting the widget view cleanly without deleting saved DB conversation logs.
     */
    public function widgetNew(): ResponseInterface
    {
        $this->rotateConversationToken();
        $conv = $this->resolveSessionConversation();

        return $this->response->setJSON([
            'ok'           => true,
            'liveAiActive' => $this->chatbotModel->isLiveAiConfigured(),
            'messages'     => $this->chatbotModel->getMessages((int) $conv['id']),
            'csrfName'     => csrf_token(),
            'csrfHash'     => csrf_hash(),
        ]);
    }

    /**
     * FUNCTION: escalate()
     *
     * PURPOSE:
     * Escalates an unresolved chatbot conversation to human Optical Stop staff.
     *
     * WHY IT IS REQUIRED:
     * Gives visitors a direct staff-contact path when automated answers are insufficient.
     */
    public function escalate(): RedirectResponse
    {
        $rules = [
            'escalation_contact' => 'required|min_length[5]|max_length[160]',
            'escalation_note'    => 'required|min_length[5]|max_length[500]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $conv = $this->resolveSessionConversation();
        $this->chatbotModel->escalateToStaff(
            (int) $conv['id'],
            trim((string) $this->request->getPost('escalation_contact')),
            trim((string) $this->request->getPost('escalation_note'))
        );

        $this->setFlash('success', 'Your question has been sent to Optical Stop store staff.');

        return redirect()->to(site_url('chatbot'));
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveSessionConversation(): array
    {
        $token = (string) ($this->session->get('chatbot_token') ?? '');
        if ($token === '') {
            $token = bin2hex(random_bytes(16));
            $this->session->set('chatbot_token', $token);
        }

        $sessionTokens = (array) ($this->session->get('chatbot_history_tokens') ?? []);
        if (! in_array($token, $sessionTokens, true)) {
            $sessionTokens[] = $token;
            $this->session->set('chatbot_history_tokens', $sessionTokens);
        }

        $userId = $this->isLoggedIn() ? (int) $this->session->get('user_id') : null;

        return $this->chatbotModel->getOrCreateConversation($token, $userId);
    }

    private function rotateConversationToken(): void
    {
        $newToken      = bin2hex(random_bytes(16));
        $sessionTokens = (array) ($this->session->get('chatbot_history_tokens') ?? []);
        $sessionTokens[] = $newToken;

        $this->session->set('chatbot_history_tokens', array_slice($sessionTokens, -15));
        $this->session->set('chatbot_token', $newToken);
    }
}
