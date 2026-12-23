-- Keep old product rows as aliases so the original catalogue survives the upgrade.
CREATE TABLE IF NOT EXISTS catalogue_aliases (
    workspace_id BIGINT UNSIGNED NOT NULL,
    old_id BIGINT UNSIGNED PRIMARY KEY,
    canonical_id BIGINT UNSIGNED NOT NULL,
    FOREIGN KEY (workspace_id, old_id) REFERENCES products(workspace_id,id) ON DELETE CASCADE,
    FOREIGN KEY (workspace_id, canonical_id) REFERENCES products(workspace_id,id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS batch_changes (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    workspace_id BIGINT UNSIGNED NOT NULL,
    purchase_id BIGINT UNSIGNED NOT NULL,
    previous_batch VARCHAR(32) COLLATE utf8mb4_bin NOT NULL,
    corrected_batch VARCHAR(32) COLLATE utf8mb4_bin NOT NULL,
    reason VARCHAR(160) NOT NULL,
    changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (workspace_id, purchase_id) REFERENCES purchases(workspace_id,id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Normalising legacy strengths may insert spaces into a previously full name.
ALTER TABLE products MODIFY COLUMN name VARCHAR(116) NOT NULL;
ALTER TABLE alerts ADD COLUMN batch_at_event VARCHAR(32) COLLATE utf8mb4_bin NULL;

-- Reserve a disjoint range for shape-and-digit marks without relabelling old envelopes.
ALTER TABLE purchases MODIFY COLUMN mark BIGINT UNSIGNED NOT NULL;
