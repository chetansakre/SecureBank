# SecureBank – README

A secure banking web application built with PHP + MySQL.

## Requirements

- Docker & Docker Compose

## Quick Start (Docker)

```bash
# 1. Clone / unzip the project
# 2. Start containers
docker compose up -d --build

# 3. Wait ~10 seconds for DB to initialize, then visit:
#    http://localhost:8080/public/
```

## Create Test Accounts

```bash
docker exec securebank_app php /var/www/html/create_accounts.php
```

This creates 5 test accounts (alice, bob, charlie, diana, eve) each with ₹100.

## Stop

```bash
docker compose down
```

To also remove the database volume:
```bash
docker compose down -v
```

---

## Features

- **User Registration & Login** – Argon2id password hashing, CSRF protection
- **Session Management** – HttpOnly cookies, 15-min idle timeout, session regeneration on login
- **Profile Management** – Update email & bio; upload profile image (JPEG/PNG)
- **View Other Profiles** – Click any username in transactions to view their profile
- **User Search** – Search users by username or ID from the dashboard
- **Money Transfer** – Transfer to any user by ID; prevents negative balance; comments supported
- **Transaction History** – Displays sender/receiver names with amounts (color-coded)
- **To-Do List** – Personal task manager; add, complete, and delete to-do items
- **Activity Logging** – Logs `(page, username, timestamp, IP)` for every request

## Project Structure

```
securebank/
├── api/               # Backend API endpoints
│   ├── login.php
│   ├── register.php
│   ├── transfer.php
│   ├── transactions.php
│   ├── todos.php
│   ├── update_profile.php
│   ├── upload_image.php
│   └── search.php
├── config/
│   ├── db.php         # DB connection (env-var aware for Docker)
│   ├── session.php    # Secure session settings
│   ├── csrf.php       # CSRF token management
│   └── logger.php     # Activity logging
├── middleware/
│   └── auth.php       # Authentication guard
├── public/            # Frontend pages
│   ├── index.php
│   ├── login.php
│   ├── register.php
│   ├── dashboard.php
│   ├── todos.php
│   ├── profile.php
│   ├── view_profile.php
│   └── logout.php
├── uploads/           # Profile images (gitignored in prod)
├── logs/              # Activity logs
├── schema.sql
├── create_accounts.php
├── Dockerfile
└── docker-compose.yml
```

## References

- PHP password_hash (Argon2id): https://www.php.net/manual/en/function.password-hash.php
- OWASP CSRF Prevention: https://owasp.org/www-community/attacks/csrf
- Bootstrap 5: https://getbootstrap.com
- PHP MySQLi Prepared Statements: https://www.php.net/manual/en/mysqli.prepare.php
- Docker PHP images: https://hub.docker.com/_/php
