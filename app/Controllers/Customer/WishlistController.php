<?php

/**
 * FILE: WishlistController.php
 *
 * PURPOSE:
 * Manages the authenticated customer's Wishlist / Saved Frames collection.
 *
 * RESPONSIBILITIES:
 * 1. Display saved wishlist products (`/customer/wishlist`).
 * 2. Add or remove products scoped strictly to the signed-in customer.
 *
 * CONNECTED MODEL:
 * CustomerModel.php
 *
 * LOCATION:
 * app/Controllers/Customer/
 */

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\CustomerModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Customer wishlist controller.
 */
class WishlistController extends BaseController
{
    private CustomerModel $customerModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `CustomerModel` for wishlist reads and updates.
     *
     * WHY IT IS REQUIRED:
     * Keeps wishlist database logic isolated inside CustomerModel.
     */
    public function __construct()
    {
        $this->customerModel = new CustomerModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Displays all frames saved in the customer's wishlist.
     *
     * WHY IT IS REQUIRED:
     * Lets customers review saved eyewear and move items into their cart.
     */
    public function index(): string
    {
        $customer = $this->currentCustomerRecord();

        return $this->renderView('customer/wishlist/index', [
            'pageTitle'    => 'My Wishlist — OPTICAL STOP',
            'panelHeading' => 'Saved Frames & Wishlist',
            'items'        => $this->customerModel->getWishlist((int) $customer['id']),
        ]);
    }

    /**
     * FUNCTION: add()
     *
     * PURPOSE:
     * Saves an active product to the customer's wishlist.
     *
     * WHY IT IS REQUIRED:
     * Handles Wishlist save submissions from product detail pages.
     */
    public function add(): RedirectResponse
    {
        $customer  = $this->currentCustomerRecord();
        $productId = (int) $this->request->getPost('product_id');

        $ok = $this->customerModel->addToWishlist((int) $customer['id'], $productId);
        $this->setFlash($ok ? 'success' : 'error', $ok ? 'Frame saved to your wishlist.' : 'Unable to save product.');

        return redirect()->to(previous_url());
    }

    /**
     * FUNCTION: remove()
     *
     * PURPOSE:
     * Removes a product from the customer's wishlist.
     *
     * WHY IT IS REQUIRED:
     * Lets customers prune saved items safely.
     */
    public function remove(): RedirectResponse
    {
        $customer  = $this->currentCustomerRecord();
        $productId = (int) $this->request->getPost('product_id');

        $this->customerModel->removeFromWishlist((int) $customer['id'], $productId);
        $this->setFlash('info', 'Removed from your wishlist.');

        return redirect()->to(previous_url() ?: site_url('customer/wishlist'));
    }
}
