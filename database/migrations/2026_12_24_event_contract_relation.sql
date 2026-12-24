-- Associate events with an optional contract.
-- Apply once after the contracts table exists.
ALTER TABLE events
    ADD COLUMN contract_id BIGINT(20) UNSIGNED DEFAULT NULL AFTER unit_id,
    ADD KEY idx_events_contract_date (contract_id, occurred_at),
    ADD CONSTRAINT fk_events_contract
        FOREIGN KEY (contract_id) REFERENCES contracts(id)
        ON DELETE SET NULL ON UPDATE CASCADE;
