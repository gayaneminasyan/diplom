CREATE DATABASE IF NOT EXISTS financial_planning_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE financial_planning_db;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user','admin') NOT NULL DEFAULT 'user',
    created_at DATETIME NOT NULL
);

CREATE TABLE IF NOT EXISTS user_profiles (
    user_id INT PRIMARY KEY,
    currency VARCHAR(10) NOT NULL DEFAULT 'USD',
    locale VARCHAR(20) NOT NULL DEFAULT 'en-US',
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_profiles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS user_security_settings (
    user_id INT PRIMARY KEY,
    two_factor_enabled TINYINT(1) NOT NULL DEFAULT 0,
    alerts_enabled TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_security_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    account_name VARCHAR(150) NOT NULL,
    type VARCHAR(40) NOT NULL,
    currency VARCHAR(10) NOT NULL DEFAULT 'USD',
    balance DECIMAL(14,2) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_accounts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS crypto_holdings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    symbol VARCHAR(20) NOT NULL,
    amount DECIMAL(24,8) NOT NULL,
    purchase_price DECIMAL(14,2) NOT NULL,
    current_value DECIMAL(14,2) NOT NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_crypto_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS loans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    principal DECIMAL(14,2) NOT NULL,
    interest_rate DECIMAL(6,3) NOT NULL,
    tenure_years INT NOT NULL,
    monthly_payment DECIMAL(14,2) NOT NULL,
    outstanding_principal DECIMAL(14,2) NOT NULL,
    next_due_date DATE NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'Healthy',
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_loans_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS loan_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    loan_id INT NOT NULL,
    user_id INT NOT NULL,
    payment_date DATE NOT NULL,
    principal_paid DECIMAL(14,2) NOT NULL,
    interest_paid DECIMAL(14,2) NOT NULL,
    total_paid DECIMAL(14,2) NOT NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_payments_loan FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE CASCADE,
    CONSTRAINT fk_payments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    account_id INT NULL,
    date DATE NOT NULL,
    category VARCHAR(80) NOT NULL,
    description VARCHAR(255) NOT NULL,
    amount DECIMAL(14,2) NOT NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_tx_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_tx_account FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS financial_products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    type VARCHAR(40) NOT NULL,
    interest_rate DECIMAL(6,3) DEFAULT 0,
    created_at DATETIME NOT NULL
);

CREATE TABLE IF NOT EXISTS deposits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    amount DECIMAL(14,2) NOT NULL,
    interest_rate DECIMAL(6,3) NOT NULL,
    term_months INT NOT NULL,
    start_date DATE NOT NULL,
    maturity_date DATE NOT NULL,
    expected_return DECIMAL(14,2) NOT NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_deposits_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_resets_user (user_id),
    INDEX idx_resets_token (token_hash),
    CONSTRAINT fk_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create an initial admin user (change email and password_hash for production)
INSERT INTO users (name, email, password_hash, role, created_at)
VALUES (
    'Admin',
    'admin@example.com',
    '$2y$10$abcdefghijklmnopqrstuvABCDEFGHIJKLMNOPQRSTUV123456', -- placeholder, replace via app
    'admin',
    NOW()
)
ON DUPLICATE KEY UPDATE email = email;

