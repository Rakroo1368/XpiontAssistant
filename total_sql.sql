-- Database: nmgzmatq_xpoint
-- Generated: 2026-12-26 16:55:58
-- No data rows are exported.


-- ========================================
-- Object: branches
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `branches` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `branch_name` varchar(100) NOT NULL,
  `branch_number` text NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `Full_Name` varchar(50) DEFAULT NULL,
  `region_id` int(11) DEFAULT NULL,
  `city_id` int(11) DEFAULT NULL,
  `source_server_id` int(10) unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `branch_name` (`branch_name`),
  KEY `fk_branches_region` (`region_id`),
  KEY `idx_branches_source_server_id` (`source_server_id`),
  KEY `idx_branches_city` (`city_id`),
  CONSTRAINT `fk_branches_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_branches_region` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_branches_source_server` FOREIGN KEY (`source_server_id`) REFERENCES `source_servers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=159 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- branch_name | varchar(100) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- branch_number | text | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- address | varchar(255) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- location | varchar(100) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- Full_Name | varchar(50) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- region_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- city_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- source_server_id | int(10) unsigned | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=

-- Indexes:
-- branch_name | branch_name | Unique=YES | Sequence=1
-- fk_branches_region | region_id | Unique=NO | Sequence=1
-- idx_branches_city | city_id | Unique=NO | Sequence=1
-- idx_branches_source_server_id | source_server_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- city_id -> cities -> id | Constraint=fk_branches_city
-- region_id -> regions -> id | Constraint=fk_branches_region
-- source_server_id -> source_servers -> id | Constraint=fk_branches_source_server


-- ========================================
-- Object: branch_sales
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `branch_sales` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` int(11) NOT NULL,
  `sale_date` date NOT NULL,
  `organization_name` varchar(190) NOT NULL DEFAULT '',
  `amount` decimal(18,0) NOT NULL DEFAULT 0,
  `invoice_count` int(10) unsigned NOT NULL DEFAULT 0,
  `external_ref` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_branch_sales` (`branch_id`,`sale_date`,`organization_name`),
  KEY `idx_branch_sales_date` (`sale_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- branch_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- sale_date | date | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- organization_name | varchar(190) | Nullable=NO | Key= | Default='\'\'' | Extra= | Comment=
-- amount | decimal(18,0) | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- invoice_count | int(10) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- external_ref | varchar(100) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- updated_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra=on update current_timestamp() | Comment=

-- Indexes:
-- idx_branch_sales_date | sale_date | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_branch_sales | branch_id | Unique=YES | Sequence=1
-- uq_branch_sales | sale_date | Unique=YES | Sequence=2
-- uq_branch_sales | organization_name | Unique=YES | Sequence=3

-- Foreign Keys:


-- ========================================
-- Object: branch_sms_accounts
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `branch_sms_accounts` (
  `branch_id` int(11) NOT NULL,
  `sms_account_id` int(11) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- branch_id | int(11) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- sms_account_id | int(11) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=YES | Key= | Default='1' | Extra= | Comment=
-- created_at | datetime | Nullable=YES | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:

-- Foreign Keys:


-- ========================================
-- Object: branch_socials
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `branch_socials` (
  `branch_id` int(11) NOT NULL,
  `social_link_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- branch_id | int(11) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- social_link_id | int(11) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=

-- Indexes:

-- Foreign Keys:


-- ========================================
-- Object: call_journeys
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `call_journeys` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `source_server_id` int(10) unsigned NOT NULL,
  `customer_number` varchar(50) NOT NULL,
  `branch_id` int(11) DEFAULT NULL,
  `journey_type` enum('INBOUND','OUTBOUND') NOT NULL,
  `status` enum('OPEN','CLOSED','EXPIRED') NOT NULL DEFAULT 'OPEN',
  `started_at` datetime NOT NULL,
  `last_activity_at` datetime NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `closed_reason` varchar(50) DEFAULT NULL,
  `incoming_count` int(10) unsigned NOT NULL DEFAULT 0,
  `answered_count` int(10) unsigned NOT NULL DEFAULT 0,
  `unanswered_count` int(10) unsigned NOT NULL DEFAULT 0,
  `outbound_count` int(10) unsigned NOT NULL DEFAULT 0,
  `first_call_id` bigint(20) unsigned DEFAULT NULL,
  `last_call_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_customer` (`customer_number`),
  KEY `idx_customer_status` (`customer_number`,`status`),
  KEY `idx_last_activity` (`last_activity_at`),
  KEY `idx_branch` (`branch_id`),
  KEY `idx_source_server` (`source_server_id`),
  CONSTRAINT `fk_journeys_source_server` FOREIGN KEY (`source_server_id`) REFERENCES `source_servers` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=66 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- source_server_id | int(10) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- customer_number | varchar(50) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- branch_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- journey_type | enum('INBOUND','OUTBOUND') | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- status | enum('OPEN','CLOSED','EXPIRED') | Nullable=NO | Key= | Default='\'OPEN\'' | Extra= | Comment=
-- started_at | datetime | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- last_activity_at | datetime | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- expires_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- closed_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- closed_reason | varchar(50) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- incoming_count | int(10) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- answered_count | int(10) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- unanswered_count | int(10) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- outbound_count | int(10) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- first_call_id | bigint(20) unsigned | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- last_call_id | bigint(20) unsigned | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- updated_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra=on update current_timestamp() | Comment=

-- Indexes:
-- idx_branch | branch_id | Unique=NO | Sequence=1
-- idx_customer | customer_number | Unique=NO | Sequence=1
-- idx_customer_status | customer_number | Unique=NO | Sequence=1
-- idx_customer_status | status | Unique=NO | Sequence=2
-- idx_last_activity | last_activity_at | Unique=NO | Sequence=1
-- idx_source_server | source_server_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- source_server_id -> source_servers -> id | Constraint=fk_journeys_source_server


-- ========================================
-- Object: call_journey_items
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `call_journey_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `journey_id` bigint(20) unsigned NOT NULL,
  `central_call_id` bigint(20) unsigned NOT NULL,
  `sequence_no` int(10) unsigned NOT NULL,
  `relation_type` varchar(40) NOT NULL,
  `handled_by` varchar(50) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_journey_call` (`journey_id`,`central_call_id`),
  KEY `idx_journey` (`journey_id`),
  KEY `idx_call` (`central_call_id`),
  CONSTRAINT `fk_journey_items_call` FOREIGN KEY (`central_call_id`) REFERENCES `central_calls` (`id`),
  CONSTRAINT `fk_journey_items_journey` FOREIGN KEY (`journey_id`) REFERENCES `call_journeys` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=89 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- journey_id | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- central_call_id | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- sequence_no | int(10) unsigned | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- relation_type | varchar(40) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- handled_by | varchar(50) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- idx_call | central_call_id | Unique=NO | Sequence=1
-- idx_journey | journey_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_journey_call | journey_id | Unique=YES | Sequence=1
-- uq_journey_call | central_call_id | Unique=YES | Sequence=2

-- Foreign Keys:
-- central_call_id -> central_calls -> id | Constraint=fk_journey_items_call
-- journey_id -> call_journeys -> id | Constraint=fk_journey_items_journey


-- ========================================
-- Object: campaigns
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `campaigns` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `tracking_code` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_campaigns_name` (`name`),
  UNIQUE KEY `uq_campaigns_tracking_code` (`tracking_code`),
  KEY `idx_campaigns_created_by` (`created_by`),
  KEY `idx_campaigns_created_at` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- id | int(10) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- name | varchar(150) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- tracking_code | varchar(50) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- description | text | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_by | int(10) unsigned | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key=MUL | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- idx_campaigns_created_at | created_at | Unique=NO | Sequence=1
-- idx_campaigns_created_by | created_by | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_campaigns_name | name | Unique=YES | Sequence=1
-- uq_campaigns_tracking_code | tracking_code | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: categories
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_name` varchar(100) NOT NULL,
  `category_key` varchar(100) NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `category_name` (`category_name`),
  UNIQUE KEY `uk_category_key` (`category_key`)
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- category_name | varchar(100) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- category_key | varchar(100) | Nullable=NO | Key=UNI | Default='\'\'' | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=

-- Indexes:
-- category_name | category_name | Unique=YES | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1
-- uk_category_key | category_key | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: cdr
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `cdr` (
  `calldate` datetime NOT NULL,
  `clid` varchar(80) NOT NULL DEFAULT '',
  `src` varchar(80) NOT NULL DEFAULT '',
  `dst` varchar(80) NOT NULL DEFAULT '',
  `dcontext` varchar(80) NOT NULL DEFAULT '',
  `channel` varchar(80) NOT NULL DEFAULT '',
  `dstchannel` varchar(80) NOT NULL DEFAULT '',
  `lastapp` varchar(80) NOT NULL DEFAULT '',
  `lastdata` varchar(80) NOT NULL DEFAULT '',
  `duration` int(11) NOT NULL DEFAULT 0,
  `billsec` int(11) NOT NULL DEFAULT 0,
  `disposition` varchar(45) NOT NULL DEFAULT '',
  `amaflags` int(11) NOT NULL DEFAULT 0,
  `accountcode` varchar(20) NOT NULL DEFAULT '',
  `uniqueid` varchar(32) NOT NULL DEFAULT '',
  `userfield` varchar(255) NOT NULL DEFAULT '',
  `did` varchar(50) NOT NULL DEFAULT '',
  `recordingfile` varchar(255) NOT NULL DEFAULT '',
  `cnum` varchar(80) NOT NULL DEFAULT '',
  `cnam` varchar(80) NOT NULL DEFAULT '',
  `outbound_cnum` varchar(80) NOT NULL DEFAULT '',
  `outbound_cnam` varchar(80) NOT NULL DEFAULT '',
  `dst_cnam` varchar(80) NOT NULL DEFAULT '',
  `linkedid` varchar(32) NOT NULL DEFAULT '',
  `peeraccount` varchar(80) NOT NULL DEFAULT '',
  `sequence` int(11) NOT NULL DEFAULT 0,
  `cdrid` bigint(20) NOT NULL AUTO_INCREMENT,
  PRIMARY KEY (`cdrid`),
  KEY `calldate` (`calldate`),
  KEY `dst` (`dst`),
  KEY `accountcode` (`accountcode`),
  KEY `uniqueid` (`uniqueid`),
  KEY `did` (`did`),
  KEY `recordingfile` (`recordingfile`),
  KEY `link` (`linkedid`),
  KEY `ceq` (`sequence`),
  KEY `linkseq` (`linkedid`,`sequence`)
) ENGINE=InnoDB AUTO_INCREMENT=1020439 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- calldate | datetime | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- clid | varchar(80) | Nullable=NO | Key= | Default='\'\'' | Extra= | Comment=
-- src | varchar(80) | Nullable=NO | Key= | Default='\'\'' | Extra= | Comment=
-- dst | varchar(80) | Nullable=NO | Key=MUL | Default='\'\'' | Extra= | Comment=
-- dcontext | varchar(80) | Nullable=NO | Key= | Default='\'\'' | Extra= | Comment=
-- channel | varchar(80) | Nullable=NO | Key= | Default='\'\'' | Extra= | Comment=
-- dstchannel | varchar(80) | Nullable=NO | Key= | Default='\'\'' | Extra= | Comment=
-- lastapp | varchar(80) | Nullable=NO | Key= | Default='\'\'' | Extra= | Comment=
-- lastdata | varchar(80) | Nullable=NO | Key= | Default='\'\'' | Extra= | Comment=
-- duration | int(11) | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- billsec | int(11) | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- disposition | varchar(45) | Nullable=NO | Key= | Default='\'\'' | Extra= | Comment=
-- amaflags | int(11) | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- accountcode | varchar(20) | Nullable=NO | Key=MUL | Default='\'\'' | Extra= | Comment=
-- uniqueid | varchar(32) | Nullable=NO | Key=MUL | Default='\'\'' | Extra= | Comment=
-- userfield | varchar(255) | Nullable=NO | Key= | Default='\'\'' | Extra= | Comment=
-- did | varchar(50) | Nullable=NO | Key=MUL | Default='\'\'' | Extra= | Comment=
-- recordingfile | varchar(255) | Nullable=NO | Key=MUL | Default='\'\'' | Extra= | Comment=
-- cnum | varchar(80) | Nullable=NO | Key= | Default='\'\'' | Extra= | Comment=
-- cnam | varchar(80) | Nullable=NO | Key= | Default='\'\'' | Extra= | Comment=
-- outbound_cnum | varchar(80) | Nullable=NO | Key= | Default='\'\'' | Extra= | Comment=
-- outbound_cnam | varchar(80) | Nullable=NO | Key= | Default='\'\'' | Extra= | Comment=
-- dst_cnam | varchar(80) | Nullable=NO | Key= | Default='\'\'' | Extra= | Comment=
-- linkedid | varchar(32) | Nullable=NO | Key=MUL | Default='\'\'' | Extra= | Comment=
-- peeraccount | varchar(80) | Nullable=NO | Key= | Default='\'\'' | Extra= | Comment=
-- sequence | int(11) | Nullable=NO | Key=MUL | Default='0' | Extra= | Comment=
-- cdrid | bigint(20) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=

-- Indexes:
-- accountcode | accountcode | Unique=NO | Sequence=1
-- calldate | calldate | Unique=NO | Sequence=1
-- ceq | sequence | Unique=NO | Sequence=1
-- did | did | Unique=NO | Sequence=1
-- dst | dst | Unique=NO | Sequence=1
-- link | linkedid | Unique=NO | Sequence=1
-- linkseq | linkedid | Unique=NO | Sequence=1
-- linkseq | sequence | Unique=NO | Sequence=2
-- PRIMARY | cdrid | Unique=YES | Sequence=1
-- recordingfile | recordingfile | Unique=NO | Sequence=1
-- uniqueid | uniqueid | Unique=NO | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: cdr_normalization_checkpoint
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `cdr_normalization_checkpoint` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `last_cdrid` bigint(20) unsigned NOT NULL,
  `last_calldate` datetime DEFAULT NULL,
  `processed_at` datetime NOT NULL DEFAULT current_timestamp(),
  `processed_count` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_last_cdrid` (`last_cdrid`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- last_cdrid | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- last_calldate | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- processed_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- processed_count | int(10) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=

-- Indexes:
-- idx_last_cdrid | last_cdrid | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: central_calls
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `central_calls` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `source_server_id` int(10) unsigned NOT NULL,
  `linkedid` varchar(100) NOT NULL,
  `disposition` varchar(20) DEFAULT NULL,
  `calldate` datetime DEFAULT NULL,
  `src` varchar(100) DEFAULT NULL,
  `dst` varchar(100) DEFAULT NULL,
  `did` varchar(100) DEFAULT NULL,
  `queue` varchar(20) DEFAULT NULL,
  `call_type` varchar(20) DEFAULT NULL,
  `duration` int(10) unsigned DEFAULT 0,
  `billsec` int(11) NOT NULL DEFAULT 0,
  `version` int(10) unsigned NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_server_linkedid` (`source_server_id`,`linkedid`),
  KEY `idx_source_server` (`source_server_id`),
  KEY `idx_calldate` (`calldate`),
  KEY `idx_src` (`src`),
  KEY `idx_dst` (`dst`),
  KEY `idx_did` (`did`)
) ENGINE=InnoDB AUTO_INCREMENT=927 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- source_server_id | int(10) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- linkedid | varchar(100) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- disposition | varchar(20) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- calldate | datetime | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- src | varchar(100) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- dst | varchar(100) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- did | varchar(100) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- queue | varchar(20) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- call_type | varchar(20) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- duration | int(10) unsigned | Nullable=YES | Key= | Default='0' | Extra= | Comment=
-- billsec | int(11) | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- version | int(10) unsigned | Nullable=NO | Key= | Default='1' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- updated_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra=on update current_timestamp() | Comment=

