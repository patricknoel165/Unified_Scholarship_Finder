<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php scholar_header('Application Form', $scholarship['title']); ?>
    <form method="post" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-[0.8fr_1.2fr]">
        <?= $csrf_field ?>
        <aside class="uusf-card p-5">
            <h2 class="text-lg font-black text-zinc-950">Scholarship summary</h2>
            <p class="mt-2 text-sm text-zinc-600"><?= scholar_h($scholarship['provider_name']) ?></p>
            <p class="mt-3 text-sm text-zinc-700"><?= scholar_h($scholarship['benefits']) ?></p>
            <div class="mt-4"><?= scholar_match_badge($match) ?></div>
            <label class="mt-5 uusf-label">Additional notes
                <textarea class="mt-2 uusf-input" name="student_notes" rows="5" placeholder="Short message for the reviewer"></textarea>
            </label>
            <button class="mt-5 uusf-btn uusf-btn-primary px-5 py-3" type="submit">Submit application</button>
        </aside>
        <section class="space-y-4">
            <?php foreach ($documents as $document): ?>
                <?php $existing = $existing_by_type[(int) $document['document_type_id']] ?? []; ?>
                <div class="uusf-card p-5">
                    <h3 class="font-black text-zinc-950"><?= scholar_h($document['document_name']) ?> <?= (int) $document['is_required'] ? '' : '(optional)' ?></h3>
                    <?php if ($existing): ?>
                        <label class="mt-3 uusf-label">Select existing document
                            <select class="mt-2 uusf-input" name="student_document_ids[<?= (int) $document['document_type_id'] ?>]">
                                <option value="0">Upload new file below</option>
                                <?php foreach ($existing as $row): ?><option value="<?= (int) $row['student_document_id'] ?>"><?= scholar_h($row['original_name'] . ' - ' . scholar_date($row['uploaded_at'])) ?></option><?php endforeach; ?>
                            </select>
                        </label>
                    <?php endif; ?>
                    <label class="mt-3 uusf-label">Upload missing/replacement file
                        <input class="mt-2 block w-full text-sm file:mr-4 file:rounded-md file:border-0 file:bg-zinc-950 file:px-4 file:py-2 file:text-sm file:font-bold file:text-white" type="file" name="documents[<?= (int) $document['document_type_id'] ?>]" accept=".pdf,.jpg,.jpeg,.png,.txt">
                    </label>
                </div>
            <?php endforeach; ?>
        </section>
    </form>

