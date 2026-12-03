<?php
/** @var array<string, mixed> $medicine */
/** @var array<string, string> $errors */
/** @var bool $isEdit */
$errors = $errors ?? [];
$isEdit = $isEdit ?? false;

$value = static fn (string $key): string => (string) ($medicine[$key] ?? '');
$invalid = static fn (string $key): string => isset($errors[$key]) ? ' has-error' : '';
$describedBy = static fn (string $key, string $helpId = ''): string => isset($errors[$key])
    ? ' aria-invalid="true" aria-describedby="' . e($key) . '-error' . ($helpId !== '' ? ' ' . e($helpId) : '') . '"'
    : '';
$descriptionLength = mb_strlen($value('description'));
?>
<a class="back-link" href="<?= e(url('index.php')) ?>"><?= icon('arrow-left') ?> Back to inventory</a>

<div class="page-head page-head--form">
    <div class="page-head__text">
        <p class="eyebrow"><?= $isEdit ? 'Update record' : 'New record' ?></p>
        <h1><?= $isEdit ? 'Edit medicine' : 'Add a medicine' ?></h1>
        <p><?= $isEdit
            ? 'Update the stock, price or expiry details for this medicine.'
            : 'Record a medicine so stock and expiry can be tracked accurately.' ?></p>
    </div>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert--error form-errors" id="form-errors" tabindex="-1" role="alert" data-focus-errors>
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <div class="alert__text">
            <p><strong>Please fix <?= count($errors) === 1 ? 'this issue' : 'these issues' ?> before saving:</strong></p>
            <ul class="form-errors__list">
                <?php foreach ($errors as $field => $message): ?>
                    <li><a href="#<?= e($field) ?>"><?= e($message) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<form
    class="form-card"
    method="post"
    action="<?= e(url($isEdit ? 'medicine-edit.php?id=' . (int) $medicine['id'] : 'medicine-create.php')) ?>"
    data-guard-submit
