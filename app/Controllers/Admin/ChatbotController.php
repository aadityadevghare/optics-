<?php

/**
 * FILE: ChatbotController.php
 *
 * PURPOSE:
 * Allows Admins to manage approved chatbot FAQs, store info, policies,
 * delivery answers, membership info, and review staff-escalated conversations.
 *
 * RESPONSIBILITIES:
 * 1. Display FAQ knowledge entries, `.env` AI status, and escalated chats (`index()`).
 * 2. Create, toggle active state, and delete FAQ records (`storeFaq()`, `toggleFaq()`, `deleteFaq()`).
 *
 * CONNECTED MODEL:
 * ChatbotModel.php, AuditLogModel.php
 *
 * LOCATION:
 * app/Controllers/Admin/
 */

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\ChatbotModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Admin chatbot knowledge base and escalation management controller.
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
     * Connects Admin knowledge management actions to `chatbot_faqs`.
     */
    public function __construct()
    {
        $this->chatbotModel = new ChatbotModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Renders the Admin Chatbot FAQ manager and escalated support queue.
     *
     * WHY IT IS REQUIRED:
     * Keeps Optical Stop's chatbot answers grounded in Admin-approved business facts.
     */
    public function index(): string
    {
        return $this->renderView('admin/chatbot/index', [
            'pageTitle'    => 'AI Chatbot Knowledge — OPTICAL STOP',
            'panelHeading' => 'Chatbot FAQs, Policies & Escalations',
            'faqs'         => $this->chatbotModel->getAllFaqsAdmin(),
            'escalations'  => $this->chatbotModel->getEscalatedConversations(20),
            'liveAiActive' => $this->chatbotModel->isLiveAiConfigured(),
        ]);
    }

    /**
     * FUNCTION: storeFaq()
     *
     * PURPOSE:
     * Adds a new Admin-approved FAQ entry to the chatbot knowledge base.
     *
     * WHY IT IS REQUIRED:
     * Allows store Owners to update delivery, membership, or policy answers anytime.
     */
    public function storeFaq(): RedirectResponse
    {
        $rules = [
            'category' => 'required|in_list[store_info,product_info,membership,offers,delivery,policies,navigation,services]',
            'question' => 'required|min_length[5]|max_length[255]',
            'keywords' => 'required|min_length[2]|max_length[255]',
            'answer'   => 'required|min_length[10]|max_length[2000]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->chatbotModel->insert([
            'category'   => (string) $this->request->getPost('category'),
            'question'   => trim((string) $this->request->getPost('question')),
            'keywords'   => strtolower(trim((string) $this->request->getPost('keywords'))),
            'answer'     => trim((string) $this->request->getPost('answer')),
            'is_active'  => 1,
            'sort_order' => (int) ($this->request->getPost('sort_order') ?: 10),
        ]);

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'chatbot_faq_added',
            'chatbot_faq',
            (int) $this->chatbotModel->getInsertID(),
            'Added FAQ: ' . $this->request->getPost('question'),
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', 'Chatbot FAQ entry added.');

        return redirect()->to(site_url('admin/chatbot'));
    }

    /**
     * FUNCTION: toggleFaq()
     *
     * PURPOSE:
     * Activates or deactivates an FAQ entry.
     *
     * WHY IT IS REQUIRED:
     * Lets Admins temporarily hide outdated promotional or seasonal answers.
     */
    public function toggleFaq(int $faqId): RedirectResponse
    {
        $faq = $this->chatbotModel->find($faqId);
        if ($faq) {
            $this->chatbotModel->update($faqId, ['is_active' => ((int) $faq['is_active'] === 1) ? 0 : 1]);
            $this->setFlash('info', 'FAQ status updated.');
        }

        return redirect()->to(site_url('admin/chatbot'));
    }

    /**
     * FUNCTION: updateFaq()
     *
     * PURPOSE:
     * Updates an existing chatbot FAQ category, question, keywords, and answer inline.
     */
    public function updateFaq(int $faqId): RedirectResponse
    {
        $rules = [
            'category' => 'required|in_list[store_info,product_info,membership,offers,delivery,policies,navigation,services]',
            'question' => 'required|min_length[5]|max_length[255]',
            'keywords' => 'required|min_length[2]|max_length[255]',
            'answer'   => 'required|min_length[10]|max_length[2000]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $this->chatbotModel->update($faqId, [
            'category' => (string) $this->request->getPost('category'),
            'question' => trim((string) $this->request->getPost('question')),
            'keywords' => strtolower(trim((string) $this->request->getPost('keywords'))),
            'answer'   => trim((string) $this->request->getPost('answer')),
        ]);

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'chatbot_faq_updated',
            'chatbot_faq',
            $faqId,
            'Updated FAQ #' . $faqId,
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', 'Chatbot FAQ entry updated.');

        return redirect()->to(site_url('admin/chatbot'));
    }

    /**
     * FUNCTION: deleteFaq()
     *
     * PURPOSE:
     * Deletes an obsolete FAQ entry from `chatbot_faqs`.
     *
     * WHY IT IS REQUIRED:
     * Keeps the chatbot knowledge base accurate and clutter-free.
     */
    public function deleteFaq(int $faqId): RedirectResponse
    {
        $this->chatbotModel->delete($faqId);
        $this->setFlash('info', 'FAQ entry removed.');

        return redirect()->to(site_url('admin/chatbot'));
    }
}
