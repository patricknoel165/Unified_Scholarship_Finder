<?php

require_once __DIR__ . '/app/Support/ScholarApp.php';

$app = new ScholarApp();

$router->get('/', function() use ($app) {
    $app->home();
});

$router->get('scholarships', function() use ($app) {
    $app->public_scholarships();
});

$router->get('scholarship/{id}', function($id) use ($app) {
    $app->public_scholarship($id);
});

$router->get('about', function() use ($app) {
    $app->about();
});

$router->get('contact', function() use ($app) {
    $app->contact();
});

$router->post('contact', function() use ($app) {
    $app->contact();
});

$router->get('login', function() use ($app) {
    $app->login();
});

$router->post('login', function() use ($app) {
    $app->login();
});

$router->get('forgot-password', function() use ($app) {
    $app->forgot_password();
});

$router->post('forgot-password', function() use ($app) {
    $app->forgot_password();
});

$router->get('verify-otp', function() use ($app) {
    $app->verify_otp();
});

$router->post('verify-otp', function() use ($app) {
    $app->verify_otp();
});

$router->get('verify-registration-otp', function() use ($app) {
    $app->verify_registration_otp();
});

$router->post('verify-registration-otp', function() use ($app) {
    $app->verify_registration_otp();
});

$router->get('reset-password', function() use ($app) {
    $app->reset_password();
});

$router->post('reset-password', function() use ($app) {
    $app->reset_password();
});

$router->get('register', function() use ($app) {
    $app->register();
});

$router->post('register', function() use ($app) {
    $app->register();
});

$router->get('provider/register', function() use ($app) {
    $app->provider_register();
});

$router->post('provider/register', function() use ($app) {
    $app->provider_register();
});

$router->get('logout', function() use ($app) {
    $app->logout();
});

$router->group(['prefix' => 'student'], function($router) use ($app) {
    $router->get('dashboard', function() use ($app) {
        $app->student_dashboard();
    });

    $router->get('profile', function() use ($app) {
        $app->student_profile();
    });

    $router->post('profile', function() use ($app) {
        $app->student_profile();
    });

    $router->get('scholarships', function() use ($app) {
        $app->student_scholarships();
    });

    $router->get('matched', function() use ($app) {
        $app->student_matched();
    });

    $router->get('saved', function() use ($app) {
        $app->student_saved();
    });

    $router->post('save/{id}', function($id) use ($app) {
        $app->student_save($id);
    });

    $router->get('scholarship/{id}', function($id) use ($app) {
        $app->student_scholarship($id);
    });

    $router->get('documents', function() use ($app) {
        $app->student_documents();
    });

    $router->post('documents', function() use ($app) {
        $app->student_documents();
    });

    $router->get('apply/{id}', function($id) use ($app) {
        $app->student_apply($id);
    });

    $router->post('apply/{id}', function($id) use ($app) {
        $app->student_apply($id);
    });

    $router->get('applications', function() use ($app) {
        $app->student_applications();
    });

    $router->get('application/{id}', function($id) use ($app) {
        $app->student_application($id);
    });

    $router->post('application/{id}', function($id) use ($app) {
        $app->student_application($id);
    });

    $router->get('notifications', function() use ($app) {
        $app->student_notifications();
    });

    $router->get('settings', function() use ($app) {
        $app->student_settings();
    });

    $router->post('settings', function() use ($app) {
        $app->student_settings();
    });
});

$router->group(['prefix' => 'provider'], function($router) use ($app) {
    $router->get('pending', function() use ($app) {
        $app->provider_pending();
    });

    $router->get('dashboard', function() use ($app) {
        $app->provider_dashboard();
    });

    $router->get('profile', function() use ($app) {
        $app->provider_profile();
    });

    $router->post('profile', function() use ($app) {
        $app->provider_profile();
    });

    $router->get('scholarships', function() use ($app) {
        $app->provider_scholarships();
    });

    $router->post('scholarships', function() use ($app) {
        $app->provider_scholarships();
    });

    $router->get('scholarship/new', function() use ($app) {
        $app->provider_scholarship_form();
    });

    $router->post('scholarship/new', function() use ($app) {
        $app->provider_scholarship_form();
    });

    $router->get('scholarship/edit/{id}', function($id) use ($app) {
        $app->provider_scholarship_form($id);
    });

    $router->post('scholarship/edit/{id}', function($id) use ($app) {
        $app->provider_scholarship_form($id);
    });

    $router->get('applications', function() use ($app) {
        $app->provider_applications();
    });

    $router->get('application/{id}', function($id) use ($app) {
        $app->provider_application_review($id);
    });

    $router->post('application/{id}', function($id) use ($app) {
        $app->provider_application_review($id);
    });

    $router->get('notifications', function() use ($app) {
        $app->provider_notifications();
    });

    $router->get('settings', function() use ($app) {
        $app->provider_settings();
    });

    $router->post('settings', function() use ($app) {
        $app->provider_settings();
    });
});

