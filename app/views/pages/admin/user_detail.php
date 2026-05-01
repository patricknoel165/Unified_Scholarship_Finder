<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');

$display_name = trim(($user_record['first_name'] ?? '') . ' ' . ($user_record['last_name'] ?? '')) ?: $user_record['email'];
$is_current_admin = (int) ($current_user['user_id'] ?? 0) === (int) $user_record['user_id'];
?>

    <?php scholar_header('User Detail', $user_record['email'], '<a class="uusf-btn uusf-btn-outline" href="' . scholar_url('admin/users') . '">Back to users</a>'); ?>

    <div class="grid gap-6 lg:grid-cols-[1fr_0.8fr]">
        <section class="uusf-card p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-xl font-black text-zinc-950"><?= scholar_h($display_name) ?></h2>
                    <p class="text-sm text-zinc-500"><?= scholar_h(ucfirst($user_record['role'])) ?> account</p>
                </div>
                <?= scholar_status_badge($user_record['account_status']) ?>
            </div>

            <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="font-black text-zinc-500">Email</dt><dd class="mt-1 text-zinc-800"><?= scholar_h($user_record['email']) ?></dd></div>
                <div><dt class="font-black text-zinc-500">Phone</dt><dd class="mt-1 text-zinc-800"><?= scholar_h($user_record['phone_number'] ?: '-') ?></dd></div>
                <div><dt class="font-black text-zinc-500">First name</dt><dd class="mt-1 text-zinc-800"><?= scholar_h($user_record['first_name'] ?: '-') ?></dd></div>
                <div><dt class="font-black text-zinc-500">Last name</dt><dd class="mt-1 text-zinc-800"><?= scholar_h($user_record['last_name'] ?: '-') ?></dd></div>
                <div><dt class="font-black text-zinc-500">Created</dt><dd class="mt-1 text-zinc-800"><?= scholar_h(scholar_date($user_record['created_at'])) ?></dd></div>
                <div><dt class="font-black text-zinc-500">Last login</dt><dd class="mt-1 text-zinc-800"><?= scholar_h($user_record['last_login_at'] ? scholar_date($user_record['last_login_at']) : 'Never') ?></dd></div>
            </dl>
        </section>

        <aside class="uusf-card p-6">
            <h2 class="text-lg font-black text-zinc-950">Account Status</h2>
            <?php if ($is_current_admin): ?>
                <p class="mt-3 rounded-md border border-amber-200 bg-amber-50 px-3 py-3 text-sm font-semibold text-amber-800">You cannot lock your own admin account.</p>
            <?php else: ?>
                <form method="post" class="mt-4">
                    <?= $csrf_field ?>
                    <label class="uusf-label">
                        Status
                        <select class="mt-2 uusf-input" name="account_status">
                            <?php foreach (['active', 'inactive', 'pending', 'banned'] as $status): ?>
                                <option value="<?= $status ?>"<?= scholar_selected($user_record['account_status'], $status) ?>><?= scholar_h(ucfirst($status)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button class="mt-4 uusf-btn uusf-btn-primary px-5 py-3" type="submit">Save status</button>
                </form>
            <?php endif; ?>
        </aside>
    </div>

    <?php if ($user_record['role'] === 'student'): ?>
        <section class="mt-6 uusf-card p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-black text-zinc-950">Student Profile</h2>
                    <p class="mt-1 text-sm text-zinc-600"><?= scholar_h($student['school_name'] ?? 'No student profile found.') ?></p>
                </div>
                <?php if ($student): ?><a class="uusf-btn uusf-btn-outline" href="<?= scholar_url('admin/student/' . (int) $user_record['user_id']) ?>">Open student detail</a><?php endif; ?>
            </div>
            <?php if ($student): ?>
                <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                    <div><dt class="font-black text-zinc-500">Student number</dt><dd class="mt-1"><?= scholar_h($student['student_number'] ?: '-') ?></dd></div>
                    <div><dt class="font-black text-zinc-500">Course</dt><dd class="mt-1"><?= scholar_h($student['course_code'] ?: '-') ?></dd></div>
                    <div><dt class="font-black text-zinc-500">Documents</dt><dd class="mt-1"><?= (int) count($documents) ?></dd></div>
                    <div><dt class="font-black text-zinc-500">Applications</dt><dd class="mt-1"><?= (int) count($applications) ?></dd></div>
                </dl>
            <?php endif; ?>
        </section>
    <?php elseif ($user_record['role'] === 'provider'): ?>
        <section class="mt-6 uusf-card p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <h2 class="text-lg font-black text-zinc-950">Provider Profile</h2>
                <?php if ($provider): ?><a class="uusf-btn uusf-btn-outline" href="<?= scholar_url('admin/provider/' . (int) $provider['provider_id']) ?>">Open provider detail</a><?php endif; ?>
            </div>
            <?php if ($provider): ?>
                <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                    <div><dt class="font-black text-zinc-500">Organization</dt><dd class="mt-1"><?= scholar_h($provider['provider_name']) ?></dd></div>
                    <div><dt class="font-black text-zinc-500">Provider status</dt><dd class="mt-1"><?= scholar_status_badge($provider['status']) ?></dd></div>
                    <div><dt class="font-black text-zinc-500">Scholarships</dt><dd class="mt-1"><?= (int) count($scholarships) ?></dd></div>
                    <div><dt class="font-black text-zinc-500">Recent applications</dt><dd class="mt-1"><?= (int) count($provider_applications) ?></dd></div>
                </dl>
            <?php else: ?>
                <p class="mt-3 text-sm text-zinc-600">No provider profile found for this account.</p>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <section class="mt-6 uusf-card p-6">
            <h2 class="text-lg font-black text-zinc-950">Recent Admin Activity</h2>
            <?php if (empty($activities)): ?>
                <p class="mt-3 text-sm text-zinc-600">No audit activity found for this account.</p>
            <?php else: ?>
                <div class="mt-4 space-y-3">
                    <?php foreach ($activities as $activity): ?>
                        <article class="rounded-md border border-zinc-200 p-3 text-sm">
                            <p class="font-black text-zinc-950"><?= scholar_h($activity['action']) ?></p>
                            <p class="mt-1 text-zinc-600"><?= scholar_h($activity['description']) ?></p>
                            <p class="mt-1 text-xs text-zinc-500"><?= scholar_h(scholar_date($activity['created_at'])) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
