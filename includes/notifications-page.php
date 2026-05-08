<?php
require_once __DIR__ . '/../config/db.php';
$page_title = 'Notifications — LuxStay';
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/notifications.php';
require_login();

$pdo     = get_pdo();
$user_id = (int) $_SESSION['user_id'];

// Fetch all notifications (do NOT mass-mark-read; we do it per-item via JS)
$stmt = $pdo->prepare(
    "SELECT id, title, message, is_read, created_at
     FROM notifications
     WHERE user_id = ?
     ORDER BY created_at DESC"
);
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

include __DIR__ . '/header.php';
?>

<style>
/* ── Notification page styles ─────────────────────────── */
.notif-card {
    border: 1px solid #e9ecef;
    border-radius: 12px;
    overflow: hidden;
    margin-bottom: 12px;
    background: #fff;
    box-shadow: 0 2px 8px rgba(0,0,0,.06);
    transition: box-shadow .25s ease, transform .2s ease;
}
.notif-card:hover {
    box-shadow: 0 6px 20px rgba(0,0,0,.1);
    transform: translateY(-1px);
}
.notif-card.unread {
    border-left: 4px solid #c9a96e;
    background: #fffdf8;
}
.notif-card.expanded {
    box-shadow: 0 8px 28px rgba(201,169,110,.18);
}

/* Header row (always visible) */
.notif-header {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px 20px;
    cursor: pointer;
    user-select: none;
    -webkit-user-select: none;
}
.notif-icon-wrap {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 1.2rem;
    transition: transform .35s cubic-bezier(.34,1.56,.64,1), background .25s;
}
.notif-card.unread .notif-icon-wrap {
    background: rgba(201,169,110,.15);
    color: #c9a96e;
}
.notif-card:not(.unread) .notif-icon-wrap {
    background: #f3f4f6;
    color: #9ca3af;
}
.notif-card.expanded .notif-icon-wrap {
    transform: scale(1.15) rotate(-10deg);
    background: #c9a96e;
    color: #fff;
}

.notif-meta { flex: 1; min-width: 0; }
.notif-title {
    font-weight: 600;
    font-size: .95rem;
    color: #1a1a2e;
    margin: 0 0 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    transition: white-space .3s;
}
.notif-card.expanded .notif-title {
    white-space: normal;
}
.notif-time {
    font-size: .75rem;
    color: #9ca3af;
}

.notif-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: #c9a96e;
    flex-shrink: 0;
    box-shadow: 0 0 0 3px rgba(201,169,110,.25);
    transition: opacity .3s;
}

.notif-chevron {
    font-size: 1rem;
    color: #9ca3af;
    flex-shrink: 0;
    transition: transform .35s cubic-bezier(.34,1.56,.64,1), color .2s;
}
.notif-card.expanded .notif-chevron {
    transform: rotate(180deg);
    color: #c9a96e;
}

/* Expandable body */
.notif-body-wrap {
    max-height: 0;
    overflow: hidden;
    transition: max-height .45s cubic-bezier(.4,0,.2,1), opacity .35s ease;
    opacity: 0;
}
.notif-card.expanded .notif-body-wrap {
    max-height: 600px;
    opacity: 1;
}
.notif-body {
    padding: 0 20px 20px 78px; /* indent to align under title */
    font-size: .92rem;
    color: #374151;
    line-height: 1.65;
    border-top: 1px dashed #f0e8d8;
    padding-top: 14px;
    white-space: pre-wrap;
    word-break: break-word;
}

/* Read badge */
.badge-unread {
    font-size: .7rem;
    padding: 2px 8px;
    border-radius: 20px;
    background: rgba(201,169,110,.15);
    color: #b8922a;
    font-weight: 600;
    flex-shrink: 0;
}

/* Empty state */
.notif-empty {
    text-align: center;
    padding: 60px 20px;
    color: #9ca3af;
}
.notif-empty i { font-size: 3.5rem; opacity: .35; }

