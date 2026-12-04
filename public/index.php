<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

require_login();

$perPage = 10;

$search = mb_substr(get_string('q'), 0, 100);
$category = get_string('category');
if (!in_array($category, MEDICINE_CATEGORIES, true)) {
    $category = '';
}

$view = get_string('view', 'list') === 'grid' ? 'grid' : 'list';
$scope = get_string('scope') === 'all' ? 'all' : '';
$stock = get_string('stock') === 'low' ? 'low' : '';
$expiry = get_string('expiry') === 'alerts' ? 'alerts' : '';

$sortMap = [
    'name' => 'name',
    'category' => 'category',
    'quantity' => 'quantity',
    'price' => 'price',
    'expiration_date' => 'expiration_date',
];
$sort = get_string('sort', 'name');
if (!isset($sortMap[$sort])) {
    $sort = 'name';
}

$dir = strtolower(get_string('dir', 'asc'));
$dir = $dir === 'desc' ? 'desc' : 'asc';

$page = filter_var(get_string('page', '1'), FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 100000],
]);
$page = $page === false ? 1 : (int) $page;

$where = [];
$params = [];

if ($search !== '') {
    $like = '%' . mb_strtolower($search) . '%';
    $where[] = '(LOWER(name) LIKE :q_name OR LOWER(generic_name) LIKE :q_generic '
        . 'OR LOWER(category) LIKE :q_category OR LOWER(description) LIKE :q_description)';
    $params['q_name'] = $like;
    $params['q_generic'] = $like;
    $params['q_category'] = $like;
    $params['q_description'] = $like;
}

if ($category !== '') {
    $where[] = 'category = :category';
    $params['category'] = $category;
}

if ($stock === 'low') {
    $where[] = 'quantity <= 10';
}

if ($expiry === 'alerts') {
    $where[] = 'expiration_date <= :expiry_soon';
    $params['expiry_soon'] = date('Y-m-d', strtotime('+30 days'));
}

$whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

$countStatement = db()->prepare('SELECT COUNT(*) FROM medicines' . $whereSql);
$countStatement->execute($params);
$total = (int) $countStatement->fetchColumn();

$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$orderBy = $sortMap[$sort] . ' ' . strtoupper($dir) . ', id ' . strtoupper($dir);

$query = 'SELECT * FROM medicines' . $whereSql
    . ' ORDER BY ' . $orderBy
    . ' LIMIT ' . $perPage . ' OFFSET ' . $offset;

$statement = db()->prepare($query);
$statement->execute($params);
$medicines = $statement->fetchAll();

$summary = medicine_summary();
$categoryCounts = medicine_category_counts();

if ($stock === 'low') {
    $pageTitle = 'Low stock';
    $activeNav = 'low-stock';
} elseif ($expiry === 'alerts') {
    $pageTitle = 'Expiry alerts';
    $activeNav = 'expiry';
} elseif ($scope === 'all') {
    $pageTitle = 'All medicines';
    $activeNav = 'medicines';
} else {
    $pageTitle = 'Dashboard';
    $activeNav = 'dashboard';
}

$breadcrumb = [
    ['label' => $pageTitle === 'Dashboard' ? 'Home' : 'Dashboard', 'url' => url('index.php')],
    ['label' => $pageTitle],
];

render_page('dashboard', [
    'pageTitle' => $pageTitle,
    'activeNav' => $activeNav,
    'breadcrumb' => $breadcrumb,
    'medicines' => $medicines,
    'summary' => $summary,
    'categoryCounts' => $categoryCounts,
    'filters' => [
        'q' => $search,
        'category' => $category,
        'sort' => $sort,
        'dir' => $dir,
        'view' => $view,
        'scope' => $scope,
        'stock' => $stock,
        'expiry' => $expiry,
    ],
    'page' => $page,
    'perPage' => $perPage,
    'total' => $total,
    'totalPages' => $totalPages,
]);
