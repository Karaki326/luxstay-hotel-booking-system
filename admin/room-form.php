<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/media.php';
require_role('admin');

$pdo = get_pdo();
$edit_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_POST, 'room_id', FILTER_VALIDATE_INT);
$is_edit = (bool) $edit_id;
$room = null;
$errors = [];
$room_gallery = [];
$hotels_list = $pdo->query("SELECT id, name, city FROM hotels WHERE status='active' ORDER BY name")->fetchAll();

if ($is_edit) {
    $stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ?");
    $stmt->execute([$edit_id]);
    $room = $stmt->fetch();
    if (!$room) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Room not found.'];
        redirect_to(BASE_URL . '/admin/rooms.php');
    }

    $galleryStmt = $pdo->prepare("SELECT id, image_path FROM room_images WHERE room_id = ? ORDER BY id");
    $galleryStmt->execute([$edit_id]);
    $room_gallery = $galleryStmt->fetchAll();
}

$page_title = ($is_edit ? 'Edit Room' : 'Add Room') . ' - LuxStay';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $room_number = trim($_POST['room_number'] ?? '');
    $type = trim($_POST['type'] ?? '');
    $price = trim($_POST['price_per_night'] ?? '');
    $capacity = (int) ($_POST['capacity'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $status = trim($_POST['status'] ?? 'available');
    $hotel_id_post = filter_input(INPUT_POST, 'hotel_id_sel', FILTER_VALIDATE_INT) ?: 0;
    $delete_gallery_ids = array_map('intval', $_POST['delete_gallery'] ?? []);
    $valid_types = ['single', 'double', 'suite', 'deluxe'];
    $valid_statuses = ['available', 'maintenance'];

    if ($room_number === '') {
        $errors[] = 'Room number is required.';
    }
    if (!in_array($type, $valid_types, true)) {
        $errors[] = 'Invalid room type.';
    }
    if (!is_numeric($price) || (float) $price <= 0) {
        $errors[] = 'Price must be a positive number.';
    }
    if ($capacity < 1 || $capacity > 10) {
        $errors[] = 'Capacity must be between 1 and 10.';
    }
    if (!in_array($status, $valid_statuses, true)) {
        $errors[] = 'Invalid status.';
    }
    if ($hotel_id_post < 1) {
        $errors[] = 'Please select a hotel.';
    }

    if (empty($errors)) {
        $uniq = $pdo->prepare("SELECT id FROM rooms WHERE room_number = ? AND id != ?");
        $uniq->execute([$room_number, $edit_id ?: 0]);
        if ($uniq->fetch()) {
            $errors[] = "Room number '{$room_number}' is already taken.";
        }
    }

    $image_filename = $is_edit ? ($room['image'] ?? null) : null;
    $old_main_image = $is_edit ? ($room['image'] ?? null) : null;

    if (!empty($_FILES['image']['name'])) {
        $error = '';
        $processed = process_resized_upload(
            $_FILES['image'],
            UPLOAD_PATH,
            'room',
            800,
            600,
            2 * 1024 * 1024,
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
            UPLOAD_PATH,
            'room_gallery',
            800,
            600,
            2 * 1024 * 1024,
            $errors
        );
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            if ($is_edit) {
                $pdo->prepare(
                    "UPDATE rooms
                     SET hotel_id=?, room_number=?, type=?, price_per_night=?, capacity=?, description=?, status=?, image=?
                     WHERE id=?"
                )->execute([$hotel_id_post, $room_number, $type, (float) $price, $capacity, $description, $status, $image_filename, $edit_id]);
                $room_id = $edit_id;
            } else {
                $pdo->prepare(
                    "INSERT INTO rooms (hotel_id, room_number, type, price_per_night, capacity, description, status, image)
                     VALUES (?,?,?,?,?,?,?,?)"
                )->execute([$hotel_id_post, $room_number, $type, (float) $price, $capacity, $description, $status, $image_filename]);
                $room_id = (int) $pdo->lastInsertId();
            }

            if (!empty($delete_gallery_ids) && $room_id) {
                $selectGallery = $pdo->prepare("SELECT id, image_path FROM room_images WHERE room_id = ? AND id = ?");
                $deleteGallery = $pdo->prepare("DELETE FROM room_images WHERE room_id = ? AND id = ?");
                foreach ($delete_gallery_ids as $gallery_id) {
                    $selectGallery->execute([$room_id, $gallery_id]);
                    $row = $selectGallery->fetch();
                    if ($row) {
                        $deleteGallery->execute([$room_id, $gallery_id]);
                        $file = UPLOAD_PATH . $row['image_path'];
                        if (is_file($file)) {
                            @unlink($file);
                        }
                    }
                }
            }

            if (!empty($new_gallery_images)) {
                $insertGallery = $pdo->prepare("INSERT INTO room_images (room_id, image_path) VALUES (?, ?)");
                foreach ($new_gallery_images as $gallery_image) {
                    $insertGallery->execute([$room_id, $gallery_image]);
                }
            }

            $pdo->commit();

            if ($image_filename !== $old_main_image && $old_main_image && is_file(UPLOAD_PATH . $old_main_image)) {
                @unlink(UPLOAD_PATH . $old_main_image);
            }

            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => $is_edit
                    ? "Room {$room_number} updated successfully."
                    : "Room {$room_number} added successfully.",
            ];
            redirect_to(BASE_URL . '/admin/rooms.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            app_log_exception($e, 'Room save failed', [
                'room_id' => $edit_id,
                'room_number' => $room_number,
            ]);
            $errors[] = 'We could not save this room right now. Please try again.';
        }
    }

    $room = array_merge($room ?? [], [
        'room_number' => $room_number,
        'type' => $type,
        'price_per_night' => $price,
        'capacity' => $capacity,
        'description' => $description,
        'status' => $status,
        'hotel_id' => $hotel_id_post,
        'image' => $image_filename,
    ]);
}

