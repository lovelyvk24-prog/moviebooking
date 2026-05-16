-- CinemaBook Database Schema
-- Run this file in phpMyAdmin to create the database

DROP DATABASE IF EXISTS cinemabook;
CREATE DATABASE cinemabook CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cinemabook;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user','admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE movies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    genre VARCHAR(80),
    language VARCHAR(50),
    duration_mins INT,
    poster_url VARCHAR(500),
    trailer_url VARCHAR(500),
    release_date DATE,
    rating DECIMAL(3,1) DEFAULT 0,
    status ENUM('now_showing','coming_soon','ended') DEFAULT 'now_showing'
);

CREATE TABLE theatres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    city VARCHAR(80) NOT NULL,
    address VARCHAR(255),
    total_screens INT DEFAULT 1
);

CREATE TABLE screens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    theatre_id INT NOT NULL,
    screen_name VARCHAR(50) NOT NULL,
    total_rows INT DEFAULT 8,
    total_cols INT DEFAULT 10,
    FOREIGN KEY (theatre_id) REFERENCES theatres(id) ON DELETE CASCADE
);

CREATE TABLE seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    screen_id INT NOT NULL,
    row_label CHAR(1) NOT NULL,
    col_number INT NOT NULL,
    seat_type ENUM('regular','premium','recliner') DEFAULT 'regular',
    FOREIGN KEY (screen_id) REFERENCES screens(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_seat (screen_id, row_label, col_number)
);

CREATE TABLE showtimes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    movie_id INT NOT NULL,
    screen_id INT NOT NULL,
    show_date DATE NOT NULL,
    show_time TIME NOT NULL,
    price_regular DECIMAL(8,2) NOT NULL DEFAULT 200,
    price_premium DECIMAL(8,2) NOT NULL DEFAULT 350,
    price_recliner DECIMAL(8,2) NOT NULL DEFAULT 500,
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE,
    FOREIGN KEY (screen_id) REFERENCES screens(id) ON DELETE CASCADE
);

CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    showtime_id INT NOT NULL,
    booking_ref VARCHAR(12) NOT NULL UNIQUE,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('confirmed','cancelled') DEFAULT 'confirmed',
    booked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (showtime_id) REFERENCES showtimes(id) ON DELETE CASCADE
);

CREATE TABLE booking_seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    seat_id INT NOT NULL,
    seat_type ENUM('regular','premium','recliner'),
    price_paid DECIMAL(8,2),
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (seat_id) REFERENCES seats(id) ON DELETE CASCADE
);

CREATE TABLE temp_holds (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    showtime_id INT NOT NULL,
    seat_id INT NOT NULL,
    expires_at DATETIME NOT NULL,
    UNIQUE KEY uniq_hold (showtime_id, seat_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (showtime_id) REFERENCES showtimes(id) ON DELETE CASCADE,
    FOREIGN KEY (seat_id) REFERENCES seats(id) ON DELETE CASCADE
);

CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    movie_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    approved TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE
);

-- ===================== SAMPLE DATA =====================

-- Default admin: admin@cinemabook.com / admin123
-- Default user: user@cinemabook.com / user123
INSERT INTO users (name, email, password_hash, role) VALUES
('Admin', 'admin@cinemabook.com', '$2y$10$wH8Qv1Q1QzN5o6m8kF8E9eY8z5yH2yqQk1fK0wV1xS9mF1xJ8z3rO', 'admin'),
('Demo User', 'user@cinemabook.com', '$2y$10$wH8Qv1Q1QzN5o6m8kF8E9eY8z5yH2yqQk1fK0wV1xS9mF1xJ8z3rO', 'user');
-- Note: hashes above are placeholders. The README explains how to (re)set passwords via included setup_passwords.php
-- OR just register a new account and promote it via SQL.

