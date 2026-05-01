<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');

if (!function_exists('scholar_selected')) {
    function scholar_selected($value, $expected)
    {
        return (string) $value === (string) $expected ? ' selected' : '';
    }
}

if (!function_exists('scholar_checked')) {
    function scholar_checked($value, $values)
    {
        return in_array((string) $value, array_map('strval', $values), true) ? ' checked' : '';
    }
}

if (!function_exists('scholar_check_bool')) {
    function scholar_check_bool($value)
    {
        return (int) $value === 1 ? ' checked' : '';
    }
}

if (!function_exists('scholar_stat_card')) {
    function scholar_stat_card($label, $value, $detail = '')
    {
        ?>
        <article class="uusf-card p-5">
            <p class="text-sm font-semibold text-zinc-500"><?= scholar_h($label) ?></p>
            <p class="mt-2 text-3xl font-black text-zinc-950"><?= scholar_h($value) ?></p>
            <?php if ($detail !== ''): ?>
                <p class="mt-1 text-sm text-zinc-500"><?= scholar_h($detail) ?></p>
            <?php endif; ?>
        </article>
        <?php
    }
}

if (!function_exists('scholar_empty')) {
    function scholar_empty($message)
    {
        ?>
        <div class="rounded-lg border border-dashed border-zinc-300 bg-white p-8 text-center text-sm text-zinc-600 shadow-sm"><?= scholar_h($message) ?></div>
        <?php
    }
}

if (!function_exists('scholar_header')) {
    function scholar_header($heading, $subheading = '', $action = '')
    {
        ?>
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-black tracking-tight text-zinc-950"><?= scholar_h($heading) ?></h1>
                <?php if ($subheading !== ''): ?>
                    <p class="mt-2 max-w-3xl text-zinc-600"><?= scholar_h($subheading) ?></p>
                <?php endif; ?>
            </div>
            <?= $action ?>
        </div>
        <?php
    }
}

if (!function_exists('scholar_save_form')) {
    function scholar_save_form($csrf_field, $scholarship, $saved, $redirect)
    {
        ?>
        <form method="post" action="<?= scholar_url('student/save/' . $scholarship['scholarship_id']) ?>">
            <?= $csrf_field ?>
            <input type="hidden" name="redirect_to" value="<?= scholar_h($redirect) ?>">
            <button class="uusf-btn uusf-btn-outline min-h-8 px-3 py-1.5 text-xs" type="submit"><?= $saved ? 'Remove saved' : 'Save' ?></button>
        </form>
        <?php
    }
}

if (!function_exists('scholar_scholarship_card')) {
    function scholar_scholarship_card($scholarship, $detail_path, $csrf_field = '', $can_save = false, $redirect = '')
    {
        $slots_left = $scholarship['slots_available'] === null ? 'Open' : max(0, (int) $scholarship['slots_available'] - (int) $scholarship['approved_count']);
        ?>
        <article class="uusf-card uusf-card-hover p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-xl font-black tracking-tight text-zinc-950"><?= scholar_h($scholarship['title']) ?></h2>
                    <p class="text-sm text-zinc-500"><?= scholar_h($scholarship['provider_name']) ?></p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <?php if (!empty($scholarship['match'])): ?>
                        <?= scholar_match_badge($scholarship['match']) ?>
                    <?php endif; ?>
                    <?= scholar_status_badge($scholarship['status']) ?>
                </div>
            </div>
            <p class="mt-3 text-sm leading-6 text-zinc-600"><?= scholar_h($scholarship['description']) ?></p>
            <div class="mt-4 grid gap-2 text-sm text-zinc-600 sm:grid-cols-2 lg:grid-cols-4">
                <span class="rounded-md bg-zinc-50 px-3 py-2 ring-1 ring-zinc-200">Categories: <?= scholar_h($scholarship['categories'] ?: 'General') ?></span>
                <span class="rounded-md bg-zinc-50 px-3 py-2 ring-1 ring-zinc-200">Courses: <?= scholar_h($scholarship['courses'] ?: 'All courses') ?></span>
                <span class="rounded-md bg-zinc-50 px-3 py-2 ring-1 ring-zinc-200">Deadline: <?= scholar_h(scholar_date($scholarship['deadline'])) ?></span>
                <span class="rounded-md bg-zinc-50 px-3 py-2 ring-1 ring-zinc-200">Slots: <?= scholar_h($slots_left) ?></span>
            </div>
            <div class="mt-4 flex flex-wrap items-center gap-2">
                <a class="uusf-btn uusf-btn-primary" href="<?= scholar_url($detail_path . $scholarship['scholarship_id']) ?>">View details</a>
                <?php if ($can_save): ?>
                    <?php scholar_save_form($csrf_field, $scholarship, !empty($scholarship['saved']), $redirect); ?>
                <?php endif; ?>
            </div>
        </article>
        <?php
    }
}
