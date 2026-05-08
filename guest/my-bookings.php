<?php
require_once __DIR__ . '/../config/db.php';
$page_title = 'My Bookings — LuxStay';
require_once __DIR__ . '/../includes/auth-guard.php';
require_role('guest');

$pdo = get_pdo();
$user_id = $_SESSION['user_id'];
$per_page = 12;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $per_page;

// Total count for pagination
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ?");
$count_stmt->execute([$user_id]);
$total = (int)$count_stmt->fetchColumn();
$total_pages = (int)ceil($total / $per_page);

// Fetch bookings with room info
$stmt = $pdo->prepare(
    "SELECT b.*, r.room_number, r.type, r.price_per_night, r.image
     FROM bookings b
     JOIN rooms r ON b.room_id = r.id
     WHERE b.user_id = ?
     ORDER BY b.created_at DESC
     LIMIT ? OFFSET ?"
);
$stmt->execute([$user_id, $per_page, $offset]);
$bookings = $stmt->fetchAll();

// Collect booking IDs that already have reviews
$reviewed = [];
if ($bookings) {
    $ids = implode(',', array_column($bookings, 'id'));
    $rev_stmt = $pdo->query("SELECT booking_id FROM reviews WHERE booking_id IN ($ids)");
    $reviewed = $rev_stmt->fetchAll(PDO::FETCH_COLUMN);
}

require_once __DIR__ . '/../includes/header.php';
?>
<meta name="base-url" content="<?= BASE_URL ?>">

<div class="container py-5">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h2 style="color:var(--primary);">
            <i class="bi bi-journal-bookmark me-2" style="color:var(--accent);"></i>My Bookings
        </h2>
        <a href="<?= BASE_URL ?>/guest/browse.php" class="btn btn-gold">
            <i class="bi bi-plus-circle me-1"></i>New Booking
        </a>
    </div>

    <?php if (empty($bookings)): ?>
        <div class="text-center py-5">
            <i class="bi bi-calendar-x" style="font-size:4rem;color:#ccc;"></i>
            <p class="mt-3 text-muted fs-5">You have no bookings yet.</p>
            <a href="<?= BASE_URL ?>/guest/browse.php" class="btn btn-gold mt-2">Browse Rooms</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table luxstay-table align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Room</th>
                        <th>Type</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Nights</th>
                        <th>Guests</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($bookings as $b):
                    $dt_in  = new DateTime($b['check_in']);
                    $dt_out = new DateTime($b['check_out']);
                    $nights = $dt_in->diff($dt_out)->days;
                    $can_cancel = $b['status'] === 'pending';
                    $can_review = $b['status'] === 'completed' && !in_array($b['id'], $reviewed);
                    $has_review = $b['status'] === 'completed' && in_array($b['id'], $reviewed);
                ?>
                    <tr>
                        <td><?= $b['id'] ?></td>
                        <td>
                            <a href="<?= BASE_URL ?>/guest/room-detail.php?id=<?= $b['room_id'] ?>" class="fw-semibold text-decoration-none" style="color:var(--primary);">
                                <?= htmlspecialchars($b['room_number']) ?>
                            </a>
                        </td>
                        <td><span class="badge rounded-pill room-type-badge badge-type-<?= $b['type'] ?>"><?= ucfirst($b['type']) ?></span></td>
                        <td><?= htmlspecialchars($b['check_in']) ?></td>
                        <td><?= htmlspecialchars($b['check_out']) ?></td>
                        <td><?= $nights ?></td>
                        <td><?= $b['guests'] ?></td>
                        <td class="fw-bold" style="color:var(--accent);">$<?= number_format($b['total_price'], 2) ?></td>
                        <td>
                            <span class="badge badge-<?= htmlspecialchars($b['status']) ?>">
                                <?= ucfirst(str_replace('_', ' ', $b['status'])) ?>
                            </span>
                        </td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap">
                                <a href="<?= BASE_URL ?>/guest/room-detail.php?id=<?= $b['room_id'] ?>"
                                   class="btn btn-sm btn-outline-secondary" title="View Room">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <?php if ($can_cancel): ?>
                                    <a href="<?= BASE_URL ?>/guest/cancel-booking.php?id=<?= $b['id'] ?>"
                                       class="btn btn-sm btn-outline-danger"
                                       data-confirm="Cancel this booking for Room <?= htmlspecialchars($b['room_number']) ?>?"
                                       title="Cancel Booking">
                                        <i class="bi bi-x-circle"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if ($can_review): ?>
                                    <a href="<?= BASE_URL ?>/guest/review.php?booking_id=<?= $b['id'] ?>"
                                       class="btn btn-sm btn-gold" title="Leave a Review">
                                        <i class="bi bi-star"></i> Review
                                    </a>
                                <?php elseif ($has_review): ?>
                                    <a href="<?= BASE_URL ?>/guest/review.php?booking_id=<?= $b['id'] ?>"
                                       class="btn btn-sm btn-outline-warning" title="Edit Review">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <nav aria-label="Bookings pagination">
            <ul class="pagination justify-content-center mt-4">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page - 1 ?>">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                </li>
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page + 1 ?>">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>
            </ul>
        </nav>
        <p class="text-center text-muted small">Showing page <?= $page ?> of <?= $total_pages ?> (<?= $total ?> bookings)</p>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
