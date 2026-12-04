<?php
/** @var array<int, array<string, mixed>> $medicines */
/** @var array{total: int, low_stock: int, expiring: int, expired: int} $summary */
/** @var array<string, int> $categoryCounts */
/** @var array{q: string, category: string, sort: string, dir: string, view: string, scope: string, stock: string, expiry: string} $filters */
/** @var int $page */
/** @var int $perPage */
/** @var int $total */
/** @var int $totalPages */

$isFiltered = $filters['q'] !== '' || $filters['category'] !== ''
    || $filters['stock'] !== '' || $filters['expiry'] !== '';
$canManage = can_manage_inventory();
$firstRow = $total === 0 ? 0 : (($page - 1) * $perPage) + 1;
$lastRow = min($page * $perPage, $total);
$view = $filters['view'] === 'grid' ? 'grid' : 'list';
$isLowView = $filters['stock'] === 'low';
$isExpiryView = $filters['expiry'] === 'alerts';
$isAllView = $filters['scope'] === 'all';
$categoryCounts = $categoryCounts ?? [];
$categoryItems = array_sum($categoryCounts);
$categoryMax = $categoryCounts === [] ? 1 : max(1, max($categoryCounts));
$expiryAlerts = $summary['expiring'] + $summary['expired'];
$filterLabel = $isLowView ? 'Low stock' : ($isExpiryView ? 'Expiry alerts' : ($isFiltered ? 'Filtered results' : ''));

$sortOptions = [
    'name' => 'Medicine name',
    'category' => 'Category',
    'quantity' => 'Stock quantity',
    'price' => 'Price',
    'expiration_date' => 'Expiration date',
];
?>
<div class="dash-hero">
    <div class="dash-hero__text">
        <p class="eyebrow">Inventory overview</p>
        <h1><?= $isLowView ? 'Low stock' : ($isExpiryView ? 'Expiry alerts' : ($isAllView ? 'All medicines' : 'Dashboard')) ?></h1>
        <p>
            <?php if ($isLowView): ?>
                Medicines with 10 or fewer units in stock.
            <?php elseif ($isExpiryView): ?>
                Expired medicines and records expiring within the next 30 days.
            <?php elseif ($isAllView): ?>
                The complete medicine inventory. Search, filter or switch between list and cards.
            <?php else: ?>
                Monitor stock, spot expiring medicines and keep records accurate.
            <?php endif; ?>
        </p>
    </div>

    <div class="quick-actions" aria-label="Quick actions">
        <?php if ($canManage): ?>
            <a class="quick-action quick-action--primary" href="<?= e(url('medicine-create.php')) ?>">
                <span class="quick-action__icon" aria-hidden="true"><?= icon('plus') ?></span>
                <span class="quick-action__text"><strong>Add medicine</strong><span>New record</span></span>
            </a>
        <?php endif; ?>
        <a class="quick-action" href="<?= e(url('index.php?stock=low#inventory')) ?>">
            <span class="quick-action__icon quick-action__icon--warning" aria-hidden="true"><?= icon('alert') ?></span>
            <span class="quick-action__text"><strong>Low stock</strong><span><?= e((string) $summary['low_stock']) ?> to review</span></span>
        </a>
        <a class="quick-action" href="<?= e(url('index.php?expiry=alerts#inventory')) ?>">
            <span class="quick-action__icon quick-action__icon--danger" aria-hidden="true"><?= icon('bell') ?></span>
            <span class="quick-action__text"><strong>Expiry alerts</strong><span><?= e((string) $expiryAlerts) ?> to check</span></span>
        </a>
        <?php if (is_admin()): ?>
            <a class="quick-action" href="<?= e(url('users.php')) ?>">
                <span class="quick-action__icon quick-action__icon--info" aria-hidden="true"><?= icon('users') ?></span>
                <span class="quick-action__text"><strong>Accounts</strong><span>Manage access</span></span>
            </a>
        <?php endif; ?>
    </div>
</div>

