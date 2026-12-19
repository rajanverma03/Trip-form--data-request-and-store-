# S.P. Jain College - Rajgir Trip Form (PHP & MySQL)

A simple, responsive PHP + MySQL registration form for the S.P. Jain College Rajgir trip.

## Files Included
- `index.php` — Registration form and PHP `POST` handler (uses `mysqli` prepared statements).
- `database.sql` — SQL script to create the `rajgir_trip` database and `trip_registrations` table.
- `style.css` — Styling for both the form and the submissions table.
- `view_registrations.php` — Displays all saved registrations from MySQL.

## Setup Instructions (XAMPP / MAMP / WAMP)
1. **Start Apache & MySQL** in your local server control panel (e.g., XAMPP).
2. **Import the database**:
   - Open phpMyAdmin (`http://localhost/phpmyadmin`).
   - Go to **Import**, select `database.sql`, and click **Import / Go**.
3. **Check database credentials** at the top of `index.php` and `view_registrations.php`:
   ```php
   $db_host = 'localhost';
   $db_user = 'root';
   $db_pass = '';
   $db_name = 'rajgir_trip';
   ```
   *(Update `$db_pass` if your MySQL root user has a password, e.g., `'root'` on MAMP.)*
4. **Run the project**:
   - Place this folder inside `htdocs` (XAMPP) or run PHP's built-in server:
     ```bash
     php -S localhost:8000
     ```
   - Open `http://localhost:8000/index.php` in your browser.
