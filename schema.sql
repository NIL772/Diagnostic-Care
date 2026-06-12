CREATE DATABASE diagnostic_care;
USE diagnostic_care;

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    address VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('patient', 'lab', 'admin') NOT NULL DEFAULT 'patient',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE labs (
    lab_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    lab_name VARCHAR(150) NOT NULL,
    contact_phone VARCHAR(20) NOT NULL,
    email VARCHAR(120) NOT NULL,
    address VARCHAR(255) NOT NULL,
    service_area VARCHAR(150) NOT NULL,
    home_sample_collection TINYINT(1) NOT NULL DEFAULT 0,
    rating DECIMAL(2,1) NOT NULL DEFAULT 0.0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE SET NULL
);

CREATE TABLE test_categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE tests (
    test_id INT AUTO_INCREMENT PRIMARY KEY,
    test_name VARCHAR(150) NOT NULL,
    category_id INT NOT NULL,
    description TEXT,
    FOREIGN KEY (category_id) REFERENCES test_categories(category_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE lab_tests (
    lab_test_id INT AUTO_INCREMENT PRIMARY KEY,
    lab_id INT NOT NULL,
    test_id INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    availability_status ENUM('Available', 'Limited', 'Unavailable') NOT NULL DEFAULT 'Available',
    FOREIGN KEY (lab_id) REFERENCES labs(lab_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (test_id) REFERENCES tests(test_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    UNIQUE KEY unique_lab_test (lab_id, test_id)
);

CREATE TABLE sample_collectors (
    collector_id INT AUTO_INCREMENT PRIMARY KEY,
    lab_id INT NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(120),
    status ENUM('Active', 'Inactive', 'On Leave') NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lab_id) REFERENCES labs(lab_id)
        ON UPDATE CASCADE ON DELETE CASCADE
);

CREATE TABLE test_discounts (
    discount_id INT AUTO_INCREMENT PRIMARY KEY,
    lab_test_id INT NOT NULL,
    discount_percentage DECIMAL(5,2) NOT NULL,
    discount_amount DECIMAL(10,2),
    start_date DATE,
    end_date DATE,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lab_test_id) REFERENCES lab_tests(lab_test_id)
        ON UPDATE CASCADE ON DELETE CASCADE
);

INSERT INTO test_categories (category_name) VALUES
('Blood Test'),
('Imaging'),
('Pathology');

INSERT INTO tests (test_name, category_id, description) VALUES
('Blood Test', 1, 'General blood screening and health assessment.'),
('CBC', 1, 'Complete blood count for general health screening.'),
('Fasting Blood Sugar', 1, 'Checks blood glucose after fasting.'),
('X-Ray Chest', 2, 'Radiology imaging of the chest.'),
('Urine Routine', 3, 'Basic urine analysis for infection and kidney screening.');

INSERT INTO labs (lab_name, contact_phone, email, address, service_area, home_sample_collection, rating) VALUES
('City Care Diagnostics', '01710000001', 'citycare@example.com', '12 Green Road, Dhaka', 'Dhaka North', 1, 4.7),
('Prime Lab Services', '01710000002', 'prime@example.com', '45 Mirpur Road, Dhaka', 'Dhaka South', 1, 4.4),
('Metro Health Lab', '01710000003', 'metro@example.com', '88 Dhanmondi, Dhaka', 'Dhaka North', 0, 4.2),
('CarePoint Diagnostics', '01710000004', 'carepoint@example.com', '19 Banani, Dhaka', 'Dhaka East', 1, 4.8);

INSERT INTO lab_tests (lab_id, test_id, price, availability_status) VALUES
(1, 1, 450.00, 'Available'),
(1, 2, 550.00, 'Available'),
(1, 3, 320.00, 'Available'),
(1, 5, 250.00, 'Limited'),
(2, 1, 400.00, 'Available'),
(2, 2, 500.00, 'Available'),
(2, 4, 950.00, 'Available'),
(3, 1, 480.00, 'Limited'),
(3, 2, 580.00, 'Limited'),
(3, 3, 300.00, 'Available'),
(3, 5, 230.00, 'Available'),
(4, 1, 420.00, 'Available'),
(4, 2, 520.00, 'Available'),
(4, 3, 310.00, 'Available'),
(4, 4, 900.00, 'Limited');

CREATE TABLE bookings (
    booking_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    lab_id INT NOT NULL,
    collector_id INT,
    patient_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address VARCHAR(255) NOT NULL,
    preferred_date DATE NOT NULL,
    time_slot VARCHAR(30) NOT NULL,
    notes TEXT,
    status ENUM('Pending', 'Assigned', 'Collected', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (lab_id) REFERENCES labs(lab_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (collector_id) REFERENCES sample_collectors(collector_id)
        ON UPDATE CASCADE ON DELETE SET NULL
);

CREATE TABLE booking_tests (
    booking_test_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    test_id INT NOT NULL,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (test_id) REFERENCES tests(test_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    UNIQUE KEY unique_booking_test (booking_id, test_id)
);

CREATE TABLE payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    user_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('Cash on Collection', 'Mobile Banking', 'Card') NOT NULL,
    payment_status ENUM('Pending', 'Paid', 'Failed') NOT NULL DEFAULT 'Pending',
    transaction_reference VARCHAR(120),
    paid_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE
);

CREATE TABLE lab_reviews (
    review_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    user_id INT NOT NULL,
    lab_id INT NOT NULL,
    rating TINYINT NOT NULL,
    feedback TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (lab_id) REFERENCES labs(lab_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    UNIQUE KEY unique_review_per_booking (booking_id),
    CHECK (rating BETWEEN 1 AND 5)
);