<section class="stats" aria-label="Inventory summary">
    <a class="stat-card stat-card--neutral" href="<?= e(url('index.php?scope=all#inventory')) ?>">
        <span class="stat-card__icon" aria-hidden="true"><?= icon('box') ?></span>
        <span class="stat-card__body">
            <span class="stat-card__label">Total medicines</span>
            <span class="stat-card__value"><?= e((string) $summary['total']) ?></span>
            <span class="stat-card__hint">Items in the inventory</span>
        </span>
        <?= icon('arrow-up-right', 'stat-card__arrow') ?>
    </a>

    <a class="stat-card stat-card--warning" href="<?= e(url('index.php?stock=low#inventory')) ?>">
        <span class="stat-card__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <span class="stat-card__body">
            <span class="stat-card__label">Low stock</span>
            <span class="stat-card__value"><?= e((string) $summary['low_stock']) ?></span>
            <span class="stat-card__hint">10 or fewer in stock</span>
        </span>
        <?= icon('arrow-up-right', 'stat-card__arrow') ?>
    </a>

    <a class="stat-card stat-card--info" href="<?= e(url('index.php?expiry=alerts#inventory')) ?>">
        <span class="stat-card__icon" aria-hidden="true"><?= icon('calendar') ?></span>
        <span class="stat-card__body">
            <span class="stat-card__label">Expiring in 30 days</span>
            <span class="stat-card__value"><?= e((string) $summary['expiring']) ?></span>
            <span class="stat-card__hint">Use them before they expire</span>
        </span>
        <?= icon('arrow-up-right', 'stat-card__arrow') ?>
    </a>

    <a class="stat-card stat-card--danger" href="<?= e(url('index.php?expiry=alerts#inventory')) ?>">
        <span class="stat-card__icon" aria-hidden="true"><?= icon('clock') ?></span>
        <span class="stat-card__body">
            <span class="stat-card__label">Expired</span>
            <span class="stat-card__value"><?= e((string) $summary['expired']) ?></span>
            <span class="stat-card__hint">Past the expiration date</span>
        </span>
        <?= icon('arrow-up-right', 'stat-card__arrow') ?>
    </a>
</section>

<div class="dashboard-grid">
    <section class="panel chart-panel" aria-labelledby="category-chart-heading">
        <header class="panel__head">
            <div>
                <p class="eyebrow">Stock distribution</p>
                <h2 id="category-chart-heading">Inventory by category</h2>
                <p>How the medicines are spread across your categories.</p>
            </div>
            <span class="panel__badge"><?= e((string) $categoryItems) ?> <?= $categoryItems === 1 ? 'item' : 'items' ?></span>
        </header>

        <?php if ($categoryItems > 0): ?>
            <ul class="bar-chart" aria-label="Medicine count by category">
                <?php foreach ($categoryCounts as $category => $count): ?>
                    <li class="bar-chart__row<?= $count === 0 ? ' is-empty' : '' ?>">
                        <span class="bar-chart__label"><?= e($category) ?></span>
                        <progress class="bar-chart__progress" max="<?= e((string) $categoryMax) ?>"
                                  value="<?= e((string) $count) ?>"><?= e((string) $count) ?></progress>
                        <span class="bar-chart__value"><?= e((string) $count) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div class="panel__empty">
                <span aria-hidden="true"><?= icon('trending-up') ?></span>
                <p>No category data yet. Add a medicine to start the chart.</p>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel attention-panel" aria-labelledby="attention-heading">
        <header class="panel__head">
            <div>
                <p class="eyebrow">Follow-up</p>
                <h2 id="attention-heading">Needs attention</h2>
            </div>
        </header>

        <ul class="attention-list">
            <li>
                <a class="attention-item attention-item--warning" href="<?= e(url('index.php?stock=low#inventory')) ?>">
                    <span class="attention-item__icon" aria-hidden="true"><?= icon('alert') ?></span>
                    <span class="attention-item__text">
                        <strong>Low stock</strong>
                        <span>10 or fewer units remaining</span>
                    </span>
                    <span class="attention-item__count"><?= e((string) $summary['low_stock']) ?></span>
                </a>
            </li>
            <li>
                <a class="attention-item attention-item--danger" href="<?= e(url('index.php?expiry=alerts#inventory')) ?>">
                    <span class="attention-item__icon" aria-hidden="true"><?= icon('clock') ?></span>
                    <span class="attention-item__text">
                        <strong>Expired</strong>
                        <span>Past the expiration date</span>
                    </span>
                    <span class="attention-item__count"><?= e((string) $summary['expired']) ?></span>
                </a>
            </li>
            <li>
                <a class="attention-item attention-item--info" href="<?= e(url('index.php?expiry=alerts#inventory')) ?>">
                    <span class="attention-item__icon" aria-hidden="true"><?= icon('calendar') ?></span>
                    <span class="attention-item__text">
                        <strong>Expiring soon</strong>
                        <span>Within the next 30 days</span>
                    </span>
                    <span class="attention-item__count"><?= e((string) $summary['expiring']) ?></span>
                </a>
            </li>
        </ul>

        <?php if ($summary['low_stock'] === 0 && $expiryAlerts === 0): ?>
            <p class="attention-panel__clear">Nothing needs attention right now.</p>
        <?php endif; ?>
    </section>
