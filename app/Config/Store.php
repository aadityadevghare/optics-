<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Centralized Optical Store Identity Configuration
 * -------------------------------------------------
 * Change brand name, logo text, contact details, warranty, shipping,
 * or promo banner from this single file — zero redesign required.
 */
class Store extends BaseConfig
{
    public string $brandName        = 'OPTICAL STOP';
    public string $tagline          = 'Atelier Eyewear & Care';
    public string $legalName        = 'Optical Stop Retail Studio.';
    public string $announcementLeft = 'FREE SHIPPING  |  1 YEAR WARRANTY';
    public string $tollFreeLabel    = 'TOLL FREE NUMBER — 1800-111-489 (9:30 AM – 9:30 PM)';
    public string $phone            = '+91 22 4890 1100';
    public string $whatsapp         = '+91 98200 11100';
    public string $email            = 'care@opticalstop.in';
    public string $address          = '100 Feet Road, Indiranagar, Bengaluru - 560038';
    public string $currencySymbol   = '₹';
    public int    $freeShippingMin  = 999;
    public int    $returnDays       = 14;
    public string $warrantyText     = '1-Year Optical Warranty';
    public string $promoCode        = 'ATELIER20';
    public string $promoHeadline    = 'Flat 20% Off Orders Above ₹1,500';
    public string $gstin            = '29AAACO1234F1Z5';
}
