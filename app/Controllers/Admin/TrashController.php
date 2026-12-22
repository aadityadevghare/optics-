<?php

/**
 * FILE: TrashController.php
 *
 * PURPOSE:
 * Centralized Admin Trash & Revoked Records controller allowing the Owner to
 * inspect, restore, or permanently purge soft-deleted and revoked entities.
 *
 * CONNECTED MODEL:
 * AdminTrashModel.php, AuditLogModel.php
 *
 * LOCATION:
 * app/Controllers/Admin/
 */

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AdminTrashModel;
use App\Models\AuditLogModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Centralized Admin Trash & Revoked Bin controller.
 */
class TrashController extends BaseController
{
    private AdminTrashModel $trashModel;

    public function __construct()
    {
        $this->trashModel = new AdminTrashModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Displays all soft-deleted records alongside all revoked/deactivated access
     * or catalog items across OptiVista.
     */
    public function index(): string
    {
        return $this->renderView('admin/trash/index', [
            'pageTitle'    => 'Trash & Revoked Bin — OptiVista',
            'panelHeading' => 'Central Trash Bin & Revoked Records',
            'trashedItems' => $this->trashModel->getTrashedItems(),
            'revokedItems' => $this->trashModel->getRevokedItems(),
            'activeRoute'  => 'admin/trash',
        ]);
    }

    /**
     * FUNCTION: restore()
     *
     * PURPOSE:
     * Restores a soft-deleted record or re-activates a revoked item.
     */
    public function restore(string $entity, int $id): RedirectResponse
    {
        $res = $this->trashModel->restoreRecord($entity, $id);
        if ($res['ok']) {
            (new AuditLogModel())->logEvent(
                (int) $this->session->get('user_id'),
                'admin_trash_restored',
                $entity,
                $id,
                $res['message'],
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );
        }

        $this->setFlash($res['ok'] ? 'success' : 'error', $res['message']);

        return redirect()->to(site_url('admin/trash'));
    }

    /**
     * FUNCTION: purge()
     *
     * PURPOSE:
     * Permanently deletes a soft-deleted record from Trash where FK constraints permit.
     */
    public function purge(string $entity, int $id): RedirectResponse
    {
        $res = $this->trashModel->purgeRecord($entity, $id);
        if ($res['ok']) {
            (new AuditLogModel())->logEvent(
                (int) $this->session->get('user_id'),
                'admin_trash_purged',
                $entity,
                $id,
                $res['message'],
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );
        }

        $this->setFlash($res['ok'] ? 'success' : 'error', $res['message']);

        return redirect()->to(site_url('admin/trash'));
    }
}
