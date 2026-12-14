<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

function catalogueFrom(): string
{
    return " FROM products p
        JOIN categories c ON c.category_id = p.category_id
        JOIN seller_profiles s ON s.seller_id = p.seller_id
        JOIN users u ON u.user_id = s.user_id ";
}

function catalogueVisible(): string
{
    return "p.product_status = 'approved' AND p.product_available = 1
        AND c.status_active = 1 AND s.verification_status = 'approved'
        AND u.user_status = 'active'";
}

function catalogueSelect(): string
{
    return 'SELECT p.product_id, p.product_name, p.description, p.product_price,
        p.product_stock, p.image, p.category_id, c.name AS category_name,
        s.seller_id, s.shop_name, s.user_id AS seller_user_id';
}

function catalogueRows(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function catalogueOptions(): array
{
    $categories = catalogueRows('SELECT category_id, name FROM categories WHERE status_active = 1 ORDER BY name');
    $sellers = catalogueRows("SELECT s.seller_id, s.shop_name, s.description
        FROM seller_profiles s JOIN users u ON u.user_id = s.user_id
        WHERE s.verification_status = 'approved' AND u.user_status = 'active'
        ORDER BY s.shop_name");
    return [$categories, $sellers];
}

function catalogueFilters(array $input): array
{
    $q = $input['q'] ?? '';
    if (!is_string($q) || strlen($q) > 120) {
        throw new InvalidArgumentException('Search must be at most 120 characters.');
    }
    $filters = ['q' => trim($q)];
    foreach (['category', 'seller', 'page'] as $key) {
        $value = $input[$key] ?? '';
        if ($value === '') {
            $filters[$key] = $key === 'page' ? 1 : null;
            continue;
        }
        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        if ($number === false) {
            throw new InvalidArgumentException('Invalid ' . $key . '.');
        }
        $filters[$key] = $number;
    }
    foreach (['min', 'max'] as $key) {
        $value = $input[$key] ?? '';
        if (!is_string($value) || ($value !== '' && !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $value))) {
            throw new InvalidArgumentException('Enter a valid non-negative price with up to two decimal places.');
        }
        $filters[$key] = $value === '' ? null : $value;
    }
    if ($filters['min'] !== null && $filters['max'] !== null && (float)$filters['min'] > (float)$filters['max']) {
        throw new InvalidArgumentException('Minimum price cannot exceed maximum price.');
    }
    $sort = $input['sort'] ?? 'latest';
    if (!is_string($sort) || !in_array($sort, ['latest', 'price_asc', 'price_desc', 'name'], true)) {
        throw new InvalidArgumentException('Invalid sorting option.');
    }
    $filters['sort'] = $sort;
    return $filters;
}

function catalogueSearch(array $filters): array
{
    $where = [catalogueVisible()];
    $params = [];
    if ($filters['q'] !== '') {
        // Escape LIKE wildcards so a search is interpreted as a literal phrase.
        $term = '%' . strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $where[] = "(p.product_name LIKE ? ESCAPE '!' OR p.description LIKE ? ESCAPE '!'
            OR c.name LIKE ? ESCAPE '!' OR s.shop_name LIKE ? ESCAPE '!')";
        array_push($params, $term, $term, $term, $term);
    }
    foreach (['category' => 'p.category_id', 'seller' => 'p.seller_id',
        'min' => 'p.product_price >=', 'max' => 'p.product_price <='] as $key => $column) {
        if ($filters[$key] !== null) {
            $where[] = $column . (in_array($key, ['category', 'seller'], true) ? ' = ?' : ' ?');
            $params[] = $filters[$key];
        }
    }
    $from = catalogueFrom() . ' WHERE ' . implode(' AND ', $where);
    $count = db()->prepare('SELECT COUNT(*)' . $from);
    $count->execute($params);
    $total = (int)$count->fetchColumn();
    $perPage = 9;
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min($filters['page'], $pages);
    $sorts = [
        'latest' => 'p.posted_at DESC, p.product_id DESC',
        'price_asc' => 'p.product_price ASC, p.product_id ASC',
        'price_desc' => 'p.product_price DESC, p.product_id ASC',
        'name' => 'p.product_name ASC, p.product_id ASC',
    ];
    $stmt = db()->prepare(catalogueSelect() . $from . ' ORDER BY ' . $sorts[$filters['sort']] . ' LIMIT ? OFFSET ?');
    foreach ($params as $i => $param) {
        $stmt->bindValue($i + 1, $param, is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(count($params) + 1, $perPage, PDO::PARAM_INT);
    $stmt->bindValue(count($params) + 2, ($page - 1) * $perPage, PDO::PARAM_INT);
    $stmt->execute();
    return ['products' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
}

function catalogueProduct(int $id): ?array
{
    $rows = catalogueRows(catalogueSelect() . catalogueFrom() . ' WHERE ' . catalogueVisible() . ' AND p.product_id = ?', [$id]);
    return $rows[0] ?? null;
}

function catalogueImage(?string $image): ?string
{
    if ($image === null || $image === '') {
        return null;
    }
    // Only permit local raster images from the existing image directories.
    $path = ltrim(str_replace('\\', '/', $image), '/');
    if (!str_contains($path, '/')) {
        $path = 'uploads/' . $path;
    }
    if (!preg_match('~^(?:uploads|assets/images)/[A-Za-z0-9_./ -]+\.(?:jpg|jpeg|png|webp|gif)$~iD', $path)
        || in_array('..', explode('/', $path), true)
        || !is_file(dirname(__DIR__) . '/' . $path)) {
        return null;
    }
    return app_url(implode('/', array_map('rawurlencode', explode('/', $path))));
}

function catalogueSymbol(string $category): string
{
    return match ($category) {
        'Food & Snacks' => '&#127857;',
        'Handicrafts' => '&#129525;',
        'Fashion' => '&#128717;',
        'Souvenir' => '&#127873;',
        default => '&#127807;',
    };
}

