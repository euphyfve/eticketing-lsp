CREATE DATABASE IF NOT EXISTS eticketing_pesawat;
USE eticketing_pesawat;

SET NAMES utf8mb4;
SET time_zone = '+00:00';

DROP VIEW IF EXISTS v_admin_pending_transactions;

DROP PROCEDURE IF EXISTS sp_login;
DROP PROCEDURE IF EXISTS sp_logout;
DROP PROCEDURE IF EXISTS sp_register_customer;
DROP PROCEDURE IF EXISTS sp_admin_add_ticket;
DROP PROCEDURE IF EXISTS sp_customer_create_order;
DROP PROCEDURE IF EXISTS sp_customer_create_transaction;
DROP PROCEDURE IF EXISTS sp_admin_confirm_transaction;
DROP PROCEDURE IF EXISTS sp_customer_get_orders;
DROP PROCEDURE IF EXISTS sp_customer_get_transactions;
DROP PROCEDURE IF EXISTS sp_admin_get_pending_transactions;

DROP TABLE IF EXISTS transaction_confirmations;
DROP TABLE IF EXISTS transactions;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS tickets;
DROP TABLE IF EXISTS user_sessions;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;

CREATE TABLE roles (
    role_id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(30) NOT NULL UNIQUE
);

INSERT INTO roles (role_name)
VALUES ('ADMIN'), ('CUSTOMER');

CREATE TABLE users (
    user_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id TINYINT UNSIGNED NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(25),
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_role
        FOREIGN KEY (role_id) REFERENCES roles(role_id)
);

CREATE TABLE user_sessions (
    session_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    login_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    logout_time DATETIME NULL,
    session_token VARCHAR(128) NOT NULL UNIQUE,
    session_status ENUM('LOGIN', 'LOGOUT') NOT NULL DEFAULT 'LOGIN',
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    CONSTRAINT fk_sessions_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
);

CREATE TABLE tickets (
    ticket_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    flight_code VARCHAR(20) NOT NULL,
    airline_name VARCHAR(100) NOT NULL,
    origin_city VARCHAR(100) NOT NULL,
    destination_city VARCHAR(100) NOT NULL,
    departure_time DATETIME NOT NULL,
    arrival_time DATETIME NOT NULL,
    seat_class ENUM('ECONOMY', 'BUSINESS', 'FIRST') NOT NULL,
    price DECIMAL(14,2) NOT NULL,
    quota INT UNSIGNED NOT NULL,
    status_ticket ENUM('AVAILABLE', 'CLOSED', 'CANCELLED') NOT NULL DEFAULT 'AVAILABLE',
    created_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_tickets_admin
        FOREIGN KEY (created_by) REFERENCES users(user_id),
    CONSTRAINT chk_ticket_time
        CHECK (arrival_time > departure_time),
    CONSTRAINT chk_ticket_quota
        CHECK (quota >= 0),
    CONSTRAINT chk_ticket_price
        CHECK (price >= 0)
);

CREATE TABLE orders (
    order_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(30) NOT NULL UNIQUE,
    customer_id BIGINT UNSIGNED NOT NULL,
    ticket_id BIGINT UNSIGNED NOT NULL,
    qty INT UNSIGNED NOT NULL DEFAULT 1,
    total_price DECIMAL(14,2) NOT NULL,
    order_status ENUM('DRAFT', 'ORDERED', 'PAYMENT_SUBMITTED', 'CONFIRMED', 'REJECTED', 'CANCELLED') NOT NULL DEFAULT 'ORDERED',
    ordered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_customer
        FOREIGN KEY (customer_id) REFERENCES users(user_id),
    CONSTRAINT fk_orders_ticket
        FOREIGN KEY (ticket_id) REFERENCES tickets(ticket_id),
    CONSTRAINT chk_order_qty
        CHECK (qty > 0),
    CONSTRAINT chk_order_total
        CHECK (total_price >= 0)
);

