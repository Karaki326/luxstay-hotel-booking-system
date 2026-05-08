# LuxStay Hotel Booking System

LuxStay is a PHP and MySQL hotel booking platform with guest, receptionist, and admin workflows. Guests can browse hotels and rooms, book stays, manage bookings, and leave reviews. Receptionists can manage operational bookings and calendar activity. Admins can manage hotels, rooms, users, dashboard metrics, and the admin booking calendar.

---

## Tech Stack

- **Backend:** PHP 8.x with PDO
- **Database:** MySQL 8.x
- **Frontend:** HTML5, Bootstrap 5, Bootstrap Icons, Chart.js, vanilla JavaScript
- **Email:** SMTP settings are available for transactional mail
- **Server:** XAMPP, WAMP, Laragon, Apache, Nginx, or PHP built-in server for local testing

---

## Setup Instructions

1. Put the project in your web server document root so it is reachable as:
   ```text
   http://localhost/luxstay
   ```

2. Create the environment file:
   ```bash
   cp .env.example .env
   ```

3. Update `.env` with your local database credentials:
   ```env
   BASE_URL=/luxstay
   DB_HOST=localhost
   DB_NAME=luxstay
   DB_USER=root
   DB_PASS=your_password
   DB_CHARSET=utf8mb4
   ```

4. Import the main database:
   ```bash
   mysql -u root -p < database.sql
   ```

5. Optional: import the image update script if your database was created before the current hotel and room photo set:
   ```bash
   mysql -u root -p luxstay < database-image-updates.sql
   ```

6. Optional: import dashboard/calendar demo data for 2026 testing:
   ```bash
   mysql -u root -p luxstay < demo-dashboard-bookings.sql
   ```
   This adds demo guests, bookings, payments, reviews, and notifications. It is safe to run more than once because it removes previous `demo.%@luxstay.test` records first.

7. Make sure these upload folders exist and are writable by the web server:
   ```text
   assets/uploads/hotels
   assets/uploads/rooms
   logs
   ```
   On Windows/XAMPP, creating the folders is usually enough.

8. Open the app:
   ```text
   http://localhost/luxstay
   ```

For quick local testing from `C:\Users\Moussa`, the PHP built-in server can be started with:
```bash
php -S 127.0.0.1:8000 -t C:\Users\Moussa
```
Then open:
```text
http://127.0.0.1:8000/luxstay/
```

---

## Login Credentials

| Role | Email | Password |
|---|---|---|
| Admin | admin@luxstay.com | Admin@1234 |
| Receptionist | reception@luxstay.com | Recept@1234 |
| Guest | alice@example.com | Guest@1234 |
| Guest | bob@example.com | Guest@1234 |
| Guest | carol@example.com | Guest@1234 |

Demo guests from `demo-dashboard-bookings.sql` also use:
```text
Guest@1234
```

---

## Main URLs

| Area | URL |
|---|---|
| Home | `/luxstay/` |
| Login | `/luxstay/auth/login.php` |
| Guest hotels | `/luxstay/guest/hotels.php` |
| Guest rooms | `/luxstay/guest/browse.php` |
| Guest bookings | `/luxstay/guest/my-bookings.php` |
| Receptionist dashboard | `/luxstay/receptionist/dashboard.php` |
| Receptionist bookings | `/luxstay/receptionist/bookings.php` |
| Receptionist calendar | `/luxstay/receptionist/calendar.php` |
| Admin dashboard | `/luxstay/admin/dashboard.php` |
| Admin booking calendar | `/luxstay/admin/calendar.php` |
| Admin hotels | `/luxstay/admin/hotels.php` |
| Admin rooms | `/luxstay/admin/rooms.php` |
| Admin users | `/luxstay/admin/users.php` |

For the seeded demo month, open:
```text
/luxstay/admin/calendar.php?month=2026-05
```

---

## Features

### Guest

- Register and log in
- Browse hotels by country and date
- Browse available rooms by type and date
- View hotel detail pages with hotel gallery photos
- View room detail pages with room gallery photos
- Book rooms with date and guest validation
- View and cancel personal bookings
- Leave one review per completed booking
- View notifications and mark them as read

