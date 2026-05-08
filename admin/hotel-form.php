<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/media.php';
require_role('admin');

$pdo = get_pdo();
$edit_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_POST, 'hotel_id', FILTER_VALIDATE_INT);
$is_edit = (bool) $edit_id;
$hotel = null;
$errors = [];
$valid_countries = ['United States', 'France', 'UAE', 'Japan', 'United Kingdom'];
$hotel_gallery = [];

if ($is_edit) {
    $stmt = $pdo->prepare("SELECT * FROM hotels WHERE id = ?");
    $stmt->execute([$edit_id]);
    $hotel = $stmt->fetch();
    if (!$hotel) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Hotel not found.'];
        redirect_to(BASE_URL . '/admin/hotels.php');
    }

    $galleryStmt = $pdo->prepare("SELECT id, image_path FROM hotel_images WHERE hotel_id = ? ORDER BY id");
    $galleryStmt->execute([$edit_id]);
    $hotel_gallery = $galleryStmt->fetchAll();
}

$page_title = ($is_edit ? 'Edit Hotel' : 'Add Hotel') . ' - LuxStay Admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $star_rating = (int) ($_POST['star_rating'] ?? 3);
    $status = trim($_POST['status'] ?? 'active');
    $delete_gallery_ids = array_map('intval', $_POST['delete_gallery'] ?? []);

    if ($name === '') {
        $errors[] = 'Hotel name is required.';
    }
    if (!in_array($country, $valid_countries, true)) {
        $errors[] = 'Please select a valid country.';
    }
    if ($city === '') {
        $errors[] = 'City is required.';
    }
    if ($star_rating < 1 || $star_rating > 5) {
        $errors[] = 'Star rating must be between 1 and 5.';
    }
    if (!in_array($status, ['active', 'inactive'], true)) {
        $errors[] = 'Invalid status.';
    }

    $image_filename = $is_edit ? ($hotel['image'] ?? null) : null;
    $old_main_image = $is_edit ? ($hotel['image'] ?? null) : null;

    if (!empty($_FILES['image']['name'])) {
        $error = '';
        $processed = process_resized_upload(
            $_FILES['image'],
            HOTEL_UPLOAD_PATH,
            'hotel',
            1200,
            800,
            3 * 1024 * 1024,
            $error
        );
        if ($processed === null) {
            $errors[] = $error;
        } else {
            $image_filename = $processed;
        }
    }

    $new_gallery_images = [];
    if (!empty($_FILES['gallery_images']['name'][0] ?? '')) {
        $new_gallery_images = process_multi_uploads(
            $_FILES['gallery_images'],
            HOTEL_UPLOAD_PATH,
            'hotel_gallery',
            1200,
            800,
            3 * 1024 * 1024,
            $errors
        );
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            if ($is_edit) {
                $pdo->prepare(
                    "UPDATE hotels
                     SET name=?, country=?, city=?, address=?, description=?, star_rating=?, status=?, image=?
                     WHERE id=?"
                )->execute([$name, $country, $city, $address, $description, $star_rating, $status, $image_filename, $edit_id]);
                $hotel_id = $edit_id;
            } else {
                $pdo->prepare(
                    "INSERT INTO hotels (name, country, city, address, description, star_rating, status, image)
                     VALUES (?,?,?,?,?,?,?,?)"
                )->execute([$name, $country, $city, $address, $description, $star_rating, $status, $image_filename]);
                $hotel_id = (int) $pdo->lastInsertId();
            }

            if (!empty($delete_gallery_ids) && $hotel_id) {
                $deleteStmt = $pdo->prepare("SELECT id, image_path FROM hotel_images WHERE hotel_id = ? AND id = ?");
                $removeStmt = $pdo->prepare("DELETE FROM hotel_images WHERE hotel_id = ? AND id = ?");
                foreach ($delete_gallery_ids as $gallery_id) {
                    $deleteStmt->execute([$hotel_id, $gallery_id]);
                    $row = $deleteStmt->fetch();
                    if ($row) {
                        $removeStmt->execute([$hotel_id, $gallery_id]);
                        $file = HOTEL_UPLOAD_PATH . $row['image_path'];
                        if (is_file($file)) {
                            @unlink($file);
                        }
                    }
                }
            }

            if (!empty($new_gallery_images)) {
                $insertGalleryStmt = $pdo->prepare("INSERT INTO hotel_images (hotel_id, image_path) VALUES (?, ?)");
                foreach ($new_gallery_images as $gallery_image) {
                    $insertGalleryStmt->execute([$hotel_id, $gallery_image]);
                }
            }

            $pdo->commit();

            if ($image_filename !== $old_main_image && $old_main_image && is_file(HOTEL_UPLOAD_PATH . $old_main_image)) {
                @unlink(HOTEL_UPLOAD_PATH . $old_main_image);
            }

            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => $is_edit
                    ? "Hotel '{$name}' updated successfully."
                    : "Hotel '{$name}' added successfully.",
            ];
            redirect_to(BASE_URL . '/admin/hotels.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            app_log_exception($e, 'Hotel save failed', [
                'hotel_id' => $edit_id,
                'name' => $name,
            ]);
            $errors[] = 'We could not save this hotel right now. Please try again.';
        }
    }

    $hotel = array_merge($hotel ?? [], compact('name', 'country', 'city', 'address', 'description', 'star_rating', 'status'));
}

