<?php

/**
 * FILE: 2026-12-21-115000_CreateChatbotTables.php
 *
 * PURPOSE:
 * Creates database tables for the Optical Stop Customer Support Chatbot and
 * Admin FAQ Knowledge Base (`chatbot_faqs`, `chatbot_conversations`, `chatbot_messages`).
 *
 * RESPONSIBILITIES:
 * 1. Store Admin-managed FAQs, store info, policies, and support responses.
 * 2. Track public & authenticated chatbot conversation sessions and staff escalations.
 * 3. Persist conversation messages with transparent engine mode (`faq_fallback`, `live_ai`, `guardrail`).
 *
 * CONNECTED MODEL:
 * ChatbotModel.php
 *
 * LOCATION:
 * app/Database/Migrations/
 */

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Phase 9 migration for chatbot knowledge base and conversation logs.
 */
class CreateChatbotTables extends Migration
{
    /**
     * FUNCTION: up()
     *
     * PURPOSE:
     * Creates `chatbot_faqs`, `chatbot_conversations`, and `chatbot_messages`.
     *
     * WHY IT IS REQUIRED:
     * Enables Admin FAQ management, conversational history, and staff escalation tracking.
     */
    public function up(): void
    {
        $tableAttrs = ($this->db->DBDriver === 'MySQLi') ? ['ENGINE' => 'InnoDB'] : [];

        // 1. chatbot_faqs
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'category'   => ['type' => 'VARCHAR', 'constraint' => 40],
            'question'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'keywords'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'answer'     => ['type' => 'TEXT'],
            'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'sort_order' => ['type' => 'INT', 'constraint' => 5, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('category');
        $this->forge->createTable('chatbot_faqs', true, $tableAttrs);

        // 2. chatbot_conversations
        $this->forge->addField([
            'id'                 => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'session_token'      => ['type' => 'VARCHAR', 'constraint' => 64],
            'user_id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'visitor_name'       => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'escalated_to_staff' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'escalation_contact' => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
            'escalation_note'    => ['type' => 'TEXT', 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('session_token');
        $this->forge->addKey('escalated_to_staff');
        $this->forge->createTable('chatbot_conversations', true, $tableAttrs);

        // 3. chatbot_messages
        $this->forge->addField([
            'id'              => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'conversation_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'sender_role'     => ['type' => 'VARCHAR', 'constraint' => 20],
            'engine_mode'     => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'faq_fallback'],
            'message_text'    => ['type' => 'TEXT'],
            'created_at'      => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('conversation_id');
        $this->forge->addForeignKey('conversation_id', 'chatbot_conversations', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('chatbot_messages', true, $tableAttrs);
    }

    /**
     * FUNCTION: down()
     *
     * PURPOSE:
     * Drops chatbot tables cleanly in reverse order.
     *
     * WHY IT IS REQUIRED:
     * Supports clean migration rollbacks during development.
     */
    public function down(): void
    {
        $this->forge->dropTable('chatbot_messages', true);
        $this->forge->dropTable('chatbot_conversations', true);
        $this->forge->dropTable('chatbot_faqs', true);
    }
}
