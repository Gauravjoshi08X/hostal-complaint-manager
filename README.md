# Hostel Complaint Management System

## Stack
PHP 8+, MySQL, HTML/CSS (vanilla), JavaScript (vanilla)

## Setup

### 1. Database
```bash
mysql -u lab -plab < config/schema.sql
```

### 2. Web Server
Place the project folder in your Apache/XAMPP `htdocs` or `/var/www/html`.
Make sure `mod_rewrite` is enabled if you want clean URLs.

### 3. Open in browser
```
http://localhost/hostel-complaint-system/
```

## Default Credentials

| Role     | Username | Password  |
|----------|----------|-----------|
| Admin    | admin    | admin123  |
| Hosteller | Register via /register.php |

**Change the admin password after first login!**
To update: run this SQL query and replace with a new bcrypt hash:
```sql
UPDATE admin SET password = '<new_bcrypt_hash>' WHERE username = 'admin';
```
Generate a hash in PHP: `echo password_hash('yourpassword', PASSWORD_DEFAULT);`

## Directory Structure

```
hostel-complaint-system/
├── index.php                  # Landing page
├── login.php                  # Hosteller login
├── register.php               # Hosteller registration
├── logout.php
├── .htaccess                  # Security headers, deny direct file access
│
├── config/
│   ├── db.php                 # PDO connection (credentials here)
│   └── schema.sql             # Database schema + seed data
│
├── includes/
│   ├── auth.php               # Session, CSRF helpers, sanitize()
│   ├── header.php             # Shared HTML head + navbar
│   └── footer.php             # Shared closing HTML
│
├── pages/                     # Hosteller-facing pages
│   ├── dashboard.php
│   ├── complaint_new.php
│   ├── complaint_view.php
│   └── my_complaints.php
│
├── admin/                     # Admin-facing pages
│   ├── login.php
│   ├── logout.php
│   ├── dashboard.php
│   ├── complaints.php         # All complaints with filters
│   ├── complaint_detail.php   # Update status, add action notes
│   └── categories.php         # Manage complaint categories
│
└── assets/
    ├── css/style.css
    └── js/main.js
```

## Security Measures
- Passwords hashed with `password_hash()` (bcrypt)
- All DB queries use PDO prepared statements — **no SQL injection possible**
- CSRF tokens on every POST form
- `session_regenerate_id(true)` on login to prevent session fixation
- `htmlspecialchars()` on all output via `sanitize()` — **no XSS**
- `httponly` session cookies
- `.htaccess` security headers (X-Frame-Options, XSS-Protection, etc.)
- Admin and hosteller sessions are fully separate
- Hostellers can only view their own complaints (query filters by session user)
