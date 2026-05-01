<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <section class="grid gap-8 lg:grid-cols-[1.05fr_0.95fr] lg:items-center">
        <div>
            <span class="uusf-badge bg-teal-50 text-teal-800 ring-teal-200">Unified Scholarship Finder</span>
            <h1 class="mt-3 max-w-3xl text-4xl font-black tracking-tight text-zinc-950 sm:text-5xl">Find scholarships that match your profile.</h1>
            <p class="mt-4 max-w-2xl text-lg text-zinc-600">Search scholarship opportunities, check eligibility, prepare requirements, and track applications from one secure online portal.</p>
            <form method="get" action="<?= scholar_url('scholarships') ?>" class="mt-6 flex max-w-2xl flex-col gap-3 sm:flex-row">
                <input class="uusf-input min-w-0 flex-1" name="q" placeholder="Search by scholarship, course, or keyword">
                <button class="uusf-btn uusf-btn-primary px-5 py-3" type="submit">Search scholarships</button>
            </form>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="<?= scholar_url('register') ?>" class="uusf-btn uusf-btn-primary px-5 py-3">Student registration</a>
                <a href="<?= scholar_url('scholarships') ?>" class="uusf-btn uusf-btn-outline px-5 py-3">Browse scholarships</a>
            </div>
            <p class="mt-3 text-sm text-zinc-500">For scholarship organizations, <a class="font-bold text-teal-700 hover:text-teal-800" href="<?= scholar_url('provider/register') ?>">register as a provider</a>.</p>
            <div class="mt-8 grid gap-3 sm:grid-cols-4">
                <?php scholar_stat_card('Open scholarships', (int) ($stats['open_scholarships'] ?? 0)); ?>
                <?php scholar_stat_card('Scholarship areas', (int) ($stats['categories'] ?? 0)); ?>
                <?php scholar_stat_card('Applications tracked', (int) ($stats['applications'] ?? 0)); ?>
                <?php scholar_stat_card('Scholarship partners', (int) ($stats['providers'] ?? 0)); ?>
            </div>
        </div>
        <div class="uusf-card overflow-hidden">
            <img class="h-80 w-full object-cover" src="https://images.pexels.com/photos/19501573/pexels-photo-19501573.jpeg" alt="Students walking on campus">
            <div class="grid gap-3 p-5 sm:grid-cols-3">
                <div><p class="text-xs font-bold uppercase text-zinc-500">Find matches</p><p class="text-sm text-zinc-700">Build a profile and discover scholarships that fit your background.</p></div>
                <div><p class="text-xs font-bold uppercase text-zinc-500">Check requirements</p><p class="text-sm text-zinc-700">See eligibility details, documents, deadlines, and scholarship coverage.</p></div>
                <div><p class="text-xs font-bold uppercase text-zinc-500">Track progress</p><p class="text-sm text-zinc-700">Save opportunities, submit applications, and follow every status update.</p></div>
            </div>
        </div>
    </section>

    <section class="mt-12">
        <?php scholar_header('Featured Scholarships', 'Browse open scholarship opportunities before signing in.'); ?>
        <div class="grid gap-4 lg:grid-cols-3">
            <?php foreach (($featured ?? []) as $scholarship): ?>
                <?php scholar_scholarship_card($scholarship, 'scholarship/'); ?>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="mt-12 grid gap-6 lg:grid-cols-[0.9fr_1.1fr]">
        <div>
            <h2 class="text-2xl font-black text-zinc-950">How it works</h2>
            <div class="mt-4 grid gap-3">
                <div class="uusf-card p-4"><strong>1. Complete your profile.</strong><p class="text-sm text-zinc-600">Course, year level, GPA, income, and location power the matching checks.</p></div>
                <div class="uusf-card p-4"><strong>2. Compare matches.</strong><p class="text-sm text-zinc-600">Each scholarship shows eligible, possibly eligible, or not eligible with reasons.</p></div>
                <div class="uusf-card p-4"><strong>3. Submit and track.</strong><p class="text-sm text-zinc-600">Upload requirements, submit applications, and follow status history.</p></div>
            </div>
        </div>
        <div>
            <h2 class="text-2xl font-black text-zinc-950">Categories</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <?php foreach (($categories ?? []) as $category): ?>
                    <a class="uusf-card uusf-card-hover p-4" href="<?= scholar_url('scholarships') . '?category_id=' . (int) $category['category_id'] ?>">
                        <span class="font-black text-zinc-950"><?= scholar_h($category['category_name']) ?></span>
                        <span class="mt-1 block text-sm text-zinc-500"><?= scholar_h((int) $category['scholarship_count']) ?> open listings</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

