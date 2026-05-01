<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');

require_once APP_DIR . 'views/pages/_helpers.php';

if (!preg_match('/^[A-Za-z0-9_]+$/', (string) $screen)) {
    scholar_empty('Screen not found.');
    return;
}

$shared_screens = [
    'notifications',
    'account_settings',
    'applications_table',
    'application_review',
    'scholarship_form',
    'simple_manage',
];

if (in_array($screen, ['home', 'about', 'contact'], true)) {
    $view = 'public/' . $screen . '.php';
} elseif (strpos($screen, 'public_') === 0) {
    $view = 'public/' . substr($screen, 7) . '.php';
} elseif (in_array($screen, ['login', 'forgot_password', 'verify_otp', 'verify_registration_otp', 'reset_password', 'register', 'provider_register'], true)) {
    $view = 'auth/' . $screen . '.php';
} elseif (strpos($screen, 'student_') === 0) {
    $view = 'student/' . substr($screen, 8) . '.php';
} elseif (in_array($screen, ['provider_pending', 'provider_dashboard', 'provider_profile', 'provider_scholarships'], true)) {
    $view = 'provider/' . substr($screen, 9) . '.php';
} elseif (strpos($screen, 'admin_') === 0) {
    $view = 'admin/' . substr($screen, 6) . '.php';
} elseif (in_array($screen, $shared_screens, true)) {
    $view = 'shared/' . $screen . '.php';
} else {
    $view = null;
}

if ($view === null) {
    scholar_empty('Screen not found.');
    return;
}

$view_path = APP_DIR . 'views/pages/' . $view;

if (!is_file($view_path)) {
    scholar_empty('Screen template is missing.');
    return;
}

include $view_path;
