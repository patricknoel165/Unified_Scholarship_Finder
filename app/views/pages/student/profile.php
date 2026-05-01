<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php scholar_header('Student Profile', 'This information powers scholarship matching and eligibility checks.'); ?>
    <form method="post" class="grid gap-4 uusf-card p-6 sm:grid-cols-2">
        <?= $csrf_field ?>
        <div class="sm:col-span-2">
            <div class="h-3 overflow-hidden rounded-md bg-zinc-100"><div class="h-full bg-teal-700" style="width: <?= (int) $profile_completion ?>%"></div></div>
            <p class="mt-2 text-sm font-semibold text-zinc-600">Profile completion: <?= (int) $profile_completion ?>%</p>
        </div>
        <label class="uusf-label">First name<input class="mt-2 uusf-input" name="first_name" value="<?= scholar_h($profile['first_name'] ?? '') ?>" required></label>
        <label class="uusf-label">Middle name<input class="mt-2 uusf-input" name="middle_name" value="<?= scholar_h($profile['middle_name'] ?? '') ?>"></label>
        <label class="uusf-label">Last name<input class="mt-2 uusf-input" name="last_name" value="<?= scholar_h($profile['last_name'] ?? '') ?>" required></label>
        <label class="uusf-label">Student number<input class="mt-2 uusf-input" name="student_number" value="<?= scholar_h($profile['student_number'] ?? '') ?>" required></label>
        <label class="uusf-label">Phone number<input class="mt-2 uusf-input" name="phone_number" value="<?= scholar_h($profile['phone_number'] ?? '') ?>"></label>
        <label class="uusf-label">Birthdate<input class="mt-2 uusf-input" type="date" name="birthdate" value="<?= scholar_h($profile['birthdate'] ?? '') ?>"></label>
        <label class="uusf-label">Gender<select class="mt-2 uusf-input" name="gender"><?php foreach (['male', 'female', 'other', 'prefer_not_to_say'] as $gender): ?><option value="<?= $gender ?>"<?= scholar_selected($profile['gender'] ?? '', $gender) ?>><?= scholar_h(ucwords(str_replace('_', ' ', $gender))) ?></option><?php endforeach; ?></select></label>
        <label class="uusf-label">School<input class="mt-2 uusf-input" name="school_name" value="<?= scholar_h($profile['school_name'] ?? '') ?>" required></label>
        <label class="uusf-label">School email<input class="mt-2 uusf-input" type="email" name="school_email" value="<?= scholar_h($profile['school_email'] ?? '') ?>"></label>
        <label class="uusf-label">Education level<select class="mt-2 uusf-input" name="education_level_id"><?php foreach ($education_levels as $level): ?><option value="<?= (int) $level['education_level_id'] ?>"<?= scholar_selected($profile['education_level_id'] ?? '', $level['education_level_id']) ?>><?= scholar_h($level['level_name']) ?></option><?php endforeach; ?></select></label>
        <label class="uusf-label">Course<select class="mt-2 uusf-input" name="course_id"><?php foreach ($courses as $course): ?><option value="<?= (int) $course['course_id'] ?>"<?= scholar_selected($profile['course_id'] ?? '', $course['course_id']) ?>><?= scholar_h($course['course_code'] . ' - ' . $course['course_name']) ?></option><?php endforeach; ?></select></label>
        <label class="uusf-label">Year level<input class="mt-2 uusf-input" name="year_level" value="<?= scholar_h($profile['year_level'] ?? '') ?>" required></label>
        <label class="uusf-label">GPA/GWA<input class="mt-2 uusf-input" type="number" step="0.01" min="1" max="5" name="gpa" value="<?= scholar_h($profile['gpa'] ?? '') ?>" required></label>
        <label class="uusf-label">Income bracket<select class="mt-2 uusf-input" name="family_income_bracket_id"><?php foreach ($income_brackets as $bracket): ?><option value="<?= (int) $bracket['income_bracket_id'] ?>"<?= scholar_selected($profile['family_income_bracket_id'] ?? '', $bracket['income_bracket_id']) ?>><?= scholar_h($bracket['bracket_name']) ?></option><?php endforeach; ?></select></label>
        <label class="uusf-label">Annual family income<input class="mt-2 uusf-input" type="number" step="0.01" name="family_income" value="<?= scholar_h($profile['family_income'] ?? '') ?>" required></label>
        <label class="uusf-label">Region<input class="mt-2 uusf-input" name="region" value="<?= scholar_h($profile['region'] ?? '') ?>"></label>
        <label class="uusf-label">Province<input class="mt-2 uusf-input" name="province" value="<?= scholar_h($profile['province'] ?? '') ?>"></label>
        <label class="uusf-label">City<input class="mt-2 uusf-input" name="city" value="<?= scholar_h($profile['city'] ?? '') ?>"></label>
        <label class="uusf-label">Postal code<input class="mt-2 uusf-input" name="postal_code" value="<?= scholar_h($profile['postal_code'] ?? '') ?>"></label>
        <label class="uusf-label sm:col-span-2">Address line<textarea class="mt-2 uusf-input" name="address_line" rows="3"><?= scholar_h($profile['address_line'] ?? '') ?></textarea></label>
        <div class="sm:col-span-2 grid gap-2 sm:grid-cols-3">
            <label class="flex items-center gap-2 rounded-md border border-zinc-200 px-3 py-2 text-sm font-bold text-zinc-700"><input type="checkbox" name="is_pwd"<?= scholar_check_bool($profile['is_pwd'] ?? 0) ?>> PWD</label>
            <label class="flex items-center gap-2 rounded-md border border-zinc-200 px-3 py-2 text-sm font-bold text-zinc-700"><input type="checkbox" name="is_indigenous"<?= scholar_check_bool($profile['is_indigenous'] ?? 0) ?>> Indigenous group</label>
            <label class="flex items-center gap-2 rounded-md border border-zinc-200 px-3 py-2 text-sm font-bold text-zinc-700"><input type="checkbox" name="is_solo_parent_child"<?= scholar_check_bool($profile['is_solo_parent_child'] ?? 0) ?>> Solo parent household</label>
        </div>
        <div class="sm:col-span-2 flex items-center justify-between gap-3">
            <span><?= scholar_status_badge($profile['verification_status'] ?? 'not_submitted') ?></span>
            <button class="uusf-btn uusf-btn-primary px-5 py-3" type="submit">Save profile</button>
        </div>
    </form>

