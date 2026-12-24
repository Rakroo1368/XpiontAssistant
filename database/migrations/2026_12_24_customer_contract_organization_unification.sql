-- XPoint Assistant: migrate customer organization links to contract records.
-- MariaDB 10.4+
-- This migration intentionally does NOT drop organizations: bulk-SMS still references it.
-- Run on a backup first and review unmatched/manual_review rows before final cleanup.

ALTER TABLE customers_tb
    ADD COLUMN contract_id BIGINT UNSIGNED NULL AFTER organization_id,
    ADD COLUMN organization_name_snapshot VARCHAR(190) NULL AFTER contract_id,
    ADD KEY idx_customers_contract_id (contract_id);

UPDATE customers_tb c
LEFT JOIN organizations o ON o.id = c.organization_id
SET c.organization_name_snapshot = o.organization_name
WHERE c.organization_name_snapshot IS NULL
  AND c.organization_id IS NOT NULL;

CREATE TABLE customer_organization_contract_migration_map (
    organization_id INT(11) NOT NULL,
    organization_name VARCHAR(190) NOT NULL,
    contract_id BIGINT(20) UNSIGNED DEFAULT NULL,
    match_status ENUM('matched','unmatched','manual_review') NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (organization_id),
    KEY idx_customer_org_contract_map_contract (contract_id),
    KEY idx_customer_org_contract_map_status (match_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO customer_organization_contract_migration_map
    (organization_id, organization_name, contract_id, match_status)
SELECT
    o.id,
    o.organization_name,
    CASE WHEN COUNT(c.id) = 1 THEN MIN(c.id) ELSE NULL END,
    CASE
        WHEN COUNT(c.id) = 1 THEN 'matched'
        WHEN COUNT(c.id) = 0 THEN 'unmatched'
        ELSE 'manual_review'
    END
FROM organizations o
LEFT JOIN contracts c
    ON BINARY TRIM(c.organization_name) = BINARY TRIM(o.organization_name)
GROUP BY o.id, o.organization_name;

UPDATE customers_tb cu
INNER JOIN customer_organization_contract_migration_map m
    ON m.organization_id = cu.organization_id
   AND m.match_status = 'matched'
   AND m.contract_id IS NOT NULL
SET cu.contract_id = m.contract_id
WHERE cu.contract_id IS NULL;

ALTER TABLE customers_tb
    ADD CONSTRAINT fk_customers_contract
    FOREIGN KEY (contract_id) REFERENCES contracts(id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE;

-- Review after execution:
-- SELECT match_status, COUNT(*) FROM customer_organization_contract_migration_map GROUP BY match_status;
-- SELECT COUNT(*) AS customers_without_contract FROM customers_tb WHERE contract_id IS NULL;
-- SELECT COUNT(*) AS customers_without_snapshot
-- FROM customers_tb WHERE organization_id IS NOT NULL AND organization_name_snapshot IS NULL;
