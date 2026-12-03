<?php
/** @var array<string, string> $errors */
/** @var string $username */
$errors = $errors ?? [];
$username = $username ?? '';
?>
<section class="auth-card" aria-labelledby="register-title">
    <header class="auth-card__head">
        <p class="eyebrow">Staff access</p>
        <h1 id="register-title">Create an account</h1>
        <p>Register a staff account to add and manage medicines. An administrator reviews each request before the account can sign in.</p>
    </header>

    <?php if (isset($errors['form'])): ?>
        <div class="alert alert--error" role="alert">
            <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
            <p class="alert__text"><?= e($errors['form']) ?></p>
        </div>
    <?php endif; ?>

    <form class="auth-form" method="post" action="<?= e(url('register.php')) ?>" data-guard-submit>
        <?= csrf_field() ?>

        <div class="form-field<?= isset($errors['username']) ? ' has-error' : '' ?>">
            <label for="username">Username</label>
            <input
                type="text"
                id="username"
                name="username"
                value="<?= e($username) ?>"
                autocomplete="username"
                autocapitalize="none"
                spellcheck="false"
                minlength="3"
                maxlength="30"
                pattern="[A-Za-z0-9_]{3,30}"
                required
                <?= isset($errors['username']) ? 'aria-invalid="true" aria-describedby="username-error"' : '' ?>
                <?= $username === '' ? 'autofocus' : '' ?>
            >
            <?php if (isset($errors['username'])): ?>
                <p class="field-error" id="username-error"><?= e($errors['username']) ?></p>
            <?php else: ?>
                <p class="form-hint">3–30 letters, numbers or underscores.</p>
            <?php endif; ?>
        </div>

        <div class="form-field<?= isset($errors['password']) ? ' has-error' : '' ?>">
            <label for="password">Password</label>
            <div class="input-with-action">
                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    minlength="8"
                    maxlength="72"
                    required
                    data-password-input
                    <?= isset($errors['password']) ? 'aria-invalid="true" aria-describedby="password-error"' : '' ?>
                >
                <button
                    type="button"
                    class="input-action"
                    data-password-toggle
                    aria-controls="password"
                    aria-label="Show password"
                    aria-pressed="false"
                >
                    <?= icon('eye') ?>
                    <span data-toggle-label>Show</span>
                </button>
            </div>
            <?php if (isset($errors['password'])): ?>
                <p class="field-error" id="password-error"><?= e($errors['password']) ?></p>
            <?php else: ?>
                <p class="form-hint">At least 8 characters.</p>
            <?php endif; ?>
        </div>

        <div class="form-field<?= isset($errors['password_confirmation']) ? ' has-error' : '' ?>">
            <label for="password_confirmation">Confirm password</label>
            <div class="input-with-action">
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    minlength="8"
                    maxlength="72"
                    required
                    data-password-input
                    <?= isset($errors['password_confirmation']) ? 'aria-invalid="true" aria-describedby="password-confirmation-error"' : '' ?>
                >
                <button
                    type="button"
                    class="input-action"
                    data-password-toggle
                    aria-controls="password_confirmation"
                    aria-label="Show password"
                    aria-pressed="false"
                >
                    <?= icon('eye') ?>
                    <span data-toggle-label>Show</span>
                </button>
            </div>
            <?php if (isset($errors['password_confirmation'])): ?>
                <p class="field-error" id="password-confirmation-error"><?= e($errors['password_confirmation']) ?></p>
            <?php endif; ?>
        </div>

        <button class="btn btn--primary btn--block" type="submit">
            <?= icon('user') ?>
            <span>Create account</span>
        </button>
    </form>

    <p class="auth-card__switch">
        Already have an account?
        <a href="<?= e(url('login.php')) ?>">Sign in</a>
    </p>
</section>
