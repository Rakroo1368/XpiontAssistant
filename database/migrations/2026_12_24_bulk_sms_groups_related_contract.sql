-- Connect bulk SMS contact groups to the unified contracts registry.
-- Existing master_organization_id is retained temporarily for legacy inspection and rollback.
ALTER TABLE sms_bulk_organizations
    ADD COLUMN contract_id BIGINT UNSIGNED NULL AFTER master_organization_id,
    ADD KEY idx_sms_bulk_organizations_contract (contract_id),
    ADD CONSTRAINT fk_sms_bulk_organizations_contract
        FOREIGN KEY (contract_id) REFERENCES contracts(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT;

-- Safe backfill only when the legacy organization name exactly matches
-- a provincial contract in the same region. Ambiguous/unmatched rows remain NULL.
UPDATE sms_bulk_organizations sbo
INNER JOIN organizations old_org
    ON old_org.id = sbo.master_organization_id
INNER JOIN contracts c
    ON c.organization_name = old_org.organization_name
   AND c.region_id = sbo.region_id
   AND c.contract_type = 'provincial'
   AND c.status IN ('active', 'renewing', 'inactive')
SET sbo.contract_id = c.id
WHERE sbo.contract_id IS NULL;
