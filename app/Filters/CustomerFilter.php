<?php

/**
 * FILE: CustomerFilter.php
 *
 * PURPOSE:
 * Restricts `/customer/*` routes exclusively to authenticated `customer` accounts.
 *
 * RESPONSIBILITIES:
 * 1. Enforce `customer` role before entering Customer Panel controllers.
 *
 * CONNECTED MODEL:
 * AuditLogModel.php (via RoleFilter.php)
 *
 * LOCATION:
 * app/Filters/
 */

namespace App\Filters;

/**
 * Role guard for the Customer Panel.
 */
class CustomerFilter extends RoleFilter
{
    protected string $requiredRole = 'customer';
}
