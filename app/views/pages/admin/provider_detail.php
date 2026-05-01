<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');

$moderation_actions = [
    'approve' => 'Approve',
    'reject' => 'Reject',
    'activate' => 'Activate',
    'deactivate' => 'Deactivate',
];
$account_name = trim(($provider['account_first_name'] ?? '') . ' ' . ($provider['account_middle_name'] ?? '') . ' ' . ($provider['account_last_name'] ?? ''));
$account_name = $account_name !== '' ? $account_name : ($provider['account_email'] ?? 'No linked account');
$website_url = trim((string) ($provider['website_url'] ?? ''));
$website_href = preg_match('/^https?:\/\//i', $website_url) ? $website_url : '';
?>

    <?php scholar_header('Provider Detail', $provider['provider_name'], '<a class="uusf-btn uusf-btn-outline" href="' . scholar_url('admin/providers') . '">Back to providers</a>'); ?>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <section class="uusf-card p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-xl font-black text-zinc-950"><?= scholar_h($provider['provider_name']) ?></h2>
                    <p class="text-sm text-zinc-500"><?= scholar_h(ucfirst($provider['provider_type'])) ?> provider</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <?= scholar_status_badge($provider['status']) ?>
                    <?php if (!empty($provider['account_status'])): ?>
                        <?= scholar_status_badge($provider['account_status']) ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mt-6">
                <h3 class="text-sm font-black uppercase text-zinc-500">Description</h3>
                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-zinc-700"><?= scholar_h($provider['description'] ?: 'No provider description submitted.') ?></p>
            </div>

            <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="font-black text-zinc-500">Contact person</dt><dd class="mt-1 text-zinc-800"><?= scholar_h($provider['contact_person'] ?: '-') ?></dd></div>
                <div><dt class="font-black text-zinc-500">Provider email</dt><dd class="mt-1 text-zinc-800"><?= scholar_h($provider['email'] ?: '-') ?></dd></div>
                <div><dt class="font-black text-zinc-500">Phone</dt><dd class="mt-1 text-zinc-800"><?= scholar_h($provider['phone_number'] ?: '-') ?></dd></div>
                <div>
                    <dt class="font-black text-zinc-500">Website</dt>
                    <dd class="mt-1 text-zinc-800">
                        <?php if ($website_href !== ''): ?>
                            <a class="font-bold text-teal-700" href="<?= scholar_h($website_href) ?>" target="_blank" rel="noopener"><?= scholar_h($website_url) ?></a>
                        <?php elseif ($website_url !== ''): ?>
                            <?= scholar_h($website_url) ?>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </dd>
                </div>
                <div class="sm:col-span-2"><dt class="font-black text-zinc-500">Address</dt><dd class="mt-1 text-zinc-800"><?= scholar_h($provider['address'] ?: '-') ?></dd></div>
            </dl>
        </section>

        <aside class="space-y-6">
            <section class="uusf-card p-6">
                <h2 class="text-lg font-black text-zinc-950">Moderation</h2>
                <form method="post" class="mt-4">
                    <?= $csrf_field ?>
                    <label class="block text-xs font-black uppercase text-zinc-500">
                        Remarks
                        <textarea class="mt-2 min-h-24 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm text-zinc-800" name="admin_remarks" placeholder="Optional note for approval or rejection"><?= scholar_h($provider['admin_remarks'] ?? '') ?></textarea>
                    </label>
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <?php foreach ($moderation_actions as $action => $label): ?>
                            <button class="uusf-btn uusf-btn-outline hover:bg-zinc-100" name="action" value="<?= $action ?>" type="submit"><?= scholar_h($label) ?></button>
                        <?php endforeach; ?>
                    </div>
                </form>
            </section>

            <section class="uusf-card p-6">
                <h2 class="text-lg font-black text-zinc-950">Summary</h2>
                <dl class="mt-4 grid gap-3 text-sm">
                    <div class="flex items-center justify-between gap-3"><dt class="font-bold text-zinc-500">Scholarships</dt><dd class="font-black text-zinc-950"><?= (int) $summary['scholarship_count'] ?></dd></div>
                    <div class="flex items-center justify-between gap-3"><dt class="font-bold text-zinc-500">Open scholarships</dt><dd class="font-black text-zinc-950"><?= (int) $summary['open_scholarship_count'] ?></dd></div>
                    <div class="flex items-center justify-between gap-3"><dt class="font-bold text-zinc-500">Applications</dt><dd class="font-black text-zinc-950"><?= (int) $summary['application_count'] ?></dd></div>
                </dl>
            </section>
        </aside>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="uusf-card p-6">
            <h2 class="text-lg font-black text-zinc-950">Linked Account</h2>
            <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="font-black text-zinc-500">Name</dt><dd class="mt-1 text-zinc-800"><?= scholar_h($account_name) ?></dd></div>
                <div><dt class="font-black text-zinc-500">Email</dt><dd class="mt-1 text-zinc-800"><?= scholar_h($provider['account_email'] ?: '-') ?></dd></div>
                <div><dt class="font-black text-zinc-500">Phone</dt><dd class="mt-1 text-zinc-800"><?= scholar_h($provider['account_phone'] ?: '-') ?></dd></div>
                <div><dt class="font-black text-zinc-500">Last login</dt><dd class="mt-1 text-zinc-800"><?= scholar_h(scholar_datetime($provider['last_login_at'] ?? null)) ?></dd></div>
                <div><dt class="font-black text-zinc-500">Account created</dt><dd class="mt-1 text-zinc-800"><?= scholar_h(scholar_datetime($provider['account_created_at'] ?? null)) ?></dd></div>
                <div>
                    <dt class="font-black text-zinc-500">Account detail</dt>
                    <dd class="mt-1">
                        <?php if (!empty($provider['account_user_id'])): ?>
                            <a class="font-bold text-teal-700" href="<?= scholar_url('admin/user/' . (int) $provider['account_user_id']) ?>">Open user detail</a>
                        <?php else: ?>
                            <span class="text-zinc-800">No linked user</span>
                        <?php endif; ?>
                    </dd>
                </div>
            </dl>
        </section>

        <section class="uusf-card p-6">
            <h2 class="text-lg font-black text-zinc-950">Review History</h2>
            <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="font-black text-zinc-500">Registered</dt><dd class="mt-1 text-zinc-800"><?= scholar_h(scholar_datetime($provider['created_at'] ?? null)) ?></dd></div>
                <div><dt class="font-black text-zinc-500">Last updated</dt><dd class="mt-1 text-zinc-800"><?= scholar_h(scholar_datetime($provider['updated_at'] ?? null)) ?></dd></div>
                <div><dt class="font-black text-zinc-500">Reviewed by</dt><dd class="mt-1 text-zinc-800"><?= scholar_h($provider['reviewed_by_email'] ?: '-') ?></dd></div>
                <div><dt class="font-black text-zinc-500">Reviewed at</dt><dd class="mt-1 text-zinc-800"><?= scholar_h(scholar_datetime($provider['reviewed_at'] ?? null)) ?></dd></div>
                <div class="sm:col-span-2"><dt class="font-black text-zinc-500">Review remarks</dt><dd class="mt-1 whitespace-pre-line text-zinc-800"><?= scholar_h($provider['admin_remarks'] ?: '-') ?></dd></div>
            </dl>
        </section>
    </div>

    <section class="mt-6 uusf-card p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-black text-zinc-950">Scholarships</h2>
            <span class="text-sm font-semibold text-zinc-500">Latest 10</span>
        </div>
        <?php if (empty($scholarships)): ?>
            <div class="mt-4"><?php scholar_empty('This provider has no scholarships yet.'); ?></div>
        <?php else: ?>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-zinc-100 text-xs uppercase text-zinc-500">
                        <tr>
                            <th class="px-4 py-3">Scholarship</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Deadline</th>
                            <th class="px-4 py-3">Applications</th>
                            <th class="px-4 py-3">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        <?php foreach ($scholarships as $scholarship): ?>
                            <tr>
                                <td class="px-4 py-3 font-bold text-zinc-950"><?= scholar_h($scholarship['title']) ?></td>
                                <td class="px-4 py-3"><?= scholar_status_badge($scholarship['status']) ?></td>
                                <td class="px-4 py-3 text-zinc-600"><?= scholar_h(scholar_date($scholarship['deadline'])) ?></td>
                                <td class="px-4 py-3 text-zinc-600"><?= (int) $scholarship['application_count'] ?></td>
                                <td class="px-4 py-3"><a class="font-bold text-teal-700" href="<?= scholar_url('admin/scholarship/' . (int) $scholarship['scholarship_id']) ?>">Review</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="mt-6 uusf-card p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-black text-zinc-950">Recent Applications</h2>
            <span class="text-sm font-semibold text-zinc-500">Latest 10</span>
        </div>
        <?php if (empty($applications)): ?>
            <div class="mt-4"><?php scholar_empty('No applications have been submitted to this provider yet.'); ?></div>
        <?php else: ?>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-zinc-100 text-xs uppercase text-zinc-500">
                        <tr>
                            <th class="px-4 py-3">Application</th>
                            <th class="px-4 py-3">Student</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Submitted</th>
                            <th class="px-4 py-3">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        <?php foreach ($applications as $application): ?>
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-bold text-zinc-950"><?= scholar_h($application['application_code']) ?></p>
                                    <p class="text-xs text-zinc-500"><?= scholar_h($application['title']) ?></p>
                                </td>
                                <td class="px-4 py-3 text-zinc-600"><?= scholar_h(trim($application['first_name'] . ' ' . $application['last_name'])) ?></td>
                                <td class="px-4 py-3"><?= scholar_status_badge($application['status']) ?></td>
                                <td class="px-4 py-3 text-zinc-600"><?= scholar_h(scholar_datetime($application['submitted_at'])) ?></td>
                                <td class="px-4 py-3"><a class="font-bold text-teal-700" href="<?= scholar_url('admin/application/' . (int) $application['application_id']) ?>">Review</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
