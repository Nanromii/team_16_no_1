-- No1 shared schema. Select a NEW/EMPTY database before importing.
-- Tested target: XAMPP MariaDB 10.4.32. Syntax target: MySQL >= 8.0.16.
-- No DROP, CREATE DATABASE, USE, users/grants, triggers or framework migrations.
-- Not idempotent by design: existing tables must cause an error, not be overwritten.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET SESSION time_zone = '+07:00';
SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

CREATE TABLE admins (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    login_id VARCHAR(20) NOT NULL,
    password VARCHAR(64) NOT NULL,
    actived_flag TINYINT UNSIGNED NOT NULL DEFAULT 1,
    reset_password_token VARCHAR(100) NOT NULL DEFAULT '',
    updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admins_login_id (login_id),
    CONSTRAINT ck_admins_active CHECK (actived_flag IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(50) NOT NULL,
    avatar VARCHAR(250) NOT NULL DEFAULT '',
    introduction TEXT NOT NULL,
    status TINYINT UNSIGNED NOT NULL DEFAULT 0,
    activation_token VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT '',
    token_expired DATETIME NULL DEFAULT NULL,
    last_login DATETIME NULL DEFAULT NULL,
    reset_requested TINYINT UNSIGNED NOT NULL DEFAULT 0,
    reset_requested_at DATETIME NULL DEFAULT NULL,
    updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY ix_users_status_created (status, created, id),
    KEY ix_users_activation (activation_token, status),
    KEY ix_users_reset (reset_requested, created, id),
    CONSTRAINT ck_users_status CHECK (status IN (0, 1, 2)),
    CONSTRAINT ck_users_reset CHECK (reset_requested IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE classrooms (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(250) NOT NULL,
    avatar VARCHAR(250) NOT NULL,
    description TEXT NOT NULL,
    building CHAR(10) NOT NULL,
    updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_classrooms_building (building, id),
    CONSTRAINT ck_classrooms_building CHECK (building IN ('A5', 'T3', 'T4', 'T5'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE device_types (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code CHAR(2) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    name VARCHAR(50) NOT NULL,
    max_hours SMALLINT UNSIGNED NOT NULL DEFAULT 8,
    description VARCHAR(500) NOT NULL DEFAULT '',
    updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_device_types_code (code),
    UNIQUE KEY uq_device_types_name (name),
    CONSTRAINT ck_device_types_code CHECK (code REGEXP '^[A-Z]{2}$'),
    CONSTRAINT ck_device_types_hours CHECK (max_hours BETWEEN 1 AND 168)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE devices (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code CHAR(6) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    device_type_id INT UNSIGNED NOT NULL,
    name VARCHAR(250) NOT NULL,
    description TEXT NOT NULL,
    available_flag TINYINT UNSIGNED NOT NULL DEFAULT 1,
    updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_devices_code (code),
    KEY ix_devices_type (device_type_id, id),
    KEY ix_devices_available (available_flag, id),
    CONSTRAINT fk_devices_type FOREIGN KEY (device_type_id) REFERENCES device_types (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT ck_devices_code CHECK (code REGEXP '^[A-Z0-9]{6}$'),
    CONSTRAINT ck_devices_available CHECK (available_flag IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE device_images (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    device_id INT UNSIGNED NOT NULL,
    file_name VARCHAR(250) NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_device_images_order (device_id, sort_order),
    CONSTRAINT fk_device_images_device FOREIGN KEY (device_id) REFERENCES devices (id)
        ON UPDATE RESTRICT ON DELETE CASCADE,
    CONSTRAINT ck_device_images_order CHECK (sort_order >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE transactions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    device_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    classroom_id INT UNSIGNED NOT NULL,
    start_transaction_plan DATETIME NOT NULL,
    end_transaction_plan DATETIME NOT NULL,
    borrow_note TEXT NOT NULL,
    returned_date DATETIME NULL DEFAULT NULL,
    return_note TEXT NULL DEFAULT NULL,
    reminded_at DATETIME NULL DEFAULT NULL,
    updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- Technical safeguard: one unreturned loan/device; returned rows have NULL.
    open_device_id INT UNSIGNED GENERATED ALWAYS AS
        (CASE WHEN returned_date IS NULL THEN device_id ELSE NULL END) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uq_transactions_open_device (open_device_id),
    KEY ix_transactions_device_history (device_id, id),
    KEY ix_transactions_user_open (user_id, returned_date, id),
    KEY ix_transactions_classroom (classroom_id),
    KEY ix_transactions_overdue (returned_date, end_transaction_plan),
    KEY ix_transactions_created (created, id),
    CONSTRAINT fk_transactions_device FOREIGN KEY (device_id) REFERENCES devices (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_transactions_user FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_transactions_classroom FOREIGN KEY (classroom_id) REFERENCES classrooms (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT ck_transactions_plan CHECK (end_transaction_plan > start_transaction_plan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE transaction_images (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    transaction_id INT UNSIGNED NOT NULL,
    type TINYINT UNSIGNED NOT NULL,
    file_name VARCHAR(250) NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_transaction_images_order (transaction_id, type, sort_order),
    CONSTRAINT fk_transaction_images_transaction FOREIGN KEY (transaction_id) REFERENCES transactions (id)
        ON UPDATE RESTRICT ON DELETE CASCADE,
    CONSTRAINT ck_transaction_images_type CHECK (type IN (1, 2)),
    CONSTRAINT ck_transaction_images_order CHECK (sort_order >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Compatibility table for the instructor's unchanged sample API, not a No1 feature.
CREATE TABLE announcements (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(150) NOT NULL,
    content TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_announcements_created (created_at, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
