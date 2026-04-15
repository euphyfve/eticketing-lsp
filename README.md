# AeroTicket Privilege

Native PHP airline e-ticketing demo that emphasizes **least-privilege database access**, **role-separated workflows**, and a **simple no-framework architecture**.

This repository is designed as a compact reference implementation for teams or students who want to study how application roles can be mapped to different MySQL accounts and stored procedure boundaries without introducing a large framework.

## Table of Contents

- [Overview](#overview)
- [Core Capabilities](#core-capabilities)
- [Architecture](#architecture)
- [Technology Stack](#technology-stack)
- [Repository Layout](#repository-layout)
- [Getting Started](#getting-started)
- [Configuration](#configuration)
- [Default Demo Accounts](#default-demo-accounts)
- [Security Model](#security-model)
- [Development Notes](#development-notes)
- [Roadmap](#roadmap)
- [Contributing](#contributing)
- [License](#license)

## Overview

`AeroTicket Privilege` is a native PHP web application for managing a minimal airline ticket booking flow with two application roles:

- `ADMIN`: authenticate, manage ticket inventory, and confirm customer payments
- `CUSTOMER`: register, authenticate, browse tickets, create orders, and submit payment transactions

The main purpose of this project is not to simulate a full commercial booking engine. It is to demonstrate a cleaner separation between:

- public or guest entry points
- authenticated role-based application behavior
- database privileges enforced through dedicated connection scopes

## Core Capabilities

- Role-based login and logout flow backed by database procedures
- Customer self-registration through a restricted gateway connection
- Ticket catalog with route and class filtering
- Admin ticket management for create, update, and delete operations
- Customer ordering flow and payment proof upload
- Admin-side payment review and confirmation workflow
- Session-based authentication with CSRF protection on form submissions
- Runtime upload isolation through ignored git-tracked storage

## Architecture

The application is intentionally small, but its access model is explicit:

1. Unauthenticated users enter through the public front controller at `public/index.php`.
2. Login and registration use restricted database scopes: `gateway` and `gateway_registration`.
3. After authentication, the session stores the user identity and role.
4. The application switches database access to either `admin` or `customer`.
5. Each scope executes only the queries and stored procedures allowed for that database account.

This means authorization is enforced in two layers:

- application-level checks in PHP
- privilege boundaries at the MySQL user and stored procedure level

## Technology Stack

- PHP `8.0+`
- MySQL `8.0+`
- Native PHP views and front controller pattern
- Bootstrap `5.3` via CDN
- Bootstrap Icons via CDN
- SweetAlert2 via CDN
- Google Fonts via CDN

## Repository Layout

```text
.
|-- app/
|   |-- Support/        # auth, database, helpers
|   |-- Views/          # login, admin, customer, layout
|   `-- config.php      # environment-backed configuration
|-- database/
|   `-- eticketing_airline_privilege.sql
|-- public/
|   |-- assets/         # CSS, JavaScript, static images
|   |-- uploads/proofs/ # runtime payment proof uploads
|   `-- index.php       # front controller
|-- .env.example
|-- .gitignore
`-- README.md
```

## Getting Started

### Prerequisites

- PHP `8.0` or newer
- MySQL `8.0` or newer
- A local environment able to run `php -S`

### Local Setup

1. Create a local environment file:

```bash
cp .env.example .env
```

2. Review and update `.env` to match your local MySQL host, database name, and user credentials.

3. Import the database schema and stored procedures:

```bash
mysql -u root -p < database/eticketing_airline_privilege.sql
```

4. Start the built-in PHP development server:

```bash
php -S localhost:8000 -t public
```

5. Open `http://localhost:8000`.

### Important Setup Note

The SQL file currently contains demo database users and passwords for local development. If you plan to publish a fork, deploy it, or use it beyond a disposable local environment, replace those default credentials in both:

- `database/eticketing_airline_privilege.sql`
- your local `.env`

## Configuration

Application configuration is sourced from environment variables. A sample file is provided in `.env.example`.

| Variable | Description | Default |
| --- | --- | --- |
| `APP_NAME` | Application name displayed in the UI | `AeroTicket Privilege` |
| `APP_BASE_PATH` | Optional base path when serving from a subdirectory | empty |
| `APP_TIMEZONE` | Default PHP timezone | `Asia/Jakarta` |
| `DB_HOST` | MySQL host | `127.0.0.1` |
| `DB_PORT` | MySQL port | `3306` |
| `DB_NAME` | MySQL database name | `eticketing_pesawat` |
| `DB_GATEWAY_USER` | Restricted login gateway user | `db_gateway_eticket` |
| `DB_GATEWAY_PASS` | Login gateway password | `change_me_gateway_password` |
| `DB_ADMIN_USER` | Admin database user | `db_admin_eticket` |
| `DB_ADMIN_PASS` | Admin database password | `change_me_admin_password` |
| `DB_CUSTOMER_USER` | Customer database user | `db_customer_eticket` |
| `DB_CUSTOMER_PASS` | Customer database password | `change_me_customer_password` |

## Default Demo Accounts

The SQL seed provides the following application accounts:

- Admin: `admin@eticket.local` / `Admin#123`
- Customer: `customer@eticket.local` / `Customer#123`

These are demo credentials and should not be reused in any public or shared environment.

## Security Model

This repository is centered on the privilege model, so that part matters more than the UI.

### Database Scopes

- `gateway`: used for login
- `gateway_registration`: used for customer registration
- `admin`: used after an admin session is established
- `customer`: used after a customer session is established

### Security Controls Already Present

- Session-based authentication
- Role checks before privileged actions
- CSRF token verification on POST requests
- Upload size and extension validation for payment proofs
- Runtime upload files excluded from git

### Hardening Recommendations Before Public Deployment

- Replace all demo database and application credentials
- Serve the app behind HTTPS
- Move from `php -S` to a production web server stack
- Review session cookie settings for secure deployment
- Consider storing uploads outside the public web root if stricter access control is required

## Development Notes

- This repository does not use Composer or a frontend build step.
- Frontend libraries are loaded from public CDNs, so a network connection is required for the full UI experience.
- Runtime payment proofs are stored under `public/uploads/proofs` and intentionally excluded from version control.
- The application UI is currently written in Indonesian, while the repository documentation is kept in English for broader GitHub readability.

## Roadmap

Recommended next steps if this repository will continue evolving as a public project:

- Add a `LICENSE` file
- Add automated tests for authentication and order flows
- Add CI checks for PHP linting and database bootstrap validation
- Document database entities and stored procedures in more detail
- Add containerized local development with Docker

## Contributing

Contributions are easiest to review when they stay small and focused.

1. Fork the repository.
2. Create a feature branch from `main`.
3. Keep changes scoped to one concern per pull request.
4. Update documentation when behavior or setup changes.
5. Verify PHP syntax before opening a pull request.

Example verification:

```bash
php -l public/index.php
php -l app/bootstrap.php
```

## License

This repository does not currently include a `LICENSE` file. Add one before publishing broadly if you want to permit reuse, modification, or redistribution.
