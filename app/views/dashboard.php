<?php
/** @var array<int, array<string, mixed>> $medicines */
/** @var array{total: int, low_stock: int, expiring: int, expired: int} $summary */
/** @var array{q: string, category: string, sort: string, dir: string, view: string} $filters */
/** @var int $page */
/** @var int $perPage */
/** @var int $total */
/** @var int $totalPages */

$isFiltered = $filters['q'] !== '' || $filters['category'] !== '';
$canManage = can_manage_inventory();
$firstRow = $total === 0 ? 0 : (($page - 1) * $perPage) + 1;
$lastRow = min($page * $perPage, $total);
$view = $filters['view'] === 'grid' ? 'grid' : 'list';

$sortOptions = [
    'name' => 'Medicine name',
    'category' => 'Category',
    'quantity' => 'Stock quantity',
    'price' => 'Price',
    'expiration_date' => 'Expiration date',
];
?>
<div class="page-head">
    <div class="page-head__text">
        <p class="eyebrow">Inventory overview</p>
        <h1>Medicines</h1>
        <p>Monitor stock, spot expiring medicines and keep records accurate.</p>
    </div>
    <?php if ($canManage): ?>
        <a class="btn btn--primary" href="<?= e(url('medicine-create.php')) ?>">
            <?= icon('plus') ?><span>Add medicine</span>
        </a>
    <?php endif; ?>
</div>

<section class="stats" aria-label="Inventory summary">
    <article class="stat-card stat-card--neutral">
        <span class="stat-card__icon" aria-hidden="true"><?= icon('box') ?></span>
        <div>
            <p class="stat-card__label">Total medicines</p>
            <p class="stat-card__value"><?= e((string) $summary['total']) ?></p>
            <p class="stat-card__hint">Items in the inventory</p>
        </div>
    </article>

    <article class="stat-card stat-card--warning">
        <span class="stat-card__icon" aria-hidden="true"><?= icon('alert') ?></span>
        <div>
            <p class="stat-card__label">Low stock</p>
            <p class="stat-card__value"><?= e((string) $summary['low_stock']) ?></p>
            <p class="stat-card__hint">10 or fewer in stock</p>
        </div>
    </article>

    <article class="stat-card stat-card--info">
        <span class="stat-card__icon" aria-hidden="true"><?= icon('calendar') ?></span>
        <div>
            <p class="stat-card__label">Expiring soon</p>
            <p class="stat-card__value"><?= e((string) $summary['expiring']) ?></p>
            <p class="stat-card__hint">Within the next 30 days</p>
        </div>
    </article>

    <article class="stat-card stat-card--danger">
        <span class="stat-card__icon" aria-hidden="true"><?= icon('clock') ?></span>
        <div>
            <p class="stat-card__label">Expired</p>
            <p class="stat-card__value"><?= e((string) $summary['expired']) ?></p>
            <p class="stat-card__hint">Past the expiration date</p>
        </div>
    </article>
</section>

<section class="inventory-panel" aria-labelledby="inventory-heading">
    <h2 class="sr-only" id="inventory-heading">Inventory list</h2>

    <form class="toolbar" method="get" action="<?= e(url('index.php')) ?>" role="search">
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
                <a class="btn btn--ghost" href="<?= e(url('index.php')) ?>">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($medicines === []): ?>
        <div class="empty-state">
            <span class="empty-state__icon" aria-hidden="true"><?= icon($isFiltered ? 'search' : 'pill') ?></span>
            <h2><?= $isFiltered ? 'No medicines match your filters' : 'No medicines yet' ?></h2>
            <?php if ($isFiltered): ?>
                <p>Try a different search term or category, or clear the filters to see the full inventory.</p>
                <a class="btn btn--secondary" href="<?= e(url('index.php')) ?>"><?= icon('x') ?> Clear filters</a>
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
                <?php if ($isFiltered): ?>
                    <p class="results-meta__filter">
                        <?= icon('filter') ?>
                        Filtered results
                    </p>
                <?php endif; ?>

                <div class="view-switch" role="group" aria-label="Inventory layout">
                    <a class="view-switch__option<?= $view === 'list' ? ' is-active' : '' ?>"
                       href="<?= e(inventory_url(['view' => 'list', 'page' => null])) ?>"
                       <?= $view === 'list' ? 'aria-current="true"' : '' ?>>
                        <?= icon('list') ?><span>List</span>
                    </a>
                    <a class="view-switch__option<?= $view === 'grid' ? ' is-active' : '' ?>"
                       href="<?= e(inventory_url(['view' => 'grid', 'page' => null])) ?>"
                       <?= $view === 'grid' ? 'aria-current="true"' : '' ?>>
                        <?= icon('grid') ?><span>Cards</span>
                    </a>
                </div>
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
                        <a class="medicine-card__media" href="<?= e($viewUrl) ?>" tabindex="-1">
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
                    <a class="pagination__link" href="<?= e(inventory_url(['page' => $page - 1])) ?>" rel="prev">
                        <?= icon('chevron-left') ?><span>Previous</span>
                    </a>
                <?php else: ?>
                    <span class="pagination__link is-disabled" aria-disabled="true">
                        <?= icon('chevron-left') ?><span>Previous</span>
                    </span>
                <?php endif; ?>

                <span class="pagination__status">Page <?= e((string) $page) ?> of <?= e((string) $totalPages) ?></span>

                <?php if ($page < $totalPages): ?>
                    <a class="pagination__link" href="<?= e(inventory_url(['page' => $page + 1])) ?>" rel="next">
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
