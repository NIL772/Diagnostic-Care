# DIAGONISTIC CARE

Diagnostic Care is a diagnostic lab comparison website for finding and comparing local testing labs.

## Features

- User registration and login
- User profile management
- Search diagnostic tests
- Compare multiple labs side by side for price, rating, home sample collection, and service area

## Files

- `schema.sql` creates the database and inserts sample data
- `config.php` stores database credentials
- `db.php` opens the database connection
- `register.php`, `login.php`, `dashboard.php` handle user accounts
- `search.php`, `compare.php` handle lab search and comparison

## Setup

1. Import `schema.sql` into MySQL.
2. Update `config.php` with your MySQL username and password.
3. Copy the project folder into your web server directory, such as `htdocs` if using XAMPP.
4. Open `index.php` in the browser through your local server.

## Notes

- See `schema.sql` for the database layout and sample data.
