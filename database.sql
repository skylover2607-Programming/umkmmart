CREATE DATABASE IF NOT EXISTS umkm_mart CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE umkm_mart;

CREATE TABLE users (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 email VARCHAR(120) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 phone VARCHAR(30),
 address TEXT,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE admins (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 username VARCHAR(60) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL
);
CREATE TABLE categories (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL UNIQUE,
 description TEXT
);
CREATE TABLE products (
 id INT AUTO_INCREMENT PRIMARY KEY,
 category_id INT NULL,
 name VARCHAR(160) NOT NULL,
 description TEXT,
 price DECIMAL(12,2) NOT NULL DEFAULT 0,
 stock INT NOT NULL DEFAULT 0,
 image VARCHAR(500),
 seller VARCHAR(120) DEFAULT 'UMKM Lokal',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(category_id) REFERENCES categories(id) ON DELETE SET NULL
);
CREATE TABLE cart (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 product_id INT NOT NULL,
 quantity INT NOT NULL DEFAULT 1,
 UNIQUE KEY user_product(user_id,product_id),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE
);
CREATE TABLE orders (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 order_code VARCHAR(40) NOT NULL UNIQUE,
 total DECIMAL(12,2) NOT NULL,
 shipping_address TEXT NOT NULL,
 payment_method VARCHAR(60) NOT NULL,
 payment_status VARCHAR(40) DEFAULT 'Menunggu Pembayaran',
 order_status VARCHAR(40) DEFAULT 'Menunggu Konfirmasi',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id)
);
CREATE TABLE order_details (
 id INT AUTO_INCREMENT PRIMARY KEY,
 order_id INT NOT NULL,
 product_id INT NULL,
 product_name VARCHAR(160) NOT NULL,
 price DECIMAL(12,2) NOT NULL,
 quantity INT NOT NULL,
 FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE,
 FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE SET NULL
);
CREATE TABLE payments (
 id INT AUTO_INCREMENT PRIMARY KEY,
 order_id INT NOT NULL,
 method VARCHAR(60) NOT NULL,
 amount DECIMAL(12,2) NOT NULL,
 status VARCHAR(40) DEFAULT 'Menunggu Pembayaran',
 paid_at DATETIME NULL,
 FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE
);
CREATE TABLE shipping (
 id INT AUTO_INCREMENT PRIMARY KEY,
 order_id INT NOT NULL,
 courier VARCHAR(80) DEFAULT 'Kurir Toko',
 tracking_number VARCHAR(80),
 status VARCHAR(60) DEFAULT 'Menunggu Diproses',
 FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE
);
CREATE TABLE reviews (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 product_id INT NOT NULL,
 order_id INT NOT NULL,
 rating TINYINT NOT NULL,
 comment TEXT,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY user_product_order(user_id,product_id,order_id),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE,
 FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE
);

INSERT INTO admins(name,username,password) VALUES
('Administrator','admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2 유');
INSERT INTO categories(name,description) VALUES
('Makanan','Produk makanan UMKM'),('Minuman','Produk minuman lokal'),('Kerajinan','Kerajinan tangan'),('Fashion','Produk fashion lokal'),('Aksesoris','Aksesoris buatan UMKM');
INSERT INTO products(category_id,name,description,price,stock,image,seller) VALUES
(1,'Keripik Pisang Cokelat','Keripik pisang renyah dengan balutan cokelat.',25000,30,'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?w=800','UMKM Rasa Kita'),
(2,'Kopi Robusta Lokal','Kopi robusta pilihan dari petani lokal.',45000,20,'https://images.unsplash.com/photo-1445116572660-236099ec97a0?w=800','Kopi Desa'),
(3,'Tas Anyaman Handmade','Tas anyaman yang dibuat secara handmade.',85000,12,'https://images.unsplash.com/photo-1590874103328-eac38a683ce7?w=800','Kriya Nusantara'),
(4,'Kaos Motif Nusantara','Kaos nyaman dengan motif terinspirasi budaya lokal.',75000,18,'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=800','Lokal Wear');
