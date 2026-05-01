<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php scholar_header('Manage Students', 'Student profiles, course, completion, verification, and application count.'); ?>
    <div class="uusf-table-wrap overflow-x-auto">
        <table class="uusf-table text-left">
            <thead>
                <tr>
                    <th class="px-4 py-3">Student</th>
                    <th class="px-4 py-3">School</th>
                    <th class="px-4 py-3">Course</th>
                    <th class="px-4 py-3">Profile</th>
                    <th class="px-4 py-3">Verification</th>
                    <th class="px-4 py-3">Apps</th>
                    <th class="px-4 py-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $student): ?>
                    <tr class="border-b border-zinc-100 align-top">
                        <td class="px-4 py-4">
                            <p class="font-bold"><?= scholar_h($student['first_name'] . ' ' . $student['last_name']) ?></p>
                            <p class="text-sm text-zinc-500"><?= scholar_h($student['email']) ?></p>
                        </td>
                        <td class="px-4 py-4 text-sm text-zinc-700"><?= scholar_h($student['school_name']) ?></td>
                        <td class="px-4 py-4 text-sm text-zinc-700"><?= scholar_h($student['course_code']) ?></td>
                        <td class="px-4 py-4"><?= scholar_status_badge($student['profile_completed'] ? 'active' : 'pending') ?></td>
                        <td class="px-4 py-4"><?= scholar_status_badge($student['verification_status']) ?></td>
                        <td class="px-4 py-4 text-sm font-semibold text-zinc-700"><?= (int) $student['application_count'] ?></td>
                        <td class="px-4 py-4">
                            <a class="uusf-btn uusf-btn-outline min-h-8 px-3 py-1.5 text-xs" href="<?= scholar_url('admin/student/' . (int) $student['student_id']) ?>">View</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
