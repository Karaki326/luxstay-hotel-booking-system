-- LuxStay Hotel Booking System
-- Complete Schema + Seed Data (v2 — multi-hotel)

CREATE DATABASE IF NOT EXISTS luxstay CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE luxstay;

-- ============================================================
-- DROP (order respects FK constraints)
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS hotel_images;
DROP TABLE IF EXISTS room_images;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS rooms;
DROP TABLE IF EXISTS hotels;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- TABLES
-- ============================================================

CREATE TABLE users (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100)  NOT NULL,
  email      VARCHAR(150)  UNIQUE NOT NULL,
  password   VARCHAR(255)  NOT NULL,
  role       ENUM('guest','receptionist','admin') DEFAULT 'guest',
  phone      VARCHAR(20),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE hotels (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(150) NOT NULL,
  country     VARCHAR(100) NOT NULL,
  city        VARCHAR(100) NOT NULL,
  address     VARCHAR(255),
  description TEXT,
  image       VARCHAR(255),
  star_rating TINYINT DEFAULT 5,
  status      ENUM('active','inactive') DEFAULT 'active',
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE rooms (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  hotel_id        INT NOT NULL,
  room_number     VARCHAR(10) UNIQUE NOT NULL,
  type            ENUM('single','double','suite','deluxe') NOT NULL,
  price_per_night DECIMAL(10,2) NOT NULL,
  capacity        INT NOT NULL,
  description     TEXT,
  status          ENUM('available','maintenance') DEFAULT 'available',
  image           VARCHAR(255),
  CONSTRAINT fk_rooms_hotel FOREIGN KEY (hotel_id) REFERENCES hotels(id)
);

CREATE TABLE bookings (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  room_id     INT NOT NULL,
  check_in    DATE NOT NULL,
  check_out   DATE NOT NULL,
  guests      INT NOT NULL,
  total_price DECIMAL(10,2) NOT NULL,
  status      ENUM('pending','confirmed','checked_in','completed','cancelled') DEFAULT 'pending',
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (room_id) REFERENCES rooms(id),
  INDEX idx_room_dates (room_id, check_in, check_out),
  INDEX idx_user       (user_id),
  INDEX idx_status     (status)
);

CREATE TABLE payments (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  booking_id      INT NOT NULL,
  amount          DECIMAL(10,2) NOT NULL,
  method          ENUM('cash','card','online') NOT NULL,
  status          ENUM('pending','paid','refunded') DEFAULT 'pending',
  transaction_ref VARCHAR(100),
  paid_at         TIMESTAMP NULL,
  FOREIGN KEY (booking_id) REFERENCES bookings(id)
);

CREATE TABLE reviews (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  room_id    INT NOT NULL,
  booking_id INT NOT NULL,
  rating     TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
  comment    TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)    REFERENCES users(id),
  FOREIGN KEY (room_id)    REFERENCES rooms(id),
  FOREIGN KEY (booking_id) REFERENCES bookings(id),
  UNIQUE KEY one_review_per_booking (booking_id)
);

