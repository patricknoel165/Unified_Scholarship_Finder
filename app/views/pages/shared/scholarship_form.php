<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php
        $is_admin_form = ($mode ?? '') === 'admin';
        $current_application_type = $scholarship['application_type'] ?? 'internal';
        $current_application_email = $scholarship['application_email'] ?? '';
    ?>
    <?php scholar_header($scholarship ? 'Edit Scholarship' : 'Create Scholarship', $is_admin_form ? 'Admin-managed scholarship post.' : 'Submit this scholarship for admin approval.'); ?>
    <form method="post" class="uusf-card grid gap-5 p-6 lg:grid-cols-2">
        <?= $csrf_field ?>
        <?php if ($is_admin_form): ?>
            <label class="uusf-label">Provider<select class="uusf-input mt-2" name="provider_id"><?php foreach ($providers as $provider): ?><option value="<?= (int) $provider['provider_id'] ?>"<?= scholar_selected($scholarship['provider_id'] ?? '', $provider['provider_id']) ?>><?= scholar_h($provider['provider_name']) ?></option><?php endforeach; ?></select></label>
            <label class="uusf-label">Status<select class="uusf-input mt-2" name="status"><?php foreach (['pending', 'open', 'closed', 'rejected', 'archived'] as $stat): ?><option value="<?= $stat ?>"<?= scholar_selected($scholarship['status'] ?? 'open', $stat) ?>><?= scholar_h(ucfirst($stat)) ?></option><?php endforeach; ?></select></label>
        <?php endif; ?>
        <label class="uusf-label">Title<input class="uusf-input mt-2" name="title" value="<?= scholar_h($scholarship['title'] ?? '') ?>" required></label>
        <label class="uusf-label">Coverage<input class="uusf-input mt-2" name="coverage" value="<?= scholar_h($scholarship['coverage'] ?? '') ?>" placeholder="Tuition, allowance, full, partial"></label>
        <label class="uusf-label lg:col-span-2">Description<textarea class="uusf-input mt-2" name="description" rows="4" required><?= scholar_h($scholarship['description'] ?? '') ?></textarea></label>
        <label class="uusf-label lg:col-span-2">Benefits<textarea class="uusf-input mt-2" name="benefits" rows="3" required><?= scholar_h($scholarship['benefits'] ?? '') ?></textarea></label>
        <label class="uusf-label">Amount<input class="uusf-input mt-2" type="number" step="0.01" name="amount" value="<?= scholar_h($scholarship['amount'] ?? '') ?>"></label>
        <label class="uusf-label">Slots<input class="uusf-input mt-2" type="number" min="1" name="slots_available" value="<?= scholar_h($scholarship['slots_available'] ?? '10') ?>"></label>
        <input type="hidden" name="application_type" value="<?= scholar_h($current_application_type) ?>">
        <input type="hidden" name="application_email" value="<?= scholar_h($current_application_email) ?>">
        <label class="uusf-label lg:col-span-2">Scholarship website<input class="uusf-input mt-2" name="application_link" value="<?= scholar_h($scholarship['application_link'] ?? '') ?>" placeholder="Optional link with more details about this scholarship"></label>
        <?php if ($current_application_type !== 'internal'): ?>
            <p class="uusf-alert border-amber-200 bg-amber-50 text-amber-800 lg:col-span-2">This existing scholarship uses an outside-platform application method. New scholarships are handled through the platform application flow.</p>
        <?php endif; ?>
        <label class="uusf-label">Start date<input class="uusf-input mt-2" type="date" name="start_date" value="<?= scholar_h($scholarship['start_date'] ?? date('Y-m-d')) ?>"></label>
        <label class="uusf-label">Deadline<input class="uusf-input mt-2" type="date" name="deadline" value="<?= scholar_h($scholarship['deadline'] ?? date('Y-m-d', strtotime('+30 days'))) ?>" required></label>
        <label class="uusf-label">Minimum GPA/GWA<input class="uusf-input mt-2" type="number" step="0.01" min="1" max="5" name="minimum_gpa" value="<?= scholar_h($scholarship['minimum_gpa'] ?? '2.00') ?>"></label>
        <label class="uusf-label">Maximum family income<input class="uusf-input mt-2" type="number" step="0.01" name="maximum_family_income" value="<?= scholar_h($scholarship['maximum_family_income'] ?? '') ?>"></label>
        <label class="uusf-label">Required gender<select class="uusf-input mt-2" name="required_gender"><?php foreach (['any', 'male', 'female'] as $gender): ?><option value="<?= $gender ?>"<?= scholar_selected($scholarship['required_gender'] ?? 'any', $gender) ?>><?= scholar_h(ucfirst($gender)) ?></option><?php endforeach; ?></select></label>
        <div class="grid gap-4 sm:grid-cols-2"><label class="uusf-label">Minimum age<input class="uusf-input mt-2" type="number" name="minimum_age" value="<?= scholar_h($scholarship['minimum_age'] ?? '') ?>"></label><label class="uusf-label">Maximum age<input class="uusf-input mt-2" type="number" name="maximum_age" value="<?= scholar_h($scholarship['maximum_age'] ?? '') ?>"></label></div>
        <section class="uusf-card grid gap-4 p-4 lg:col-span-2 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <h2 class="text-sm font-black text-zinc-950">Location guidance</h2>
                <p class="mt-1 text-sm font-semibold text-zinc-500">Location is reviewed by the provider and does not block automatic matching. Leave blank if students from any area may apply.</p>
            </div>
            <label class="uusf-label">Region<input class="uusf-input mt-2" name="region" value="<?= scholar_h($selected_location['region'] ?? '') ?>" placeholder="Example: NCR"></label>
            <label class="uusf-label">Province<input class="uusf-input mt-2" name="province" value="<?= scholar_h($selected_location['province'] ?? '') ?>" placeholder="Optional province"></label>
            <label class="uusf-label sm:col-span-2">City<input class="uusf-input mt-2" name="city" value="<?= scholar_h($selected_location['city'] ?? '') ?>" placeholder="Optional city"></label>
        </section>
        <section class="lg:col-span-2 grid gap-3 sm:grid-cols-3">
            <label class="uusf-check-card"><input type="checkbox" name="requires_pwd"<?= scholar_check_bool($scholarship['requires_pwd'] ?? 0) ?>> Requires PWD</label>
            <label class="uusf-check-card"><input type="checkbox" name="requires_indigenous"<?= scholar_check_bool($scholarship['requires_indigenous'] ?? 0) ?>> Requires indigenous</label>
            <label class="uusf-check-card"><input type="checkbox" name="requires_solo_parent_child"<?= scholar_check_bool($scholarship['requires_solo_parent_child'] ?? 0) ?>> Solo parent household</label>
        </section>
        <label class="uusf-label lg:col-span-2">Other eligibility notes<textarea class="uusf-input mt-2" name="other_eligibility_notes" rows="3"><?= scholar_h($scholarship['other_eligibility_notes'] ?? '') ?></textarea></label>
        <section class="lg:col-span-2"><h2 class="text-sm font-black text-zinc-950">Categories</h2><div class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-4"><?php foreach ($categories as $category): ?><label class="uusf-check-card"><input type="checkbox" name="category_ids[]" value="<?= (int) $category['category_id'] ?>"<?= scholar_checked($category['category_id'], $selected_categories ?? []) ?>> <?= scholar_h($category['category_name']) ?></label><?php endforeach; ?></div></section>
        <section class="lg:col-span-2"><h2 class="text-sm font-black text-zinc-950">Education levels</h2><div class="mt-2 grid gap-2 sm:grid-cols-3"><?php foreach ($education_levels as $level): ?><label class="uusf-check-card"><input type="checkbox" name="education_level_ids[]" value="<?= (int) $level['education_level_id'] ?>"<?= scholar_checked($level['education_level_id'], $selected_levels ?? []) ?>> <?= scholar_h($level['level_name']) ?></label><?php endforeach; ?></div></section>
        <section class="lg:col-span-2"><h2 class="text-sm font-black text-zinc-950">Course eligibility</h2><div class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-4"><?php foreach ($courses as $course): ?><label class="uusf-check-card"><input type="checkbox" name="course_ids[]" value="<?= (int) $course['course_id'] ?>"<?= scholar_checked($course['course_id'], $selected_courses ?? []) ?>> <?= scholar_h($course['course_code']) ?></label><?php endforeach; ?></div></section>
        <section class="lg:col-span-2"><h2 class="text-sm font-black text-zinc-950">Required documents</h2><div class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-3"><?php foreach ($documents as $document): ?><label class="uusf-check-card"><input type="checkbox" name="document_type_ids[]" value="<?= (int) $document['document_type_id'] ?>"<?= scholar_checked($document['document_type_id'], $selected_documents ?? []) ?>> <?= scholar_h($document['document_name']) ?></label><?php endforeach; ?></div></section>
        <div class="lg:col-span-2"><button class="uusf-btn uusf-btn-primary px-5 py-3" type="submit"><?= $is_admin_form ? 'Save scholarship' : 'Submit for approval' ?></button></div>
    </form>

