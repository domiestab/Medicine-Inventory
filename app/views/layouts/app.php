<?php
/** @var string $pageTitle */
/** @var string $activeNav */
/** @var string $content */
/** @var array<int, array{type: string, message: string}> $flashes */
$user = current_user();
$role = current_role();
$canManage = can_manage_inventory();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="MediTrack is a secure medicine inventory for authorized clinic accounts.">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?> · MediTrack</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="app-body">
    <a class="skip-link" href="#main">Skip to main content</a>

    <header class="site-header">
        <div class="container site-header__inner">
            <a class="brand" href="<?= e(url('index.php')) ?>">
                <span class="brand__mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                </span>
                <span class="brand__text">
                    <strong>MediTrack</strong>
                    <span>Medicine inventory</span>
                </span>
            </a>

            <nav class="site-nav" aria-label="Main navigation">
                <a class="site-nav__link<?= $activeNav === 'inventory' ? ' is-active' : '' ?>"
                   href="<?= e(url('index.php')) ?>"
                   <?= $activeNav === 'inventory' ? 'aria-current="page"' : '' ?>>
                    <?= icon('box') ?><span>Inventory</span>
                </a>
                <?php if ($canManage): ?>
                    <a class="site-nav__link<?= $activeNav === 'add' ? ' is-active' : '' ?>"
                       href="<?= e(url('medicine-create.php')) ?>"
                       <?= $activeNav === 'add' ? 'aria-current="page"' : '' ?>>
                        <?= icon('plus') ?><span>Add medicine</span>
                    </a>
                <?php endif; ?>
                <?php if (is_admin()): ?>
                    <a class="site-nav__link<?= $activeNav === 'accounts' ? ' is-active' : '' ?>"
                       href="<?= e(url('users.php')) ?>"
                       <?= $activeNav === 'accounts' ? 'aria-current="page"' : '' ?>>
                        <?= icon('shield') ?><span>Accounts</span>
                    </a>
                <?php endif; ?>
            </nav>

            <div class="header-actions">
                <span class="user-chip" title="Signed in as <?= e(role_label($role)) ?>">
                    <?= icon('user') ?>
                    <span><?= e($user ?? 'Visitor') ?></span>
                    <span class="user-chip__role"><?= e(role_label($role)) ?></span>
                </span>
                <form class="logout-form" method="post" action="<?= e(url('logout.php')) ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn--ghost btn--sm" type="submit" aria-label="Sign out">
                        <?= icon('logout') ?><span>Sign out</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main id="main" class="container page">
        <?php require BASE_PATH . '/app/views/partials/alerts.php'; ?>
        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="container site-footer__inner">
            <p>&copy; <?= e(date('Y')) ?> MediTrack. Medicine inventory for authorized clinic accounts.</p>
            <p>Keep stock counts and expiry dates up to date.</p>
        </div>
    </footer>

    <script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
</body>
</html>
