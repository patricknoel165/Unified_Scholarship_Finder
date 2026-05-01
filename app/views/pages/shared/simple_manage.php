<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php scholar_header($heading, $subheading); ?>
    <div class="grid gap-6 lg:grid-cols-[0.8fr_1.2fr]">
        <form method="post" class="uusf-card p-5">
            <?= $csrf_field ?>
            <input type="hidden" name="<?= scholar_h($primary_key) ?>" value="<?= scholar_h($editing[$primary_key] ?? '') ?>">
            <h2 class="text-lg font-black text-zinc-950"><?= $editing ? 'Edit record' : 'Add record' ?></h2>
            <?php foreach ($fields as $field): ?>
                <label class="uusf-label mt-4"><?= scholar_h(ucwords(str_replace('_', ' ', $field))) ?>
                    <?php if ($field === 'description'): ?><textarea class="uusf-input mt-2" name="<?= scholar_h($field) ?>" rows="4"><?= scholar_h($editing[$field] ?? '') ?></textarea><?php else: ?><input class="uusf-input mt-2" name="<?= scholar_h($field) ?>" value="<?= scholar_h($editing[$field] ?? '') ?>" required><?php endif; ?>
                </label>
            <?php endforeach; ?>
            <button class="uusf-btn uusf-btn-primary mt-5" type="submit">Save</button>
        </form>
        <section class="grid gap-4">
            <?php foreach ($records as $record): ?>
                <article class="uusf-card p-5"><div class="flex flex-wrap items-start justify-between gap-3"><div><?php foreach ($fields as $index => $field): ?><?php if ($index === 0): ?><h3 class="font-black text-zinc-950"><?= scholar_h($record[$field]) ?></h3><?php else: ?><p class="text-sm text-zinc-600"><?= scholar_h($record[$field]) ?></p><?php endif; ?><?php endforeach; ?></div><div class="flex gap-2"><a class="uusf-btn uusf-btn-outline min-h-8 px-3 py-1.5 text-xs" href="<?= scholar_url($route) . '?edit=' . (int) $record[$primary_key] ?>">Edit</a><form method="post"><?= $csrf_field ?><input type="hidden" name="action" value="delete"><input type="hidden" name="<?= scholar_h($primary_key) ?>" value="<?= (int) $record[$primary_key] ?>"><button class="uusf-btn min-h-8 border border-rose-200 px-3 py-1.5 text-xs text-rose-700 hover:bg-rose-50" type="submit">Delete</button></form></div></div></article>
            <?php endforeach; ?>
        </section>
    </div>
