-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: konekta_balsa_db
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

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

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_logs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `table_name` varchar(100) DEFAULT NULL,
  `record_id` int(10) unsigned DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_activity_logs_user` (`user_id`),
  KEY `idx_activity_logs_action` (`action`),
  KEY `idx_activity_logs_table` (`table_name`),
  KEY `idx_activity_logs_created` (`created_at`),
  CONSTRAINT `fk_activity_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` VALUES (1,1,'Verified 50% GCash down payment and confirmed reservation','reservations',1,'{\"status\":\"pending\"}','{\"status\":\"confirmed\",\"amount_paid\":4650}','127.0.0.1','2026-11-09 01:10:34'),(2,1,'Approved trainee enrollment for OWL-2026-B1','trainee_enrollments',1,'{\"status\":\"pending\"}','{\"status\":\"approved\"}','127.0.0.1','2026-11-09 01:10:34'),(3,1,'Issued certificate KB-CERT-2026-0001','certificates',1,NULL,'{\"certificate_number\":\"KB-CERT-2026-0001\"}','127.0.0.1','2026-11-09 01:10:34'),(4,1,'Approved UPMSI coral monitoring research reservation','research_reservations',1,'{\"status\":\"pending\"}','{\"status\":\"approved\"}','127.0.0.1','2026-11-09 01:10:34'),(5,7,'User signed in','users',7,NULL,NULL,'::1','2026-11-09 01:30:30'),(6,1,'User signed in','users',1,NULL,NULL,'::1','2026-11-09 11:12:51'),(7,1,'record_onsite_cash_payment','payments',8,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261109-2407\"}',NULL,'2026-11-09 11:24:41'),(8,1,'admin_refund_payment','payments',9,'{\"original_payment_id\":8}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-09 11:24:41'),(9,1,'record_onsite_cash_payment','payments',10,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261109-FD6A\"}',NULL,'2026-11-09 11:27:24'),(10,1,'admin_refund_payment','payments',11,'{\"original_payment_id\":10}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-09 11:27:24'),(11,1,'User signed out','users',1,NULL,NULL,'::1','2026-11-09 12:21:44'),(12,2,'User signed in','users',2,NULL,NULL,'::1','2026-11-09 12:21:48'),(13,2,'User signed out','users',2,NULL,NULL,'::1','2026-11-09 12:43:33'),(14,1,'User signed in','users',1,NULL,NULL,'::1','2026-11-09 12:43:37'),(15,1,'record_onsite_cash_payment','payments',12,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261109-5090\"}',NULL,'2026-11-09 14:13:15'),(16,1,'admin_refund_payment','payments',13,'{\"original_payment_id\":12}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-09 14:13:15'),(17,1,'record_onsite_cash_payment','payments',14,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261109-42F4\"}',NULL,'2026-11-09 14:15:30'),(18,1,'admin_refund_payment','payments',15,'{\"original_payment_id\":14}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-09 14:15:30'),(19,1,'User signed out','users',1,NULL,NULL,'::1','2026-11-09 15:43:43'),(20,7,'User signed in','users',7,NULL,NULL,'::1','2026-11-09 15:43:47'),(21,1,'record_onsite_cash_payment','payments',16,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261109-0980\"}',NULL,'2026-11-09 15:53:49'),(22,1,'admin_refund_payment','payments',17,'{\"original_payment_id\":16}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-09 15:53:49'),(23,7,'User signed out','users',7,NULL,NULL,'::1','2026-11-09 16:23:37'),(24,3,'User signed in','users',3,NULL,NULL,'::1','2026-11-09 16:23:43'),(25,1,'record_onsite_cash_payment','payments',18,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261109-94EC\"}',NULL,'2026-11-09 16:47:02'),(26,1,'admin_refund_payment','payments',19,'{\"original_payment_id\":18}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-09 16:47:02'),(27,3,'User signed out','users',3,NULL,NULL,'::1','2026-11-09 19:32:50'),(28,1,'record_onsite_cash_payment','payments',20,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261109-BE35\"}',NULL,'2026-11-09 19:56:48'),(29,1,'admin_refund_payment','payments',21,'{\"original_payment_id\":20}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-09 19:56:48'),(30,1,'record_onsite_cash_payment','payments',22,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261109-560D\"}',NULL,'2026-11-09 19:59:02'),(31,1,'admin_refund_payment','payments',23,'{\"original_payment_id\":22}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-09 19:59:02'),(32,1,'record_onsite_cash_payment','payments',24,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261109-4D33\"}',NULL,'2026-11-09 20:05:58'),(33,1,'admin_refund_payment','payments',25,'{\"original_payment_id\":24}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-09 20:05:58');

--
-- Table structure for table `amenities`
--

DROP TABLE IF EXISTS `amenities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `amenities` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_amenities_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `amenities`
--

INSERT INTO `amenities` VALUES (1,'Kitchen with Gasul & Utensils','bi-fire','2026-11-13 01:28:58'),(2,'12 Beds with Bedsheets, Pillow & Blanket','bi-moon-stars','2026-11-13 01:28:58'),(3,'Tables and Chairs','bi-columns-gap','2026-11-13 01:28:58'),(4,'Hammock / Duyan','bi-wind','2026-11-13 01:28:58'),(5,'Grills / Ihawan','bi-fire','2026-11-13 01:28:58'),(6,'Toilet for wewe ONLY','bi-door-open','2026-11-13 01:28:58'),(7,'Flooring - WPC','bi-grid-3x3','2026-11-13 01:28:58'),(8,'SOLAR with Lights & Phone Charging','bi-lightning-charge','2026-11-13 01:28:58'),(9,'2 Unit of Kayaks (Double/Single)','bi-water','2026-11-13 01:28:58'),(10,'Lifevest (In any sizes)','bi-life-preserver','2026-11-13 01:28:58'),(11,'Shuttleboat as your Service anytime','bi-tsunami','2026-11-13 01:28:58'),(12,'Use of Toilets & Shower rooms','bi-droplet','2026-11-13 01:28:58'),(13,'Use of Ice Box','bi-snow','2026-11-13 01:28:58'),(14,'2 Lifeguards','bi-shield-check','2026-11-13 01:28:58'),(15,'2 Boatman','bi-person-badge','2026-11-13 01:28:58'),(16,'4 Tour Destinations Included','bi-compass','2026-11-13 01:28:58');

--
-- Table structure for table `certificates`
--

DROP TABLE IF EXISTS `certificates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `certificates` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `enrollment_id` int(10) unsigned NOT NULL,
  `certificate_number` varchar(40) NOT NULL,
  `issued_by` int(10) unsigned NOT NULL,
  `issued_at` date NOT NULL,
  `valid_until` date DEFAULT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_certificates_enrollment` (`enrollment_id`),
  UNIQUE KEY `uk_certificates_number` (`certificate_number`),
  KEY `fk_certificates_issued_by` (`issued_by`),
  CONSTRAINT `fk_certificates_enrollment` FOREIGN KEY (`enrollment_id`) REFERENCES `trainee_enrollments` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_certificates_issued_by` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `certificates`
--

INSERT INTO `certificates` VALUES (1,4,'KB-CERT-2026-0001',1,'2026-11-01','2028-10-31','Certified Coastal Hospitality Safety & BLS Responder ��� With Distinction','2026-11-09 01:10:34');

--
-- Table structure for table `cottage_amenities`
--

DROP TABLE IF EXISTS `cottage_amenities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cottage_amenities` (
  `cottage_id` int(10) unsigned NOT NULL,
  `amenity_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`cottage_id`,`amenity_id`),
  KEY `fk_cottage_amenities_amenity` (`amenity_id`),
  CONSTRAINT `fk_cottage_amenities_amenity` FOREIGN KEY (`amenity_id`) REFERENCES `amenities` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cottage_amenities_cottage` FOREIGN KEY (`cottage_id`) REFERENCES `cottages` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cottage_amenities`
--

