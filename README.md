<div align="center">

# Professional QR Code Generator

A modern, responsive PHP QR code generator for creating, customizing, previewing, downloading, and tracking high-quality QR codes.

[![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Live Demo](https://img.shields.io/badge/Live%20Demo-create--qrcode.rf.gd-2ea44f?style=for-the-badge)](https://create-qrcode.rf.gd/)
[![GitHub Stars](https://img.shields.io/github/stars/sidman-labs/QR-Code-Generator?style=for-the-badge)](https://github.com/sidman-labs/QR-Code-Generator/stargazers)
[![GitHub Forks](https://img.shields.io/github/forks/sidman-labs/QR-Code-Generator?style=for-the-badge)](https://github.com/sidman-labs/QR-Code-Generator/forks)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg?style=for-the-badge)](LICENSE)

[**Live Demo**](https://create-qrcode.rf.gd/) · [**Report a Bug**](https://github.com/sidman-labs/QR-Code-Generator/issues) · [**Request a Feature**](https://github.com/sidman-labs/QR-Code-Generator/issues)

![QR Code Generator](assets/screenshots/screenshot.png)

</div>

## Features

- Generate QR codes for:
  - Website URLs
  - Contact cards / vCards
  - Email
  - Plain text
  - Wi-Fi networks
  - Phone numbers
  - SMS messages
- Live QR code preview
- Multiple QR dot and corner styles
- Foreground and background color controls
- Custom logo upload and sizing
- Professional QR presets
- PNG and SVG downloads
- High-resolution output up to 3000 x 3000 pixels
- Error correction levels from Low to High
- Responsive desktop and mobile interface
- SEO-friendly FAQ and structured data
- Popup and advertisement management
- Password-protected admin dashboard
- QR generation and visitor analytics

## Screenshots

### Homepage

![QR Code Generator Homepage](assets/screenshots/homepage.png)

### QR Style Selection

![QR Style Selection](assets/screenshots/homepage-style-selection.png)

### Logo Customization

![Logo Customization](assets/screenshots/homepage-logo.png)

### Professional Presets

![Professional Presets](assets/screenshots/homepage-presets.png)

### Admin Dashboard

![Admin Dashboard](assets/screenshots/admin-dashboard.png)

### Admin Analytics

![Admin Analytics](assets/screenshots/admin-analytics.png)

## Technology

- PHP 8+
- MySQL / MariaDB
- PDO
- HTML5
- CSS3
- Tailwind CSS
- JavaScript
- QR Code Styling
- Font Awesome

## Project Structure

```text
QR-Code/
|-- index.php
|-- QRCG-DB.sql
|-- GQRC-DB.sql
|-- README.md
|-- assets/
|   |-- screenshots/
|-- admin/
|   |-- index.php
|   |-- login.php
|   |-- settings.php
|   |-- seo.php
|   |-- analytics.php
|   |-- file-manager.php
|   |-- popup-settings.php
|   `-- ad-settings.php
|-- database/
|   `-- run_migration.php
|-- includes/
|   |-- auth.php
|   |-- config.php
|   |-- database.php
|   `-- functions.php
`-- uploads/
```

## Requirements

- PHP 8.1 or newer
- MySQL 5.7+ or MariaDB 10.4+
- Apache / XAMPP
- PHP extensions:
  - PDO
  - PDO_MySQL
  - mbstring
  - GD

## Installation

### 1. Clone the repository

```bash
git clone https://github.com/YOUR_USERNAME/YOUR_REPOSITORY.git
cd YOUR_REPOSITORY
```

### 2. Move the project to XAMPP

Place the project inside:

```text
C:\xampp\htdocs\bar-qr\
```

The QR application should normally be available at:

```text
http://localhost/bar-qr/QR-Code/
```

### 3. Create the database

Open phpMyAdmin:

```text
http://localhost/phpmyadmin
```

Create a database named:

```text
qrcode
```

Import one of the available SQL files, for example:

```text
QRCG-DB.sql
```

You can also run:

```text
http://localhost/bar-qr/QR-Code/database/run_migration.php
```

### 4. Configure database credentials

Update `includes/config.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'qrcode');
define('DB_USER', 'YOUR_DATABASE_USER');
define('DB_PASS', 'YOUR_DATABASE_PASSWORD');
define('SITE_URL', 'http://localhost/bar-qr/QR-Code');
```

For production, use HTTPS and configure `SITE_URL` as the public domain.

### 5. Create writable upload directories

```text
uploads/
uploads/seo/
uploads/popups/
uploads/ads/
```

Grant Apache/PHP write access to these directories.

## Admin Panel

Open:

```text
http://localhost/bar-qr/QR-Code/admin/login.php
```

The admin panel includes:

- Dashboard and analytics
- Site settings
- SEO settings
- File manager
- Popup manager
- Custom advertisement manager
- Paid advertisement manager
- Admin account management

For production deployment, change the default admin credentials immediately.

## Popup and Advertisement Management

### Popup Manager

Create message, image-only, or combined popups in:

```text
admin/popup-settings.php
```

### Ad Manager

Manage custom and paid advertisements in:

```text
admin/ad-settings.php
```

Supported paid placements include:

- Header banner
- Video preview banner
- Native banner
- Main container left
- Main container right
- FAQ banner
- Popup
- Social bar
- Popunder

## Security

- Passwords are stored with PHP password hashing.
- Admin actions use login/session protection.
- Forms use CSRF protection.
- Uploaded image files are validated.
- Admin directories should be excluded from search-engine indexing.
- Change database passwords and default credentials before production deployment.
- Keep PHP and MySQL/MariaDB updated.

## GitHub Upload

From the project directory:

```bash
git init
git add .
git commit -m "Add Professional QR Code Generator"
git branch -M main
git remote add origin https://github.com/YOUR_USERNAME/YOUR_REPOSITORY.git
git push -u origin main
```

Before pushing:

- Remove database credentials from tracked configuration files.
- Remove real admin credentials.
- Remove private uploads and generated test data.
- Add environment-specific credentials to a secure local configuration.
- Verify the screenshot folder contains all required images.

## License

This project is licensed under the [MIT License](LICENSE).

## Author

Saieed Rahman  
SidMan Solutions

## Support

- Developer: [Saieed Rahman](https://www.fiverr.com/s/YR7RVLp)
- Email: msa.masum.bd@gmail.com
- WhatsApp: [+974-66489944](https://wa.me/+97466489944)
