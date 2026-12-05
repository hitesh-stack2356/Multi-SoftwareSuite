-- Import into an empty MariaDB database. No account or customer data is included.


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `api_endpoints` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_http_method` varchar(250) DEFAULT NULL,
  `field_endpoint_path` varchar(250) DEFAULT NULL,
  `field_description` text DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `api_endpoints_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `students` (
  `student_id` int(11) NOT NULL AUTO_INCREMENT,
  `student_name` varchar(100) NOT NULL,
  `roll_no` varchar(100) NOT NULL,
  `class` varchar(100) NOT NULL,
  `section` varchar(20) NOT NULL,
  PRIMARY KEY (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `password` varchar(100) NOT NULL,
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `catalog_products` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `name` varchar(120) NOT NULL,
  `price` bigint(20) unsigned NOT NULL,
  `archived` tinyint(1) DEFAULT 0,
  `website_published` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_id` (`company_id`,`id`),
  UNIQUE KEY `company_id_2` (`company_id`,`name`),
  CONSTRAINT `catalog_products_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `companies` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `brand_color` char(7) NOT NULL DEFAULT '#673ab7',
  `brand_name` varchar(120) DEFAULT NULL,
  `brand_text_color` char(7) NOT NULL DEFAULT '#293348',
  `brand_marquee` varchar(240) DEFAULT NULL,
  `brand_name_position` varchar(12) NOT NULL DEFAULT 'marquee',
  `certificate_school_number` varchar(60) DEFAULT NULL,
  `sale_rate` int(10) unsigned NOT NULL DEFAULT 0,
  `sponsor_rate` int(10) unsigned NOT NULL DEFAULT 0,
  `sponsor_levels` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `rank_name` varchar(60) DEFAULT NULL,
  `rank_target` bigint(20) unsigned NOT NULL DEFAULT 0,
  `rank_rate` int(10) unsigned NOT NULL DEFAULT 0,
  `logo` mediumblob DEFAULT NULL,
  `logo_type` varchar(20) DEFAULT NULL,
  `status_settings` text DEFAULT NULL,
  `certificate_custom_themes` longtext DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `company_activity` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `actor_id` int(10) unsigned NOT NULL,
  `action` varchar(180) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`),
  KEY `actor_id` (`actor_id`),
  CONSTRAINT `company_activity_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  CONSTRAINT `company_activity_ibfk_2` FOREIGN KEY (`actor_id`) REFERENCES `portal_accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `crm_leads` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `status` enum('new','contacted','qualified','won','lost') NOT NULL DEFAULT 'new',
  `follow_up` date DEFAULT NULL,
  `notes` varchar(1000) NOT NULL,
  `archived` tinyint(1) DEFAULT 0,
  `lead_source` varchar(120) DEFAULT '',
  `product_interest` varchar(120) DEFAULT '',
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`status`,`follow_up`),
  KEY `crm_lead_year` (`company_id`,`archived`,`created_at`),
  CONSTRAINT `crm_leads_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ecom_product_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_slug` varchar(250) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `ecom_product_categories_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ecom_product_features` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_product` varchar(250) DEFAULT NULL,
  `field_feature_value` varchar(250) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `ecom_product_features_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ecom_product_options` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_product` varchar(250) DEFAULT NULL,
  `field_option_value` varchar(250) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `ecom_product_options_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_attendance` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_employee` varchar(250) DEFAULT NULL,
  `field_date` date DEFAULT NULL,
  `field_check_in` time DEFAULT NULL,
  `field_check_out` time DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `hrms_attendance_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_daily_attendance` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_date` date DEFAULT NULL,
  `field_present_count` decimal(16,4) DEFAULT NULL,
  `field_absent_count` decimal(16,4) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `hrms_daily_attendance_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employees` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_employee_code` varchar(250) DEFAULT NULL,
  `field_email` varchar(250) DEFAULT NULL,
  `field_department` varchar(250) DEFAULT NULL,
  `field_joining_date` date DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `hrms_employees_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_leave_requests` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_employee` varchar(250) DEFAULT NULL,
  `field_from_date` date DEFAULT NULL,
  `field_to_date` date DEFAULT NULL,
  `field_reason` text DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `hrms_leave_requests_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_leave_types` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_annual_allowance` decimal(16,4) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `hrms_leave_types_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_challans` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_challan_date` date DEFAULT NULL,
  `field_from_godown` varchar(250) DEFAULT NULL,
  `field_to_location` varchar(250) DEFAULT NULL,
  `field_quantity` decimal(16,4) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `inventory_challans_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_godown_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `inventory_godown_categories_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_godowns` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_category` varchar(250) DEFAULT NULL,
  `field_location` text DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `inventory_godowns_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_inventory_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_item` varchar(250) DEFAULT NULL,
  `field_transaction_date` date DEFAULT NULL,
  `field_movement_quantity` decimal(16,4) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `inventory_inventory_log_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_item_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `inventory_item_categories_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_item_stock` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_item` varchar(250) DEFAULT NULL,
  `field_godown` varchar(250) DEFAULT NULL,
  `field_quantity` decimal(16,4) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `inventory_item_stock_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_item_units` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_symbol` varchar(250) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `inventory_item_units_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_item_variants` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_item` varchar(250) DEFAULT NULL,
  `field_variant_code` varchar(250) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `inventory_item_variants_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_sku` varchar(250) DEFAULT NULL,
  `field_category` varchar(250) DEFAULT NULL,
  `field_unit` varchar(250) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `inventory_items_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_stock` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_godown` varchar(250) DEFAULT NULL,
  `field_quantity` decimal(16,4) DEFAULT NULL,
  `field_snapshot_date` date DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `inventory_stock_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_transaction_types` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_movement_direction` varchar(250) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `inventory_transaction_types_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lms_batches` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_course` varchar(250) DEFAULT NULL,
  `field_start_date` date DEFAULT NULL,
  `field_end_date` date DEFAULT NULL,
  `website_published` tinyint(1) DEFAULT 0,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `lms_batches_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lms_course_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `lms_course_categories_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lms_course_content` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_course` varchar(250) DEFAULT NULL,
  `field_content_link` varchar(250) DEFAULT NULL,
  `field_content_notes` text DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `lms_course_content_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lms_courses` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_course_code` varchar(250) DEFAULT NULL,
  `field_category` varchar(250) DEFAULT NULL,
  `field_fee` decimal(16,4) DEFAULT NULL,
  `website_published` tinyint(1) DEFAULT 0,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `lms_courses_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lms_fee_calendar` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_student` varchar(250) DEFAULT NULL,
  `field_due_date` date DEFAULT NULL,
  `field_amount` decimal(16,4) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `lms_fee_calendar_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lms_fee_collection` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_student` varchar(250) DEFAULT NULL,
  `field_amount` decimal(16,4) DEFAULT NULL,
  `field_payment_date` date DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `lms_fee_collection_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lms_receipts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_student` varchar(250) DEFAULT NULL,
  `field_receipt_number` varchar(250) DEFAULT NULL,
  `field_amount` decimal(16,4) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `lms_receipts_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lms_student_courses` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_student` varchar(250) DEFAULT NULL,
  `field_course` varchar(250) DEFAULT NULL,
  `field_enrolment_date` date DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `lms_student_courses_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lms_students` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_student_code` varchar(250) DEFAULT NULL,
  `field_email` varchar(250) DEFAULT NULL,
  `field_phone` varchar(250) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `lms_students_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lms_subjects` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_course` varchar(250) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `lms_subjects_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lms_topics` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_subject` varchar(250) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `lms_topics_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `master_clients` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed','cancelled') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_contact_name` varchar(250) DEFAULT NULL,
  `field_email` varchar(250) DEFAULT NULL,
  `field_phone` varchar(250) DEFAULT NULL,
  `field_address` text DEFAULT NULL,
  `field_website` varchar(250) DEFAULT NULL,
  `field_project_or_service` varchar(250) DEFAULT NULL,
  `field_payment_status` varchar(250) DEFAULT NULL,
  `field_project_total` decimal(14,2) DEFAULT NULL,
  `field_next_review` date DEFAULT NULL,
  `field_review_notes` text DEFAULT NULL,
  `field_hosting_notes` text DEFAULT NULL,
  `field_50_due_date` date DEFAULT NULL,
  `field_50_received_on` date DEFAULT NULL,
  `field_30_due_date` date DEFAULT NULL,
  `field_30_received_on` date DEFAULT NULL,
  `field_20_due_date` date DEFAULT NULL,
  `field_20_received_on` date DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `master_clients_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `version` varchar(255) NOT NULL,
  `class` varchar(255) NOT NULL,
  `group` varchar(255) NOT NULL,
  `namespace` varchar(255) NOT NULL,
  `time` int(11) NOT NULL,
  `batch` int(11) unsigned NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mlm_commissions` (
  `company_id` int(10) unsigned NOT NULL,
  `order_id` int(10) unsigned NOT NULL,
  `member_id` int(10) unsigned NOT NULL,
  `level` int(10) unsigned NOT NULL,
  `amount` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`company_id`,`order_id`,`member_id`),
  KEY `company_id` (`company_id`,`member_id`),
  CONSTRAINT `mlm_commissions_ibfk_1` FOREIGN KEY (`company_id`, `order_id`) REFERENCES `sales_orders` (`company_id`, `id`),
  CONSTRAINT `mlm_commissions_ibfk_2` FOREIGN KEY (`company_id`, `member_id`) REFERENCES `mlm_members` (`company_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mlm_members` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `sponsor_id` int(10) unsigned DEFAULT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `placement_id` int(10) unsigned DEFAULT NULL,
  `placement_side` enum('left','right') DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_id_id` (`company_id`,`id`),
  UNIQUE KEY `company_id_email` (`company_id`,`email`),
  UNIQUE KEY `company_id` (`company_id`,`placement_id`,`placement_side`),
  KEY `mlm_members_company_id_sponsor_id_foreign` (`company_id`,`sponsor_id`),
  CONSTRAINT `mlm_members_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  CONSTRAINT `mlm_members_company_id_sponsor_id_foreign` FOREIGN KEY (`company_id`, `sponsor_id`) REFERENCES `mlm_members` (`company_id`, `id`),
  CONSTRAINT `mlm_placement_fk` FOREIGN KEY (`company_id`, `placement_id`) REFERENCES `mlm_members` (`company_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mlm_payouts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `member_id` int(10) unsigned NOT NULL,
  `amount` bigint(20) unsigned NOT NULL,
  `status` enum('requested','approved','paid','rejected') NOT NULL,
  `payment_reference` varchar(120) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_id` (`company_id`,`payment_reference`),
  KEY `company_id_2` (`company_id`,`member_id`),
  CONSTRAINT `mlm_payouts_ibfk_1` FOREIGN KEY (`company_id`, `member_id`) REFERENCES `mlm_members` (`company_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `portal_accounts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned DEFAULT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `member_id` int(10) unsigned DEFAULT NULL,
  `demo_modules` text DEFAULT NULL,
  `disabled` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `member_id` (`member_id`),
  KEY `mlm_account_member_fk` (`company_id`,`member_id`),
  CONSTRAINT `mlm_account_member_fk` FOREIGN KEY (`company_id`, `member_id`) REFERENCES `mlm_members` (`company_id`, `id`),
  CONSTRAINT `mlm_accounts_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sales_orders` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `member_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `quantity` int(10) unsigned NOT NULL,
  `total` bigint(20) unsigned NOT NULL,
  `commission_plan` varchar(500) NOT NULL,
  `status` enum('pending','confirmed','returned','cancelled') NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_id` (`company_id`,`id`),
  KEY `company_id_2` (`company_id`,`member_id`),
  KEY `company_id_3` (`company_id`,`product_id`),
  CONSTRAINT `sales_orders_ibfk_1` FOREIGN KEY (`company_id`, `member_id`) REFERENCES `mlm_members` (`company_id`, `id`),
  CONSTRAINT `sales_orders_ibfk_2` FOREIGN KEY (`company_id`, `product_id`) REFERENCES `catalog_products` (`company_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `setup_branches` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_branch_code` varchar(250) DEFAULT NULL,
  `field_branch_in_charge` varchar(250) DEFAULT NULL,
  `field_email` varchar(250) DEFAULT NULL,
  `field_address` text DEFAULT NULL,
  `field_city` varchar(250) DEFAULT NULL,
  `field_assigned_tab_module` varchar(250) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `setup_branches_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `visit_location_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `visit_location_categories_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `visit_location_types` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `visit_location_types_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `visit_locations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_address` text DEFAULT NULL,
  `field_latitude` decimal(16,4) DEFAULT NULL,
  `field_longitude` decimal(16,4) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `visit_locations_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `visit_map_activity` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_activity_date` date DEFAULT NULL,
  `field_latitude` decimal(16,4) DEFAULT NULL,
  `field_longitude` decimal(16,4) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `visit_map_activity_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `visit_map_routes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_start_location` varchar(250) DEFAULT NULL,
  `field_end_location` varchar(250) DEFAULT NULL,
  `field_distance_km` decimal(16,4) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `visit_map_routes_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `visit_mobile_activity` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_user` varchar(250) DEFAULT NULL,
  `field_activity_date` date DEFAULT NULL,
  `field_activity_details` text DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `visit_mobile_activity_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `visit_setup` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_setting_value` varchar(250) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `visit_setup_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `visit_vehicles` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_registration_number` varchar(250) DEFAULT NULL,
  `field_driver` varchar(250) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `visit_vehicles_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `visit_visits` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_customer` varchar(250) DEFAULT NULL,
  `field_location` varchar(250) DEFAULT NULL,
  `field_visit_date` date DEFAULT NULL,
  `field_outcome` text DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `visit_visits_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `website_banners` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_image_url` varchar(250) DEFAULT NULL,
  `field_link_url` varchar(250) DEFAULT NULL,
  `field_display_order` decimal(16,4) DEFAULT NULL,
  `website_published` tinyint(1) DEFAULT 0,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `website_banners_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `website_featured_courses` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_course` varchar(250) DEFAULT NULL,
  `field_display_order` decimal(16,4) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `website_featured_courses_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `website_metadata` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_page_path` varchar(250) DEFAULT NULL,
  `field_meta_description` text DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `website_metadata_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `website_page_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `record_status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `details` text NOT NULL,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  `field_slug` varchar(250) DEFAULT NULL,
  `custom_status` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`,`archived`,`id`),
  CONSTRAINT `website_page_categories_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `portal_demo_roles` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int(10) unsigned NOT NULL,
  `name` varchar(80) NOT NULL,
  `modules` text NOT NULL,
  `permissions` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_id` (`company_id`,`name`),
  CONSTRAINT `portal_demo_roles_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'2026-12-02-000001','App\\Database\\Migrations\\CreateMlmTables','default','App',1796190384,1),(2,'2026-12-02-000002','App\\Database\\Migrations\\AddMlmOperations','default','App',1796192369,2),(3,'2026-12-02-000003','App\\Database\\Migrations\\AddMlmCompanyLogo','default','App',1796192523,3),(4,'2026-12-02-000004','App\\Database\\Migrations\\CreateCrmLeads','default','App',1796196493,4),(5,'2026-12-02-000005','App\\Database\\Migrations\\AddMlmRecordLifecycle','default','App',1796196664,5),(6,'2026-12-02-000006','App\\Database\\Migrations\\CreateCompanyModuleRecords','default','App',1796197163,6),(7,'2026-12-02-000007','App\\Database\\Migrations\\AddCrmReportingFields','default','App',1796197242,7),(8,'2026-12-02-000008','App\\Database\\Migrations\\SeparateModuleTables','default','App',1796197739,8),(9,'2026-12-02-000009','App\\Database\\Migrations\\AddModuleFieldColumns','default','App',1796197789,9),(10,'2026-12-02-000010','App\\Database\\Migrations\\AddPortalDemoAccess','default','App',1796198283,10),(11,'2026-12-02-000011','App\\Database\\Migrations\\CreateDemoRoles','default','App',1796202689,11),(12,'2026-12-02-000012','App\\Database\\Migrations\\AddClientProjectFields','default','App',1796203789,12),(13,'2026-12-02-000013','App\\Database\\Migrations\\AddCancelledClientStatus','default','App',1796204526,13),(14,'2026-12-02-000014','App\\Database\\Migrations\\AddWebsitePublishing','default','App',1796205944,14),(15,'2026-12-02-000015','App\\Database\\Migrations\\AddCompanyStatusSettings','default','App',1796209345,15),(16,'2026-12-02-000016','App\\Database\\Migrations\\AddCustomRecordStatus','default','App',1796209562,16);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

