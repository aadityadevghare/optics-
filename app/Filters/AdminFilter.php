<?php

/**
 * FILE: AdminFilter.php
 *
 * PURPOSE:
 * Restricts `/admin/*` routes exclusively to authenticated `admin` (Owner) accounts.
 *
 * RESPONSIBILITIES:
 * 1. Enforce `admin` role before entering Admin Panel controllers.
 *
 * CONNECTED MODEL:
 * AuditLogModel.php (via RoleFilter.php)
 *
 * LOCATION:
 * app/Filters/
 */

namespace App\Filters;

/**
 * Role guard for the Admin / Owner Panel.
 */
class AdminFilter extends RoleFilter
{
    protected string $requiredRole = 'admin';
}
