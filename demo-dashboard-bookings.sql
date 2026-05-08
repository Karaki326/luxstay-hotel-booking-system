-- LuxStay demo data for dashboard and booking calendar testing.
-- Safe to import more than once: existing demo users/bookings are removed first.

USE luxstay;

SET FOREIGN_KEY_CHECKS = 0;

DELETE p FROM payments p
JOIN bookings b ON b.id = p.booking_id
JOIN users u ON u.id = b.user_id
WHERE u.email LIKE 'demo.%@luxstay.test';

DELETE r FROM reviews r
JOIN bookings b ON b.id = r.booking_id
JOIN users u ON u.id = b.user_id
WHERE u.email LIKE 'demo.%@luxstay.test';

DELETE b FROM bookings b
JOIN users u ON u.id = b.user_id
WHERE u.email LIKE 'demo.%@luxstay.test';

DELETE FROM notifications
WHERE user_id IN (SELECT id FROM users WHERE email LIKE 'demo.%@luxstay.test');

DELETE FROM users WHERE email LIKE 'demo.%@luxstay.test';

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO users (name, email, password, role, phone) VALUES
('Nadia Haddad',       'demo.nadia@luxstay.test',       '$2y$10$xgclXMhvHd9yxWEa/D8i8es9tvmN9AadsrHQJJE0FDa9Nm/jj2QXq', 'guest', '+961-70-100-001'),
('Omar Mansour',       'demo.omar@luxstay.test',        '$2y$10$xgclXMhvHd9yxWEa/D8i8es9tvmN9AadsrHQJJE0FDa9Nm/jj2QXq', 'guest', '+961-70-100-002'),
('Maya Khoury',        'demo.maya@luxstay.test',        '$2y$10$xgclXMhvHd9yxWEa/D8i8es9tvmN9AadsrHQJJE0FDa9Nm/jj2QXq', 'guest', '+961-70-100-003'),
('Karim Saade',        'demo.karim@luxstay.test',       '$2y$10$xgclXMhvHd9yxWEa/D8i8es9tvmN9AadsrHQJJE0FDa9Nm/jj2QXq', 'guest', '+961-70-100-004'),
('Lina Farah',         'demo.lina@luxstay.test',        '$2y$10$xgclXMhvHd9yxWEa/D8i8es9tvmN9AadsrHQJJE0FDa9Nm/jj2QXq', 'guest', '+961-70-100-005'),
('Rami Nassar',        'demo.rami@luxstay.test',        '$2y$10$xgclXMhvHd9yxWEa/D8i8es9tvmN9AadsrHQJJE0FDa9Nm/jj2QXq', 'guest', '+961-70-100-006'),
('Elena Rossi',        'demo.elena@luxstay.test',       '$2y$10$xgclXMhvHd9yxWEa/D8i8es9tvmN9AadsrHQJJE0FDa9Nm/jj2QXq', 'guest', '+39-06-100-007'),
('Youssef Barakat',    'demo.youssef@luxstay.test',     '$2y$10$xgclXMhvHd9yxWEa/D8i8es9tvmN9AadsrHQJJE0FDa9Nm/jj2QXq', 'guest', '+961-70-100-008'),
('Sarah Collins',      'demo.sarah@luxstay.test',       '$2y$10$xgclXMhvHd9yxWEa/D8i8es9tvmN9AadsrHQJJE0FDa9Nm/jj2QXq', 'guest', '+44-20-100-009'),
('Kenji Tanaka',       'demo.kenji@luxstay.test',       '$2y$10$xgclXMhvHd9yxWEa/D8i8es9tvmN9AadsrHQJJE0FDa9Nm/jj2QXq', 'guest', '+81-3-100-010'),
('Aisha Al Mazrouei',  'demo.aisha@luxstay.test',       '$2y$10$xgclXMhvHd9yxWEa/D8i8es9tvmN9AadsrHQJJE0FDa9Nm/jj2QXq', 'guest', '+971-50-100-011'),
('Thomas Reed',        'demo.thomas@luxstay.test',      '$2y$10$xgclXMhvHd9yxWEa/D8i8es9tvmN9AadsrHQJJE0FDa9Nm/jj2QXq', 'guest', '+1-212-100-012'),
('Claire Dubois',      'demo.claire@luxstay.test',      '$2y$10$xgclXMhvHd9yxWEa/D8i8es9tvmN9AadsrHQJJE0FDa9Nm/jj2QXq', 'guest', '+33-1-100-013'),
('Hassan Rahman',      'demo.hassan@luxstay.test',      '$2y$10$xgclXMhvHd9yxWEa/D8i8es9tvmN9AadsrHQJJE0FDa9Nm/jj2QXq', 'guest', '+971-55-100-014'),
('Sophie Bennett',     'demo.sophie@luxstay.test',      '$2y$10$xgclXMhvHd9yxWEa/D8i8es9tvmN9AadsrHQJJE0FDa9Nm/jj2QXq', 'guest', '+44-131-100-015'),
('Hiro Mori',          'demo.hiro@luxstay.test',        '$2y$10$xgclXMhvHd9yxWEa/D8i8es9tvmN9AadsrHQJJE0FDa9Nm/jj2QXq', 'guest', '+81-75-100-016');

