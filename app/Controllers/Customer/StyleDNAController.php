<?php

/**
 * FILE: StyleDNAController.php
 *
 * PURPOSE:
 * Manages the customer's Personal Style DNA profile, shareable Style DNA card,
 * and Intelligent Product Recommendations.
 *
 * RESPONSIBILITIES:
 * 1. Render Style DNA builder, personal card, and smart frame matches (`index()`).
 * 2. Persist preferences and refresh recommendations (`save()`).
 * 3. Display public shareable Style DNA card (`/style-dna/{token}`) safely (`publicCard()`).
 *
 * CONNECTED MODEL:
 * StyleDNAModel.php
 *
 * LOCATION:
 * app/Controllers/Customer/
 */

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\StyleDNAModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Personal Style DNA and intelligent recommendation controller.
 */
class StyleDNAController extends BaseController
{
    private StyleDNAModel $styleModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `StyleDNAModel`.
     *
     * WHY IT IS REQUIRED:
     * Connects Style DNA profile persistence and recommendation scoring.
     */
    public function __construct()
    {
        $this->styleModel = new StyleDNAModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Displays the Style DNA profile form, generated card, and smart recommendations.
     *
     * WHY IT IS REQUIRED:
     * Helps customers discover optical frames tailored to their taste and budget.
     */
    public function index(): string
    {
        $customer   = $this->currentCustomerRecord();
        $customerId = (int) $customer['id'];

        return $this->renderView('customer/style_dna/index', [
            'pageTitle'       => 'Personal Style DNA — OPTICAL STOP',
            'panelHeading'    => 'My Personal Style DNA',
            'profile'         => $this->styleModel->findByCustomerId($customerId),
            'recommendations' => $this->styleModel->getRecommendationsForCustomer($customerId, 4),
        ]);
    }

    /**
     * FUNCTION: save()
     *
     * PURPOSE:
     * Validates Style DNA inputs, saves the profile, and generates matching frames.
     *
     * WHY IT IS REQUIRED:
     * Updates personalized Style DNA archetype and recommendations in real time.
     */
    public function save(): RedirectResponse
    {
        $rules = [
            'preferred_material' => 'required|max_length[80]',
            'preferred_style'    => 'required|max_length[80]',
            'budget_max'         => 'required|decimal|greater_than_equal_to[500]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $customer = $this->currentCustomerRecord();
        $this->styleModel->saveProfileAndRecommend((int) $customer['id'], [
            'preferred_shapes'   => (array) ($this->request->getPost('preferred_shapes') ?? []),
            'preferred_colors'   => (array) ($this->request->getPost('preferred_colors') ?? []),
            'preferred_material' => $this->request->getPost('preferred_material'),
            'budget_max'         => $this->request->getPost('budget_max'),
            'preferred_style'    => $this->request->getPost('preferred_style'),
            'occasions'          => (array) ($this->request->getPost('occasions') ?? []),
        ]);

        $this->setFlash('success', 'Your Personal Style DNA card and frame recommendations have been updated!');

        return redirect()->to(site_url('customer/style-dna'));
    }

    /**
     * FUNCTION: publicCard()
     *
     * PURPOSE:
     * Displays a customer's shared Style DNA card (`/style-dna/{token}`) without
     * exposing private contact details or prescriptions.
     *
     * WHY IT IS REQUIRED:
     * Enables safe social/family sharing of eyewear style preferences.
     */
    public function publicCard(string $shareToken): string
    {
        $profile = $this->styleModel->findPublicByToken($shareToken);
        if ($profile === null) {
            throw PageNotFoundException::forPageNotFound('Style DNA card not found.');
        }

        return $this->renderView('customer/style_dna/public_card', [
            'pageTitle'       => $profile['archetype_name'] . ' — OptiVista Style DNA',
            'metaDescription' => 'Personalized OptiVista Style DNA eyewear archetype profile.',
            'metaRobots'      => 'noindex, nofollow',
            'profile'         => $profile,
        ]);
    }
}
