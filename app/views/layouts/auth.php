<?php
/** @var string $pageTitle */
/** @var string $content */
/** @var array<int, array{type: string, message: string}> $flashes */
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Sign in to MediTrack medicine inventory.">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?> · MediTrack</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="auth-body">
    <a class="skip-link" href="#main">Skip to main content</a>

    <main id="main" class="auth-layout">
        <section class="auth-panel" aria-labelledby="auth-panel-title">
            <a class="brand brand--light" href="<?= e(url('login.php')) ?>">
                <span class="brand__mark brand__mark--light" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                </span>
                <span class="brand__text">
                    <strong>MediTrack</strong>
                    <span>Medicine inventory</span>
                </span>
            </a>

            <div class="auth-panel__body">
                <p class="eyebrow eyebrow--light">Care, organised</p>
                <h1 id="auth-panel-title">Every medicine, accounted for.</h1>
                <p class="auth-panel__lead">
                    Track stock, watch expiry dates and keep your clinic's medicine cabinet
                    ready for the people who depend on it.
                </p>

                <ul class="auth-points">
                    <li>
                        <span class="auth-points__icon" aria-hidden="true"><?= icon('box') ?></span>
                        <span><strong>Live stock levels</strong><br>Low-stock and out-of-stock warnings at a glance.</span>
                    </li>
                    <li>
                        <span class="auth-points__icon" aria-hidden="true"><?= icon('calendar') ?></span>
                        <span><strong>Expiry tracking</strong><br>See what expires in the next 30 days before it is too late.</span>
                    </li>
                    <li>
                        <span class="auth-points__icon" aria-hidden="true"><?= icon('shield') ?></span>
                        <span><strong>Authorized access</strong><br>Inventory changes stay behind a secure account login.</span>
                    </li>
                </ul>
            </div>

            <p class="auth-panel__foot">For authorized clinic and pharmacy accounts only.</p>
        </section>

        <section class="auth-form-area">
            <div class="auth-mobile-brand">
                <span class="brand__mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                </span>
                <span class="brand__text"><strong>MediTrack</strong><span>Medicine inventory</span></span>
            </div>

            <?php require BASE_PATH . '/app/views/partials/alerts.php'; ?>
            <?= $content ?>
        </section>
    </main>

    <script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
</body>
</html>
