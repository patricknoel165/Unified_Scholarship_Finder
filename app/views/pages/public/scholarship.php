<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php scholar_header($scholarship['title'], $scholarship['provider_name']); ?>
    <?php
        $provider_website = scholar_external_url($scholarship['website_url'] ?? '');
        $scholarship_website = scholar_external_url($scholarship['application_link'] ?? '');
        $application_type = $scholarship['application_type'] ?: 'internal';
    ?>
    <div class="grid gap-6 lg:grid-cols-[1.2fr_0.8fr]">
        <section class="uusf-card p-6">
            <div class="flex flex-wrap gap-2">
                <?= scholar_status_badge($scholarship['status']) ?>
                <span class="rounded-md bg-teal-50 px-2 py-1 text-xs font-bold text-teal-800 ring-1 ring-teal-200"><?= scholar_h($scholarship['categories'] ?: 'General') ?></span>
                <span class="rounded-md bg-cyan-50 px-2 py-1 text-xs font-bold text-cyan-800 ring-1 ring-cyan-200"><?= scholar_h(ucwords(str_replace('_', ' ', $application_type))) ?></span>
            </div>
            <p class="mt-5 text-zinc-700"><?= nl2br(scholar_h($scholarship['description'])) ?></p>
            <h2 class="mt-6 text-lg font-black text-zinc-950">Benefits</h2>
            <p class="mt-2 text-zinc-700"><?= nl2br(scholar_h($scholarship['benefits'])) ?></p>
            <div class="mt-6 grid gap-3 text-sm text-zinc-600 sm:grid-cols-2">
                <p><strong>Coverage:</strong> <?= scholar_h($scholarship['coverage'] ?: 'Not specified') ?></p>
                <p><strong>Amount:</strong> <?= $scholarship['amount'] === null ? 'Varies' : scholar_h(scholar_money($scholarship['amount'])) ?></p>
                <p><strong>Education level:</strong> <?= scholar_h($scholarship['education_levels'] ?: 'All levels') ?></p>
                <p><strong>Courses:</strong> <?= scholar_h($scholarship['courses'] ?: 'All courses') ?></p>
                <p><strong>Minimum GPA/GWA:</strong> <?= scholar_h($scholarship['minimum_gpa'] ?: 'None') ?></p>
                <p><strong>Income limit:</strong> <?= $scholarship['maximum_family_income'] === null ? 'None' : scholar_h(scholar_money($scholarship['maximum_family_income'])) ?></p>
                <p><strong>Location guidance:</strong> <?= scholar_h($location_label ?? 'Open to all locations') ?></p>
                <p><strong>Start date:</strong> <?= scholar_h(scholar_date($scholarship['start_date'])) ?></p>
                <p><strong>Deadline:</strong> <?= scholar_h(scholar_date($scholarship['deadline'])) ?></p>
            </div>
            <h2 class="mt-6 text-lg font-black text-zinc-950">Required documents</h2>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <?php foreach (($documents ?? []) as $document): ?>
                    <div class="rounded-md border border-zinc-200 p-3 text-sm">
                        <p class="font-bold text-zinc-950"><?= scholar_h($document['document_name']) ?></p>
                        <p class="text-zinc-500"><?= scholar_h($document['notes'] ?: $document['description']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <aside class="space-y-6">
            <section class="uusf-card p-6">
                <h2 class="text-lg font-black text-zinc-950">Provider</h2>
                <p class="mt-2 font-bold text-zinc-800"><?= scholar_h($scholarship['provider_name']) ?></p>
                <p class="text-sm text-zinc-600"><?= scholar_h($scholarship['provider_type']) ?></p>
                <p class="mt-3 text-sm text-zinc-600"><?= scholar_h($scholarship['provider_email'] ?: 'No email listed') ?></p>
                <?php if ($provider_website !== ''): ?>
                    <a class="mt-2 inline-flex text-sm font-bold text-teal-700" href="<?= scholar_h($provider_website) ?>" target="_blank" rel="noopener noreferrer">Provider website</a>
                <?php endif; ?>
            </section>
            <?php if ($scholarship_website !== ''): ?>
                <section class="uusf-card p-6">
                    <h2 class="text-lg font-black text-zinc-950">Scholarship website</h2>
                    <p class="mt-2 text-sm text-zinc-600">Additional details from the scholarship provider.</p>
                    <a class="mt-3 inline-flex rounded-md border border-zinc-300 px-4 py-2 text-sm font-bold text-zinc-700" href="<?= scholar_h($scholarship_website) ?>" target="_blank" rel="noopener noreferrer">Open scholarship website</a>
                </section>
            <?php endif; ?>
            <section class="uusf-card p-6">
                <h2 class="text-lg font-black text-zinc-950">Eligibility check</h2>
                <div class="mt-3"><?= scholar_match_badge($match ?? []) ?></div>
                <div class="mt-4 space-y-2 text-sm">
                    <?php foreach (($match['passed'] ?? []) as $message): ?><p class="text-emerald-700">Passed: <?= scholar_h($message) ?></p><?php endforeach; ?>
                    <?php foreach (($match['missing'] ?? []) as $message): ?><p class="text-amber-700">Missing: <?= scholar_h($message) ?></p><?php endforeach; ?>
                    <?php foreach (($match['failed'] ?? []) as $message): ?><p class="text-rose-700">Failed: <?= scholar_h($message) ?></p><?php endforeach; ?>
                </div>
            </section>
            <?php if ($screen === 'student_scholarship'): ?>
                <div class="flex flex-wrap gap-2">
                    <?php scholar_save_form($csrf_field, $scholarship, $saved ?? false, 'student/scholarship/' . $scholarship['scholarship_id']); ?>
                    <?php if (!empty($application)): ?>
                        <a class="rounded-md bg-zinc-950 px-4 py-2 text-sm font-bold text-white" href="<?= scholar_url('student/application/' . $application['application_id']) ?>">View application</a>
                    <?php elseif (($match['eligible'] ?? false) && $application_type === 'internal'): ?>
                        <a class="rounded-md bg-zinc-950 px-4 py-2 text-sm font-bold text-white" href="<?= scholar_url('student/apply/' . $scholarship['scholarship_id']) ?>">Apply now</a>
                    <?php elseif ($application_type !== 'internal'): ?>
                        <p class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800">Applications for this scholarship are handled outside the platform. Use the scholarship website or provider contact details for instructions.</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <?php if ($application_type === 'internal'): ?>
                    <a class="inline-flex rounded-md bg-zinc-950 px-4 py-2 text-sm font-bold text-white" href="<?= scholar_url('login') ?>">Login to apply or save</a>
                <?php else: ?>
                    <p class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800">Applications for this scholarship are handled outside the platform. Use the scholarship website or provider contact details for instructions.</p>
                <?php endif; ?>
            <?php endif; ?>
        </aside>
    </div>