$router->group(['prefix' => 'admin'], function($router) use ($app) {
    $router->get('dashboard', function() use ($app) {
        $app->admin_dashboard();
    });

    $router->get('users', function() use ($app) {
        $app->admin_users();
    });

    $router->post('users', function() use ($app) {
        $app->admin_users();
    });

    $router->get('user/{id}', function($id) use ($app) {
        $app->admin_user_detail($id);
    });

    $router->post('user/{id}', function($id) use ($app) {
        $app->admin_user_detail($id);
    });

    $router->get('students', function() use ($app) {
        $app->admin_students();
    });

    $router->get('student/{id}', function($id) use ($app) {
        $app->admin_student_detail($id);
    });

    $router->post('student/{id}', function($id) use ($app) {
        $app->admin_student_detail($id);
    });

    $router->get('providers', function() use ($app) {
        $app->admin_providers();
    });

    $router->post('providers', function() use ($app) {
        $app->admin_providers();
    });

    $router->get('provider/{id}', function($id) use ($app) {
        $app->admin_provider_detail($id);
    });

    $router->post('provider/{id}', function($id) use ($app) {
        $app->admin_provider_detail($id);
    });

    $router->get('scholarships', function() use ($app) {
        $app->admin_scholarships();
    });

    $router->post('scholarships', function() use ($app) {
        $app->admin_scholarships();
    });

    $router->get('scholarship/new', function() use ($app) {
        $app->admin_scholarship_editor_disabled();
    });

    $router->post('scholarship/new', function() use ($app) {
        $app->admin_scholarship_editor_disabled();
    });

    $router->get('scholarship/edit/{id}', function($id) use ($app) {
        $app->admin_scholarship_editor_disabled($id);
    });

    $router->post('scholarship/edit/{id}', function($id) use ($app) {
        $app->admin_scholarship_editor_disabled($id);
    });

    $router->get('scholarship/{id}', function($id) use ($app) {
        $app->admin_scholarship_review($id);
    });

    $router->post('scholarship/{id}', function($id) use ($app) {
        $app->admin_scholarship_review($id);
    });

    $router->get('applications', function() use ($app) {
        $app->admin_applications();
    });

    $router->get('application/{id}', function($id) use ($app) {
        $app->admin_application_review($id);
    });

    $router->post('application/{id}', function($id) use ($app) {
        $app->admin_application_review($id);
    });

    $router->get('categories', function() use ($app) {
        $app->admin_categories();
    });

    $router->post('categories', function() use ($app) {
        $app->admin_categories();
    });

    $router->get('courses', function() use ($app) {
        $app->admin_courses();
    });

    $router->post('courses', function() use ($app) {
        $app->admin_courses();
    });

    $router->get('documents', function() use ($app) {
        $app->admin_documents();
    });

    $router->post('documents', function() use ($app) {
        $app->admin_documents();
    });

    $router->get('education-levels', function() use ($app) {
        $app->admin_education_levels();
    });

    $router->post('education-levels', function() use ($app) {
        $app->admin_education_levels();
    });

    $router->get('announcements', function() use ($app) {
        $app->admin_announcements();
    });

    $router->post('announcements', function() use ($app) {
        $app->admin_announcements();
    });

    $router->get('reports', function() use ($app) {
        $app->admin_reports();
    });

    $router->get('audit-logs', function() use ($app) {
        $app->admin_audit_logs();
    });

    $router->get('settings', function() use ($app) {
        $app->admin_settings();
    });

    $router->post('settings', function() use ($app) {
        $app->admin_settings();
    });
});

