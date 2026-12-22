<?php

/**
 * FILE: FrameVotingController.php
 *
 * PURPOSE:
 * Manages Family Frame Voting polls in the Customer Panel and public
 * shareable voting links (`/vote/{token}`) for friends and family.
 *
 * RESPONSIBILITIES:
 * 1. Allow customers to create private expiring polls for 2–4 frames (`index()`, `create()`).
 * 2. Display live vote counts, percentages, and family comments to the customer.
 * 3. Serve public voting pages with expiry and duplicate-voter fingerprint checks
 *    (`publicPoll()`, `submitVote()`).
 *
 * CONNECTED MODEL:
 * FrameVotingModel.php, ProductModel.php
 *
 * LOCATION:
 * app/Controllers/Customer/
 */

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\FrameVotingModel;
use App\Models\ProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Family Frame Voting controller.
 */
class FrameVotingController extends BaseController
{
    private FrameVotingModel $votingModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `FrameVotingModel`.
     *
     * WHY IT IS REQUIRED:
     * Connects poll creation and public voting actions to FrameVotingModel.
     */
    public function __construct()
    {
        $this->votingModel = new FrameVotingModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Renders the customer's Family Frame Voting manager and live poll results.
     *
     * WHY IT IS REQUIRED:
     * Lets customers pick candidate frames, copy share links, and decide which frame to buy.
     */
    public function index(): string
    {
        $customer = $this->currentCustomerRecord();
        $products = (new ProductModel())->getFilteredCatalog([
            'min_price' => '',
            'max_price' => '',
            'sort'      => 'featured',
        ]);

        return $this->renderView('customer/frame_voting/index', [
            'pageTitle'      => 'Family Frame Voting — OPTICAL STOP',
            'panelHeading'   => 'Family Frame Voting',
            'polls'          => $this->votingModel->getCustomerPollsWithResults((int) $customer['id']),
            'products'       => $products,
            'tryonSnapshots' => $this->votingModel->getLatestTryOnSnapshots((int) $customer['id']),
        ]);
    }

    /**
     * FUNCTION: create()
     *
     * PURPOSE:
     * Validates poll title, selected frame IDs (2–4), and expiry days, then
     * creates a private shareable voting link (attaching saved try-on snapshots when chosen).
     *
     * WHY IT IS REQUIRED:
     * Generates expiring, tamper-resistant share tokens for family voting.
     */
    public function create(): RedirectResponse
    {
        $rules = [
            'title'      => 'required|min_length[4]|max_length[140]',
            'valid_days' => 'required|is_natural_no_zero|less_than_equal_to[14]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $customer     = $this->currentCustomerRecord();
        $productIds   = array_map('intval', (array) ($this->request->getPost('product_ids') ?? []));
        $attachTryons = $this->request->getPost('attach_tryons') !== '0';

        $res = $this->votingModel->createVotingPoll(
            (int) $customer['id'],
            trim((string) $this->request->getPost('title')),
            $productIds,
            (int) $this->request->getPost('valid_days'),
            $attachTryons
        );

        $this->setFlash($res['ok'] ? 'success' : 'error', $res['message']);

        return redirect()->to(site_url('customer/frame-voting'));
    }

    /**
     * FUNCTION: saveTryOn()
     *
     * PURPOSE:
     * Validates and stores a customer's 3D Virtual Try-On snapshot (either base64
     * PNG/JPEG capture from the Virtual Try-On canvas or an uploaded image) so it
     * can be shared cleanly inside Family Frame Voting polls.
     *
     * WHY IT IS REQUIRED:
     * Lets family and friends vote on real tried-on photos rather than catalog images alone.
     */
    public function saveTryOn(): RedirectResponse
    {
        $customer  = $this->currentCustomerRecord();
        $productId = (int) $this->request->getPost('product_id');

        if ($productId <= 0 || ! (new ProductModel())->find($productId)) {
            $this->setFlash('error', 'Select a valid eyewear frame.');

            return redirect()->back();
        }

        $uploadDir = FCPATH . 'assets/uploads/tryons';
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $relativePath = null;
        $dataUri      = trim((string) $this->request->getPost('tryon_image_data'));

        if ($dataUri !== '') {
            if (! preg_match('#^data:image/(jpeg|png);base64,([A-Za-z0-9+/=]+)$#', $dataUri, $m)) {
                $this->setFlash('error', 'Invalid try-on snapshot format. Only PNG or JPEG captures are accepted.');

                return redirect()->back();
            }

            $binary = base64_decode($m[2], true);
            if ($binary === false || strlen($binary) > 2 * 1024 * 1024 || @getimagesizefromstring($binary) === false) {
                $this->setFlash('error', 'Try-on snapshot failed image validation or exceeded 2 MB.');

                return redirect()->back();
            }

            $ext      = $m[1] === 'png' ? 'png' : 'jpg';
            $filename = 'tryon-' . (int) $customer['id'] . '-' . $productId . '-' . bin2hex(random_bytes(5)) . '.' . $ext;
            file_put_contents($uploadDir . '/' . $filename, $binary);
            $relativePath = 'assets/uploads/tryons/' . $filename;
        } else {
            $file = $this->request->getFile('tryon_file');
            if ($file === null || ! $file->isValid()) {
                $this->setFlash('error', 'Capture a 3D Virtual Try-On snapshot or upload a valid image.');

                return redirect()->back();
            }

            if ($file->getSize() > 2 * 1024 * 1024 || ! in_array($file->getMimeType(), ['image/jpeg', 'image/png'], true)) {
                $this->setFlash('error', 'Only JPG or PNG images under 2 MB are allowed.');

                return redirect()->back();
            }

            $filename = $file->getRandomName();
            $file->move($uploadDir, $filename);
            $relativePath = 'assets/uploads/tryons/' . $filename;
        }

        $this->votingModel->saveTryOnSnapshot((int) $customer['id'], $productId, $relativePath);
        $this->setFlash('success', 'Virtual Try-On snapshot saved! Include it in your Family Frame Voting poll below.');

        return redirect()->to(site_url('customer/frame-voting'));
    }

    /**
     * FUNCTION: publicPoll()
     *
     * PURPOSE:
     * Displays the public shareable voting page (`/vote/{token}`) for friends and family.
     *
     * WHY IT IS REQUIRED:
     * Lets non-logged-in friends and family inspect frames and cast a vote.
     */
    public function publicPoll(string $shareToken): string
    {
        $poll = $this->votingModel->findPublicPollByToken($shareToken);
        if ($poll === null) {
            throw PageNotFoundException::forPageNotFound('Voting poll not found.');
        }

        return $this->renderView('customer/frame_voting/public_poll', [
            'pageTitle'       => $poll['title'] . ' — Family Frame Vote | OptiVista',
            'metaDescription' => 'Private family frame voting link hosted on OptiVista.',
            'metaRobots'      => 'noindex, nofollow',
            'poll'            => $poll,
        ]);
    }

    /**
     * FUNCTION: submitVote()
     *
     * PURPOSE:
     * Records one visitor vote per browser/IP fingerprint if the poll is active
     * and unexpired.
     *
     * WHY IT IS REQUIRED:
     * Enforces basic anti-duplicate voting restrictions without requiring family logins.
     */
    public function submitVote(string $shareToken): RedirectResponse
    {
        $rules = [
            'product_id'    => 'required|is_natural_no_zero',
            'voter_name'    => 'permit_empty|max_length[80]',
            'voter_comment' => 'permit_empty|max_length[255]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $cookieToken = (string) ($this->request->getCookie('os_voter_id') ?? '');
        if ($cookieToken === '') {
            $cookieToken = bin2hex(random_bytes(12));
        }

        $fingerprint = $cookieToken . '|' . $this->request->getIPAddress();
        $res         = $this->votingModel->castVote(
            $shareToken,
            (int) $this->request->getPost('product_id'),
            $fingerprint,
            trim((string) $this->request->getPost('voter_name')),
            trim((string) $this->request->getPost('voter_comment'))
        );

        $this->setFlash($res['ok'] ? 'success' : 'warning', $res['message']);

        return redirect()->to(site_url('vote/' . $shareToken))
            ->setCookie('os_voter_id', $cookieToken, 60 * 60 * 24 * 14, '', '/', '', false, true);
    }
}
