<?php
/** @var array<int, array<string, mixed>> $accounts */
/** @var array<string, string> $errors */
/** @var string $newUsername */
$accounts = $accounts ?? [];
$errors = $errors ?? [];
$newUsername = $newUsername ?? '';
$formError = $errors['form'] ?? '';
?>
<div class="page-head">
    <div class="page-head__text">
        <p class="eyebrow">Administrator</p>
        <h1>Accounts</h1>
        <p>Create staff accounts and reset passwords. Self-registered users can only view the inventory.</p>
    </div>
</div>

<?php if ($formError !== ''): ?>
    <div class="alert alert--error" role="alert">
        <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <p class="alert__text"><?= e($formError) ?></p>
    </div>
<?php endif; ?>

<section class="form-card" aria-labelledby="create-staff-heading">
    <div class="form-section">
        <h2 id="create-staff-heading">Create a staff account</h2>
        <p class="form-hint">
            Staff can add, view, edit and delete medicines. Only an administrator can create staff accounts.
        </p>

        <form method="post" action="<?= e(url('users.php')) ?>" class="auth-form" data-guard-submit>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create-staff">

            <div class="form-grid">
                <div class="form-field<?= isset($errors['username']) ? ' has-error' : '' ?>">
                    <label for="new_username">Username</label>
                    <input
                        type="text"
                        id="new_username"
                        name="username"
                        value="<?= e($newUsername) ?>"
                        autocomplete="off"
                        autocapitalize="none"
                        spellcheck="false"
                        minlength="3"
                        maxlength="30"
                        pattern="[A-Za-z0-9_]{3,30}"
                        required
                        <?= isset($errors['username']) ? 'aria-invalid="true" aria-describedby="new-username-error"' : '' ?>
                    >
                    <?php if (isset($errors['username'])): ?>
                        <p class="field-error" id="new-username-error"><?= e($errors['username']) ?></p>
                    <?php else: ?>
                        <p class="form-hint">3–30 letters, numbers or underscores.</p>
                    <?php endif; ?>
                </div>

                <div class="form-field<?= isset($errors['password']) ? ' has-error' : '' ?>">
                    <label for="new_password">Password</label>
                    <input
                        type="password"
                        id="new_password"
                        name="password"
                        autocomplete="new-password"
                        minlength="8"
                        maxlength="72"
                        required
                        <?= isset($errors['password']) ? 'aria-invalid="true" aria-describedby="new-password-error"' : '' ?>
                    >
                    <?php if (isset($errors['password'])): ?>
                        <p class="field-error" id="new-password-error"><?= e($errors['password']) ?></p>
                    <?php else: ?>
                        <p class="form-hint">At least 8 characters.</p>
                    <?php endif; ?>
                </div>

                <div class="form-field<?= isset($errors['password_confirmation']) ? ' has-error' : '' ?>">
                    <label for="new_password_confirmation">Confirm password</label>
                    <input
                        type="password"
                        id="new_password_confirmation"
                        name="password_confirmation"
                        autocomplete="new-password"
                        minlength="8"
                        maxlength="72"
                        required
                        <?= isset($errors['password_confirmation']) ? 'aria-invalid="true" aria-describedby="new-password-confirmation-error"' : '' ?>
                    >
                    <?php if (isset($errors['password_confirmation'])): ?>
                        <p class="field-error" id="new-password-confirmation-error"><?= e($errors['password_confirmation']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn--primary" type="submit">
                    <?= icon('plus') ?><span>Create staff account</span>
                </button>
            </div>
        </form>
    </div>
</section>

<section class="inventory-panel" aria-labelledby="accounts-heading">
    <h2 class="sr-only" id="accounts-heading">Staff and user accounts</h2>

    <?php if ($accounts === []): ?>
        <div class="empty-state">
            <span class="empty-state__icon" aria-hidden="true"><?= icon('user') ?></span>
            <h2>No staff or user accounts yet</h2>
            <p>New self-registrations appear here as Users. Create the first staff account above.</p>
        </div>
    <?php else: ?>
        <div class="results-meta">
            <p>
                <strong><?= e((string) count($accounts)) ?></strong>
                <?= count($accounts) === 1 ? 'account' : 'accounts' ?>
                can sign in.
            </p>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">Staff and user accounts</caption>
                <thead>
                    <tr>
                        <th scope="col">Account</th>
                        <th scope="col">Role</th>
                        <th scope="col">Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($accounts as $account): ?>
                        <?php $isStaff = ($account['role'] ?? '') === ROLE_STAFF; ?>
                        <tr>
                            <td data-label="Account">
                                <div class="medicine-cell">
                                    <span class="medicine-cell__avatar" aria-hidden="true"><?= e(initials((string) $account['username'])) ?></span>
                                    <span class="medicine-cell__text">
                                        <strong><?= e($account['username']) ?></strong>
                                        <span><?= $isStaff ? 'Can manage medicines' : 'Can view medicines only' ?></span>
                                    </span>
                                </div>
                            </td>
                            <td data-label="Role">
                                <span class="badge badge--<?= $isStaff ? 'success' : 'neutral' ?>">
                                    <?= e(role_label((string) ($account['role'] ?? ''))) ?>
                                </span>
                            </td>
                            <td data-label="Created"><?= e(format_datetime((string) ($account['created_at'] ?? ''))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="form-card" aria-labelledby="reset-password-heading">
    <div class="form-section">
        <h2 id="reset-password-heading">Reset an account password</h2>
        <p class="form-hint">
            The administrator account is not listed. To change the built-in
            password, update <code>DEFAULT_ADMIN_PASSWORD_HASH</code> in
            <code>app/auth.php</code>, or set an environment admin hash.
        </p>

        <?php if ($accounts === []): ?>
            <p>There are no staff or user accounts to reset yet.</p>
        <?php else: ?>
            <form method="post" action="<?= e(url('users.php')) ?>" class="auth-form" data-guard-submit>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reset-password">

                <div class="form-grid">
                    <div class="form-field">
                        <label for="account_id">Account</label>
                        <select id="account_id" name="account_id" required>
                            <option value="">Select an account</option>
                            <?php foreach ($accounts as $account): ?>
                                <option value="<?= e((string) (int) $account['id']) ?>">
                                    <?= e($account['username']) ?> (<?= e(role_label((string) ($account['role'] ?? ''))) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-field">
                        <label for="reset_password">New password</label>
                        <input
                            type="password"
                            id="reset_password"
                            name="password"
                            autocomplete="new-password"
                            minlength="8"
                            maxlength="72"
                            required
                        >
                        <p class="form-hint">At least 8 characters.</p>
                    </div>

                    <div class="form-field">
                        <label for="reset_password_confirmation">Confirm new password</label>
                        <input
                            type="password"
                            id="reset_password_confirmation"
                            name="password_confirmation"
                            autocomplete="new-password"
                            minlength="8"
                            maxlength="72"
                            required
                        >
                    </div>
                </div>

                <div class="form-actions">
                    <button class="btn btn--secondary" type="submit">
                        <?= icon('lock') ?><span>Reset password</span>
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>
