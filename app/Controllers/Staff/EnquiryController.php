<?php

/**
 * FILE: EnquiryController.php
 *
 * PURPOSE:
 * Manages walk-in customer enquiries, liked frame preference recording,
 * explicit consent validation, and follow-up task outcomes, gated by
 * `staff.enquiries`.
 *
 * RESPONSIBILITIES:
 * 1. Enforce `staff.enquiries` permission on every action.
 * 2. Record consented customer enquiries with liked frames & initial follow-up (`store()`).
 * 3. Display enquiries with liked frames and pending follow-up queue (`index()`).
 * 4. Update follow-up outcomes (`updateFollowup()`).
 *
 * CONNECTED MODEL:
 * EnquiryModel.php, FollowupModel.php, CustomerModel.php, ProductModel.php
 *
 * LOCATION:
 * app/Controllers/Staff/
 */

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\CustomerModel;
use App\Models\EnquiryModel;
use App\Models\FollowupModel;
use App\Models\ProductModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Staff walk-in enquiry, frame preference, and follow-up controller.
 */
class EnquiryController extends BaseController
{
    private EnquiryModel $enquiryModel;
    private FollowupModel $followupModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `EnquiryModel` and `FollowupModel`.
     *
     * WHY IT IS REQUIRED:
     * Keeps walk-in enquiry and follow-up state synchronized.
     */
    public function __construct()
    {
        $this->enquiryModel  = new EnquiryModel();
        $this->followupModel = new FollowupModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Renders the walk-in enquiry recorder, liked frames summary, and follow-up queue.
     *
     * WHY IT IS REQUIRED:
     * Enables staff to capture undecided store shoppers and track follow-ups.
     */
    public function index(): string|ResponseInterface
    {
        if ($denied = $this->enforcePermission('staff.enquiries')) {
            return $denied;
        }

        $enquiries = $this->enquiryModel->getEnquiriesList();
        foreach ($enquiries as &$enq) {
            $enq['liked_frames'] = $this->enquiryModel->getLikedFramesForEnquiry((int) $enq['id']);
        }

        return $this->renderView('staff/enquiries/index', [
            'pageTitle'    => 'Customer Enquiries & Follow-ups — OPTICAL STOP',
            'panelHeading' => 'Walk-In Enquiries & Follow-Up Tasks',
            'enquiries'    => $enquiries,
            'followups'    => $this->followupModel->getFollowupsList(),
            'customers'    => (new CustomerModel())->getAdminCustomerList(),
            'products'     => (new ProductModel())->getAdminProductList(),
        ]);
    }

    /**
     * FUNCTION: store()
     *
     * PURPOSE:
     * Records a consented customer enquiry, liked frames, and scheduled follow-up.
     *
     * WHY IT IS REQUIRED:
     * Requires explicit customer consent before logging follow-up reminders.
     */
    public function store(): RedirectResponse|ResponseInterface
    {
        if ($denied = $this->enforcePermission('staff.enquiries')) {
            return $denied;
        }

        $rules = [
            'customer_id'      => 'required|is_natural_no_zero',
            'consent_given'    => 'required',
            'followup_date'    => 'required|valid_date[Y-m-d]',
            'followup_channel' => 'required|in_list[phone,whatsapp,email,in_store]',
        ];

        $messages = [
            'consent_given' => [
                'required' => 'Customer consent is mandatory before scheduling follow-up.',
            ],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $likedProducts = array_map('intval', (array) ($this->request->getPost('liked_products') ?? []));

        $res = $this->enquiryModel->createEnquiryWithFrames([
            'customer_id'      => (int) $this->request->getPost('customer_id'),
            'consent_given'    => 1,
            'budget_range'     => trim((string) $this->request->getPost('budget_range')),
            'notes'            => trim((string) $this->request->getPost('notes')),
            'frame_notes'      => trim((string) $this->request->getPost('frame_notes')),
            'followup_date'    => (string) $this->request->getPost('followup_date'),
            'followup_channel' => (string) $this->request->getPost('followup_channel'),
            'followup_notes'   => trim((string) $this->request->getPost('followup_notes')),
        ], $likedProducts, (int) $this->session->get('user_id'));

        $this->setFlash($res['ok'] ? 'success' : 'error', $res['message']);

        return redirect()->to(site_url('staff/enquiries'));
    }

    /**
     * FUNCTION: updateFollowup()
     *
     * PURPOSE:
     * Records follow-up call/visit outcome and updates parent enquiry status.
     *
     * WHY IT IS REQUIRED:
     * Tracks whether the visitor converted to a sale or closed as lost.
     */
    public function updateFollowup(int $followupId): RedirectResponse|ResponseInterface
    {
        if ($denied = $this->enforcePermission('staff.enquiries')) {
            return $denied;
        }

        $outcome = (string) $this->request->getPost('outcome');
        if (! in_array($outcome, ['pending', 'contacted', 'interested', 'converted_to_sale', 'closed_lost'], true)) {
            $this->setFlash('error', 'Invalid follow-up outcome.');

            return redirect()->back();
        }

        $ok = $this->followupModel->recordOutcome(
            $followupId,
            $outcome,
            trim((string) $this->request->getPost('notes'))
        );

        $this->setFlash($ok ? 'success' : 'error', $ok ? 'Follow-up outcome recorded.' : 'Follow-up task not found.');

        return redirect()->to(site_url('staff/enquiries'));
    }
}
