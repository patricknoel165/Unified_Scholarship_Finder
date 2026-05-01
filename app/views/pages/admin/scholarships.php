<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');

$selected_status = (string) ($status ?? '');

if ($selected_status === 'archived') {
    $review_scholarships = [];
    $archived_scholarships = array_values($scholarships ?? []);
} elseif ($selected_status === '') {
    $review_scholarships = array_values(array_filter($scholarships ?? [], static function ($scholarship) {
        return ($scholarship['status'] ?? '') !== 'archived';
    }));
    $archived_scholarships = array_values(array_filter($scholarships ?? [], static function ($scholarship) {
        return ($scholarship['status'] ?? '') === 'archived';
    }));
} else {
    $review_scholarships = array_values($scholarships ?? []);
    $archived_scholarships = [];
}

$render_admin_actions = static function ($scholarship, $csrf_field, $available_actions) {
    ?>
    <div class="w-full max-w-[16rem] space-y-2">
        <a class="grid h-10 w-full place-items-center rounded-md border border-zinc-300 px-3 text-xs font-bold text-zinc-700" href="<?= scholar_url('admin/scholarship/' . $scholarship['scholarship_id']) ?>">Review</a>
        <div class="grid grid-cols-2 gap-2">
            <?php foreach ($available_actions as $action => $config): ?>
                <form method="post">
                    <?= $csrf_field ?>
                    <input type="hidden" name="scholarship_id" value="<?= (int) $scholarship['scholarship_id'] ?>">
                    <input type="hidden" name="action" value="<?= scholar_h($action) ?>">
                    <button class="h-10 w-full rounded-md border px-3 text-xs font-bold <?= $config['disabled'] ? 'cursor-not-allowed border-zinc-200 bg-zinc-100 text-zinc-400' : 'border-zinc-300 bg-white text-zinc-700' ?>" type="submit"<?= $config['disabled'] ? ' disabled' : '' ?>><?= scholar_h($config['label']) ?></button>
                </form>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
};

$render_admin_table = static function ($rows, $csrf_field) use ($render_admin_actions) {
    ?>
    <div class="uusf-table-wrap hidden overflow-x-auto lg:block">
        <table class="min-w-full text-left xl:table-fixed">
            <thead>
                <tr>
                    <th class="px-4 py-3 xl:w-[38%]">Scholarship</th>
                    <th class="w-36 px-4 py-3">Status</th>
                    <th class="w-36 px-4 py-3">Deadline</th>
                    <th class="w-20 px-4 py-3">Apps</th>
                    <th class="w-[18rem] px-4 py-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $scholarship): ?>
                    <?php $available_actions = scholar_admin_review_actions($scholarship['status']); ?>
                    <tr class="border-b border-zinc-100 align-top">
                        <td class="px-4 py-4">
                            <p class="font-black text-zinc-950"><?= scholar_h($scholarship['title']) ?></p>
                            <div class="mt-2 space-y-1 text-sm text-zinc-600">
                                <p><?= scholar_h($scholarship['provider_name']) ?></p>
                                <p class="text-xs text-zinc-500"><?= scholar_h($scholarship['categories']) ?></p>
                            </div>
                        </td>
                        <td class="px-4 py-4"><?= scholar_status_badge($scholarship['status']) ?></td>
                        <td class="px-4 py-4 text-sm font-semibold text-zinc-700 whitespace-nowrap"><?= scholar_h(scholar_date($scholarship['deadline'])) ?></td>
                        <td class="px-4 py-4 text-sm font-semibold text-zinc-700"><?= (int) $scholarship['application_count'] ?></td>
                        <td class="px-4 py-4"><?= $render_admin_actions($scholarship, $csrf_field, $available_actions) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="space-y-4 lg:hidden">
        <?php foreach ($rows as $scholarship): ?>
            <?php $available_actions = scholar_admin_review_actions($scholarship['status']); ?>
            <article class="uusf-card p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="text-lg font-black text-zinc-950"><?= scholar_h($scholarship['title']) ?></h3>
                        <p class="mt-2 text-sm text-zinc-600"><?= scholar_h($scholarship['provider_name']) ?></p>
                        <p class="mt-1 text-xs text-zinc-500"><?= scholar_h($scholarship['categories']) ?></p>
                    </div>
                    <div class="shrink-0"><?= scholar_status_badge($scholarship['status']) ?></div>
                </div>
                <dl class="mt-4 grid grid-cols-2 gap-3 rounded-md bg-stone-50 p-3 text-sm">
                    <div>
                        <dt class="text-xs font-black uppercase text-zinc-500">Deadline</dt>
                        <dd class="mt-1 font-semibold text-zinc-700"><?= scholar_h(scholar_date($scholarship['deadline'])) ?></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-black uppercase text-zinc-500">Apps</dt>
                        <dd class="mt-1 font-semibold text-zinc-700"><?= (int) $scholarship['application_count'] ?></dd>
                    </div>
                </dl>
                <div class="mt-4"><?= $render_admin_actions($scholarship, $csrf_field, $available_actions) ?></div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php
};
?>

    <?php scholar_header('Review Scholarships', 'Review submitted scholarships and moderate their status.'); ?>
    <div class="mb-4 flex flex-wrap gap-2"><?php foreach (['' => 'All', 'pending' => 'Pending', 'open' => 'Open', 'rejected' => 'Rejected', 'closed' => 'Closed'] as $value => $label): ?><a class="rounded-md px-3 py-2 text-sm font-bold <?= $selected_status === $value ? 'bg-zinc-950 text-white' : 'border border-zinc-300 text-zinc-700' ?>" href="<?= scholar_url('admin/scholarships') . ($value !== '' ? '?status=' . $value : '') ?>"><?= scholar_h($label) ?></a><?php endforeach; ?><?php if (!empty($archived_scholarships)): ?><a class="uusf-btn uusf-btn-outline" href="#archived-scholarships">Archived section</a><?php endif; ?></div>

    <section>
        <div class="mb-4">
            <h2 class="text-xl font-black text-zinc-950"><?= $selected_status === 'archived' ? 'Archived Scholarships' : 'Review Queue' ?></h2>
            <p class="mt-1 text-sm text-zinc-600"><?= $selected_status === 'archived' ? 'Archived scholarships are hidden from applicants but still available for moderation and record-keeping.' : 'Pending, open, rejected, and closed scholarships stay in the main review queue.' ?></p>
        </div>
        <?php if (empty($review_scholarships) && $selected_status !== 'archived'): ?><?php scholar_empty('No scholarships found in the review queue.'); ?><?php elseif ($selected_status === 'archived' && empty($archived_scholarships)): ?><?php scholar_empty('No archived scholarships found.'); ?><?php else: ?><?php $render_admin_table($selected_status === 'archived' ? $archived_scholarships : $review_scholarships, $csrf_field); ?><?php endif; ?>
    </section>

    <?php if (!empty($archived_scholarships) && $selected_status !== 'archived'): ?>
        <section class="mt-8" id="archived-scholarships">
            <div class="mb-4">
                <h2 class="text-xl font-black text-zinc-950">Archived Scholarships</h2>
                <p class="mt-1 text-sm text-zinc-600">Archived scholarships are hidden from applicants but stay here in a separate section for moderation and later reactivation.</p>
            </div>
            <?php $render_admin_table($archived_scholarships, $csrf_field); ?>
        </section>
    <?php endif; ?>
