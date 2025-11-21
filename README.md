Mkeja Property Management System

A simple vanilla PHP web application for property management, handling rent statements, payments, and property expenses. Designed to run on shared hosting or any standard PHP/MySQL environment.

Project Structure
mkeja/
│
├─ cron/              # Scheduled scripts (cron jobs)
├─ public/            # Public-facing files (index.php, CSS, JS, assets)
├─ sql/               # Database dump (mkeja.sql)
├─ src/               # PHP source code, classes, and helpers


index.php is located in public/ and serves as the app entry point.

cron/ contains scripts that should be run periodically via Cron Jobs.

sql/mkeja.sql contains the database schema and initial data.

src/ contains backend PHP logic, classes, and configuration files.

Requirements

PHP 7.4+ (check with your hosting provider)

MySQL 5.7+

Shared hosting or VPS with PHP and MySQL support

Optional: Cron access for scheduled scripts

Installation / Deployment

Upload Files

Upload the contents of the public/ folder to your public_html folder (or web root).

Upload src/ and cron/ folders one level above public_html (recommended) for security.

Create Database

Log in to your hosting cPanel → MySQL Databases.

Create a database (e.g., mykejaco_mykeja).

Create a database user (e.g., mykejaco_admin) and assign all privileges to the database.

Import SQL

Open phpMyAdmin, select your database, click Import, and choose sql/mkeja.sql.

Note: Remove CREATE DATABASE commands if importing on shared hosting.

Update Database Config

Open your configuration file in src/ and update credentials:

private $host = 'localhost';
private $db_name = 'your_database_name';
private $username = 'your_database_user';
private $password = 'your_password';


Adjust File Permissions

Folders: 755

Files: 644

Writable directories (uploads, cache): 775

Cron Jobs (Optional)

If you have scheduled scripts in cron/, add them in cPanel → Cron Jobs:

php /home/username/cron/yourcron.php

Usage

Access your app via https://yourdomain.com/

Log in with the appropriate user (set in the database).

Manage properties, invoices, rent statements, and payments from the dashboard.

Features

Generate and print rent invoices with payment details

Track commercial and residential property units

Calculate total rent, property expenses, and commissions

Bank and mobile payment details integration

Cron scripts for automated property and rent tasks

Notes

Ensure src/ and cron/ folders are not publicly accessible for security.

Enable error reporting only during development; disable in production.

SSL is recommended for secure access (https://yourdomain.com).

Support

For issues or setup help, check your hosting documentation or contact the project maintainer.
