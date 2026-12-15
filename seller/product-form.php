<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/audit.php';

// M6 access control: only approved sellers may access /seller/*
requireSeller();

$pdo      = db();
$user     = currentUser();
$userId   = (int)($user['user_id'] ?? 0);
$sellerId = (int)($user['seller_id'] ?? 0);

if ($sellerId <= 0) {
    denyAccess();
}

const MAX_IMAGE_BYTES = 2 * 1024 * 1024; // 2 MB

// Fetch shop info for sub-navigation consistency
$shopStmt = $pdo->prepare(
    'SELECT shop_name, shop_verified FROM seller_profiles WHERE seller_id = ? LIMIT 1'
);
$shopStmt->execute([$sellerId]);
$shop = $shopStmt->fetch() ?: [
    'shop_name'     => $user['shop_name'] ?? 'My Shop',
    'shop_verified' => 0,
];

// -------------------------------------------------------------------------
// 1. Determine Mode (Add vs. Edit) & Enforce Strict Seller Ownership
// -------------------------------------------------------------------------
$rawId = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['product_id'] ?? '')
    : ($_GET['id'] ?? '');

$isEdit          = false;
$productId       = 0;
$existingProduct = null;

if ($rawId !== '') {
    $validatedId = filter_var($rawId, FILTER_VALIDATE_INT);
    if ($validatedId === false || $validatedId <= 0) {
        denyAccess();
    }

    $productId = (int)$validatedId;
    $isEdit    = true;

    $prodStmt = $pdo->prepare(
        'SELECT product_id, category_id, seller_id, product_name, description,
                product_price, product_stock, image, product_available, product_status
         FROM products
         WHERE product_id = ? AND seller_id = ?
         LIMIT 1'
    );
    $prodStmt->execute([$productId, $sellerId]);
    $existingProduct = $prodStmt->fetch();

    // Block editing if product does not exist or belongs to another seller
    if (!$existingProduct) {
        denyAccess();
    }
}

// Fetch active categories (plus existing category if editing a product in a seasonal/inactive category)
$currentCategoryId = $isEdit ? (int)$existingProduct['category_id'] : 0;
$catStmt = $pdo->prepare(
    'SELECT category_id, name, status_active
     FROM categories
     WHERE status_active = 1 OR category_id = ?
     ORDER BY name ASC'
);
$catStmt->execute([$currentCategoryId]);
$categories = $catStmt->fetchAll();

// Default sticky form values
$formData = [
    'product_name'      => $isEdit ? (string)$existingProduct['product_name'] : '',
    'category_id'       => $isEdit ? (string)$existingProduct['category_id'] : '',
    'product_available' => $isEdit ? (string)$existingProduct['product_available'] : '1',
    'product_price'     => $isEdit ? number_format((float)$existingProduct['product_price'], 2, '.', '') : '',
    'product_stock'     => $isEdit ? (string)$existingProduct['product_stock'] : '',
    'description'       => $isEdit ? (string)($existingProduct['description'] ?? '') : '',
];

$errors = [];

