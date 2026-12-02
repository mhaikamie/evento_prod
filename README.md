# Evento Event Rental System

<p align="center">
  <img src="./logopics/black%20evento_logo-removebg%20.png" alt="Evento logo" width="280">
</p>

<p align="center">
  <strong>A modern event equipment rental platform built for browsing, reservations, and rental management.</strong>
</p>

<p align="center">
  PHP &bull; MySQL &bull; JavaScript &bull; HTML5 &bull; CSS3
</p>

---

## Overview

**Evento** is a web-based event equipment rental system developed for customers who need to browse available equipment and prepare rental requests for upcoming events.

The platform provides a responsive catalog, date-based availability checking, a persistent rental list, customer accounts, and a structured rental request workflow. The system is designed for local deployment with XAMPP and can also be adapted for a standard Apache, PHP, and MySQL environment.

<p align="center">
  <img src="./images/hero.svg" alt="Evento homepage visual" width="900">
</p>

---

## Key Features

### Equipment Catalog
- Browse event equipment by category.
- Check equipment availability for selected rental dates.
- View pricing ranges and stock information.
- Add quantities directly to a rental list.

### Rental List
- Update equipment quantities.
- Remove equipment from the list.
- Select rental start and end dates.
- Review live availability and estimated rental totals.
- Submit rental requests through a dedicated review page.

### Customer Accounts
- Create a customer account with validated account details.
- Sign in securely with a hashed password.
- Maintain a session-based account identity.
- Merge guest rental-list selections after login.
- Access the customer account overview.

### Availability and Reservations
- Use equipment stock for availability calculations.
- Account for approved overlapping rental requests.
- Prevent quantities exceeding available stock.
- Submit rental requests with a pending approval status.

### User Interface
- Responsive desktop and mobile layout.
- Password visibility controls and password-strength feedback.
- Inline cart updates without unnecessary page reloads.
- Session feedback and validation messages.
- Reusable navigation, footer, and component styles.

---

## Equipment Categories

<p align="center">
  <img src="./equipment_pics/sound%20system%20and%20%20audio%201.jpg" alt="Sound system equipment" width="180">
  <img src="./equipment_pics/tables%20and%20chairs%201%20.jpg" alt="Tables and chairs" width="180">
  <img src="./equipment_pics/lighting%20and%20stage%201.jpg" alt="Lighting and stage equipment" width="180">
  <img src="./equipment_pics/tents%20and%20decorations1%20.jpg" alt="Tents and decorations" width="180">
</p>

| Category | Included Equipment |
|---|---|
| Sound System and Audio | PA speakers and wireless microphones |
| Tables and Chairs | Folding tables and monoblock chairs |
| Lighting and Stage | LED par lights and stage platforms |
| Tents and Decorations | Event tents and table linen sets |

---

## Technology Stack

| Area | Technology |
|---|---|
| Frontend | HTML5, CSS3, JavaScript |
| Backend | PHP 8+ |
| Database | MySQL or MariaDB |
| Local Server | XAMPP with Apache |
| Database Driver | PDO |
| Session Storage | PHP sessions |
| Password Security | PHP `password_hash()` and `password_verify()` |

---

## System Architecture

```text
Browser
  |
  | HTTP / Sessions
  v
PHP Pages and Controllers
  |
  | PDO
  v
MySQL Database
  |
  +-- customers
  +-- equipment
  +-- rental_list_items
  +-- rental_requests
  +-- rental_request_items
```

The application uses server-rendered PHP pages. JavaScript enhances user interaction, including quantity controls, password fields, and asynchronous rental-list updates.

---

## Project Structure

