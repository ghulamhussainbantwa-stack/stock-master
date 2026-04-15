# StockMaster - Inventory Management System

An ultra-modern, professional inventory management system built with Core PHP 8, MySQL, and Bootstrap 5.

## Features
- **Role Based Access Control:** Admin, Store Manager, Viewer.
- **Modern UI:** Glassmorphism, Dark/Light modes, animated statistics, responsive design.
- **Dashboard:** Interactive Chart.js and realtime sales tracking.
- **Product Management:** Complete CRUD with AJAX, DataTables, low stock alerts.
- **Point of Sale (POS):** Fast UI for creating sales, adding to a cart, calculating totals.
- **Purchases:** Tracking incoming stock and automatically incrementing item quantities.
- **Reporting:** Current stock valuation and daily sales trends.
- **Invoicing:** Minimal, printable invoice templates for completed sales.

## Tech Stack
- PHP 8.x (PDO)
- MySQL 5.7+
- Bootstrap 5.3 + Custom CSS theme
- jQuery + AJAX
- Chart.js, DataTables, SweetAlert2

## Setup Instructions (Localhost - XAMPP/WAMP)

1. **Move files:** Copy the entire `StockMaster` directory into your server's root folder (`C:\xampp\htdocs\StockMaster` or `C:\wamp64\www\StockMaster`).
2. **Database Setup:**
   - Open phpMyAdmin (e.g. `http://localhost/phpmyadmin`).
   - The system automatically selects or creates `stockmaster`. You can just Import the `/database/stockmaster.sql` file.
3. **Database Config:**
   - If your root password is not blank, edit `config.php` and change `DB_PASS`.
   - Ensure `BASE_URL` in `config.php` matches your local URL path (`http://localhost/StockMaster/`).
4. **Login:**
   - Go to `http://localhost/StockMaster/`
   - Use the demo user credentials:
     - Admin: `admin@stockmaster.com` / `admin123`
     - Manager: `manager@stockmaster.com` / `admin123`
     - Viewer: `viewer@stockmaster.com` / `admin123`

## Directory Structure
- `/api/` - Houses the PHP scripts handling AJAX calls (JSON responses)
- `/assets/` - Custom CSS, JS, and uploads folder
- `/database/` - The `.sql` schema and dummy data
- `/includes/` - Reusable templates (sidebar, header, authentication check)
- `/modules/` - Feature pages (dashboard, pos, reporting, etc)
- `config.php` - Database integration
- `index.php` - Login Entry

> Developed as per requirements with ❤️