-- Indexes:
-- idx_calldate | calldate | Unique=NO | Sequence=1
-- idx_did | did | Unique=NO | Sequence=1
-- idx_dst | dst | Unique=NO | Sequence=1
-- idx_source_server | source_server_id | Unique=NO | Sequence=1
-- idx_src | src | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1
-- uk_server_linkedid | source_server_id | Unique=YES | Sequence=1
-- uk_server_linkedid | linkedid | Unique=YES | Sequence=2

-- Foreign Keys:


-- ========================================
-- Object: cities
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `cities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `region_id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cities_region_name` (`region_id`,`name`),
  KEY `idx_cities_active_region` (`is_active`,`region_id`),
  CONSTRAINT `fk_cities_region` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1134 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- region_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- name | varchar(120) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key=MUL | Default='1' | Extra= | Comment=
-- created_at | timestamp | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- updated_at | timestamp | Nullable=NO | Key= | Default='current_timestamp()' | Extra=on update current_timestamp() | Comment=

-- Indexes:
-- idx_cities_active_region | is_active | Unique=NO | Sequence=1
-- idx_cities_active_region | region_id | Unique=NO | Sequence=2
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_cities_region_name | region_id | Unique=YES | Sequence=1
-- uq_cities_region_name | name | Unique=YES | Sequence=2

-- Foreign Keys:
-- region_id -> regions -> id | Constraint=fk_cities_region


-- ========================================
-- Object: clicks
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `clicks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `campaign_id` int(10) unsigned DEFAULT NULL,
  `publish_target_id` bigint(20) unsigned DEFAULT NULL,
  `social_link_id` int(11) DEFAULT NULL,
  `branch_id` int(11) DEFAULT NULL,
  `click_time` datetime NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `device_type` varchar(30) DEFAULT NULL,
  `os` varchar(50) DEFAULT NULL,
  `browser` varchar(50) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_clicks_campaign_id` (`campaign_id`),
  KEY `idx_clicks_publish_target_id` (`publish_target_id`),
  KEY `idx_clicks_social_link_id` (`social_link_id`),
  KEY `idx_clicks_click_time` (`click_time`),
  KEY `idx_clicks_branch_id` (`branch_id`),
  CONSTRAINT `fk_clicks_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_clicks_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_clicks_publish_target` FOREIGN KEY (`publish_target_id`) REFERENCES `publish_targets` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_clicks_social_link` FOREIGN KEY (`social_link_id`) REFERENCES `social_links` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- campaign_id | int(10) unsigned | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- publish_target_id | bigint(20) unsigned | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- social_link_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- branch_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- click_time | datetime | Nullable=NO | Key=MUL | Default='current_timestamp()' | Extra= | Comment=
-- ip_address | varchar(45) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- user_agent | text | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- device_type | varchar(30) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- os | varchar(50) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- browser | varchar(50) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- country | varchar(100) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=

-- Indexes:
-- idx_clicks_branch_id | branch_id | Unique=NO | Sequence=1
-- idx_clicks_campaign_id | campaign_id | Unique=NO | Sequence=1
-- idx_clicks_click_time | click_time | Unique=NO | Sequence=1
-- idx_clicks_publish_target_id | publish_target_id | Unique=NO | Sequence=1
-- idx_clicks_social_link_id | social_link_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- branch_id -> branches -> id | Constraint=fk_clicks_branch
-- campaign_id -> campaigns -> id | Constraint=fk_clicks_campaign
-- publish_target_id -> publish_targets -> id | Constraint=fk_clicks_publish_target
-- social_link_id -> social_links -> id | Constraint=fk_clicks_social_link


-- ========================================
-- Object: contracts
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `contracts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `organization_name` varchar(190) NOT NULL,
  `contract_type` varchar(20) NOT NULL DEFAULT 'national',
  `region_id` int(11) DEFAULT NULL,
  `visit_address` text DEFAULT NULL,
  `staff_count` int(10) unsigned DEFAULT NULL,
  `has_showroom` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(50) NOT NULL DEFAULT 'no_action',
  `contract_terms` longtext DEFAULT NULL,
  `purchase_process` longtext DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_contracts_organization_name` (`organization_name`),
  KEY `idx_contracts_status` (`status`),
  KEY `idx_contracts_end_date` (`end_date`),
  KEY `fk_contracts_created_by` (`created_by`),
  KEY `fk_contracts_updated_by` (`updated_by`),
  KEY `idx_contracts_type_region` (`contract_type`,`region_id`),
  KEY `fk_contracts_region` (`region_id`),
  CONSTRAINT `fk_contracts_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_contracts_region` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_contracts_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- organization_name | varchar(190) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- contract_type | varchar(20) | Nullable=NO | Key=MUL | Default='\'national\'' | Extra= | Comment=
-- region_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- visit_address | text | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- staff_count | int(10) unsigned | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- has_showroom | tinyint(1) | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- status | varchar(50) | Nullable=NO | Key=MUL | Default='\'no_action\'' | Extra= | Comment=
-- contract_terms | longtext | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- purchase_process | longtext | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- start_date | date | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- end_date | date | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- created_by | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- updated_by | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- updated_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra=on update current_timestamp() | Comment=

-- Indexes:
-- fk_contracts_created_by | created_by | Unique=NO | Sequence=1
-- fk_contracts_region | region_id | Unique=NO | Sequence=1
-- fk_contracts_updated_by | updated_by | Unique=NO | Sequence=1
-- idx_contracts_end_date | end_date | Unique=NO | Sequence=1
-- idx_contracts_status | status | Unique=NO | Sequence=1
-- idx_contracts_type_region | contract_type | Unique=NO | Sequence=1
-- idx_contracts_type_region | region_id | Unique=NO | Sequence=2
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_contracts_organization_name | organization_name | Unique=YES | Sequence=1

-- Foreign Keys:
-- created_by -> users -> id | Constraint=fk_contracts_created_by
-- region_id -> regions -> id | Constraint=fk_contracts_region
-- updated_by -> users -> id | Constraint=fk_contracts_updated_by


-- ========================================
-- Object: contract_comments
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `contract_comments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `contract_id` bigint(20) unsigned NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `comment_text` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_contract_comments_contract` (`contract_id`),
  KEY `fk_contract_comments_user` (`user_id`),
  CONSTRAINT `fk_contract_comments_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_contract_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- contract_id | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- user_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- comment_text | text | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- fk_contract_comments_user | user_id | Unique=NO | Sequence=1
-- idx_contract_comments_contract | contract_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- contract_id -> contracts -> id | Constraint=fk_contract_comments_contract
-- user_id -> users -> id | Constraint=fk_contract_comments_user


-- ========================================
-- Object: contract_contacts
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `contract_contacts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `contract_id` bigint(20) unsigned NOT NULL,
  `contact_role` varchar(120) NOT NULL,
  `full_name` varchar(150) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_contract_contacts_contract` (`contract_id`),
  CONSTRAINT `fk_contract_contacts_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- contract_id | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- contact_role | varchar(120) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- full_name | varchar(150) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- phone | varchar(50) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- sort_order | int(11) | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- idx_contract_contacts_contract | contract_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- contract_id -> contracts -> id | Constraint=fk_contract_contacts_contract


-- ========================================
-- Object: contract_documents
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `contract_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `contract_id` bigint(20) unsigned NOT NULL,
  `file_name` varchar(100) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `mime_type` varchar(120) NOT NULL,
  `file_size` int(10) unsigned NOT NULL DEFAULT 0,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_contract_documents_contract` (`contract_id`),
  KEY `fk_contract_documents_user` (`uploaded_by`),
  CONSTRAINT `fk_contract_documents_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_contract_documents_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- contract_id | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- file_name | varchar(100) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- original_name | varchar(255) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- mime_type | varchar(120) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- file_size | int(10) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- uploaded_by | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- fk_contract_documents_user | uploaded_by | Unique=NO | Sequence=1
-- idx_contract_documents_contract | contract_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- contract_id -> contracts -> id | Constraint=fk_contract_documents_contract
-- uploaded_by -> users -> id | Constraint=fk_contract_documents_user


-- ========================================
-- Object: contract_followups
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `contract_followups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `contract_id` bigint(20) unsigned NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `visit_date` date DEFAULT NULL,
  `report` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_contract_followups_contract` (`contract_id`),
  KEY `fk_contract_followups_user` (`user_id`),
  CONSTRAINT `fk_contract_followups_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_contract_followups_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- contract_id | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- user_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- visit_date | date | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- report | text | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- fk_contract_followups_user | user_id | Unique=NO | Sequence=1
-- idx_contract_followups_contract | contract_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- contract_id -> contracts -> id | Constraint=fk_contract_followups_contract
-- user_id -> users -> id | Constraint=fk_contract_followups_user


