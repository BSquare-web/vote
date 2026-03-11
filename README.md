# University Online Voting System (UniVote)

A fully functional, secure university student election platform built with PHP, MySQL, HTML, CSS & JavaScript.

## Features
- Student registration with index number validation (5230100800–5230100899)
- Secure login with bcrypt password hashing
- One-vote-per-student enforcement
- Multi-position voting dashboard
- Real-time election results with progress bars
- Admin panel for full election management
- OWASP Top 10 security controls

## Setup Instructions

### 1. Requirements
- PHP 7.4+ (8.x recommended)
- MySQL 5.7+
- Apache/Nginx with mod_rewrite

### 2. Database Setup
```sql
-- Run this in MySQL:
source database.sql;
```

### 3. Configure Database
Edit `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('DB_NAME', 'university_voting');
```

### 4. Set Permissions
```bash
chmod 755 uploads/
chmod 644 includes/config.php
```

### 5. Access the System
- **Main Site:** `http://localhost/voting-system/`
- **Admin Panel:** `http://localhost/voting-system/admin/login.php`

## Default Admin Credentials
- **Username:** `admin`
- **Password:** `Admin@2024`
> ⚠️ Change the admin password immediately after first login!

## Test Student Registration
Use any index number in range: **5230100800 to 5230100899**

## Security Controls Implemented
- SQL Injection: PDO prepared statements
- XSS: htmlspecialchars() on all output
- CSRF: Token validation on all forms
- Authentication: bcrypt password hashing (cost=12)
- Brute Force: Rate limiting (5 attempts / 15 min lockout)
- Session Security: Regeneration on login, HttpOnly cookies
- Access Control: Server-side route protection
- File Upload: Extension whitelist, size limits, PHP execution blocked in uploads/

## Project Structure
```
/voting-system
  /css/style.css          - Main stylesheet
  /js/main.js             - Frontend JavaScript
  /uploads/               - Candidate photos (PHP blocked)
  /includes/
    config.php            - DB config, security helpers
    header.php            - Shared nav header
    footer.php            - Shared footer
  /admin/
    login.php             - Admin authentication
    index.php             - Admin dashboard
    candidates.php        - Candidate CRUD
    students.php          - Student management
    announcements.php     - Post announcements
    results.php           - View all results
    election_control.php  - Start/stop/publish election
    sidebar.php           - Admin navigation
  index.php               - Home page
  register.php            - Student registration
  login.php               - Student login
  dashboard.php           - Voting booth
  vote.php                - Vote processing
  confirmation.php        - Vote confirmation
  results.php             - Public results
  announcements.php       - Public announcements
  logout.php              - Session termination
  database.sql            - Full DB schema + seed data
```
