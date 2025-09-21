/* =======================================================================
   UniVroom – MariaDB-compatible schema + dummy data
   ======================================================================= */
DROP DATABASE IF EXISTS univroom;
CREATE DATABASE univroom
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;
USE univroom;

SET sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION';

/* =========================
   USERS
   ========================= */
CREATE TABLE users (
  id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  role ENUM('user','rider','admin') NOT NULL DEFAULT 'user',
  email VARCHAR(191) NOT NULL UNIQUE,
  email_verified_at DATETIME NULL,
  password_hash VARCHAR(255) NOT NULL,
  name VARCHAR(100) NULL,
  gender ENUM('male','female','nonbinary','unspecified') DEFAULT 'unspecified',
  birthday DATE NULL,
  photo_url VARCHAR(512) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

DELIMITER $$

-- Insert trigger
CREATE TRIGGER trg_users_email_check_bi
BEFORE INSERT ON users
FOR EACH ROW
BEGIN
  DECLARE domain VARCHAR(191);
  SET domain = SUBSTRING_INDEX(NEW.email, '@', -1);

  IF domain IS NULL OR domain = '' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Invalid email.';
  END IF;

  IF domain NOT REGEXP '(\\.ac(\\.|$))|(\\.edu(\\.|$))' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Email must be institutional (.ac or .edu).';
  END IF;
END$$

-- Update trigger
CREATE TRIGGER trg_users_email_check_bu
BEFORE UPDATE ON users
FOR EACH ROW
BEGIN
  DECLARE domain VARCHAR(191);

  IF NEW.email <> OLD.email THEN
    SET domain = SUBSTRING_INDEX(NEW.email, '@', -1);

    IF domain IS NULL OR domain = '' THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Invalid email.';
    END IF;

    IF domain NOT REGEXP '(\\.ac(\\.|$))|(\\.edu(\\.|$))' THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Email must be institutional (.ac or .edu).';
    END IF;
  END IF;
END$$
DELIMITER ;

/* =========================
   RIDERS
   ========================= */
CREATE TABLE riders (
  user_id BIGINT UNSIGNED PRIMARY KEY,
  total_completed_rides INT UNSIGNED NOT NULL DEFAULT 0,
  avg_rating DECIMAL(3,2) NOT NULL DEFAULT 0.00,
  review_count INT UNSIGNED NOT NULL DEFAULT 0,
  level ENUM('Star','Intermediate','Pro') NOT NULL DEFAULT 'Star',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

DELIMITER $$
CREATE TRIGGER trg_riders_set_level_bi
BEFORE INSERT ON riders
FOR EACH ROW
BEGIN
  SET NEW.level = CASE
    WHEN NEW.total_completed_rides >= 500 THEN 'Pro'
    WHEN NEW.total_completed_rides >= 51  THEN 'Intermediate'
    ELSE 'Star'
  END;
END$$

CREATE TRIGGER trg_riders_set_level_bu
BEFORE UPDATE ON riders
FOR EACH ROW
BEGIN
  IF NEW.total_completed_rides <> OLD.total_completed_rides THEN
    SET NEW.level = CASE
      WHEN NEW.total_completed_rides >= 500 THEN 'Pro'
      WHEN NEW.total_completed_rides >= 51  THEN 'Intermediate'
      ELSE 'Star'
    END;
  END IF;
END$$
DELIMITER ;

/* =========================
   VEHICLES
   ========================= */
CREATE TABLE vehicles (
  id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  rider_id BIGINT UNSIGNED NOT NULL,
  vehicle_type ENUM('Bike','Car') NOT NULL,
  brand VARCHAR(100) NOT NULL,
  model VARCHAR(100) NOT NULL,
  chassis_number VARCHAR(64) NOT NULL,
  reg_card_number VARCHAR(64) NOT NULL,
  number_plate VARCHAR(32) NOT NULL,
  is_verified TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_vehicle_unique (chassis_number, reg_card_number),
  UNIQUE KEY uk_number_plate (number_plate),
  FOREIGN KEY (rider_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

/* =========================
   RIDE REQUESTS & RIDES
   ========================= */
CREATE TABLE ride_requests (
  id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  from_lat DECIMAL(9,6),
  from_lng DECIMAL(9,6),
  to_lat DECIMAL(9,6),
  to_lng DECIMAL(9,6),
  status ENUM('pending','accepted','cancelled') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE rides (
  id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  request_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  rider_id BIGINT UNSIGNED NOT NULL,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  status ENUM('scheduled','ongoing','completed','cancelled') DEFAULT 'scheduled',
  started_at DATETIME,
  completed_at DATETIME,
  FOREIGN KEY (request_id) REFERENCES ride_requests(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (rider_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
);

DELIMITER $$
CREATE TRIGGER trg_rides_completed
AFTER UPDATE ON rides
FOR EACH ROW
BEGIN
  IF OLD.status <> 'completed' AND NEW.status = 'completed' THEN
    UPDATE riders
    SET total_completed_rides = total_completed_rides + 1
    WHERE user_id = NEW.rider_id;
  END IF;
END$$
DELIMITER ;

/* =========================
   PAYMENTS
   ========================= */
CREATE TABLE payments (
  id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  ride_id BIGINT UNSIGNED NOT NULL,
  base_amount DECIMAL(10,2) NOT NULL,
  discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  final_amount DECIMAL(10,2) NOT NULL,
  method ENUM('cash','card','bkash') DEFAULT 'cash',
  status ENUM('pending','paid','failed') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (ride_id) REFERENCES rides(id) ON DELETE CASCADE
);

DELIMITER $$
CREATE TRIGGER trg_payments_bi
BEFORE INSERT ON payments
FOR EACH ROW
BEGIN
  SET NEW.final_amount = GREATEST(NEW.base_amount - NEW.discount_amount,0);
END$$

CREATE TRIGGER trg_payments_bu
BEFORE UPDATE ON payments
FOR EACH ROW
BEGIN
  SET NEW.final_amount = GREATEST(NEW.base_amount - NEW.discount_amount,0);
END$$
DELIMITER ;

/* =========================
   REVIEWS
   ========================= */
CREATE TABLE rider_reviews (
  id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  ride_id BIGINT UNSIGNED,
  user_id BIGINT UNSIGNED,
  rider_id BIGINT UNSIGNED,
  rating DECIMAL(3,2),
  comments VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (ride_id) REFERENCES rides(id) ON DELETE CASCADE
);

CREATE TABLE user_reviews (
  id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  ride_id BIGINT UNSIGNED,
  rider_id BIGINT UNSIGNED,
  user_id BIGINT UNSIGNED,
  rating DECIMAL(3,2),
  comments VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (ride_id) REFERENCES rides(id) ON DELETE CASCADE
);

DELIMITER $$
CREATE TRIGGER trg_rider_reviews_ai
AFTER INSERT ON rider_reviews
FOR EACH ROW
BEGIN
  UPDATE riders
  SET avg_rating = (SELECT ROUND(AVG(rating),2) FROM rider_reviews WHERE rider_id = NEW.rider_id),
      review_count = (SELECT COUNT(*) FROM rider_reviews WHERE rider_id = NEW.rider_id)
  WHERE user_id = NEW.rider_id;
END$$
DELIMITER ;

/* =========================
   ANNOUNCEMENTS / PRODUCTS / SOS / REPORTS
   ========================= */
CREATE TABLE announcements (
  id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  title VARCHAR(150),
  body TEXT,
  target_audience ENUM('all','user','rider') DEFAULT 'all',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE products (
  id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  seller_id BIGINT UNSIGNED,
  title VARCHAR(150),
  description TEXT,
  price DECIMAL(10,2),
  status ENUM('active','sold') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE sos_requests (
  id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  ride_id BIGINT UNSIGNED,
  user_id BIGINT UNSIGNED,
  message VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE ride_reports (
  id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  ride_id BIGINT UNSIGNED,
  reporter_id BIGINT UNSIGNED,
  reporter_role ENUM('user','rider'),
  reason VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

/* =========================
   DUMMY DATA
   ========================= */
INSERT INTO users (role,email,password_hash,name,gender,birthday)
VALUES
('user','rahim@uiu.ac.bd','hash123','Rahim','male','2000-01-01'),
('user','karim@ewubd.edu','hash123','Karim','male','2001-02-02'),
('rider','sohel@uiu.ac.bd','hash123','Sohel','male','1999-03-03'),
('rider','anika@ewubd.edu','hash123','Anika','female','1998-04-04');

INSERT INTO riders (user_id,total_completed_rides,avg_rating,review_count)
VALUES
(3,60,4.5,10),
(4,10,4.8,5);

INSERT INTO vehicles (rider_id,vehicle_type,brand,model,chassis_number,reg_card_number,number_plate)
VALUES
(3,'Bike','Honda','CBR150','CH123','REG123','DHK-1234'),
(4,'Car','Toyota','Corolla','CH999','REG999','DHK-9999');

INSERT INTO ride_requests (user_id,from_lat,from_lng,to_lat,to_lng,status)
VALUES
(1,23.8103,90.4125,23.7500,90.3700,'accepted'),
(2,23.8103,90.4125,23.8000,90.4000,'accepted');

INSERT INTO rides (request_id,user_id,rider_id,vehicle_id,status,started_at,completed_at)
VALUES
(1,1,3,1,'completed','2025-09-10 10:00:00','2025-09-10 10:30:00'),
(2,2,4,2,'completed','2025-09-11 15:00:00','2025-09-11 15:45:00');

INSERT INTO payments (ride_id,base_amount,discount_amount,method,status)
VALUES
(1,200.00,20.00,'bkash','paid'),
(2,300.00,0.00,'cash','paid');

INSERT INTO rider_reviews (ride_id,user_id,rider_id,rating,comments)
VALUES
(1,1,3,5.00,'Great ride!'),
(2,2,4,4.50,'Safe driving.');

INSERT INTO user_reviews (ride_id,rider_id,user_id,rating,comments)
VALUES
(1,3,1,5.00,'Polite passenger'),
(2,4,2,4.00,'Good passenger');

INSERT INTO announcements (title,body,target_audience)
VALUES
('Welcome to UniVroom','Enjoy your first ride with a discount!','all'),
('Rider Bonus','Riders completing 50 rides get extra bonus','rider');

INSERT INTO products (seller_id,title,description,price)
VALUES
(1,'Second-hand Book','C Programming by Dennis Ritchie',300.00),
(3,'Helmet','Black helmet for bike riders',1000.00);

INSERT INTO sos_requests (ride_id,user_id,message)
VALUES
(1,1,'Emergency! Need help.');

INSERT INTO ride_reports (ride_id,reporter_id,reporter_role,reason)
VALUES
(1,1,'user','extra_charge'),
(2,4,'rider','low_charge');