INSERT INTO bookings (user_id, room_id, check_in, check_out, guests, total_price, status, created_at)
SELECT u.id, r.id, v.check_in, v.check_out, v.guests, v.total_price, v.status, v.created_at
FROM (
    SELECT 'demo.nadia@luxstay.test' email, 'NY201' room_number, '2025-12-12' check_in, '2025-12-15' check_out, 2 guests, 1020.00 total_price, 'completed' status, '2025-12-01 10:00:00' created_at
    UNION ALL SELECT 'demo.omar@luxstay.test', 'P301', '2025-12-24', '2025-12-27', 3, 2340.00, 'completed', '2025-12-05 09:15:00'
    UNION ALL SELECT 'demo.maya@luxstay.test', 'D201', '2026-01-08', '2026-01-12', 2, 1720.00, 'completed', '2025-12-18 14:30:00'
    UNION ALL SELECT 'demo.karim@luxstay.test', 'T301', '2026-01-20', '2026-01-23', 3, 2460.00, 'completed', '2026-01-04 11:45:00'
    UNION ALL SELECT 'demo.lina@luxstay.test', 'LA301', '2026-02-05', '2026-02-09', 4, 3800.00, 'completed', '2026-01-22 13:10:00'
    UNION ALL SELECT 'demo.rami@luxstay.test', 'N201', '2026-02-14', '2026-02-17', 2, 1260.00, 'completed', '2026-01-27 08:20:00'
    UNION ALL SELECT 'demo.elena@luxstay.test', 'KY301', '2026-03-03', '2026-03-07', 4, 3600.00, 'completed', '2026-02-14 16:00:00'
    UNION ALL SELECT 'demo.youssef@luxstay.test', 'L301', '2026-03-18', '2026-03-21', 3, 2550.00, 'completed', '2026-03-01 12:00:00'
    UNION ALL SELECT 'demo.sarah@luxstay.test', 'ED301', '2026-04-07', '2026-04-11', 4, 3280.00, 'completed', '2026-03-18 09:00:00'
    UNION ALL SELECT 'demo.kenji@luxstay.test', 'AD201', '2026-04-22', '2026-04-25', 2, 1560.00, 'completed', '2026-04-02 10:30:00'
    UNION ALL SELECT 'demo.aisha@luxstay.test', 'NY301', '2026-05-01', '2026-05-04', 4, 2097.00, 'completed', '2026-04-10 14:15:00'
    UNION ALL SELECT 'demo.thomas@luxstay.test', 'LA201', '2026-05-05', '2026-05-08', 2, 1440.00, 'checked_in', '2026-04-12 09:30:00'
    UNION ALL SELECT 'demo.claire@luxstay.test', 'P201', '2026-05-05', '2026-05-10', 2, 1850.00, 'checked_in', '2026-04-19 11:20:00'
    UNION ALL SELECT 'demo.hassan@luxstay.test', 'D301', '2026-05-06', '2026-05-12', 4, 5400.00, 'checked_in', '2026-04-21 15:05:00'
    UNION ALL SELECT 'demo.sophie@luxstay.test', 'L201', '2026-05-08', '2026-05-11', 2, 1170.00, 'confirmed', '2026-04-29 13:00:00'
    UNION ALL SELECT 'demo.hiro@luxstay.test', 'T201', '2026-05-08', '2026-05-13', 2, 2000.00, 'pending', '2026-05-01 10:10:00'
    UNION ALL SELECT 'demo.nadia@luxstay.test', 'N301', '2026-05-12', '2026-05-16', 4, 3520.00, 'confirmed', '2026-05-02 17:00:00'
    UNION ALL SELECT 'demo.omar@luxstay.test', 'AD301', '2026-05-14', '2026-05-18', 4, 4400.00, 'pending', '2026-05-03 12:45:00'
    UNION ALL SELECT 'demo.maya@luxstay.test', 'KY201', '2026-05-18', '2026-05-21', 2, 1320.00, 'cancelled', '2026-05-04 09:00:00'
    UNION ALL SELECT 'demo.karim@luxstay.test', 'ED401', '2026-05-22', '2026-05-26', 6, 6200.00, 'confirmed', '2026-05-05 16:30:00'
) v
JOIN users u ON u.email = v.email
JOIN rooms r ON r.room_number = v.room_number;

