<?php
/** @var array<string, mixed> $medicine */
/** @var array<int, array<string, mixed>> $movements */
/** @var array{in: int, out: int} $movementTotals */
$stock = stock_info($medicine['quantity']);
$expiry = expiry_info((string) $medicine['expiration_date']);
$expiryDays = $expiry['days'];
$editUrl = url('medicine-edit.php?id=' . (int) $medicine['id']);
$canManage = can_manage_inventory();
$movements = $movements ?? [];
$movementTotals = $movementTotals ?? ['in' => 0, 'out' => 0];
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

<section class="panel stock-log" id="stock-log" aria-labelledby="stock-log-heading">
    <header class="panel__head">
        <div>
            <p class="eyebrow">Stock movements</p>
            <h2 id="stock-log-heading">Stock in / stock out</h2>
            <p>Every restock and dispensing is recorded with who made the change.</p>
        </div>
        <span class="panel__badge">
            <?= e((string) $movementTotals['in']) ?> in · <?= e((string) $movementTotals['out']) ?> out
        </span>
    </header>

    <?php if ($canManage): ?>
        <form class="stock-form" method="post" action="<?= e(url('stock-movement.php')) ?>" data-guard-submit>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e((string) (int) $medicine['id']) ?>">

            <div class="form-field">
                <label for="movement_type">Movement</label>
                <select id="movement_type" name="movement_type" required>
                    <option value="in">Stock in (restock)</option>
                    <option value="out">Stock out (dispensed)</option>
                </select>
            </div>

            <div class="form-field">
                <label for="quantity">Units</label>
                <input type="number" id="quantity" name="quantity" min="1" max="1000000" step="1" required>
            </div>

            <div class="form-field stock-form__note">
                <label for="note">Reason <span class="label-optional">(optional)</span></label>
                <input type="text" id="note" name="note" maxlength="255" placeholder="e.g. Monthly restock, dispensed to patient">
            </div>

            <button class="btn btn--primary" type="submit">
                <?= icon('refresh') ?><span>Record movement</span>
            </button>
        </form>
    <?php endif; ?>

    <?php if ($movements === []): ?>
        <div class="panel__empty">
            <span aria-hidden="true"><?= icon('clipboard') ?></span>
            <p>No stock movements yet. <?= $canManage ? 'Record a restock or a dispensed amount above.' : 'Stock changes will appear here.' ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table stock-table">
                <caption class="sr-only">Stock movement history for <?= e($medicine['name']) ?></caption>
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Movement</th>
                        <th scope="col">Units</th>
                        <th scope="col">Reason</th>
                        <th scope="col">Recorded by</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($movements as $movement): ?>
                        <?php $info = stock_movement_info((string) ($movement['movement_type'] ?? '')); ?>
                        <?php $units = (int) ($movement['quantity'] ?? 0); ?>
                        <?php $note = trim((string) ($movement['note'] ?? '')); ?>
                        <tr>
                            <td data-label="Date"><?= e(format_datetime((string) ($movement['created_at'] ?? ''))) ?></td>
                            <td data-label="Movement">
                                <span class="badge badge--<?= e($info['tone']) ?>"><?= e($info['label']) ?></span>
                            </td>
                            <td data-label="Units" class="movement-units movement-units--<?= e((string) ($movement['movement_type'] ?? '')) ?>">
                                <?= e(($movement['movement_type'] ?? '') === 'out' ? '−' : '+') ?><?= e((string) $units) ?>
                            </td>
                            <td data-label="Reason">
                                <?= $note !== '' ? e($note) : '<span class="detail__empty">No reason given</span>' ?>
                            </td>
                            <td data-label="Recorded by"><?= e((string) ($movement['created_by'] ?? 'Unknown')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