INSERT INTO `cottage_amenities` VALUES (1,1),(1,2),(1,3),(1,4),(1,5),(1,6),(1,7),(1,8),(1,9),(1,10),(1,11),(1,12),(1,13),(1,14),(1,15),(1,16),(2,1),(2,2),(2,3),(2,4),(2,5),(2,6),(2,7),(2,8),(2,9),(2,10),(2,11),(2,12),(2,13),(2,14),(2,15),(2,16),(3,1),(3,2),(3,3),(3,4),(3,5),(3,6),(3,7),(3,8),(3,9),(3,10),(3,11),(3,12),(3,13),(3,14),(3,15),(3,16),(4,1),(4,2),(4,3),(4,4),(4,5),(4,6),(4,7),(4,8),(4,9),(4,10),(4,11),(4,12),(4,13),(4,14),(4,15),(4,16),(5,1),(5,2),(5,3),(5,4),(5,5),(5,6),(5,7),(5,8),(5,9),(5,10),(5,11),(5,12),(5,13),(5,14),(5,15),(5,16),(6,1),(6,2),(6,3),(6,4),(6,5),(6,6),(6,7),(6,8),(6,9),(6,10),(6,11),(6,12),(6,13),(6,14),(6,15),(6,16);

--
-- Table structure for table `cottage_blackouts`
--

DROP TABLE IF EXISTS `cottage_blackouts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cottage_blackouts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `cottage_id` int(10) unsigned NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `reason` varchar(255) NOT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_blackouts_cottage_dates` (`cottage_id`,`start_date`,`end_date`),
  KEY `fk_blackouts_created_by` (`created_by`),
  CONSTRAINT `fk_blackouts_cottage` FOREIGN KEY (`cottage_id`) REFERENCES `cottages` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_blackouts_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_blackouts_dates` CHECK (`end_date` > `start_date`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cottage_blackouts`
--

INSERT INTO `cottage_blackouts` VALUES (1,5,'2026-12-04','2026-12-07','Scheduled bamboo pontoon re-lashing and solar battery inspection',1,'2026-11-09 01:10:34');

--
-- Table structure for table `cottage_images`
--

DROP TABLE IF EXISTS `cottage_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cottage_images` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `cottage_id` int(10) unsigned NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `caption` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cottage_images_cottage` (`cottage_id`),
  CONSTRAINT `fk_cottage_images_cottage` FOREIGN KEY (`cottage_id`) REFERENCES `cottages` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cottage_images`
--

INSERT INTO `cottage_images` VALUES (1,1,'cottages/balyena.jpg','Balyena Floating House at Labunusan Sandbar',1,'2026-11-13 01:28:58'),(2,2,'cottages/bluestar.jpg','Bluestar Floating House with kayaks and upper deck',1,'2026-11-13 01:28:58'),(3,3,'cottages/pawikan.jpg','Pawikan Floating House two-story veranda at golden hour',1,'2026-11-13 01:28:58'),(4,4,'cottages/tampal-puke.jpg','Tampal Puke Floating House moored in shallow crystal water',1,'2026-11-13 01:28:58'),(5,5,'cottages/kulapo.jpg','Kulapo Floating House with view deck tower',1,'2026-11-13 01:28:58'),(6,6,'cottages/dalagang-bukid.jpg','Dalagang Bukid Floating House with upper lounge deck',1,'2026-11-13 01:28:58');

--
-- Table structure for table `cottages`
--

