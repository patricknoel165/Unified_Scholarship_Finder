<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');

$document_statuses = [
    'pending' => 'Pending',
    'accepted' => 'Accepted',
    'rejected' => 'Rejected',
];
$document_summary = $document_summary ?? ['total' => count($documents ?? []), 'pending' => 0, 'accepted' => 0, 'rejected' => 0];
?>

    <?php scholar_header('Review Application', $application['application_code']); ?>
    <div class="grid gap-6 lg:grid-cols-[1fr_0.9fr]">
        <section class="uusf-card p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-xl font-black text-zinc-950"><?= scholar_h($application['first_name'] . ' ' . $application['last_name']) ?></h2>
                    <p class="text-sm text-zinc-500"><?= scholar_h($application['student_number'] . ' - ' . $application['course_code']) ?></p>
                </div>
                <?= scholar_status_badge($application['status']) ?>
            </div>

            <div class="mt-6 grid gap-3 text-sm text-zinc-700 sm:grid-cols-2">
                <p><strong>Scholarship:</strong> <?= scholar_h($application['title']) ?></p>
                <p><strong>Provider:</strong> <?= scholar_h($application['provider_name']) ?></p>
                <p><strong>GPA/GWA:</strong> <?= scholar_h($application['gpa']) ?></p>
                <p><strong>Family income:</strong> <?= scholar_h(scholar_money($application['family_income'])) ?></p>
                <p><strong>Year level:</strong> <?= scholar_h($application['year_level']) ?></p>
                <p><strong>Verification:</strong> <?= scholar_h($application['verification_status']) ?></p>
            </div>

            <section class="mt-6 rounded-md border border-zinc-200 bg-zinc-50 p-4">
                <h3 class="text-sm font-black uppercase text-zinc-500">Location review</h3>
                <div class="mt-3 grid gap-3 text-sm text-zinc-700 sm:grid-cols-2">
                    <p><strong>Scholarship guidance:</strong> <?= scholar_h($location_label ?? 'Open to all locations') ?></p>
                    <p><strong>Student area:</strong> <?= scholar_h(trim(implode(', ', array_filter([$application['city'] ?? '', $application['province'] ?? '', $application['region'] ?? ''])))) ?: 'Not provided' ?></p>
                    <p><strong>Postal code:</strong> <?= scholar_h($application['postal_code'] ?: 'Not provided') ?></p>
                    <p class="sm:col-span-2"><strong>Address:</strong> <?= scholar_h($application['address_line'] ?: 'Not provided') ?></p>
                </div>
            </section>

            <h3 class="mt-6 text-lg font-black text-zinc-950">Eligibility comparison</h3>
            <div class="mt-3"><?= scholar_match_badge($match) ?></div>
            <div class="mt-4 space-y-2 text-sm">
                <?php foreach (($match['passed'] ?? []) as $message): ?><p class="text-emerald-700">Passed: <?= scholar_h($message) ?></p><?php endforeach; ?>
                <?php foreach (($match['missing'] ?? []) as $message): ?><p class="text-amber-700">Missing: <?= scholar_h($message) ?></p><?php endforeach; ?>
                <?php foreach (($match['failed'] ?? []) as $message): ?><p class="text-rose-700">Failed: <?= scholar_h($message) ?></p><?php endforeach; ?>
            </div>

            <form method="post" class="mt-6">
                <?= $csrf_field ?>
                <input type="hidden" name="review_action" value="document_review">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="text-lg font-black text-zinc-950">Submitted documents</h3>
                    <div class="flex flex-wrap gap-2 text-xs font-bold">
                        <span class="rounded-md bg-amber-50 px-2 py-1 text-amber-700 ring-1 ring-amber-200"><?= (int) $document_summary['pending'] ?> pending</span>
                        <span class="rounded-md bg-emerald-50 px-2 py-1 text-emerald-700 ring-1 ring-emerald-200"><?= (int) $document_summary['accepted'] ?> accepted</span>
                        <span class="rounded-md bg-rose-50 px-2 py-1 text-rose-700 ring-1 ring-rose-200"><?= (int) $document_summary['rejected'] ?> rejected</span>
                    </div>
                </div>

                <?php if (empty($documents)): ?>
                    <div class="mt-3"><?php scholar_empty('No submitted documents for this application.'); ?></div>
                <?php else: ?>
                    <div class="mt-3 grid gap-3">
                        <?php foreach ($documents as $document): ?>
                            <?php $document_id = (int) $document['application_document_id']; ?>
                            <article class="rounded-md border border-zinc-200 p-4 text-sm">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <strong class="block text-zinc-950"><?= scholar_h($document['document_name']) ?></strong>
                                        <a class="mt-2 inline-flex font-bold text-teal-700" target="_blank" href="<?= scholar_asset($document['file_path']) ?>"><?= scholar_h($document['original_name']) ?></a>
                                    </div>
                                    <?= scholar_status_badge($document['status']) ?>
                                </div>
                                <div class="mt-4 grid gap-3 md:grid-cols-[14rem_minmax(0,1fr)]">
                                    <label class="block text-xs font-black uppercase text-zinc-500">
                                        Status
                                        <select class="mt-2 h-11 w-full rounded-md border border-zinc-300 bg-white px-3 text-sm font-semibold text-zinc-800" name="document_status[<?= $document_id ?>]">
                                            <?php foreach ($document_statuses as $value => $label): ?>
                                                <option value="<?= scholar_h($value) ?>"<?= scholar_selected($document['status'], $value) ?>><?= scholar_h($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </label>
                                    <label class="block text-xs font-black uppercase text-zinc-500">
                                        Remarks
                                        <input class="mt-2 h-11 w-full rounded-md border border-zinc-300 px-3 text-sm text-zinc-800" name="document_remarks[<?= $document_id ?>]" value="<?= scholar_h($document['remarks'] ?? '') ?>" placeholder="Optional note for this document">
                                    </label>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <button class="mt-4 uusf-btn uusf-btn-primary px-5 py-3" type="submit">Save document review</button>
                <?php endif; ?>
            </form>
        </section>

        <aside class="space-y-6">
            <form method="post" class="uusf-card p-6">
                <?= $csrf_field ?>
                <input type="hidden" name="review_action" value="application_decision">
                <h2 class="text-lg font-black text-zinc-950">Decision</h2>

                <?php if ((int) ($document_summary['rejected'] ?? 0) > 0): ?>
                    <div class="mt-4 rounded-md border border-rose-200 bg-rose-50 px-3 py-3 text-sm font-semibold text-rose-800">
                        <?= (int) $document_summary['rejected'] ?> submitted document<?= (int) $document_summary['rejected'] === 1 ? '' : 's' ?> rejected. Review the document notes before approving.
                    </div>
                <?php elseif ((int) ($document_summary['pending'] ?? 0) > 0): ?>
                    <div class="mt-4 rounded-md border border-amber-200 bg-amber-50 px-3 py-3 text-sm font-semibold text-amber-800">
                        <?= (int) $document_summary['pending'] ?> submitted document<?= (int) $document_summary['pending'] === 1 ? '' : 's' ?> still pending review.
                    </div>
                <?php endif; ?>

                <label class="mt-4 uusf-label">
                    Application status
                    <select class="mt-2 uusf-input" name="status">
                        <?php foreach (['submitted', 'under_review', 'shortlisted', 'approved', 'rejected'] as $stat): ?>
                            <option value="<?= $stat ?>"<?= scholar_selected($application['status'], $stat) ?>><?= scholar_h(ucwords(str_replace('_', ' ', $stat))) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="mt-4 uusf-label">
                    Remarks
                    <textarea class="mt-2 uusf-input" name="remarks" rows="5"><?= scholar_h($application['remarks']) ?></textarea>
                </label>
                <button class="mt-5 uusf-btn uusf-btn-primary px-5 py-3" type="submit">Save review</button>
            </form>

            <section class="uusf-card p-6">
                <h2 class="text-lg font-black text-zinc-950">Status history</h2>
                <div class="mt-4 space-y-4">
                    <?php foreach ($history as $event): ?>
                        <div class="border-l-2 border-teal-600 pl-4">
                            <p class="font-bold text-zinc-950"><?= scholar_h(ucwords(str_replace('_', ' ', $event['new_status']))) ?></p>
                            <p class="text-sm text-zinc-500"><?= scholar_h(scholar_date($event['created_at'])) ?> &middot; <?= scholar_h($event['email'] ?: 'System') ?></p>
                            <p class="text-sm text-zinc-600"><?= scholar_h($event['remarks']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </aside>
    </div>
