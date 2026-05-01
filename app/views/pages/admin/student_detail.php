<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');

$document_statuses = [
    'pending' => 'Pending',
    'verified' => 'Verified',
    'rejected' => 'Rejected',
];
?>

    <?php scholar_header('Student Detail', $student['email'], '<a class="uusf-btn uusf-btn-outline" href="' . scholar_url('admin/students') . '">Back to students</a>'); ?>

    <div class="grid gap-6 lg:grid-cols-[1fr_0.9fr]">
        <section class="uusf-card p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-xl font-black text-zinc-950"><?= scholar_h(trim($student['first_name'] . ' ' . $student['last_name'])) ?></h2>
                    <p class="text-sm text-zinc-500"><?= scholar_h($student['student_number'] ?: 'No student number') ?></p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <?= scholar_status_badge($student['profile_completed'] ? 'active' : 'pending') ?>
                    <?= scholar_status_badge($student['verification_status']) ?>
                </div>
            </div>

            <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="font-black text-zinc-500">Email</dt><dd class="mt-1 text-zinc-800"><?= scholar_h($student['email']) ?></dd></div>
                <div><dt class="font-black text-zinc-500">Phone</dt><dd class="mt-1 text-zinc-800"><?= scholar_h($student['phone_number'] ?: '-') ?></dd></div>
                <div><dt class="font-black text-zinc-500">School</dt><dd class="mt-1 text-zinc-800"><?= scholar_h($student['school_name'] ?: '-') ?></dd></div>
                <div><dt class="font-black text-zinc-500">School email</dt><dd class="mt-1 text-zinc-800"><?= scholar_h($student['school_email'] ?: '-') ?></dd></div>
                <div><dt class="font-black text-zinc-500">Education level</dt><dd class="mt-1 text-zinc-800"><?= scholar_h($student['level_name'] ?: '-') ?></dd></div>
                <div><dt class="font-black text-zinc-500">Course</dt><dd class="mt-1 text-zinc-800"><?= scholar_h(trim(($student['course_code'] ?: '') . ' ' . ($student['course_name'] ?: '')) ?: '-') ?></dd></div>
                <div><dt class="font-black text-zinc-500">Year level</dt><dd class="mt-1 text-zinc-800"><?= scholar_h($student['year_level'] ?: '-') ?></dd></div>
                <div><dt class="font-black text-zinc-500">GPA/GWA</dt><dd class="mt-1 text-zinc-800"><?= scholar_h($student['gpa'] ?: '-') ?></dd></div>
                <div><dt class="font-black text-zinc-500">Family income</dt><dd class="mt-1 text-zinc-800"><?= scholar_h(scholar_money($student['family_income'])) ?></dd></div>
                <div><dt class="font-black text-zinc-500">Location</dt><dd class="mt-1 text-zinc-800"><?= scholar_h(trim(($student['city'] ?: '') . ' ' . ($student['province'] ?: '') . ' ' . ($student['region'] ?: '')) ?: '-') ?></dd></div>
            </dl>
        </section>

        <aside class="uusf-card p-6">
            <h2 class="text-lg font-black text-zinc-950">Applications</h2>
            <?php if (empty($applications)): ?>
                <div class="mt-4"><?php scholar_empty('No applications submitted yet.'); ?></div>
            <?php else: ?>
                <div class="mt-4 space-y-3">
                    <?php foreach ($applications as $application): ?>
                        <article class="rounded-md border border-zinc-200 p-3 text-sm">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <p class="font-black text-zinc-950"><?= scholar_h($application['title']) ?></p>
                                    <p class="text-zinc-500"><?= scholar_h($application['application_code']) ?></p>
                                </div>
                                <?= scholar_status_badge($application['status']) ?>
                            </div>
                            <a class="mt-3 inline-flex font-bold text-teal-700" href="<?= scholar_url('admin/application/' . (int) $application['application_id']) ?>">Review application</a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </aside>
    </div>

    <form method="post" class="mt-6 uusf-card p-6">
        <?= $csrf_field ?>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-black text-zinc-950">Reusable Documents</h2>
                <p class="mt-1 text-sm text-zinc-600">Verify student-owned documents that can be reused across applications.</p>
            </div>
            <?php if (!empty($documents)): ?>
                <button class="uusf-btn uusf-btn-primary px-5 py-3" type="submit">Save verification</button>
            <?php endif; ?>
        </div>

        <?php if (empty($documents)): ?>
            <div class="mt-4"><?php scholar_empty('This student has not uploaded reusable documents yet.'); ?></div>
        <?php else: ?>
            <div class="mt-4 grid gap-3">
                <?php foreach ($documents as $document): ?>
                    <?php $document_id = (int) $document['student_document_id']; ?>
                    <article class="rounded-md border border-zinc-200 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h3 class="font-black text-zinc-950"><?= scholar_h($document['type_name']) ?></h3>
                                <p class="text-sm text-zinc-500"><?= scholar_h($document['original_name']) ?> &middot; <?= scholar_h(scholar_file_size($document['file_size'])) ?></p>
                                <a class="mt-2 inline-flex text-sm font-bold text-teal-700" target="_blank" href="<?= scholar_asset($document['file_path']) ?>">Preview/download</a>
                            </div>
                            <?= scholar_status_badge($document['verification_status']) ?>
                        </div>
                        <div class="mt-4 grid gap-3 md:grid-cols-[14rem_minmax(0,1fr)]">
                            <label class="block text-xs font-black uppercase text-zinc-500">
                                Verification
                                <select class="mt-2 h-11 w-full rounded-md border border-zinc-300 bg-white px-3 text-sm font-semibold text-zinc-800" name="document_verification_status[<?= $document_id ?>]">
                                    <?php foreach ($document_statuses as $value => $label): ?>
                                        <option value="<?= scholar_h($value) ?>"<?= scholar_selected($document['verification_status'], $value) ?>><?= scholar_h($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label class="block text-xs font-black uppercase text-zinc-500">
                                Remarks
                                <input class="mt-2 h-11 w-full rounded-md border border-zinc-300 px-3 text-sm text-zinc-800" name="document_remarks[<?= $document_id ?>]" value="<?= scholar_h($document['remarks'] ?? '') ?>" placeholder="Optional note for the student">
                            </label>
                        </div>
                        <?php if (!empty($document['verified_by_email']) || !empty($document['verified_at'])): ?>
                            <p class="mt-3 text-xs font-semibold text-zinc-500">Last checked by <?= scholar_h($document['verified_by_email'] ?: 'admin') ?> on <?= scholar_h(scholar_date($document['verified_at'])) ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </form>