// -------------------------------------------------------------------------
// 2. Handle Form Submission (Server-Side Validation, Upload, DB & Audit)
// -------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle case where upload exceeds PHP post_max_size
    if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $errors['image'] = 'Uploaded file is too large. Maximum allowed image size is 2 MB.';
    } elseif (!csrf_check()) {
        $errors['general'] = 'Invalid or expired security token. Please refresh the page and try again.';
    } else {
        $formData['product_name']      = trim((string)($_POST['product_name'] ?? ''));
        $formData['category_id']       = trim((string)($_POST['category_id'] ?? ''));
        $formData['product_available'] = trim((string)($_POST['product_available'] ?? ''));
        $formData['product_price']     = trim((string)($_POST['product_price'] ?? ''));
        $formData['product_stock']     = trim((string)($_POST['product_stock'] ?? ''));
        $formData['description']       = trim((string)($_POST['description'] ?? ''));

        // A. Product Name: 3-100 chars, unique within its category (and seller shop)
        $nameLen = mb_strlen($formData['product_name'], 'UTF-8');
        if ($nameLen < 3 || $nameLen > 100) {
            $errors['product_name'] = 'Product name must be between 3 and 100 characters.';
        }

        // B. Category: must be a valid active category
        $categoryIdInt = filter_var($formData['category_id'], FILTER_VALIDATE_INT);
        $validCatIds   = array_map(static fn(array $c): int => (int)$c['category_id'], $categories);
        if ($categoryIdInt === false || !in_array((int)$categoryIdInt, $validCatIds, true)) {
            $errors['category_id'] = 'Please select a valid category.';
        } else {
            $categoryIdInt = (int)$categoryIdInt;
        }

        // Check product name uniqueness if name and category are valid
        if (!isset($errors['product_name']) && !isset($errors['category_id'])) {
            $catDupStmt = $pdo->prepare(
                'SELECT COUNT(*) FROM products
                 WHERE category_id = ? AND LOWER(product_name) = LOWER(?) AND product_id <> ?'
            );
            $catDupStmt->execute([$categoryIdInt, $formData['product_name'], $productId]);
            if ((int)$catDupStmt->fetchColumn() > 0) {
                $errors['product_name'] = 'A product with this name already exists in the selected category.';
            } else {
                $sellerDupStmt = $pdo->prepare(
                    'SELECT COUNT(*) FROM products
                     WHERE seller_id = ? AND LOWER(product_name) = LOWER(?) AND product_id <> ?'
                );
                $sellerDupStmt->execute([$sellerId, $formData['product_name'], $productId]);
                if ((int)$sellerDupStmt->fetchColumn() > 0) {
                    $errors['product_name'] = 'You already have another product with this name in your shop.';
                }
            }
        }

        // C. Availability: 1 (Active) or 0 (Inactive)
        if ($formData['product_available'] !== '1' && $formData['product_available'] !== '0') {
            $errors['product_available'] = 'Please choose Active or Inactive availability.';
        }
        $availInt = (int)$formData['product_available'];

        // D. Price (RM): 0.01 - 99,999.99, max 2 decimal places
        if (!preg_match('/^\d+(\.\d{1,2})?$/', $formData['product_price'])) {
            $errors['product_price'] = 'Enter a valid price with up to 2 decimal places (e.g. 40.00).';
        } else {
            $priceFloat = (float)$formData['product_price'];
            if ($priceFloat < 0.01 || $priceFloat > 99999.99) {
                $errors['product_price'] = 'Price must be between RM 0.01 and RM 99,999.99.';
            }
        }

        // E. Stock Quantity: whole number 0 - 9,999
        if (!preg_match('/^\d+$/', $formData['product_stock'])) {
            $errors['product_stock'] = 'Stock quantity must be a whole number (0 to 9,999).';
        } else {
            $stockInt = (int)$formData['product_stock'];
            if ($stockInt < 0 || $stockInt > 9999) {
                $errors['product_stock'] = 'Stock quantity must be between 0 and 9,999.';
            }
        }

        // F. Description: 20 - 1,000 characters (Section 5 rule)
        $descLen = mb_strlen($formData['description'], 'UTF-8');
        if ($descLen < 20 || $descLen > 1000) {
            $errors['description'] = 'Description must be between 20 and 1,000 characters.';
        }

        // G. Product Image: JPG, PNG or WebP checked by content, max 2 MB, renamed on server
        $newImageFilename = null;
        $uploadedTmpPath  = null;
        $fileInfo         = $_FILES['image'] ?? null;
        $hasUpload        = is_array($fileInfo) && ($fileInfo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if (!$isEdit && !$hasUpload) {
            $errors['image'] = 'Product image is required (JPG, PNG, or WebP, max 2 MB).';
        } elseif ($hasUpload) {
            $uploadErr = (int)$fileInfo['error'];
            if ($uploadErr === UPLOAD_ERR_INI_SIZE || $uploadErr === UPLOAD_ERR_FORM_SIZE) {
                $errors['image'] = 'Image file exceeds the 2 MB maximum limit.';
            } elseif ($uploadErr !== UPLOAD_ERR_OK) {
                $errors['image'] = 'Image upload failed. Please try selecting the file again.';
            } elseif ((int)$fileInfo['size'] <= 0 || (int)$fileInfo['size'] > MAX_IMAGE_BYTES) {
                $errors['image'] = 'Image must be between 1 byte and 2 MB.';
            } else {
                $tmpPath = (string)$fileInfo['tmp_name'];
                $finfo   = new finfo(FILEINFO_MIME_TYPE);
                $mime    = $finfo->file($tmpPath);

                $allowedMimes = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp',
                ];

                if (!is_string($mime) || !isset($allowedMimes[$mime]) || @getimagesize($tmpPath) === false) {
                    $errors['image'] = 'Invalid image format. Only genuine JPG, PNG, or WebP images are allowed.';
                } else {
                    $ext              = $allowedMimes[$mime];
                    $newImageFilename = 'prod_' . bin2hex(random_bytes(12)) . '.' . $ext;
                    $uploadedTmpPath  = $tmpPath;
                }
            }
        }

        // -----------------------------------------------------------------
        // 3. Save to Database + Write Audit Log
        // -----------------------------------------------------------------
        if (empty($errors)) {
            $uploadDir     = dirname(__DIR__) . '/uploads';
            $movedFilePath = null;

            try {
                if ($newImageFilename !== null && $uploadedTmpPath !== null) {
                    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                        throw new RuntimeException('Unable to prepare uploads directory.');
                    }
                    $movedFilePath = $uploadDir . '/' . $newImageFilename;
                    if (!move_uploaded_file($uploadedTmpPath, $movedFilePath)) {
                        throw new RuntimeException('Failed to store uploaded product image.');
                    }
                }

                $pdo->beginTransaction();

                $formattedPrice = number_format((float)$formData['product_price'], 2, '.', '');
                $finalImage     = $newImageFilename ?? ($isEdit ? ($existingProduct['image'] ?? null) : null);

                if ($isEdit) {
                    $updStmt = $pdo->prepare(
                        "UPDATE products
                         SET category_id       = ?,
                             product_name      = ?,
                             description       = ?,
                             product_price     = ?,
                             product_stock     = ?,
                             image             = ?,
                             product_available = ?,
                             product_status    = 'pending'
                         WHERE product_id = ? AND seller_id = ?"
                    );
                    $updStmt->execute([
                        $categoryIdInt,
                        $formData['product_name'],
                        $formData['description'],
                        $formattedPrice,
                        $stockInt,
                        $finalImage,
                        $availInt,
                        $productId,
                        $sellerId,
                    ]);

                    // Log field-level edits in audit_logs (especially price, stock & status)
                    $oldPrice = number_format((float)$existingProduct['product_price'], 2, '.', '');
                    if ($oldPrice !== $formattedPrice) {
                        logAudit($pdo, $userId, 'product', $productId, 'product_price', $oldPrice, $formattedPrice);
                    }

                    $oldStock = (int)$existingProduct['product_stock'];
                    if ($oldStock !== $stockInt) {
                        logAudit($pdo, $userId, 'product', $productId, 'product_stock', (string)$oldStock, (string)$stockInt);
                    }

                    $oldAvail = (int)$existingProduct['product_available'];
                    if ($oldAvail !== $availInt) {
                        logAudit($pdo, $userId, 'product', $productId, 'product_available', (string)$oldAvail, (string)$availInt);
                    }

                    if ((string)$existingProduct['product_name'] !== $formData['product_name']) {
                        logAudit($pdo, $userId, 'product', $productId, 'product_name', (string)$existingProduct['product_name'], $formData['product_name']);
                    }

                    if ((int)$existingProduct['category_id'] !== $categoryIdInt) {
                        logAudit($pdo, $userId, 'product', $productId, 'category_id', (string)$existingProduct['category_id'], (string)$categoryIdInt);
                    }

                    $oldStatus = (string)$existingProduct['product_status'];
                    if ($oldStatus !== 'pending') {
                        logAudit($pdo, $userId, 'product', $productId, 'product_status', $oldStatus, 'pending');
                    }

                    $pdo->commit();

                    // Remove superseded image file after successful commit
                    if ($newImageFilename !== null && !empty($existingProduct['image'])) {
                        $oldSafeFile = basename((string)$existingProduct['image']);
                        $oldDiskPath = $uploadDir . '/' . $oldSafeFile;
                        if ($oldSafeFile !== $newImageFilename && is_file($oldDiskPath)) {
                            @unlink($oldDiskPath);
                        }
                    }

                    $_SESSION['seller_flash'] = [
                        'type'    => 'success',
                        'message' => sprintf(
                            'Product "%s" has been updated and set to PENDING for admin approval.',
                            $formData['product_name']
                        ),
                    ];
                } else {
                    $insStmt = $pdo->prepare(
                        "INSERT INTO products
                            (category_id, seller_id, product_name, description, product_price,
                             product_stock, image, product_available, product_status)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
                    );
                    $insStmt->execute([
                        $categoryIdInt,
                        $sellerId,
                        $formData['product_name'],
                        $formData['description'],
                        $formattedPrice,
                        $stockInt,
                        $finalImage,
                        $availInt,
                    ]);

                    $createdId = (int)$pdo->lastInsertId();
                    logAudit($pdo, $userId, 'product', $createdId, 'created', null, $formData['product_name']);

                    $pdo->commit();

                    $_SESSION['seller_flash'] = [
                        'type'    => 'success',
                        'message' => sprintf(
                            'Product "%s" has been created and submitted as PENDING for admin approval.',
                            $formData['product_name']
                        ),
                    ];
                }

                header('Location: products.php');
                exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($movedFilePath !== null && is_file($movedFilePath)) {
                    @unlink($movedFilePath);
                }
                error_log('[SarawakianRoots][seller/product-form] ' . $e->getMessage());
                $errors['general'] = 'Unable to save the product right now. Please verify your inputs and try again.';
            }
        }
    }
}

