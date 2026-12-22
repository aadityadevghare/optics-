<?php

/**
 * FILE: ChatbotPhase9Seeder.php
 *
 * PURPOSE:
 * Idempotently populates Optical Stop's approved FAQ knowledge base
 * (`chatbot_faqs`) covering materials, lens packages, store hours, delivery,
 * membership, offers, navigation, and service requests.
 *
 * RESPONSIBILITIES:
 * 1. Seed core optical retail FAQs so the fallback chatbot is immediately useful.
 *
 * CONNECTED MODEL:
 * ChatbotModel.php
 *
 * LOCATION:
 * app/Database/Seeds/
 */

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Idempotent Phase 9 seeder for chatbot FAQs.
 */
class ChatbotPhase9Seeder extends Seeder
{
    /**
     * FUNCTION: run()
     *
     * PURPOSE:
     * Inserts baseline optical store FAQs if none exist yet for each question.
     *
     * WHY IT IS REQUIRED:
     * Ensures the FAQ-based chatbot answers customer queries accurately out of the box.
     */
    public function run(): void
    {
        $now  = date('Y-m-d H:i:s');
        $faqs = [
            [
                'category'   => 'store_info',
                'question'   => 'What are Optical Stop store hours and location?',
                'keywords'   => 'hours,timing,open,location,address,store,visit,contact',
                'answer'     => 'Optical Stop Retail Studio is open Monday to Sunday from 10:00 AM to 8:30 PM at 100 Feet Road, Indiranagar, Bengaluru (+91 80 4123 8900). Visit our Contact page for store support.',
                'sort_order' => 1,
            ],
            [
                'category'   => 'product_info',
                'question'   => 'What frame materials do you offer?',
                'keywords'   => 'material,acetate,titanium,tr90,metal,steel,lightweight,durable',
                'answer'     => 'We stock Italian Cellulose Acetate (rich colours & durability), Japanese Beta-Titanium (ultra-lightweight & hypoallergenic), Swiss TR90 (flexible, ideal for kids and active wear), and Stainless Steel frames.',
                'sort_order' => 2,
            ],
            [
                'category'   => 'product_info',
                'question'   => 'What prescription lens options are available?',
                'keywords'   => 'lens,lenses,anti-glare,blue light,single vision,progressive,coating',
                'answer'     => 'You can order Frame Only, Single Vision Anti-Glare (+₹600), or Blue-Light Digital Block (+₹1,000) online, or visit our store optician for custom bifocal/progressive fitting.',
                'sort_order' => 3,
            ],
            [
                'category'   => 'membership',
                'question'   => 'How do Optical Stop membership tiers and loyalty points work?',
                'keywords'   => 'membership,loyalty,points,wallet,silver,gold,platinum,birthday,referral',
                'answer'     => 'Every customer receives a Digital Membership Card starting at Silver (5% discount, 5 pts per ₹100). Earn 500+ lifetime points for Gold (8% off) and 1,500+ for Platinum (12% off). Points redeem at ₹1/pt (min 50 pts), plus annual Birthday Bonus points!',
                'sort_order' => 4,
            ],
            [
                'category'   => 'delivery',
                'question'   => 'What are your delivery and store pickup options?',
                'keywords'   => 'delivery,shipping,pickup,collect,how long,dispatch',
                'answer'     => 'You can choose Home Delivery or complimentary Store Pickup & Fitting at Optical Stop Retail Studio during checkout. Store pickup includes complimentary nose-pad and temple alignment.',
                'sort_order' => 5,
            ],
            [
                'category'   => 'policies',
                'question'   => 'What is your warranty and return policy?',
                'keywords'   => 'warranty,return,refund,repair,guarantee,exchange',
                'answer'     => 'Optical frames include 12–24 months manufacturer & hinge warranty (verified via your Digital Frame Passport). Repairs and adjustments can be tracked from your Customer Panel under Repairs, Warranty & Care.',
                'sort_order' => 6,
            ],
            [
                'category'   => 'navigation',
                'question'   => 'How do I track my order or submit a repair request?',
                'keywords'   => 'track,order,status,invoice,repair,service,enquiry',
                'answer'     => 'Sign in to your Customer Account and open My Orders & Invoices (/customer/orders) to track orders or print invoices, or visit Repairs, Warranty & Care (/customer/services) to log a service request.',
                'sort_order' => 7,
            ],
        ];

        foreach ($faqs as $faq) {
            $exists = $this->db->table('chatbot_faqs')->where('question', $faq['question'])->countAllResults();
            if ($exists === 0) {
                $faq['is_active']  = 1;
                $faq['created_at'] = $now;
                $faq['updated_at'] = $now;
                $this->db->table('chatbot_faqs')->insert($faq);
            }
        }
    }
}
