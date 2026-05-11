# 🍽️ FoodHub — Digital Campus Canteen System

FoodHub is a full-stack web application designed to streamline the campus dining experience. It provides students with a real-time digital menu and provides administrators with a robust dashboard to manage orders, inventory, and user accounts.

## 🚀 Features

### For Students

- **Digital Menu**: Browse food items grouped by categories (Main Course, Snacks, etc.).
- **Real-time Availability**: Food cards update automatically (Sold Out/Available) without refreshing the page using AJAX polling.
- **Cart System**: Interactive cart drawer to add, remove, or adjust item quantities.
- **Self-Registration**: Students can create their own accounts with secure password hashing.
- **Order Placement**: Simple one-click ordering process.

### For Administrators

- **Sales Dashboard**: View total revenue, pending orders, and active student counts at a glance.
- **Order Management**: Track and update order statuses (Pending to Completed) with an expandable accordion view for order details.
- **Food CRUD**: Full control over the menu, including image uploads and availability toggles.
- **Category Management**: Organize the menu into custom sections.
- **User Management**: Create, edit, or remove student and admin accounts.

## 🛠️ Tech Stack

- **Backend**: PHP 8.x (using PDO for secure, prepared SQL statements).
- **Database**: MySQL.
- **Frontend**: Vanilla JavaScript (ES6+), CSS3 (Custom Variables/Flexbox/Grid).
- **Security**: Session-based authentication, password hashing (BCRYPT), and CSRF-conscious HTML escaping.

## 📋 Installation

### 1. Prerequisites

- Install [XAMPP](https://www.apachefriends.org/) (Windows).
- Ensure Apache and MySQL modules are running.

### 2. File Setup

1. Clone or copy this repository into your XAMPP folder:
   `C:\xampp\htdocs\food_system\`

### 3. Database Configuration

1. Open **phpMyAdmin** (`http://localhost/phpmyadmin`).
2. Create a new database named `food_system`.
3. Import the provided SQL schema (if available) or create the following tables: `users`, `categories`, `food_items`, `orders`, and `order_items`.
4. Update `c:\xampp\htdocs\food_system\config\db.php` if you have a custom MySQL password.

### 4. Directory Permissions

Ensure the following directory is writable for food image uploads:
`c:\xampp\htdocs\food_system\assets\uploads\`

## 🔑 Demo Credentials

| Role    | Username | Password   |
| ------- | -------- | ---------- |
| Admin   | admin    | Admin@123  |
| Student | (Any)    | (Self-reg) |

## 📂 Project Structure

```text
food_system/
├── admin/              # Admin dashboard and management pages
│   ├── partials/       # Shared sidebar and components
├── api/                # AJAX/JSON endpoints for frontend logic
├── assets/             # Global CSS, JS, and Image uploads
│   ├── css/
│   ├── js/
│   └── uploads/        # Uploaded food images
├── config/             # Database & Auth helper scripts
├── index.php           # Main student menu
├── login.php           # Auth gateway
└── register.php        # Student sign-up
```

## 📜 License

This project is developed for educational purposes as a campus canteen management solution.

---

_Built with ❤️ by the FoodHub Team._
