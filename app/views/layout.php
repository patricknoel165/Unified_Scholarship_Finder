<?php defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed'); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= scholar_h($title ?? 'Unified Scholarship Finder') ?> - Unified Scholarship Finder</title>
    <link rel="stylesheet" href="<?= scholar_asset('assets/css/app.css') ?>">
</head>
<body class="min-h-screen bg-slate-50 text-zinc-950 antialiased">
<?php
    $public_links = [
        'home' => ['Home', ''],
        'public_scholarships' => ['Scholarships', 'scholarships'],
        'about' => ['About', 'about'],
        'contact' => ['Contact', 'contact'],
    ];
    $student_links = [
        'student_dashboard' => ['Dashboard', 'student/dashboard'],
        'student_scholarships' => ['Find Scholarships', 'student/scholarships'],
        'student_matched' => ['Matched', 'student/matched'],
        'student_saved' => ['Saved', 'student/saved'],
        'student_applications' => ['Applications', 'student/applications'],
        'student_documents' => ['Documents', 'student/documents'],
        'student_notifications' => ['Notifications', 'student/notifications'],
        'student_profile' => ['Profile', 'student/profile'],
        'student_settings' => ['Settings', 'student/settings'],
    ];
    $provider_links = [
        'provider_dashboard' => ['Dashboard', 'provider/dashboard'],
        'provider_scholarships' => ['My Scholarships', 'provider/scholarships'],
        'provider_create_scholarship' => ['Create Scholarship', 'provider/scholarship/new'],
        'provider_applications' => ['Applications', 'provider/applications'],
        'provider_profile' => ['Provider Profile', 'provider/profile'],
        'provider_notifications' => ['Notifications', 'provider/notifications'],
        'provider_settings' => ['Settings', 'provider/settings'],
    ];
    $admin_groups = [
        'Overview' => [
            'admin_dashboard' => ['Dashboard', 'admin/dashboard'],
            'admin_audit_logs' => ['Audit Logs', 'admin/audit-logs'],
        ],
        'Accounts' => [
            'admin_users' => ['Users', 'admin/users'],
            'admin_students' => ['Students', 'admin/students'],
            'admin_providers' => ['Providers', 'admin/providers'],
        ],
        'Scholarships' => [
            'admin_scholarships' => ['Scholarships', 'admin/scholarships'],
            'admin_applications' => ['Applications', 'admin/applications'],
        ],
        'Reference Data' => [
            'admin_categories' => ['Categories', 'admin/categories'],
            'admin_courses' => ['Courses', 'admin/courses'],
            'admin_documents' => ['Requirements', 'admin/documents'],
            'admin_education_levels' => ['Education Levels', 'admin/education-levels'],
        ],
        'Content' => [
            'admin_announcements' => ['Announcements', 'admin/announcements'],
            'admin_settings' => ['Settings', 'admin/settings'],
        ],
    ];
    $is_admin_layout = !empty($current_user) && $current_user['role'] === 'admin';
    $current_nav_key = (string) ($active ?? ($screen ?? ''));
    $render_admin_sidebar = static function ($admin_groups, $current_nav_key) {
        ?>
        <nav class="space-y-6">
            <?php foreach ($admin_groups as $group_label => $links): ?>
                <?php $group_active = array_key_exists($current_nav_key, $links); ?>
                <section>
                    <p class="mb-2 px-2 text-xs font-black uppercase tracking-wide <?= $group_active ? 'text-teal-700' : 'text-zinc-500' ?>"><?= scholar_h($group_label) ?></p>
                    <div class="space-y-1">
                        <?php foreach ($links as $key => $link): ?>
                            <?php $is_active_link = $current_nav_key === $key; ?>
                            <a href="<?= scholar_url($link[1]) ?>" class="uusf-sidebar-link <?= $is_active_link ? 'uusf-sidebar-link-active' : 'uusf-sidebar-link-idle' ?>">
                                <?= scholar_h($link[0]) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </nav>
        <?php
    };