-- ========================================
-- Object: contract_photos
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `contract_photos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `contract_id` bigint(20) unsigned NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `mime_type` varchar(100) NOT NULL,
  `file_size` int(10) unsigned NOT NULL DEFAULT 0,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_contract_photos_contract` (`contract_id`),
  KEY `fk_contract_photos_user` (`uploaded_by`),
  CONSTRAINT `fk_contract_photos_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_contract_photos_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- contract_id | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- file_path | varchar(500) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- original_name | varchar(255) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- mime_type | varchar(100) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- file_size | int(10) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- uploaded_by | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- fk_contract_photos_user | uploaded_by | Unique=NO | Sequence=1
-- idx_contract_photos_contract | contract_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- contract_id -> contracts -> id | Constraint=fk_contract_photos_contract
-- uploaded_by -> users -> id | Constraint=fk_contract_photos_user


-- ========================================
-- Object: contract_renewals
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `contract_renewals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `contract_id` bigint(20) unsigned NOT NULL,
  `renewal_no` int(10) unsigned NOT NULL,
  `snapshot_json` longtext NOT NULL,
  `old_start_date` date DEFAULT NULL,
  `old_end_date` date DEFAULT NULL,
  `new_start_date` date NOT NULL,
  `new_end_date` date NOT NULL,
  `change_summary` text DEFAULT NULL,
  `renewed_by` int(11) DEFAULT NULL,
  `renewed_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_contract_renewal_no` (`contract_id`,`renewal_no`),
  KEY `idx_contract_renewals_contract` (`contract_id`),
  KEY `fk_contract_renewals_user` (`renewed_by`),
  CONSTRAINT `fk_contract_renewals_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_contract_renewals_user` FOREIGN KEY (`renewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- contract_id | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- renewal_no | int(10) unsigned | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- snapshot_json | longtext | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- old_start_date | date | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- old_end_date | date | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- new_start_date | date | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- new_end_date | date | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- change_summary | text | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- renewed_by | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- renewed_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- fk_contract_renewals_user | renewed_by | Unique=NO | Sequence=1
-- idx_contract_renewals_contract | contract_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_contract_renewal_no | contract_id | Unique=YES | Sequence=1
-- uq_contract_renewal_no | renewal_no | Unique=YES | Sequence=2

-- Foreign Keys:
-- contract_id -> contracts -> id | Constraint=fk_contract_renewals_contract
-- renewed_by -> users -> id | Constraint=fk_contract_renewals_user


-- ========================================
-- Object: customers_tb
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `customers_tb` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_name` varchar(100) NOT NULL,
  `customer_phone_number` varchar(20) DEFAULT NULL,
  `gender` enum('آقا','خانم','نامشخص') DEFAULT 'نامشخص',
  `age_group` enum('جوان','میانسال','کهنسال','نامشخص') DEFAULT 'نامشخص',
  `organization_id` int(11) DEFAULT NULL,
  `contract_id` bigint(20) unsigned DEFAULT NULL,
  `organization_name_snapshot` varchar(190) DEFAULT NULL,
  `customer_branch_id` int(11) DEFAULT NULL,
  `region_id` int(11) DEFAULT NULL,
  `city_id` int(11) DEFAULT NULL,
  `information_source_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  `nationalCode` varchar(11) DEFAULT NULL,
  `customer_address` varchar(250) DEFAULT NULL,
  `customer_official_position` varchar(100) DEFAULT NULL,
  `customer_description` varchar(250) DEFAULT NULL,
  `visit_reason_id` int(11) DEFAULT NULL,
  `visit_result_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `phone_number` (`customer_phone_number`),
  KEY `fk_customer_organization` (`organization_id`),
  KEY `fk_customer_branch` (`customer_branch_id`),
  KEY `fk_customer_info_source` (`information_source_id`),
  KEY `fk_customer_created_by` (`created_by`),
  KEY `idx_customers_region` (`region_id`),
  KEY `idx_customers_city` (`city_id`),
  KEY `idx_customers_visit_reason` (`visit_reason_id`),
  KEY `idx_customers_visit_result` (`visit_result_id`),
  KEY `idx_customers_contract_id` (`contract_id`),
  CONSTRAINT `fk_customer_branch` FOREIGN KEY (`customer_branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_customer_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_customer_info_source` FOREIGN KEY (`information_source_id`) REFERENCES `information_sources` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_customer_organization` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_customers_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_customers_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_customers_region` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_customers_visit_reason` FOREIGN KEY (`visit_reason_id`) REFERENCES `visit_reasons` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_customers_visit_result` FOREIGN KEY (`visit_result_id`) REFERENCES `visit_results` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=345 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- customer_name | varchar(100) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- customer_phone_number | varchar(20) | Nullable=YES | Key=UNI | Default='NULL' | Extra= | Comment=
-- gender | enum('آقا','خانم','نامشخص') | Nullable=YES | Key= | Default='\'نامشخص\'' | Extra= | Comment=
-- age_group | enum('جوان','میانسال','کهنسال','نامشخص') | Nullable=YES | Key= | Default='\'نامشخص\'' | Extra= | Comment=
-- organization_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- contract_id | bigint(20) unsigned | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- organization_name_snapshot | varchar(190) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- customer_branch_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- region_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- city_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- information_source_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- created_by | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=YES | Key= | Default='current_timestamp()' | Extra= | Comment=
-- deleted_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- nationalCode | varchar(11) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- customer_address | varchar(250) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- customer_official_position | varchar(100) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- customer_description | varchar(250) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- visit_reason_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- visit_result_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=

-- Indexes:
-- fk_customer_branch | customer_branch_id | Unique=NO | Sequence=1
-- fk_customer_created_by | created_by | Unique=NO | Sequence=1
-- fk_customer_info_source | information_source_id | Unique=NO | Sequence=1
-- fk_customer_organization | organization_id | Unique=NO | Sequence=1
-- idx_customers_city | city_id | Unique=NO | Sequence=1
-- idx_customers_contract_id | contract_id | Unique=NO | Sequence=1
-- idx_customers_region | region_id | Unique=NO | Sequence=1
-- idx_customers_visit_reason | visit_reason_id | Unique=NO | Sequence=1
-- idx_customers_visit_result | visit_result_id | Unique=NO | Sequence=1
-- phone_number | customer_phone_number | Unique=YES | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- city_id -> cities -> id | Constraint=fk_customers_city
-- contract_id -> contracts -> id | Constraint=fk_customers_contract
-- region_id -> regions -> id | Constraint=fk_customers_region
-- visit_reason_id -> visit_reasons -> id | Constraint=fk_customers_visit_reason
-- visit_result_id -> visit_results -> id | Constraint=fk_customers_visit_result
-- customer_branch_id -> branches -> id | Constraint=fk_customer_branch
-- created_by -> users -> id | Constraint=fk_customer_created_by
-- information_source_id -> information_sources -> id | Constraint=fk_customer_info_source
-- organization_id -> organizations -> id | Constraint=fk_customer_organization


-- ========================================
-- Object: customer_form_fields
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `customer_form_fields` (
  `field_key` varchar(40) NOT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `is_required` tinyint(1) NOT NULL DEFAULT 0,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`field_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- field_key | varchar(40) | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=
-- is_enabled | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=
-- is_required | tinyint(1) | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- updated_by | int(11) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- updated_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra=on update current_timestamp() | Comment=

-- Indexes:
-- PRIMARY | field_key | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: customer_organization_contract_migration_map
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `customer_organization_contract_migration_map` (
  `organization_id` int(11) NOT NULL,
  `organization_name` varchar(190) NOT NULL,
  `contract_id` bigint(20) unsigned DEFAULT NULL,
  `match_status` enum('matched','unmatched','manual_review') NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`organization_id`),
  KEY `idx_customer_org_contract_map_contract` (`contract_id`),
  KEY `idx_customer_org_contract_map_status` (`match_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- organization_id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=
-- organization_name | varchar(190) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- contract_id | bigint(20) unsigned | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- match_status | enum('matched','unmatched','manual_review') | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- idx_customer_org_contract_map_contract | contract_id | Unique=NO | Sequence=1
-- idx_customer_org_contract_map_status | match_status | Unique=NO | Sequence=1
-- PRIMARY | organization_id | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: dashboards
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `dashboards` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(80) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `widgets_json` longtext NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 100,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dashboards_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- id | int(10) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- slug | varchar(80) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- title | varchar(150) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- description | varchar(500) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- widgets_json | longtext | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- sort_order | int(11) | Nullable=NO | Key= | Default='100' | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=
-- created_by | int(11) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- updated_by | int(11) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- updated_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra=on update current_timestamp() | Comment=

-- Indexes:
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_dashboards_slug | slug | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: dashboard_roles
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `dashboard_roles` (
  `dashboard_id` int(10) unsigned NOT NULL,
  `role_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`dashboard_id`,`role_id`),
  KEY `idx_dashboard_roles_role` (`role_id`),
  CONSTRAINT `fk_dashboard_roles_dashboard` FOREIGN KEY (`dashboard_id`) REFERENCES `dashboards` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dashboard_roles_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- dashboard_id | int(10) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=
-- role_id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- idx_dashboard_roles_role | role_id | Unique=NO | Sequence=1
-- PRIMARY | dashboard_id | Unique=YES | Sequence=1
-- PRIMARY | role_id | Unique=YES | Sequence=2

-- Foreign Keys:
-- dashboard_id -> dashboards -> id | Constraint=fk_dashboard_roles_dashboard
-- role_id -> roles -> id | Constraint=fk_dashboard_roles_role


-- ========================================
-- Object: events
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `creator_user_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `event_type` varchar(80) DEFAULT NULL,
  `occurred_at` datetime NOT NULL,
  `description` mediumtext DEFAULT NULL,
  `location_text` varchar(255) DEFAULT NULL,
  `region_id` int(11) DEFAULT NULL,
  `branch_id` int(11) DEFAULT NULL,
  `unit_id` int(11) DEFAULT NULL,
  `contract_id` bigint(20) unsigned DEFAULT NULL,
  `deleted_by` int(11) DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_events_creator_date` (`creator_user_id`,`occurred_at`),
  KEY `idx_events_branch_date` (`branch_id`,`occurred_at`),
  KEY `idx_events_region_date` (`region_id`,`occurred_at`),
  KEY `idx_events_unit_date` (`unit_id`,`occurred_at`),
  KEY `fk_events_deleted_by` (`deleted_by`),
  KEY `idx_events_contract_date` (`contract_id`,`occurred_at`),
  CONSTRAINT `fk_events_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_events_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_events_creator` FOREIGN KEY (`creator_user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_events_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_events_region` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_events_unit` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- creator_user_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- title | varchar(200) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- event_type | varchar(80) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- occurred_at | datetime | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- description | mediumtext | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- location_text | varchar(255) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- region_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- branch_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- unit_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- contract_id | bigint(20) unsigned | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- deleted_by | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- deleted_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- updated_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra=on update current_timestamp() | Comment=

-- Indexes:
-- fk_events_deleted_by | deleted_by | Unique=NO | Sequence=1
-- idx_events_branch_date | branch_id | Unique=NO | Sequence=1
-- idx_events_branch_date | occurred_at | Unique=NO | Sequence=2
-- idx_events_contract_date | contract_id | Unique=NO | Sequence=1
-- idx_events_contract_date | occurred_at | Unique=NO | Sequence=2
-- idx_events_creator_date | creator_user_id | Unique=NO | Sequence=1
-- idx_events_creator_date | occurred_at | Unique=NO | Sequence=2
-- idx_events_region_date | region_id | Unique=NO | Sequence=1
-- idx_events_region_date | occurred_at | Unique=NO | Sequence=2
-- idx_events_unit_date | unit_id | Unique=NO | Sequence=1
-- idx_events_unit_date | occurred_at | Unique=NO | Sequence=2
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- branch_id -> branches -> id | Constraint=fk_events_branch
-- contract_id -> contracts -> id | Constraint=fk_events_contract
-- creator_user_id -> users -> id | Constraint=fk_events_creator
-- deleted_by -> users -> id | Constraint=fk_events_deleted_by
-- region_id -> regions -> id | Constraint=fk_events_region
-- unit_id -> units -> id | Constraint=fk_events_unit


-- ========================================
-- Object: event_history
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `event_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint(20) unsigned NOT NULL,
  `actor_user_id` int(11) NOT NULL,
  `action` varchar(80) NOT NULL,
  `before_data` longtext DEFAULT NULL,
  `after_data` longtext DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_event_history_event_date` (`event_id`,`created_at`),
  KEY `idx_event_history_actor` (`actor_user_id`,`created_at`),
  CONSTRAINT `fk_event_history_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_event_history_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- event_id | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- actor_user_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- action | varchar(80) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- before_data | longtext | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- after_data | longtext | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- reason | text | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- idx_event_history_actor | actor_user_id | Unique=NO | Sequence=1
-- idx_event_history_actor | created_at | Unique=NO | Sequence=2
-- idx_event_history_event_date | event_id | Unique=NO | Sequence=1
-- idx_event_history_event_date | created_at | Unique=NO | Sequence=2
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- actor_user_id -> users -> id | Constraint=fk_event_history_actor
-- event_id -> events -> id | Constraint=fk_event_history_event


-- ========================================
-- Object: event_participants
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `event_participants` (
  `event_id` bigint(20) unsigned NOT NULL,
  `user_id` int(11) NOT NULL,
  `added_by` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`event_id`,`user_id`),
  KEY `idx_event_participants_user` (`user_id`,`event_id`),
  KEY `fk_event_participants_added_by` (`added_by`),
  CONSTRAINT `fk_event_participants_added_by` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_event_participants_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_event_participants_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- event_id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=
-- user_id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=
-- added_by | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- fk_event_participants_added_by | added_by | Unique=NO | Sequence=1
-- idx_event_participants_user | user_id | Unique=NO | Sequence=1
-- idx_event_participants_user | event_id | Unique=NO | Sequence=2
-- PRIMARY | event_id | Unique=YES | Sequence=1
-- PRIMARY | user_id | Unique=YES | Sequence=2

-- Foreign Keys:
-- added_by -> users -> id | Constraint=fk_event_participants_added_by
-- event_id -> events -> id | Constraint=fk_event_participants_event
-- user_id -> users -> id | Constraint=fk_event_participants_user


-- ========================================
-- Object: event_tasks
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `event_tasks` (
  `event_id` bigint(20) unsigned NOT NULL,
  `task_id` bigint(20) unsigned NOT NULL,
  `linked_by` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`event_id`,`task_id`),
  KEY `idx_event_tasks_task` (`task_id`),
  KEY `fk_event_tasks_linked_by` (`linked_by`),
  CONSTRAINT `fk_event_tasks_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_event_tasks_linked_by` FOREIGN KEY (`linked_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_event_tasks_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- event_id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=
-- task_id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=
-- linked_by | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- fk_event_tasks_linked_by | linked_by | Unique=NO | Sequence=1
-- idx_event_tasks_task | task_id | Unique=NO | Sequence=1
-- PRIMARY | event_id | Unique=YES | Sequence=1
-- PRIMARY | task_id | Unique=YES | Sequence=2

-- Foreign Keys:
-- event_id -> events -> id | Constraint=fk_event_tasks_event
-- linked_by -> users -> id | Constraint=fk_event_tasks_linked_by
-- task_id -> tasks -> id | Constraint=fk_event_tasks_task


-- ========================================
-- Object: inbound_call_sms_log
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `inbound_call_sms_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `central_call_id` bigint(20) unsigned NOT NULL,
  `source_server_id` int(10) unsigned NOT NULL,
  `branch_id` int(11) NOT NULL,
  `template_id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `phone` varchar(15) NOT NULL,
  `status` enum('pending','processing','sent','failed') NOT NULL DEFAULT 'pending',
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `sms_message_id` int(11) DEFAULT NULL,
  `error` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `claimed_at` datetime DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_inbound_sms_template_phone` (`template_id`,`phone`),
  KEY `idx_inbound_sms_status` (`status`,`id`),
  KEY `idx_inbound_sms_call` (`central_call_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- central_call_id | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- source_server_id | int(10) unsigned | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- branch_id | int(11) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- template_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- customer_id | int(11) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- phone | varchar(15) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- status | enum('pending','processing','sent','failed') | Nullable=NO | Key=MUL | Default='\'pending\'' | Extra= | Comment=
-- attempts | tinyint(3) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- sms_message_id | int(11) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- error | varchar(255) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- claimed_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- processed_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=

-- Indexes:
-- idx_inbound_sms_call | central_call_id | Unique=NO | Sequence=1
-- idx_inbound_sms_status | status | Unique=NO | Sequence=1
-- idx_inbound_sms_status | id | Unique=NO | Sequence=2
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_inbound_sms_template_phone | template_id | Unique=YES | Sequence=1
-- uq_inbound_sms_template_phone | phone | Unique=YES | Sequence=2

-- Foreign Keys:


-- ========================================
-- Object: inbound_call_sms_settings
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `inbound_call_sms_settings` (
  `id` tinyint(3) unsigned NOT NULL,
  `default_sms_account_id` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | tinyint(3) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=
-- default_sms_account_id | int(11) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- updated_by | int(11) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- updated_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra=on update current_timestamp() | Comment=

-- Indexes:
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: information_sources
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `information_sources` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `source_name` varchar(100) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `source_name` (`source_name`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- source_name | varchar(100) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=

-- Indexes:
-- PRIMARY | id | Unique=YES | Sequence=1
-- source_name | source_name | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: links
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `links` (
  `id` int(10) unsigned NOT NULL,
  `title` varchar(100) NOT NULL,
  `user_id` int(11) NOT NULL,
  `unit_id` int(11) DEFAULT NULL,
  `original_url` text NOT NULL,
  `short_code` varchar(20) NOT NULL,
  `clicks` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `expire_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(10) unsigned | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- title | varchar(100) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- user_id | int(11) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- unit_id | int(11) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- original_url | text | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- short_code | varchar(20) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- clicks | int(11) | Nullable=YES | Key= | Default='0' | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=YES | Key= | Default='1' | Extra= | Comment=
-- expire_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | timestamp | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:

-- Foreign Keys:


-- ========================================
-- Object: logs
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `old_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `new_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `browser_info` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `section` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `section_id` int(11) NOT NULL,
  `status` enum('success','fail') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'success',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1522 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- user_id | int(11) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- action | varchar(100) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- description | text | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- old_data | longtext | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- new_data | longtext | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- ip_address | varchar(45) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- browser_info | varchar(255) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- section | varchar(100) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- section_id | int(11) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- status | enum('success','fail') | Nullable=YES | Key= | Default='\'success\'' | Extra= | Comment=
-- created_at | timestamp | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: normalized_calls
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `normalized_calls` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `linkedid` varchar(100) NOT NULL,
  `disposition` varchar(20) DEFAULT NULL,
  `calldate` datetime DEFAULT NULL,
  `src` varchar(100) DEFAULT NULL,
  `dst` varchar(100) DEFAULT NULL,
  `did` varchar(100) DEFAULT NULL,
  `queue` varchar(20) DEFAULT NULL,
  `call_type` varchar(20) DEFAULT NULL,
  `duration` int(10) unsigned DEFAULT 0,
  `billsec` int(11) NOT NULL DEFAULT 0,
  `version` int(10) unsigned NOT NULL DEFAULT 1,
  `pushed_version` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_linkedid` (`linkedid`),
  KEY `idx_calldate` (`calldate`),
  KEY `idx_src` (`src`),
  KEY `idx_dst` (`dst`),
  KEY `idx_did` (`did`)
) ENGINE=InnoDB AUTO_INCREMENT=1072 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- linkedid | varchar(100) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- disposition | varchar(20) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- calldate | datetime | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- src | varchar(100) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- dst | varchar(100) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- did | varchar(100) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- queue | varchar(20) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- call_type | varchar(20) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- duration | int(10) unsigned | Nullable=YES | Key= | Default='0' | Extra= | Comment=
-- billsec | int(11) | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- version | int(10) unsigned | Nullable=NO | Key= | Default='1' | Extra= | Comment=
-- pushed_version | int(10) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=

-- Indexes:
-- idx_calldate | calldate | Unique=NO | Sequence=1
-- idx_did | did | Unique=NO | Sequence=1
-- idx_dst | dst | Unique=NO | Sequence=1
-- idx_src | src | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1
-- uk_linkedid | linkedid | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: orders_tb
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `orders_tb` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_branch_id` int(11) DEFAULT NULL,
  `product_ids` text DEFAULT NULL,
  `order_status_id` int(11) DEFAULT NULL,
  `order_description` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `product_search_text` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_order_customer` (`customer_id`),
  KEY `fk_order_status` (`order_status_id`),
  KEY `fk_order_category` (`category_id`),
  KEY `fk_orders_created_by` (`created_by`),
  KEY `fk_orders_created_branch` (`created_branch_id`),
  CONSTRAINT `fk_order_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_order_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers_tb` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_order_status` FOREIGN KEY (`order_status_id`) REFERENCES `order_statuses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_orders_created_branch` FOREIGN KEY (`created_branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_orders_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=174 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- customer_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- created_by | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- created_branch_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- product_ids | text | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- order_status_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- order_description | text | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=YES | Key= | Default='current_timestamp()' | Extra= | Comment=
-- deleted_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- category_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- product_search_text | text | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=

-- Indexes:
-- fk_orders_created_branch | created_branch_id | Unique=NO | Sequence=1
-- fk_orders_created_by | created_by | Unique=NO | Sequence=1
-- fk_order_category | category_id | Unique=NO | Sequence=1
-- fk_order_customer | customer_id | Unique=NO | Sequence=1
-- fk_order_status | order_status_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- created_branch_id -> branches -> id | Constraint=fk_orders_created_branch
-- created_by -> users -> id | Constraint=fk_orders_created_by
-- category_id -> categories -> id | Constraint=fk_order_category
-- customer_id -> customers_tb -> id | Constraint=fk_order_customer
-- order_status_id -> order_statuses -> id | Constraint=fk_order_status


-- ========================================
-- Object: order_statuses
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `order_statuses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `status_name` varchar(50) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `status_name` (`status_name`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- status_name | varchar(50) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=

-- Indexes:
-- PRIMARY | id | Unique=YES | Sequence=1
-- status_name | status_name | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: organizations
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `organizations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `organization_name` varchar(100) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `organization_name` (`organization_name`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- organization_name | varchar(100) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=

-- Indexes:
-- organization_name | organization_name | Unique=YES | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: permissions
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `permissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `permissions_name` varchar(100) NOT NULL,
  `permissions_slug` varchar(100) NOT NULL,
  `permissions_module` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_slug` (`permissions_slug`)
) ENGINE=InnoDB AUTO_INCREMENT=78 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- permissions_name | varchar(100) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- permissions_slug | varchar(100) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- permissions_module | varchar(50) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=

-- Indexes:
-- permissions_slug | permissions_slug | Unique=YES | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: phone_extensions
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `phone_extensions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `source_server_id` int(10) unsigned NOT NULL,
  `branch_id` int(11) NOT NULL,
  `extension` varchar(20) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `extension_type` enum('SALES','CallCenter','OTHER') NOT NULL DEFAULT 'OTHER',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_server_extension` (`source_server_id`,`extension`),
  KEY `idx_branch` (`branch_id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_extension` (`extension`),
  KEY `idx_source_server` (`source_server_id`),
  CONSTRAINT `fk_phone_extensions_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_phone_extensions_source_server` FOREIGN KEY (`source_server_id`) REFERENCES `source_servers` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_phone_extensions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- source_server_id | int(10) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- branch_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- extension | varchar(20) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- user_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- extension_type | enum('SALES','CallCenter','OTHER') | Nullable=NO | Key= | Default='\'OTHER\'' | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- updated_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra=on update current_timestamp() | Comment=

-- Indexes:
-- idx_branch | branch_id | Unique=NO | Sequence=1
-- idx_extension | extension | Unique=NO | Sequence=1
-- idx_source_server | source_server_id | Unique=NO | Sequence=1
-- idx_user | user_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_server_extension | source_server_id | Unique=YES | Sequence=1
-- uq_server_extension | extension | Unique=YES | Sequence=2

-- Foreign Keys:
-- branch_id -> branches -> id | Constraint=fk_phone_extensions_branch
-- source_server_id -> source_servers -> id | Constraint=fk_phone_extensions_source_server
-- user_id -> users -> id | Constraint=fk_phone_extensions_user


-- ========================================
-- Object: phone_queues
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `phone_queues` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `source_server_id` int(10) unsigned NOT NULL,
  `branch_id` int(11) NOT NULL,
  `queue_number` varchar(20) NOT NULL,
  `queue_name` varchar(100) DEFAULT NULL,
  `queue_type` enum('SALES','CallCenter','OTHER') NOT NULL DEFAULT 'SALES',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_server_queue` (`source_server_id`,`queue_number`),
  KEY `idx_branch` (`branch_id`),
  KEY `idx_source_server` (`source_server_id`),
  CONSTRAINT `fk_phone_queue_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_phone_queues_source_server` FOREIGN KEY (`source_server_id`) REFERENCES `source_servers` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- source_server_id | int(10) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- branch_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- queue_number | varchar(20) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- queue_name | varchar(100) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- queue_type | enum('SALES','CallCenter','OTHER') | Nullable=NO | Key= | Default='\'SALES\'' | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- updated_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra=on update current_timestamp() | Comment=

-- Indexes:
-- idx_branch | branch_id | Unique=NO | Sequence=1
-- idx_source_server | source_server_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_server_queue | source_server_id | Unique=YES | Sequence=1
-- uq_server_queue | queue_number | Unique=YES | Sequence=2

-- Foreign Keys:
-- source_server_id -> source_servers -> id | Constraint=fk_phone_queues_source_server
-- branch_id -> branches -> id | Constraint=fk_phone_queue_branch


-- ========================================
-- Object: phone_queue_extensions
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `phone_queue_extensions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue_id` bigint(20) unsigned NOT NULL,
  `extension_id` bigint(20) unsigned NOT NULL,
  `priority` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_queue_extension` (`queue_id`,`extension_id`),
  KEY `idx_queue` (`queue_id`),
  KEY `idx_extension` (`extension_id`),
  CONSTRAINT `fk_queue_extensions_extension` FOREIGN KEY (`extension_id`) REFERENCES `phone_extensions` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_queue_extensions_queue` FOREIGN KEY (`queue_id`) REFERENCES `phone_queues` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- queue_id | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- extension_id | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- priority | int(11) | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- idx_extension | extension_id | Unique=NO | Sequence=1
-- idx_queue | queue_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_queue_extension | queue_id | Unique=YES | Sequence=1
-- uq_queue_extension | extension_id | Unique=YES | Sequence=2

-- Foreign Keys:
-- extension_id -> phone_extensions -> id | Constraint=fk_queue_extensions_extension
-- queue_id -> phone_queues -> id | Constraint=fk_queue_extensions_queue


-- ========================================
-- Object: products
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_name` varchar(100) NOT NULL,
  `product_description` text DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_product_name` (`product_name`),
  KEY `fk_product_category` (`category_id`),
  CONSTRAINT `fk_product_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=430 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- product_name | varchar(100) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- product_description | text | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- category_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=

-- Indexes:
-- fk_product_category | category_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1
-- uk_product_name | product_name | Unique=YES | Sequence=1

-- Foreign Keys:
-- category_id -> categories -> id | Constraint=fk_product_category


-- ========================================
-- Object: publish_targets
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `publish_targets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `tracking_code` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_publish_targets_name` (`name`),
  UNIQUE KEY `uq_publish_targets_tracking_code` (`tracking_code`),
  KEY `idx_publish_targets_tracking_code` (`tracking_code`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- name | varchar(100) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- tracking_code | varchar(50) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- description | varchar(255) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_by | int(11) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- idx_publish_targets_tracking_code | tracking_code | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_publish_targets_name | name | Unique=YES | Sequence=1
-- uq_publish_targets_tracking_code | tracking_code | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: regions
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `regions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- name | varchar(100) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=

-- Indexes:
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: roles
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role_name` varchar(50) NOT NULL,
  `role_slug` varchar(50) NOT NULL,
  `unit_id` int(11) DEFAULT NULL,
  `parent_role_id` int(11) DEFAULT 1,
  `permissions_version` int(11) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_slug` (`role_slug`) USING BTREE,
  KEY `fk_role_unit` (`unit_id`),
  KEY `fk_role_parent` (`parent_role_id`),
  CONSTRAINT `fk_role_parent` FOREIGN KEY (`parent_role_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_role_unit` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- role_name | varchar(50) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- role_slug | varchar(50) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- unit_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- parent_role_id | int(11) | Nullable=YES | Key=MUL | Default='1' | Extra= | Comment=
-- permissions_version | int(11) | Nullable=NO | Key= | Default='1' | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=

-- Indexes:
-- fk_role_parent | parent_role_id | Unique=NO | Sequence=1
-- fk_role_unit | unit_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1
-- role_slug | role_slug | Unique=YES | Sequence=1

-- Foreign Keys:
-- parent_role_id -> roles -> id | Constraint=fk_role_parent
-- unit_id -> units -> id | Constraint=fk_role_unit


-- ========================================
-- Object: role_permissions
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `role_permissions` (
  `role_id` int(11) NOT NULL,
  `permission_id` int(11) NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `permission_id` (`permission_id`),
  CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- role_id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=
-- permission_id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=

-- Indexes:
-- permission_id | permission_id | Unique=NO | Sequence=1
-- PRIMARY | role_id | Unique=YES | Sequence=1
-- PRIMARY | permission_id | Unique=YES | Sequence=2

-- Foreign Keys:
-- role_id -> roles -> id | Constraint=role_permissions_ibfk_1
-- permission_id -> permissions -> id | Constraint=role_permissions_ibfk_2


-- ========================================
-- Object: sms_bulk_dispatches
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `sms_bulk_dispatches` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `organization_id` int(11) DEFAULT NULL,
  `region_id` int(11) DEFAULT NULL,
  `description` varchar(500) DEFAULT NULL,
  `panel_id` int(11) NOT NULL,
  `sms_account_id` int(11) NOT NULL,
  `sender_number_id` int(11) DEFAULT NULL,
  `sender_number` varchar(32) NOT NULL,
  `send_method` enum('file','webservice') NOT NULL,
  `message_text` text NOT NULL,
  `send_description` varchar(500) DEFAULT NULL,
  `message_char_count` int(10) unsigned NOT NULL DEFAULT 0,
  `message_segments` smallint(5) unsigned NOT NULL DEFAULT 1,
  `unit_segment_price` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `estimated_cost` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `send_mode` enum('immediate','scheduled') NOT NULL DEFAULT 'immediate',
  `recipient_range_start` int(10) unsigned DEFAULT NULL,
  `recipient_range_end` int(10) unsigned DEFAULT NULL,
  `status` enum('draft','queued','processing','submitted','checking','completed','partial','failed','cancelled','unknown') NOT NULL DEFAULT 'draft',
  `provider_bulk_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`provider_bulk_ids`)),
  `recipient_count` int(10) unsigned NOT NULL DEFAULT 0,
  `recipient_start` int(10) unsigned DEFAULT NULL,
  `recipient_end` int(10) unsigned DEFAULT NULL,
  `valid_count` int(10) unsigned NOT NULL DEFAULT 0,
  `invalid_count` int(10) unsigned NOT NULL DEFAULT 0,
  `duplicate_count` int(10) unsigned NOT NULL DEFAULT 0,
  `submitted_count` int(10) unsigned NOT NULL DEFAULT 0,
  `delivered_count` int(10) unsigned NOT NULL DEFAULT 0,
  `failed_count` int(10) unsigned NOT NULL DEFAULT 0,
  `blacklisted_count` int(10) unsigned NOT NULL DEFAULT 0,
  `unknown_count` int(10) unsigned NOT NULL DEFAULT 0,
  `scheduled_at` datetime DEFAULT NULL,
  `started_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `retry_of_dispatch_id` bigint(20) DEFAULT NULL,
  `last_report_sync_at` datetime DEFAULT NULL,
  `last_error` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sms_bulk_dispatch_status_created` (`status`,`created_at`),
  KEY `idx_sms_bulk_dispatch_org_created` (`organization_id`,`created_at`),
  KEY `idx_sms_bulk_dispatch_account` (`sms_account_id`),
  KEY `idx_sms_bulk_dispatch_retry` (`retry_of_dispatch_id`),
  KEY `fk_sms_bulk_dispatch_panel` (`panel_id`),
  KEY `fk_sms_bulk_dispatch_sender_number` (`sender_number_id`),
  KEY `idx_sms_bulk_dispatch_region_created` (`region_id`,`created_at`),
  CONSTRAINT `fk_sms_bulk_dispatch_account` FOREIGN KEY (`sms_account_id`) REFERENCES `sms_panel_accounts` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_sms_bulk_dispatch_organization` FOREIGN KEY (`organization_id`) REFERENCES `sms_bulk_organizations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_sms_bulk_dispatch_panel` FOREIGN KEY (`panel_id`) REFERENCES `sms_panels` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_sms_bulk_dispatch_region` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_sms_bulk_dispatch_retry` FOREIGN KEY (`retry_of_dispatch_id`) REFERENCES `sms_bulk_dispatches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_sms_bulk_dispatch_sender_number` FOREIGN KEY (`sender_number_id`) REFERENCES `sms_numbers` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- id | bigint(20) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- organization_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- region_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- description | varchar(500) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- panel_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- sms_account_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- sender_number_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- sender_number | varchar(32) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- send_method | enum('file','webservice') | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- message_text | text | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- send_description | varchar(500) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- message_char_count | int(10) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- message_segments | smallint(5) unsigned | Nullable=NO | Key= | Default='1' | Extra= | Comment=
-- unit_segment_price | decimal(18,4) | Nullable=NO | Key= | Default='0.0000' | Extra= | Comment=
-- estimated_cost | decimal(18,4) | Nullable=NO | Key= | Default='0.0000' | Extra= | Comment=
-- send_mode | enum('immediate','scheduled') | Nullable=NO | Key= | Default='\'immediate\'' | Extra= | Comment=
-- recipient_range_start | int(10) unsigned | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- recipient_range_end | int(10) unsigned | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- status | enum('draft','queued','processing','submitted','checking','completed','partial','failed','cancelled','unknown') | Nullable=NO | Key=MUL | Default='\'draft\'' | Extra= | Comment=
-- provider_bulk_ids | longtext | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- recipient_count | int(10) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- recipient_start | int(10) unsigned | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- recipient_end | int(10) unsigned | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- valid_count | int(10) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- invalid_count | int(10) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- duplicate_count | int(10) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- submitted_count | int(10) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- delivered_count | int(10) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- failed_count | int(10) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- blacklisted_count | int(10) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- unknown_count | int(10) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- scheduled_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- started_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- completed_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- retry_of_dispatch_id | bigint(20) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- last_report_sync_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- last_error | text | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_by | int(11) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | timestamp | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- updated_at | timestamp | Nullable=NO | Key= | Default='current_timestamp()' | Extra=on update current_timestamp() | Comment=

-- Indexes:
-- fk_sms_bulk_dispatch_panel | panel_id | Unique=NO | Sequence=1
-- fk_sms_bulk_dispatch_sender_number | sender_number_id | Unique=NO | Sequence=1
-- idx_sms_bulk_dispatch_account | sms_account_id | Unique=NO | Sequence=1
-- idx_sms_bulk_dispatch_org_created | organization_id | Unique=NO | Sequence=1
-- idx_sms_bulk_dispatch_org_created | created_at | Unique=NO | Sequence=2
-- idx_sms_bulk_dispatch_region_created | region_id | Unique=NO | Sequence=1
-- idx_sms_bulk_dispatch_region_created | created_at | Unique=NO | Sequence=2
-- idx_sms_bulk_dispatch_retry | retry_of_dispatch_id | Unique=NO | Sequence=1
-- idx_sms_bulk_dispatch_status_created | status | Unique=NO | Sequence=1
-- idx_sms_bulk_dispatch_status_created | created_at | Unique=NO | Sequence=2
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- sms_account_id -> sms_panel_accounts -> id | Constraint=fk_sms_bulk_dispatch_account
-- organization_id -> sms_bulk_organizations -> id | Constraint=fk_sms_bulk_dispatch_organization
-- panel_id -> sms_panels -> id | Constraint=fk_sms_bulk_dispatch_panel
-- region_id -> regions -> id | Constraint=fk_sms_bulk_dispatch_region
-- retry_of_dispatch_id -> sms_bulk_dispatches -> id | Constraint=fk_sms_bulk_dispatch_retry
-- sender_number_id -> sms_numbers -> id | Constraint=fk_sms_bulk_dispatch_sender_number


-- ========================================
-- Object: sms_bulk_message_reports
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `sms_bulk_message_reports` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `dispatch_id` bigint(20) NOT NULL,
  `queue_id` bigint(20) DEFAULT NULL,
  `bulk_number_id` int(11) DEFAULT NULL,
  `recipient_number` varchar(20) NOT NULL,
  `recipient_fullname` varchar(200) DEFAULT NULL,
  `message_text` text NOT NULL,
  `provider_bulk_id` varchar(190) DEFAULT NULL,
  `provider_reference` varchar(190) DEFAULT NULL,
  `status` enum('pending','processing','submitted','sent','delivered','failed','blacklisted','not_sent','invalid','unknown','cancelled') NOT NULL DEFAULT 'pending',
  `provider_status_code` varchar(64) DEFAULT NULL,
  `error_code` varchar(100) DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `segments` smallint(5) unsigned DEFAULT NULL,
  `cost` decimal(18,4) DEFAULT NULL,
  `attempt_count` smallint(5) unsigned NOT NULL DEFAULT 0,
  `provider_response` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`provider_response`)),
  `last_checked_at` datetime DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `delivered_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sms_bulk_report_dispatch_recipient` (`dispatch_id`,`recipient_number`),
  KEY `idx_sms_bulk_report_dispatch_status` (`dispatch_id`,`status`),
  KEY `idx_sms_bulk_report_provider_bulk` (`provider_bulk_id`),
  KEY `idx_sms_bulk_report_provider_reference` (`provider_reference`),
  KEY `idx_sms_bulk_report_recipient` (`recipient_number`),
  KEY `fk_sms_bulk_report_number` (`bulk_number_id`),
  KEY `idx_sms_bulk_report_queue` (`queue_id`),
  CONSTRAINT `fk_sms_bulk_report_dispatch` FOREIGN KEY (`dispatch_id`) REFERENCES `sms_bulk_dispatches` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_sms_bulk_report_number` FOREIGN KEY (`bulk_number_id`) REFERENCES `sms_bulk_numbers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_sms_bulk_report_queue` FOREIGN KEY (`queue_id`) REFERENCES `sms_bulk_queue` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- id | bigint(20) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- dispatch_id | bigint(20) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- queue_id | bigint(20) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- bulk_number_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- recipient_number | varchar(20) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- recipient_fullname | varchar(200) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- message_text | text | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- provider_bulk_id | varchar(190) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- provider_reference | varchar(190) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- status | enum('pending','processing','submitted','sent','delivered','failed','blacklisted','not_sent','invalid','unknown','cancelled') | Nullable=NO | Key= | Default='\'pending\'' | Extra= | Comment=
-- provider_status_code | varchar(64) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- error_code | varchar(100) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- error_message | text | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- segments | smallint(5) unsigned | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- cost | decimal(18,4) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- attempt_count | smallint(5) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- provider_response | longtext | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- last_checked_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- sent_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- delivered_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | timestamp | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- updated_at | timestamp | Nullable=NO | Key= | Default='current_timestamp()' | Extra=on update current_timestamp() | Comment=

-- Indexes:
-- fk_sms_bulk_report_number | bulk_number_id | Unique=NO | Sequence=1
-- idx_sms_bulk_report_dispatch_status | dispatch_id | Unique=NO | Sequence=1
-- idx_sms_bulk_report_dispatch_status | status | Unique=NO | Sequence=2
-- idx_sms_bulk_report_provider_bulk | provider_bulk_id | Unique=NO | Sequence=1
-- idx_sms_bulk_report_provider_reference | provider_reference | Unique=NO | Sequence=1
-- idx_sms_bulk_report_queue | queue_id | Unique=NO | Sequence=1
-- idx_sms_bulk_report_recipient | recipient_number | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_sms_bulk_report_dispatch_recipient | dispatch_id | Unique=YES | Sequence=1
-- uq_sms_bulk_report_dispatch_recipient | recipient_number | Unique=YES | Sequence=2

-- Foreign Keys:
-- dispatch_id -> sms_bulk_dispatches -> id | Constraint=fk_sms_bulk_report_dispatch
-- bulk_number_id -> sms_bulk_numbers -> id | Constraint=fk_sms_bulk_report_number
-- queue_id -> sms_bulk_queue -> id | Constraint=fk_sms_bulk_report_queue


-- ========================================
-- Object: sms_bulk_numbers
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `sms_bulk_numbers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `organization_id` int(11) NOT NULL,
  `region_id` int(11) NOT NULL,
  `city_id` int(11) DEFAULT NULL,
  `master_organization_id` int(11) DEFAULT NULL,
  `contract_id` bigint(20) unsigned DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `contact_status` enum('unchecked','in_club','no_data') NOT NULL DEFAULT 'unchecked',
  `contact_checked_at` datetime DEFAULT NULL,
  `phone_number` varchar(20) NOT NULL,
  `fullname` varchar(200) DEFAULT NULL,
  `gender` enum('آقا','خانم','نامشخص') DEFAULT 'نامشخص',
  `age_group` enum('جوان','میانسال','کهنسال','نامشخص') DEFAULT 'نامشخص',
  `normalized_phone` varchar(20) NOT NULL,
  `source` enum('manual','excel','import') NOT NULL DEFAULT 'manual',
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sms_bulk_numbers_org_phone` (`organization_id`,`normalized_phone`),
  KEY `idx_sms_bulk_numbers_phone` (`normalized_phone`),
  KEY `idx_sms_bulk_numbers_org_active` (`organization_id`,`is_active`),
  KEY `idx_sms_bulk_numbers_region_city` (`region_id`,`city_id`),
  KEY `idx_sms_bulk_numbers_customer` (`customer_id`),
  KEY `idx_sms_bulk_numbers_master_org` (`master_organization_id`),
  KEY `idx_sms_bulk_numbers_contact_status` (`contact_status`),
  KEY `fk_sms_bulk_numbers_city` (`city_id`),
  KEY `idx_sms_bulk_numbers_contract` (`contract_id`),
  CONSTRAINT `fk_sms_bulk_numbers_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_sms_bulk_numbers_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_sms_bulk_numbers_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers_tb` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_sms_bulk_numbers_master_org` FOREIGN KEY (`master_organization_id`) REFERENCES `organizations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_sms_bulk_numbers_organization` FOREIGN KEY (`organization_id`) REFERENCES `sms_bulk_organizations` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_sms_bulk_numbers_region` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=335 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- organization_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- region_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- city_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- master_organization_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- contract_id | bigint(20) unsigned | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- customer_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- contact_status | enum('unchecked','in_club','no_data') | Nullable=NO | Key=MUL | Default='\'unchecked\'' | Extra= | Comment=
-- contact_checked_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- phone_number | varchar(20) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- fullname | varchar(200) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- gender | enum('آقا','خانم','نامشخص') | Nullable=YES | Key= | Default='\'نامشخص\'' | Extra= | Comment=
-- age_group | enum('جوان','میانسال','کهنسال','نامشخص') | Nullable=YES | Key= | Default='\'نامشخص\'' | Extra= | Comment=
-- normalized_phone | varchar(20) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- source | enum('manual','excel','import') | Nullable=NO | Key= | Default='\'manual\'' | Extra= | Comment=
-- description | varchar(255) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=
-- created_by | int(11) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | timestamp | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- updated_at | timestamp | Nullable=NO | Key= | Default='current_timestamp()' | Extra=on update current_timestamp() | Comment=

-- Indexes:
-- fk_sms_bulk_numbers_city | city_id | Unique=NO | Sequence=1
-- idx_sms_bulk_numbers_contact_status | contact_status | Unique=NO | Sequence=1
-- idx_sms_bulk_numbers_contract | contract_id | Unique=NO | Sequence=1
-- idx_sms_bulk_numbers_customer | customer_id | Unique=NO | Sequence=1
-- idx_sms_bulk_numbers_master_org | master_organization_id | Unique=NO | Sequence=1
-- idx_sms_bulk_numbers_org_active | organization_id | Unique=NO | Sequence=1
-- idx_sms_bulk_numbers_org_active | is_active | Unique=NO | Sequence=2
-- idx_sms_bulk_numbers_phone | normalized_phone | Unique=NO | Sequence=1
-- idx_sms_bulk_numbers_region_city | region_id | Unique=NO | Sequence=1
-- idx_sms_bulk_numbers_region_city | city_id | Unique=NO | Sequence=2
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_sms_bulk_numbers_org_phone | organization_id | Unique=YES | Sequence=1
-- uq_sms_bulk_numbers_org_phone | normalized_phone | Unique=YES | Sequence=2

-- Foreign Keys:
-- city_id -> cities -> id | Constraint=fk_sms_bulk_numbers_city
-- contract_id -> contracts -> id | Constraint=fk_sms_bulk_numbers_contract
-- customer_id -> customers_tb -> id | Constraint=fk_sms_bulk_numbers_customer
-- master_organization_id -> organizations -> id | Constraint=fk_sms_bulk_numbers_master_org
-- organization_id -> sms_bulk_organizations -> id | Constraint=fk_sms_bulk_numbers_organization
-- region_id -> regions -> id | Constraint=fk_sms_bulk_numbers_region


-- ========================================
-- Object: sms_bulk_organizations
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `sms_bulk_organizations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `organization_name` varchar(190) NOT NULL,
  `region_id` int(11) NOT NULL,
  `city_id` int(11) DEFAULT NULL,
  `master_organization_id` int(11) DEFAULT NULL,
  `contract_id` bigint(20) unsigned DEFAULT NULL,
  `description` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sms_bulk_organizations_created_by` (`created_by`),
  KEY `idx_sms_bulk_organizations_region` (`region_id`),
  KEY `idx_sms_bulk_organizations_city` (`city_id`),
  KEY `idx_sms_bulk_organizations_master_org` (`master_organization_id`),
  KEY `idx_sms_bulk_organizations_contract` (`contract_id`),
  CONSTRAINT `fk_sms_bulk_organizations_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_sms_bulk_organizations_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_sms_bulk_organizations_master_org` FOREIGN KEY (`master_organization_id`) REFERENCES `organizations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_sms_bulk_organizations_region` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- organization_name | varchar(190) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- region_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- city_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- master_organization_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- contract_id | bigint(20) unsigned | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- description | varchar(500) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=
-- created_by | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- created_at | timestamp | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- updated_at | timestamp | Nullable=NO | Key= | Default='current_timestamp()' | Extra=on update current_timestamp() | Comment=

-- Indexes:
-- idx_sms_bulk_organizations_city | city_id | Unique=NO | Sequence=1
-- idx_sms_bulk_organizations_contract | contract_id | Unique=NO | Sequence=1
-- idx_sms_bulk_organizations_created_by | created_by | Unique=NO | Sequence=1
-- idx_sms_bulk_organizations_master_org | master_organization_id | Unique=NO | Sequence=1
-- idx_sms_bulk_organizations_region | region_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- city_id -> cities -> id | Constraint=fk_sms_bulk_organizations_city
-- contract_id -> contracts -> id | Constraint=fk_sms_bulk_organizations_contract
-- master_organization_id -> organizations -> id | Constraint=fk_sms_bulk_organizations_master_org
-- region_id -> regions -> id | Constraint=fk_sms_bulk_organizations_region


-- ========================================
-- Object: sms_bulk_queue
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `sms_bulk_queue` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `dispatch_id` bigint(20) NOT NULL,
  `sequence_no` int(10) unsigned NOT NULL,
  `job_type` enum('webservice_chunk','file_upload') NOT NULL,
  `recipient_count` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('pending','processing','submitted','failed','unknown','cancelled') NOT NULL DEFAULT 'pending',
  `available_at` datetime NOT NULL,
  `locked_at` datetime DEFAULT NULL,
  `lock_token` char(36) DEFAULT NULL,
  `started_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `attempt_count` smallint(5) unsigned NOT NULL DEFAULT 0,
  `provider_bulk_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`provider_bulk_ids`)),
  `last_error` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sms_bulk_queue_dispatch_sequence` (`dispatch_id`,`sequence_no`),
  KEY `idx_sms_bulk_queue_ready` (`status`,`available_at`,`id`),
  KEY `idx_sms_bulk_queue_dispatch` (`dispatch_id`,`status`),
  CONSTRAINT `fk_sms_bulk_queue_dispatch` FOREIGN KEY (`dispatch_id`) REFERENCES `sms_bulk_dispatches` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- id | bigint(20) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- dispatch_id | bigint(20) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- sequence_no | int(10) unsigned | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- job_type | enum('webservice_chunk','file_upload') | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- recipient_count | int(10) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- status | enum('pending','processing','submitted','failed','unknown','cancelled') | Nullable=NO | Key=MUL | Default='\'pending\'' | Extra= | Comment=
-- available_at | datetime | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- locked_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- lock_token | char(36) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- started_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- completed_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- attempt_count | smallint(5) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- provider_bulk_ids | longtext | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- last_error | text | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | timestamp | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- updated_at | timestamp | Nullable=NO | Key= | Default='current_timestamp()' | Extra=on update current_timestamp() | Comment=

-- Indexes:
-- idx_sms_bulk_queue_dispatch | dispatch_id | Unique=NO | Sequence=1
-- idx_sms_bulk_queue_dispatch | status | Unique=NO | Sequence=2
-- idx_sms_bulk_queue_ready | status | Unique=NO | Sequence=1
-- idx_sms_bulk_queue_ready | available_at | Unique=NO | Sequence=2
-- idx_sms_bulk_queue_ready | id | Unique=NO | Sequence=3
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_sms_bulk_queue_dispatch_sequence | dispatch_id | Unique=YES | Sequence=1
-- uq_sms_bulk_queue_dispatch_sequence | sequence_no | Unique=YES | Sequence=2

-- Foreign Keys:
-- dispatch_id -> sms_bulk_dispatches -> id | Constraint=fk_sms_bulk_queue_dispatch


-- ========================================
-- Object: sms_messages
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `sms_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sender_user_id` int(11) DEFAULT NULL,
  `receiver_number` varchar(15) NOT NULL,
  `panel_id` int(11) NOT NULL,
  `sms_account_id` int(11) DEFAULT NULL,
  `template_id` int(11) DEFAULT NULL,
  `provider_sms_id` varchar(100) DEFAULT NULL,
  `message_text` text NOT NULL,
  `send_datetime` timestamp NULL DEFAULT current_timestamp(),
  `status` enum('pending','sent','delivered','failed','expired','blacklist','not_found') DEFAULT 'pending',
  `delivery_datetime` timestamp NULL DEFAULT NULL,
  `error_code` varchar(100) DEFAULT NULL,
  `operator_name` varchar(50) DEFAULT NULL,
  `segments` int(11) DEFAULT 1,
  `api_response` text DEFAULT NULL,
  `cost` decimal(10,2) DEFAULT 0.00,
  `sender_ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `customer_id` int(11) DEFAULT NULL,
  `order_id` int(11) DEFAULT NULL,
  `status_check_count` int(11) NOT NULL DEFAULT 0,
  `last_status_check_at` datetime DEFAULT NULL,
  `next_status_check_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `panel_id` (`panel_id`),
  KEY `template_id` (`template_id`),
  KEY `fk_sms_customer` (`customer_id`),
  KEY `idx_sms_order` (`order_id`),
  KEY `idx_sms_status` (`status`,`send_datetime`),
  KEY `fk_sms_messages_account` (`sms_account_id`),
  KEY `idx_sms_next_check` (`status`,`next_status_check_at`),
  CONSTRAINT `fk_sms_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers_tb` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_sms_messages_account` FOREIGN KEY (`sms_account_id`) REFERENCES `sms_panel_accounts` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_sms_order` FOREIGN KEY (`order_id`) REFERENCES `orders_tb` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sms_messages_ibfk_1` FOREIGN KEY (`panel_id`) REFERENCES `sms_panels` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sms_messages_ibfk_2` FOREIGN KEY (`template_id`) REFERENCES `sms_templates` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=147 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- sender_user_id | int(11) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- receiver_number | varchar(15) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- panel_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- sms_account_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- template_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- provider_sms_id | varchar(100) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- message_text | text | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- send_datetime | timestamp | Nullable=YES | Key= | Default='current_timestamp()' | Extra= | Comment=
-- status | enum('pending','sent','delivered','failed','expired','blacklist','not_found') | Nullable=YES | Key=MUL | Default='\'pending\'' | Extra= | Comment=
-- delivery_datetime | timestamp | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- error_code | varchar(100) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- operator_name | varchar(50) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- segments | int(11) | Nullable=YES | Key= | Default='1' | Extra= | Comment=
-- api_response | text | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- cost | decimal(10,2) | Nullable=YES | Key= | Default='0.00' | Extra= | Comment=
-- sender_ip | varchar(45) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | timestamp | Nullable=YES | Key= | Default='current_timestamp()' | Extra= | Comment=
-- customer_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- order_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- status_check_count | int(11) | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- last_status_check_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- next_status_check_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=

-- Indexes:
-- fk_sms_customer | customer_id | Unique=NO | Sequence=1
-- fk_sms_messages_account | sms_account_id | Unique=NO | Sequence=1
-- idx_sms_next_check | status | Unique=NO | Sequence=1
-- idx_sms_next_check | next_status_check_at | Unique=NO | Sequence=2
-- idx_sms_order | order_id | Unique=NO | Sequence=1
-- idx_sms_status | status | Unique=NO | Sequence=1
-- idx_sms_status | send_datetime | Unique=NO | Sequence=2
-- panel_id | panel_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1
-- template_id | template_id | Unique=NO | Sequence=1

-- Foreign Keys:
-- customer_id -> customers_tb -> id | Constraint=fk_sms_customer
-- sms_account_id -> sms_panel_accounts -> id | Constraint=fk_sms_messages_account
-- order_id -> orders_tb -> id | Constraint=fk_sms_order
-- panel_id -> sms_panels -> id | Constraint=sms_messages_ibfk_1
-- template_id -> sms_templates -> id | Constraint=sms_messages_ibfk_2


-- ========================================
-- Object: sms_numbers
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `sms_numbers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `panel_id` int(11) NOT NULL,
  `number` varchar(50) NOT NULL,
  `is_active` tinyint(1) DEFAULT 0,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_panel_relation` (`panel_id`),
  CONSTRAINT `fk_panel_relation` FOREIGN KEY (`panel_id`) REFERENCES `sms_panels` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- panel_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- number | varchar(50) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=YES | Key= | Default='0' | Extra= | Comment=
-- description | varchar(255) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | timestamp | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- fk_panel_relation | panel_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- panel_id -> sms_panels -> id | Constraint=fk_panel_relation


-- ========================================
-- Object: sms_panels
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `sms_panels` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `panel_name` varchar(150) NOT NULL,
  `class_name` varchar(20) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(100) NOT NULL,
  `api_key` varchar(100) NOT NULL,
  `balance` int(11) DEFAULT 0,
  `setting` varchar(50) DEFAULT 'json',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `max_recipients_per_request` int(10) unsigned NOT NULL DEFAULT 499,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- panel_name | varchar(150) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- class_name | varchar(20) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- username | varchar(100) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- password | varchar(100) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- api_key | varchar(100) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- balance | int(11) | Nullable=YES | Key= | Default='0' | Extra= | Comment=
-- setting | varchar(50) | Nullable=YES | Key= | Default='\'json\'' | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=YES | Key= | Default='1' | Extra= | Comment=
-- created_at | datetime | Nullable=YES | Key= | Default='current_timestamp()' | Extra= | Comment=
-- max_recipients_per_request | int(10) unsigned | Nullable=NO | Key= | Default='499' | Extra= | Comment=

-- Indexes:
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: sms_panel_accounts
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `sms_panel_accounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `panel_id` int(11) NOT NULL,
  `account_name` varchar(150) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `api_key` varchar(255) DEFAULT NULL,
  `balance` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `price` decimal(18,4) NOT NULL DEFAULT 0.0000 COMMENT 'Price per SMS segment per recipient',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_account_name` (`account_name`),
  KEY `fk_sms_panel_account_panel` (`panel_id`),
  CONSTRAINT `fk_sms_panel_account_panel` FOREIGN KEY (`panel_id`) REFERENCES `sms_panels` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- panel_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- account_name | varchar(150) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- username | varchar(100) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- password | varchar(255) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- api_key | varchar(255) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- balance | int(11) | Nullable=YES | Key= | Default='0' | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=YES | Key= | Default='1' | Extra= | Comment=
-- created_at | datetime | Nullable=YES | Key= | Default='current_timestamp()' | Extra= | Comment=
-- price | decimal(18,4) | Nullable=NO | Key= | Default='0.0000' | Extra= | Comment=Price per SMS segment per recipient

-- Indexes:
-- fk_sms_panel_account_panel | panel_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_account_name | account_name | Unique=YES | Sequence=1

-- Foreign Keys:
-- panel_id -> sms_panels -> id | Constraint=fk_sms_panel_account_panel


-- ========================================
-- Object: sms_reports
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `sms_reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sms_id` int(11) NOT NULL,
  `provider_sms_id` varchar(50) DEFAULT NULL,
  `delivery_status` enum('delivered','failed','pending') NOT NULL,
  `delivery_datetime` datetime DEFAULT NULL,
  `error_code` varchar(50) DEFAULT NULL,
  `operator_name` varchar(50) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- sms_id | int(11) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- provider_sms_id | varchar(50) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- delivery_status | enum('delivered','failed','pending') | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- delivery_datetime | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- error_code | varchar(50) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- operator_name | varchar(50) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=YES | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: sms_templates
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `sms_templates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `template_name` varchar(100) NOT NULL,
  `template_text` text NOT NULL,
  `category_id` int(10) unsigned NOT NULL,
  `call_variant` enum('any','known_customer','unknown_customer') NOT NULL DEFAULT 'any',
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_sms_templates_category` (`category_id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- template_name | varchar(100) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- template_text | text | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- category_id | int(10) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- call_variant | enum('any','known_customer','unknown_customer') | Nullable=NO | Key= | Default='\'any\'' | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=YES | Key= | Default='1' | Extra= | Comment=
-- created_by | int(11) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=YES | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- fk_sms_templates_category | category_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: social_links
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `social_links` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `platform_id` int(11) NOT NULL,
  `link_value` varchar(255) NOT NULL,
  `short_code` varchar(50) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_social_links_short_code` (`short_code`),
  KEY `platform_id` (`platform_id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- platform_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- link_value | varchar(255) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- short_code | varchar(50) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=
-- description | varchar(255) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=

-- Indexes:
-- platform_id | platform_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_social_links_short_code | short_code | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: social_platforms
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `social_platforms` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name_en` varchar(50) NOT NULL,
  `name_fa` varchar(50) NOT NULL,
  `icon` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name_en` (`name_en`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- name_en | varchar(50) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- name_fa | varchar(50) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- icon | varchar(100) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=

-- Indexes:
-- name_en | name_en | Unique=YES | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: source_servers
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `source_servers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `code` varchar(50) NOT NULL,
  `host` varchar(255) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `inbound_sms_enabled` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_source_servers_code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(10) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- name | varchar(100) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- code | varchar(50) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- host | varchar(255) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- description | varchar(255) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- updated_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra=on update current_timestamp() | Comment=
-- inbound_sms_enabled | tinyint(1) | Nullable=NO | Key= | Default='0' | Extra= | Comment=

-- Indexes:
-- PRIMARY | id | Unique=YES | Sequence=1
-- uk_source_servers_code | code | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: tasks
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `tasks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `creator_user_id` int(11) NOT NULL,
  `creator_unit_id` int(11) DEFAULT NULL,
  `target_unit_id` int(11) DEFAULT NULL,
  `popup_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `task_kind` enum('organizational','personal_reminder','branch_reminder') NOT NULL DEFAULT 'organizational',
  `delivery_type` enum('notice','report') NOT NULL DEFAULT 'report',
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `priority` enum('normal','important','urgent') NOT NULL DEFAULT 'normal',
  `due_at` datetime DEFAULT NULL,
  `hierarchy_visibility` tinyint(1) NOT NULL DEFAULT 0,
  `branch_response_policy` enum('any_member','manager_only') NOT NULL DEFAULT 'any_member',
  `status` enum('draft','active','awaiting_review','closed','cancelled') NOT NULL DEFAULT 'active',
  `closed_by` int(11) DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `closed_reason` text DEFAULT NULL,
  `deleted_by` int(11) DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tasks_creator_status` (`creator_user_id`,`status`,`created_at`),
  KEY `idx_tasks_due_status` (`due_at`,`status`),
  KEY `idx_tasks_unit_status` (`creator_unit_id`,`status`),
  KEY `idx_tasks_kind_status` (`task_kind`,`status`),
  KEY `fk_tasks_closed_by` (`closed_by`),
  KEY `fk_tasks_deleted_by` (`deleted_by`),
  KEY `fk_tasks_target_unit` (`target_unit_id`),
  CONSTRAINT `fk_tasks_closed_by` FOREIGN KEY (`closed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_tasks_creator` FOREIGN KEY (`creator_user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_tasks_creator_unit` FOREIGN KEY (`creator_unit_id`) REFERENCES `units` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_tasks_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_tasks_target_unit` FOREIGN KEY (`target_unit_id`) REFERENCES `units` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- creator_user_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- creator_unit_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- target_unit_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- popup_enabled | tinyint(1) | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- task_kind | enum('organizational','personal_reminder','branch_reminder') | Nullable=NO | Key=MUL | Default='\'organizational\'' | Extra= | Comment=
-- delivery_type | enum('notice','report') | Nullable=NO | Key= | Default='\'report\'' | Extra= | Comment=
-- title | varchar(200) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- description | text | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- priority | enum('normal','important','urgent') | Nullable=NO | Key= | Default='\'normal\'' | Extra= | Comment=
-- due_at | datetime | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- hierarchy_visibility | tinyint(1) | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- branch_response_policy | enum('any_member','manager_only') | Nullable=NO | Key= | Default='\'any_member\'' | Extra= | Comment=
-- status | enum('draft','active','awaiting_review','closed','cancelled') | Nullable=NO | Key= | Default='\'active\'' | Extra= | Comment=
-- closed_by | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- closed_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- closed_reason | text | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- deleted_by | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- deleted_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- updated_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra=on update current_timestamp() | Comment=

-- Indexes:
-- fk_tasks_closed_by | closed_by | Unique=NO | Sequence=1
-- fk_tasks_deleted_by | deleted_by | Unique=NO | Sequence=1
-- fk_tasks_target_unit | target_unit_id | Unique=NO | Sequence=1
-- idx_tasks_creator_status | creator_user_id | Unique=NO | Sequence=1
-- idx_tasks_creator_status | status | Unique=NO | Sequence=2
-- idx_tasks_creator_status | created_at | Unique=NO | Sequence=3
-- idx_tasks_due_status | due_at | Unique=NO | Sequence=1
-- idx_tasks_due_status | status | Unique=NO | Sequence=2
-- idx_tasks_kind_status | task_kind | Unique=NO | Sequence=1
-- idx_tasks_kind_status | status | Unique=NO | Sequence=2
-- idx_tasks_unit_status | creator_unit_id | Unique=NO | Sequence=1
-- idx_tasks_unit_status | status | Unique=NO | Sequence=2
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- closed_by -> users -> id | Constraint=fk_tasks_closed_by
-- creator_user_id -> users -> id | Constraint=fk_tasks_creator
-- creator_unit_id -> units -> id | Constraint=fk_tasks_creator_unit
-- deleted_by -> users -> id | Constraint=fk_tasks_deleted_by
-- target_unit_id -> units -> id | Constraint=fk_tasks_target_unit


-- ========================================
-- Object: task_followups
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `task_followups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `original_task_id` bigint(20) unsigned NOT NULL,
  `followup_task_id` bigint(20) unsigned NOT NULL,
  `snapshot_id` bigint(20) unsigned NOT NULL,
  `purpose` enum('followup','next_stage') NOT NULL DEFAULT 'followup',
  `created_by` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_task_followups_followup` (`followup_task_id`),
  KEY `idx_task_followups_original` (`original_task_id`,`created_at`),
  KEY `idx_task_followups_snapshot` (`snapshot_id`),
  KEY `fk_task_followups_creator` (`created_by`),
  CONSTRAINT `fk_task_followups_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_task_followups_followup` FOREIGN KEY (`followup_task_id`) REFERENCES `tasks` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_task_followups_original` FOREIGN KEY (`original_task_id`) REFERENCES `tasks` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_task_followups_snapshot` FOREIGN KEY (`snapshot_id`) REFERENCES `task_unanswered_snapshots` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- original_task_id | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- followup_task_id | bigint(20) unsigned | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- snapshot_id | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- purpose | enum('followup','next_stage') | Nullable=NO | Key= | Default='\'followup\'' | Extra= | Comment=
-- created_by | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- fk_task_followups_creator | created_by | Unique=NO | Sequence=1
-- idx_task_followups_original | original_task_id | Unique=NO | Sequence=1
-- idx_task_followups_original | created_at | Unique=NO | Sequence=2
-- idx_task_followups_snapshot | snapshot_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_task_followups_followup | followup_task_id | Unique=YES | Sequence=1

-- Foreign Keys:
-- created_by -> users -> id | Constraint=fk_task_followups_creator
-- followup_task_id -> tasks -> id | Constraint=fk_task_followups_followup
-- original_task_id -> tasks -> id | Constraint=fk_task_followups_original
-- snapshot_id -> task_unanswered_snapshots -> id | Constraint=fk_task_followups_snapshot


-- ========================================
-- Object: task_history
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `task_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `actor_user_id` int(11) NOT NULL,
  `action` varchar(80) NOT NULL,
  `before_data` longtext DEFAULT NULL,
  `after_data` longtext DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_task_history_task_date` (`task_id`,`created_at`),
  KEY `idx_task_history_actor` (`actor_user_id`,`created_at`),
  CONSTRAINT `fk_task_history_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_task_history_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- task_id | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- actor_user_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- action | varchar(80) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- before_data | longtext | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- after_data | longtext | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- reason | text | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- idx_task_history_actor | actor_user_id | Unique=NO | Sequence=1
-- idx_task_history_actor | created_at | Unique=NO | Sequence=2
-- idx_task_history_task_date | task_id | Unique=NO | Sequence=1
-- idx_task_history_task_date | created_at | Unique=NO | Sequence=2
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- actor_user_id -> users -> id | Constraint=fk_task_history_actor
-- task_id -> tasks -> id | Constraint=fk_task_history_task


-- ========================================
-- Object: task_notifications
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `task_notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `recipient_user_id` int(11) NOT NULL,
  `task_id` bigint(20) unsigned DEFAULT NULL,
  `event_id` bigint(20) unsigned DEFAULT NULL,
  `notification_type` varchar(80) NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` varchar(500) DEFAULT NULL,
  `scheduled_at` datetime NOT NULL DEFAULT current_timestamp(),
  `sent_at` datetime DEFAULT NULL,
  `read_at` datetime DEFAULT NULL,
  `popup_dismissed_at` datetime DEFAULT NULL,
  `status` enum('pending','sent','failed','cancelled') NOT NULL DEFAULT 'pending',
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `last_error` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_task_notifications_due` (`status`,`scheduled_at`),
  KEY `idx_task_notifications_user_read` (`recipient_user_id`,`read_at`,`created_at`),
  KEY `idx_task_notifications_task` (`task_id`),
  KEY `idx_task_notifications_event` (`event_id`),
  CONSTRAINT `fk_task_notifications_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_task_notifications_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_task_notifications_user` FOREIGN KEY (`recipient_user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_task_notification_parent` CHECK (`task_id` is not null or `event_id` is not null)
) ENGINE=InnoDB AUTO_INCREMENT=463 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- recipient_user_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- task_id | bigint(20) unsigned | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- event_id | bigint(20) unsigned | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- notification_type | varchar(80) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- title | varchar(200) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- message | varchar(500) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- scheduled_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- sent_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- read_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- popup_dismissed_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- status | enum('pending','sent','failed','cancelled') | Nullable=NO | Key=MUL | Default='\'pending\'' | Extra= | Comment=
-- attempts | tinyint(3) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- last_error | varchar(500) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- idx_task_notifications_due | status | Unique=NO | Sequence=1
-- idx_task_notifications_due | scheduled_at | Unique=NO | Sequence=2
-- idx_task_notifications_event | event_id | Unique=NO | Sequence=1
-- idx_task_notifications_task | task_id | Unique=NO | Sequence=1
-- idx_task_notifications_user_read | recipient_user_id | Unique=NO | Sequence=1
-- idx_task_notifications_user_read | read_at | Unique=NO | Sequence=2
-- idx_task_notifications_user_read | created_at | Unique=NO | Sequence=3
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- event_id -> events -> id | Constraint=fk_task_notifications_event
-- task_id -> tasks -> id | Constraint=fk_task_notifications_task
-- recipient_user_id -> users -> id | Constraint=fk_task_notifications_user


-- ========================================
-- Object: task_observers
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `task_observers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `observer_user_id` int(11) NOT NULL,
  `observer_type` enum('selected','hierarchical','both') NOT NULL,
  `observer_name_snapshot` varchar(150) DEFAULT NULL,
  `observer_role_snapshot` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_task_observer_user` (`task_id`,`observer_user_id`),
  KEY `idx_task_observers_user` (`observer_user_id`,`task_id`),
  KEY `idx_task_observers_task_type` (`task_id`,`observer_type`),
  CONSTRAINT `fk_task_observers_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_task_observers_user` FOREIGN KEY (`observer_user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- task_id | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- observer_user_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- observer_type | enum('selected','hierarchical','both') | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- observer_name_snapshot | varchar(150) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- observer_role_snapshot | varchar(100) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- idx_task_observers_task_type | task_id | Unique=NO | Sequence=1
-- idx_task_observers_task_type | observer_type | Unique=NO | Sequence=2
-- idx_task_observers_user | observer_user_id | Unique=NO | Sequence=1
-- idx_task_observers_user | task_id | Unique=NO | Sequence=2
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_task_observer_user | task_id | Unique=YES | Sequence=1
-- uq_task_observer_user | observer_user_id | Unique=YES | Sequence=2

-- Foreign Keys:
-- task_id -> tasks -> id | Constraint=fk_task_observers_task
-- observer_user_id -> users -> id | Constraint=fk_task_observers_user


-- ========================================
-- Object: task_recipients
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `task_recipients` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `recipient_type` enum('individual','branch') NOT NULL,
  `recipient_user_id` int(11) DEFAULT NULL,
  `recipient_branch_id` int(11) DEFAULT NULL,
  `recipient_name_snapshot` varchar(150) DEFAULT NULL,
  `recipient_role_snapshot` varchar(100) DEFAULT NULL,
  `recipient_branch_snapshot` varchar(100) DEFAULT NULL,
  `response_status` enum('not_required','pending','responded') NOT NULL DEFAULT 'pending',
  `execution_status` enum('new','tracking','in_progress','done') NOT NULL DEFAULT 'new',
  `response_user_id` int(11) DEFAULT NULL,
  `first_responded_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `activity_version` bigint(20) unsigned NOT NULL DEFAULT 0,
  `creator_read_version` bigint(20) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `removed_at` datetime DEFAULT NULL,
  `removed_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_task_recipient_user` (`task_id`,`recipient_user_id`),
  UNIQUE KEY `uq_task_recipient_branch` (`task_id`,`recipient_branch_id`),
  KEY `idx_task_recipient_user_status` (`recipient_user_id`,`response_status`,`execution_status`),
  KEY `idx_task_recipient_branch_status` (`recipient_branch_id`,`response_status`,`execution_status`),
  KEY `idx_task_recipient_task_status` (`task_id`,`response_status`,`execution_status`),
  KEY `idx_task_recipient_active_status` (`task_id`,`is_active`,`response_status`),
  KEY `fk_task_recipients_responder` (`response_user_id`),
  KEY `fk_task_recipients_removed_by` (`removed_by`),
  CONSTRAINT `fk_task_recipients_branch` FOREIGN KEY (`recipient_branch_id`) REFERENCES `branches` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_task_recipients_removed_by` FOREIGN KEY (`removed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_task_recipients_responder` FOREIGN KEY (`response_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_task_recipients_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_task_recipients_user` FOREIGN KEY (`recipient_user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_task_recipient_target` CHECK (`recipient_type` = 'individual' and `recipient_user_id` is not null and `recipient_branch_id` is null or `recipient_type` = 'branch' and `recipient_branch_id` is not null and `recipient_user_id` is null)
) ENGINE=InnoDB AUTO_INCREMENT=347 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- task_id | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- recipient_type | enum('individual','branch') | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- recipient_user_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- recipient_branch_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- recipient_name_snapshot | varchar(150) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- recipient_role_snapshot | varchar(100) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- recipient_branch_snapshot | varchar(100) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- response_status | enum('not_required','pending','responded') | Nullable=NO | Key= | Default='\'pending\'' | Extra= | Comment=
-- execution_status | enum('new','tracking','in_progress','done') | Nullable=NO | Key= | Default='\'new\'' | Extra= | Comment=
-- response_user_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- first_responded_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- completed_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- activity_version | bigint(20) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- creator_read_version | bigint(20) unsigned | Nullable=NO | Key= | Default='0' | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=
-- removed_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- removed_by | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- updated_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra=on update current_timestamp() | Comment=

-- Indexes:
-- fk_task_recipients_removed_by | removed_by | Unique=NO | Sequence=1
-- fk_task_recipients_responder | response_user_id | Unique=NO | Sequence=1
-- idx_task_recipient_active_status | task_id | Unique=NO | Sequence=1
-- idx_task_recipient_active_status | is_active | Unique=NO | Sequence=2
-- idx_task_recipient_active_status | response_status | Unique=NO | Sequence=3
-- idx_task_recipient_branch_status | recipient_branch_id | Unique=NO | Sequence=1
-- idx_task_recipient_branch_status | response_status | Unique=NO | Sequence=2
-- idx_task_recipient_branch_status | execution_status | Unique=NO | Sequence=3
-- idx_task_recipient_task_status | task_id | Unique=NO | Sequence=1
-- idx_task_recipient_task_status | response_status | Unique=NO | Sequence=2
-- idx_task_recipient_task_status | execution_status | Unique=NO | Sequence=3
-- idx_task_recipient_user_status | recipient_user_id | Unique=NO | Sequence=1
-- idx_task_recipient_user_status | response_status | Unique=NO | Sequence=2
-- idx_task_recipient_user_status | execution_status | Unique=NO | Sequence=3
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_task_recipient_branch | task_id | Unique=YES | Sequence=1
-- uq_task_recipient_branch | recipient_branch_id | Unique=YES | Sequence=2
-- uq_task_recipient_user | task_id | Unique=YES | Sequence=1
-- uq_task_recipient_user | recipient_user_id | Unique=YES | Sequence=2

-- Foreign Keys:
-- recipient_branch_id -> branches -> id | Constraint=fk_task_recipients_branch
-- removed_by -> users -> id | Constraint=fk_task_recipients_removed_by
-- response_user_id -> users -> id | Constraint=fk_task_recipients_responder
-- task_id -> tasks -> id | Constraint=fk_task_recipients_task
-- recipient_user_id -> users -> id | Constraint=fk_task_recipients_user


-- ========================================
-- Object: task_recipient_history
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `task_recipient_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_recipient_id` bigint(20) unsigned NOT NULL,
  `actor_user_id` int(11) NOT NULL,
  `action` varchar(80) NOT NULL,
  `before_data` longtext DEFAULT NULL,
  `after_data` longtext DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_task_recipient_history_recipient` (`task_recipient_id`,`created_at`),
  KEY `idx_task_recipient_history_actor` (`actor_user_id`,`created_at`),
  CONSTRAINT `fk_task_recipient_history_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_task_recipient_history_recipient` FOREIGN KEY (`task_recipient_id`) REFERENCES `task_recipients` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=182 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- task_recipient_id | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- actor_user_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- action | varchar(80) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- before_data | longtext | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- after_data | longtext | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- reason | text | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- idx_task_recipient_history_actor | actor_user_id | Unique=NO | Sequence=1
-- idx_task_recipient_history_actor | created_at | Unique=NO | Sequence=2
-- idx_task_recipient_history_recipient | task_recipient_id | Unique=NO | Sequence=1
-- idx_task_recipient_history_recipient | created_at | Unique=NO | Sequence=2
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- actor_user_id -> users -> id | Constraint=fk_task_recipient_history_actor
-- task_recipient_id -> task_recipients -> id | Constraint=fk_task_recipient_history_recipient


-- ========================================
-- Object: task_recipient_roles
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `task_recipient_roles` (
  `task_recipient_id` bigint(20) unsigned NOT NULL,
  `role_id` int(11) NOT NULL,
  PRIMARY KEY (`task_recipient_id`,`role_id`),
  KEY `idx_task_recipient_roles_role` (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- task_recipient_id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=
-- role_id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=

-- Indexes:
-- idx_task_recipient_roles_role | role_id | Unique=NO | Sequence=1
-- PRIMARY | task_recipient_id | Unique=YES | Sequence=1
-- PRIMARY | role_id | Unique=YES | Sequence=2

-- Foreign Keys:


-- ========================================
-- Object: task_responses
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `task_responses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_recipient_id` bigint(20) unsigned NOT NULL,
  `submitted_by` int(11) NOT NULL,
  `author_side` enum('recipient','creator') NOT NULL DEFAULT 'recipient',
  `response_type` enum('text','event','mixed') NOT NULL DEFAULT 'text',
  `response_kind` enum('report','question') NOT NULL DEFAULT 'report',
  `response_text` mediumtext DEFAULT NULL,
  `supersedes_response_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_task_responses_recipient_date` (`task_recipient_id`,`created_at`),
  KEY `idx_task_responses_submitter` (`submitted_by`,`created_at`),
  KEY `idx_task_responses_supersedes` (`supersedes_response_id`),
  CONSTRAINT `fk_task_responses_recipient` FOREIGN KEY (`task_recipient_id`) REFERENCES `task_recipients` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_task_responses_submitter` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_task_responses_supersedes` FOREIGN KEY (`supersedes_response_id`) REFERENCES `task_responses` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- task_recipient_id | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- submitted_by | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- author_side | enum('recipient','creator') | Nullable=NO | Key= | Default='\'recipient\'' | Extra= | Comment=
-- response_type | enum('text','event','mixed') | Nullable=NO | Key= | Default='\'text\'' | Extra= | Comment=
-- response_kind | enum('report','question') | Nullable=NO | Key= | Default='\'report\'' | Extra= | Comment=
-- response_text | mediumtext | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- supersedes_response_id | bigint(20) unsigned | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- idx_task_responses_recipient_date | task_recipient_id | Unique=NO | Sequence=1
-- idx_task_responses_recipient_date | created_at | Unique=NO | Sequence=2
-- idx_task_responses_submitter | submitted_by | Unique=NO | Sequence=1
-- idx_task_responses_submitter | created_at | Unique=NO | Sequence=2
-- idx_task_responses_supersedes | supersedes_response_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- task_recipient_id -> task_recipients -> id | Constraint=fk_task_responses_recipient
-- submitted_by -> users -> id | Constraint=fk_task_responses_submitter
-- supersedes_response_id -> task_responses -> id | Constraint=fk_task_responses_supersedes


-- ========================================
-- Object: task_response_comments
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `task_response_comments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `response_id` bigint(20) unsigned NOT NULL,
  `author_user_id` int(11) NOT NULL,
  `comment_text` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_task_response_comments_response` (`response_id`,`created_at`),
  KEY `fk_task_response_comments_author` (`author_user_id`),
  CONSTRAINT `fk_task_response_comments_author` FOREIGN KEY (`author_user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_task_response_comments_response` FOREIGN KEY (`response_id`) REFERENCES `task_responses` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- response_id | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- author_user_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- comment_text | text | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- fk_task_response_comments_author | author_user_id | Unique=NO | Sequence=1
-- idx_task_response_comments_response | response_id | Unique=NO | Sequence=1
-- idx_task_response_comments_response | created_at | Unique=NO | Sequence=2
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- author_user_id -> users -> id | Constraint=fk_task_response_comments_author
-- response_id -> task_responses -> id | Constraint=fk_task_response_comments_response


-- ========================================
-- Object: task_response_events
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `task_response_events` (
  `response_id` bigint(20) unsigned NOT NULL,
  `event_id` bigint(20) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`response_id`,`event_id`),
  KEY `idx_task_response_events_event` (`event_id`),
  CONSTRAINT `fk_task_response_events_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_task_response_events_response` FOREIGN KEY (`response_id`) REFERENCES `task_responses` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- response_id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=
-- event_id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- idx_task_response_events_event | event_id | Unique=NO | Sequence=1
-- PRIMARY | response_id | Unique=YES | Sequence=1
-- PRIMARY | event_id | Unique=YES | Sequence=2

-- Foreign Keys:
-- event_id -> events -> id | Constraint=fk_task_response_events_event
-- response_id -> task_responses -> id | Constraint=fk_task_response_events_response


-- ========================================
-- Object: task_unanswered_snapshots
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `task_unanswered_snapshots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `generated_by` int(11) NOT NULL,
  `snapshot_reason` enum('deadline','creator_closed') NOT NULL,
  `snapshot_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_task_unanswered_snapshot` (`task_id`),
  KEY `fk_task_unanswered_generator` (`generated_by`),
  CONSTRAINT `fk_task_unanswered_generator` FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_task_unanswered_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- task_id | bigint(20) unsigned | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- generated_by | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- snapshot_reason | enum('deadline','creator_closed') | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- snapshot_at | datetime | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- fk_task_unanswered_generator | generated_by | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_task_unanswered_snapshot | task_id | Unique=YES | Sequence=1

-- Foreign Keys:
-- generated_by -> users -> id | Constraint=fk_task_unanswered_generator
-- task_id -> tasks -> id | Constraint=fk_task_unanswered_task


-- ========================================
-- Object: task_unanswered_snapshot_items
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `task_unanswered_snapshot_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `snapshot_id` bigint(20) unsigned NOT NULL,
  `recipient_type` enum('individual','branch') NOT NULL,
  `recipient_user_id` int(11) DEFAULT NULL,
  `recipient_branch_id` int(11) DEFAULT NULL,
  `recipient_name_snapshot` varchar(150) DEFAULT NULL,
  `recipient_role_snapshot` varchar(100) DEFAULT NULL,
  `recipient_branch_snapshot` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `response_status` enum('not_required','pending','responded') DEFAULT NULL,
  `execution_status` enum('new','tracking','in_progress','done') DEFAULT NULL,
  `status_captured_at` datetime DEFAULT NULL,
  `in_unanswered_list` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_task_unanswered_item_user` (`snapshot_id`,`recipient_user_id`),
  UNIQUE KEY `uq_task_unanswered_item_branch` (`snapshot_id`,`recipient_branch_id`),
  KEY `idx_task_unanswered_items_snapshot` (`snapshot_id`),
  KEY `fk_task_unanswered_items_user` (`recipient_user_id`),
  KEY `fk_task_unanswered_items_branch` (`recipient_branch_id`),
  CONSTRAINT `fk_task_unanswered_items_branch` FOREIGN KEY (`recipient_branch_id`) REFERENCES `branches` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_task_unanswered_items_snapshot` FOREIGN KEY (`snapshot_id`) REFERENCES `task_unanswered_snapshots` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_task_unanswered_items_user` FOREIGN KEY (`recipient_user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_task_unanswered_item_target` CHECK (`recipient_type` = 'individual' and `recipient_user_id` is not null and `recipient_branch_id` is null or `recipient_type` = 'branch' and `recipient_branch_id` is not null and `recipient_user_id` is null)
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- snapshot_id | bigint(20) unsigned | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- recipient_type | enum('individual','branch') | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- recipient_user_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- recipient_branch_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- recipient_name_snapshot | varchar(150) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- recipient_role_snapshot | varchar(100) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- recipient_branch_snapshot | varchar(100) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- response_status | enum('not_required','pending','responded') | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- execution_status | enum('new','tracking','in_progress','done') | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- status_captured_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- in_unanswered_list | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=

-- Indexes:
-- fk_task_unanswered_items_branch | recipient_branch_id | Unique=NO | Sequence=1
-- fk_task_unanswered_items_user | recipient_user_id | Unique=NO | Sequence=1
-- idx_task_unanswered_items_snapshot | snapshot_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_task_unanswered_item_branch | snapshot_id | Unique=YES | Sequence=1
-- uq_task_unanswered_item_branch | recipient_branch_id | Unique=YES | Sequence=2
-- uq_task_unanswered_item_user | snapshot_id | Unique=YES | Sequence=1
-- uq_task_unanswered_item_user | recipient_user_id | Unique=YES | Sequence=2

-- Foreign Keys:
-- recipient_branch_id -> branches -> id | Constraint=fk_task_unanswered_items_branch
-- snapshot_id -> task_unanswered_snapshots -> id | Constraint=fk_task_unanswered_items_snapshot
-- recipient_user_id -> users -> id | Constraint=fk_task_unanswered_items_user


-- ========================================
-- Object: task_unit_permissions
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `task_unit_permissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `source_unit_id` int(11) NOT NULL,
  `target_unit_id` int(11) NOT NULL,
  `granted_by` int(11) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_task_unit_direction` (`source_unit_id`,`target_unit_id`),
  KEY `idx_task_unit_target` (`target_unit_id`,`is_active`),
  KEY `idx_task_unit_granted_by` (`granted_by`),
  CONSTRAINT `fk_task_unit_grantor` FOREIGN KEY (`granted_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_task_unit_source` FOREIGN KEY (`source_unit_id`) REFERENCES `units` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_task_unit_target` FOREIGN KEY (`target_unit_id`) REFERENCES `units` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- source_unit_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- target_unit_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- granted_by | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- updated_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra=on update current_timestamp() | Comment=

-- Indexes:
-- idx_task_unit_granted_by | granted_by | Unique=NO | Sequence=1
-- idx_task_unit_target | target_unit_id | Unique=NO | Sequence=1
-- idx_task_unit_target | is_active | Unique=NO | Sequence=2
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_task_unit_direction | source_unit_id | Unique=YES | Sequence=1
-- uq_task_unit_direction | target_unit_id | Unique=YES | Sequence=2

-- Foreign Keys:
-- granted_by -> users -> id | Constraint=fk_task_unit_grantor
-- source_unit_id -> units -> id | Constraint=fk_task_unit_source
-- target_unit_id -> units -> id | Constraint=fk_task_unit_target


-- ========================================
-- Object: task_unit_permission_history
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `task_unit_permission_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_unit_permission_id` int(11) NOT NULL,
  `actor_user_id` int(11) NOT NULL,
  `action` enum('granted','reactivated','revoked') NOT NULL,
  `before_data` longtext DEFAULT NULL,
  `after_data` longtext DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_task_unit_permission_history_permission` (`task_unit_permission_id`,`created_at`),
  KEY `idx_task_unit_permission_history_actor` (`actor_user_id`,`created_at`),
  CONSTRAINT `fk_task_unit_permission_history_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_task_unit_permission_history_permission` FOREIGN KEY (`task_unit_permission_id`) REFERENCES `task_unit_permissions` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- task_unit_permission_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- actor_user_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- action | enum('granted','reactivated','revoked') | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- before_data | longtext | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- after_data | longtext | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- idx_task_unit_permission_history_actor | actor_user_id | Unique=NO | Sequence=1
-- idx_task_unit_permission_history_actor | created_at | Unique=NO | Sequence=2
-- idx_task_unit_permission_history_permission | task_unit_permission_id | Unique=NO | Sequence=1
-- idx_task_unit_permission_history_permission | created_at | Unique=NO | Sequence=2
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- actor_user_id -> users -> id | Constraint=fk_task_unit_permission_history_actor
-- task_unit_permission_id -> task_unit_permissions -> id | Constraint=fk_task_unit_permission_history_permission


-- ========================================
-- Object: template_categories
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `template_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `category_key` varchar(50) DEFAULT 'others',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_deletable` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_template_categories_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(10) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- name | varchar(100) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- category_key | varchar(50) | Nullable=YES | Key= | Default='\'others\'' | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=
-- is_deletable | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_template_categories_name | name | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: template_category_branches
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `template_category_branches` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_id` int(11) NOT NULL,
  `branch_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `category_id` (`category_id`,`branch_id`)
) ENGINE=InnoDB AUTO_INCREMENT=71 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- category_id | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- branch_id | int(11) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=

-- Indexes:
-- category_id | category_id | Unique=YES | Sequence=1
-- category_id | branch_id | Unique=YES | Sequence=2
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: template_variables
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `template_variables` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `variable_title_fa` varchar(100) NOT NULL,
  `variable_key` varchar(100) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `variable_key` (`variable_key`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- variable_title_fa | varchar(100) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- variable_key | varchar(100) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=
-- created_at | datetime | Nullable=YES | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- PRIMARY | id | Unique=YES | Sequence=1
-- variable_key | variable_key | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: units
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `units` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- name | varchar(100) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- deleted_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=YES | Key= | Default='1' | Extra= | Comment=

-- Indexes:
-- name | name | Unique=YES | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: users
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(150) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `role_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  `user_branch_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `fk_user_branch` (`user_branch_id`),
  KEY `fk_user_role` (`role_id`)
) ENGINE=InnoDB AUTO_INCREMENT=90 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- full_name | varchar(150) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- username | varchar(50) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- password_hash | varchar(255) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- status | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=
-- role_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- created_at | timestamp | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- deleted_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- user_branch_id | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=

-- Indexes:
-- fk_user_branch | user_branch_id | Unique=NO | Sequence=1
-- fk_user_role | role_id | Unique=NO | Sequence=1
-- PRIMARY | id | Unique=YES | Sequence=1
-- username | username | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: user_branches
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `user_branches` (
  `user_id` int(11) NOT NULL,
  `branch_id` int(11) NOT NULL,
  PRIMARY KEY (`user_id`,`branch_id`),
  KEY `fk_user_branches_branch` (`branch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- user_id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=
-- branch_id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=

-- Indexes:
-- fk_user_branches_branch | branch_id | Unique=NO | Sequence=1
-- PRIMARY | user_id | Unique=YES | Sequence=1
-- PRIMARY | branch_id | Unique=YES | Sequence=2

-- Foreign Keys:


-- ========================================
-- Object: user_contracts
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `user_contracts` (
  `contract_id` bigint(20) unsigned NOT NULL,
  `user_id` int(11) NOT NULL,
  `granted_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`contract_id`,`user_id`),
  KEY `idx_user_contracts_user` (`user_id`),
  KEY `idx_user_contracts_granted_by` (`granted_by`),
  CONSTRAINT `fk_user_contracts_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_user_contracts_granted_by` FOREIGN KEY (`granted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_user_contracts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- contract_id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=
-- user_id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=
-- granted_by | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- created_at | timestamp | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- idx_user_contracts_granted_by | granted_by | Unique=NO | Sequence=1
-- idx_user_contracts_user | user_id | Unique=NO | Sequence=1
-- PRIMARY | contract_id | Unique=YES | Sequence=1
-- PRIMARY | user_id | Unique=YES | Sequence=2

-- Foreign Keys:
-- contract_id -> contracts -> id | Constraint=fk_user_contracts_contract
-- granted_by -> users -> id | Constraint=fk_user_contracts_granted_by
-- user_id -> users -> id | Constraint=fk_user_contracts_user


-- ========================================
-- Object: user_permissions
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `user_permissions` (
  `user_id` int(11) NOT NULL,
  `permission_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`,`permission_id`),
  KEY `idx_user_permissions_permission` (`permission_id`),
  CONSTRAINT `fk_user_permissions_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_user_permissions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- user_id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=
-- permission_id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=
-- created_at | timestamp | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- idx_user_permissions_permission | permission_id | Unique=NO | Sequence=1
-- PRIMARY | user_id | Unique=YES | Sequence=1
-- PRIMARY | permission_id | Unique=YES | Sequence=2

-- Foreign Keys:
-- permission_id -> permissions -> id | Constraint=fk_user_permissions_permission
-- user_id -> users -> id | Constraint=fk_user_permissions_user


-- ========================================
-- Object: user_regions
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `user_regions` (
  `user_id` int(11) NOT NULL,
  `region_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`,`region_id`),
  KEY `idx_user_regions_region` (`region_id`),
  CONSTRAINT `fk_user_regions_region` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_user_regions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- user_id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=
-- region_id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra= | Comment=
-- created_at | timestamp | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- idx_user_regions_region | region_id | Unique=NO | Sequence=1
-- PRIMARY | user_id | Unique=YES | Sequence=1
-- PRIMARY | region_id | Unique=YES | Sequence=2

-- Foreign Keys:
-- region_id -> regions -> id | Constraint=fk_user_regions_region
-- user_id -> users -> id | Constraint=fk_user_regions_user


-- ========================================
-- Object: visit_reasons
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `visit_reasons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reason_name` varchar(150) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 100,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_visit_reasons_name` (`reason_name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- reason_name | varchar(150) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=
-- sort_order | int(11) | Nullable=NO | Key= | Default='100' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_visit_reasons_name | reason_name | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: visit_results
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `visit_results` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `result_name` varchar(150) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 100,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_visit_results_name` (`result_name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns:
-- id | int(11) | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- result_name | varchar(150) | Nullable=NO | Key=UNI | Default=NULL | Extra= | Comment=
-- is_active | tinyint(1) | Nullable=NO | Key= | Default='1' | Extra= | Comment=
-- sort_order | int(11) | Nullable=NO | Key= | Default='100' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=

-- Indexes:
-- PRIMARY | id | Unique=YES | Sequence=1
-- uq_visit_results_name | result_name | Unique=YES | Sequence=1

-- Foreign Keys:


-- ========================================
-- Object: work_attachments
-- Type: BASE TABLE
-- ========================================
CREATE TABLE `work_attachments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `owner_type` enum('task','task_response','event') NOT NULL,
  `owner_id` bigint(20) unsigned NOT NULL,
  `uploaded_by` int(11) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `stored_name` varchar(255) NOT NULL,
  `storage_path` varchar(500) NOT NULL,
  `mime_type` varchar(150) NOT NULL,
  `file_size` bigint(20) unsigned NOT NULL,
  `sha256` char(64) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `deleted_by` int(11) DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_work_attachments_owner` (`owner_type`,`owner_id`,`deleted_at`),
  KEY `idx_work_attachments_uploader` (`uploaded_by`,`created_at`),
  KEY `fk_work_attachments_deleted_by` (`deleted_by`),
  CONSTRAINT `fk_work_attachments_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_work_attachments_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Columns:
-- id | bigint(20) unsigned | Nullable=NO | Key=PRI | Default=NULL | Extra=auto_increment | Comment=
-- owner_type | enum('task','task_response','event') | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- owner_id | bigint(20) unsigned | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- uploaded_by | int(11) | Nullable=NO | Key=MUL | Default=NULL | Extra= | Comment=
-- original_name | varchar(255) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- stored_name | varchar(255) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- storage_path | varchar(500) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- mime_type | varchar(150) | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- file_size | bigint(20) unsigned | Nullable=NO | Key= | Default=NULL | Extra= | Comment=
-- sha256 | char(64) | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=
-- created_at | datetime | Nullable=NO | Key= | Default='current_timestamp()' | Extra= | Comment=
-- deleted_by | int(11) | Nullable=YES | Key=MUL | Default='NULL' | Extra= | Comment=
-- deleted_at | datetime | Nullable=YES | Key= | Default='NULL' | Extra= | Comment=

-- Indexes:
-- fk_work_attachments_deleted_by | deleted_by | Unique=NO | Sequence=1
-- idx_work_attachments_owner | owner_type | Unique=NO | Sequence=1
-- idx_work_attachments_owner | owner_id | Unique=NO | Sequence=2
-- idx_work_attachments_owner | deleted_at | Unique=NO | Sequence=3
-- idx_work_attachments_uploader | uploaded_by | Unique=NO | Sequence=1
-- idx_work_attachments_uploader | created_at | Unique=NO | Sequence=2
-- PRIMARY | id | Unique=YES | Sequence=1

-- Foreign Keys:
-- deleted_by -> users -> id | Constraint=fk_work_attachments_deleted_by
-- uploaded_by -> users -> id | Constraint=fk_work_attachments_uploader
