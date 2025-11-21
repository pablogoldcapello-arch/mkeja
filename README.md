🏡 Mkeja Property Management System
✨ Overview

Mkeja is a simple, yet powerful, vanilla PHP web application designed to streamline property management tasks. It's built for reliability and ease of deployment, running perfectly on shared hosting or any standard PHP/MySQL environment.

The system helps property owners and managers efficiently handle:

🧾 Rent Statements & Invoicing: Automated generation and printing.

Payment Tracking: Recording and tracking rent and other payments.

Expense Management: Logging and calculating property expenses and commissions.

💻 Technical Requirements

Mkeja is designed to be lightweight and accessible:

PHP: Version 7.4+

Database: MySQL 5.7+

Environment: Shared Hosting or VPS with PHP/MySQL support.

Optional: Cron access for running scheduled maintenance scripts.

🚀 Installation & Deployment Guide

This guide assumes you have access to a hosting cPanel or equivalent file system and database manager (like phpMyAdmin).

1. Upload Files
For maximum security (highly recommended):

Upload the contents of the public/ folder to your web root (e.g., public_html).

Upload the src/ and cron/ folders one level above your web root.

2. Create Database & User
Log in to your hosting control panel (cPanel) and navigate to MySQL Databases.

Create a new database (e.g., mykejaco_mykeja).

Create a new database user (e.g., mykejaco_admin) and assign ALL PRIVILEGES to the database.

3. Import SQL Schema
Open phpMyAdmin and select the database you just created.

Click Import and choose the sql/mkeja.sql file.

Note: If importing on shared hosting, it's often necessary to remove any CREATE DATABASE commands from the .sql file first.

4. Update Database Configuration
Locate and open the configuration file inside the src/ folder. Update the connection details:

PHP

private $host = 'localhost';
private $db_name = 'mkeja'; 

private $username = 'root'; 

private $password = ''; 

5. Adjust File Permissions
Set these permissions for optimal security and function:

Folders: 755

Files: 644

Writable Directories (e.g., uploads, cache folders if they exist): 775

6. Cron Jobs (Optional)
Set up scheduled tasks for automated billing/reminders if you uploaded scripts to the cron/ folder.

In cPanel, go to Cron Jobs.

Add a new cron job pointing to your scripts:

Bash

php /home/username/cron/yourcron.php
(Replace /home/username/ with your actual home directory path.)

📂 Project Structure

mkeja/
│
├─ cron/              # ⚙️ Scheduled scripts (run via Cron Jobs)
├─ public/            # 🌐 Web Root (index.php, CSS, JS, assets)
├─ sql/               # 💾 Database dump (mkeja.sql)
├─ src/               # 🧠 Backend PHP logic, classes, and config
public/index.php: The application's main entry point.

sql/mkeja.sql: Contains the full database schema and initial data.

🔒 Important Security Notes

Access Control: Crucially, ensure src/ and cron/ are not publicly accessible via the web. The deployment steps above facilitate this by placing them outside the web root.

Error Reporting: Disable PHP error reporting in production. Only enable it during active development/debugging.

SSL: HTTPS is strongly recommended ([suspicious link removed]) for secure access and data transmission.

🙋 Usage & Support
Usage
Access your application: localhost/mkeja/public/index.php

Log in with the credentials set up in the database.

Start managing properties, issuing invoices, and tracking payments from your dashboard!

Support
For deployment issues or setup help, please consult your hosting provider's documentation or contact the project maintainer.