/* Mark-all button */
.btn-mark-all {
    background: transparent;
    border: 1px solid #c9a96e;
    color: #c9a96e;
    font-size: .82rem;
    padding: 5px 14px;
    border-radius: 20px;
    transition: all .2s;
}
.btn-mark-all:hover {
    background: #c9a96e;
    color: #fff;
}
</style>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">

            <!-- Page heading -->
            <div class="d-flex align-items-center justify-content-between mb-4">
                <h2 class="fw-bold mb-0">
                    <i class="bi bi-bell me-2" style="color:#c9a96e;"></i>Notifications
                </h2>
                <?php
                $unread_count = array_sum(array_map(fn($n) => (int)!$n['is_read'], $notifications));
                if ($unread_count > 0):
                ?>
                    <button class="btn-mark-all" id="markAllBtn">
                        <i class="bi bi-check2-all me-1"></i>Mark all as read
                    </button>
                <?php endif; ?>
            </div>

            <?php if (empty($notifications)): ?>
                <div class="notif-empty">
                    <i class="bi bi-bell-slash d-block mb-3"></i>
                    <p class="mb-0 fw-semibold">You have no notifications yet.</p>
                </div>

            <?php else: ?>

                <div id="notifList">
                    <?php foreach ($notifications as $n): ?>
                        <?php
                        $is_unread = !(bool)$n['is_read'];
                        $ago       = time_ago($n['created_at']);
                        $full_date = date('D, d M Y • H:i', strtotime($n['created_at']));
                        ?>
                        <div class="notif-card <?= $is_unread ? 'unread' : '' ?>"
                             data-id="<?= (int)$n['id'] ?>"
                             data-unread="<?= $is_unread ? '1' : '0' ?>">

                            <div class="notif-header">
                                <!-- Bell icon -->
                                <div class="notif-icon-wrap">
                                    <i class="bi bi-bell<?= $is_unread ? '-fill' : '' ?>"></i>
                                </div>

                                <!-- Title + time -->
                                <div class="notif-meta">
                                    <p class="notif-title"><?= htmlspecialchars($n['title'], ENT_QUOTES, 'UTF-8') ?></p>
                                    <span class="notif-time">
                                        <i class="bi bi-clock me-1"></i><?= $ago ?>
                                    </span>
                                </div>

                                <!-- Unread dot -->
                                <?php if ($is_unread): ?>
                                    <span class="badge-unread notif-unread-badge">NEW</span>
                                <?php endif; ?>

                                <!-- Chevron -->
                                <i class="bi bi-chevron-down notif-chevron"></i>
                            </div>

                            <!-- Expandable message -->
                            <div class="notif-body-wrap">
                                <div class="notif-body">
                                    <?= nl2br(htmlspecialchars($n['message'], ENT_QUOTES, 'UTF-8')) ?>
                                    <div class="mt-3" style="font-size:.76rem; color:#c9a96e;">
                                        <i class="bi bi-calendar3 me-1"></i><?= $full_date ?>
                                    </div>
                                </div>
                            </div>

                        </div>
                    <?php endforeach; ?>
                </div>

            <?php endif; ?>

            <div class="mt-4">
                <a href="javascript:history.back()" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Go Back
                </a>
            </div>

        </div>
    </div>
</div>

<script>
(function () {
    const MARK_URL = '<?= BASE_URL ?>/ajax/mark-notification-read.php';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    function markRead(card) {
        if (card.dataset.unread !== '1') return;
        card.dataset.unread = '0';
        card.classList.remove('unread');

        const dot  = card.querySelector('.notif-unread-badge');
        const icon = card.querySelector('.notif-icon-wrap i');
        if (dot)  dot.remove();
        if (icon) { icon.classList.remove('bi-bell-fill'); icon.classList.add('bi-bell'); }

        const id = card.dataset.id;
        fetch(MARK_URL, {
            method : 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body   : 'notification_id=' + encodeURIComponent(id) + '&csrf_token=' + encodeURIComponent(csrfToken),
            credentials: 'same-origin',
        });

        // Update navbar badge count
        const badge = document.getElementById('notif-badge');
        if (badge) {
            const cur = parseInt(badge.textContent, 10);
            if (cur <= 1) badge.remove();
            else badge.textContent = String(cur - 1);
        }
    }

    // Toggle expand/collapse
    document.querySelectorAll('.notif-card').forEach(function (card) {
        card.querySelector('.notif-header').addEventListener('click', function () {
            const isOpen = card.classList.contains('expanded');

            // Collapse all others
            document.querySelectorAll('.notif-card.expanded').forEach(function (c) {
                if (c !== card) c.classList.remove('expanded');
            });

            if (isOpen) {
                card.classList.remove('expanded');
            } else {
                card.classList.add('expanded');
                markRead(card);
            }
        });
    });

    // Mark all as read button
    const markAllBtn = document.getElementById('markAllBtn');
    if (markAllBtn) {
        markAllBtn.addEventListener('click', function () {
            document.querySelectorAll('.notif-card[data-unread="1"]').forEach(markRead);
            markAllBtn.remove();

            // Clear navbar badge entirely
            const badge = document.getElementById('notif-badge');
            if (badge) badge.remove();
        });
    }
})();
</script>

<?php include __DIR__ . '/footer.php'; ?>
