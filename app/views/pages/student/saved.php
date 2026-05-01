<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php
        $is_matched = $screen === 'student_matched';
        $is_saved = $screen === 'student_saved';
        $heading = $is_matched ? 'Matched Scholarships' : ($is_saved ? 'Saved Scholarships' : 'Find Scholarships');
        $subheading = $is_matched ? 'Sorted by match percentage with passed, missing, and failed criteria.' : ($is_saved ? 'Scholarships you bookmarked for later review.' : 'Search and filter scholarships, then save or view details.');
        scholar_header($heading, $subheading);
    ?>
    <?php if ($screen === 'student_scholarships'): ?>
        <form method="get" class="mb-6 grid gap-3 uusf-card p-4 lg:grid-cols-[1fr_220px_220px_160px_auto]">
            <input class="uusf-input" name="q" value="<?= scholar_h($filters['q'] ?? '') ?>" placeholder="Search title or provider">
            <select class="uusf-input" name="category_id"><option value="0">All categories</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['category_id'] ?>"<?= scholar_selected($filters['category_id'] ?? 0, $category['category_id']) ?>><?= scholar_h($category['category_name']) ?></option><?php endforeach; ?></select>
            <select class="uusf-input" name="course_id"><option value="0">All courses</option><?php foreach ($courses as $course): ?><option value="<?= (int) $course['course_id'] ?>"<?= scholar_selected($filters['course_id'] ?? 0, $course['course_id']) ?>><?= scholar_h($course['course_code']) ?></option><?php endforeach; ?></select>
            <select class="uusf-input" name="status"><option value="open"<?= scholar_selected($filters['status'] ?? '', 'open') ?>>Open</option><option value=""<?= scholar_selected($filters['status'] ?? '', '') ?>>Any status</option><option value="closed"<?= scholar_selected($filters['status'] ?? '', 'closed') ?>>Closed</option></select>
            <button class="uusf-btn uusf-btn-primary px-5 py-3" type="submit">Search</button>
        </form>
    <?php endif; ?>
    <?php if ($is_matched && ($profile_completion ?? 100) < 100): ?>
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm font-semibold text-amber-800">Your profile is <?= (int) $profile_completion ?>% complete. Missing data may lower match accuracy.</div>
    <?php endif; ?>
    <div class="grid gap-4">
        <?php if (empty($scholarships)): ?><?php scholar_empty('No scholarships found.'); ?><?php endif; ?>
        <?php foreach (($scholarships ?? []) as $scholarship): ?>
            <?php scholar_scholarship_card($scholarship, 'student/scholarship/', $csrf_field, true, $screen === 'student_saved' ? 'student/saved' : ($screen === 'student_matched' ? 'student/matched' : 'student/scholarships')); ?>
        <?php endforeach; ?>
    </div>

