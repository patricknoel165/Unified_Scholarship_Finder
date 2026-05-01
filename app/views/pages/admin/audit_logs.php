<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');

$filters = [
    'q' => $q ?? '',
    'action' => $action_filter ?? '',
    'table' => $table_filter ?? '',
    'date_from' => $date_from ?? '',
    'date_to' => $date_to ?? '',
];

$build_audit_logs_url = static function ($overrides = []) use ($filters) {
    $query = array_merge($filters, $overrides);
    $query = array_filter($query, static function ($value) {
        return $value !== '' && $value !== null;
    });

    $url = scholar_url('admin/audit-logs');
    if ($query) {
        $url .= '?' . http_build_query($query);
    }

    return $url;
};

$pagination_start = max(1, ($page ?? 1) - 2);
$pagination_end = min($total_pages ?? 1, ($page ?? 1) + 2);
$field_classes = 'mt-2 h-12 w-full rounded-md border border-zinc-300 bg-white px-3 text-sm text-zinc-900';
$label_classes = 'uusf-label';
?>

    <?php scholar_header('Audit Logs', 'Track important actions such as login, creation, approval, uploads, and reviews.'); ?>

    <form method="get" class="uusf-card p-4">
        <div class="space-y-4">
            <label class="<?= $label_classes ?>">
                Search
                <input class="<?= $field_classes ?>" name="q" value="<?= scholar_h($filters['q']) ?>" placeholder="Action, module, email, record, description">
            </label>
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_180px_180px_auto_auto]">
                <label class="<?= $label_classes ?>">
                    Action
                    <select class="<?= $field_classes ?>" name="action">
                        <option value="">All actions</option>
                        <?php foreach (($action_options ?? []) as $option): ?>
                            <option value="<?= scholar_h($option) ?>"<?= scholar_selected($filters['action'], $option) ?>><?= scholar_h($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="<?= $label_classes ?>">
                    Module
                    <select class="<?= $field_classes ?>" name="table">
                        <option value="">All modules</option>
                        <?php foreach (($table_options ?? []) as $option): ?>
                            <option value="<?= scholar_h($option) ?>"<?= scholar_selected($filters['table'], $option) ?>><?= scholar_h($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="<?= $label_classes ?>">
                    From
                    <input class="<?= $field_classes ?>" type="date" name="date_from" value="<?= scholar_h($filters['date_from']) ?>">
                </label>
                <label class="<?= $label_classes ?>">
                    To
                    <input class="<?= $field_classes ?>" type="date" name="date_to" value="<?= scholar_h($filters['date_to']) ?>">
                </label>
                <div class="grid grid-cols-2 gap-2 md:col-span-2 xl:col-span-1 xl:flex xl:items-end">
                    <button class="h-12 rounded-md bg-zinc-950 px-5 text-sm font-bold text-white" type="submit">Apply</button>
                    <a class="grid h-12 place-items-center rounded-md border border-zinc-300 px-4 text-sm font-bold text-zinc-700" href="<?= scholar_url('admin/audit-logs') ?>">Clear</a>
                </div>
            </div>
        </div>
    </form>

    <div class="mt-4 grid gap-3 lg:grid-cols-[auto_1fr]">
        <section class="rounded-lg border border-zinc-200 bg-white px-4 py-3 shadow-sm">
            <p class="text-xs font-black uppercase text-zinc-500">Results</p>
            <p class="mt-1 text-lg font-black text-zinc-950"><?= scholar_h(number_format((int) ($total_logs ?? 0))) ?></p>
            <p class="text-sm text-zinc-500">Showing <?= scholar_h((int) ($showing_from ?? 0)) ?>-<?= scholar_h((int) ($showing_to ?? 0)) ?> of <?= scholar_h(number_format((int) ($total_logs ?? 0))) ?></p>
        </section>
        <section class="rounded-lg border border-zinc-200 bg-white px-4 py-3 shadow-sm">
            <p class="text-xs font-black uppercase text-zinc-500">Active Filters</p>
            <div class="mt-2 flex flex-wrap gap-2">
                <?php if (!empty($active_filters)): ?>
                    <?php foreach ($active_filters as $filter): ?>
                        <span class="uusf-btn uusf-btn-outline"><?= scholar_h($filter) ?></span>
                    <?php endforeach; ?>
                <?php else: ?>
                    <span class="text-sm text-zinc-500">No filters applied.</span>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <?php if (empty($logs)): ?>
        <div class="mt-4"><?php scholar_empty('No audit log entries matched the current filters.'); ?></div>
    <?php else: ?>
        <div class="mt-4 overflow-x-auto uusf-card">
            <table class="min-w-[72rem] text-left xl:min-w-full xl:table-fixed">
                <thead>
                    <tr>
                        <th class="w-44 px-4 py-3">Timestamp</th>
                        <th class="w-56 px-4 py-3">User</th>
                        <th class="w-40 px-4 py-3">Action</th>
                        <th class="w-40 px-4 py-3">Module</th>
                        <th class="w-24 px-4 py-3">Record</th>
                        <th class="px-4 py-3 xl:w-[38%]">Description</th>
                        <th class="w-28 px-4 py-3">IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr class="border-b border-zinc-100 align-top">
                            <td class="px-4 py-4 text-sm font-semibold text-zinc-700 whitespace-nowrap"><?= scholar_h(scholar_datetime($log['created_at'])) ?></td>
                            <td class="px-4 py-4 text-sm text-zinc-700 break-words"><?= scholar_h($log['email'] ?: 'System') ?></td>
                            <td class="px-4 py-4"><?= scholar_audit_action_badge($log['action']) ?></td>
                            <td class="px-4 py-4 text-sm">
                                <span class="rounded-md border border-zinc-200 bg-zinc-50 px-2 py-1 font-bold text-zinc-600"><?= scholar_h($log['table_name'] ?: 'system') ?></span>
                            </td>
                            <td class="px-4 py-4 text-sm font-semibold text-zinc-500 whitespace-nowrap"><?= scholar_h($log['record_id'] ? '#' . $log['record_id'] : '-') ?></td>
                            <td class="px-4 py-4 text-sm leading-6 text-zinc-700 break-words"><?= scholar_h($log['description']) ?></td>
                            <td class="px-4 py-4 text-sm text-zinc-400 whitespace-nowrap"><?= scholar_h($log['ip_address']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (($total_pages ?? 1) > 1): ?>
            <nav class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-zinc-500">Page <?= scholar_h((int) ($page ?? 1)) ?> of <?= scholar_h((int) ($total_pages ?? 1)) ?></p>
                <div class="flex flex-wrap gap-2">
                    <?php if (($page ?? 1) > 1): ?>
                        <a class="uusf-btn uusf-btn-outline" href="<?= $build_audit_logs_url(['page' => ($page ?? 1) - 1]) ?>">Previous</a>
                    <?php endif; ?>
                    <?php for ($current = $pagination_start; $current <= $pagination_end; $current++): ?>
                        <a class="rounded-md px-3 py-2 text-sm font-bold <?= $current === ($page ?? 1) ? 'bg-zinc-950 text-white' : 'border border-zinc-300 text-zinc-700' ?>" href="<?= $build_audit_logs_url(['page' => $current]) ?>"><?= scholar_h($current) ?></a>
                    <?php endfor; ?>
                    <?php if (($page ?? 1) < ($total_pages ?? 1)): ?>
                        <a class="uusf-btn uusf-btn-outline" href="<?= $build_audit_logs_url(['page' => ($page ?? 1) + 1]) ?>">Next</a>
                    <?php endif; ?>
                </div>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
