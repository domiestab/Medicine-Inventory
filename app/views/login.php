<?php
/** @var array<string, string> $errors */
/** @var string $username */
/** @var bool $loggedOut */
$errors = $errors ?? [];
$username = $username ?? '';
$loggedOut = $loggedOut ?? false;
?>
<section class="auth-card" aria-labelledby="login-title">
    <header class="auth-card__head">
        <p class="eyebrow">Account access</p>
        <h1 id="login-title">Welcome back</h1>
        <p>Sign in to view or manage the medicine inventory.</p>
    </header>

    <?php if ($loggedOut): ?>
        <div class="alert alert--info" role="status">
            <span class="alert__icon" aria-hidden="true"><?= icon('check') ?></span>
            <p class="alert__text">You have been signed out safely.</p>
        </div>
    <?php endif; ?>

    <?php if (!login_configured()): ?>
        <div class="alert alert--info" role="note">
            <span class="alert__icon" aria-hidden="true"><?= icon('info') ?></span>
            <p class="alert__text">
                Admin login is not configured. Add <code>ADMIN_USERNAME</code> and
                <code>ADMIN_PASSWORD_HASH</code> to your environment or <code>.env</code> file.
                Generate a hash with <code>php tools/hash-password.php</code>.
            </p>
        </div>
    <?php endif; ?>

    <?php if (isset($errors['form'])): ?>
        <div class="alert alert--error" role="alert">
            <span class="alert__icon" aria-hidden="true"><?= icon('alert') ?></span>
            <p class="alert__text"><?= e($errors['form']) ?></p>
        </div>
    <?php endif; ?>

    <form class="auth-form" method="post" action="<?= e(url('login.php')) ?>" data-guard-submit>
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
                maxlength="100"
                required
                <?= isset($errors['username']) ? 'aria-invalid="true" aria-describedby="username-error"' : '' ?>
                <?= $username === '' ? 'autofocus' : '' ?>
            >
            <?php if (isset($errors['username'])): ?>
                <p class="field-error" id="username-error"><?= e($errors['username']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-field<?= isset($errors['password']) ? ' has-error' : '' ?>">
            <label for="password">Password</label>
            <div class="input-with-action">
                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="current-password"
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
            <?php endif; ?>
        </div>

        <button class="btn btn--primary btn--block" type="submit">
            <?= icon('lock') ?>
            <span>Sign in</span>
        </button>
    </form>

    <div class="auth-divider"><span>or</span></div>

    <form method="post" action="<?= e(url('login.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="guest">
        <button class="btn btn--secondary btn--block" type="submit">
            <?= icon('eye') ?>
            <span>Continue as guest</span>
        </button>
    </form>
    <p class="auth-guest-hint">Guests and users can view the inventory. Sign in as staff to make changes.</p>

    <p class="auth-card__switch">
        New here?
        <a href="<?= e(url('register.php')) ?>">Create an account</a>
    </p>

    <p class="auth-card__note">
        <?= icon('shield') ?>
        <span>Access is limited to authorized clinic accounts. Sign out when you leave a shared device.</span>
    </p>
</section>