INSERT INTO movies (title, description, genre, language, duration_mins, poster_url, trailer_url, release_date, rating, status) VALUES
('Vikram', 'A fearless cop hunts down a syndicate operating in the shadows of Chennai. Inspired by the cult action thriller Vikram.', 'Action', 'Tamil', 152, 'https://image.tmdb.org/t/p/w500/q7M2sBA3T5L8eybFvZQOE3ab2vw.jpg', 'https://www.youtube.com/embed/OKBMCL-frPU', '2025-04-12', 4.7, 'now_showing'),
('Leo', 'A heartfelt romance set against the backdrop of Madurai''s jasmine fields, echoing the soulful tone of 96.', 'Romance', 'Tamil', 138, 'https://image.tmdb.org/t/p/w500/3qKY58NpFYUgGiTQE0wlV7javEQ.jpg', 'https://www.youtube.com/embed/sLUyMBOA9LU', '2025-03-22', 4.3, 'now_showing'),
('Chennai Express 2.0', 'A hilarious road trip from Chennai to Kanyakumari turns into chaos.', 'Comedy', 'Tamil', 126, 'https://image.tmdb.org/t/p/w500/5OUjk7OuTvLXxeMNkdYBNXrjN5j.jpg', 'https://www.youtube.com/embed/6vKucgAeF_Q', '2025-05-01', 4.1, 'now_showing'),
('Ponniyin Selvan: Echoes', 'A historical epic continuing the saga of the mighty Chola dynasty.', 'Historical', 'Tamil', 164, 'https://image.tmdb.org/t/p/w500/9JBEPLTPSm0c1tIxyhuq5oUiQAA.jpg', 'https://www.youtube.com/embed/lWNl0Bnvtjk', '2025-02-14', 4.6, 'now_showing'),
('Amaran', 'A mystical thriller where an ancient Tamil legend awakens in modern Coimbatore.', 'Thriller', 'Tamil', 132, 'https://image.tmdb.org/t/p/w500/3oCMjXdyiKjyyAsVhSPTV2YBSWB.jpg', 'https://www.youtube.com/embed/TV4ZKK0Lt-A', '2025-06-20', 4.2, 'coming_soon');

INSERT INTO theatres (name, city, address, total_screens) VALUES
('PVR Grand Cinemas', 'Mumbai', 'Phoenix Mall, Lower Parel', 2),
('INOX Megaplex', 'Bangalore', 'Forum Mall, Koramangala', 2);

INSERT INTO screens (theatre_id, screen_name, total_rows, total_cols) VALUES
(1, 'Audi 1', 6, 10),
(1, 'Audi 2 IMAX', 6, 10),
(2, 'Screen A', 6, 10),
(2, 'Screen B Recliner', 6, 8);

-- Generate seats for each screen (rows A-F)
-- Screen 1
INSERT INTO seats (screen_id, row_label, col_number, seat_type) VALUES
(1,'A',1,'regular'),(1,'A',2,'regular'),(1,'A',3,'regular'),(1,'A',4,'regular'),(1,'A',5,'regular'),(1,'A',6,'regular'),(1,'A',7,'regular'),(1,'A',8,'regular'),(1,'A',9,'regular'),(1,'A',10,'regular'),
(1,'B',1,'regular'),(1,'B',2,'regular'),(1,'B',3,'regular'),(1,'B',4,'regular'),(1,'B',5,'regular'),(1,'B',6,'regular'),(1,'B',7,'regular'),(1,'B',8,'regular'),(1,'B',9,'regular'),(1,'B',10,'regular'),
(1,'C',1,'regular'),(1,'C',2,'regular'),(1,'C',3,'regular'),(1,'C',4,'regular'),(1,'C',5,'regular'),(1,'C',6,'regular'),(1,'C',7,'regular'),(1,'C',8,'regular'),(1,'C',9,'regular'),(1,'C',10,'regular'),
(1,'D',1,'premium'),(1,'D',2,'premium'),(1,'D',3,'premium'),(1,'D',4,'premium'),(1,'D',5,'premium'),(1,'D',6,'premium'),(1,'D',7,'premium'),(1,'D',8,'premium'),(1,'D',9,'premium'),(1,'D',10,'premium'),
(1,'E',1,'premium'),(1,'E',2,'premium'),(1,'E',3,'premium'),(1,'E',4,'premium'),(1,'E',5,'premium'),(1,'E',6,'premium'),(1,'E',7,'premium'),(1,'E',8,'premium'),(1,'E',9,'premium'),(1,'E',10,'premium'),
(1,'F',1,'recliner'),(1,'F',2,'recliner'),(1,'F',3,'recliner'),(1,'F',4,'recliner'),(1,'F',5,'recliner'),(1,'F',6,'recliner'),(1,'F',7,'recliner'),(1,'F',8,'recliner'),(1,'F',9,'recliner'),(1,'F',10,'recliner');

