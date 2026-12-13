-- Bazaarly database
-- Import this in phpMyAdmin (or: mysql -u root < database.sql)

CREATE DATABASE IF NOT EXISTS bazaarly CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE bazaarly;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(20) DEFAULT NULL,
  role ENUM('customer','vendor','admin') NOT NULL DEFAULT 'customer',
  api_token VARCHAR(64) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE admin (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL
);

CREATE TABLE vendors (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  name VARCHAR(120) NOT NULL,
  status ENUM('pending','approved','blocked') DEFAULT 'pending',
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  vendor_id INT DEFAULT NULL,
  name VARCHAR(200) NOT NULL,
  description TEXT,
  price DECIMAL(10,2) NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  image VARCHAR(255) DEFAULT NULL,
  category_id INT DEFAULT NULL,
  is_featured TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE SET NULL,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE product_variations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  attribute VARCHAR(50) NOT NULL,   -- e.g. Size, Color
  value VARCHAR(50) NOT NULL,       -- e.g. M, Red
  stock INT NOT NULL DEFAULT 0,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE coupons (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL UNIQUE,
  discount_type ENUM('percent','fixed') NOT NULL,
  value DECIMAL(10,2) NOT NULL,
  min_order DECIMAL(10,2) DEFAULT 0,
  expiry DATE NOT NULL,
  status TINYINT(1) DEFAULT 1
);

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  total_amount DECIMAL(10,2) NOT NULL,
  discount DECIMAL(10,2) DEFAULT 0,
  coupon_code VARCHAR(30) DEFAULT NULL,
  status ENUM('Pending','Processing','Shipped','Delivered','Cancelled') DEFAULT 'Pending',
  payment_method VARCHAR(20) DEFAULT 'COD',
  payment_status VARCHAR(20) DEFAULT 'Unpaid',
  payment_ref VARCHAR(100) DEFAULT NULL,
  ship_name VARCHAR(100),
  ship_phone VARCHAR(20),
  ship_address TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  variation VARCHAR(100) DEFAULT NULL,
  quantity INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id)
);

CREATE TABLE reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  user_id INT NOT NULL,
  rating TINYINT NOT NULL,
  comment TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE feedback (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100),
  email VARCHAR(150),
  message TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- extra tables (not in the base schema but needed for the advanced features)
CREATE TABLE wishlist (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  UNIQUE KEY uniq_wish (user_id, product_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE banners (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150),
  subtitle VARCHAR(255),
  image VARCHAR(255),
  link VARCHAR(255) DEFAULT 'search.php',
  is_active TINYINT(1) DEFAULT 1
);

CREATE TABLE settings (
  skey VARCHAR(50) PRIMARY KEY,
  svalue TEXT
);

CREATE TABLE currencies (
  code VARCHAR(5) PRIMARY KEY,
  symbol VARCHAR(5),
  rate DECIMAL(10,4)   -- how many of this currency = 1 INR
);

CREATE TABLE newsletter (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE product_questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  user_id INT NOT NULL,
  question TEXT NOT NULL,
  answer TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ---------- sample data ----------
-- logins: admin/admin123 | vendor@bazaarly.test/vendor123 | user@bazaarly.test/user123
INSERT INTO admin (username, password) VALUES ('admin', '$2y$10$IPlzOMgioVq0.dvWOZj9regcnivmjFZ8jhU/2cpfnEDNteWl5bGg2');

INSERT INTO users (name, email, password, role) VALUES
('Rahul Vendor', 'vendor@bazaarly.test', '$2y$10$BBwThytsz8MAsSVc.sauueCzZxPElFOIADgmjV3Nxnr/McmbrKXzy', 'vendor'),
('Test Customer', 'user@bazaarly.test', '$2y$10$TfKs1rRdLh6fQWnGw6JE5.uLtalH9lipDXT10E7GsgSJTRNubBamS', 'customer');

INSERT INTO vendors (user_id, name, status) VALUES (1, 'Rahul Traders', 'approved');

INSERT INTO categories (name) VALUES ('Fashion'), ('Electronics'), ('Home & Kitchen'), ('Books');

INSERT INTO products (vendor_id, name, description, price, stock, image, category_id, is_featured) VALUES
(1, 'Cotton Round Neck T-Shirt', 'Soft 100% cotton t-shirt for everyday wear. Machine washable.', 499.00, 60, 'tshirt.png', 1, 1),
(1, 'Wireless Bluetooth Headphones', 'Over-ear headphones with 20 hour battery life and built-in mic.', 1999.00, 25, 'headphones.png', 2, 1),
(1, 'Stainless Steel Water Bottle', '1 litre insulated bottle, keeps water cold for 12 hours.', 649.00, 40, 'bottle.png', 3, 1),
(1, 'Learn PHP the Easy Way', 'Beginner friendly book on PHP and MySQL with practice projects.', 349.00, 30, 'book.png', 4, 0),
(1, 'Running Shoes', 'Lightweight running shoes with good grip.', 2499.00, 15, 'shoes.png', 1, 1),
(1, 'USB-C Fast Charger 30W', 'Compact charger with fast charging support.', 899.00, 50, 'charger.png', 2, 0);

INSERT INTO product_variations (product_id, attribute, value, stock) VALUES
(1, 'Size', 'S', 15), (1, 'Size', 'M', 20), (1, 'Size', 'L', 25),
(1, 'Color', 'Black', 30), (1, 'Color', 'White', 30),
(5, 'Size', '8', 5), (5, 'Size', '9', 5), (5, 'Size', '10', 5);

INSERT INTO coupons (code, discount_type, value, min_order, expiry) VALUES
('WELCOME10', 'percent', 10, 500, '2030-12-31'),
('FLAT100', 'fixed', 100, 1000, '2030-12-31');

INSERT INTO banners (title, subtitle, image, link) VALUES
('Big Winter Sale', 'Up to 40% off on fashion and electronics', 'banner1.png', 'search.php'),
('New Arrivals', 'Fresh products from our top vendors', 'banner2.png', 'search.php?sort=new');

INSERT INTO currencies (code, symbol, rate) VALUES
('INR', '₹', 1), ('USD', '$', 0.0120), ('EUR', '€', 0.0110);

INSERT INTO settings (skey, svalue) VALUES
('site_name', 'Bazaarly'),
('site_tagline', 'Everything you need, from vendors you can trust'),
('theme_color', '#0d6efd'),
('meta_title', 'Bazaarly - Online Multi-Vendor Store'),
('meta_description', 'Shop fashion, electronics, books and more from multiple vendors.'),
('meta_keywords', 'online shopping, multi vendor, ecommerce'),
('contact_email', 'support@bazaarly.test'),
('show_featured', '1');