CREATE TABLE notifications (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  title      VARCHAR(150) NOT NULL,
  message    TEXT NOT NULL,
  is_read    TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE hotel_images (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  hotel_id   INT NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
);

CREATE TABLE room_images (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  room_id    INT NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
);

-- ============================================================
-- SEED: USERS
-- Passwords (bcrypt): Admin@1234 / Recept@1234 / Guest@1234
-- ============================================================

INSERT INTO users (name, email, password, role, phone) VALUES
('Admin User',    'admin@luxstay.com',     '$2y$10$6fyoQFiKWZB7S13drrIao.HN9lzi/3dsdWzGawBumjl6Sz9L0ihOe', 'admin',        '+1-555-0001'),
('Sarah Johnson', 'reception@luxstay.com', '$2y$10$Lw11GtFXEhulUL.Xzb6VgufFbZ.SSnfC4HAsZ7NuonJe/gK4b6LP6', 'receptionist', '+1-555-0002'),
('Alice Smith',   'alice@example.com',     '$2y$10$xgclXMhvHd9yxWEa/D8i8es9tvmN9AadsrHQJJE0FDa9Nm/jj2QXq', 'guest',        '+1-555-0101'),
('Bob Williams',  'bob@example.com',       '$2y$10$vILMOhRsCYY4w0C4KPW1R.vW6qCByMGlHOs.pmNFiXlK7BmW1gTJ.', 'guest',        '+1-555-0102'),
('Carol Davis',   'carol@example.com',     '$2y$10$Kr/lH2wn53gy9lD9vuCB9.HYQHLgwwWs3duTwbgxv3WpXLbwzsS2O', 'guest',        '+1-555-0103');

-- ============================================================
-- SEED: HOTELS (2 per country)
-- ============================================================

INSERT INTO hotels (name, country, city, address, description, image, star_rating, status) VALUES
-- United States
('LuxStay New York',       'United States', 'New York',    '350 Fifth Avenue, New York, NY 10118',                   'Towering above Midtown Manhattan with direct views of the Empire State Building, LuxStay New York offers a rooftop infinity pool, two-Michelin-star restaurant, and seamless access to world-class culture and shopping.', 'hotel_newyork_exterior.jpg', 5, 'active'),
('LuxStay Beverly Hills',  'United States', 'Los Angeles', '9876 Wilshire Blvd, Beverly Hills, CA 90210',            'Nestled in the glamorous heart of Beverly Hills with sweeping views of the Hollywood Hills. Guests enjoy a rooftop infinity pool, world-class spa, Michelin-starred dining, and a private fleet of Rolls-Royces.', 'hotel_beverlyhills_exterior.jpg', 5, 'active'),
-- France
('LuxStay Paris',          'France',        'Paris',       '15 Place Vendôme, Paris 75001',                          'Steps from the Place Vendôme and the Jardin des Tuileries, LuxStay Paris is an ode to Haussmann grandeur. Expect hand-painted ceilings, a legendary champagne bar, and Eiffel Tower views from the panoramic terrace.', 'hotel_paris_exterior.jpg', 5, 'active'),
('LuxStay Côte d''Azur',   'France',        'Nice',        '15 Promenade des Anglais, Nice 06000',                   'Overlooking the shimmering Mediterranean along the Promenade des Anglais, our Côte d''Azur property radiates Belle Époque elegance. Enjoy Provençal haute cuisine, private beach cabanas, and a thalassotherapy spa.', 'hotel_cotedazur_exterior.jpg', 5, 'active'),
-- UAE
('LuxStay Dubai',          'UAE',           'Dubai',       'Sheikh Zayed Road, Downtown Dubai, UAE',                 'Rising dramatically alongside the Burj Khalifa, LuxStay Dubai redefines Arabian opulence with a sprawling infinity pool, gold-leaf-adorned suites, private desert safaris, and unobstructed Dubai Fountain views.', 'hotel_dubai_exterior.jpg', 5, 'active'),
('LuxStay Abu Dhabi',      'UAE',           'Abu Dhabi',   '1 Corniche Road, Abu Dhabi',                             'Set along Abu Dhabi''s magnificent Corniche waterfront, this five-star palace blends timeless Islamic architecture with modern opulence. Enjoy a private beach, four pools, and bespoke desert camel safari experiences.', 'hotel_abudhabi_exterior.jpg', 5, 'active'),
-- Japan
('LuxStay Tokyo',          'Japan',         'Tokyo',       '1-1 Roppongi, Minato, Tokyo 106-0032',                   'Perched in the sophisticated Roppongi Hills district, LuxStay Tokyo blends cutting-edge Japanese design with omotenashi hospitality. Enjoy omakase dining, a serene onsen spa floor, and views of Mount Fuji.', 'hotel_tokyo_exterior.jpg', 5, 'active'),
('LuxStay Kyoto Gion',     'Japan',         'Kyoto',       '45 Gionmachi Minamigawa, Higashiyama, Kyoto 605-0074',   'Hidden within the lantern-lit lanes of the legendary Gion geisha district, this ryokan-inspired retreat features private engawa verandas, kaiseki breakfast, and exclusive access to Fushimi Inari at dawn.', 'hotel_kyoto_exterior.jpg', 5, 'active'),
-- United Kingdom
('LuxStay London',         'United Kingdom','London',      '30 St James''s Street, London SW1A 1HB',                 'Situated on the historic St James''s Street in Royal London, LuxStay London has hosted royalty and heads of state for generations. Enjoy traditional afternoon tea, a subterranean spa, and curated Mayfair experiences.', 'hotel_london_exterior.jpg', 5, 'active'),
('LuxStay Edinburgh Castle','United Kingdom','Edinburgh',  '45 Royal Mile, Edinburgh EH1 2PB, Scotland',             'Commanding the most dramatic address in Scotland on the Royal Mile with castle views, this grand Victorian manor offers rare single malts in the whisky library and exclusive Highland day adventures.', 'hotel_edinburgh_exterior.jpg', 5, 'active');

-- ============================================================
-- SEED: ROOMS (8 per hotel — hotel IDs 1-10 in order above)
-- ============================================================

INSERT INTO rooms (hotel_id, room_number, type, price_per_night, capacity, description, image, status) VALUES
-- Hotel 1: LuxStay New York
(1,'NY101','single', 220,1,'A thoughtfully designed room with a plush queen bed, designer furnishings, marble bathroom, and high-speed Wi-Fi. Perfect for the discerning solo traveller.','room_newyork_single_bed.jpg','available'),
(1,'NY102','single', 240,1,'A bright room with city views, a comfortable queen bed, work desk, espresso machine, and a modern en-suite bathroom.','room_newyork_single_bed.jpg','available'),
(1,'NY201','double', 340,2,'A spacious room with a king-size bed, elegant décor, floor-to-ceiling windows, and a spa-like en-suite. Ideal for couples.','room_newyork_double_bed.jpg','available'),
(1,'NY202','double', 360,2,'An elegantly furnished room with Manhattan views, a king bed, walk-in wardrobe, Nespresso machine, and double vanity en-suite.','room_newyork_double_bed.jpg','available'),
(1,'NY301','suite', 699,4,'An expansive suite with a separate living area, walk-in wardrobe, and a marble bathroom with deep soaking tub. Includes dedicated concierge service.','room_newyork_suite_bed.jpg','available'),
(1,'NY302','suite', 750,4,'A contemporary suite with a private terrace, open-plan lounge, kitchenette, and a lavish bathroom with freestanding tub and walk-in shower.','room_newyork_suite_bed.jpg','available'),
(1,'NY401','deluxe', 1299,6,'The pinnacle of luxury — a palatial room with panoramic NYC views, private terrace, home cinema, butler service, and bespoke interior design.','room_newyork_deluxe_bed.jpg','available'),
(1,'NY402','deluxe', 1499,8,'An opulent penthouse spanning the entire top floor with two king beds, rooftop jacuzzi, personal concierge, and bespoke turndown service.','room_newyork_deluxe_bed.jpg','available'),
-- Hotel 2: LuxStay Beverly Hills
(2,'LA101','single', 320,1,'A thoughtfully designed room with a plush queen bed, designer furnishings, marble bathroom, and high-speed Wi-Fi. Perfect for the discerning solo traveller.','room_beverlyhills_single_bed.jpg','available'),
(2,'LA102','single', 340,1,'A bright room with Hollywood Hills views, a comfortable queen bed, work desk, espresso machine, and a modern en-suite bathroom.','room_beverlyhills_single_bed.jpg','available'),
(2,'LA201','double', 480,2,'A spacious room with a king-size bed, elegant décor, floor-to-ceiling windows, and a spa-like en-suite. Ideal for couples.','room_beverlyhills_double_bed.jpg','available'),
(2,'LA202','double', 510,2,'An elegantly furnished room with canyon views, a king bed, walk-in wardrobe, Nespresso machine, and double vanity en-suite.','room_beverlyhills_double_bed.jpg','available'),
(2,'LA301','suite', 950,4,'An expansive suite with a separate living area, walk-in wardrobe, and a marble bathroom with deep soaking tub. Includes dedicated concierge service.','room_beverlyhills_suite_bed.jpg','available'),
(2,'LA302','suite', 1050,4,'A contemporary suite with a private terrace, open-plan lounge, kitchenette, and a lavish bathroom with freestanding tub and walk-in shower.','room_beverlyhills_suite_bed.jpg','available'),
(2,'LA401','deluxe', 1800,6,'The pinnacle of luxury — a palatial room with panoramic LA views, private terrace, home cinema, butler service, and bespoke interior design.','room_beverlyhills_deluxe_bed.jpg','available'),
(2,'LA402','deluxe', 2100,8,'An opulent penthouse with two king beds, rooftop jacuzzi, personal concierge, celebrity chef access, and bespoke turndown service.','room_beverlyhills_deluxe_bed.jpg','available'),
-- Hotel 3: LuxStay Paris
(3,'P101','single', 240,1,'A thoughtfully designed room with a plush queen bed, designer furnishings, marble bathroom, and high-speed Wi-Fi. Perfect for the discerning solo traveller.','room_paris_single_bed.jpg','available'),
(3,'P102','single', 260,1,'A bright room with garden views, a comfortable queen bed, work desk, espresso machine, and a modern en-suite bathroom.','room_paris_single_bed.jpg','available'),
(3,'P201','double', 370,2,'A spacious room with a king-size bed, elegant French décor, floor-to-ceiling windows, and a spa-like en-suite. Ideal for couples.','room_paris_double_bed.jpg','available'),
(3,'P202','double', 390,2,'An elegantly furnished room with city views, a king bed, walk-in wardrobe, Nespresso machine, and double vanity en-suite.','room_paris_double_bed.jpg','available'),
(3,'P301','suite', 780,4,'An expansive suite with a separate living area, walk-in wardrobe, and a marble bathroom with deep soaking tub. Includes dedicated concierge service.','room_paris_suite_bed.jpg','available'),
(3,'P302','suite', 850,4,'A contemporary suite with a private terrace overlooking Paris rooftops, open-plan lounge, kitchenette, and a lavish bathroom.','room_paris_suite_bed.jpg','available'),
(3,'P401','deluxe', 1500,6,'The pinnacle of luxury — a palatial room with Eiffel Tower views, private terrace, home cinema, butler service, and bespoke interior design.','room_paris_deluxe_bed.jpg','available'),
(3,'P402','deluxe', 1750,8,'An opulent penthouse with two king beds, champagne bar, personal concierge, and breathtaking Parisian skyline views.','room_paris_deluxe_bed.jpg','available'),
-- Hotel 4: LuxStay Côte d'Azur
(4,'N101','single', 270,1,'A thoughtfully designed room with a plush queen bed, designer furnishings, marble bathroom, and high-speed Wi-Fi. Perfect for the discerning solo traveller.','room_cotedazur_single_bed.jpg','available'),
(4,'N102','single', 290,1,'A bright room with Mediterranean views, a comfortable queen bed, work desk, espresso machine, and a modern en-suite bathroom.','room_cotedazur_single_bed.jpg','available'),
(4,'N201','double', 420,2,'A spacious room with a king-size bed, Riviera-inspired décor, floor-to-ceiling windows, and a spa-like en-suite. Ideal for couples.','room_cotedazur_double_bed.jpg','available'),
(4,'N202','double', 450,2,'An elegantly furnished room with sea views, a king bed, walk-in wardrobe, Nespresso machine, and double vanity en-suite.','room_cotedazur_double_bed.jpg','available'),
(4,'N301','suite', 880,4,'An expansive suite with a separate living area, walk-in wardrobe, and a marble bathroom with deep soaking tub. Includes dedicated concierge service.','room_cotedazur_suite_bed.jpg','available'),
(4,'N302','suite', 950,4,'A contemporary suite with a private terrace overlooking the Mediterranean, open-plan lounge, kitchenette, and lavish bathroom.','room_cotedazur_suite_bed.jpg','available'),
(4,'N401','deluxe', 1600,6,'The pinnacle of luxury — a palatial room with panoramic Riviera views, private terrace, home cinema, butler service, and bespoke interior design.','room_cotedazur_deluxe_bed.jpg','available'),
(4,'N402','deluxe', 1900,8,'An opulent penthouse with two king beds, private infinity pool access, personal concierge, and sweeping Côte d''Azur vistas.','room_cotedazur_deluxe_bed.jpg','available'),
-- Hotel 5: LuxStay Dubai
(5,'D101','single', 280,1,'A thoughtfully designed room with a plush queen bed, Arabian-inspired furnishings, marble bathroom, and high-speed Wi-Fi.','room_dubai_single_bed.jpg','available'),
(5,'D102','single', 300,1,'A bright room with Burj Khalifa views, a comfortable queen bed, work desk, espresso machine, and a modern en-suite bathroom.','room_dubai_single_bed.jpg','available'),
(5,'D201','double', 430,2,'A spacious room with a king-size bed, gold-accented décor, floor-to-ceiling windows, and a spa-like en-suite. Ideal for couples.','room_dubai_double_bed.jpg','available'),
(5,'D202','double', 460,2,'An elegantly furnished room with fountain views, a king bed, walk-in wardrobe, Nespresso machine, and double vanity en-suite.','room_dubai_double_bed.jpg','available'),
(5,'D301','suite', 900,4,'An expansive suite with a separate living area, walk-in wardrobe, and a marble bathroom with deep soaking tub. Includes dedicated concierge.','room_dubai_suite_bed.jpg','available'),
(5,'D302','suite', 980,4,'A contemporary suite with a private terrace overlooking the Burj Khalifa, open-plan lounge, kitchenette, and lavish bathroom.','room_dubai_suite_bed.jpg','available'),
(5,'D401','deluxe', 1750,6,'The pinnacle of luxury — a palatial room with panoramic Dubai skyline views, private terrace, home cinema, and butler service.','room_dubai_deluxe_bed.jpg','available'),
(5,'D402','deluxe', 2000,8,'An opulent penthouse with two king beds, private rooftop jacuzzi, personal concierge, and breathtaking Burj Khalifa vistas.','room_dubai_deluxe_bed.jpg','available'),
-- Hotel 6: LuxStay Abu Dhabi
(6,'AD101','single', 350,1,'A thoughtfully designed room with a plush queen bed, Islamic-inspired furnishings, marble bathroom, and high-speed Wi-Fi.','room_abudhabi_single_bed.jpg','available'),
(6,'AD102','single', 370,1,'A bright room with Gulf views, a comfortable queen bed, work desk, espresso machine, and a modern en-suite bathroom.','room_abudhabi_single_bed.jpg','available'),
(6,'AD201','double', 520,2,'A spacious room with a king-size bed, elegant décor, floor-to-ceiling windows overlooking the Corniche, and a spa-like en-suite.','room_abudhabi_double_bed.jpg','available'),
(6,'AD202','double', 560,2,'An elegantly furnished room with Arabian Gulf views, a king bed, walk-in wardrobe, Nespresso machine, and double vanity en-suite.','room_abudhabi_double_bed.jpg','available'),
(6,'AD301','suite', 1100,4,'An expansive suite with a separate living area, walk-in wardrobe, and a marble bathroom with deep soaking tub. Includes dedicated concierge.','room_abudhabi_suite_bed.jpg','available'),
(6,'AD302','suite', 1250,4,'A contemporary suite with a private terrace overlooking the Gulf, open-plan lounge, kitchenette, and a lavish bathroom.','room_abudhabi_suite_bed.jpg','available'),
(6,'AD401','deluxe', 2200,6,'The pinnacle of luxury — a palatial room with panoramic Arabian Gulf views, private terrace, home cinema, and butler service.','room_abudhabi_deluxe_bed.jpg','available'),
(6,'AD402','deluxe', 2600,8,'An opulent penthouse with two king beds, private infinity pool, personal concierge, and sweeping Corniche vistas.','room_abudhabi_deluxe_bed.jpg','available'),
-- Hotel 7: LuxStay Tokyo
(7,'T101','single', 260,1,'A thoughtfully designed room blending Japanese minimalism with modern comfort — plush queen bed, marble bathroom, and high-speed Wi-Fi.','room_tokyo_single_bed.jpg','available'),
(7,'T102','single', 280,1,'A bright room with Tokyo skyline views, a comfortable queen bed, work desk, Japanese tea set, and a modern en-suite bathroom.','room_tokyo_single_bed.jpg','available'),
(7,'T201','double', 400,2,'A spacious room with a king-size bed, Japanese-inspired décor, floor-to-ceiling windows, and a spa-like en-suite with deep soaking tub.','room_tokyo_double_bed.jpg','available'),
(7,'T202','double', 430,2,'An elegantly furnished room with city views, a king bed, walk-in wardrobe, Nespresso machine, and double vanity en-suite.','room_tokyo_double_bed.jpg','available'),
(7,'T301','suite', 820,4,'An expansive suite with a separate living area, shoji screen dividers, and a marble bathroom with deep soaking tub. Includes dedicated concierge.','room_tokyo_suite_bed.jpg','available'),
(7,'T302','suite', 900,4,'A contemporary suite with a private terrace with Mount Fuji views, open-plan lounge, kitchenette, and lavish bathroom.','room_tokyo_suite_bed.jpg','available'),
(7,'T401','deluxe', 1600,6,'The pinnacle of luxury — a palatial room with panoramic Tokyo views, private terrace, home cinema, butler service, and Japanese garden access.','room_tokyo_deluxe_bed.jpg','available'),
(7,'T402','deluxe', 1850,8,'An opulent penthouse with two king beds, private onsen bath, personal concierge, and breathtaking night skyline views.','room_tokyo_deluxe_bed.jpg','available'),
-- Hotel 8: LuxStay Kyoto Gion
(8,'KY101','single', 290,1,'An elegant room inspired by traditional machiya townhouses, featuring a plush queen bed, engawa veranda, and marble bathroom.','room_kyoto_single_bed.jpg','available'),
(8,'KY102','single', 310,1,'A serene room overlooking a private rock garden, with a queen bed, Japanese tea ceremony set, and a modern en-suite.','room_kyoto_single_bed.jpg','available'),
(8,'KY201','double', 440,2,'A spacious room with a king-size bed, shoji screen dividers, private garden view, and a spa-like soaking tub en-suite.','room_kyoto_double_bed.jpg','available'),
(8,'KY202','double', 470,2,'An elegantly furnished room with bamboo grove views, a king bed, walk-in wardrobe, and a deep Japanese soaking tub.','room_kyoto_double_bed.jpg','available'),
(8,'KY301','suite', 900,4,'An expansive ryokan-style suite with a separate tatami sitting room, walk-in wardrobe, and a hinoki wood soaking tub. Includes tea ceremony service.','room_kyoto_suite_bed.jpg','available'),
(8,'KY302','suite', 990,4,'A contemporary suite with a private engawa terrace overlooking the Gion lanterns, open-plan lounge, and lavish marble bathroom.','room_kyoto_suite_bed.jpg','available'),
(8,'KY401','deluxe', 1750,6,'The pinnacle of Kyoto luxury — a palatial suite with panoramic temple views, private garden, tea ceremony room, butler service, and a private onsen.','room_kyoto_deluxe_bed.jpg','available'),
(8,'KY402','deluxe', 2000,8,'An opulent penthouse with two king beds, private sakura garden, personal concierge, kaiseki chef, and stunning Higashiyama mountain views.','room_kyoto_deluxe_bed.jpg','available'),
-- Hotel 9: LuxStay London
(9,'L101','single', 250,1,'A thoughtfully designed room with a plush queen bed, classic British furnishings, marble bathroom, and high-speed Wi-Fi.','room_london_single_bed.jpg','available'),
(9,'L102','single', 270,1,'A bright room with St James''s Park views, a comfortable queen bed, work desk, espresso machine, and a modern en-suite bathroom.','room_london_single_bed.jpg','available'),
(9,'L201','double', 390,2,'A spacious room with a king-size bed, elegant British décor, floor-to-ceiling windows, and a spa-like en-suite. Ideal for couples.','room_london_double_bed.jpg','available'),
(9,'L202','double', 420,2,'An elegantly furnished room with palace views, a king bed, walk-in wardrobe, Nespresso machine, and double vanity en-suite.','room_london_double_bed.jpg','available'),
(9,'L301','suite', 850,4,'An expansive suite with a separate drawing room, walk-in wardrobe, and a marble bathroom with deep soaking tub. Includes dedicated concierge.','room_london_suite_bed.jpg','available'),
(9,'L302','suite', 930,4,'A contemporary suite with a private terrace overlooking Mayfair, open-plan lounge, kitchenette, and a lavish bathroom.','room_london_suite_bed.jpg','available'),
(9,'L401','deluxe', 1650,6,'The pinnacle of luxury — a palatial room with panoramic London views, private terrace, home cinema, butler service, and Savile Row partnerships.','room_london_deluxe_bed.jpg','available'),
(9,'L402','deluxe', 1900,8,'An opulent penthouse with two king beds, private rooftop terrace, personal concierge, and sweeping views from Big Ben to The Shard.','room_london_deluxe_bed.jpg','available'),
-- Hotel 10: LuxStay Edinburgh Castle
(10,'ED101','single', 250,1,'A thoughtfully designed room with a plush queen bed, Highland-inspired furnishings, marble bathroom, and high-speed Wi-Fi.','room_edinburgh_single_bed.jpg','available'),
(10,'ED102','single', 270,1,'A bright room with castle views, a comfortable queen bed, work desk, Scottish breakfast selection, and a modern en-suite.','room_edinburgh_single_bed.jpg','available'),
(10,'ED201','double', 390,2,'A spacious room with a king-size bed, tartan-accented décor, floor-to-ceiling windows, and a spa-like en-suite. Ideal for couples.','room_edinburgh_double_bed.jpg','available'),
(10,'ED202','double', 420,2,'An elegantly furnished room with Royal Mile views, a king bed, walk-in wardrobe, and a modern en-suite with rain shower.','room_edinburgh_double_bed.jpg','available'),
(10,'ED301','suite', 820,4,'An expansive suite with a separate drawing room, walk-in wardrobe, and a marble bathroom with deep soaking tub. Includes dedicated concierge.','room_edinburgh_suite_bed.jpg','available'),
(10,'ED302','suite', 900,4,'A contemporary suite with a private terrace overlooking Edinburgh Castle, open-plan lounge, whisky cabinet, and lavish bathroom.','room_edinburgh_suite_bed.jpg','available'),
(10,'ED401','deluxe', 1550,6,'The pinnacle of Scottish luxury — a palatial room with panoramic castle views, private terrace, home cinema, butler service, and whisky library access.','room_edinburgh_deluxe_bed.jpg','available'),
(10,'ED402','deluxe', 1800,8,'An opulent penthouse with two king beds, private rooftop terrace, personal concierge, and breathtaking views of the Scottish Highlands.','room_edinburgh_deluxe_bed.jpg','available');

-- ============================================================
-- SEED: HOTEL IMAGES
-- ============================================================

INSERT INTO hotel_images (hotel_id, image_path) VALUES
(1, 'hotel_newyork_lobby.jpg'),
(1, 'hotel_newyork_signature.jpg'),
(2, 'hotel_beverlyhills_lobby.jpg'),
(2, 'hotel_beverlyhills_signature.jpg'),
(3, 'hotel_paris_lobby.jpg'),
(3, 'hotel_paris_signature.jpg'),
(4, 'hotel_cotedazur_lobby.jpg'),
(4, 'hotel_cotedazur_signature.jpg'),
(5, 'hotel_dubai_lobby.jpg'),
(5, 'hotel_dubai_signature.jpg'),
(6, 'hotel_abudhabi_lobby.jpg'),
(6, 'hotel_abudhabi_signature.jpg'),
(7, 'hotel_tokyo_lobby.jpg'),
(7, 'hotel_tokyo_signature.jpg'),
(8, 'hotel_kyoto_lobby.jpg'),
(8, 'hotel_kyoto_signature.jpg'),
(9, 'hotel_london_lobby.jpg'),
(9, 'hotel_london_signature.jpg'),
(10, 'hotel_edinburgh_lobby.jpg'),
(10, 'hotel_edinburgh_signature.jpg');

-- ============================================================
-- SEED: ROOM IMAGES
-- ============================================================

INSERT INTO room_images (room_id, image_path) VALUES
(1, 'room_newyork_single_view.jpg'),
(1, 'room_newyork_single_detail.jpg'),
(1, 'room_newyork_single_bath.jpg'),
(2, 'room_newyork_single_view.jpg'),
(2, 'room_newyork_single_detail.jpg'),
(2, 'room_newyork_single_bath.jpg'),
(3, 'room_newyork_double_view.jpg'),
(3, 'room_newyork_double_detail.jpg'),
(3, 'room_newyork_double_bath.jpg'),
(4, 'room_newyork_double_view.jpg'),
(4, 'room_newyork_double_detail.jpg'),
(4, 'room_newyork_double_bath.jpg'),
(5, 'room_newyork_suite_view.jpg'),
(5, 'room_newyork_suite_detail.jpg'),
(5, 'room_newyork_suite_bath.jpg'),
(6, 'room_newyork_suite_view.jpg'),
(6, 'room_newyork_suite_detail.jpg'),
(6, 'room_newyork_suite_bath.jpg'),
(7, 'room_newyork_deluxe_view.jpg'),
(7, 'room_newyork_deluxe_detail.jpg'),
(7, 'room_newyork_deluxe_bath.jpg'),
(8, 'room_newyork_deluxe_view.jpg'),
(8, 'room_newyork_deluxe_detail.jpg'),
(8, 'room_newyork_deluxe_bath.jpg'),
(9, 'room_beverlyhills_single_view.jpg'),
(9, 'room_beverlyhills_single_detail.jpg'),
(9, 'room_beverlyhills_single_bath.jpg'),
(10, 'room_beverlyhills_single_view.jpg'),
(10, 'room_beverlyhills_single_detail.jpg'),
(10, 'room_beverlyhills_single_bath.jpg'),
(11, 'room_beverlyhills_double_view.jpg'),
(11, 'room_beverlyhills_double_detail.jpg'),
(11, 'room_beverlyhills_double_bath.jpg'),
(12, 'room_beverlyhills_double_view.jpg'),
(12, 'room_beverlyhills_double_detail.jpg'),
(12, 'room_beverlyhills_double_bath.jpg'),
(13, 'room_beverlyhills_suite_view.jpg'),
(13, 'room_beverlyhills_suite_detail.jpg'),
(13, 'room_beverlyhills_suite_bath.jpg'),
(14, 'room_beverlyhills_suite_view.jpg'),
(14, 'room_beverlyhills_suite_detail.jpg'),
(14, 'room_beverlyhills_suite_bath.jpg'),
(15, 'room_beverlyhills_deluxe_view.jpg'),
(15, 'room_beverlyhills_deluxe_detail.jpg'),
(15, 'room_beverlyhills_deluxe_bath.jpg'),
(16, 'room_beverlyhills_deluxe_view.jpg'),
(16, 'room_beverlyhills_deluxe_detail.jpg'),
(16, 'room_beverlyhills_deluxe_bath.jpg'),
(17, 'room_paris_single_view.jpg'),
(17, 'room_paris_single_detail.jpg'),
(17, 'room_paris_single_bath.jpg'),
(18, 'room_paris_single_view.jpg'),
(18, 'room_paris_single_detail.jpg'),
(18, 'room_paris_single_bath.jpg'),
(19, 'room_paris_double_view.jpg'),
(19, 'room_paris_double_detail.jpg'),
(19, 'room_paris_double_bath.jpg'),
(20, 'room_paris_double_view.jpg'),
(20, 'room_paris_double_detail.jpg'),
(20, 'room_paris_double_bath.jpg'),
(21, 'room_paris_suite_view.jpg'),
(21, 'room_paris_suite_detail.jpg'),
(21, 'room_paris_suite_bath.jpg'),
(22, 'room_paris_suite_view.jpg'),
(22, 'room_paris_suite_detail.jpg'),
(22, 'room_paris_suite_bath.jpg'),
(23, 'room_paris_deluxe_view.jpg'),
(23, 'room_paris_deluxe_detail.jpg'),
(23, 'room_paris_deluxe_bath.jpg'),
(24, 'room_paris_deluxe_view.jpg'),
(24, 'room_paris_deluxe_detail.jpg'),
(24, 'room_paris_deluxe_bath.jpg'),
(25, 'room_cotedazur_single_view.jpg'),
(25, 'room_cotedazur_single_detail.jpg'),
(25, 'room_cotedazur_single_bath.jpg'),
(26, 'room_cotedazur_single_view.jpg'),
(26, 'room_cotedazur_single_detail.jpg'),
(26, 'room_cotedazur_single_bath.jpg'),
(27, 'room_cotedazur_double_view.jpg'),
(27, 'room_cotedazur_double_detail.jpg'),
(27, 'room_cotedazur_double_bath.jpg'),
(28, 'room_cotedazur_double_view.jpg'),
(28, 'room_cotedazur_double_detail.jpg'),
(28, 'room_cotedazur_double_bath.jpg'),
(29, 'room_cotedazur_suite_view.jpg'),
(29, 'room_cotedazur_suite_detail.jpg'),
(29, 'room_cotedazur_suite_bath.jpg'),
(30, 'room_cotedazur_suite_view.jpg'),
(30, 'room_cotedazur_suite_detail.jpg'),
(30, 'room_cotedazur_suite_bath.jpg'),
(31, 'room_cotedazur_deluxe_view.jpg'),
(31, 'room_cotedazur_deluxe_detail.jpg'),
(31, 'room_cotedazur_deluxe_bath.jpg'),
(32, 'room_cotedazur_deluxe_view.jpg'),
(32, 'room_cotedazur_deluxe_detail.jpg'),
(32, 'room_cotedazur_deluxe_bath.jpg'),
(33, 'room_dubai_single_view.jpg'),
(33, 'room_dubai_single_detail.jpg'),
(33, 'room_dubai_single_bath.jpg'),
(34, 'room_dubai_single_view.jpg'),
(34, 'room_dubai_single_detail.jpg'),
(34, 'room_dubai_single_bath.jpg'),
(35, 'room_dubai_double_view.jpg'),
(35, 'room_dubai_double_detail.jpg'),
(35, 'room_dubai_double_bath.jpg'),
(36, 'room_dubai_double_view.jpg'),
(36, 'room_dubai_double_detail.jpg'),
(36, 'room_dubai_double_bath.jpg'),
(37, 'room_dubai_suite_view.jpg'),
(37, 'room_dubai_suite_detail.jpg'),
(37, 'room_dubai_suite_bath.jpg'),
(38, 'room_dubai_suite_view.jpg'),
(38, 'room_dubai_suite_detail.jpg'),
(38, 'room_dubai_suite_bath.jpg'),
(39, 'room_dubai_deluxe_view.jpg'),
(39, 'room_dubai_deluxe_detail.jpg'),
(39, 'room_dubai_deluxe_bath.jpg'),
(40, 'room_dubai_deluxe_view.jpg'),
(40, 'room_dubai_deluxe_detail.jpg'),
(40, 'room_dubai_deluxe_bath.jpg'),
(41, 'room_abudhabi_single_view.jpg'),
(41, 'room_abudhabi_single_detail.jpg'),
(41, 'room_abudhabi_single_bath.jpg'),
(42, 'room_abudhabi_single_view.jpg'),
(42, 'room_abudhabi_single_detail.jpg'),
(42, 'room_abudhabi_single_bath.jpg'),
(43, 'room_abudhabi_double_view.jpg'),
(43, 'room_abudhabi_double_detail.jpg'),
(43, 'room_abudhabi_double_bath.jpg'),
(44, 'room_abudhabi_double_view.jpg'),
(44, 'room_abudhabi_double_detail.jpg'),
(44, 'room_abudhabi_double_bath.jpg'),
(45, 'room_abudhabi_suite_view.jpg'),
(45, 'room_abudhabi_suite_detail.jpg'),
(45, 'room_abudhabi_suite_bath.jpg'),
(46, 'room_abudhabi_suite_view.jpg'),
(46, 'room_abudhabi_suite_detail.jpg'),
(46, 'room_abudhabi_suite_bath.jpg'),
(47, 'room_abudhabi_deluxe_view.jpg'),
(47, 'room_abudhabi_deluxe_detail.jpg'),
(47, 'room_abudhabi_deluxe_bath.jpg'),
(48, 'room_abudhabi_deluxe_view.jpg'),
(48, 'room_abudhabi_deluxe_detail.jpg'),
(48, 'room_abudhabi_deluxe_bath.jpg'),
(49, 'room_tokyo_single_view.jpg'),
(49, 'room_tokyo_single_detail.jpg'),
(49, 'room_tokyo_single_bath.jpg'),
(50, 'room_tokyo_single_view.jpg'),
(50, 'room_tokyo_single_detail.jpg'),
(50, 'room_tokyo_single_bath.jpg'),
(51, 'room_tokyo_double_view.jpg'),
(51, 'room_tokyo_double_detail.jpg'),
(51, 'room_tokyo_double_bath.jpg'),
(52, 'room_tokyo_double_view.jpg'),
(52, 'room_tokyo_double_detail.jpg'),
(52, 'room_tokyo_double_bath.jpg'),
(53, 'room_tokyo_suite_view.jpg'),
(53, 'room_tokyo_suite_detail.jpg'),
(53, 'room_tokyo_suite_bath.jpg'),
(54, 'room_tokyo_suite_view.jpg'),
(54, 'room_tokyo_suite_detail.jpg'),
(54, 'room_tokyo_suite_bath.jpg'),
(55, 'room_tokyo_deluxe_view.jpg'),
(55, 'room_tokyo_deluxe_detail.jpg'),
(55, 'room_tokyo_deluxe_bath.jpg'),
(56, 'room_tokyo_deluxe_view.jpg'),
(56, 'room_tokyo_deluxe_detail.jpg'),
(56, 'room_tokyo_deluxe_bath.jpg'),
(57, 'room_kyoto_single_view.jpg'),
(57, 'room_kyoto_single_detail.jpg'),
(57, 'room_kyoto_single_bath.jpg'),
(58, 'room_kyoto_single_view.jpg'),
(58, 'room_kyoto_single_detail.jpg'),
(58, 'room_kyoto_single_bath.jpg'),
(59, 'room_kyoto_double_view.jpg'),
(59, 'room_kyoto_double_detail.jpg'),
(59, 'room_kyoto_double_bath.jpg'),
(60, 'room_kyoto_double_view.jpg'),
(60, 'room_kyoto_double_detail.jpg'),
(60, 'room_kyoto_double_bath.jpg'),
(61, 'room_kyoto_suite_view.jpg'),
(61, 'room_kyoto_suite_detail.jpg'),
(61, 'room_kyoto_suite_bath.jpg'),
(62, 'room_kyoto_suite_view.jpg'),
(62, 'room_kyoto_suite_detail.jpg'),
(62, 'room_kyoto_suite_bath.jpg'),
(63, 'room_kyoto_deluxe_view.jpg'),
(63, 'room_kyoto_deluxe_detail.jpg'),
(63, 'room_kyoto_deluxe_bath.jpg'),
(64, 'room_kyoto_deluxe_view.jpg'),
(64, 'room_kyoto_deluxe_detail.jpg'),
(64, 'room_kyoto_deluxe_bath.jpg'),
(65, 'room_london_single_view.jpg'),
(65, 'room_london_single_detail.jpg'),
(65, 'room_london_single_bath.jpg'),
(66, 'room_london_single_view.jpg'),
(66, 'room_london_single_detail.jpg'),
(66, 'room_london_single_bath.jpg'),
(67, 'room_london_double_view.jpg'),
(67, 'room_london_double_detail.jpg'),
(67, 'room_london_double_bath.jpg'),
(68, 'room_london_double_view.jpg'),
(68, 'room_london_double_detail.jpg'),
(68, 'room_london_double_bath.jpg'),
(69, 'room_london_suite_view.jpg'),
(69, 'room_london_suite_detail.jpg'),
(69, 'room_london_suite_bath.jpg'),
(70, 'room_london_suite_view.jpg'),
(70, 'room_london_suite_detail.jpg'),
(70, 'room_london_suite_bath.jpg'),
(71, 'room_london_deluxe_view.jpg'),
(71, 'room_london_deluxe_detail.jpg'),
(71, 'room_london_deluxe_bath.jpg'),
(72, 'room_london_deluxe_view.jpg'),
(72, 'room_london_deluxe_detail.jpg'),
(72, 'room_london_deluxe_bath.jpg'),
(73, 'room_edinburgh_single_view.jpg'),
(73, 'room_edinburgh_single_detail.jpg'),
(73, 'room_edinburgh_single_bath.jpg'),
(74, 'room_edinburgh_single_view.jpg'),
(74, 'room_edinburgh_single_detail.jpg'),
(74, 'room_edinburgh_single_bath.jpg'),
(75, 'room_edinburgh_double_view.jpg'),
(75, 'room_edinburgh_double_detail.jpg'),
(75, 'room_edinburgh_double_bath.jpg'),
(76, 'room_edinburgh_double_view.jpg'),
(76, 'room_edinburgh_double_detail.jpg'),
(76, 'room_edinburgh_double_bath.jpg'),
(77, 'room_edinburgh_suite_view.jpg'),
(77, 'room_edinburgh_suite_detail.jpg'),
(77, 'room_edinburgh_suite_bath.jpg'),
(78, 'room_edinburgh_suite_view.jpg'),
(78, 'room_edinburgh_suite_detail.jpg'),
(78, 'room_edinburgh_suite_bath.jpg'),
(79, 'room_edinburgh_deluxe_view.jpg'),
(79, 'room_edinburgh_deluxe_detail.jpg'),
(79, 'room_edinburgh_deluxe_bath.jpg'),
(80, 'room_edinburgh_deluxe_view.jpg'),
(80, 'room_edinburgh_deluxe_detail.jpg'),
(80, 'room_edinburgh_deluxe_bath.jpg');
-- ============================================================
-- SEED: BOOKINGS  (using rooms from Hotel 1 — New York)
-- room NY101=id1, NY102=2, NY201=3, NY202=4, NY301=5, NY302=6, NY401=7, NY402=8
-- ============================================================

INSERT INTO bookings (user_id, room_id, check_in, check_out, guests, total_price, status, created_at) VALUES
(3, 1,  '2024-03-10', '2024-03-14', 1,  880.00, 'completed',  '2024-03-01 10:00:00'),
(4, 3,  '2025-06-15', '2025-06-18', 2, 1020.00, 'confirmed',  '2025-05-20 09:30:00'),
(5, 5,  '2025-08-01', '2025-08-03', 3, 1398.00, 'pending',    '2025-07-10 14:15:00'),
(3, 7,  '2025-04-08', '2025-04-13', 2, 6495.00, 'checked_in', '2025-03-25 11:00:00'),
(4, 2,  '2024-11-20', '2024-11-22', 1,  480.00, 'cancelled',  '2024-11-05 16:45:00'),
(5, 4,  '2024-09-05', '2024-09-08', 2, 1080.00, 'completed',  '2024-08-22 08:00:00');

-- ============================================================
-- SEED: PAYMENTS
-- ============================================================

INSERT INTO payments (booking_id, amount, method, status, transaction_ref, paid_at) VALUES
(1,  880.00, 'card',   'paid',     'TXN-2024-0310-001', '2024-03-10 12:00:00'),
(2, 1020.00, 'online', 'paid',     'TXN-2025-0615-002', '2025-05-20 09:45:00'),
(3, 1398.00, 'cash',   'pending',  NULL,                 NULL),
(4, 6495.00, 'card',   'paid',     'TXN-2025-0408-004', '2025-03-25 11:30:00'),
(5,  480.00, 'online', 'refunded', 'TXN-2024-1120-005', '2024-11-06 10:00:00'),
(6, 1080.00, 'card',   'paid',     'TXN-2024-0905-006', '2024-09-05 13:00:00');

-- ============================================================
-- SEED: REVIEWS  (completed bookings: 1 & 6)
-- ============================================================

INSERT INTO reviews (user_id, room_id, booking_id, rating, comment, created_at) VALUES
(3, 1, 1, 5, 'Absolutely wonderful stay! The room was spotless, the bed incredibly comfortable, and the staff were outstanding. Will definitely be back.', '2024-03-15 10:00:00'),
(5, 4, 6, 4, 'Great value for the price. Well-appointed and quiet. The city view was slightly obstructed but everything else was excellent.',              '2024-09-09 09:30:00');

-- ============================================================
-- SEED: NOTIFICATIONS
-- ============================================================

INSERT INTO notifications (user_id, title, message, is_read, created_at) VALUES
(1, 'New Booking Received',          'Alice Smith has placed a new booking. Check the dashboard for details.',                               1, '2024-03-01 10:05:00'),
(1, 'Booking Cancelled',             'Bob Williams has cancelled his booking for Room NY102.',                                               1, '2024-11-05 17:00:00'),
(1, 'New Review Posted',             'Alice Smith left a 5-star review for Room NY101. Review it in the dashboard.',                        0, '2024-03-15 10:10:00'),
(1, 'System Health Check',           'Scheduled maintenance completed successfully. All systems operational.',                               0, '2025-04-01 06:00:00'),
(2, 'Guest Check-In Alert',          'Alice Smith is scheduled to check in to Room NY401 today. Please prepare the welcome package.',        0, '2025-04-08 08:00:00'),
(2, 'Pending Booking',               'Carol Davis has a pending booking for Suite NY301. Please confirm or contact the guest.',              0, '2025-07-10 14:20:00'),
(2, 'Payment Refund Processed',      'A refund of $480.00 has been issued to Bob Williams for cancelled booking #5.',                       1, '2024-11-06 10:05:00'),
(3, 'Booking Confirmed',             'Your booking for Room NY101 (10–14 Mar 2024) is confirmed. We look forward to welcoming you!',        1, '2024-03-01 10:10:00'),
(3, 'Thank You for Your Stay',       'We hope you enjoyed Room NY101. Your review would mean a lot to us!',                                 1, '2024-03-14 12:00:00'),
(3, 'Deluxe Room Check-In Today',    'Welcome back, Alice! Your Deluxe Room NY401 is ready for check-in.',                                  0, '2025-04-08 10:00:00'),
(4, 'Booking Confirmation',          'Your booking for Room NY201 (15–18 Jun 2025) is confirmed. Payment of $1,020.00 received.',           1, '2025-05-20 09:50:00'),
(4, 'Cancellation Processed',        'Your booking for Room NY102 has been cancelled and a full refund of $480.00 has been issued.',         1, '2024-11-06 10:10:00'),
(5, 'Booking Received',              'Your booking for Suite NY301 (01–03 Aug 2025) is pending confirmation.',                              0, '2025-07-10 14:20:00'),
(5, 'Thank You for Staying with Us', 'We hope you enjoyed Room NY202. Please share your experience with a review!',                         1, '2024-09-08 14:00:00');