### Receptionist

- View operational dashboard metrics
- View arrivals, departures, stayovers, pending bookings, and occupancy
- Search and filter bookings
- Update booking statuses
- Open a booking calendar with arrivals, departures, and in-house counts

### Admin

- View dashboard metrics and monthly revenue chart
- Open admin booking calendar at `admin/calendar.php`
- Manage hotels, including main and gallery images
- Manage rooms, including main and gallery images
- Manage users
- Access receptionist operations when needed

### System-Wide

- Role-based access control for guest, receptionist, and admin pages
- CSRF token protection for mutations
- PDO prepared statements
- Central configuration from `.env`
- Server-side output escaping with `htmlspecialchars()`
- Upload processing for JPG, PNG, and WebP images
- Normalized image URL helper for hotel and room uploads
- Responsive Bootstrap layout

---

## Database Files

| File | Purpose |
|---|---|
| `database.sql` | Full schema and base seed data |
| `database-image-updates.sql` | Updates hotels, rooms, and gallery rows to use the current image filenames |
| `demo-dashboard-bookings.sql` | Adds repeatable 2026 demo guests/bookings so dashboard and calendar views show useful data |

The main schema includes:

- `users`
- `hotels`
- `rooms`
- `bookings`
- `payments`
- `reviews`
- `notifications`
- `hotel_images`
- `room_images`

---

## Uploads And Images

Hotel images are stored in:
```text
assets/uploads/hotels
```

Room images are stored in:
```text
assets/uploads/rooms
```

The application expects database image values to be filenames such as:
```text
hotel_paris_exterior.jpg
room_paris_single_bed.jpg
```

The helper `uploaded_image_url()` in `config/db.php` normalizes stored image values and resolves them to the correct upload folder.

---

## Folder Structure

```text
luxstay/
|-- admin/
|   |-- calendar.php
|   |-- dashboard.php
|   |-- delete-hotel.php
|   |-- delete-room.php
|   |-- delete-user.php
|   |-- hotel-form.php
|   |-- hotels.php
|   |-- profile.php
|   |-- room-form.php
|   |-- rooms.php
|   `-- users.php
|-- ajax/
|   |-- check-availability.php
|   |-- get-price.php
|   `-- mark-notification-read.php
|-- assets/
|   |-- css/
|   |   `-- style.css
|   |-- js/
|   |   `-- main.js
|   `-- uploads/
|       |-- hotels/
|       `-- rooms/
|-- auth/
|   |-- login.php
|   |-- logout.php
|   `-- register.php
|-- config/
|   `-- db.php
|-- guest/
|   |-- book.php
|   |-- browse.php
|   |-- cancel-booking.php
|   |-- hotel-detail.php
|   |-- hotels.php
|   |-- my-bookings.php
|   |-- profile.php
|   `-- room-detail.php
|-- includes/
|   |-- auth-guard.php
|   |-- footer.php
|   |-- header.php
|   |-- media.php
|   |-- notifications-page.php
|   `-- notifications.php
|-- logs/
|-- receptionist/
|   |-- bookings.php
|   |-- calendar.php
|   |-- dashboard.php
|   |-- profile.php
|   `-- update-status.php
|-- .env.example
|-- database-image-updates.sql
|-- database.sql
|-- demo-dashboard-bookings.sql
`-- index.php
```

---

## Security Notes

- Passwords are stored as bcrypt hashes.
- Protected pages use `includes/auth-guard.php`.
- Mutating requests use CSRF checks.
- SQL queries use PDO prepared statements.
- Dynamic HTML output is escaped.
- Uploads are limited to JPG, PNG, and WebP.
- Redirects are constrained through `resolve_app_redirect()`.

---

## SMTP Configuration

SMTP values are read from `.env`:

```env
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=you@example.com
SMTP_PASS=your_app_password
SMTP_FROM_NAME="LuxStay Hotel"
```

For Gmail, use an app password rather than your normal account password. For local testing, SMTP can be left as placeholder values if you are not testing email delivery.
