<?php
/** @var string $pageTitle */
/** @var string $activeNav */
/** @var string $content */
/** @var array<int, array{type: string, message: string}> $flashes */
/** @var array<int, array{label: string, url?: string}> $breadcrumb */
$user = current_user();
$role = current_role();
$canManage = can_manage_inventory();
$displayName = $user ?? 'Visitor';
$roleLabel = role_label($role);
$breadcrumb = array_values($breadcrumb ?? [['label' => $pageTitle]]);
$crumbs = count($breadcrumb);
$isActive = static fn (string ...$names): bool => in_array($activeNav, $names, true);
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

    <div class="app-shell" data-app-shell>
        <aside class="sidebar" id="app-sidebar" aria-label="Main navigation" data-sidebar>
            <div class="sidebar__brand">
                <a class="sidebar__brand-link" href="<?= e(url('index.php')) ?>">
                    <span class="sidebar__logo" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                            <path d="M12 5v14M5 12h14"/>
                        </svg>
                    </span>
                    <span class="sidebar__brand-text">
                        <strong>MediTrack</strong>
                        <span>Medicine Inventory</span>
                    </span>
                </a>
                <button class="sidebar__close" type="button" data-sidebar-close aria-label="Close navigation menu">
                    <?= icon('x') ?>
                </button>
            </div>

            <nav class="sidebar__nav">
                <p class="sidebar__section-label">Overview</p>
                <a class="sidebar__link<?= $isActive('dashboard') ? ' is-active' : '' ?>"
                   href="<?= e(url('index.php')) ?>"
                   <?= $isActive('dashboard') ? 'aria-current="page"' : '' ?>>
                    <span class="sidebar__link-icon" aria-hidden="true"><?= icon('dashboard') ?></span>
                    <span>Dashboard</span>
                </a>

                <p class="sidebar__section-label">Inventory</p>
                <a class="sidebar__link<?= $isActive('medicines', 'view', 'edit', 'delete') ? ' is-active' : '' ?>"
                   href="<?= e(url('index.php?scope=all#inventory')) ?>"
                   <?= $isActive('medicines', 'view', 'edit', 'delete') ? 'aria-current="page"' : '' ?>>
                    <span class="sidebar__link-icon" aria-hidden="true"><?= icon('box') ?></span>
                    <span>All medicines</span>
                </a>
                <?php if ($canManage): ?>
                    <a class="sidebar__link<?= $isActive('add') ? ' is-active' : '' ?>"
                       href="<?= e(url('medicine-create.php')) ?>"
                       <?= $isActive('add') ? 'aria-current="page"' : '' ?>>
                        <span class="sidebar__link-icon" aria-hidden="true"><?= icon('plus') ?></span>
                        <span>Add medicine</span>
                    </a>
                <?php endif; ?>
                <a class="sidebar__link<?= $isActive('low-stock') ? ' is-active' : '' ?>"
                   href="<?= e(url('index.php?stock=low#inventory')) ?>"
                   <?= $isActive('low-stock') ? 'aria-current="page"' : '' ?>>
                    <span class="sidebar__link-icon" aria-hidden="true"><?= icon('alert') ?></span>
                    <span>Low stock</span>
                </a>
                <a class="sidebar__link<?= $isActive('expiry') ? ' is-active' : '' ?>"
                   href="<?= e(url('index.php?expiry=alerts#inventory')) ?>"
                   <?= $isActive('expiry') ? 'aria-current="page"' : '' ?>>
                    <span class="sidebar__link-icon" aria-hidden="true"><?= icon('bell') ?></span>
                    <span>Expiry alerts</span>
                </a>

                <?php if (is_admin()): ?>
                    <p class="sidebar__section-label">Admin</p>
                    <a class="sidebar__link<?= $isActive('accounts') ? ' is-active' : '' ?>"
                       href="<?= e(url('users.php')) ?>"
                       <?= $isActive('accounts') ? 'aria-current="page"' : '' ?>>
                        <span class="sidebar__link-icon" aria-hidden="true"><?= icon('users') ?></span>
                        <span>Accounts</span>
                    </a>
                <?php endif; ?>
            </nav>

            <div class="sidebar__user">
                <span class="sidebar__avatar" aria-hidden="true"><?= e(initials($displayName)) ?></span>
                <span class="sidebar__user-text">
                    <strong><?= e($displayName) ?></strong>
                    <span><?= e($roleLabel) ?></span>
                </span>
                <form class="sidebar__logout" method="post" action="<?= e(url('logout.php')) ?>">
                    <?= csrf_field() ?>
                    <button class="sidebar__logout-button" type="submit" aria-label="Sign out">
                        <?= icon('logout') ?>
                    </button>
                </form>
            </div>
        </aside>

        <div class="sidebar-backdrop" data-sidebar-backdrop hidden></div>

        <div class="app-main">
            <header class="topbar">
                <div class="topbar__left">
                    <button class="topbar__menu" type="button" data-sidebar-open
                            aria-controls="app-sidebar" aria-expanded="false" aria-label="Open navigation menu">
                        <?= icon('menu') ?>
                    </button>

                    <div class="topbar__heading">
                        <?php if ($breadcrumb !== []): ?>
                            <nav class="breadcrumb" aria-label="Breadcrumb">
                                <ol>
                                    <?php foreach ($breadcrumb as $index => $crumb): ?>
                                        <?php $isLast = $index === $crumbs - 1; ?>
                                        <li>
                                            <?php if (!$isLast && !empty($crumb['url'])): ?>
                                                <a href="<?= e($crumb['url']) ?>"><?= e($crumb['label']) ?></a>
                                            <?php else: ?>
                                                <span<?= $isLast ? ' aria-current="page"' : '' ?>><?= e($crumb['label']) ?></span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            </nav>
                        <?php endif; ?>
                        <p class="topbar__title"><?= e($pageTitle) ?></p>
                    </div>
                </div>

                <div class="topbar__user" title="Signed in as <?= e($roleLabel) ?>">
                    <span class="topbar__avatar" aria-hidden="true"><?= e(initials($displayName)) ?></span>
                    <span class="topbar__user-text">
                        <strong><?= e($displayName) ?></strong>
                        <span><?= e($roleLabel) ?></span>
                    </span>
                </div>
            </header>

            <main id="main" class="page page--app">
                <?php require BASE_PATH . '/app/views/partials/alerts.php'; ?>
                <?= $content ?>
            </main>

            <footer class="app-footer">
                <p>&copy; <?= e(date('Y')) ?> MediTrack. Medicine inventory for authorized clinic accounts.</p>
                <p>Keep stock counts and expiry dates up to date.</p>
            </footer>
        </div>
    </div>

    <script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
</body>
</html>
