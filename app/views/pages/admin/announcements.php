<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php scholar_header('Announcements', 'Publish updates to all users or a specific role.'); ?>
    <div class="grid gap-6 lg:grid-cols-[0.8fr_1.2fr]">
        <form method="post" class="uusf-card p-5">
            <?= $csrf_field ?><input type="hidden" name="announcement_id" value="<?= scholar_h($editing['announcement_id'] ?? '') ?>">
            <h2 class="text-lg font-black text-zinc-950"><?= $editing ? 'Edit announcement' : 'New announcement' ?></h2>
            <label class="mt-4 uusf-label">Title<input class="mt-2 uusf-input" name="title" value="<?= scholar_h($editing['title'] ?? '') ?>" required></label>
            <label class="mt-4 uusf-label">Target role<select class="mt-2 uusf-input" name="target_role"><?php foreach (['all', 'student', 'provider', 'admin'] as $role): ?><option value="<?= $role ?>"<?= scholar_selected($editing['target_role'] ?? 'all', $role) ?>><?= scholar_h(ucfirst($role)) ?></option><?php endforeach; ?></select></label>
            <label class="mt-4 uusf-label">Status<select class="mt-2 uusf-input" name="status"><?php foreach (['published', 'draft', 'archived'] as $stat): ?><option value="<?= $stat ?>"<?= scholar_selected($editing['status'] ?? 'published', $stat) ?>><?= scholar_h(ucfirst($stat)) ?></option><?php endforeach; ?></select></label>
            <label class="mt-4 uusf-label">Content<textarea class="mt-2 uusf-input" name="content" rows="5" required><?= scholar_h($editing['content'] ?? '') ?></textarea></label>
            <button class="mt-5 uusf-btn uusf-btn-primary" type="submit">Save announcement</button>
        </form>
        <section class="grid gap-4"><?php foreach ($announcements as $announcement): ?><article class="uusf-card p-5"><div class="flex flex-wrap items-start justify-between gap-3"><div><h3 class="font-black text-zinc-950"><?= scholar_h($announcement['title']) ?></h3><p class="mt-2 text-sm text-zinc-600"><?= scholar_h($announcement['content']) ?></p><p class="mt-3 text-xs text-zinc-500"><?= scholar_h($announcement['target_role']) ?> &middot; <?= scholar_h(scholar_date($announcement['created_at'])) ?></p></div><div class="flex gap-2"><?= scholar_status_badge($announcement['status']) ?><a class="uusf-btn uusf-btn-outline min-h-8 px-3 py-1.5 text-xs" href="<?= scholar_url('admin/announcements') . '?edit=' . (int) $announcement['announcement_id'] ?>">Edit</a><form method="post"><?= $csrf_field ?><input type="hidden" name="action" value="delete"><input type="hidden" name="announcement_id" value="<?= (int) $announcement['announcement_id'] ?>"><button class="rounded-md border border-rose-200 px-3 py-2 text-xs font-bold text-rose-700" type="submit">Delete</button></form></div></div></article><?php endforeach; ?></section>
    </div>

