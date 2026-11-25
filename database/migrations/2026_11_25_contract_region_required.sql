-- XPoint Assistant: require an assigned region for every contract.
-- MariaDB 10.4+ / MySQL 8+
--
-- Run after assigning a valid region_id to every existing contract.
-- The ALTER intentionally has no fallback/default region: if any NULL remains,
-- the statement fails and leaves the column nullable so the remaining records
-- can be corrected explicitly instead of being assigned to an arbitrary region.

SELECT COUNT(*) AS contracts_without_region
FROM contracts
WHERE region_id IS NULL;

ALTER TABLE contracts
    MODIFY COLUMN region_id INT(11) NOT NULL;
