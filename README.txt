CinemaBook — Movie Discovery & Booking (PHP + MySQL)
=====================================================

A complete movie booking app (BookMyShow-style) built with vanilla PHP, MySQL,
HTML and CSS. No frameworks, no Composer, no npm.

REQUIREMENTS
------------
- XAMPP (or any environment with Apache + PHP 7.4+ + MySQL 5.7+)
- Browser

SETUP (5 steps)
---------------
1.  Copy the entire `cinemabook/` folder into your XAMPP `htdocs/` directory.
    Final path should look like: `C:\xampp\htdocs\cinemabook\`

2.  Start Apache and MySQL from the XAMPP control panel.

3.  Open phpMyAdmin (http://localhost/phpmyadmin) and import `schema.sql`:
       - Click "Import" → choose `cinemabook/schema.sql` → Go.
       - This creates the `cinemabook` database with sample data.

4.  (Optional) If your MySQL `root` user has a password, edit
    `includes/db.php` and set DB_PASS accordingly. Default XAMPP password is empty.

5.  Visit http://localhost/cinemabook/setup_passwords.php ONCE in your browser
    to set the demo account passwords. Then **delete `setup_passwords.php`** for safety.

DEMO ACCOUNTS (after step 5)
----------------------------
- Admin:  admin@cinemabook.com / admin123
- User:   user@cinemabook.com  / user123

You can also register a new account from the signup page.

URLS
----
- Homepage:       http://localhost/cinemabook/
- Login:          http://localhost/cinemabook/login.php
- Register:       http://localhost/cinemabook/register.php
- Admin panel:    http://localhost/cinemabook/admin/  (admin login required)

FEATURES
--------
USER:
- Movie discovery with filters (genre, language, city, search)
- Movie detail page with trailer embed, synopsis, aggregated ratings & reviews
- Showtime selection grouped by date and theatre
- Interactive seat map (CSS checkbox-based; minimal vanilla JS for live total)
- Seat types: regular / premium (gold border) / recliner (purple border, wider)
- Seat lock via `temp_holds` table (10-minute hold, auto-expires)
- Mock checkout/payment → unique booking reference generated
- "My Bookings" page with cancel option (allowed if show is >2h away)
- Star-rating reviews (CSS-only star widget, requires confirmed booking)

ADMIN:
- Dashboard: revenue today/week, total bookings, occupancy rate
- CRUD: Movies, Theatres, Screens (with seat-map auto-generator), Showtimes
- Bookings list with search & status filter
- Review moderation (approve / hide / delete)

SECURITY
--------
- All queries use PDO prepared statements
- CSRF token on every POST form
- htmlspecialchars() on all output (XSS-safe)
- session_regenerate_id() on login
- Role check on all admin pages
- Password hashing via password_hash() / password_verify()

FILE STRUCTURE
--------------
cinemabook/
  admin/          → admin pages (dashboard, CRUD, moderation)
  assets/
    css/style.css → single dark cinema-themed stylesheet
    img/          → SVG poster placeholders
  includes/
    db.php        → PDO connection (edit DB credentials here)
    auth.php      → session + login/admin guards
    helpers.php   → CSRF, escaping, layout helpers
  user/           → user pages (movie detail, seat map, checkout, my bookings)
  index.php       → homepage with hero + filterable grid
  login.php / register.php / logout.php
  setup_passwords.php → run once then delete
  schema.sql      → MySQL schema + sample data
  README.txt      → this file

NOTES
-----
- "Live search" uses a standard PHP form GET (no AJAX), as per spec.
- The seat map is rendered as a PHP-generated CSS Grid using the checkbox-hack
  for visual selection; a tiny inline script computes the live total in the
  sidebar (the spec explicitly allows minimal inline JS for this).
- Sample data includes 5 movies, 2 theatres, 4 screens and 10 showtimes.

ENJOY!

────────────────────────────────────────
VOICE FEATURES (NEW)
────────────────────────────────────────
Uses the browser's built-in Web Speech API (Chrome / Edge recommended).
No extra installs, no external services, no API keys.

• 🎤 Mic button — appears next to the search box; click and speak
  your query (e.g. "Vikram Veera"); the form auto-submits.
• 🎙️ Floating voice-command button (bottom-right) or press Alt+M.
  Try saying:
    - "go home" / "movies"
    - "my bookings"
    - "theatres"
    - "login" / "logout" / "register"
    - "tamil movies" / "action movies"
    - "search ponniyin selvan"
    - "read description"  (on a movie page → text-to-speech)
    - "stop reading"
• 🔊 Listen button on each movie detail page reads the synopsis aloud.

Browsers must allow microphone access for the page. Works fully offline
on the device — voice recognition runs in the browser.
