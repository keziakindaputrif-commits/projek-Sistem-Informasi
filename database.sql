-- Impor ke database kosong (mis. kedai_sentosa)
CREATE TABLE users(id INT AUTO_INCREMENT PRIMARY KEY,username VARCHAR(50) UNIQUE NOT NULL,password VARCHAR(255) NOT NULL,role ENUM('kasir','pemilik') NOT NULL);
CREATE TABLE sessions(id VARCHAR(128) PRIMARY KEY,data TEXT,updated INT NOT NULL);
CREATE TABLE categories(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(50) NOT NULL);
CREATE TABLE menus(id INT AUTO_INCREMENT PRIMARY KEY,category_id INT NOT NULL,name VARCHAR(100) NOT NULL,price INT NOT NULL,FOREIGN KEY(category_id) REFERENCES categories(id));
CREATE TABLE orders(id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,service_type VARCHAR(20) NOT NULL,total INT NOT NULL,status ENUM('Menunggu','Diproses','Siap Disajikan','Selesai','Batal') DEFAULT 'Menunggu',created_at DATETIME DEFAULT CURRENT_TIMESTAMP,INDEX(created_at),INDEX(status),FOREIGN KEY(user_id) REFERENCES users(id));
CREATE TABLE order_details(id INT AUTO_INCREMENT PRIMARY KEY,order_id INT NOT NULL,menu_id INT NOT NULL,qty INT NOT NULL,price INT NOT NULL,FOREIGN KEY(order_id) REFERENCES orders(id),FOREIGN KEY(menu_id) REFERENCES menus(id));
CREATE TABLE payments(id INT AUTO_INCREMENT PRIMARY KEY,order_id INT UNIQUE NOT NULL,method ENUM('Tunai','QRIS') NOT NULL,paid INT NOT NULL,change_amount INT NOT NULL,status VARCHAR(20) NOT NULL,FOREIGN KEY(order_id) REFERENCES orders(id));
CREATE TABLE ingredients(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100) NOT NULL,unit VARCHAR(20) NOT NULL,stock DECIMAL(10,2) NOT NULL,min_stock DECIMAL(10,2) NOT NULL);
CREATE TABLE recipes(menu_id INT,ingredient_id INT,qty DECIMAL(10,2) NOT NULL,PRIMARY KEY(menu_id,ingredient_id),FOREIGN KEY(menu_id) REFERENCES menus(id),FOREIGN KEY(ingredient_id) REFERENCES ingredients(id));
CREATE TABLE stock_movements(id INT AUTO_INCREMENT PRIMARY KEY,ingredient_id INT NOT NULL,order_id INT NULL,type ENUM('masuk','keluar') NOT NULL,qty DECIMAL(10,2) NOT NULL,note VARCHAR(100),created_at DATETIME DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(ingredient_id) REFERENCES ingredients(id),FOREIGN KEY(order_id) REFERENCES orders(id));
INSERT INTO users VALUES(1,'pemilik','$2y$10$35CpbzuzWdYl8IgwLS8Qy.F3fOr6EWqOtvsZ81ZUorG4BbLeP/eay','pemilik'),(2,'kasir','$2y$10$/j0iTTHopuYp47fvXffdjOPcm4JVZqfNwVzvhtMsDJ.Rb0.9JQBWi','kasir');
INSERT INTO categories VALUES(1,'Makanan'),(2,'Minuman');
INSERT INTO menus VALUES(1,1,'Mie Sentosa',15000),(2,1,'Dimsum isi 4',16000),(3,2,'Kopi Susu',12000);
INSERT INTO ingredients VALUES(1,'Mie','porsi',50,10),(2,'Kulit dimsum','lembar',100,20),(3,'Kopi','gram',500,100);
INSERT INTO recipes VALUES(1,1,1),(2,2,4),(3,3,15);
