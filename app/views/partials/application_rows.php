<?php defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed'); ?>
<?php
    $rows = $applications ?? [];
    $review_prefix = $review_prefix ?? (!empty($current_user) && $current_user['role'] === 'provider' ? 'provider/application/' : 'admin/application/');
?>
<?php if (empty($rows)): ?>
    <?php scholar_empty('No applications found.'); ?>
<?php else: ?>
    <div class="uusf-table-wrap overflow-x-auto">
        <table class="uusf-table text-left">
            <thead>
                <tr>
                    <th>Applicant</th>
                    <th>Course</th>
                    <th>Scholarship</th>
                    <th>Provider</th>
                    <th>Submitted</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $application): ?>
                    <tr>
                        <td>
                            <p class="font-bold text-zinc-950"><?= scholar_h($application['first_name'] . ' ' . $application['last_name']) ?></p>
                            <p class="text-xs text-zinc-500"><?= scholar_h($application['application_code']) ?></p>
                        </td>
                        <td><?= scholar_h($application['course_code'] ?: 'No course') ?></td>
                        <td><?= scholar_h($application['title']) ?></td>
                        <td><?= scholar_h($application['provider_name']) ?></td>
                        <td><?= scholar_h(scholar_date($application['submitted_at'])) ?></td>
                        <td><?= scholar_status_badge($application['status']) ?></td>
                        <td>
                            <a class="uusf-btn uusf-btn-outline min-h-8 px-3 py-1.5 text-xs" href="<?= scholar_url($review_prefix . $application['application_id']) ?>">Review</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
