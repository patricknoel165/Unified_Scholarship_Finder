<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php scholar_header('My Documents', 'Upload reusable documents and select them when applying.'); ?>
    <div class="grid gap-6 lg:grid-cols-[0.8fr_1.2fr]">
        <form method="post" enctype="multipart/form-data" class="uusf-card p-5">
            <?= $csrf_field ?>
            <h2 class="text-lg font-black text-zinc-950">Upload document</h2>
            <label class="uusf-label mt-4">Document type
                <select class="uusf-input mt-2" name="document_type_id"><?php foreach ($document_types as $type): ?><option value="<?= (int) $type['document_type_id'] ?>"><?= scholar_h($type['document_name']) ?></option><?php endforeach; ?></select>
            </label>
            <label class="uusf-label mt-4">File
                <input class="mt-2 block w-full text-sm file:mr-4 file:rounded-md file:border-0 file:bg-teal-700 file:px-4 file:py-2 file:text-sm file:font-bold file:text-white" type="file" name="document_file" accept=".pdf,.jpg,.jpeg,.png,.txt" required>
            </label>
            <label class="uusf-label mt-4">Notes
                <textarea class="uusf-input mt-2" name="notes" rows="3"></textarea>
            </label>
            <button class="uusf-btn uusf-btn-primary mt-5" type="submit">Upload document</button>
        </form>
        <section class="grid gap-4">
            <?php if (empty($documents)): ?><?php scholar_empty('No documents uploaded yet.'); ?><?php endif; ?>
            <?php foreach (($documents ?? []) as $document): ?>
                <article class="uusf-card p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="font-black text-zinc-950"><?= scholar_h($document['type_name']) ?></h3>
                            <p class="text-sm text-zinc-500"><?= scholar_h($document['original_name']) ?> &middot; <?= scholar_h(scholar_file_size($document['file_size'])) ?></p>
                        </div>
                        <?= scholar_status_badge($document['verification_status']) ?>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a class="uusf-btn uusf-btn-outline min-h-8 px-3 py-1.5 text-xs" target="_blank" href="<?= scholar_asset($document['file_path']) ?>">Preview/download</a>
                        <form method="post"><?= $csrf_field ?><input type="hidden" name="action" value="delete"><input type="hidden" name="student_document_id" value="<?= (int) $document['student_document_id'] ?>"><button class="uusf-btn min-h-8 border border-rose-200 px-3 py-1.5 text-xs text-rose-700 hover:bg-rose-50" type="submit">Delete</button></form>
                    </div>
                    <?php if (!empty($document['remarks'])): ?>
                        <p class="mt-3 text-sm text-zinc-600"><?= scholar_h($document['remarks']) ?></p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </section>
    </div>