>
    <?= csrf_field() ?>

    <fieldset class="form-section">
        <legend>
            <span class="form-section__icon" aria-hidden="true"><?= icon('pill') ?></span>
            Medicine details
        </legend>

        <div class="form-grid">
            <div class="form-field<?= $invalid('name') ?>">
                <label for="name">Medicine name <span class="required-mark" aria-hidden="true">*</span><span class="sr-only">(required)</span></label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="<?= e($value('name')) ?>"
                    maxlength="150"
                    required
                    <?= $describedBy('name') ?>
                    <?= !$isEdit && $value('name') === '' ? 'autofocus' : '' ?>
                >
                <?php if (isset($errors['name'])): ?>
                    <p class="field-error" id="name-error"><?= e($errors['name']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field<?= $invalid('generic_name') ?>">
                <label for="generic_name">Generic name <span class="required-mark" aria-hidden="true">*</span><span class="sr-only">(required)</span></label>
                <input
                    type="text"
                    id="generic_name"
                    name="generic_name"
                    value="<?= e($value('generic_name')) ?>"
                    maxlength="150"
                    required
                    <?= $describedBy('generic_name') ?>
                >
                <?php if (isset($errors['generic_name'])): ?>
                    <p class="field-error" id="generic_name-error"><?= e($errors['generic_name']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field<?= $invalid('category') ?>">
                <label for="category">Category <span class="required-mark" aria-hidden="true">*</span><span class="sr-only">(required)</span></label>
                <select id="category" name="category" required <?= $describedBy('category') ?>>
                    <option value="">Select a category</option>
                    <?php foreach (MEDICINE_CATEGORIES as $category): ?>
                        <option value="<?= e($category) ?>"<?= $value('category') === $category ? ' selected' : '' ?>>
                            <?= e($category) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['category'])): ?>
                    <p class="field-error" id="category-error"><?= e($errors['category']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field<?= $invalid('dosage') ?>">
                <label for="dosage">Dosage <span class="required-mark" aria-hidden="true">*</span><span class="sr-only">(required)</span></label>
                <input
                    type="text"
                    id="dosage"
                    name="dosage"
                    value="<?= e($value('dosage')) ?>"
                    placeholder="e.g. 500 mg tablet"
                    maxlength="80"
                    required
                    <?= $describedBy('dosage') ?>
                >
                <?php if (isset($errors['dosage'])): ?>
                    <p class="field-error" id="dosage-error"><?= e($errors['dosage']) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </fieldset>

    <fieldset class="form-section">
        <legend>
            <span class="form-section__icon" aria-hidden="true"><?= icon('box') ?></span>
            Stock and pricing
        </legend>

        <div class="form-grid">
            <div class="form-field<?= $invalid('quantity') ?>">
                <label for="quantity">Quantity in stock <span class="required-mark" aria-hidden="true">*</span><span class="sr-only">(required)</span></label>
                <input
                    type="number"
                    id="quantity"
                    name="quantity"
                    value="<?= e($value('quantity')) ?>"
                    min="0"
                    max="1000000"
                    step="1"
                    inputmode="numeric"
                    required
                    <?= $describedBy('quantity', 'quantity-help') ?>
                >
                <p class="form-hint" id="quantity-help">Low stock is 10 or fewer. Out of stock is 0.</p>
                <?php if (isset($errors['quantity'])): ?>
                    <p class="field-error" id="quantity-error"><?= e($errors['quantity']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field<?= $invalid('price') ?>">
                <label for="price">Price (PHP) <span class="required-mark" aria-hidden="true">*</span><span class="sr-only">(required)</span></label>
                <div class="input-group">
                    <span class="input-group__prefix" aria-hidden="true">₱</span>
                    <input
                        type="number"
                        id="price"
                        name="price"
                        value="<?= e($value('price')) ?>"
                        min="0"
                        max="9999999.99"
                        step="0.01"
                        inputmode="decimal"
                        required
                        <?= $describedBy('price') ?>
                    >
                </div>
                <?php if (isset($errors['price'])): ?>
                    <p class="field-error" id="price-error"><?= e($errors['price']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field<?= $invalid('expiration_date') ?>">
                <label for="expiration_date">Expiration date <span class="required-mark" aria-hidden="true">*</span><span class="sr-only">(required)</span></label>
                <input
                    type="date"
                    id="expiration_date"
                    name="expiration_date"
                    value="<?= e($value('expiration_date')) ?>"
                    required
                    <?= $describedBy('expiration_date') ?>
                >
                <?php if (isset($errors['expiration_date'])): ?>
                    <p class="field-error" id="expiration_date-error"><?= e($errors['expiration_date']) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </fieldset>

    <fieldset class="form-section">
        <legend>
            <span class="form-section__icon" aria-hidden="true"><?= icon('edit') ?></span>
            Notes
        </legend>

        <div class="form-field<?= $invalid('description') ?>">
            <label for="description">Description <span class="label-optional">(optional)</span></label>
            <textarea
                id="description"
                name="description"
                rows="5"
                maxlength="2000"
                placeholder="Storage notes, supplier details or other useful information."
                data-description-input
                <?= $describedBy('description', 'description-help') ?>
            ><?= e($value('description')) ?></textarea>
            <p class="form-hint" id="description-help">
                <span data-description-count><?= e((string) $descriptionLength) ?></span> / 2,000 characters
            </p>
            <?php if (isset($errors['description'])): ?>
                <p class="field-error" id="description-error"><?= e($errors['description']) ?></p>
            <?php endif; ?>
        </div>
    </fieldset>

    <div class="form-actions">
        <a class="btn btn--ghost" href="<?= e(url('index.php')) ?>">Cancel</a>
        <button class="btn btn--primary" type="submit">
            <?= icon($isEdit ? 'check' : 'plus') ?>
            <span><?= $isEdit ? 'Save changes' : 'Add medicine' ?></span>
        </button>
    </div>
</form>