-- Screens 2,3,4 use a stored procedure-like batch; for simplicity just duplicate via insert-select
INSERT INTO seats (screen_id, row_label, col_number, seat_type)
SELECT 2, row_label, col_number, seat_type FROM seats WHERE screen_id = 1;
INSERT INTO seats (screen_id, row_label, col_number, seat_type)
SELECT 3, row_label, col_number, seat_type FROM seats WHERE screen_id = 1;

-- Screen 4: 6 rows x 8 cols, more recliners
INSERT INTO seats (screen_id, row_label, col_number, seat_type) VALUES
(4,'A',1,'regular'),(4,'A',2,'regular'),(4,'A',3,'regular'),(4,'A',4,'regular'),(4,'A',5,'regular'),(4,'A',6,'regular'),(4,'A',7,'regular'),(4,'A',8,'regular'),
(4,'B',1,'regular'),(4,'B',2,'regular'),(4,'B',3,'regular'),(4,'B',4,'regular'),(4,'B',5,'regular'),(4,'B',6,'regular'),(4,'B',7,'regular'),(4,'B',8,'regular'),
(4,'C',1,'premium'),(4,'C',2,'premium'),(4,'C',3,'premium'),(4,'C',4,'premium'),(4,'C',5,'premium'),(4,'C',6,'premium'),(4,'C',7,'premium'),(4,'C',8,'premium'),
(4,'D',1,'premium'),(4,'D',2,'premium'),(4,'D',3,'premium'),(4,'D',4,'premium'),(4,'D',5,'premium'),(4,'D',6,'premium'),(4,'D',7,'premium'),(4,'D',8,'premium'),
(4,'E',1,'recliner'),(4,'E',2,'recliner'),(4,'E',3,'recliner'),(4,'E',4,'recliner'),(4,'E',5,'recliner'),(4,'E',6,'recliner'),(4,'E',7,'recliner'),(4,'E',8,'recliner'),
(4,'F',1,'recliner'),(4,'F',2,'recliner'),(4,'F',3,'recliner'),(4,'F',4,'recliner'),(4,'F',5,'recliner'),(4,'F',6,'recliner'),(4,'F',7,'recliner'),(4,'F',8,'recliner');

-- Showtimes (10) - using future-ish dates
INSERT INTO showtimes (movie_id, screen_id, show_date, show_time, price_regular, price_premium, price_recliner) VALUES
(1, 1, CURDATE(), '10:00:00', 200, 350, 500),
(1, 2, CURDATE(), '14:30:00', 250, 400, 550),
(2, 1, CURDATE(), '18:00:00', 200, 350, 500),
(2, 3, CURDATE() + INTERVAL 1 DAY, '11:00:00', 220, 360, 520),
(3, 2, CURDATE() + INTERVAL 1 DAY, '15:30:00', 200, 350, 500),
(3, 4, CURDATE() + INTERVAL 1 DAY, '20:00:00', 250, 400, 600),
(4, 3, CURDATE() + INTERVAL 2 DAY, '12:00:00', 200, 350, 500),
(4, 1, CURDATE() + INTERVAL 2 DAY, '19:00:00', 250, 400, 550),
(1, 4, CURDATE() + INTERVAL 3 DAY, '17:00:00', 220, 380, 580),
(2, 2, CURDATE() + INTERVAL 3 DAY, '21:30:00', 250, 400, 550);

INSERT INTO reviews (user_id, movie_id, rating, comment) VALUES
(2, 1, 5, 'Visually stunning and emotionally powerful.'),
(2, 2, 4, 'Gripping and atmospheric, loved the cinematography.'),
(2, 4, 5, 'Best courtroom drama in years!');