$admin_layout = true;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="d-flex">
    <nav class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-brand">
            <a href="<?= BASE_URL ?>/" class="text-decoration-none">
                <span class="sidebar-brand-text"><i class="bi bi-building me-2"></i>LuxStay</span>
            </a>
            <small class="text-white-50 d-block mt-1" style="font-size:.7rem;">Admin Panel</small>
        </div>

        <span class="sidebar-section-label">Main</span>
        <a class="nav-link" href="<?= BASE_URL ?>/admin/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <a class="nav-link active" href="<?= BASE_URL ?>/admin/hotels.php"><i class="bi bi-globe2"></i> Hotels</a>
        <a class="nav-link" href="<?= BASE_URL ?>/admin/rooms.php"><i class="bi bi-door-open"></i> Rooms</a>
        <a class="nav-link" href="<?= BASE_URL ?>/admin/users.php"><i class="bi bi-people"></i> Users</a>

        <span class="sidebar-section-label">Operations</span>
        <a class="nav-link" href="<?= BASE_URL ?>/receptionist/dashboard.php"><i class="bi bi-journal-text"></i> Receptionist View</a>

        <div class="sidebar-footer">
            <a class="nav-link text-danger" href="<?= BASE_URL ?>/auth/logout.php">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </div>
    </nav>

    <main class="admin-content flex-grow-1">
        <div class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-secondary" id="sidebar-toggle">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="admin-page-title">
                    <i class="bi bi-<?= $is_edit ? 'pencil-square' : 'plus-circle' ?> me-2" style="color:var(--accent);"></i>
                    <?= $is_edit ? 'Edit Hotel' : 'Add New Hotel' ?>
                </h1>
            </div>
            <a href="<?= BASE_URL ?>/admin/hotels.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Back to Hotels
            </a>
        </div>

        <?php if ($errors): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-4" data-auto-dismiss>
                <ul class="mb-0">
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="content-card">
            <form method="POST" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <?php if ($is_edit): ?>
                    <input type="hidden" name="hotel_id" value="<?= $edit_id ?>">
                <?php endif; ?>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label fw-semibold">Hotel Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name"
                               value="<?= htmlspecialchars($hotel['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="e.g. LuxStay Paris" required>
                    </div>

                    <div class="col-md-3">
                        <label for="country" class="form-label fw-semibold">Country <span class="text-danger">*</span></label>
                        <select class="form-select" id="country" name="country" required>
                            <option value="">Select country...</option>
                            <?php foreach ($valid_countries as $c): ?>
                                <option value="<?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8') ?>" <?= ($hotel['country'] ?? '') === $c ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="city" class="form-label fw-semibold">City <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="city" name="city"
                               value="<?= htmlspecialchars($hotel['city'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="e.g. Paris" required>
                    </div>

                    <div class="col-md-6">
                        <label for="address" class="form-label fw-semibold">Address</label>
                        <input type="text" class="form-control" id="address" name="address"
                               value="<?= htmlspecialchars($hotel['address'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="e.g. 25 Avenue des Champs-Elysees">
                    </div>

                    <div class="col-md-3">
                        <label for="star_rating" class="form-label fw-semibold">Star Rating <span class="text-danger">*</span></label>
                        <select class="form-select" id="star_rating" name="star_rating">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <option value="<?= $s ?>" <?= (int) ($hotel['star_rating'] ?? 5) === $s ? 'selected' : '' ?>>
                                    <?= $s ?> Star<?= $s > 1 ? 's' : '' ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="status" class="form-label fw-semibold">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="active" <?= ($hotel['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= ($hotel['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="hotel-image" class="form-label fw-semibold">Main Hotel Image</label>
                        <input type="file" class="form-control" id="hotel-image" name="image" accept=".jpg,.jpeg,.png,.webp">
                        <div class="form-text">JPG/PNG/WebP, max 3 MB. Resized to 1200x800.</div>
                    </div>

                    <div class="col-md-6">
                        <label for="gallery-images" class="form-label fw-semibold">Gallery Images</label>
                        <input type="file" class="form-control" id="gallery-images" name="gallery_images[]" accept=".jpg,.jpeg,.png,.webp" multiple>
                        <div class="form-text">Add indoor or supporting hotel photos.</div>
                    </div>

                    <div class="col-md-6 d-flex align-items-end">
                        <div id="image-preview-wrap" class="<?= ($is_edit && !empty($hotel['image'])) ? '' : 'd-none' ?>">
                            <?php if ($is_edit && !empty($hotel['image'])): ?>
                                <p class="text-muted small mb-1">Current main image:</p>
                                <img src="<?= htmlspecialchars(uploaded_image_url($hotel['image'] ?? null, 'hotel') ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                     class="img-thumbnail" style="max-height:120px;" alt="Hotel image" id="preview-img">
                            <?php else: ?>
                                <img src="" class="img-thumbnail d-none" style="max-height:120px;" alt="Preview" id="preview-img">
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (!empty($hotel_gallery)): ?>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Existing Gallery</label>
                            <div class="row g-3">
                                <?php foreach ($hotel_gallery as $gallery_item): ?>
                                    <div class="col-md-3 col-sm-4">
                                        <div class="card h-100">
                                            <img src="<?= htmlspecialchars(uploaded_image_url($gallery_item['image_path'] ?? null, 'hotel') ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                 class="card-img-top" style="height:130px; object-fit:cover;" alt="Gallery image">
                                            <div class="card-body p-2">
                                                <label class="form-check small mb-0">
                                                    <input class="form-check-input" type="checkbox" name="delete_gallery[]" value="<?= (int) $gallery_item['id'] ?>">
                                                    <span class="form-check-label">Remove</span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="col-12">
                        <label for="description" class="form-label fw-semibold">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4"
                                  placeholder="Describe the hotel, its amenities, and location highlights."><?= htmlspecialchars($hotel['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>

                    <div class="col-12 mt-2">
                        <button type="submit" class="btn btn-gold px-5">
                            <i class="bi bi-save me-1"></i><?= $is_edit ? 'Update Hotel' : 'Add Hotel' ?>
                        </button>
                        <a href="<?= BASE_URL ?>/admin/hotels.php" class="btn btn-outline-secondary ms-2">Cancel</a>
                    </div>
                </div>
            </form>
        </div>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var fileInput = document.getElementById('hotel-image');
    var previewWrap = document.getElementById('image-preview-wrap');
    var previewImg = document.getElementById('preview-img');
    if (fileInput) {
        fileInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    previewImg.src = e.target.result;
                    previewImg.classList.remove('d-none');
                    previewWrap.classList.remove('d-none');
                };
                reader.readAsDataURL(this.files[0]);
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
