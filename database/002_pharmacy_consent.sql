-- A customer may allow automatic registration at either simulated shop independently.
-- Disconnecting removes the current code, while earlier confirmations remain available.
CREATE TABLE IF NOT EXISTS pharmacy_links (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    workspace_id BIGINT UNSIGNED NOT NULL,
    store VARCHAR(60) NOT NULL,
    customer_code CHAR(11) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (workspace_id, store),
    UNIQUE (workspace_id, customer_code),
    FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS synced_sales (
    workspace_id BIGINT UNSIGNED NOT NULL,
    receipt_code CHAR(12) NOT NULL,
    purchase_id BIGINT UNSIGNED NOT NULL,
    channels SET('SMS','WhatsApp','Email') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (workspace_id, receipt_code),
    UNIQUE (workspace_id, purchase_id),
    FOREIGN KEY (workspace_id, receipt_code) REFERENCES receipts(workspace_id, code) ON DELETE CASCADE,
    FOREIGN KEY (workspace_id, purchase_id) REFERENCES purchases(workspace_id, id) ON DELETE CASCADE
) ENGINE=InnoDB;
