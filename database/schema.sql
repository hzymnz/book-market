SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS PurchaseRequests;
DROP TABLE IF EXISTS Books;
DROP TABLE IF EXISTS Categories;
DROP TABLE IF EXISTS Users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE Users (
    user_id       INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('Student','Admin') NOT NULL DEFAULT 'Student',
    status        ENUM('Active','Suspended') NOT NULL DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Books (
    book_id        INT AUTO_INCREMENT PRIMARY KEY,
    seller_id      INT NOT NULL,
    category_id    INT NOT NULL,
    title          VARCHAR(150) NOT NULL,
    price          DECIMAL(6,2) NOT NULL,
    book_condition ENUM('New','Good','Acceptable') NOT NULL,
    status         ENUM('Available','Reserved','Sold','Removed') NOT NULL DEFAULT 'Available',
    CONSTRAINT chk_price CHECK (price >= 0),
    CONSTRAINT fk_books_seller   FOREIGN KEY (seller_id)   REFERENCES Users(user_id),
    CONSTRAINT fk_books_category FOREIGN KEY (category_id) REFERENCES Categories(category_id),
    INDEX idx_books_title (title),
    INDEX idx_books_category (category_id),
    INDEX idx_books_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE PurchaseRequests (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    buyer_id   INT NOT NULL,
    book_id    INT NOT NULL,
    status     ENUM('Pending','Accepted','Rejected','Cancelled') NOT NULL DEFAULT 'Pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_req_buyer FOREIGN KEY (buyer_id) REFERENCES Users(user_id),
    CONSTRAINT fk_req_book  FOREIGN KEY (book_id)  REFERENCES Books(book_id),
    INDEX idx_req_book_status (book_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
