<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php $is_provider_register = $screen === 'provider_register'; ?>
    <section class="mx-auto max-w-5xl uusf-card p-6 sm:p-10">
        <p class="text-sm font-black uppercase text-teal-700"><?= $is_provider_register ? 'Provider registration' : 'Student registration' ?></p>
        <h1 class="mt-2 text-3xl font-black text-zinc-950"><?= $is_provider_register ? 'Submit provider account for approval' : 'Create your student profile' ?></h1>
        <form method="post" class="mt-8 grid gap-4 sm:grid-cols-2">
            <?= $csrf_field ?>
            <?php if ($is_provider_register): ?>
                <label class="uusf-label">Organization name
                    <input class="mt-2 uusf-input" name="provider_name" required>
                </label>
                <label class="uusf-label">Provider type
                    <select class="mt-2 uusf-input" name="provider_type">
                        <?php foreach (['government', 'private', 'school', 'ngo', 'foundation', 'other'] as $type): ?><option value="<?= $type ?>"><?= scholar_h(ucfirst($type)) ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label class="uusf-label">Contact person
                    <input class="mt-2 uusf-input" name="contact_person" required>
                </label>
                <label class="uusf-label">Email
                    <input class="mt-2 uusf-input" type="email" name="email" required>
                </label>
                <label class="uusf-label">Phone number
                    <input class="mt-2 uusf-input" name="phone_number">
                </label>
                <label class="uusf-label">Website
                    <input class="mt-2 uusf-input" name="website_url">
                </label>
                <label class="uusf-label sm:col-span-2">Address
                    <input class="mt-2 uusf-input" name="address">
                </label>
                <label class="uusf-label sm:col-span-2">Organization description
                    <textarea class="mt-2 uusf-input" name="description" rows="3"></textarea>
                </label>
            <?php else: ?>
                <label class="uusf-label">First name
                    <input class="mt-2 uusf-input" name="first_name" required>
                </label>
                <label class="uusf-label">Middle name
                    <input class="mt-2 uusf-input" name="middle_name">
                </label>
                <label class="uusf-label">Last name
                    <input class="mt-2 uusf-input" name="last_name" required>
                </label>
                <label class="uusf-label">Email
                    <input class="mt-2 uusf-input" type="email" name="email" required>
                </label>
                <label class="uusf-label">Student number
                    <input class="mt-2 uusf-input" name="student_number" required>
                </label>
                <label class="uusf-label">Phone number
                    <input class="mt-2 uusf-input" name="phone_number">
                </label>
                <label class="uusf-label">School
                    <input class="mt-2 uusf-input" name="school_name" value="Unified University" required>
                </label>
                <label class="uusf-label">Education level
                    <select class="mt-2 uusf-input" name="education_level_id"><?php foreach ($education_levels as $level): ?><option value="<?= (int) $level['education_level_id'] ?>"><?= scholar_h($level['level_name']) ?></option><?php endforeach; ?></select>
                </label>
                <label class="uusf-label">Course
                    <select class="mt-2 uusf-input" name="course_id"><?php foreach ($courses as $course): ?><option value="<?= (int) $course['course_id'] ?>"><?= scholar_h($course['course_code'] . ' - ' . $course['course_name']) ?></option><?php endforeach; ?></select>
                </label>
                <label class="uusf-label">Year level
                    <input class="mt-2 uusf-input" name="year_level" value="2nd Year" required>
                </label>
                <label class="uusf-label">GPA/GWA
                    <input class="mt-2 uusf-input" type="number" step="0.01" min="1" max="5" name="gpa" value="1.75" required>
                </label>
                <label class="uusf-label">Family income bracket
                    <select class="mt-2 uusf-input" name="family_income_bracket_id"><?php foreach ($income_brackets as $bracket): ?><option value="<?= (int) $bracket['income_bracket_id'] ?>"><?= scholar_h($bracket['bracket_name']) ?></option><?php endforeach; ?></select>
                </label>
                <label class="uusf-label">Annual family income
                    <input class="mt-2 uusf-input" type="number" step="0.01" name="family_income" value="180000" required>
                </label>
                <label class="flex items-center gap-2 text-sm font-semibold text-zinc-600 sm:col-span-2">
                    <input type="checkbox" required> I agree to use my profile for scholarship matching.
                </label>
            <?php endif; ?>
            <label class="uusf-label">Password
                <input class="mt-2 uusf-input" type="password" name="password" required>
            </label>
            <label class="uusf-label">Confirm password
                <input class="mt-2 uusf-input" type="password" name="password_confirmation" required>
            </label>
            <div class="sm:col-span-2">
                <button class="w-full uusf-btn uusf-btn-primary" type="submit"><?= $is_provider_register ? 'Submit registration' : 'Create account' ?></button>
            </div>
        </form>
    </section>
