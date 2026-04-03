<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Encryption Settings
|--------------------------------------------------------------------------
|
| Key and cipher used for encrypting API credentials at rest.
| Generate a strong key with: bin2hex(random_bytes(32))
|
*/
$config['notification_encryption_key'] = getenv('NOTIFICATION_ENCRYPTION_KEY') ?: 'CHANGE_THIS_TO_A_64_CHAR_HEX_KEY';
$config['notification_encryption_cipher'] = 'aes-256-cbc';

/*
|--------------------------------------------------------------------------
| Default Limits
|--------------------------------------------------------------------------
|
| These values are used when no database override exists.
|
*/
$config['default_monthly_message_cap'] = 10000;
$config['default_per_user_rate_limit'] = 60;  // requests per minute
$config['default_alert_threshold_pct'] = 80;  // percent of cap before warning

/*
|--------------------------------------------------------------------------
| Provider Defaults
|--------------------------------------------------------------------------
*/
$config['twilio_api_base'] = 'https://api.twilio.com/2010-04-01';
$config['sendgrid_api_base'] = 'https://api.sendgrid.com/v3';

/*
|--------------------------------------------------------------------------
| Session Configuration
|--------------------------------------------------------------------------
*/
$config['admin_session_expiry'] = 3600; // seconds
$config['max_login_attempts'] = 5;
$config['lockout_duration'] = 900; // seconds

/*
|--------------------------------------------------------------------------
| Key Masking
|--------------------------------------------------------------------------
|
| Number of characters to reveal at the start and end of masked keys.
|
*/
$config['key_mask_prefix_len'] = 4;
$config['key_mask_suffix_len'] = 4;
