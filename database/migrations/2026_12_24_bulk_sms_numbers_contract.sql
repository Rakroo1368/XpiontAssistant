-- Replace the legacy organization reference on individual contact numbers with contracts.
-- Keep master_organization_id temporarily for rollback/legacy data inspection only.
ALTER TABLE sms_bulk_numbers
    ADD COLUMN contract_id BIGINT UNSIGNED NULL AFTER master_organization_id,
    ADD KEY idx_sms_bulk_numbers_contract (contract_id),
    ADD CONSTRAINT fk_sms_bulk_numbers_contract
        FOREIGN KEY (contract_id) REFERENCES contracts(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT;

-- Map legacy organization IDs to provincial contracts in the same province.
UPDATE sms_bulk_numbers n
INNER JOIN organizations old_org ON old_org.id = n.master_organization_id
INNER JOIN contracts c
    ON c.organization_name = old_org.organization_name
   AND c.region_id = n.region_id
   AND c.contract_type = 'provincial'
   AND c.status IN ('active', 'renewing', 'inactive')
SET n.contract_id = c.id
WHERE n.contract_id IS NULL;

-- For numbers without a contact-specific organization, inherit the group contract.
UPDATE sms_bulk_numbers n
INNER JOIN sms_bulk_organizations sbo ON sbo.id = n.organization_id
SET n.contract_id = sbo.contract_id
WHERE n.contract_id IS NULL AND sbo.contract_id IS NOT NULL;
