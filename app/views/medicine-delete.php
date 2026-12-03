<?php
/** @var array<string, mixed> $medicine */
$stock = stock_info($medicine['quantity']);
?>
<a class="back-link" href="<?= e(url('index.php')) ?>"><?= icon('arrow-left') ?> Back to inventory</a>

<section class="danger-card" aria-labelledby="delete-title">
    <span class="danger-card__icon" aria-hidden="true"><?= icon('trash') ?></span>
    <p class="eyebrow">Delete medicine</p>
    <h1 id="delete-title">Remove this medicine?</h1>
    <p class="danger-card__lead">
        You are about to permanently delete <strong><?= e($medicine['name']) ?></strong>
        from the inventory. This action cannot be undone.
    </p>

    <div class="danger-card__summary">
        <div class="medicine-cell">
            <span class="medicine-cell__avatar" aria-hidden="true"><?= e(initials((string) $medicine['name'])) ?></span>
            <span class="medicine-cell__text">
                <strong><?= e($medicine['name']) ?></strong>
                <span><?= e($medicine['generic_name']) ?> · <?= e($medicine['dosage']) ?></span>
            </span>
        </div>
        <div class="danger-card__meta">
            <span><?= e((string) (int) $medicine['quantity']) ?> in stock</span>
            <span class="badge badge--<?= e($stock['tone']) ?>"><?= e($stock['label']) ?></span>
        </div>
    </div>

    <form class="danger-card__actions" method="post" action="<?= e(url('medicine-delete.php')) ?>" data-guard-submit>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e((string) (int) $medicine['id']) ?>">
        <input type="hidden" name="confirmed" value="1">
        <a class="btn btn--secondary" href="<?= e(url('medicine-view.php?id=' . (int) $medicine['id'])) ?>">Cancel</a>
        <button class="btn btn--danger" type="submit">
            <?= icon('trash') ?><span>Delete permanently</span>
        </button>
    </form>
</section>
