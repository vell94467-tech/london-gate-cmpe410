<?php
// Application Configuration
define('APP_NAME', 'London Gate-KRD');
define('COMPANY_NAME', 'London Gate-KRD');

define('APP_URL', request()->getSchemeAndHttpHost().request()->getBaseUrl());

define('APP_VERSION', '1.0.0');

// Paths
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', public_path('uploads'));
define('ASSETS_URL', APP_URL . '/assets');

// Session
define('SESSION_LIFETIME', 3600); // 1 hour

// Reminders
define('TICKET_REMINDER_DAYS', 7);
define('VISA_REMINDER_DAYS', 14);

// Currency
define('DEFAULT_CURRENCY', 'USD');

// WhatsApp
define('WHATSAPP_ENABLED', false);
define('WHATSAPP_API_URL', '');
define('WHATSAPP_API_TOKEN', '');

// Company Info
define('COMPANY_PHONE', '0750 187 4006');
define('COMPANY_EMAIL', 'info@travelagency.com');
define('COMPANY_ADDRESS', 'Erbil, Iraq');

// Google Maps
define('GOOGLE_MAP_LAT', '36.1912');
define('GOOGLE_MAP_LNG', '44.0119');
