CREATE TABLE IF NOT EXISTS nevora_analyses (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    username VARCHAR(191) NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    sha256 CHAR(64) NULL,
    risk_level VARCHAR(32) NULL,
    report_id VARCHAR(191) NULL,
    clamav_status VARCHAR(32) NULL,
    yara_status VARCHAR(32) NULL,
    static_status VARCHAR(32) NULL,
    result_json JSON NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_nevora_analyses_user (user_id),
    KEY idx_nevora_analyses_username (username),
    KEY idx_nevora_analyses_created (created_at),
    CONSTRAINT fk_nevora_analyses_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nevora_terms_acceptances (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    admin_id INT UNSIGNED NOT NULL,
    terms_version VARCHAR(32) NOT NULL,
    accepted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_nevora_terms_acceptances_admin (admin_id),
    KEY idx_nevora_terms_acceptances_version (terms_version),
    KEY idx_nevora_terms_acceptances_accepted (accepted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