// Existing image preview helper when editing
$currentImgFile = ($isEdit && !empty($existingProduct['image'])) ? basename((string)$existingProduct['image']) : '';
$hasCurrentImg  = $currentImgFile !== '' && is_file(dirname(__DIR__) . '/uploads/' . $currentImgFile);

$basePath  = '..';
$pageTitle = ($isEdit ? 'Edit Product' : 'Add New Product') . ' | Sarawakian Roots';
require_once __DIR__ . '/../includes/header.php';
?>

<style>
    .seller-subnav {
        background: var(--cream);
        border-bottom: 1px solid var(--line);
    }
    .seller-tab {
        display: inline-block;
        padding: .85rem 1rem;
        font-weight: 600;
        font-size: .92rem;
        color: var(--muted);
        text-decoration: none;
        border-bottom: 3px solid transparent;
        transition: color .15s ease, border-color .15s ease;
    }
    .seller-tab:hover {
        color: var(--forest);
    }
    .seller-tab.active {
        color: var(--forest);
        border-bottom-color: var(--forest);
    }
    .pending-notice {
        border: 2px dashed #c27a43;
        background: #fff8f1;
        border-radius: .9rem;
        color: #7c4418;
    }
    .form-card {
        border: 1px solid var(--line);
        border-radius: 1rem;
        background: #fff;
        padding: 1.75rem;
    }
    .image-preview-box {
        width: 140px;
        height: 140px;
        border: 1px dashed #cbd2cb;
        border-radius: .85rem;
        background: var(--cream);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        color: var(--muted);
        text-align: center;
        flex-shrink: 0;
    }
    .image-preview-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .btn-forest {
        background: var(--forest);
        border-color: var(--forest);
        color: #fff;
    }
    .btn-forest:hover {
        background: var(--forest-dark);
        border-color: var(--forest-dark);
        color: #fff;
    }
