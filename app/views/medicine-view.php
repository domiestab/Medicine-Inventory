<?php
/** @var array<string, mixed> $medicine */
$stock = stock_info($medicine['quantity']);
$expiry = expiry_info((string) $medicine['expiration_date']);
$expiryDays = $expiry['days'];
$editUrl = url('medicine-edit.php?id=' . (int) $medicine['id']);
$canManage = can_manage_inventory();
?>
<a class="back-link" href="<?= e(url('index.php')) ?>"><?= icon('arrow-left') ?> Back to inventory</a>

<div class="page-head page-head--detail">
    <div class="medicine-hero">
        <div class="medicine-hero__media">
            <?= medicine_image_markup($medicine, 'medicine-thumb--detail', 'eager') ?>
        </div>
        <div class="page-head__text">
            <p class="eyebrow">Medicine record</p>
            <h1><?= e($medicine['name']) ?></h1>
            <p class="page-head__subtitle">
                <?= e($medicine['generic_name']) ?> · <?= e($medicine['dosage']) ?>
            </p>
            <div class="page-head__badges">
                <span class="badge badge--neutral"><?= e($medicine['category']) ?></span>
                <span class="badge badge--<?= e($stock['tone']) ?>"><?= e($stock['label']) ?></span>
                <span class="badge badge--<?= e($expiry['tone']) ?>"><?= e($expiry['label']) ?></span>
            </div>
            <p class="medicine-hero__price">
                <?= e(format_price($medicine['price'])) ?>
                <span>Price per unit</span>
            </p>
        </div>
    </div>

    <?php if ($canManage): ?>
        <div class="page-head__actions">
            <a class="btn btn--secondary" href="<?= e($editUrl) ?>">
                <?= icon('edit') ?><span>Edit</span>
            </a>
            <form class="inline-form" method="post" action="<?= e(url('medicine-delete.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= e((string) (int) $medicine['id']) ?>">
                <button class="btn btn--danger-ghost" type="submit">
                    <?= icon('trash') ?><span>Delete</span>
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>

<section class="detail-card" aria-labelledby="details-heading">
    <h2 class="sr-only" id="details-heading">Medicine details</h2>

    <dl class="detail-grid">
        <div class="detail">
            <dt>Category</dt>
            <dd><?= e($medicine['category']) ?></dd>
        </div>
        <div class="detail">
            <dt>Dosage</dt>
            <dd><?= e($medicine['dosage']) ?></dd>
        </div>
        <div class="detail">
            <dt>Quantity in stock</dt>
            <dd>
                <span class="detail__value"><?= e((string) (int) $medicine['quantity']) ?></span>
                <span class="badge badge--<?= e($stock['tone']) ?>"><?= e($stock['label']) ?></span>
            </dd>
        </div>
        <div class="detail">
            <dt>Price</dt>
            <dd class="detail__value"><?= e(format_price($medicine['price'])) ?></dd>
        </div>
        <div class="detail">
            <dt>Expiration date</dt>
            <dd>
                <?= e(format_date((string) $medicine['expiration_date'])) ?>
                <span class="badge badge--<?= e($expiry['tone']) ?>"><?= e($expiry['label']) ?></span>
                <?php if ($expiryDays !== null && $expiryDays < 0): ?>
                    <span class="detail__note">Expired <?= e((string) abs($expiryDays)) ?> day<?= abs($expiryDays) === 1 ? '' : 's' ?> ago</span>
                <?php elseif ($expiryDays !== null && $expiryDays <= 30): ?>
                    <span class="detail__note"><?= e((string) $expiryDays) ?> day<?= $expiryDays === 1 ? '' : 's' ?> remaining</span>
                <?php endif; ?>
            </dd>
        </div>
        <div class="detail">
            <dt>Last updated</dt>
            <dd><?= e(format_datetime((string) ($medicine['updated_at'] ?? ''))) ?></dd>
        </div>
        <div class="detail detail--full">
            <dt>Description</dt>
            <dd>
                <?php if (($medicine['description'] ?? '') !== null && $medicine['description'] !== ''): ?>
                    <p class="detail__description"><?= nl2br(e($medicine['description'])) ?></p>
                <?php else: ?>
                    <span class="detail__empty">No description recorded.</span>
                <?php endif; ?>
            </dd>
        </div>
        <div class="detail">
            <dt>Added</dt>
            <dd><?= e(format_datetime((string) ($medicine['created_at'] ?? ''))) ?></dd>
        </div>
        <div class="detail">
            <dt>Record ID</dt>
            <dd>#<?= e((string) (int) $medicine['id']) ?></dd>
        </div>
    </dl>
</section>