CREATE TABLE transactions (
    transaction_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transaction_code VARCHAR(30) NOT NULL UNIQUE,
    order_id BIGINT UNSIGNED NOT NULL,
    customer_id BIGINT UNSIGNED NOT NULL,
    payment_method ENUM('TRANSFER', 'EWALLET', 'CREDIT_CARD', 'VIRTUAL_ACCOUNT') NOT NULL,
    amount DECIMAL(14,2) NOT NULL,
    payment_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    payment_status ENUM('PENDING', 'REJECTED', 'CONFIRMED') NOT NULL DEFAULT 'PENDING',
    payment_proof VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_transactions_order
        FOREIGN KEY (order_id) REFERENCES orders(order_id),
    CONSTRAINT fk_transactions_customer
        FOREIGN KEY (customer_id) REFERENCES users(user_id),
    CONSTRAINT chk_transaction_amount
        CHECK (amount >= 0)
);

CREATE TABLE transaction_confirmations (
    confirmation_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transaction_id BIGINT UNSIGNED NOT NULL,
    admin_id BIGINT UNSIGNED NOT NULL,
    confirmation_status ENUM('CONFIRMED', 'REJECTED') NOT NULL,
    confirmation_note VARCHAR(255) NULL,
    confirmation_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_confirm_transaction
        FOREIGN KEY (transaction_id) REFERENCES transactions(transaction_id),
    CONSTRAINT fk_confirm_admin
        FOREIGN KEY (admin_id) REFERENCES users(user_id)
);

CREATE INDEX idx_users_role ON users(role_id);
CREATE INDEX idx_sessions_user ON user_sessions(user_id, session_status);
CREATE INDEX idx_tickets_route ON tickets(origin_city, destination_city, departure_time);
CREATE INDEX idx_orders_customer ON orders(customer_id, order_status);
CREATE INDEX idx_transactions_order ON transactions(order_id, payment_status);
CREATE INDEX idx_confirmations_transaction ON transaction_confirmations(transaction_id);

INSERT INTO users (role_id, full_name, email, password_hash, phone)
SELECT role_id, 'System Admin', 'admin@eticket.local', SHA2('Admin#123', 256), '080000000001'
FROM roles
WHERE role_name = 'ADMIN';

-- Demo hash uses SHA2 for portability in pure SQL.
-- In production, hash password in the application layer using Argon2 or bcrypt.
INSERT INTO users (role_id, full_name, email, password_hash, phone)
SELECT role_id, 'Customer Demo', 'customer@eticket.local', SHA2('Customer#123', 256), '080000000002'
FROM roles
WHERE role_name = 'CUSTOMER';

DELIMITER $$

CREATE PROCEDURE sp_login (
    IN p_email VARCHAR(120),
    IN p_password_hash VARCHAR(255),
    IN p_session_token VARCHAR(128),
    IN p_ip_address VARCHAR(45),
    IN p_user_agent VARCHAR(255)
)
BEGIN
    DECLARE v_user_id BIGINT UNSIGNED;
    DECLARE v_is_active BOOLEAN;

    SELECT user_id, is_active
      INTO v_user_id, v_is_active
      FROM users
     WHERE email = p_email
       AND password_hash = p_password_hash
     LIMIT 1;

    IF v_user_id IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Login gagal: email atau password salah';
    END IF;

    IF v_is_active = FALSE THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Login gagal: user tidak aktif';
    END IF;

    INSERT INTO user_sessions (
        user_id,
        session_token,
        session_status,
        ip_address,
        user_agent
    )
    VALUES (
        v_user_id,
        p_session_token,
        'LOGIN',
        p_ip_address,
        p_user_agent
    );

    SELECT u.user_id, u.full_name, u.email, r.role_name, p_session_token AS session_token
    FROM users u
    JOIN roles r ON r.role_id = u.role_id
    WHERE u.user_id = v_user_id;
END $$

CREATE PROCEDURE sp_logout (
    IN p_session_token VARCHAR(128)
)
BEGIN
    UPDATE user_sessions
       SET logout_time = CURRENT_TIMESTAMP,
           session_status = 'LOGOUT'
     WHERE session_token = p_session_token
       AND session_status = 'LOGIN';

    IF ROW_COUNT() = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Logout gagal: sesi tidak ditemukan atau sudah logout';
    END IF;
END $$

