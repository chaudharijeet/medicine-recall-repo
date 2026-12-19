-- One private practice workspace per visitor. All products and notices are fictional.
CREATE TABLE IF NOT EXISTS workspaces (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(30) UNIQUE,
    password_hash VARCHAR(255),
    channels SET('SMS','WhatsApp','Email') NOT NULL DEFAULT 'SMS,Email',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    touched_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    workspace_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(58) NOT NULL,
    maker VARCHAR(48) NOT NULL,
    form VARCHAR(20) NOT NULL,
    art VARCHAR(14) NOT NULL,
    UNIQUE (workspace_id, id),
    UNIQUE (workspace_id, name, maker, form),
    FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Record a separate row for each dispensing packet. NULL means the batch is unknown.
CREATE TABLE IF NOT EXISTS purchases (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    workspace_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    batch VARCHAR(32) COLLATE utf8mb4_bin,
    quantity SMALLINT UNSIGNED NOT NULL CHECK (quantity BETWEEN 1 AND 999),
    pharmacy VARCHAR(60) NOT NULL,
    bought_on DATE NOT NULL,
    expires_on DATE,
    state ENUM('Current','Finished','Returned','Disposed') NOT NULL DEFAULT 'Current',
    mark INT UNSIGNED NOT NULL,
    request_key CHAR(32) NOT NULL,
    source ENUM('Manual','Scan','Pharmacy') NOT NULL,
    UNIQUE (workspace_id, id),
    UNIQUE (workspace_id, mark),
    UNIQUE (workspace_id, request_key),
    INDEX packet_lookup (workspace_id, product_id, batch),
    FOREIGN KEY (workspace_id, product_id) REFERENCES products(workspace_id, id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS receipts (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    workspace_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    store VARCHAR(60) NOT NULL,
    invoice VARCHAR(25) NOT NULL,
    batch VARCHAR(32) COLLATE utf8mb4_bin NOT NULL,
    quantity SMALLINT UNSIGNED NOT NULL,
    code CHAR(12) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    claimed_at TIMESTAMP NULL,
    UNIQUE (workspace_id, store, invoice),
    UNIQUE (workspace_id, code),
    FOREIGN KEY (workspace_id, product_id) REFERENCES products(workspace_id, id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notices (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    workspace_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    batch VARCHAR(32) COLLATE utf8mb4_bin,
    reference VARCHAR(32) NOT NULL,
    reason VARCHAR(350) NOT NULL,
    state ENUM('Draft','Published','Withdrawn') NOT NULL DEFAULT 'Draft',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    published_at TIMESTAMP NULL,
    withdrawn_at TIMESTAMP NULL,
    UNIQUE (workspace_id, id),
    UNIQUE (workspace_id, reference),
    INDEX notice_lookup (workspace_id, product_id, state, batch),
    FOREIGN KEY (workspace_id, product_id) REFERENCES products(workspace_id, id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Each row is a durable simulated delivery event, never a claim of external delivery.
CREATE TABLE IF NOT EXISTS alerts (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    workspace_id BIGINT UNSIGNED NOT NULL,
    purchase_id BIGINT UNSIGNED NOT NULL,
    notice_id BIGINT UNSIGNED NOT NULL,
    kind ENUM('Exact','Possible','Withdrawn','Different') NOT NULL,
    channels SET('SMS','WhatsApp','Email') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL,
    UNIQUE (workspace_id, purchase_id, notice_id, kind),
    INDEX unread (workspace_id, read_at),
    FOREIGN KEY (workspace_id, purchase_id) REFERENCES purchases(workspace_id, id) ON DELETE CASCADE,
    FOREIGN KEY (workspace_id, notice_id) REFERENCES notices(workspace_id, id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    workspace_id BIGINT UNSIGNED NOT NULL,
    actor VARCHAR(30) NOT NULL,
    description VARCHAR(160) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (workspace_id, id),
    FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_attempts (
    bucket CHAR(64) PRIMARY KEY,
    attempts SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    started TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
