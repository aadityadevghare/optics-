<?php

/**
 * FILE: ServiceController.php
 *
 * PURPOSE:
 * Manages customer repair/service requests, repair tracking, warranty details,
 * scheduled lens-care reminders, and customer notifications.
 *
 * RESPONSIBILITIES:
 * 1. Display customer service requests, active warranties, lens-care reminders, and alerts.
 * 2. Create validated service/repair tickets scoped to the customer's orders.
 * 3. Mark customer notifications as read with ownership checks.
 *
 * CONNECTED MODEL:
 * ServiceModel.php, OrderModel.php
 *
 * LOCATION:
 * app/Controllers/Customer/
 */

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\OrderModel;
use App\Models\ServiceModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Customer repairs, warranty, lens-care reminder, and notification controller.
 */
class ServiceController extends BaseController
{
    private ServiceModel $serviceModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `ServiceModel`.
     *
     * WHY IT IS REQUIRED:
     * Connects service and reminder endpoints to ServiceModel.
     */
    public function __construct()
    {
        $this->serviceModel = new ServiceModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Renders Service Requests, Warranty Coverage, Lens Care Reminders, and Notifications.
     *
     * WHY IT IS REQUIRED:
     * Centralizes after-sales care and repair tracking in the Customer Panel.
     */
    public function index(): string
    {
        $customer   = $this->currentCustomerRecord();
        $customerId = (int) $customer['id'];

        return $this->renderView('customer/services/index', [
            'pageTitle'     => 'Services, Repairs & Care — OPTICAL STOP',
            'panelHeading'  => 'Repairs, Warranty & Lens Care',
            'requests'      => $this->serviceModel->getCustomerRequests($customerId),
            'warranties'    => $this->serviceModel->getCustomerWarranties($customerId),
            'reminders'     => $this->serviceModel->getUpcomingReminders($customerId),
            'notifications' => $this->serviceModel->getNotifications($customerId),
            'orders'        => (new OrderModel())->getCustomerOrders($customerId),
        ]);
    }

    /**
     * FUNCTION: store()
     *
     * PURPOSE:
     * Validates and submits a new frame repair, adjustment, or warranty service request.
     *
     * WHY IT IS REQUIRED:
     * Verifies optional order ownership before creating a `service_requests` ticket.
     */
    public function store(): RedirectResponse
    {
        $rules = [
            'service_type'      => 'required|in_list[Frame Alignment,Nose Pad Replacement,Hinge Repair,Lens Replacement,Warranty Claim,Ultrasonic Cleaning]',
            'issue_description' => 'required|min_length[8]|max_length[1000]',
            'order_number'      => 'permit_empty|max_length[40]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $customer    = $this->currentCustomerRecord();
        $customerId  = (int) $customer['id'];
        $orderNumber = trim((string) $this->request->getPost('order_number'));
        $orderId     = null;

        if ($orderNumber !== '') {
            $ownedOrder = (new OrderModel())->findOwnedOrderDetail($orderNumber, $customerId);
            if ($ownedOrder === null) {
                $this->setFlash('error', 'Referenced order was not found in your account.');

                return redirect()->back()->withInput();
            }
            $orderId = (int) $ownedOrder['id'];
        }

        $ticket = $this->serviceModel->createRequest($customerId, [
            'order_id'          => $orderId,
            'service_type'      => (string) $this->request->getPost('service_type'),
            'issue_description' => trim((string) $this->request->getPost('issue_description')),
        ]);

        $this->setFlash('success', 'Service request ' . $ticket . ' submitted. Our store team will review it shortly.');

        return redirect()->to(site_url('customer/services'));
    }

    /**
     * FUNCTION: markRead()
     *
     * PURPOSE:
     * Marks a notification owned by the signed-in customer as read.
     *
     * WHY IT IS REQUIRED:
     * Updates notification state securely without exposing other customers' alerts.
     */
    public function markRead(int $notificationId): RedirectResponse
    {
        $customer = $this->currentCustomerRecord();
        $this->serviceModel->markNotificationRead($notificationId, (int) $customer['id']);

        return redirect()->to(site_url('customer/services'));
    }
}
