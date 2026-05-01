<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php scholar_header('Manage Users', 'View accounts, filter by role, and activate or deactivate access.'); ?>
    <div class="mb-4 flex flex-wrap gap-2">
        <?php foreach (['' => 'All', 'admin' => 'Admin', 'student' => 'Student', 'provider' => 'Provider'] as $value => $label): ?>
            <a class="rounded-md px-3 py-2 text-sm font-bold <?= ($role ?? '') === $value ? 'bg-zinc-950 text-white' : 'border border-zinc-300 text-zinc-700' ?>" href="<?= scholar_url('admin/users') . ($value ? '?role=' . $value : '') ?>"><?= scholar_h($label) ?></a>
        <?php endforeach; ?>
    </div>

    <div class="uusf-table-wrap overflow-x-auto">
        <table class="uusf-table text-left">
            <thead>
                <tr>
                    <th class="px-4 py-3">User</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Last login</th>
                    <th class="px-4 py-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $row): ?>
                    <tr class="border-b border-zinc-100 align-top">
                        <td class="px-4 py-4">
                            <p class="font-bold"><?= scholar_h(trim($row['first_name'] . ' ' . $row['last_name']) ?: $row['email']) ?></p>
                            <p class="text-sm text-zinc-500"><?= scholar_h($row['email']) ?></p>
                        </td>
                        <td class="px-4 py-4 text-sm font-semibold text-zinc-700"><?= scholar_h(ucfirst($row['role'])) ?></td>
                        <td class="px-4 py-4"><?= scholar_status_badge($row['account_status']) ?></td>
                        <td class="px-4 py-4 text-sm text-zinc-600"><?= scholar_h($row['last_login_at'] ? scholar_date($row['last_login_at']) : 'Never') ?></td>
                        <td class="px-4 py-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <a class="uusf-btn uusf-btn-outline min-h-8 px-3 py-1.5 text-xs" href="<?= scholar_url('admin/user/' . (int) $row['user_id']) ?>">View</a>
                                <form method="post" class="flex flex-wrap gap-2">
                                    <?= $csrf_field ?>
                                    <input type="hidden" name="user_id" value="<?= (int) $row['user_id'] ?>">
                                    <select class="rounded-md border border-zinc-300 px-2 py-2 text-sm" name="account_status">
                                        <?php foreach (['active', 'inactive', 'pending', 'banned'] as $stat): ?>
                                            <option value="<?= $stat ?>"<?= scholar_selected($row['account_status'], $stat) ?>><?= scholar_h(ucfirst($stat)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="rounded-md bg-zinc-950 px-3 py-2 text-xs font-bold text-white" type="submit">Save</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
