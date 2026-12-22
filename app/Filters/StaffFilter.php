<?php

/**
 * FILE: StaffFilter.php
 *
 * PURPOSE:
 * Restricts `/staff/*` routes exclusively to authenticated `staff` accounts.
 *
 * RESPONSIBILITIES:
 * 1. Enforce `staff` role before entering Staff Panel controllers.
 *
 * CONNECTED MODEL:
 * AuditLogModel.php (via RoleFilter.php)
 *
 * LOCATION:
 * app/Filters/
 */

namespace App\Filters;

/**
 * Role guard for the Staff Panel.
 */
class StaffFilter extends RoleFilter
{
    protected string $requiredRole = 'staff';
}