INSERT INTO payments (booking_id, amount, method, status, transaction_ref, paid_at)
SELECT b.id, b.total_price,
       CASE WHEN b.status = 'pending' THEN 'cash' WHEN b.id % 2 = 0 THEN 'online' ELSE 'card' END,
       CASE WHEN b.status = 'cancelled' THEN 'refunded' WHEN b.status = 'pending' THEN 'pending' ELSE 'paid' END,
       CONCAT('DEMO-', DATE_FORMAT(b.check_in, '%Y%m%d'), '-', b.id),
       CASE WHEN b.status IN ('pending') THEN NULL ELSE CONCAT(b.check_in, ' 12:00:00') END
FROM bookings b
JOIN users u ON u.id = b.user_id
WHERE u.email LIKE 'demo.%@luxstay.test';

INSERT INTO reviews (user_id, room_id, booking_id, rating, comment, created_at)
SELECT b.user_id, b.room_id, b.id, v.rating, v.comment, v.created_at
FROM bookings b
JOIN users u ON u.id = b.user_id
JOIN (
    SELECT 'demo.nadia@luxstay.test' email, '2025-12-12' check_in, 5 rating, 'Excellent service and a spotless room. The dashboard demo stay was perfect.' comment, '2025-12-16 10:00:00' created_at
    UNION ALL SELECT 'demo.maya@luxstay.test', '2026-01-08', 4, 'Comfortable room, smooth check-in, and great city access.', '2026-01-13 09:20:00'
    UNION ALL SELECT 'demo.lina@luxstay.test', '2026-02-05', 5, 'Beautiful suite and very attentive staff.', '2026-02-10 15:45:00'
    UNION ALL SELECT 'demo.elena@luxstay.test', '2026-03-03', 5, 'The Kyoto room was calm, elegant, and memorable.', '2026-03-08 12:10:00'
    UNION ALL SELECT 'demo.sarah@luxstay.test', '2026-04-07', 4, 'Great castle views and a very comfortable stay.', '2026-04-12 11:35:00'
) v ON v.email = u.email AND v.check_in = b.check_in
WHERE b.status = 'completed';

INSERT INTO notifications (user_id, title, message, is_read, created_at)
SELECT u.id,
       'Demo booking imported',
       CONCAT('Demo data booking for ', u.name, ' is ready for dashboard and calendar testing.'),
       0,
       NOW()
FROM users u
WHERE u.email LIKE 'demo.%@luxstay.test';
