CREATE TABLE IF NOT EXISTS auth_departments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(60) NOT NULL UNIQUE,
    enabled BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO auth_departments (name) VALUES
    ('Purchasing'), ('PPIC'), ('Production'), ('Quality Control'), ('Warehouse'), ('Delivery'), ('Management');

ALTER TABLE users
    MODIFY role ENUM('Purchasing','PPIC','produksi','gudang','finance','admin') NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS full_name VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS employee_id VARCHAR(32) NULL,
    ADD COLUMN IF NOT EXISTS email VARCHAR(254) NULL,
    ADD COLUMN IF NOT EXISTS department_id INT NULL,
    ADD COLUMN IF NOT EXISTS registered_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS verified_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS approved_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS account_status ENUM('pending','active','rejected','suspended','inactive') NOT NULL DEFAULT 'active',
    ADD COLUMN IF NOT EXISTS session_version INT NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS can_review_accounts BOOLEAN NOT NULL DEFAULT FALSE,
    ADD COLUMN IF NOT EXISTS can_manage_access BOOLEAN NOT NULL DEFAULT FALSE,
    ADD UNIQUE INDEX IF NOT EXISTS auth_username (username),
    ADD UNIQUE INDEX IF NOT EXISTS auth_email (email),
    ADD UNIQUE INDEX IF NOT EXISTS auth_employee (employee_id);

CREATE TABLE IF NOT EXISTS auth_tokens (
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    user_id INT NOT NULL,
    purpose ENUM('verify','reset','remember') NOT NULL,
    expires_at DATETIME NOT NULL,
    INDEX auth_token_user (user_id, purpose),
    INDEX auth_token_expiry (expires_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS auth_limits (
    bucket CHAR(64) CHARACTER SET ascii PRIMARY KEY,
    window_id INT NOT NULL,
    hits INT UNSIGNED NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS auth_audit (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    actor_id INT NULL,
    subject_id INT NULL,
    action VARCHAR(48) NOT NULL,
    detail VARCHAR(500) NULL,
    ip VARCHAR(45) NOT NULL,
    occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX auth_audit_subject (subject_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS auth_sessions (
    session_id VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    payload MEDIUMBLOB NOT NULL,
    expires_at DATETIME NOT NULL,
    INDEX auth_sessions_expiry (expires_at)
) ENGINE=InnoDB;


CREATE TABLE IF NOT EXISTS private_documents (
    scope ENUM('wip','shipping') NOT NULL,
    record_id INT NOT NULL,
    owner_id INT NOT NULL,
    contents MEDIUMBLOB NOT NULL,
    PRIMARY KEY (scope, record_id)
) ENGINE=InnoDB;


ALTER TABLE konfirmasi_pengiriman
    MODIFY status ENUM('Pending','Approved','Rejected') NULL DEFAULT 'Pending';