</div>

<section class="inventory-panel" id="inventory" aria-labelledby="inventory-heading">
    <div class="inventory-panel__head">
        <div>
            <p class="eyebrow">Inventory</p>
            <h2 id="inventory-heading">Medicine list</h2>
            <p>Search and filter the records, then open a medicine for full details.</p>
        </div>

        <div class="view-switch" role="group" aria-label="Inventory layout">
            <a class="view-switch__option<?= $view === 'list' ? ' is-active' : '' ?>"
               href="<?= e(inventory_url(['view' => 'list', 'page' => null]) . '#inventory') ?>"
               <?= $view === 'list' ? 'aria-current="true"' : '' ?>>
                <?= icon('list') ?><span>Table</span>
            </a>
            <a class="view-switch__option<?= $view === 'grid' ? ' is-active' : '' ?>"
               href="<?= e(inventory_url(['view' => 'grid', 'page' => null]) . '#inventory') ?>"
               <?= $view === 'grid' ? 'aria-current="true"' : '' ?>>
                <?= icon('grid') ?><span>Cards</span>
            </a>
        </div>
    </div>

    <?php if ($isLowView || $isExpiryView): ?>
        <div class="filter-banner filter-banner--<?= $isLowView ? 'warning' : 'danger' ?>">
            <span class="filter-banner__icon" aria-hidden="true"><?= icon($isLowView ? 'alert' : 'bell') ?></span>
            <p>
                <?php if ($isLowView): ?>
                    Showing medicines with <strong>10 or fewer units</strong> in stock.
                <?php else: ?>
                    Showing <strong><?= e((string) $summary['expired']) ?> expired</strong> and
                    <strong><?= e((string) $summary['expiring']) ?> expiring within 30 days</strong>.
                    Red badges are expired; amber badges expire soon.
                <?php endif; ?>
            </p>
            <a class="filter-banner__clear" href="<?= e(url('index.php#inventory')) ?>">Clear filter</a>
        </div>
    <?php endif; ?>

    <form class="toolbar" method="get" action="<?= e(url('index.php')) ?>" role="search" data-inventory-filter>
        <?php if ($filters['scope'] !== ''): ?>
            <input type="hidden" name="scope" value="<?= e($filters['scope']) ?>">
        <?php endif; ?>
        <?php if ($filters['stock'] !== ''): ?>
            <input type="hidden" name="stock" value="<?= e($filters['stock']) ?>">
        <?php endif; ?>
        <?php if ($filters['expiry'] !== ''): ?>
            <input type="hidden" name="expiry" value="<?= e($filters['expiry']) ?>">
        <?php endif; ?>
        <?php if ($view === 'grid'): ?>
            <input type="hidden" name="view" value="grid">
        <?php endif; ?>

        <div class="toolbar__search">
            <label class="sr-only" for="search">Search medicines</label>
            <span class="toolbar__search-icon" aria-hidden="true"><?= icon('search') ?></span>
            <input
                type="search"
                id="search"
                name="q"
                value="<?= e($filters['q']) ?>"
                placeholder="Search name, generic name or category"
                maxlength="100"
            >
        </div>

        <div class="toolbar__field">
            <label class="sr-only" for="category">Filter by category</label>
            <select id="category" name="category">
                <option value="">All categories</option>
                <?php foreach (MEDICINE_CATEGORIES as $category): ?>
                    <option value="<?= e($category) ?>"<?= $filters['category'] === $category ? ' selected' : '' ?>>
                        <?= e($category) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="toolbar__field">
            <label class="sr-only" for="sort">Sort by</label>
            <select id="sort" name="sort">
                <?php foreach ($sortOptions as $value => $label): ?>
                    <option value="<?= e($value) ?>"<?= $filters['sort'] === $value ? ' selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="toolbar__field toolbar__field--compact">
            <label class="sr-only" for="dir">Sort direction</label>
            <select id="dir" name="dir">
                <option value="asc"<?= $filters['dir'] === 'asc' ? ' selected' : '' ?>>Ascending</option>
                <option value="desc"<?= $filters['dir'] === 'desc' ? ' selected' : '' ?>>Descending</option>
            </select>
        </div>

        <div class="toolbar__actions">
            <button class="btn btn--primary" type="submit">
                <?= icon('filter') ?><span>Apply</span>
            </button>
            <?php if ($isFiltered): ?>
                <a class="btn btn--ghost" href="<?= e(url('index.php#inventory')) ?>">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="loading-state" data-loading-state hidden role="status">
        <span class="loading-state__spinner" aria-hidden="true"></span>
        <span>Updating inventory…</span>
    </div>

    <?php if ($medicines === []): ?>
        <div class="empty-state">
            <span class="empty-state__icon" aria-hidden="true">
                <?= icon($isLowView ? 'alert' : ($isExpiryView ? 'bell' : ($isFiltered ? 'search' : 'pill'))) ?>
            </span>
            <h2>
                <?= $isLowView ? 'No low-stock medicines' : ($isExpiryView ? 'No expiry alerts' : ($isFiltered ? 'No medicines match your filters' : 'No medicines yet')) ?>
            </h2>
            <?php if ($isLowView): ?>
                <p>Every medicine currently has more than 10 units in stock.</p>
            <?php elseif ($isExpiryView): ?>
                <p>No medicines are expired or expiring within the next 30 days.</p>
            <?php elseif ($isFiltered): ?>
                <p>Try a different search term or category, or clear the filters to see the full inventory.</p>
                <a class="btn btn--secondary" href="<?= e(url('index.php#inventory')) ?>"><?= icon('x') ?> Clear filters</a>
            <?php else: ?>
                <p>Start the inventory by adding the first medicine. Stock and expiry information will appear here.</p>
                <?php if ($canManage): ?>
                    <a class="btn btn--primary" href="<?= e(url('medicine-create.php')) ?>">
                        <?= icon('plus') ?> Add your first medicine
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="results-meta">
            <p>
                Showing <strong><?= e((string) $firstRow) ?>–<?= e((string) $lastRow) ?></strong>
                of <strong><?= e((string) $total) ?></strong>
                <?= $total === 1 ? 'medicine' : 'medicines' ?>
            </p>

            <div class="results-meta__side">
                <?php if ($filterLabel !== ''): ?>
                    <p class="results-meta__filter">
                        <?= icon('filter') ?>
                        <?= e($filterLabel) ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($view === 'grid'): ?>
            <div class="medicine-grid">
                <?php foreach ($medicines as $medicine): ?>
                    <?php
                    $stock = stock_info($medicine['quantity']);
                    $expiry = expiry_info((string) $medicine['expiration_date']);
                    $viewUrl = url('medicine-view.php?id=' . (int) $medicine['id']);
                    $editUrl = url('medicine-edit.php?id=' . (int) $medicine['id']);
                    ?>
                    <article class="medicine-card">
                        <a class="medicine-card__media" href="<?= e($viewUrl) ?>" tabindex="-1" aria-hidden="true">
                            <?= medicine_image_markup($medicine, 'medicine-thumb--card') ?>
                        </a>
                        <div class="medicine-card__body">
                            <div class="medicine-card__topline">
                                <span class="badge badge--neutral"><?= e($medicine['category']) ?></span>
                                <span class="badge badge--<?= e($stock['tone']) ?>"><?= e($stock['label']) ?></span>
                            </div>
                            <h3 class="medicine-card__title">
                                <a href="<?= e($viewUrl) ?>"><?= e($medicine['name']) ?></a>
                            </h3>
                            <p class="medicine-card__generic"><?= e($medicine['generic_name']) ?></p>
                            <p class="medicine-card__dosage"><?= icon('pill') ?><span><?= e($medicine['dosage']) ?></span></p>

                            <div class="medicine-card__facts">
                                <div>
                                    <span class="medicine-card__fact-label">Price</span>
                                    <strong class="medicine-card__price"><?= e(format_price($medicine['price'])) ?></strong>
                                </div>
                                <div>
                                    <span class="medicine-card__fact-label">In stock</span>
                                    <strong><?= e((string) (int) $medicine['quantity']) ?></strong>
                                </div>
                                <div>
                                    <span class="medicine-card__fact-label">Expiry</span>
                                    <strong class="medicine-card__expiry-date"><?= e(format_date((string) $medicine['expiration_date'])) ?></strong>
                                    <span class="badge badge--<?= e($expiry['tone']) ?>"><?= e($expiry['label']) ?></span>
                                </div>
                            </div>

                            <div class="medicine-card__actions">
                                <a class="action-link" href="<?= e($viewUrl) ?>">
                                    <?= icon('eye') ?><span>View</span>
                                </a>
                                <?php if ($canManage): ?>
                                    <a class="action-link" href="<?= e($editUrl) ?>">
                                        <?= icon('edit') ?><span>Edit</span>
                                    </a>
                                    <form class="inline-form" method="post" action="<?= e(url('medicine-delete.php')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= e((string) (int) $medicine['id']) ?>">
                                        <button class="action-link action-link--danger" type="submit">
                                            <?= icon('trash') ?><span>Delete</span>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <caption class="sr-only">Medicine inventory with stock, price and expiration status</caption>
                    <thead>
                        <tr>
                            <th scope="col">Medicine</th>
                            <th scope="col">Category</th>
                            <th scope="col">Dosage</th>
                            <th scope="col">Stock</th>
                            <th scope="col">Price</th>
                            <th scope="col">Expiration</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($medicines as $medicine): ?>
                            <?php
                            $stock = stock_info($medicine['quantity']);
                            $expiry = expiry_info((string) $medicine['expiration_date']);
                            $viewUrl = url('medicine-view.php?id=' . (int) $medicine['id']);
                            $editUrl = url('medicine-edit.php?id=' . (int) $medicine['id']);
                            ?>
                            <tr>
                                <td data-label="Medicine">
                                    <div class="medicine-cell">
                                        <?= medicine_image_markup($medicine, 'medicine-thumb--table') ?>
                                        <span class="medicine-cell__text">
                                            <a href="<?= e($viewUrl) ?>"><?= e($medicine['name']) ?></a>
                                            <span><?= e($medicine['generic_name']) ?></span>
                                        </span>
                                    </div>
                                </td>
                                <td data-label="Category">
                                    <span class="badge badge--neutral"><?= e($medicine['category']) ?></span>
                                </td>
                                <td data-label="Dosage"><?= e($medicine['dosage']) ?></td>
                                <td data-label="Stock">
                                    <span class="stock-cell">
                                        <strong><?= e((string) (int) $medicine['quantity']) ?></strong>
                                        <span class="badge badge--<?= e($stock['tone']) ?>"><?= e($stock['label']) ?></span>
                                    </span>
                                </td>
                                <td data-label="Price" class="cell-price"><?= e(format_price($medicine['price'])) ?></td>
                                <td data-label="Expiration">
                                    <span class="expiry-cell">
                                        <span><?= e(format_date((string) $medicine['expiration_date'])) ?></span>
                                        <span class="badge badge--<?= e($expiry['tone']) ?>"><?= e($expiry['label']) ?></span>
                                    </span>
                                </td>
                                <td data-label="Actions">
                                    <div class="row-actions">
                                        <a class="action-link" href="<?= e($viewUrl) ?>">
                                            <?= icon('eye') ?><span>View</span>
                                        </a>
                                        <?php if ($canManage): ?>
                                            <a class="action-link" href="<?= e($editUrl) ?>">
                                                <?= icon('edit') ?><span>Edit</span>
                                            </a>
                                            <form class="inline-form" method="post" action="<?= e(url('medicine-delete.php')) ?>">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= e((string) (int) $medicine['id']) ?>">
                                                <button class="action-link action-link--danger" type="submit">
                                                    <?= icon('trash') ?><span>Delete</span>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="Inventory pages">
                <?php if ($page > 1): ?>
                    <a class="pagination__link" href="<?= e(inventory_url(['page' => $page - 1]) . '#inventory') ?>" rel="prev">
                        <?= icon('chevron-left') ?><span>Previous</span>
                    </a>
                <?php else: ?>
                    <span class="pagination__link is-disabled" aria-disabled="true">
                        <?= icon('chevron-left') ?><span>Previous</span>
                    </span>
                <?php endif; ?>

                <span class="pagination__status">Page <?= e((string) $page) ?> of <?= e((string) $totalPages) ?></span>

                <?php if ($page < $totalPages): ?>
                    <a class="pagination__link" href="<?= e(inventory_url(['page' => $page + 1]) . '#inventory') ?>" rel="next">
                        <span>Next</span><?= icon('chevron-right') ?>
                    </a>
                <?php else: ?>
                    <span class="pagination__link is-disabled" aria-disabled="true">
                        <span>Next</span><?= icon('chevron-right') ?>
                    </span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
