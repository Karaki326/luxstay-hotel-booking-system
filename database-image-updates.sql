-- LuxStay image wiring for an existing database.
-- Safe to run more than once; gallery inserts skip rows that already exist.
USE luxstay;

CREATE TABLE IF NOT EXISTS hotel_images (
  id INT AUTO_INCREMENT PRIMARY KEY,
  hotel_id INT NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS room_images (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_id INT NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
);

-- Main hotel images
UPDATE hotels SET image = 'hotel_newyork_exterior.jpg' WHERE name = 'LuxStay New York';
UPDATE hotels SET image = 'hotel_beverlyhills_exterior.jpg' WHERE name = 'LuxStay Beverly Hills';
UPDATE hotels SET image = 'hotel_paris_exterior.jpg' WHERE name = 'LuxStay Paris';
UPDATE hotels SET image = 'hotel_cotedazur_exterior.jpg' WHERE name = 'LuxStay Côte d''Azur';
UPDATE hotels SET image = 'hotel_dubai_exterior.jpg' WHERE name = 'LuxStay Dubai';
UPDATE hotels SET image = 'hotel_abudhabi_exterior.jpg' WHERE name = 'LuxStay Abu Dhabi';
UPDATE hotels SET image = 'hotel_tokyo_exterior.jpg' WHERE name = 'LuxStay Tokyo';
UPDATE hotels SET image = 'hotel_kyoto_exterior.jpg' WHERE name = 'LuxStay Kyoto Gion';
UPDATE hotels SET image = 'hotel_london_exterior.jpg' WHERE name = 'LuxStay London';
UPDATE hotels SET image = 'hotel_edinburgh_exterior.jpg' WHERE name = 'LuxStay Edinburgh Castle';

-- Hotel gallery images
INSERT INTO hotel_images (hotel_id, image_path)
SELECT h.id, 'hotel_newyork_lobby.jpg' FROM hotels h
WHERE h.name = 'LuxStay New York'
  AND NOT EXISTS (SELECT 1 FROM hotel_images hi WHERE hi.hotel_id = h.id AND hi.image_path = 'hotel_newyork_lobby.jpg');
INSERT INTO hotel_images (hotel_id, image_path)
SELECT h.id, 'hotel_newyork_signature.jpg' FROM hotels h
WHERE h.name = 'LuxStay New York'
  AND NOT EXISTS (SELECT 1 FROM hotel_images hi WHERE hi.hotel_id = h.id AND hi.image_path = 'hotel_newyork_signature.jpg');
INSERT INTO hotel_images (hotel_id, image_path)
SELECT h.id, 'hotel_beverlyhills_lobby.jpg' FROM hotels h
WHERE h.name = 'LuxStay Beverly Hills'
  AND NOT EXISTS (SELECT 1 FROM hotel_images hi WHERE hi.hotel_id = h.id AND hi.image_path = 'hotel_beverlyhills_lobby.jpg');
INSERT INTO hotel_images (hotel_id, image_path)
SELECT h.id, 'hotel_beverlyhills_signature.jpg' FROM hotels h
WHERE h.name = 'LuxStay Beverly Hills'
  AND NOT EXISTS (SELECT 1 FROM hotel_images hi WHERE hi.hotel_id = h.id AND hi.image_path = 'hotel_beverlyhills_signature.jpg');
INSERT INTO hotel_images (hotel_id, image_path)
SELECT h.id, 'hotel_paris_lobby.jpg' FROM hotels h
WHERE h.name = 'LuxStay Paris'
  AND NOT EXISTS (SELECT 1 FROM hotel_images hi WHERE hi.hotel_id = h.id AND hi.image_path = 'hotel_paris_lobby.jpg');
INSERT INTO hotel_images (hotel_id, image_path)
SELECT h.id, 'hotel_paris_signature.jpg' FROM hotels h
WHERE h.name = 'LuxStay Paris'
  AND NOT EXISTS (SELECT 1 FROM hotel_images hi WHERE hi.hotel_id = h.id AND hi.image_path = 'hotel_paris_signature.jpg');
INSERT INTO hotel_images (hotel_id, image_path)
SELECT h.id, 'hotel_cotedazur_lobby.jpg' FROM hotels h
WHERE h.name = 'LuxStay Côte d''Azur'
  AND NOT EXISTS (SELECT 1 FROM hotel_images hi WHERE hi.hotel_id = h.id AND hi.image_path = 'hotel_cotedazur_lobby.jpg');
INSERT INTO hotel_images (hotel_id, image_path)
SELECT h.id, 'hotel_cotedazur_signature.jpg' FROM hotels h
WHERE h.name = 'LuxStay Côte d''Azur'
  AND NOT EXISTS (SELECT 1 FROM hotel_images hi WHERE hi.hotel_id = h.id AND hi.image_path = 'hotel_cotedazur_signature.jpg');
INSERT INTO hotel_images (hotel_id, image_path)
SELECT h.id, 'hotel_dubai_lobby.jpg' FROM hotels h
WHERE h.name = 'LuxStay Dubai'
  AND NOT EXISTS (SELECT 1 FROM hotel_images hi WHERE hi.hotel_id = h.id AND hi.image_path = 'hotel_dubai_lobby.jpg');
INSERT INTO hotel_images (hotel_id, image_path)
SELECT h.id, 'hotel_dubai_signature.jpg' FROM hotels h
WHERE h.name = 'LuxStay Dubai'
  AND NOT EXISTS (SELECT 1 FROM hotel_images hi WHERE hi.hotel_id = h.id AND hi.image_path = 'hotel_dubai_signature.jpg');
INSERT INTO hotel_images (hotel_id, image_path)
SELECT h.id, 'hotel_abudhabi_lobby.jpg' FROM hotels h
WHERE h.name = 'LuxStay Abu Dhabi'
  AND NOT EXISTS (SELECT 1 FROM hotel_images hi WHERE hi.hotel_id = h.id AND hi.image_path = 'hotel_abudhabi_lobby.jpg');
INSERT INTO hotel_images (hotel_id, image_path)
SELECT h.id, 'hotel_abudhabi_signature.jpg' FROM hotels h
WHERE h.name = 'LuxStay Abu Dhabi'
  AND NOT EXISTS (SELECT 1 FROM hotel_images hi WHERE hi.hotel_id = h.id AND hi.image_path = 'hotel_abudhabi_signature.jpg');
INSERT INTO hotel_images (hotel_id, image_path)
SELECT h.id, 'hotel_tokyo_lobby.jpg' FROM hotels h
WHERE h.name = 'LuxStay Tokyo'
  AND NOT EXISTS (SELECT 1 FROM hotel_images hi WHERE hi.hotel_id = h.id AND hi.image_path = 'hotel_tokyo_lobby.jpg');
INSERT INTO hotel_images (hotel_id, image_path)
SELECT h.id, 'hotel_tokyo_signature.jpg' FROM hotels h
WHERE h.name = 'LuxStay Tokyo'
  AND NOT EXISTS (SELECT 1 FROM hotel_images hi WHERE hi.hotel_id = h.id AND hi.image_path = 'hotel_tokyo_signature.jpg');
INSERT INTO hotel_images (hotel_id, image_path)
SELECT h.id, 'hotel_kyoto_lobby.jpg' FROM hotels h
WHERE h.name = 'LuxStay Kyoto Gion'
  AND NOT EXISTS (SELECT 1 FROM hotel_images hi WHERE hi.hotel_id = h.id AND hi.image_path = 'hotel_kyoto_lobby.jpg');
INSERT INTO hotel_images (hotel_id, image_path)
SELECT h.id, 'hotel_kyoto_signature.jpg' FROM hotels h
WHERE h.name = 'LuxStay Kyoto Gion'
  AND NOT EXISTS (SELECT 1 FROM hotel_images hi WHERE hi.hotel_id = h.id AND hi.image_path = 'hotel_kyoto_signature.jpg');
INSERT INTO hotel_images (hotel_id, image_path)
SELECT h.id, 'hotel_london_lobby.jpg' FROM hotels h
WHERE h.name = 'LuxStay London'
  AND NOT EXISTS (SELECT 1 FROM hotel_images hi WHERE hi.hotel_id = h.id AND hi.image_path = 'hotel_london_lobby.jpg');
INSERT INTO hotel_images (hotel_id, image_path)
SELECT h.id, 'hotel_london_signature.jpg' FROM hotels h
WHERE h.name = 'LuxStay London'
  AND NOT EXISTS (SELECT 1 FROM hotel_images hi WHERE hi.hotel_id = h.id AND hi.image_path = 'hotel_london_signature.jpg');
INSERT INTO hotel_images (hotel_id, image_path)
SELECT h.id, 'hotel_edinburgh_lobby.jpg' FROM hotels h
WHERE h.name = 'LuxStay Edinburgh Castle'
  AND NOT EXISTS (SELECT 1 FROM hotel_images hi WHERE hi.hotel_id = h.id AND hi.image_path = 'hotel_edinburgh_lobby.jpg');
INSERT INTO hotel_images (hotel_id, image_path)
SELECT h.id, 'hotel_edinburgh_signature.jpg' FROM hotels h
WHERE h.name = 'LuxStay Edinburgh Castle'
  AND NOT EXISTS (SELECT 1 FROM hotel_images hi WHERE hi.hotel_id = h.id AND hi.image_path = 'hotel_edinburgh_signature.jpg');

-- Main room images
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_newyork_single_bed.jpg'
WHERE h.city = 'New York' AND r.type = 'single';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_newyork_double_bed.jpg'
WHERE h.city = 'New York' AND r.type = 'double';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_newyork_suite_bed.jpg'
WHERE h.city = 'New York' AND r.type = 'suite';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_newyork_deluxe_bed.jpg'
WHERE h.city = 'New York' AND r.type = 'deluxe';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_beverlyhills_single_bed.jpg'
WHERE h.city = 'Los Angeles' AND r.type = 'single';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_beverlyhills_double_bed.jpg'
WHERE h.city = 'Los Angeles' AND r.type = 'double';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_beverlyhills_suite_bed.jpg'
WHERE h.city = 'Los Angeles' AND r.type = 'suite';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_beverlyhills_deluxe_bed.jpg'
WHERE h.city = 'Los Angeles' AND r.type = 'deluxe';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_paris_single_bed.jpg'
WHERE h.city = 'Paris' AND r.type = 'single';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_paris_double_bed.jpg'
WHERE h.city = 'Paris' AND r.type = 'double';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_paris_suite_bed.jpg'
WHERE h.city = 'Paris' AND r.type = 'suite';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_paris_deluxe_bed.jpg'
WHERE h.city = 'Paris' AND r.type = 'deluxe';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_cotedazur_single_bed.jpg'
WHERE h.city = 'Nice' AND r.type = 'single';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_cotedazur_double_bed.jpg'
WHERE h.city = 'Nice' AND r.type = 'double';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_cotedazur_suite_bed.jpg'
WHERE h.city = 'Nice' AND r.type = 'suite';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_cotedazur_deluxe_bed.jpg'
WHERE h.city = 'Nice' AND r.type = 'deluxe';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_dubai_single_bed.jpg'
WHERE h.city = 'Dubai' AND r.type = 'single';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_dubai_double_bed.jpg'
WHERE h.city = 'Dubai' AND r.type = 'double';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_dubai_suite_bed.jpg'
WHERE h.city = 'Dubai' AND r.type = 'suite';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_dubai_deluxe_bed.jpg'
WHERE h.city = 'Dubai' AND r.type = 'deluxe';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_abudhabi_single_bed.jpg'
WHERE h.city = 'Abu Dhabi' AND r.type = 'single';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_abudhabi_double_bed.jpg'
WHERE h.city = 'Abu Dhabi' AND r.type = 'double';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_abudhabi_suite_bed.jpg'
WHERE h.city = 'Abu Dhabi' AND r.type = 'suite';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_abudhabi_deluxe_bed.jpg'
WHERE h.city = 'Abu Dhabi' AND r.type = 'deluxe';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_tokyo_single_bed.jpg'
WHERE h.city = 'Tokyo' AND r.type = 'single';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_tokyo_double_bed.jpg'
WHERE h.city = 'Tokyo' AND r.type = 'double';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_tokyo_suite_bed.jpg'
WHERE h.city = 'Tokyo' AND r.type = 'suite';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_tokyo_deluxe_bed.jpg'
WHERE h.city = 'Tokyo' AND r.type = 'deluxe';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_kyoto_single_bed.jpg'
WHERE h.city = 'Kyoto' AND r.type = 'single';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_kyoto_double_bed.jpg'
WHERE h.city = 'Kyoto' AND r.type = 'double';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_kyoto_suite_bed.jpg'
WHERE h.city = 'Kyoto' AND r.type = 'suite';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_kyoto_deluxe_bed.jpg'
WHERE h.city = 'Kyoto' AND r.type = 'deluxe';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_london_single_bed.jpg'
WHERE h.city = 'London' AND r.type = 'single';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_london_double_bed.jpg'
WHERE h.city = 'London' AND r.type = 'double';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_london_suite_bed.jpg'
WHERE h.city = 'London' AND r.type = 'suite';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_london_deluxe_bed.jpg'
WHERE h.city = 'London' AND r.type = 'deluxe';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_edinburgh_single_bed.jpg'
WHERE h.city = 'Edinburgh' AND r.type = 'single';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_edinburgh_double_bed.jpg'
WHERE h.city = 'Edinburgh' AND r.type = 'double';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_edinburgh_suite_bed.jpg'
WHERE h.city = 'Edinburgh' AND r.type = 'suite';
UPDATE rooms r
JOIN hotels h ON h.id = r.hotel_id
SET r.image = 'room_edinburgh_deluxe_bed.jpg'
WHERE h.city = 'Edinburgh' AND r.type = 'deluxe';

-- Room gallery images
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_newyork_single_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'New York' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_newyork_single_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_newyork_single_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'New York' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_newyork_single_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_newyork_single_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'New York' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_newyork_single_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_newyork_double_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'New York' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_newyork_double_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_newyork_double_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'New York' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_newyork_double_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_newyork_double_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'New York' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_newyork_double_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_newyork_suite_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'New York' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_newyork_suite_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_newyork_suite_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'New York' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_newyork_suite_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_newyork_suite_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'New York' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_newyork_suite_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_newyork_deluxe_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'New York' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_newyork_deluxe_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_newyork_deluxe_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'New York' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_newyork_deluxe_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_newyork_deluxe_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'New York' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_newyork_deluxe_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_beverlyhills_single_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Los Angeles' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_beverlyhills_single_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_beverlyhills_single_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Los Angeles' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_beverlyhills_single_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_beverlyhills_single_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Los Angeles' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_beverlyhills_single_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_beverlyhills_double_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Los Angeles' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_beverlyhills_double_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_beverlyhills_double_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Los Angeles' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_beverlyhills_double_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_beverlyhills_double_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Los Angeles' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_beverlyhills_double_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_beverlyhills_suite_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Los Angeles' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_beverlyhills_suite_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_beverlyhills_suite_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Los Angeles' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_beverlyhills_suite_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_beverlyhills_suite_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Los Angeles' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_beverlyhills_suite_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_beverlyhills_deluxe_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Los Angeles' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_beverlyhills_deluxe_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_beverlyhills_deluxe_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Los Angeles' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_beverlyhills_deluxe_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_beverlyhills_deluxe_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Los Angeles' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_beverlyhills_deluxe_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_paris_single_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Paris' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_paris_single_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_paris_single_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Paris' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_paris_single_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_paris_single_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Paris' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_paris_single_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_paris_double_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Paris' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_paris_double_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_paris_double_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Paris' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_paris_double_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_paris_double_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Paris' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_paris_double_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_paris_suite_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Paris' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_paris_suite_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_paris_suite_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Paris' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_paris_suite_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_paris_suite_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Paris' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_paris_suite_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_paris_deluxe_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Paris' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_paris_deluxe_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_paris_deluxe_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Paris' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_paris_deluxe_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_paris_deluxe_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Paris' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_paris_deluxe_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_cotedazur_single_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Nice' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_cotedazur_single_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_cotedazur_single_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Nice' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_cotedazur_single_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_cotedazur_single_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Nice' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_cotedazur_single_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_cotedazur_double_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Nice' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_cotedazur_double_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_cotedazur_double_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Nice' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_cotedazur_double_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_cotedazur_double_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Nice' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_cotedazur_double_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_cotedazur_suite_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Nice' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_cotedazur_suite_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_cotedazur_suite_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Nice' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_cotedazur_suite_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_cotedazur_suite_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Nice' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_cotedazur_suite_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_cotedazur_deluxe_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Nice' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_cotedazur_deluxe_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_cotedazur_deluxe_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Nice' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_cotedazur_deluxe_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_cotedazur_deluxe_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Nice' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_cotedazur_deluxe_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_dubai_single_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Dubai' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_dubai_single_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_dubai_single_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Dubai' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_dubai_single_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_dubai_single_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Dubai' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_dubai_single_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_dubai_double_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Dubai' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_dubai_double_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_dubai_double_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Dubai' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_dubai_double_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_dubai_double_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Dubai' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_dubai_double_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_dubai_suite_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Dubai' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_dubai_suite_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_dubai_suite_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Dubai' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_dubai_suite_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_dubai_suite_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Dubai' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_dubai_suite_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_dubai_deluxe_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Dubai' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_dubai_deluxe_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_dubai_deluxe_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Dubai' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_dubai_deluxe_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_dubai_deluxe_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Dubai' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_dubai_deluxe_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_abudhabi_single_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Abu Dhabi' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_abudhabi_single_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_abudhabi_single_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Abu Dhabi' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_abudhabi_single_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_abudhabi_single_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Abu Dhabi' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_abudhabi_single_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_abudhabi_double_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Abu Dhabi' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_abudhabi_double_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_abudhabi_double_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Abu Dhabi' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_abudhabi_double_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_abudhabi_double_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Abu Dhabi' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_abudhabi_double_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_abudhabi_suite_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Abu Dhabi' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_abudhabi_suite_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_abudhabi_suite_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Abu Dhabi' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_abudhabi_suite_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_abudhabi_suite_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Abu Dhabi' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_abudhabi_suite_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_abudhabi_deluxe_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Abu Dhabi' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_abudhabi_deluxe_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_abudhabi_deluxe_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Abu Dhabi' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_abudhabi_deluxe_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_abudhabi_deluxe_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Abu Dhabi' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_abudhabi_deluxe_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_tokyo_single_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Tokyo' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_tokyo_single_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_tokyo_single_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Tokyo' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_tokyo_single_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_tokyo_single_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Tokyo' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_tokyo_single_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_tokyo_double_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Tokyo' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_tokyo_double_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_tokyo_double_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Tokyo' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_tokyo_double_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_tokyo_double_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Tokyo' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_tokyo_double_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_tokyo_suite_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Tokyo' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_tokyo_suite_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_tokyo_suite_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Tokyo' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_tokyo_suite_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_tokyo_suite_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Tokyo' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_tokyo_suite_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_tokyo_deluxe_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Tokyo' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_tokyo_deluxe_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_tokyo_deluxe_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Tokyo' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_tokyo_deluxe_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_tokyo_deluxe_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Tokyo' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_tokyo_deluxe_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_kyoto_single_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Kyoto' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_kyoto_single_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_kyoto_single_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Kyoto' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_kyoto_single_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_kyoto_single_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Kyoto' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_kyoto_single_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_kyoto_double_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Kyoto' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_kyoto_double_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_kyoto_double_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Kyoto' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_kyoto_double_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_kyoto_double_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Kyoto' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_kyoto_double_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_kyoto_suite_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Kyoto' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_kyoto_suite_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_kyoto_suite_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Kyoto' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_kyoto_suite_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_kyoto_suite_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Kyoto' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_kyoto_suite_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_kyoto_deluxe_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Kyoto' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_kyoto_deluxe_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_kyoto_deluxe_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Kyoto' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_kyoto_deluxe_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_kyoto_deluxe_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Kyoto' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_kyoto_deluxe_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_london_single_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'London' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_london_single_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_london_single_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'London' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_london_single_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_london_single_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'London' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_london_single_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_london_double_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'London' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_london_double_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_london_double_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'London' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_london_double_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_london_double_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'London' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_london_double_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_london_suite_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'London' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_london_suite_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_london_suite_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'London' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_london_suite_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_london_suite_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'London' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_london_suite_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_london_deluxe_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'London' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_london_deluxe_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_london_deluxe_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'London' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_london_deluxe_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_london_deluxe_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'London' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_london_deluxe_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_edinburgh_single_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Edinburgh' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_edinburgh_single_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_edinburgh_single_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Edinburgh' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_edinburgh_single_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_edinburgh_single_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Edinburgh' AND r.type = 'single'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_edinburgh_single_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_edinburgh_double_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Edinburgh' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_edinburgh_double_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_edinburgh_double_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Edinburgh' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_edinburgh_double_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_edinburgh_double_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Edinburgh' AND r.type = 'double'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_edinburgh_double_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_edinburgh_suite_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Edinburgh' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_edinburgh_suite_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_edinburgh_suite_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Edinburgh' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_edinburgh_suite_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_edinburgh_suite_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Edinburgh' AND r.type = 'suite'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_edinburgh_suite_bath.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_edinburgh_deluxe_view.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Edinburgh' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_edinburgh_deluxe_view.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_edinburgh_deluxe_detail.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Edinburgh' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_edinburgh_deluxe_detail.jpg');
INSERT INTO room_images (room_id, image_path)
SELECT r.id, 'room_edinburgh_deluxe_bath.jpg' FROM rooms r
JOIN hotels h ON h.id = r.hotel_id
WHERE h.city = 'Edinburgh' AND r.type = 'deluxe'
  AND NOT EXISTS (SELECT 1 FROM room_images ri WHERE ri.room_id = r.id AND ri.image_path = 'room_edinburgh_deluxe_bath.jpg');