CREATE PROCEDURE sp_register_customer (
    IN p_full_name VARCHAR(100),
    IN p_email VARCHAR(120),
    IN p_password_hash VARCHAR(255),
    IN p_phone VARCHAR(25)
)
BEGIN
    DECLARE v_role_id TINYINT UNSIGNED;

    IF TRIM(p_full_name) = '' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Nama lengkap wajib diisi';
    END IF;

    IF TRIM(p_email) = '' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Email wajib diisi';
    END IF;

    SELECT role_id
      INTO v_role_id
      FROM roles
     WHERE role_name = 'CUSTOMER'
     LIMIT 1;

    IF v_role_id IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Registrasi gagal: role customer tidak ditemukan';
    END IF;

    IF EXISTS (
        SELECT 1
          FROM users
         WHERE email = LOWER(TRIM(p_email))
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Registrasi gagal: email sudah terdaftar';
    END IF;

    INSERT INTO users (
        role_id,
        full_name,
        email,
        password_hash,
        phone,
        is_active
    )
    VALUES (
        v_role_id,
        TRIM(p_full_name),
        LOWER(TRIM(p_email)),
        p_password_hash,
        NULLIF(TRIM(p_phone), ''),
        TRUE
    );

    SELECT
        user_id,
        full_name,
        email,
        phone,
        created_at
    FROM users
    WHERE user_id = LAST_INSERT_ID();
END $$

CREATE PROCEDURE sp_admin_add_ticket (
    IN p_admin_id BIGINT UNSIGNED,
    IN p_flight_code VARCHAR(20),
    IN p_airline_name VARCHAR(100),
    IN p_origin_city VARCHAR(100),
    IN p_destination_city VARCHAR(100),
    IN p_departure_time DATETIME,
    IN p_arrival_time DATETIME,
    IN p_seat_class VARCHAR(20),
    IN p_price DECIMAL(14,2),
    IN p_quota INT UNSIGNED
)
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM users u
        JOIN roles r ON r.role_id = u.role_id
        WHERE u.user_id = p_admin_id
          AND r.role_name = 'ADMIN'
          AND u.is_active = TRUE
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Akses ditolak: hanya admin yang boleh entri data tiket';
    END IF;

    IF p_seat_class NOT IN ('ECONOMY', 'BUSINESS', 'FIRST') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Seat class tidak valid';
    END IF;

    INSERT INTO tickets (
        flight_code,
        airline_name,
        origin_city,
        destination_city,
        departure_time,
        arrival_time,
        seat_class,
        price,
        quota,
        created_by
    )
    VALUES (
        p_flight_code,
        p_airline_name,
        p_origin_city,
        p_destination_city,
        p_departure_time,
        p_arrival_time,
        p_seat_class,
        p_price,
        p_quota,
        p_admin_id
    );
END $$

CREATE PROCEDURE sp_customer_create_order (
    IN p_customer_id BIGINT UNSIGNED,
    IN p_ticket_id BIGINT UNSIGNED,
    IN p_qty INT UNSIGNED
)
BEGIN
    DECLARE v_price DECIMAL(14,2);
    DECLARE v_quota INT UNSIGNED;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF NOT EXISTS (
        SELECT 1
        FROM users u
        JOIN roles r ON r.role_id = u.role_id
        WHERE u.user_id = p_customer_id
          AND r.role_name = 'CUSTOMER'
          AND u.is_active = TRUE
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Akses ditolak: hanya customer yang boleh entri order';
    END IF;

    START TRANSACTION;

    SELECT price, quota
      INTO v_price, v_quota
      FROM tickets
     WHERE ticket_id = p_ticket_id
       AND status_ticket = 'AVAILABLE'
     FOR UPDATE;

    IF v_price IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Order gagal: tiket tidak tersedia';
    END IF;

    IF v_quota < p_qty THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Order gagal: kuota tiket tidak cukup';
    END IF;

    INSERT INTO orders (
        order_code,
        customer_id,
        ticket_id,
        qty,
        total_price,
        order_status
    )
    VALUES (
        CONCAT('ORD-', DATE_FORMAT(NOW(), '%Y%m%d%H%i%s'), '-', p_customer_id),
        p_customer_id,
        p_ticket_id,
        p_qty,
        v_price * p_qty,
        'ORDERED'
    );

    UPDATE tickets
       SET quota = quota - p_qty,
           status_ticket = CASE
                WHEN status_ticket = 'AVAILABLE' AND v_quota = p_qty THEN 'CLOSED'
                ELSE status_ticket
           END
     WHERE ticket_id = p_ticket_id;

    COMMIT;

    SELECT *
      FROM orders
     WHERE order_id = LAST_INSERT_ID();
END $$

CREATE PROCEDURE sp_customer_create_transaction (
    IN p_customer_id BIGINT UNSIGNED,
    IN p_order_id BIGINT UNSIGNED,
    IN p_payment_method VARCHAR(20),
    IN p_payment_proof VARCHAR(255)
)
BEGIN
    DECLARE v_total_price DECIMAL(14,2);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF NOT EXISTS (
        SELECT 1
        FROM users u
        JOIN roles r ON r.role_id = u.role_id
        WHERE u.user_id = p_customer_id
          AND r.role_name = 'CUSTOMER'
          AND u.is_active = TRUE
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Akses ditolak: hanya customer yang boleh entri transaksi';
    END IF;

    IF p_payment_method NOT IN ('TRANSFER', 'EWALLET', 'CREDIT_CARD', 'VIRTUAL_ACCOUNT') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Metode pembayaran tidak valid';
    END IF;

    START TRANSACTION;

    SELECT total_price
      INTO v_total_price
      FROM orders
     WHERE order_id = p_order_id
       AND customer_id = p_customer_id
       AND order_status = 'ORDERED'
     FOR UPDATE;

    IF v_total_price IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Transaksi gagal: order tidak ditemukan atau belum siap dibayar';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM transactions
        WHERE order_id = p_order_id
          AND payment_status = 'PENDING'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Transaksi gagal: order ini masih menunggu konfirmasi admin';
    END IF;

    INSERT INTO transactions (
        transaction_code,
        order_id,
        customer_id,
        payment_method,
        amount,
        payment_status,
        payment_proof
    )
    VALUES (
        CONCAT('TRX-', DATE_FORMAT(NOW(), '%Y%m%d%H%i%s'), '-', p_customer_id),
        p_order_id,
        p_customer_id,
        p_payment_method,
        v_total_price,
        'PENDING',
        p_payment_proof
    );

    UPDATE orders
       SET order_status = 'PAYMENT_SUBMITTED'
     WHERE order_id = p_order_id;

    COMMIT;

    SELECT *
      FROM transactions
     WHERE transaction_id = LAST_INSERT_ID();
END $$

CREATE PROCEDURE sp_admin_confirm_transaction (
    IN p_admin_id BIGINT UNSIGNED,
    IN p_transaction_id BIGINT UNSIGNED,
    IN p_confirmation_status VARCHAR(20),
    IN p_confirmation_note VARCHAR(255)
)
BEGIN
    DECLARE v_order_id BIGINT UNSIGNED;
    DECLARE v_ticket_id BIGINT UNSIGNED;
    DECLARE v_order_qty INT UNSIGNED;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF NOT EXISTS (
        SELECT 1
        FROM users u
        JOIN roles r ON r.role_id = u.role_id
        WHERE u.user_id = p_admin_id
          AND r.role_name = 'ADMIN'
          AND u.is_active = TRUE
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Akses ditolak: hanya admin yang boleh konfirmasi transaksi';
    END IF;

    IF p_confirmation_status NOT IN ('CONFIRMED', 'REJECTED') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Status konfirmasi tidak valid';
    END IF;

    START TRANSACTION;

    SELECT order_id
      INTO v_order_id
      FROM transactions
     WHERE transaction_id = p_transaction_id
       AND payment_status = 'PENDING'
     FOR UPDATE;

    IF v_order_id IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Konfirmasi gagal: transaksi tidak ditemukan atau sudah diproses';
    END IF;

    SELECT ticket_id, qty
      INTO v_ticket_id, v_order_qty
      FROM orders
     WHERE order_id = v_order_id
     FOR UPDATE;

    INSERT INTO transaction_confirmations (
        transaction_id,
        admin_id,
        confirmation_status,
        confirmation_note
    )
    VALUES (
        p_transaction_id,
        p_admin_id,
        p_confirmation_status,
        p_confirmation_note
    );

    UPDATE transactions
       SET payment_status = p_confirmation_status
     WHERE transaction_id = p_transaction_id;

    UPDATE orders
       SET order_status = CASE
            WHEN p_confirmation_status = 'CONFIRMED' THEN 'CONFIRMED'
            ELSE 'REJECTED'
       END
     WHERE order_id = v_order_id;

    IF p_confirmation_status = 'REJECTED' THEN
        UPDATE tickets
           SET quota = quota + v_order_qty,
               status_ticket = CASE
                    WHEN status_ticket = 'CLOSED' AND quota + v_order_qty > 0 THEN 'AVAILABLE'
                    ELSE status_ticket
               END
         WHERE ticket_id = v_ticket_id;
    END IF;

    COMMIT;
END $$

CREATE PROCEDURE sp_customer_get_orders (
    IN p_customer_id BIGINT UNSIGNED
)
BEGIN
    SELECT
        o.order_id,
        o.order_code,
        o.customer_id,
        u.full_name AS customer_name,
        t.ticket_id,
        t.flight_code,
        t.airline_name,
        t.origin_city,
        t.destination_city,
        o.qty,
        o.total_price,
        CASE
            WHEN latest_transaction.payment_status = 'REJECTED' THEN 'REJECTED'
            WHEN latest_transaction.payment_status = 'CONFIRMED' THEN 'CONFIRMED'
            WHEN latest_transaction.payment_status = 'PENDING' THEN 'PENDING'
            ELSE o.order_status
        END AS order_status,
        o.ordered_at
    FROM orders o
    JOIN users u ON u.user_id = o.customer_id
    JOIN tickets t ON t.ticket_id = o.ticket_id
    LEFT JOIN (
        SELECT tr.order_id, tr.payment_status
        FROM transactions tr
        JOIN (
            SELECT order_id, MAX(transaction_id) AS latest_transaction_id
            FROM transactions
            GROUP BY order_id
        ) latest ON latest.latest_transaction_id = tr.transaction_id
    ) latest_transaction ON latest_transaction.order_id = o.order_id
    WHERE o.customer_id = p_customer_id
    ORDER BY o.order_id DESC;
END $$

CREATE PROCEDURE sp_customer_get_transactions (
    IN p_customer_id BIGINT UNSIGNED
)
BEGIN
    SELECT
        tr.transaction_id,
        tr.transaction_code,
        tr.customer_id,
        u.full_name AS customer_name,
        tr.order_id,
        tr.payment_method,
        tr.amount,
        tr.payment_date,
        tr.payment_status,
        tr.payment_proof
    FROM transactions tr
    JOIN users u ON u.user_id = tr.customer_id
    WHERE tr.customer_id = p_customer_id
    ORDER BY tr.transaction_id DESC;
END $$

CREATE PROCEDURE sp_admin_get_pending_transactions ()
BEGIN
    SELECT
        tr.transaction_id,
        tr.transaction_code,
        tr.customer_id,
        u.full_name AS customer_name,
        tr.order_id,
        o.order_code,
        o.order_status,
        t.flight_code,
        t.origin_city,
        t.destination_city,
        tr.payment_method,
        tr.amount,
        tr.payment_date,
        tr.payment_status,
        tr.payment_proof
    FROM transactions tr
    JOIN users u ON u.user_id = tr.customer_id
    JOIN orders o ON o.order_id = tr.order_id
    JOIN tickets t ON t.ticket_id = o.ticket_id
    WHERE tr.payment_status = 'PENDING'
    ORDER BY tr.transaction_id DESC;
END $$

DELIMITER ;

CREATE OR REPLACE VIEW v_admin_pending_transactions AS
SELECT
    tr.transaction_id,
    tr.transaction_code,
    tr.customer_id,
    u.full_name AS customer_name,
    tr.order_id,
    o.order_code,
    o.order_status,
    t.flight_code,
    t.origin_city,
    t.destination_city,
    tr.payment_method,
    tr.amount,
    tr.payment_date,
    tr.payment_status,
    tr.payment_proof
FROM transactions tr
JOIN users u ON u.user_id = tr.customer_id
JOIN orders o ON o.order_id = tr.order_id
JOIN tickets t ON t.ticket_id = o.ticket_id
WHERE tr.payment_status = 'PENDING';

CREATE ROLE IF NOT EXISTS 'role_admin_eticket', 'role_customer_eticket';

-- Admin privileges
GRANT SELECT, INSERT, UPDATE, DELETE ON eticketing_pesawat.tickets TO 'role_admin_eticket';
GRANT SELECT ON eticketing_pesawat.orders TO 'role_admin_eticket';
GRANT SELECT ON eticketing_pesawat.transactions TO 'role_admin_eticket';
GRANT SELECT, INSERT ON eticketing_pesawat.transaction_confirmations TO 'role_admin_eticket';
GRANT SELECT ON eticketing_pesawat.users TO 'role_admin_eticket';
GRANT SELECT ON eticketing_pesawat.user_sessions TO 'role_admin_eticket';
GRANT SELECT ON eticketing_pesawat.v_admin_pending_transactions TO 'role_admin_eticket';
GRANT EXECUTE ON PROCEDURE eticketing_pesawat.sp_login TO 'role_admin_eticket';
GRANT EXECUTE ON PROCEDURE eticketing_pesawat.sp_logout TO 'role_admin_eticket';
GRANT EXECUTE ON PROCEDURE eticketing_pesawat.sp_register_customer TO 'role_admin_eticket';
GRANT EXECUTE ON PROCEDURE eticketing_pesawat.sp_admin_add_ticket TO 'role_admin_eticket';
GRANT EXECUTE ON PROCEDURE eticketing_pesawat.sp_admin_confirm_transaction TO 'role_admin_eticket';
GRANT EXECUTE ON PROCEDURE eticketing_pesawat.sp_admin_get_pending_transactions TO 'role_admin_eticket';

-- Customer privileges
GRANT SELECT ON eticketing_pesawat.tickets TO 'role_customer_eticket';
GRANT EXECUTE ON PROCEDURE eticketing_pesawat.sp_login TO 'role_customer_eticket';
GRANT EXECUTE ON PROCEDURE eticketing_pesawat.sp_logout TO 'role_customer_eticket';
GRANT EXECUTE ON PROCEDURE eticketing_pesawat.sp_customer_create_order TO 'role_customer_eticket';
GRANT EXECUTE ON PROCEDURE eticketing_pesawat.sp_customer_create_transaction TO 'role_customer_eticket';
GRANT EXECUTE ON PROCEDURE eticketing_pesawat.sp_customer_get_orders TO 'role_customer_eticket';
GRANT EXECUTE ON PROCEDURE eticketing_pesawat.sp_customer_get_transactions TO 'role_customer_eticket';

-- Example DB users
CREATE USER IF NOT EXISTS 'db_gateway_eticket'@'localhost' IDENTIFIED BY 'GatewayDb#2026';
CREATE USER IF NOT EXISTS 'db_admin_eticket'@'localhost' IDENTIFIED BY 'AdminDb#2026';
CREATE USER IF NOT EXISTS 'db_customer_eticket'@'localhost' IDENTIFIED BY 'CustomerDb#2026';

GRANT 'role_admin_eticket' TO 'db_admin_eticket'@'localhost';
GRANT 'role_customer_eticket' TO 'db_customer_eticket'@'localhost';

-- Gateway privileges
GRANT EXECUTE ON PROCEDURE eticketing_pesawat.sp_login TO 'db_gateway_eticket'@'localhost';
GRANT EXECUTE ON PROCEDURE eticketing_pesawat.sp_logout TO 'db_gateway_eticket'@'localhost';
GRANT EXECUTE ON PROCEDURE eticketing_pesawat.sp_register_customer TO 'db_gateway_eticket'@'localhost';

SET DEFAULT ROLE 'role_admin_eticket' TO 'db_admin_eticket'@'localhost';
SET DEFAULT ROLE 'role_customer_eticket' TO 'db_customer_eticket'@'localhost';

FLUSH PRIVILEGES;
