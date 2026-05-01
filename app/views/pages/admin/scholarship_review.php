<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');

$provider_website = scholar_external_url($scholarship['website_url'] ?? '');
$scholarship_website = scholar_external_url($scholarship['application_link'] ?? '');
?>

    <?php scholar_header('Review Scholarship', 'Inspect the submitted scholarship before deciding.', '<a class="rounded-md border border-zinc-300 px-4 py-3 text-sm font-bold text-zinc-700" href="' . scholar_url('admin/scholarships') . '">Back to scholarships</a>'); ?>
    <div class="grid gap-6 lg:grid-cols-[1.2fr_0.8fr]">
        <section class="uusf-card p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-2xl font-black text-zinc-950"><?= scholar_h($scholarship['title']) ?></h2>
                    <p class="mt-1 text-sm text-zinc-500"><?= scholar_h($scholarship['provider_name']) ?></p>
                </div>
                <?= scholar_status_badge($scholarship['status']) ?>
            </div>

            <div class="mt-4 flex flex-wrap gap-2">
                <span class="rounded-md bg-teal-50 px-2 py-1 text-xs font-bold text-teal-800 ring-1 ring-teal-200"><?= scholar_h($scholarship['categories'] ?: 'General') ?></span>
                <span class="rounded-md bg-cyan-50 px-2 py-1 text-xs font-bold text-cyan-800 ring-1 ring-cyan-200"><?= scholar_h(ucwords(str_replace('_', ' ', $scholarship['application_type'] ?: 'internal'))) ?></span>
            </div>

            <?php if (!empty($scholarship['admin_remarks'])): ?>
                <section class="mt-5 rounded-lg border border-rose-200 bg-rose-50 p-4">
                    <h3 class="text-sm font-black text-rose-900">Current Rejection Remarks</h3>
                    <p class="mt-2 text-sm text-rose-800"><?= nl2br(scholar_h($scholarship['admin_remarks'])) ?></p>
                </section>
            <?php endif; ?>

            <h3 class="mt-6 text-lg font-black text-zinc-950">Description</h3>
            <p class="mt-2 text-zinc-700"><?= nl2br(scholar_h($scholarship['description'])) ?></p>

            <h3 class="mt-6 text-lg font-black text-zinc-950">Benefits</h3>
            <p class="mt-2 text-zinc-700"><?= nl2br(scholar_h($scholarship['benefits'])) ?></p>

            <div class="mt-6 grid gap-3 text-sm text-zinc-600 sm:grid-cols-2">
                <p><strong>Coverage:</strong> <?= scholar_h($scholarship['coverage'] ?: 'Not specified') ?></p>
                <p><strong>Amount:</strong> <?= $scholarship['amount'] === null ? 'Varies' : scholar_h(scholar_money($scholarship['amount'])) ?></p>
                <p><strong>Start date:</strong> <?= scholar_h(scholar_date($scholarship['start_date'])) ?></p>
                <p><strong>Deadline:</strong> <?= scholar_h(scholar_date($scholarship['deadline'])) ?></p>
                <p><strong>Slots:</strong> <?= scholar_h($scholarship['slots_available'] ?: 'Not limited') ?></p>
                <p><strong>Applications:</strong> <?= (int) $scholarship['application_count'] ?></p>
                <p><strong>Approved applicants:</strong> <?= (int) $scholarship['approved_count'] ?></p>
                <p><strong>Saved:</strong> <?= (int) $scholarship['saved_count'] ?></p>
                <p><strong>Views:</strong> <?= (int) $scholarship['view_count'] ?></p>
                <p><strong>Application email:</strong> <?= scholar_h($scholarship['application_email'] ?: 'Not provided') ?></p>
                <p><strong>Application link:</strong> <?= $scholarship['application_link'] ? scholar_h($scholarship['application_link']) : 'Not provided' ?></p>
                <p><strong>Location guidance:</strong> <?= scholar_h($location_label ?? 'Open to all locations') ?></p>
            </div>

            <h3 class="mt-6 text-lg font-black text-zinc-950">Eligibility</h3>
            <div class="mt-3 grid gap-3 text-sm text-zinc-600 sm:grid-cols-2">
                <p><strong>Education levels:</strong> <?= scholar_h($scholarship['education_levels'] ?: 'All levels') ?></p>
                <p><strong>Courses:</strong> <?= scholar_h($scholarship['courses'] ?: 'All courses') ?></p>
                <p><strong>Minimum GPA/GWA:</strong> <?= scholar_h($scholarship['minimum_gpa'] ?: 'None') ?></p>
                <p><strong>Income limit:</strong> <?= $scholarship['maximum_family_income'] === null ? 'None' : scholar_h(scholar_money($scholarship['maximum_family_income'])) ?></p>
                <p><strong>Required gender:</strong> <?= scholar_h(ucfirst($scholarship['required_gender'] ?: 'any')) ?></p>
                <p><strong>Age range:</strong> <?= scholar_h(($scholarship['minimum_age'] ?: 'Any') . ' to ' . ($scholarship['maximum_age'] ?: 'Any')) ?></p>
            </div>
            <div class="mt-3 flex flex-wrap gap-2 text-xs font-bold">
                <span class="rounded-md border border-zinc-300 px-2 py-1 text-zinc-700"><?= !empty($scholarship['requires_pwd']) ? 'Requires PWD' : 'PWD not required' ?></span>
                <span class="rounded-md border border-zinc-300 px-2 py-1 text-zinc-700"><?= !empty($scholarship['requires_indigenous']) ? 'Requires indigenous status' : 'Indigenous status not required' ?></span>
                <span class="rounded-md border border-zinc-300 px-2 py-1 text-zinc-700"><?= !empty($scholarship['requires_solo_parent_child']) ? 'Solo parent household required' : 'Solo parent household not required' ?></span>
            </div>
            <?php if (!empty($scholarship['other_eligibility_notes'])): ?>
                <p class="mt-3 text-sm text-zinc-600"><strong>Other eligibility notes:</strong> <?= nl2br(scholar_h($scholarship['other_eligibility_notes'])) ?></p>
            <?php endif; ?>

            <h3 class="mt-6 text-lg font-black text-zinc-950">Categories</h3>
            <div class="mt-3 flex flex-wrap gap-2"><?php if (!empty($categories)): ?><?php foreach ($categories as $category): ?><span class="uusf-btn uusf-btn-outline"><?= scholar_h($category['category_name']) ?></span><?php endforeach; ?><?php else: ?><p class="text-sm text-zinc-500">No categories assigned.</p><?php endif; ?></div>

            <h3 class="mt-6 text-lg font-black text-zinc-950">Education Levels</h3>
            <div class="mt-3 flex flex-wrap gap-2"><?php if (!empty($education_levels)): ?><?php foreach ($education_levels as $level): ?><span class="uusf-btn uusf-btn-outline"><?= scholar_h($level['level_name']) ?></span><?php endforeach; ?><?php else: ?><p class="text-sm text-zinc-500">No education levels assigned.</p><?php endif; ?></div>

            <h3 class="mt-6 text-lg font-black text-zinc-950">Course Eligibility</h3>
            <div class="mt-3 flex flex-wrap gap-2"><?php if (!empty($courses)): ?><?php foreach ($courses as $course): ?><span class="uusf-btn uusf-btn-outline"><?= scholar_h($course['course_code']) ?></span><?php endforeach; ?><?php else: ?><p class="text-sm text-zinc-500">No course restrictions.</p><?php endif; ?></div>

            <h3 class="mt-6 text-lg font-black text-zinc-950">Required Documents</h3>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <?php if (!empty($documents)): ?>
                    <?php foreach ($documents as $document): ?>
                        <div class="rounded-md border border-zinc-200 p-3 text-sm">
                            <p class="font-bold text-zinc-950"><?= scholar_h($document['document_name']) ?></p>
                            <p class="mt-1 text-zinc-500"><?= scholar_h($document['notes'] ?: $document['description']) ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-sm text-zinc-500">No documents configured.</p>
                <?php endif; ?>
            </div>
        </section>

        <aside class="space-y-6">
            <section class="uusf-card p-6">
                <h3 class="text-lg font-black text-zinc-950">Provider</h3>
                <p class="mt-3 font-bold text-zinc-900"><?= scholar_h($scholarship['provider_name']) ?></p>
                <p class="text-sm text-zinc-600"><?= scholar_h($scholarship['provider_type']) ?></p>
                <p class="mt-3 text-sm text-zinc-600"><strong>Contact person:</strong> <?= scholar_h($scholarship['contact_person'] ?: 'Not provided') ?></p>
                <p class="mt-2 text-sm text-zinc-600"><strong>Email:</strong> <?= scholar_h($scholarship['provider_email'] ?: 'Not provided') ?></p>
                <p class="mt-2 text-sm text-zinc-600"><strong>Address:</strong> <?= scholar_h($scholarship['provider_address'] ?: 'Not provided') ?></p>
                <?php if ($provider_website !== ''): ?>
                    <a class="mt-3 inline-flex text-sm font-bold text-teal-700" href="<?= scholar_h($provider_website) ?>" target="_blank" rel="noopener noreferrer">Provider website</a>
                <?php endif; ?>
            </section>

            <?php if ($scholarship_website !== ''): ?>
                <section class="uusf-card p-6">
                    <h3 class="text-lg font-black text-zinc-950">Scholarship website</h3>
                    <p class="mt-2 text-sm text-zinc-600">Additional details supplied for this scholarship.</p>
                    <a class="mt-3 inline-flex rounded-md border border-zinc-300 px-4 py-2 text-sm font-bold text-zinc-700" href="<?= scholar_h($scholarship_website) ?>" target="_blank" rel="noopener noreferrer">Open scholarship website</a>
                </section>
            <?php endif; ?>

            <form method="post" class="uusf-card p-6">
                <?= $csrf_field ?>
                <h3 class="text-lg font-black text-zinc-950">Moderation</h3>
                <p class="mt-2 text-sm text-zinc-600">Approve, reject, close, or archive from this review screen.</p>
                <label class="mt-4 uusf-label">Remarks<textarea class="mt-2 uusf-input" name="admin_remarks" rows="5"><?= scholar_h($scholarship['admin_remarks'] ?? '') ?></textarea></label>
                <div class="mt-5 flex flex-wrap gap-2">
                    <?php foreach ($available_actions as $action => $config): ?>
                        <button class="rounded-md border px-4 py-2 text-sm font-bold <?= $config['disabled'] ? 'cursor-not-allowed border-zinc-200 bg-zinc-100 text-zinc-400' : 'border-zinc-300 text-zinc-700' ?>" name="action" type="submit" value="<?= scholar_h($action) ?>"<?= $config['disabled'] ? ' disabled' : '' ?>><?= scholar_h($config['label']) ?></button>
                    <?php endforeach; ?>
                </div>
            </form>
        </aside>
    </div>