</style>

<!-- Seller Centre Sub-Navigation -->
<div class="seller-subnav">
    <div class="container d-flex flex-wrap align-items-center justify-content-between gap-2">
        <nav aria-label="Seller Centre navigation" class="d-flex align-items-center gap-1">
            <a class="seller-tab" href="index.php">Dashboard</a>
            <a class="seller-tab active" href="products.php" aria-current="page">My Products</a>
            <a class="seller-tab" href="orders.php">Seller Orders</a>
        </nav>
        <div class="d-flex align-items-center gap-2 py-2">
            <span class="small text-muted d-none d-sm-inline">
                Shop: <strong class="text-dark"><?= e($shop['shop_name']) ?></strong>
            </span>
            <?php if ((int)$shop['shop_verified'] === 1): ?>
                <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle">Verified Shop</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<main id="main-content" class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-9">
            <!-- Back Link (matches wireframe "< Back to My Products") -->
            <div class="mb-3">
                <a href="products.php" class="text-link">&lsaquo; Back to My Products</a>
            </div>

            <div class="section-heading mb-3">
                <div>
                    <p class="eyebrow mb-1">Seller Centre</p>
                    <h1 class="h3 fw-bold mb-0"><?= $isEdit ? 'Edit Product' : 'Add New Product' ?></h1>
                </div>
                <?php if ($isEdit): ?>
                    <span class="badge rounded-pill bg-light text-dark border">
                        Current Status: <?= e(ucfirst((string)$existingProduct['product_status'])) ?>
                    </span>
                <?php endif; ?>
            </div>

            <!-- Wireframe Dashed Notice Banner -->
            <div class="pending-notice p-3 mb-4 d-flex align-items-start gap-2" role="status">
                <span class="fw-bold" aria-hidden="true">!</span>
                <div class="small">
                    <strong>Approval Notice:</strong> Saving a new or edited product sets its status to
                    <strong>PENDING</strong> for admin approval before it becomes visible to buyers.
                </div>
            </div>

            <?php if (!empty($errors['general'])): ?>
                <div class="alert alert-danger" role="alert">
                    <?= e($errors['general']) ?>
                </div>
            <?php endif; ?>

            <!-- Product Form Card -->
            <form method="post"
                  action="product-form.php<?= $isEdit ? '?id=' . $productId : '' ?>"
                  enctype="multipart/form-data"
                  class="form-card"
                  id="productForm"
                  novalidate>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <?php if ($isEdit): ?>
                    <input type="hidden" name="product_id" value="<?= $productId ?>">
                <?php endif; ?>

                <!-- 1. Product Name -->
                <div class="mb-3">
                    <label for="product_name" class="form-label fw-semibold">
                        Product Name* <span class="fw-normal text-muted small">(3–100 chars, unique in category)</span>
                    </label>
                    <input type="text"
                           class="form-control <?= isset($errors['product_name']) ? 'is-invalid' : '' ?>"
                           id="product_name"
                           name="product_name"
                           value="<?= e($formData['product_name']) ?>"
                           minlength="3"
                           maxlength="100"
                           placeholder="e.g. Buah Dabai"
                           required>
                    <div class="invalid-feedback">
                        <?= e($errors['product_name'] ?? 'Product name must be between 3 and 100 characters.') ?>
                    </div>
                </div>

                <!-- 2. Category & Availability Row -->
                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-7">
                        <label for="category_id" class="form-label fw-semibold">Category*</label>
                        <select class="form-select <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>"
                                id="category_id"
                                name="category_id"
                                required>
                            <option value="">-- Select a category --</option>
                            <?php foreach ($categories as $cat): ?>
                                <?php $cid = (string)$cat['category_id']; ?>
                                <option value="<?= e($cid) ?>" <?= $formData['category_id'] === $cid ? 'selected' : '' ?>>
                                    <?= e($cat['name']) ?><?= (int)$cat['status_active'] === 0 ? ' (Inactive)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">
                            <?= e($errors['category_id'] ?? 'Please choose a product category.') ?>
                        </div>
                    </div>

                    <div class="col-12 col-md-5">
                        <span class="form-label fw-semibold d-block">Availability*</span>
                        <div class="pt-1">
                            <div class="form-check form-check-inline">
                                <input class="form-check-input <?= isset($errors['product_available']) ? 'is-invalid' : '' ?>"
                                       type="radio"
                                       name="product_available"
                                       id="avail_active"
                                       value="1"
                                       <?= $formData['product_available'] === '1' ? 'checked' : '' ?>
                                       required>
                                <label class="form-check-label" for="avail_active">Active</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input <?= isset($errors['product_available']) ? 'is-invalid' : '' ?>"
                                       type="radio"
                                       name="product_available"
                                       id="avail_inactive"
                                       value="0"
                                       <?= $formData['product_available'] === '0' ? 'checked' : '' ?>
                                       required>
                                <label class="form-check-label" for="avail_inactive">Inactive</label>
                            </div>
                        </div>
                        <?php if (isset($errors['product_available'])): ?>
                            <div class="text-danger small mt-1"><?= e($errors['product_available']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 3. Price (RM) & Stock Quantity Row -->
                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label for="product_price" class="form-label fw-semibold">
                            Price (RM)* <span class="fw-normal text-muted small">(0.01 – 99,999.99)</span>
                        </label>
                        <input type="number"
                               class="form-control <?= isset($errors['product_price']) ? 'is-invalid' : '' ?>"
                               id="product_price"
                               name="product_price"
                               value="<?= e($formData['product_price']) ?>"
                               min="0.01"
                               max="99999.99"
                               step="0.01"
                               placeholder="40.00"
                               required>
                        <div class="invalid-feedback">
                            <?= e($errors['product_price'] ?? 'Enter a valid price between RM 0.01 and RM 99,999.99.') ?>
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="product_stock" class="form-label fw-semibold">
                            Stock Quantity* <span class="fw-normal text-muted small">(0 – 9,999)</span>
                        </label>
                        <input type="number"
                               class="form-control <?= isset($errors['product_stock']) ? 'is-invalid' : '' ?>"
                               id="product_stock"
                               name="product_stock"
                               value="<?= e($formData['product_stock']) ?>"
                               min="0"
                               max="9999"
                               step="1"
                               placeholder="15"
                               required>
                        <div class="invalid-feedback">
                            <?= e($errors['product_stock'] ?? 'Stock must be a whole number from 0 to 9,999.') ?>
                        </div>
                    </div>
                </div>

                <!-- 4. Description -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <label for="description" class="form-label fw-semibold mb-1">
                            Description* <span class="fw-normal text-muted small">(20–1,000 chars)</span>
                        </label>
                        <span class="small text-muted" id="desc-counter">
                            <?= mb_strlen($formData['description'], 'UTF-8') ?> / 1000
                        </span>
                    </div>
                    <textarea class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                              id="description"
                              name="description"
                              rows="4"
                              minlength="20"
                              maxlength="1000"
                              placeholder="Describe the Sarawak craft or local product, materials, origin, and dimensions..."
                              required><?= e($formData['description']) ?></textarea>
                    <div class="invalid-feedback">
                        <?= e($errors['description'] ?? 'Description must be between 20 and 1,000 characters.') ?>
                    </div>
                </div>

                <!-- 5. Product Image + Preview Box -->
                <div class="mb-4">
                    <label for="image" class="form-label fw-semibold">
                        Product Image<?= $isEdit ? '' : '*' ?>
                        <span class="fw-normal text-muted small">(JPG, PNG, WebP | Max 2 MB)</span>
                    </label>

                    <div class="d-flex flex-column flex-sm-row align-items-start gap-3">
                        <div class="image-preview-box" id="imagePreviewBox">
                            <?php if ($hasCurrentImg): ?>
                                <img src="../uploads/<?= e($currentImgFile) ?>"
                                     alt="Current product image"
                                     id="imagePreviewEl">
                            <?php else: ?>
                                <span class="small fw-semibold px-2" id="imagePlaceholderText">
                                    <?= $isEdit ? '[No Image Set]' : '[Image Preview]' ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="flex-grow-1 w-100">
                            <input type="file"
                                   class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>"
                                   id="image"
                                   name="image"
                                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                   <?= $isEdit ? '' : 'required' ?>>
                            <div class="invalid-feedback">
                                <?= e($errors['image'] ?? 'Please upload a JPG, PNG, or WebP image (max 2 MB).') ?>
                            </div>
                            <div class="form-text">
                                <?= $isEdit
                                    ? 'Leave empty to keep your current image, or upload a new file to replace it.'
                                    : 'Uploaded images are verified and renamed automatically by the server.' ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 6. Cancel & Submit Buttons (matches wireframe bottom-right) -->
                <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                    <a href="products.php" class="btn btn-outline-secondary px-4">Cancel</a>
                    <button type="submit" class="btn btn-forest px-4">Submit</button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form         = document.getElementById('productForm');
    const descInput    = document.getElementById('description');
    const descCounter  = document.getElementById('desc-counter');
    const imageInput   = document.getElementById('image');
    const previewBox   = document.getElementById('imagePreviewBox');
    const isEditMode   = <?= $isEdit ? 'true' : 'false' ?>;
    const MAX_BYTES    = <?= MAX_IMAGE_BYTES ?>;
    const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp'];

    // Live character counter for description
    descInput?.addEventListener('input', () => {
        const len = descInput.value.length;
        if (descCounter) {
            descCounter.textContent = `${len} / 1000`;
        }
    });

    // Client-side image preview & size/type check
    imageInput?.addEventListener('change', () => {
        imageInput.setCustomValidity('');
        const file = imageInput.files?.[0];
        if (!file) {
            return;
        }

        if (!ALLOWED_MIME.includes(file.type)) {
            imageInput.setCustomValidity('Only JPG, PNG, or WebP images are allowed.');
            imageInput.classList.add('is-invalid');
            return;
        }

        if (file.size > MAX_BYTES) {
            imageInput.setCustomValidity('Image must be 2 MB or smaller.');
            imageInput.classList.add('is-invalid');
            return;
        }

        imageInput.classList.remove('is-invalid');
        const reader = new FileReader();
        reader.onload = (e) => {
            if (previewBox && typeof e.target?.result === 'string') {
                previewBox.innerHTML = '';
                const img = document.createElement('img');
                img.src = e.target.result;
                img.alt = 'Selected product preview';
                previewBox.appendChild(img);
            }
        };
        reader.readAsDataURL(file);
    });

    // Client-side validation matching Section 5 rules
    form?.addEventListener('submit', (event) => {
        const nameEl  = document.getElementById('product_name');
        const priceEl = document.getElementById('product_price');
        const stockEl = document.getElementById('product_stock');

        nameEl?.setCustomValidity('');
        priceEl?.setCustomValidity('');
        stockEl?.setCustomValidity('');
        descInput?.setCustomValidity('');

        const trimmedName = (nameEl?.value || '').trim();
        if (trimmedName.length < 3 || trimmedName.length > 100) {
            nameEl?.setCustomValidity('Product name must be 3 to 100 characters.');
        }

        const priceVal = priceEl?.value || '';
        const priceNum = Number(priceVal);
        if (!/^\d+(\.\d{1,2})?$/.test(priceVal) || priceNum < 0.01 || priceNum > 99999.99) {
            priceEl?.setCustomValidity('Price must be between 0.01 and 99,999.99 (max 2 decimal places).');
        }

        const stockVal = stockEl?.value || '';
        const stockNum = Number(stockVal);
        if (!/^\d+$/.test(stockVal) || !Number.isInteger(stockNum) || stockNum < 0 || stockNum > 9999) {
            stockEl?.setCustomValidity('Stock must be a whole number between 0 and 9,999.');
        }

        const trimmedDesc = (descInput?.value || '').trim();
        if (trimmedDesc.length < 20 || trimmedDesc.length > 1000) {
            descInput?.setCustomValidity('Description must be 20 to 1,000 characters.');
        }

        if (!isEditMode && (!imageInput?.files || imageInput.files.length === 0)) {
            imageInput?.setCustomValidity('Please select a JPG, PNG, or WebP image (max 2 MB).');
        }

        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        form.classList.add('was-validated');
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>