CREATE DATABASE IF NOT EXISTS `auto_market`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `auto_market`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(40) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `brands` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `country` VARCHAR(80) NOT NULL,
  `logo_code` VARCHAR(10) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_brands_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cars` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `brand_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `model` VARCHAR(120) NOT NULL,
  `price` BIGINT UNSIGNED NOT NULL,
  `year` SMALLINT UNSIGNED NOT NULL,
  `mileage` INT UNSIGNED NOT NULL DEFAULT 0,
  `engine_volume` VARCHAR(30) NOT NULL,
  `transmission` VARCHAR(50) NOT NULL,
  `fuel_type` VARCHAR(50) NOT NULL,
  `city` VARCHAR(80) NOT NULL,
  `description` TEXT NOT NULL,
  `image_path` VARCHAR(255) NOT NULL DEFAULT 'assets/images/default-car.svg',
  `image_rear` VARCHAR(255) NOT NULL DEFAULT 'assets/images/rear-sedan.svg',
  `image_interior` VARCHAR(255) NOT NULL DEFAULT 'assets/images/interior-luxury.svg',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cars_price` (`price`),
  KEY `idx_cars_year` (`year`),
  KEY `idx_cars_city` (`city`),
  CONSTRAINT `fk_cars_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cars_brand` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_cars_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `favorites` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `car_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_favorites_user_car` (`user_id`, `car_id`),
  CONSTRAINT `fk_favorites_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_favorites_car` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `car_id` INT UNSIGNED NOT NULL,
  `sender_id` INT UNSIGNED NOT NULL,
  `receiver_id` INT UNSIGNED NOT NULL,
  `body` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_messages_car` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_messages_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_messages_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `saved_searches` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `brand` VARCHAR(80) NOT NULL DEFAULT '',
  `model` VARCHAR(100) NOT NULL DEFAULT '',
  `max_price` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `city` VARCHAR(80) NOT NULL DEFAULT '',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_saved_searches_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `seller_id` INT UNSIGNED NOT NULL,
  `author_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `comment` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_reviews_seller` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_author` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `leads` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(40) NOT NULL,
  `brand_model` VARCHAR(150) NOT NULL DEFAULT 'Көлік таңдау',
  `year` VARCHAR(20) NOT NULL DEFAULT '—',
  `comment` TEXT NOT NULL,
  `car_id` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_leads_car` (`car_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `taken_plates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plate_code` VARCHAR(16) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_plate_code` (`plate_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `brands` (`name`, `country`, `logo_code`) VALUES
('Toyota', 'Жапония', 'TOY'),
('Hyundai', 'Оңтүстік Корея', 'HYU'),
('Kia', 'Оңтүстік Корея', 'KIA'),
('Lexus', 'Жапония', 'LEX'),
('BMW', 'Германия', 'BMW'),
('Mercedes-Benz', 'Германия', 'MBZ'),
('Chevrolet', 'АҚШ', 'CHV'),
('Chery', 'Қытай', 'CHR'),
('Volkswagen', 'Германия', 'VWG'),
('LiXiang', 'Қытай', 'LIX'),
('Nissan', 'Жапония', 'NIS'),
('Mazda', 'Жапония', 'MAZ'),
('Audi', 'Германия', 'AUD'),
('Geely', 'Қытай', 'GEE'),
('Haval', 'Қытай', 'HAV');

INSERT INTO `categories` (`name`) VALUES
('Седан'),
('Кроссовер'),
('Жол талғамайтын'),
('Хэтчбек'),
('Купе'),
('Электромобиль');

INSERT INTO `users` (`full_name`, `email`, `phone`, `password_hash`, `role`) VALUES
('Арман Сейітов', 'arman.seitov@automarket.local', '+7 701 412 88 19', '!LOCKED_SEED!', 'user'),
('Айгүл Нұрланова', 'aigul.nurlanova@automarket.local', '+7 777 509 34 22', '!LOCKED_SEED!', 'user'),
('Нұрсұлтан Қасымов', 'nursultan.kasymov@automarket.local', '+7 702 884 19 04', '!LOCKED_SEED!', 'user'),
('Динара Әлімова', 'dinara.alimova@automarket.local', '+7 705 631 77 51', '!LOCKED_SEED!', 'user'),
('Ерлан Төлегенов', 'erlan.tolegenov@automarket.local', '+7 747 219 60 88', '!LOCKED_SEED!', 'user');

INSERT INTO `taken_plates` (`plate_code`) VALUES
('777AAA02'), ('001AAA02'), ('007KZ01'), ('777VIP02'), ('555MMM02'),
('111AAA01'), ('888BBB02'), ('007VIP01'), ('777LUX02'), ('999ZZZ05'),
('010AAA02'), ('100AAA01'), ('333KZ02'), ('707KZ02'), ('001KZ01'),
('005AAA02'), ('222CCC02'), ('444DDD17'), ('077KZ02'), ('777KZN01'),
('123ABC02'), ('777ARM02');

-- 30 таңдаулы автокөлік (Алды / Арты / Салон суреттерімен)
INSERT INTO `cars`
(`user_id`, `brand_id`, `category_id`, `model`, `price`, `year`, `mileage`, `engine_volume`, `transmission`, `fuel_type`, `city`, `description`, `image_path`, `image_rear`, `image_interior`)
VALUES
(1, 6, 1, 'S 500 4MATIC', 54000000, 2023, 21000, '3.0 л', 'Автомат', 'Гибрид', 'Алматы', 'Executive артқы орындықтар пакеті, Burmester 3D дыбыс жүйесі, пневмоаспа және толық сервис тарихы.', 'assets/images/hero-car.jpg', 'assets/images/rear-sedan.svg', 'assets/images/interior-luxury.svg'),
(2, 5, 2, 'X5 xDrive40i M-Sport', 38700000, 2022, 43000, '3.0 л', 'Автомат', 'Бензин', 'Астана', 'M-Sport топтамасы, пневмоаспа, лазерлі фаралар, Harman/Kardon акустикасы, қорғаныш пленка.', 'assets/images/car_bmw_x5_1796981861920.jpg', 'assets/images/rear-suv.svg', 'assets/images/interior-luxury.svg'),
(3, 4, 3, 'LX 600 Luxury', 62500000, 2023, 14200, '3.5 л', 'Автомат', 'Бензин', 'Алматы', 'Шанағы толық бронепленкамен қапталған. Mark Levinson премиум аудиожүйесі, 4 аймақты климат.', 'assets/images/car_lexus_lx_1796981862831.jpg', 'assets/images/rear-suv.svg', 'assets/images/interior-luxury.svg'),
(4, 1, 1, 'Camry 75 Prestige', 16800000, 2022, 42000, '2.5 л', 'Автомат', 'Бензин', 'Алматы', 'Ресми дилерден алынған, толық техникалық тексеруден өткен. Қосымша қысқы дөңгелектер жиынтығы бар.', 'assets/images/car_toyota_camry_1796981863671.jpg', 'assets/images/rear-sedan.svg', 'assets/images/interior-luxury.svg'),
(5, 2, 2, 'Tucson Prime', 15400000, 2023, 28500, '2.0 л', 'Автомат', 'Бензин', 'Астана', 'Кепілдігі сақталған, толық жетекті (AWD). Панорамалық төбе, 360° камера, орындық желдету.', 'assets/images/car_hyundai_tucson_1796981862142.jpg', 'assets/images/rear-suv.svg', 'assets/images/interior-luxury.svg'),
(1, 3, 1, 'K5 GT-Line', 13900000, 2022, 51000, '2.5 л', 'Автомат', 'Бензин', 'Шымкент', 'Бірінші иесінен, уақытылы сервис. Былғары салон, цифрлық аспаптар тақтасы, панорама.', 'assets/images/car_kia_k5_1796981863747.jpg', 'assets/images/rear-sedan.svg', 'assets/images/interior-luxury.svg'),
(2, 10, 6, 'L7 Pro', 24800000, 2024, 8400, '1.5 л', 'Автомат', 'Гибрид', 'Алматы', 'Үй қуаттағышы жиынтықта, жүріс қоры 1100 км. Толық орысша интерфейс және идеал күйде.', 'assets/images/suv-cobalt.svg', 'assets/images/rear-suv.svg', 'assets/images/interior-luxury.svg'),
(3, 10, 6, 'L9 Max', 32400000, 2024, 6500, '1.5 л', 'Автомат', 'Гибрид', 'Алматы', '6 орындық флагман, артқы OLED экран, пневмоаспа және тоңазытқыш.', 'assets/images/suv-cobalt.svg', 'assets/images/rear-suv.svg', 'assets/images/interior-luxury.svg'),
(4, 5, 5, 'M4 Competition', 44500000, 2022, 16000, '3.0 л', 'Автомат', 'Бензин', 'Алматы', '510 а.к., карбон шатыр, M-Sport сарқылдау жүйесі, тректе қолданылмаған.', 'assets/images/default-car.svg', 'assets/images/rear-sedan.svg', 'assets/images/interior-luxury.svg'),
(5, 6, 2, 'GLE 450 4MATIC', 41500000, 2022, 34000, '3.0 л', 'Автомат', 'Гибрид', 'Астана', 'Пневмоаспа, MBUX мультимедиа, толық жүргізуші ассистенттер пакеті.', 'assets/images/suv-cobalt.svg', 'assets/images/rear-suv.svg', 'assets/images/interior-luxury.svg'),
(1, 6, 1, 'E 300 AMG Line', 27900000, 2021, 45000, '2.0 л', 'Автомат', 'Бензин', 'Алматы', 'AMG Line экстерьер, Burmester дыбыс жүйесі, 64 түсті жарықтандыру.', 'assets/images/hero-car.jpg', 'assets/images/rear-sedan.svg', 'assets/images/interior-luxury.svg'),
(2, 4, 2, 'RX 350 F-Sport', 31500000, 2022, 29000, '3.5 л', 'Автомат', 'Бензин', 'Алматы', 'F-Sport пакеті, қызыл былғары салон, Mark Levinson акустикасы.', 'assets/images/suv-cobalt.svg', 'assets/images/rear-suv.svg', 'assets/images/interior-luxury.svg'),
(3, 4, 1, 'ES 250 Executive', 21800000, 2021, 48000, '2.5 л', 'Автомат', 'Бензин', 'Астана', 'Тыныш жүріс, зауыттық бояу, ресми дилерден алынған.', 'assets/images/default-car.svg', 'assets/images/rear-sedan.svg', 'assets/images/interior-luxury.svg'),
(4, 1, 3, 'Land Cruiser 300', 58900000, 2023, 19500, '3.5 л', 'Автомат', 'Бензин', 'Атырау', 'Топ жиынтықталу, люк, салқындатылатын орындықтар, 360° камера.', 'assets/images/suv-cobalt.svg', 'assets/images/rear-suv.svg', 'assets/images/interior-luxury.svg'),
(5, 1, 2, 'RAV4 Prestige', 17600000, 2021, 54000, '2.5 л', 'Автомат', 'Бензин', 'Алматы', 'Толық жетекті, қала мен тау жолдарына өте қолайлы, таза тарих.', 'assets/images/suv-cobalt.svg', 'assets/images/rear-suv.svg', 'assets/images/interior-luxury.svg'),
(1, 1, 1, 'Camry 70 Luxe', 14200000, 2020, 76000, '2.5 л', 'Автомат', 'Бензин', 'Астана', 'Екінші иесінен, сервистік кітапшасы бар, зауыттық бояуда.', 'assets/images/car_toyota_camry_1796981863671.jpg', 'assets/images/rear-sedan.svg', 'assets/images/interior-luxury.svg'),
(2, 13, 2, 'Q7 55 TFSI', 34800000, 2021, 53000, '3.0 л', 'Автомат', 'Бензин', 'Астана', 'Quattro толық жетек, пневмоаспа, Bang & Olufsen дыбыс жүйесі.', 'assets/images/suv-cobalt.svg', 'assets/images/rear-suv.svg', 'assets/images/interior-luxury.svg'),
(3, 13, 1, 'A6 45 TFSI', 22900000, 2021, 46000, '2.0 л', 'Робот', 'Бензин', 'Алматы', 'Matrix LED фаралар, Virtual Cockpit, ресми дилерде қызмет көрсетілген.', 'assets/images/default-car.svg', 'assets/images/rear-sedan.svg', 'assets/images/interior-luxury.svg'),
(4, 2, 3, 'Palisade Calligraphy', 27400000, 2023, 24000, '3.5 л', 'Автомат', 'Бензин', 'Астана', 'Наппа былғары, капитандық орындықтар, панорамалық төбе.', 'assets/images/suv-cobalt.svg', 'assets/images/rear-suv.svg', 'assets/images/interior-luxury.svg'),
(5, 2, 2, 'Santa Fe Travel', 18900000, 2022, 39000, '2.5 л', 'Автомат', 'Бензин', 'Өскемен', '7 орындық, қысқы жылыту пакеті, толық жетек.', 'assets/images/car_hyundai_tucson_1796981862142.jpg', 'assets/images/rear-suv.svg', 'assets/images/interior-luxury.svg'),
(1, 3, 2, 'Sorento Prestige', 20900000, 2022, 43000, '2.5 л', 'Автомат', 'Бензин', 'Астана', 'Кең 7 орындық салон, Bose аудиожүйесі, ақылды круиз-бақылау.', 'assets/images/suv-cobalt.svg', 'assets/images/rear-suv.svg', 'assets/images/interior-luxury.svg'),
(2, 3, 2, 'Sportage Luxe', 14800000, 2022, 36000, '2.0 л', 'Автомат', 'Бензин', 'Алматы', 'Жаңа буын шанақ, цифрлық панель, дилерлік кепілдік.', 'assets/images/suv-cobalt.svg', 'assets/images/rear-suv.svg', 'assets/images/interior-luxury.svg'),
(3, 9, 2, 'Tiguan R-Line', 16200000, 2021, 57000, '2.0 л', 'Робот', 'Бензин', 'Алматы', '4Motion толық жетек, R-Line спорт рулі, матрицалық фаралар.', 'assets/images/suv-cobalt.svg', 'assets/images/rear-suv.svg', 'assets/images/interior-luxury.svg'),
(4, 14, 2, 'Monjaro Exclusive', 17800000, 2023, 14000, '2.0 л', 'Автомат', 'Бензин', 'Шымкент', 'Aisin 8 сатылы автомат, толық жетек, үш панорамалық дисплей.', 'assets/images/suv-cobalt.svg', 'assets/images/rear-suv.svg', 'assets/images/interior-luxury.svg'),
(5, 8, 2, 'Tiggo 8 Pro Max', 14600000, 2023, 16500, '2.0 л', 'Робот', 'Бензин', 'Астана', '7 орындық, толық жетек, Sony 12 динамик акустика.', 'assets/images/suv-cobalt.svg', 'assets/images/rear-suv.svg', 'assets/images/interior-luxury.svg'),
(1, 15, 2, 'Jolion Premium', 9600000, 2023, 21000, '1.5 л', 'Робот', 'Бензин', 'Павлодар', 'Проекциялық дисплей, бейімделетін круиз, кепілдік сақталған.', 'assets/images/suv-cobalt.svg', 'assets/images/rear-suv.svg', 'assets/images/interior-luxury.svg'),
(2, 12, 2, 'CX-5 Supreme', 13500000, 2021, 49000, '2.5 л', 'Автомат', 'Бензин', 'Қарағанды', 'Жапон жинақтауы, проекция, былғары салон, Bose.', 'assets/images/suv-cobalt.svg', 'assets/images/rear-suv.svg', 'assets/images/interior-luxury.svg'),
(3, 11, 2, 'X-Trail Platinum', 13600000, 2021, 61000, '2.5 л', 'Вариатор', 'Бензин', 'Атырау', 'Толық жетек, электрожүксалғыш, таза тарих.', 'assets/images/suv-cobalt.svg', 'assets/images/rear-suv.svg', 'assets/images/interior-luxury.svg'),
(4, 7, 1, 'Cobalt LTZ', 6450000, 2023, 22400, '1.5 л', 'Автомат', 'Бензин', 'Қарағанды', 'Қала ішінде өте үнемді әрі сенімді көлік. Бір қолдан.', 'assets/images/default-car.svg', 'assets/images/rear-sedan.svg', 'assets/images/interior-luxury.svg'),
(5, 2, 1, 'Accent Elegance', 4850000, 2016, 134000, '1.6 л', 'Автомат', 'Бензин', 'Тараз', 'Қалаға өте үнемді, отын шығыны 6.5 л. Барлық шығын материалдары ауыстырылған.', 'assets/images/default-car.svg', 'assets/images/rear-sedan.svg', 'assets/images/interior-luxury.svg');

INSERT INTO `reviews` (`seller_id`, `author_id`, `rating`, `comment`) VALUES
(1, 2, 5, 'Өте жауапты сатушы! Көлік сипаттамасына толық сәйкес келеді, құжаттары таза.'),
(1, 3, 5, 'Келіскен уақытта кездесіп, толық тексеруден өткізуге рұқсат берді. Ұсынамын.'),
(2, 1, 5, 'Барлығын ашық көрсетті, сервис тарихын ұсынды.'),
(3, 4, 4, 'Сатушы сыпайы, көлік жағдайы жақсы, шағын саудаласуға келісті.');
