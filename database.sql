-- ============================================================
--  Real-Time Food Management System — Database Schema
--  Engine: InnoDB | Charset: utf8mb4
-- ============================================================

CREATE DATABASE IF NOT EXISTS food_system
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE food_system;

-- ------------------------------------------------------------
-- 1. users
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    username    VARCHAR(60)     NOT NULL UNIQUE,
    password    VARCHAR(255)    NOT NULL,          -- bcrypt hash
    role        ENUM('admin','student') NOT NULL DEFAULT 'student',
    created_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 2. categories
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id      INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    name    VARCHAR(80)     NOT NULL UNIQUE,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 3. food_items
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS food_items (
    id           INT UNSIGNED        NOT NULL AUTO_INCREMENT,
    category_id  INT UNSIGNED        NOT NULL,
    name         VARCHAR(120)        NOT NULL,
    description  TEXT,
    price        DECIMAL(8,2)        NOT NULL DEFAULT 0.00,
    image_path   VARCHAR(255)        DEFAULT NULL,
    is_available TINYINT(1)          NOT NULL DEFAULT 1,
    created_at   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_category  (category_id),
    INDEX idx_available (is_available),
    CONSTRAINT fk_food_category
        FOREIGN KEY (category_id) REFERENCES categories(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 4. orders
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS orders (
    id           INT UNSIGNED        NOT NULL AUTO_INCREMENT,
    user_id      INT UNSIGNED        NOT NULL,
    total_amount DECIMAL(10,2)       NOT NULL DEFAULT 0.00,
    status       ENUM('pending','completed') NOT NULL DEFAULT 'pending',
    order_date   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_user   (user_id),
    INDEX idx_status (status),
    CONSTRAINT fk_order_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 5. order_items
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS order_items (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    order_id    INT UNSIGNED    NOT NULL,
    food_id     INT UNSIGNED    NOT NULL,
    quantity    SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    unit_price  DECIMAL(8,2)    NOT NULL,
    PRIMARY KEY (id),
    INDEX idx_order (order_id),
    INDEX idx_food  (food_id),
    CONSTRAINT fk_oi_order
        FOREIGN KEY (order_id) REFERENCES orders(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_oi_food
        FOREIGN KEY (food_id) REFERENCES food_items(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
--  Seed Data
-- ============================================================

-- Default admin  (password: Admin@123) if the admin cant log in use this hash AdB05iV3P6yow
INSERT INTO users (username, password, role) VALUES
('admin', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Default student  (password: student123)
INSERT INTO users (username, password, role) VALUES
('student1', '$2y$12$BJ9P.ESWH7XC5qJRdFDCVOV3T3tRMH.j5t2Y0GkMpAtmWpDc9y5O', 'student');

-- Categories
INSERT INTO categories (name) VALUES
('Main Course'), ('Snacks'), ('Beverages'), ('Desserts'), ('Breakfast');

-- Food items
INSERT INTO food_items (category_id, name, description, price, image_path, is_available) VALUES
(1, 'Chicken Adobo Rice',   'Classic Filipino adobo with steamed white rice.',             85.00,  NULL, 1),
(1, 'Pork Sinigang',        'Sour tamarind soup with tender pork ribs.',                  95.00,  NULL, 1),
(1, 'Beef Caldereta',       'Spicy tomato-based beef stew with potatoes.',                110.00, NULL, 1),
(2, 'Lumpia Shanghai',      'Crispy fried spring rolls — 5 pieces.',                      45.00,  NULL, 1),
(2, 'Banana Cue',           'Caramelized skewered saba banana.',                          20.00,  NULL, 1),
(3, 'Iced Milo',            'Cold Milo chocolate malt drink.',                            35.00,  NULL, 1),
(3, 'Sago\'t Gulaman',      'Sweet refreshing drink with sago and gulaman.',              25.00,  NULL, 1),
(4, 'Buko Pandan',          'Creamy coconut and pandan gelatin dessert.',                 40.00,  NULL, 1),
(4, 'Leche Flan',           'Silky smooth caramel custard dessert.',                      50.00,  NULL, 1),
(5, 'Champorado',           'Sweet chocolate rice porridge with dried fish.',             40.00,  NULL, 1),
(5, 'Pandesal w/ Egg',      'Soft bread rolls with scrambled egg.',                       30.00,  NULL, 1);