```text
evento/
|-- database/
|   `-- schema.sql              # Database and demo-data setup
|-- equipment_pics/             # Equipment photographs
|-- images/                     # Icons and SVG assets
|-- logopics/                   # Evento branding and logo assets
|-- includes/
|   |-- data.php                # Shared helpers and application configuration
|   |-- header.php              # Shared page header and navigation
|   |-- footer.php              # Shared footer
|   `-- RentalList.php          # Rental-list and availability logic
|-- homepage.php                # Homepage and featured equipment
|-- catalog.php                 # Equipment catalog
|-- rental_list.php             # Rental-list management
|-- rental_request.php          # Rental-request review and submission
|-- signup.php                  # Customer registration
|-- login.php                   # Customer authentication
|-- account.php                 # Customer account overview
|-- logout.php                  # Session logout
|-- database.php                # PDO database connection
|-- DATABASE_SETUP.md           # Database setup notes
`-- README.md
```

---

## Prerequisites

- XAMPP or another Apache/PHP/MySQL environment
- PHP 8.0 or later
- MySQL 8 or MariaDB
- A modern web browser

---

## Installation

### 1. Clone or download the project

```powershell
git clone https://github.com/mhaikamie/evento_prod.git
```

Place the project inside your XAMPP web directory:

```text
C:\xampp\htdocs\evento
```

### 2. Start XAMPP

Start **Apache** and **MySQL** from the XAMPP Control Panel.

### 3. Create the database

Import the SQL schema using MySQL:

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' -u root < 'C:\xampp\htdocs\evento\database\schema.sql'
```

Use `-p` if your MySQL root account requires a password:

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' -u root -p < 'C:\xampp\htdocs\evento\database\schema.sql'
```

The schema creates the `evento_app` database and inserts the demo equipment.

### 4. Open the application

Visit:

```text
http://localhost/evento/homepage.php
```

---

## Database Configuration

The application defaults to a local XAMPP database configuration:

| Setting | Default |
|---|---|
| Host | `127.0.0.1` |
| Port | `3306` |
| Database | `evento_app` |
| Local user | `root` |
| Local password | Empty |

For production or a secured local environment, configure these environment variables:

```text
EVENTO_DB_HOST
EVENTO_DB_PORT
EVENTO_DB_NAME
EVENTO_DB_USER
EVENTO_DB_PASSWORD
```

Restart Apache after updating environment variables.

> **Security recommendation:** Do not expose a blank-password MySQL root account outside local development. Create a dedicated database account with access only to `evento_app`.

---

## Database Tables

| Table | Purpose |
|---|---|
| `customers` | Customer account details and password hashes |
| `equipment` | Equipment names, categories, pricing, stock, and images |
| `rental_list_items` | Equipment saved to a customer's rental list |
| `rental_requests` | Submitted rental requests and request status |
| `rental_request_items` | Equipment quantities associated with a request |

Rental request statuses are:

```text
Pending
Approved
Rejected
Cancelled
Completed
```

---

## Main User Workflow

1. A customer opens the homepage or equipment catalog.
2. The customer selects rental dates.
3. The system calculates available quantities.
4. The customer adds equipment to the rental list.
5. The customer reviews quantities and dates.
6. The customer proceeds to rental-request review.
7. The system creates a `Pending` rental request.
8. The rental list is cleared after a successful submission.

Guest rental-list items remain in the PHP session. After a customer signs in, the items are merged into the database-backed rental list.

---

## Security Measures

- Prepared SQL statements through PDO
- Password hashing with PHP's password APIs
- CSRF tokens for submitted forms
- Server-side input and date validation
- Session ID regeneration after account creation and login
- Escaped output for browser-rendered values
- Stock and availability checks before adding or submitting rentals

---

## Development

Run PHP syntax checks from the project directory:

```powershell
& 'C:\xampp\php\php.exe' -l homepage.php
& 'C:\xampp\php\php.exe' -l signup.php
& 'C:\xampp\php\php.exe' -l login.php
& 'C:\xampp\php\php.exe' -l rental_list.php
& 'C:\xampp\php\php.exe' -l rental_request.php
```

When changing database configuration or PHP environment variables, restart Apache before testing the application.

---

## Asset Credits

Evento uses project-owned and existing local visual assets:

- Logo assets: `logopics/`
- Equipment photography: `equipment_pics/`
- Interface illustrations and icons: `images/`
- Hero media: `logopics/evento homepage vid .mp4`

---

## Future Enhancements

- Administrator and staff dashboard workflows
- Rental-request approval and rejection management
- Payment and billing records
- Customer rental history
- Email notifications
- Automated availability reporting
- Unit and integration test coverage

---

## License

This project is developed for educational and event-rental system demonstration purposes.