DROP TABLE IF EXISTS `cottages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cottages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `slug` varchar(150) NOT NULL,
  `location_spot` varchar(120) DEFAULT 'Main Lagoon Mooring',
  `description` text DEFAULT NULL,
  `capacity` int(10) unsigned NOT NULL,
  `base_price` decimal(10,2) NOT NULL COMMENT 'Overnight weekday rate',
  `weekend_price` decimal(10,2) DEFAULT NULL COMMENT 'Overnight Fri-Sun rate',
  `day_use_price` decimal(10,2) DEFAULT NULL COMMENT 'Day tour rate (08:00-17:00)',
  `holiday_price` decimal(10,2) DEFAULT NULL,
  `status` enum('available','maintenance','retired') NOT NULL DEFAULT 'available',
  `featured_image` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cottages_slug` (`slug`),
  KEY `idx_cottages_status` (`status`),
  KEY `idx_cottages_sort` (`sort_order`),
  CONSTRAINT `chk_cottages_capacity` CHECK (`capacity` > 0),
  CONSTRAINT `chk_cottages_price` CHECK (`base_price` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cottages`
--

INSERT INTO `cottages` VALUES (1,'Balyena','balyena','Labunusan Sandbar — Docking Area','DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).',20,12000.00,15000.00,8500.00,20000.00,'available','cottages/balyena.jpg',1,'2026-11-13 01:28:58',NULL),(2,'Bluestar','bluestar','Labunusan Sandbar — Docking Area','DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).',20,12000.00,15000.00,8500.00,20000.00,'available','cottages/bluestar.jpg',2,'2026-11-13 01:28:58',NULL),(3,'Pawikan','pawikan','Labunusan Sandbar — Docking Area','DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).',20,12000.00,15000.00,8500.00,20000.00,'available','cottages/pawikan.jpg',3,'2026-11-13 01:28:58',NULL),(4,'Tampal Puke','tampal-puke','Labunusan Sandbar — Docking Area','DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).',20,12000.00,15000.00,8500.00,20000.00,'available','cottages/tampal-puke.jpg',4,'2026-11-13 01:28:58',NULL),(5,'Kulapo','kulapo','Labunusan Sandbar — Docking Area','DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).',20,12000.00,15000.00,8500.00,20000.00,'available','cottages/kulapo.jpg',5,'2026-11-13 01:28:58',NULL),(6,'Dalagang Bukid','dalagang-bukid','Labunusan Sandbar — Docking Area','DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).',20,12000.00,15000.00,8500.00,20000.00,'available','cottages/dalagang-bukid.jpg',6,'2026-11-13 01:28:58',NULL);

--
-- Table structure for table `educational_inquiries`
--

DROP TABLE IF EXISTS `educational_inquiries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `educational_inquiries` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `reference_code` varchar(32) NOT NULL,
  `school_name` varchar(255) NOT NULL,
  `contact_person` varchar(150) NOT NULL,
  `contact_number` varchar(50) NOT NULL,
  `email` varchar(150) NOT NULL,
  `participants_count` int(10) unsigned NOT NULL,
  `preferred_date` date NOT NULL,
  `program_name` varchar(150) NOT NULL,
  `purpose_of_visit` text NOT NULL,
  `additional_requirements` text DEFAULT NULL,
  `status` enum('new','in_review','responded','confirmed','declined') NOT NULL DEFAULT 'new',
  `admin_notes` text DEFAULT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `reference_code` (`reference_code`),
  KEY `idx_edu_status` (`status`),
  KEY `idx_edu_preferred_date` (`preferred_date`),
  KEY `fk_educational_user` (`user_id`),
  CONSTRAINT `fk_educational_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `educational_inquiries`
--


--
-- Table structure for table `enrollment_assessments`
--

DROP TABLE IF EXISTS `enrollment_assessments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `enrollment_assessments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `enrollment_id` int(10) unsigned NOT NULL,
  `skill_area` varchar(150) NOT NULL,
  `score` decimal(5,2) NOT NULL,
  `max_score` decimal(5,2) NOT NULL DEFAULT 100.00,
  `passed` tinyint(1) NOT NULL DEFAULT 1,
  `remarks` text DEFAULT NULL,
  `assessed_by` int(10) unsigned NOT NULL,
  `assessed_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_assessments_enrollment` (`enrollment_id`),
  KEY `fk_assessments_instructor` (`assessed_by`),
  CONSTRAINT `fk_assessments_enrollment` FOREIGN KEY (`enrollment_id`) REFERENCES `trainee_enrollments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_assessments_instructor` FOREIGN KEY (`assessed_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `enrollment_assessments`
--

INSERT INTO `enrollment_assessments` VALUES (1,4,'400m Timed Lagoon Swim & Treading',95.00,100.00,1,'Completed 400m in 7m 12s with strong form.',2,'2026-11-09 01:10:34'),(2,4,'Torpedo Buoy & Active Victim Tow',92.00,100.00,1,'Clean approach, secure cross-chest carry to floating platform.',2,'2026-11-09 01:10:34'),(3,4,'CPR / AED & Oxygen Administration',96.50,100.00,1,'Accurate compression depth and rapid bag-valve-mask seal.',2,'2026-11-09 01:10:34');

--
-- Table structure for table `login_attempts`
--

DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_attempts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `succeeded` tinyint(1) NOT NULL DEFAULT 0,
  `attempted_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_login_attempts_email_time` (`email`,`attempted_at`),
  KEY `idx_login_attempts_ip_time` (`ip_address`,`attempted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=132 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` VALUES (1,'admin@konekta.test','10.99.99.1',1,'2026-11-09 01:24:03'),(2,'trainee1@konekta.test','10.99.99.2',1,'2026-11-09 01:24:03'),(3,'researcher1@konekta.test','10.99.99.3',1,'2026-11-09 01:24:03'),(9,'admin@konekta.test','10.99.99.1',1,'2026-11-09 01:25:07'),(10,'trainee1@konekta.test','10.99.99.2',1,'2026-11-09 01:25:07'),(11,'researcher1@konekta.test','10.99.99.3',1,'2026-11-09 01:25:07'),(18,'researcher1@konekta.test','::1',1,'2026-11-09 01:30:30'),(19,'admin@konekta.test','10.99.99.1',1,'2026-11-09 10:29:39'),(20,'trainee1@konekta.test','10.99.99.2',1,'2026-11-09 10:29:39'),(21,'researcher1@konekta.test','10.99.99.3',1,'2026-11-09 10:29:39'),(28,'admin@konekta.test','10.99.99.1',1,'2026-11-09 10:53:22'),(29,'trainee1@konekta.test','10.99.99.2',1,'2026-11-09 10:53:23'),(30,'researcher1@konekta.test','10.99.99.3',1,'2026-11-09 10:53:23'),(37,'admin@konekta.test','10.99.99.1',1,'2026-11-09 10:55:12'),(38,'trainee1@konekta.test','10.99.99.2',1,'2026-11-09 10:55:12'),(39,'researcher1@konekta.test','10.99.99.3',1,'2026-11-09 10:55:12'),(46,'admin@konekta.test','::1',1,'2026-11-09 11:12:51'),(47,'admin@konekta.test','10.99.99.1',1,'2026-11-09 11:24:38'),(48,'trainee1@konekta.test','10.99.99.2',1,'2026-11-09 11:24:38'),(49,'researcher1@konekta.test','10.99.99.3',1,'2026-11-09 11:24:38'),(56,'admin@konekta.test','10.99.99.1',1,'2026-11-09 11:27:20'),(57,'trainee1@konekta.test','10.99.99.2',1,'2026-11-09 11:27:20'),(58,'researcher1@konekta.test','10.99.99.3',1,'2026-11-09 11:27:20'),(65,'staff@konekta.test','::1',1,'2026-11-09 12:21:48'),(66,'admin@konekta.test','::1',1,'2026-11-09 12:43:37'),(67,'admin@konekta.test','10.99.99.1',1,'2026-11-09 14:13:12'),(68,'trainee1@konekta.test','10.99.99.2',1,'2026-11-09 14:13:12'),(69,'researcher1@konekta.test','10.99.99.3',1,'2026-11-09 14:13:12'),(76,'admin@konekta.test','10.99.99.1',1,'2026-11-09 14:15:27'),(77,'trainee1@konekta.test','10.99.99.2',1,'2026-11-09 14:15:27'),(78,'researcher1@konekta.test','10.99.99.3',1,'2026-11-09 14:15:28'),(85,'researcher1@konekta.test','::1',1,'2026-11-09 15:43:47'),(86,'admin@konekta.test','10.99.99.1',1,'2026-11-09 15:53:46'),(87,'trainee1@konekta.test','10.99.99.2',1,'2026-11-09 15:53:46'),(88,'researcher1@konekta.test','10.99.99.3',1,'2026-11-09 15:53:46'),(95,'client1@konekta.test','::1',1,'2026-11-09 16:23:43'),(96,'admin@konekta.test','10.99.99.1',1,'2026-11-09 16:46:59'),(97,'trainee1@konekta.test','10.99.99.2',1,'2026-11-09 16:46:59'),(98,'researcher1@konekta.test','10.99.99.3',1,'2026-11-09 16:46:59'),(105,'admin@konekta.test','10.99.99.1',1,'2026-11-09 19:56:45'),(106,'trainee1@konekta.test','10.99.99.2',1,'2026-11-09 19:56:45'),(107,'researcher1@konekta.test','10.99.99.3',1,'2026-11-09 19:56:45'),(114,'admin@konekta.test','10.99.99.1',1,'2026-11-09 19:58:59'),(115,'trainee1@konekta.test','10.99.99.2',1,'2026-11-09 19:58:59'),(116,'researcher1@konekta.test','10.99.99.3',1,'2026-11-09 19:58:59'),(123,'admin@konekta.test','10.99.99.1',1,'2026-11-09 20:05:54'),(124,'trainee1@konekta.test','10.99.99.2',1,'2026-11-09 20:05:54'),(125,'researcher1@konekta.test','10.99.99.3',1,'2026-11-09 20:05:54'),(131,'client2@konekta.test','10.99.99.99',1,'2026-11-09 20:05:55');

--
-- Table structure for table `message_threads`
--

DROP TABLE IF EXISTS `message_threads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `message_threads` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `subject` varchar(255) NOT NULL,
  `category` enum('reservation','training','research','payment','general') NOT NULL DEFAULT 'general',
  `client_user_id` int(10) unsigned NOT NULL,
  `assigned_to` int(10) unsigned DEFAULT NULL,
  `reservation_id` int(10) unsigned DEFAULT NULL,
  `enrollment_id` int(10) unsigned DEFAULT NULL,
  `research_id` int(10) unsigned DEFAULT NULL,
  `inquiry_id` int(10) unsigned DEFAULT NULL,
  `status` enum('open','resolved','closed') NOT NULL DEFAULT 'open',
  `client_last_read_at` datetime DEFAULT NULL,
  `staff_last_read_at` datetime DEFAULT NULL,
  `last_message_at` datetime NOT NULL DEFAULT current_timestamp(),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_threads_client` (`client_user_id`),
  KEY `idx_threads_assigned` (`assigned_to`),
  KEY `idx_threads_status_last` (`status`,`last_message_at`),
  KEY `fk_threads_reservation` (`reservation_id`),
  KEY `fk_threads_enrollment` (`enrollment_id`),
  KEY `fk_threads_research` (`research_id`),
  KEY `fk_threads_inquiry` (`inquiry_id`),
  CONSTRAINT `fk_threads_assigned` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_threads_client` FOREIGN KEY (`client_user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_threads_enrollment` FOREIGN KEY (`enrollment_id`) REFERENCES `trainee_enrollments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_threads_inquiry` FOREIGN KEY (`inquiry_id`) REFERENCES `educational_inquiries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_threads_research` FOREIGN KEY (`research_id`) REFERENCES `research_reservations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_threads_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `message_threads`
--

INSERT INTO `message_threads` VALUES (1,'Boat transfer schedule & vegetarian grill options (KB-261101-A101)','reservation',3,2,1,NULL,NULL,NULL,'open','2026-11-09 20:05:57','2026-11-09 20:05:57','2026-11-09 01:10:34','2026-11-09 01:10:34','2026-11-09 20:05:57'),(2,'Wet-suit & fin sizing for Open Water Rescue Batch OWL-2026-B1','training',5,2,NULL,1,NULL,NULL,'open','2026-11-09 01:10:34','2026-11-09 01:10:34','2026-11-09 01:10:34','2026-11-09 01:10:34',NULL),(3,'Early 06:00 AM outrigger dispatch for HOBO logger deployment','research',7,1,NULL,NULL,1,NULL,'open','2026-11-09 01:10:34',NULL,'2026-11-09 01:10:34','2026-11-09 01:10:34',NULL);

--
-- Table structure for table `messages`
--

DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `messages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `thread_id` int(10) unsigned DEFAULT NULL,
  `sender_id` int(10) unsigned NOT NULL,
  `receiver_id` int(10) unsigned NOT NULL,
  `subject` varchar(255) NOT NULL DEFAULT '',
  `body` text NOT NULL,
  `parent_id` int(10) unsigned DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_messages_thread` (`thread_id`,`created_at`),
  KEY `idx_messages_sender` (`sender_id`),
  KEY `idx_messages_receiver` (`receiver_id`),
  KEY `idx_messages_parent` (`parent_id`),
  KEY `idx_messages_read` (`receiver_id`,`is_read`),
  CONSTRAINT `fk_messages_parent` FOREIGN KEY (`parent_id`) REFERENCES `messages` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_messages_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_messages_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_messages_thread` FOREIGN KEY (`thread_id`) REFERENCES `message_threads` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` VALUES (1,1,3,1,'Boat transfer schedule & vegetarian grill options (KB-261101-A101)','Good day Kuya Jessie team! We already submitted our 50% GCash deposit for Balsa Amihan. May we request an outrigger pickup from San Vicente pier at 1:30 PM, and can we pre-order fresh grilled fish and ensaladang lato?',NULL,1,'2026-11-09 10:15:28','2026-11-09 01:10:34'),(2,2,5,2,'Wet-suit & fin sizing for Open Water Rescue Batch OWL-2026-B1','Coach Marco, I wear EU 42 fins. Should I bring my own rescue whistle and dive mask for Day 1?',NULL,1,'2026-11-09 01:10:34','2026-11-09 01:10:34'),(3,2,2,5,'Re: Wet-suit & fin sizing for Open Water Rescue Batch OWL-2026-B1','Hi Carlo! We have EU 42 bi-fins and torpedo buoys reserved for you on Balsa Sinag. Please bring your own low-volume mask and pealess whistle.',2,0,NULL,'2026-11-09 01:10:34'),(4,3,7,1,'Early 06:00 AM outrigger dispatch for HOBO logger deployment','Hello Admin, our UPMSI field team of 4 will arrive at the main dock at 5:45 AM to catch slack low tide. Is Boatman Totoy available for the transfer to Balsa Sinag?',NULL,0,NULL,'2026-11-09 01:10:34');

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `type` enum('reservation','payment','training','research','message','system') NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user` (`user_id`),
  KEY `idx_notifications_read` (`user_id`,`is_read`),
  KEY `idx_notifications_type` (`type`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` VALUES (1,3,'reservation','Reservation KB-261101-A101 Confirmed','Your booking for Balsa Amihan ��� Sunrise Veranda has been confirmed. Down payment of ��4,650.00 verified.','/guest/reservations.php',0,NULL,'2026-11-09 01:10:34'),(2,4,'payment','Down Payment Verification Pending','We received your BDO transfer details (��5,900.00) for KB-261105-B204. Our team is verifying your receipt.','/guest/reservations.php',0,NULL,'2026-11-09 01:10:34'),(3,5,'training','Enrollment Approved ��� OWL-2026-B1','Welcome aboard! Your enrollment in Open Water & Lagoon Rescue Lifeguard Course is approved.','/trainee/enrollments.php',0,NULL,'2026-11-09 01:10:34'),(4,7,'research','Research Request RES-2611-001 Approved','Your marine field study on Balsa Sinag has been approved. Facility fee verified.','/researcher/projects.php',0,NULL,'2026-11-09 01:10:34'),(5,1,'payment','New Payment Receipt Uploaded','Rafael Soriano submitted a ��5,900.00 Bank Transfer proof for reservation KB-261105-B204.','/admin/reservations.php',0,NULL,'2026-11-09 01:10:34'),(6,3,'payment','Cash Payment Recorded (?500.00)','Official cash receipt CASH-261109-2407 recorded for KB-261101-A101.','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=8',0,NULL,'2026-11-09 11:24:41'),(7,3,'payment','Payment Refund Processed (?500.00)','Reason: Test refund reversal','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=9',0,NULL,'2026-11-09 11:24:41'),(8,3,'payment','Cash Payment Recorded (?500.00)','Official cash receipt CASH-261109-FD6A recorded for KB-261101-A101.','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=10',0,NULL,'2026-11-09 11:27:24'),(9,3,'payment','Payment Refund Processed (?500.00)','Reason: Test refund reversal','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=11',0,NULL,'2026-11-09 11:27:24'),(10,3,'payment','Cash Payment Recorded (?500.00)','Official cash receipt CASH-261109-5090 recorded for KB-261101-A101.','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=12',0,NULL,'2026-11-09 14:13:15'),(11,3,'payment','Payment Refund Processed (?500.00)','Reason: Test refund reversal','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=13',0,NULL,'2026-11-09 14:13:15'),(12,3,'payment','Cash Payment Recorded (?500.00)','Official cash receipt CASH-261109-42F4 recorded for KB-261101-A101.','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=14',0,NULL,'2026-11-09 14:15:30'),(13,3,'payment','Payment Refund Processed (?500.00)','Reason: Test refund reversal','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=15',0,NULL,'2026-11-09 14:15:30'),(14,3,'payment','Cash Payment Recorded (?500.00)','Official cash receipt CASH-261109-0980 recorded for KB-261101-A101.','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=16',0,NULL,'2026-11-09 15:53:49'),(15,3,'payment','Payment Refund Processed (?500.00)','Reason: Test refund reversal','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=17',0,NULL,'2026-11-09 15:53:49'),(16,3,'payment','Cash Payment Recorded (?500.00)','Official cash receipt CASH-261109-94EC recorded for KB-261101-A101.','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=18',0,NULL,'2026-11-09 16:47:02'),(17,3,'payment','Payment Refund Processed (?500.00)','Reason: Test refund reversal','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=19',0,NULL,'2026-11-09 16:47:02'),(18,3,'payment','Cash Payment Recorded (?500.00)','Official cash receipt CASH-261109-BE35 recorded for KB-261101-A101.','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=20',0,NULL,'2026-11-09 19:56:48'),(19,3,'payment','Payment Refund Processed (?500.00)','Reason: Test refund reversal','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=21',0,NULL,'2026-11-09 19:56:48'),(20,3,'payment','Cash Payment Recorded (?500.00)','Official cash receipt CASH-261109-560D recorded for KB-261101-A101.','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=22',0,NULL,'2026-11-09 19:59:02'),(21,3,'payment','Payment Refund Processed (?500.00)','Reason: Test refund reversal','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=23',0,NULL,'2026-11-09 19:59:02'),(22,3,'payment','Cash Payment Recorded (?500.00)','Official cash receipt CASH-261109-4D33 recorded for KB-261101-A101.','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=24',0,NULL,'2026-11-09 20:05:58'),(23,3,'payment','Payment Refund Processed (?500.00)','Reason: Test refund reversal','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=25',0,NULL,'2026-11-09 20:05:58');

--
-- Table structure for table `password_resets`
--

DROP TABLE IF EXISTS `password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_resets` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_password_resets_token` (`token_hash`),
  KEY `idx_password_resets_user` (`user_id`),
  KEY `idx_password_resets_expires` (`expires_at`),
  CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` VALUES (1,4,'cdb7b22b2ad1c46c5a2d7fbe80fc769375c2dba97f18cee6d9aee95aa5b6fdaa','2026-11-09 02:24:03','2026-11-09 01:24:03','2026-11-09 01:24:03'),(2,4,'caf8553f5e719aed016736da6347b581db5867094b9d3737a60dd4729cda7e97','2026-11-09 02:25:07','2026-11-09 01:25:07','2026-11-09 01:25:07'),(3,4,'5d44540eb8149aae40a8049017003aade67d3867a805a36369220df79595dddd','2026-11-09 11:29:40','2026-11-09 10:29:40','2026-11-09 10:29:40'),(4,4,'9bad9b8235d064f4a33f0d73713240075f23130c0d3d1c1cebac47e48fc757c6','2026-11-09 11:53:25','2026-11-09 10:53:26','2026-11-09 10:53:25'),(5,4,'bcd2a284cf1dc1034a0a9065d7f0a04b0108eac7caacb5d10a5023bd7fb306bd','2026-11-09 11:55:13','2026-11-09 10:55:13','2026-11-09 10:55:13'),(6,4,'dcc879d07810b5ded248e903e66e781da3000767b8d58bdb48c6f7fad3a87feb','2026-11-09 12:24:38','2026-11-09 11:24:38','2026-11-09 11:24:38'),(7,4,'b063f02edcbdc73153082edf551f9b4cfdc06594a5026c87de452de94ce1d1d9','2026-11-09 12:27:21','2026-11-09 11:27:21','2026-11-09 11:27:21'),(8,4,'0b17202b86b2b7b22f64a87b2a4c83314d8d819a0e6cab46fe8820c4739917ff','2026-11-09 15:13:12','2026-11-09 14:13:13','2026-11-09 14:13:12'),(9,4,'120379e4f499ebb920baeda3269b51f79b9137af66928bdbc205b203fabe4ed2','2026-11-09 15:15:28','2026-11-09 14:15:28','2026-11-09 14:15:28'),(10,4,'1a94c7a4e2f41b7dcbca97e8d05410f0034cbabf56e92df8ff032139ff11dd43','2026-11-09 16:53:47','2026-11-09 15:53:47','2026-11-09 15:53:47'),(11,4,'75c4f7cbbfa8dae2c37314628362c299377a68d73e1afbec9e064357a3910500','2026-11-09 17:46:59','2026-11-09 16:47:00','2026-11-09 16:46:59'),(12,4,'f8ed47971eda48c11beee653f7d0156eaa40271df36eea2f10e32785b3342842','2026-11-09 20:56:45','2026-11-09 19:56:45','2026-11-09 19:56:45'),(13,4,'0a4e869034b68e4f38ec6c5cc7037b7b31df1c1a09c00db484c78c89a241bff0','2026-11-09 20:58:59','2026-11-09 19:58:59','2026-11-09 19:58:59'),(14,4,'ebb0f6e71a6afe29127e091090ff820b9bdb660937fa3f9bb75587430b7f4eb8','2026-11-09 21:05:55','2026-11-09 20:05:55','2026-11-09 20:05:55');

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `reservation_id` int(10) unsigned DEFAULT NULL,
  `enrollment_id` int(10) unsigned DEFAULT NULL,
  `research_id` int(10) unsigned DEFAULT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_type` enum('down_payment','full_payment','balance','refund') NOT NULL,
  `payment_method` enum('cash','gcash','maya','bank_transfer','demo') NOT NULL,
  `is_demo` tinyint(1) NOT NULL DEFAULT 0,
  `reference_number` varchar(100) DEFAULT NULL,
  `proof_image` varchar(255) DEFAULT NULL,
  `status` enum('pending','verified','rejected','refunded') NOT NULL DEFAULT 'pending',
  `verified_by` int(10) unsigned DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_payments_reservation` (`reservation_id`),
  KEY `idx_payments_enrollment` (`enrollment_id`),
  KEY `idx_payments_research` (`research_id`),
  KEY `idx_payments_user` (`user_id`),
  KEY `idx_payments_status` (`status`,`is_demo`),
  KEY `fk_payments_verified_by` (`verified_by`),
  CONSTRAINT `fk_payments_enrollment` FOREIGN KEY (`enrollment_id`) REFERENCES `trainee_enrollments` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_research` FOREIGN KEY (`research_id`) REFERENCES `research_reservations` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_payments_amount` CHECK (`amount` > 0),
  CONSTRAINT `chk_payments_single_target` CHECK ((`reservation_id` is not null) + (`enrollment_id` is not null) + (`research_id` is not null) = 1)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` VALUES (1,1,NULL,NULL,3,4650.00,'down_payment','gcash',0,'GC-9084127731',NULL,'verified',1,'2026-11-09 01:10:34',NULL,'50% down payment verified against resort GCash ledger.','2026-11-09 01:10:34',NULL),(2,2,NULL,NULL,4,5900.00,'down_payment','bank_transfer',0,'BDO-44109823',NULL,'pending',NULL,NULL,NULL,'Uploaded BDO instapay receipt; awaiting admin verification.','2026-11-09 01:10:34',NULL),(3,3,NULL,NULL,3,6400.00,'full_payment','cash',0,'OR-2026-0118',NULL,'verified',1,'2026-10-26 01:10:34',NULL,'Full settlement upon check-in.','2026-11-09 01:10:34',NULL),(4,NULL,1,NULL,5,12500.00,'full_payment','gcash',0,'GC-7721904412',NULL,'verified',1,'2026-11-09 01:10:34',NULL,'Full tuition for Open Water Lifeguard Course.','2026-11-09 01:10:34',NULL),(5,NULL,3,NULL,6,3900.00,'down_payment','demo',1,'DEMO-882104',NULL,'verified',1,'2026-11-09 01:10:34',NULL,'Demo checkout 50% tuition deposit.','2026-11-09 01:10:34',NULL),(6,NULL,4,NULL,5,9200.00,'full_payment','cash',0,'OR-2026-0094',NULL,'verified',1,'2026-10-10 01:10:34',NULL,'Paid at resort office.','2026-11-09 01:10:34',NULL),(7,NULL,NULL,1,7,3000.00,'full_payment','bank_transfer',0,'LBP-55301982',NULL,'verified',1,'2026-11-09 01:10:34',NULL,'UPMSI institutional research facility fee.','2026-11-09 01:10:34',NULL);

--
-- Table structure for table `research_documents`
--

DROP TABLE IF EXISTS `research_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `research_documents` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `research_id` int(10) unsigned NOT NULL,
  `doc_type` enum('proposal','endorsement_letter','ethics_clearance','school_id','final_output','other') NOT NULL DEFAULT 'proposal',
  `title` varchar(200) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `uploaded_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_research_docs_research` (`research_id`),
  KEY `fk_research_docs_user` (`uploaded_by`),
  CONSTRAINT `fk_research_docs_research` FOREIGN KEY (`research_id`) REFERENCES `research_reservations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_research_docs_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `research_documents`
--


--
-- Table structure for table `research_reservations`
--

DROP TABLE IF EXISTS `research_reservations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `research_reservations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `reference_code` varchar(20) NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `cottage_id` int(10) unsigned DEFAULT NULL COMMENT 'Optional floating platform base',
  `title` varchar(300) NOT NULL,
  `institution` varchar(200) DEFAULT NULL,
  `adviser_name` varchar(150) DEFAULT NULL,
  `adviser_email` varchar(255) DEFAULT NULL,
  `research_type` enum('thesis','dissertation','field_study','survey','other') NOT NULL,
  `description` text DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `participants_count` int(10) unsigned DEFAULT 1,
  `equipment_needed` text DEFAULT NULL,
  `fee` decimal(10,2) NOT NULL DEFAULT 1500.00,
  `amount_paid` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_status` enum('unpaid','partial','paid','waived') NOT NULL DEFAULT 'unpaid',
  `status` enum('pending','approved','ongoing','completed','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_research_reference` (`reference_code`),
  KEY `idx_research_user` (`user_id`),
  KEY `idx_research_cottage` (`cottage_id`),
  KEY `idx_research_status` (`status`),
  KEY `idx_research_dates` (`start_date`,`end_date`),
  KEY `fk_research_approved_by` (`approved_by`),
  CONSTRAINT `fk_research_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_research_cottage` FOREIGN KEY (`cottage_id`) REFERENCES `cottages` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_research_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_research_dates` CHECK (`end_date` >= `start_date`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `research_reservations`
--

INSERT INTO `research_reservations` VALUES (1,'RES-2611-001',7,4,'Diel Dissolved Oxygen & Coral Recruitment Monitoring Along Mooring Channel A���D','UP Marine Science Institute','Dr. Arturo Gomez','agomez@msi.upd.edu.ph','field_study','Deployment of four HOBO temperature/light loggers and non-destructive photo-quadrat transects around floating cottage anchor blocks to assess shading effects on juvenile Porites colonies.','2026-11-17','2026-11-20',4,'Balsa Sinag rinse tank, 12V solar charging port for multi-parameter sonde, outrigger transfer at 06:00 AM.',3000.00,3000.00,'paid','approved','Approved. Coordinate with Lifeguard Instructor Marco for sanctuary buoy access.',1,'2026-11-09 01:10:34','2026-11-09 01:10:34',NULL),(2,'RES-2611-002',8,NULL,'Seagrass Macroinvertebrate Diversity in Managed Eco-Tourism Lagoons (Undergraduate Thesis)','Silliman University','Dr. Elena Pascual','researcher1@konekta.test','thesis','Visual belt-transect survey of epifaunal invertebrates across three depth zones in the seagrass buffer zone.','2026-11-25','2026-11-27',2,'Two sets of snorkel gear, quadrat frames (brought by team), and dry storage locker.',1500.00,0.00,'unpaid','pending',NULL,NULL,NULL,'2026-11-09 01:10:34',NULL);

--
-- Table structure for table `researcher_profiles`
--

DROP TABLE IF EXISTS `researcher_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `researcher_profiles` (
  `user_id` int(10) unsigned NOT NULL,
  `institution` varchar(200) NOT NULL,
  `department` varchar(150) DEFAULT NULL,
  `program` varchar(150) DEFAULT NULL,
  `student_or_faculty_id` varchar(80) DEFAULT NULL,
  `adviser_name` varchar(150) DEFAULT NULL,
  `adviser_email` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`),
  CONSTRAINT `fk_researcher_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `researcher_profiles`
--

INSERT INTO `researcher_profiles` VALUES (7,'UP Marine Science Institute','Coral Reef Ecology Lab','PhD Marine Science','UPMSI-2024-081','Dr. Arturo Gomez','agomez@msi.upd.edu.ph','2026-11-09 01:10:34',NULL),(8,'Silliman University','Institute of Environmental & Marine Sciences','BS Marine Biology','SU-2023-4192','Dr.Elena Pascual','researcher1@konekta.test','2026-11-09 01:10:34',NULL);

--
-- Table structure for table `reservation_activities`
--

DROP TABLE IF EXISTS `reservation_activities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reservation_activities` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `reservation_id` int(10) unsigned NOT NULL,
  `activity_id` int(10) unsigned NOT NULL,
  `quantity` int(10) unsigned NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(10,2) NOT NULL,
  `scheduled_date` date DEFAULT NULL,
  `scheduled_time` time DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_res_activities_reservation` (`reservation_id`),
  KEY `idx_res_activities_activity` (`activity_id`),
  CONSTRAINT `fk_res_activities_activity` FOREIGN KEY (`activity_id`) REFERENCES `water_activities` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_res_activities_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_res_activities_qty` CHECK (`quantity` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reservation_activities`
--

INSERT INTO `reservation_activities` VALUES (1,1,1,1,750.00,750.00,'2026-11-15','08:00:00','2026-11-09 01:10:34'),(2,1,2,1,950.00,950.00,'2026-11-15','14:00:00','2026-11-09 01:10:34'),(3,2,3,1,1400.00,1400.00,'2026-11-22','16:30:00','2026-11-09 01:10:34');

--
-- Table structure for table `reservation_status_history`
--

DROP TABLE IF EXISTS `reservation_status_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reservation_status_history` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `reservation_id` int(10) unsigned NOT NULL,
  `from_status` varchar(30) DEFAULT NULL,
  `to_status` varchar(30) NOT NULL,
  `changed_by` int(10) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_res_history_reservation` (`reservation_id`),
  KEY `fk_res_history_user` (`changed_by`),
  CONSTRAINT `fk_res_history_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_res_history_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reservation_status_history`
--

INSERT INTO `reservation_status_history` VALUES (1,1,NULL,'pending',3,'Reservation submitted by guest.','2026-11-09 01:10:34'),(2,1,'pending','confirmed',1,'50% GCash down payment verified.','2026-11-09 01:10:34'),(3,2,NULL,'pending',4,'Reservation submitted; awaiting down payment verification.','2026-11-09 01:10:34'),(4,3,'checked_in','completed',2,'Guest checked out smoothly.','2026-11-09 01:10:34');

--
-- Table structure for table `reservations`
--

DROP TABLE IF EXISTS `reservations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reservations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `reference_code` varchar(20) NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `cottage_id` int(10) unsigned NOT NULL,
  `booking_type` enum('overnight','day_use') NOT NULL DEFAULT 'overnight',
  `check_in` date NOT NULL,
  `check_out` date NOT NULL,
  `guests_count` int(10) unsigned NOT NULL,
  `cottage_subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `activities_subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL,
  `down_payment_required` decimal(10,2) NOT NULL DEFAULT 0.00,
  `down_payment` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Verified amount paid so far (compatibility alias)',
  `amount_paid` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Sum of verified payments',
  `balance` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'total_amount - verified amount_paid',
  `payment_status` enum('unpaid','partial','paid','refunded') NOT NULL DEFAULT 'unpaid',
  `status` enum('pending','confirmed','checked_in','completed','cancelled','no_show') NOT NULL DEFAULT 'pending',
  `hold_expires_at` datetime DEFAULT NULL,
  `special_requests` text DEFAULT NULL,
  `confirmed_by` int(10) unsigned DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `checked_in_at` datetime DEFAULT NULL,
  `checked_out_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `cancellation_reason` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_reservations_reference` (`reference_code`),
  KEY `idx_reservations_user` (`user_id`),
  KEY `idx_reservations_cottage` (`cottage_id`),
  KEY `idx_reservations_status` (`status`),
  KEY `idx_reservations_checkin` (`check_in`),
  KEY `idx_reservations_checkout` (`check_out`),
  KEY `idx_reservations_dates` (`cottage_id`,`check_in`,`check_out`,`status`),
  KEY `idx_reservations_hold` (`status`,`hold_expires_at`),
  KEY `fk_reservations_confirmed_by` (`confirmed_by`),
  CONSTRAINT `fk_reservations_confirmed_by` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_reservations_cottage` FOREIGN KEY (`cottage_id`) REFERENCES `cottages` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_reservations_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_reservations_dates` CHECK (`check_out` > `check_in`),
  CONSTRAINT `chk_reservations_guests` CHECK (`guests_count` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reservations`
--

INSERT INTO `reservations` VALUES (1,'KB-261101-A101',3,1,'overnight','2026-11-14','2026-11-16',4,7600.00,1700.00,9300.00,4650.00,4650.00,4650.00,4650.00,'partial','confirmed',NULL,'Celebrating our anniversary; early boat transfer at 1:30 PM if available.',1,'2026-11-09 01:10:34',NULL,NULL,NULL,NULL,'2026-11-09 01:10:34','2026-11-09 20:05:58'),(2,'KB-261105-B204',4,2,'overnight','2026-11-21','2026-11-23',8,10400.00,1400.00,11800.00,5900.00,0.00,0.00,11800.00,'unpaid','pending','2026-11-10 01:10:34','Bringing two seniors; please prepare extra life vests on the transfer boat.',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-09 01:10:34',NULL),(3,'KB-261015-C309',3,3,'overnight','2026-10-26','2026-10-28',2,6400.00,0.00,6400.00,3200.00,6400.00,6400.00,0.00,'paid','completed',NULL,'Quiet mooring requested.',1,'2026-10-24 01:10:34',NULL,NULL,NULL,NULL,'2026-11-09 01:10:34',NULL);

--
-- Table structure for table `system_settings`
--

DROP TABLE IF EXISTS `system_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `system_settings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_group` varchar(50) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_settings_key` (`setting_key`),
  KEY `idx_settings_group` (`setting_group`)
) ENGINE=InnoDB AUTO_INCREMENT=70 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` VALUES (1,'site_name','Kuya Jessie\'s Floating Houses','general','2026-11-09 12:01:01'),(2,'site_tagline','Floating Cottages & Floating Classroom Science Program in Calatagan, Batangas','general','2026-11-09 12:01:01'),(3,'site_email','reservations@kuyajessiefloatinghouses.ph','general','2026-11-09 12:01:01'),(4,'site_phone','0949 323 3940','general','2026-11-09 12:01:01'),(5,'site_address','Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas 4215, Philippines','general','2026-11-09 12:01:01'),(6,'down_payment_percent','50','payment',NULL),(7,'payment_mode','demo','payment',NULL),(8,'gcash_account_name','JESIDERIO D','payment','2026-11-09 12:01:01'),(9,'gcash_account_number','0949 323 3940','payment','2026-11-09 12:01:01'),(10,'bank_name','BDO Bank','payment','2026-11-09 12:01:01'),(11,'bank_account_name','JESIDERIO FRONDA DELOS REYES','payment','2026-11-09 12:01:01'),(12,'bank_account_number','011820038414','payment','2026-11-09 12:01:01'),(13,'currency','PHP','payment',NULL),(14,'currency_symbol','��','payment',NULL),(15,'max_booking_advance_days','90','reservation',NULL),(16,'min_booking_advance_hours','24','reservation',NULL),(17,'hold_expiry_hours','24','reservation',NULL),(18,'cancellation_hours','48','reservation',NULL),(19,'check_in_time','14:00','reservation',NULL),(20,'check_out_time','12:00','reservation',NULL),(21,'day_use_start_time','08:00','reservation',NULL),(22,'day_use_end_time','17:00','reservation',NULL),(23,'default_research_fee','1500.00','research',NULL),(24,'maintenance_mode','0','system',NULL),(25,'registration_enabled','1','system',NULL),(32,'site_phone_secondary','0956 886 3232','general',NULL),(33,'google_maps_url','https://maps.app.goo.gl/chSz7puER567gU2k7','general',NULL),(34,'min_reservation_fee','2000.00','payment',NULL),(35,'maya_account_name','Jesiderio Fronda Delos Reyes','payment',NULL),(36,'maya_account_number','0949 323 3940','payment',NULL);

--
-- Table structure for table `trainee_enrollments`
--

DROP TABLE IF EXISTS `trainee_enrollments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trainee_enrollments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `reference_code` varchar(20) NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `schedule_id` int(10) unsigned NOT NULL,
  `enrollment_date` date NOT NULL,
  `status` enum('pending','approved','active','completed','dropped','rejected') NOT NULL DEFAULT 'pending',
  `payment_status` enum('unpaid','partial','paid','refunded') NOT NULL DEFAULT 'unpaid',
  `amount_paid` decimal(10,2) NOT NULL DEFAULT 0.00,
  `progress_notes` text DEFAULT NULL,
  `final_grade` decimal(5,2) DEFAULT NULL,
  `certificate_issued` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `completed_at` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_enrollments_reference` (`reference_code`),
  UNIQUE KEY `uk_enrollment_user_schedule` (`user_id`,`schedule_id`),
  KEY `idx_enrollments_user` (`user_id`),
  KEY `idx_enrollments_schedule` (`schedule_id`),
  KEY `idx_enrollments_status` (`status`),
  KEY `fk_enrollments_approved_by` (`approved_by`),
  CONSTRAINT `fk_enrollments_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_enrollments_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `training_schedules` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_enrollments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `trainee_enrollments`
--

INSERT INTO `trainee_enrollments` VALUES (1,'TRN-2611-001',5,1,'2026-11-09','approved','paid',12500.00,'Passed 300m pre-assessment swim in 5m 40s. Ready for Week 1 open-water drills.',NULL,0,1,'2026-11-09 01:10:34',NULL,NULL,'2026-11-09 01:10:34',NULL),(2,'TRN-2611-002',6,1,'2026-11-09','pending','unpaid',0.00,'Application submitted; awaiting medical clearance review.',NULL,0,NULL,NULL,NULL,NULL,'2026-11-09 01:10:34',NULL),(3,'TRN-2611-003',6,2,'2026-11-09','approved','partial',3900.00,'Approved for weekend water safety bootcamp.',NULL,0,1,'2026-11-09 01:10:34',NULL,NULL,'2026-11-09 01:10:34',NULL),(4,'TRN-2610-004',5,3,'2026-10-08','completed','paid',9200.00,'Graduated top of batch in boat-to-water extraction and BLS response.',94.50,1,1,'2026-10-09 01:10:34',NULL,'2026-10-31','2026-11-09 01:10:34',NULL);

--
-- Table structure for table `trainee_profiles`
--

DROP TABLE IF EXISTS `trainee_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trainee_profiles` (
  `user_id` int(10) unsigned NOT NULL,
  `birthdate` date DEFAULT NULL,
  `sex` enum('male','female','prefer_not_to_say') DEFAULT NULL,
  `swimming_level` enum('beginner','intermediate','advanced','competitive') NOT NULL DEFAULT 'intermediate',
  `emergency_contact_name` varchar(150) DEFAULT NULL,
  `emergency_contact_phone` varchar(20) DEFAULT NULL,
  `medical_notes` text DEFAULT NULL,
  `medical_clearance_path` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`),
  CONSTRAINT `fk_trainee_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `trainee_profiles`
--

INSERT INTO `trainee_profiles` VALUES (5,'2003-04-15','male','advanced','Roberto Bautista','09173309911','Cleared for open-water endurance swimming; no known allergies.',NULL,'2026-11-09 01:10:34',NULL),(6,'2004-09-22','female','intermediate','Lorna Reyes','09184421008','Cleared for full physical training.',NULL,'2026-11-09 01:10:34',NULL);

--
-- Table structure for table `training_programs`
--

DROP TABLE IF EXISTS `training_programs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `training_programs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `slug` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `duration_weeks` int(10) unsigned NOT NULL,
  `max_capacity` int(10) unsigned NOT NULL COMMENT 'Default batch capacity',
  `fee` decimal(10,2) NOT NULL,
  `requirements` text DEFAULT NULL,
  `certification_type` varchar(100) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_training_programs_slug` (`slug`),
  KEY `idx_training_programs_active` (`is_active`),
  CONSTRAINT `chk_training_programs_cap` CHECK (`max_capacity` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `training_programs`
--

INSERT INTO `training_programs` VALUES (1,'Open Water & Lagoon Rescue Lifeguard Course','open-water-lagoon-rescue-lifeguard','Comprehensive coastal and lagoon lifeguarding curriculum covering 400m timed swim, torpedo buoy & rescue board recoveries, spinal management in shallow water, CPR/AED, and oxygen administration.',6,12,12500.00,'Minimum age 18; able to swim 300m continuously (freestyle/breaststroke); medical clearance certificate.','Certified Open Water Lifeguard (Level II)','training/open-water-rescue.svg',1,'2026-11-09 01:10:34',NULL),(2,'Junior Water Safety & Lifesaving Bootcamp','junior-water-safety-lifesaving-bootcamp','Structured water confidence, survival floating, reach-and-throw rescues, and basic first aid tailored for youth and student swimmers.',4,15,7800.00,'Ages 12���17; signed parental consent form; basic 50m swim capability.','Junior Lifesaver Bronze Medallion','training/junior-lifesaver.svg',1,'2026-11-09 01:10:34',NULL),(3,'Resort & Floating Facility Emergency Responder','resort-floating-facility-responder','Intensive practical program for hospitality crew, boatmen, and eco-guides focusing on boat-to-water extraction, guest panic control, weather evacuation, and basic life support.',3,10,9200.00,'Minimum age 18; able to tread water for 5 minutes and swim 100m.','Coastal Hospitality Safety & BLS Certificate','training/resort-responder.svg',1,'2026-11-09 01:10:34',NULL);

--
-- Table structure for table `training_schedules`
--

DROP TABLE IF EXISTS `training_schedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `training_schedules` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `batch_code` varchar(30) NOT NULL,
  `program_id` int(10) unsigned NOT NULL,
  `instructor_id` int(10) unsigned NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `schedule_time` varchar(100) DEFAULT NULL,
  `location` varchar(200) DEFAULT NULL,
  `capacity` int(10) unsigned DEFAULT NULL COMMENT 'Overrides program max_capacity if set',
  `enrolled_count` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'Synced cache; live count queried in transactions',
  `status` enum('upcoming','ongoing','completed','cancelled') NOT NULL DEFAULT 'upcoming',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_training_schedules_batch` (`batch_code`),
  KEY `idx_training_schedules_program` (`program_id`),
  KEY `idx_training_schedules_instructor` (`instructor_id`),
  KEY `idx_training_schedules_status` (`status`),
  KEY `idx_training_schedules_dates` (`start_date`,`end_date`),
  CONSTRAINT `fk_training_schedules_instructor` FOREIGN KEY (`instructor_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_training_schedules_program` FOREIGN KEY (`program_id`) REFERENCES `training_programs` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_training_schedules_dates` CHECK (`end_date` >= `start_date`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `training_schedules`
--

INSERT INTO `training_schedules` VALUES (1,'OWL-2026-B1',1,2,'2026-11-19','2026-12-31','Mon / Wed / Fri -� 07:00 AM ��� 11:30 AM','Balsa Sinag Training Platform & East Channel',12,2,'upcoming','2026-11-09 01:10:34',NULL),(2,'JWS-2026-B1',2,2,'2026-11-27','2026-12-25','Sat / Sun -� 08:00 AM ��� 12:00 PM','Shallow Lagoon Sanctuary Zone',15,1,'upcoming','2026-11-09 01:10:34',NULL),(3,'RFR-2026-B0',3,2,'2026-10-10','2026-10-31','Tue / Thu / Sat -� 08:00 AM ��� 12:00 PM','Main Dock & Balsa Habagat',10,1,'completed','2026-11-09 01:10:34',NULL);

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','staff','guest','trainee','researcher') NOT NULL DEFAULT 'guest',
  `avatar` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `email_verified_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `failed_login_count` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_active` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

INSERT INTO `users` VALUES (1,'Jessie','Dela Cruz','admin@konekta.test','09178426190','$2y$10$oyehSspctBm07l1mr9Pd7eVWxVreJqv216bFEKgjR.IeHRU5cExW.','admin',NULL,'Brgy. San Vicente Coastal Lagoon','2026-11-09 01:10:34',1,0,NULL,'2026-11-09 20:05:58','2026-11-09 01:10:34','2026-11-09 20:05:58'),(2,'Marco','Villanueva','staff@konekta.test','09175501122','$2y$10$F84bPOzMAf1zMCHZnuGoXu7VUEwqJDgk.3hFJvfmSLd1gXaeT5j4.','staff',NULL,'Poblacion, Coastal District','2026-11-09 01:10:34',1,0,NULL,'2026-11-09 20:05:57','2026-11-09 01:10:34','2026-11-09 20:05:57'),(3,'Clarisse','Mendoza','client1@konekta.test','09183349012','$2y$10$Yj9DmTJin1n0g2rOkyrjE.3WrQD53wr/Zdnht7US1bmbh/nf6BgR.','guest',NULL,'Makati City, Metro Manila','2026-11-09 01:10:34',1,0,NULL,'2026-11-09 20:05:58','2026-11-09 01:10:34','2026-11-09 20:05:58'),(4,'Rafael','Soriano','client2@konekta.test','09192284410','$2y$10$.HOZAyPr1DXCAHBaVaHlEuvAD02PIOCgAKE0j5cznhH3mTuAsz10q','guest',NULL,'Cebu City, Cebu','2026-11-09 01:10:34',1,0,NULL,'2026-11-09 20:05:55','2026-11-09 01:10:34','2026-11-09 20:05:55'),(5,'Carlo','Bautista','trainee1@konekta.test','09204451988','$2y$10$qfqC/4jyRdqEKEduQIRAbuCbkl8JaIIcFjdlmkRdcmICVkt3.3G3O','trainee',NULL,'Tagbilaran City, Bohol','2026-11-09 01:10:34',1,0,NULL,'2026-11-09 20:05:57','2026-11-09 01:10:34','2026-11-09 20:05:57'),(6,'Hannah','Reyes','trainee2@konekta.test','09218837465','$2y$10$LwNcBMIAIbXMiBLcCma6Qu.bbKy6EGQQxfOG.19lo2WMPF7UfkYtu','trainee',NULL,'Dumaguete City, Negros Oriental','2026-11-09 01:10:34',1,0,NULL,NULL,'2026-11-09 01:10:34',NULL),(7,'Dr. Elena','Pascual','researcher1@konekta.test','09176632019','$2y$10$sfo4.65Gwig8IbUgOnHL6OZpKc.w3OmLfL/PN86s6.iFL.8kJv/nW','researcher',NULL,'UP Marine Science Institute, Quezon City','2026-11-09 01:10:34',1,0,NULL,'2026-11-09 20:05:57','2026-11-09 01:10:34','2026-11-09 20:05:57'),(8,'Miguel','Alcaraz','researcher2@konekta.test','09187712309','$2y$10$iUOhnRsm8F23VE9EuGdwqeD2HYQ1P3NMxlH2AOxWsuQsD7UGespxW','researcher',NULL,'Silliman University Institute of Environmental & Marine Sciences','2026-11-09 01:10:34',1,0,NULL,NULL,'2026-11-09 01:10:34',NULL);

--
-- Table structure for table `water_activities`
--

DROP TABLE IF EXISTS `water_activities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `water_activities` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `slug` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `duration_minutes` int(10) unsigned DEFAULT NULL,
  `max_participants` int(10) unsigned DEFAULT NULL,
  `min_age` int(10) unsigned DEFAULT 6,
  `requires_lifeguard` tinyint(1) NOT NULL DEFAULT 1,
  `equipment_included` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_water_activities_slug` (`slug`),
  KEY `idx_water_activities_active` (`is_active`),
  CONSTRAINT `chk_water_activities_price` CHECK (`price` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `water_activities`
--

INSERT INTO `water_activities` VALUES (1,'Mangrove & Lagoon Kayak Trail','mangrove-lagoon-kayak-trail','Guided paddle through calm mangrove channels and shallow patch reefs with a certified water safety guide.',750.00,90,8,8,1,'Tandem or solo sea kayak, carbon paddle, coast guard PFD, dry bag','activities/kayak-trail.svg',1,'2026-11-09 01:10:34',NULL),(2,'Coral Sanctuary Guided Snorkeling','coral-sanctuary-guided-snorkeling','Explore the Giant Clam and Coral Garden sanctuary with a resident marine guide and surface rescue float.',950.00,90,10,7,1,'Tempered glass mask, purge snorkel, open-heel fins, rescue tow float','activities/reef-snorkel.svg',1,'2026-11-09 01:10:34',NULL),(3,'Traditional Outrigger Sunset Sail','traditional-outrigger-sunset-sail','Late-afternoon sail aboard a rigged paraw outrigger across the outer bay with fresh buko refreshments.',1400.00,75,6,6,1,'Life vest, waterproof poncho, chilled coconut water','activities/sunset-sail.svg',1,'2026-11-09 01:10:34',NULL),(4,'Stand-Up Paddleboard (SUP) Session','stand-up-paddleboard-session','Morning or golden-hour flatwater paddleboarding around the floating house anchorage.',600.00,60,6,10,1,'10\'6\" all-round SUP board, ankle leash, adjustable paddle, PFD','activities/sup-session.svg',1,'2026-11-09 01:10:34',NULL),(5,'Introductory Freediving & Breath-Hold Clinic','intro-freediving-clinic','Line-assisted equalization and breath-hold fundamentals conducted off Balsa Sinag at the 8-meter drop-off.',1850.00,120,6,14,1,'Low-volume mask, bi-fins, weight belt, lanyard, surface buoy & line','activities/freedive-clinic.svg',1,'2026-11-09 01:10:34',NULL);
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-09 20:20:32
