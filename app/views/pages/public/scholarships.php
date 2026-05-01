<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php scholar_header('Scholarship Listing', 'Search, filter, and compare public scholarship opportunities.'); ?>
    <div class="grid gap-6 lg:grid-cols-[280px_1fr]">
        <aside class="uusf-card p-5">
            <form method="get" class="space-y-4">
                <label class="uusf-label">Search
                    <input class="uusf-input mt-2" name="q" value="<?= scholar_h($q ?? '') ?>" placeholder="Title, provider, keyword">
                </label>
                <label class="uusf-label">Category
                    <select class="uusf-input mt-2" name="category_id">
                        <option value="0">All categories</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['category_id'] ?>"<?= scholar_selected($category_id ?? 0, $category['category_id']) ?>><?= scholar_h($category['category_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="uusf-label">Sort
                    <select class="uusf-input mt-2" name="sort">
                        <option value="deadline"<?= scholar_selected($sort ?? '', 'deadline') ?>>Deadline soon</option>
                        <option value="newest"<?= scholar_selected($sort ?? '', 'newest') ?>>Newest</option>
                        <option value="amount"<?= scholar_selected($sort ?? '', 'amount') ?>>Highest amount</option>
                    </select>
                </label>
                <button class="uusf-btn uusf-btn-primary w-full" type="submit">Apply filters</button>
            </form>
        </aside>
        <section class="grid gap-4">
            <?php if (empty($scholarships)): ?>
                <?php scholar_empty('No scholarships found.'); ?>
            <?php endif; ?>
            <?php foreach (($scholarships ?? []) as $scholarship): ?>
                <?php scholar_scholarship_card($scholarship, 'scholarship/'); ?>
            <?php endforeach; ?>
        </section>
    </div>