?>
<header class="sticky top-0 z-40 border-b border-zinc-200 bg-white/95 backdrop-blur">
    <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-4 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="<?= scholar_url(!empty($current_user) ? ($current_user['role'] . '/dashboard') : '') ?>" class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-teal-700 ring-1 ring-teal-800/10 sm:h-11 sm:w-11">
                    <img class="h-8 w-8 object-contain sm:h-9 sm:w-9" src="<?= scholar_asset('assets/images/usf-logo.png') ?>" alt="Unified Scholarship Finder">
                </span>
                <span>
                    <span class="block text-base font-black tracking-tight text-zinc-950">Unified Scholarship Finder</span>
                    <span class="block text-xs font-semibold text-zinc-500">Find scholarships that match your profile</span>
                </span>
            </a>
            <div class="flex flex-wrap items-center gap-3">
                <?php if (empty($current_user)): ?>
                    <a href="<?= scholar_url('login') ?>" class="uusf-btn uusf-btn-outline">Login</a>
                    <a href="<?= scholar_url('register') ?>" class="uusf-btn uusf-btn-primary">Student Register</a>
                <?php else: ?>
                    <span class="text-sm text-zinc-600"><?= scholar_h($current_user['email']) ?></span>
                    <span class="uusf-badge bg-teal-50 text-teal-800 ring-teal-200"><?= scholar_h(ucfirst($current_user['role'])) ?></span>
                    <a href="<?= scholar_url('logout') ?>" class="uusf-btn uusf-btn-outline">Logout</a>
                <?php endif; ?>
            </div>
        </div>
        <?php if (!$is_admin_layout): ?>
            <nav class="flex gap-2 overflow-x-auto pb-1">
                <?php
                    $links = $public_links;
                    if (!empty($current_user) && $current_user['role'] === 'student') {
                        $links = $student_links;
                    } elseif (!empty($current_user) && $current_user['role'] === 'provider') {
                        $links = $provider_links;
                        if ($current_user['account_status'] !== 'active') {
                            $links = ['provider_dashboard' => ['Pending Approval', 'provider/pending']];
                        }
                    }
                ?>
                <?php foreach ($links as $key => $link): ?>
                    <a href="<?= scholar_url($link[1]) ?>" class="uusf-nav-link <?= $current_nav_key === $key ? 'uusf-nav-link-active' : 'uusf-nav-link-idle' ?>">
                        <?= scholar_h($link[0]) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </div>
</header>

<main class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <?php if ($is_admin_layout): ?>
        <div class="mb-6 lg:hidden">
            <details class="uusf-card">
                <summary class="cursor-pointer list-none px-4 py-3 text-sm font-black text-zinc-900">Admin Menu</summary>
                <div class="border-t border-zinc-200 px-4 py-4">
                    <?php $render_admin_sidebar($admin_groups, $current_nav_key); ?>
                </div>
            </details>
        </div>
        <div class="lg:grid lg:grid-cols-[240px_minmax(0,1fr)] lg:gap-8">
            <aside class="hidden lg:block">
                <div class="uusf-card p-4">
                    <p class="mb-4 text-xs font-black uppercase tracking-wide text-zinc-500">Admin Panel</p>
                    <?php $render_admin_sidebar($admin_groups, $current_nav_key); ?>
                </div>
            </aside>
            <div class="min-w-0">
                <?php foreach (($flashes ?? []) as $flash): ?>
                    <?php $flash_class = $flash['type'] === 'error' ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-teal-200 bg-teal-50 text-teal-800'; ?>
                    <div class="uusf-alert mb-4 <?= $flash_class ?>">
                        <?= scholar_h($flash['message']) ?>
                    </div>
                <?php endforeach; ?>

                <?php include APP_DIR . 'views/pages.php'; ?>
            </div>
        </div>
    <?php else: ?>
        <?php foreach (($flashes ?? []) as $flash): ?>
            <?php $flash_class = $flash['type'] === 'error' ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-teal-200 bg-teal-50 text-teal-800'; ?>
            <div class="uusf-alert mb-4 <?= $flash_class ?>">
                <?= scholar_h($flash['message']) ?>
            </div>
        <?php endforeach; ?>

        <?php include APP_DIR . 'views/pages.php'; ?>
    <?php endif; ?>
</main>

<footer class="border-t border-zinc-200 bg-white">
    <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-6 text-sm text-zinc-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
        <p>Helping students find and manage scholarship opportunities.</p>
        <div class="flex gap-4">
            <a class="hover:text-zinc-900" href="<?= scholar_url('about') ?>">About</a>
            <a class="hover:text-zinc-900" href="<?= scholar_url('contact') ?>">Contact</a>
            <a class="hover:text-zinc-900" href="<?= scholar_url('scholarships') ?>">Scholarships</a>
        </div>
    </div>
</footer>
</body>
</html>