$admin_layout = true;
require_once __DIR__ . '/../includes/header.php';
?>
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
        <a class="nav-link" href="<?= BASE_URL ?>/admin/hotels.php"><i class="bi bi-globe2"></i> Hotels</a>
        <a class="nav-link active" href="<?= BASE_URL ?>/admin/rooms.php"><i class="bi bi-door-open"></i> Rooms</a>
        <a class="nav-link" href="<?= BASE_URL ?>/admin/users.php"><i class="bi bi-people"></i> Users</a>

        <span class="sidebar-section-label">Operations</span>
        <a class="nav-link" href="<?= BASE_URL ?>/receptionist/dashboard.php"><i class="bi bi-journal-text"></i> Receptionist View</a>

        <div class="sidebar-footer">
            <a class="nav-link text-danger" href="<?= BASE_URL ?>/auth/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </div>
    </nav>

    <main class="admin-content flex-grow-1">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <h2 style="color:var(--primary);">
                <i class="bi bi-<?= $is_edit ? 'pencil-square' : 'plus-circle' ?> me-2" style="color:var(--accent);"></i>
                <?= $is_edit ? 'Edit Room' : 'Add New Room' ?>
            </h2>
            <a href="<?= BASE_URL ?>/admin/rooms.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Back to Rooms
            </a>
        </div>

        <?php if ($errors): ?>
            <div class="alert alert-danger alert-dismissible fade show" data-auto-dismiss>
                <ul class="mb-0">
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-body p-4">
                <form method="POST" enctype="multipart/form-data" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <?php if ($is_edit): ?>
                        <input type="hidden" name="room_id" value="<?= $edit_id ?>">
                    <?php endif; ?>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="hotel_id_sel" class="form-label fw-semibold">Hotel <span class="text-danger">*</span></label>
                            <select class="form-select" id="hotel_id_sel" name="hotel_id_sel" required>
                                <option value="">Select hotel...</option>
                                <?php foreach ($hotels_list as $hl): ?>
                                    <option value="<?= (int) $hl['id'] ?>" <?= (int) ($room['hotel_id'] ?? 0) === (int) $hl['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($hl['name'] . ' - ' . $hl['city'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="room_number" class="form-label fw-semibold">Room Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="room_number" name="room_number"
                                   value="<?= htmlspecialchars($room['room_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                   placeholder="e.g. 101" required>
                        </div>
                        <div class="col-md-4">
                            <label for="type" class="form-label fw-semibold">Room Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="type" name="type" required>
                                <?php foreach (['single', 'double', 'suite', 'deluxe'] as $t): ?>
                                    <option value="<?= $t ?>" <?= ($room['type'] ?? '') === $t ? 'selected' : '' ?>>
                                        <?= ucfirst($t) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="status" class="form-label fw-semibold">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="available" <?= ($room['status'] ?? 'available') === 'available' ? 'selected' : '' ?>>Available</option>
                                <option value="maintenance" <?= ($room['status'] ?? '') === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="price_per_night" class="form-label fw-semibold">Price Per Night ($) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="price_per_night" name="price_per_night"
                                   min="1" step="0.01"
                                   value="<?= htmlspecialchars((string) ($room['price_per_night'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                   required>
                        </div>
                        <div class="col-md-4">
                            <label for="capacity" class="form-label fw-semibold">Capacity (guests) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="capacity" name="capacity"
                                   min="1" max="10"
                                   value="<?= (int) ($room['capacity'] ?? 1) ?>"
                                   required>
                        </div>
                        <div class="col-md-6">
                            <label for="image" class="form-label fw-semibold">Main Room Image</label>
                            <input type="file" class="form-control" id="room-image" name="image" accept=".jpg,.jpeg,.png,.webp">
                            <div class="form-text">JPG/PNG/WebP, max 2 MB. Resized to 800x600.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="gallery-images" class="form-label fw-semibold">Gallery Images</label>
                            <input type="file" class="form-control" id="gallery-images" name="gallery_images[]" accept=".jpg,.jpeg,.png,.webp" multiple>
                            <div class="form-text">Add extra room photos, angles, and bathroom shots.</div>
                        </div>
                        <div class="col-12">
                            <label for="description" class="form-label fw-semibold">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="4"
                                      placeholder="Describe the room amenities, view, and features."><?= htmlspecialchars($room['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <div class="col-12">
                            <div id="image-preview" class="<?= ($is_edit && !empty($room['image'])) ? '' : 'd-none' ?>">
                                <?php if ($is_edit && !empty($room['image'])): ?>
                                    <p class="text-muted small mb-1">Current main image:</p>
                                    <img src="<?= htmlspecialchars(uploaded_image_url($room['image'] ?? null, 'room') ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                         class="img-thumbnail" style="max-height:180px;" alt="Current room image">
                                <?php else: ?>
                                    <img src="" class="img-thumbnail d-none" style="max-height:180px;" alt="Preview">
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (!empty($room_gallery)): ?>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Existing Gallery</label>
                                <div class="row g-3">
                                    <?php foreach ($room_gallery as $gallery_item): ?>
                                        <div class="col-md-3 col-sm-4">
                                            <div class="card h-100">
                                                <img src="<?= htmlspecialchars(uploaded_image_url($gallery_item['image_path'] ?? null, 'room') ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                     class="card-img-top" style="height:130px; object-fit:cover;" alt="Room gallery image">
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

                        <div class="col-12 mt-2">
                            <button type="submit" class="btn btn-gold px-5">
                                <i class="bi bi-save me-1"></i><?= $is_edit ? 'Update Room' : 'Add Room' ?>
                            </button>
                            <a href="<?= BASE_URL ?>/admin/rooms.php" class="btn btn-outline-secondary ms-2">Cancel</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
