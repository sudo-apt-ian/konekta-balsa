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
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES (1,1,'Verified 50% GCash down payment and confirmed reservation','reservations',1,'{\"status\":\"pending\"}','{\"status\":\"confirmed\",\"amount_paid\":4650}','127.0.0.1','2026-11-13 01:28:59'),(2,1,'Approved trainee enrollment for OWL-2026-B1','trainee_enrollments',1,'{\"status\":\"pending\"}','{\"status\":\"approved\"}','127.0.0.1','2026-11-13 01:28:59'),(3,1,'Issued certificate KB-CERT-2026-0001','certificates',1,NULL,'{\"certificate_number\":\"KB-CERT-2026-0001\"}','127.0.0.1','2026-11-13 01:28:59'),(4,1,'Approved UPMSI coral monitoring research reservation','research_reservations',1,'{\"status\":\"pending\"}','{\"status\":\"approved\"}','127.0.0.1','2026-11-13 01:28:59'),(5,1,'record_onsite_cash_payment','payments',8,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261113-E16F\"}',NULL,'2026-11-13 01:30:33'),(6,1,'admin_refund_payment','payments',9,'{\"original_payment_id\":8}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-13 01:30:33'),(9,3,'User signed in','users',3,NULL,NULL,'::1','2026-11-13 01:37:00'),(10,1,'record_onsite_cash_payment','payments',13,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261115-98AB\"}',NULL,'2026-11-15 16:11:57'),(11,1,'admin_refund_payment','payments',14,'{\"original_payment_id\":13}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-15 16:11:57'),(14,1,'record_onsite_cash_payment','payments',18,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261115-8D5A\"}',NULL,'2026-11-15 16:14:47'),(15,1,'admin_refund_payment','payments',19,'{\"original_payment_id\":18}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-15 16:14:47'),(16,1,'record_onsite_cash_payment','payments',20,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261115-3F3C\"}',NULL,'2026-11-15 16:27:21'),(17,1,'admin_refund_payment','payments',21,'{\"original_payment_id\":20}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-15 16:27:21'),(20,1,'record_onsite_cash_payment','payments',25,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261118-693E\"}',NULL,'2026-11-18 22:58:00'),(21,1,'admin_refund_payment','payments',26,'{\"original_payment_id\":25}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-18 22:58:00'),(24,1,'record_onsite_cash_payment','payments',30,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261118-9148\"}',NULL,'2026-11-18 23:11:32'),(25,1,'admin_refund_payment','payments',31,'{\"original_payment_id\":30}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-18 23:11:32'),(28,1,'record_onsite_cash_payment','payments',35,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261118-8015\"}',NULL,'2026-11-18 23:18:17'),(29,1,'admin_refund_payment','payments',36,'{\"original_payment_id\":35}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-18 23:18:17'),(32,1,'record_onsite_cash_payment','payments',40,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261118-E03E\"}',NULL,'2026-11-18 23:35:43'),(33,1,'admin_refund_payment','payments',41,'{\"original_payment_id\":40}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-18 23:35:43'),(36,1,'record_onsite_cash_payment','payments',45,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261121-2EFA\"}',NULL,'2026-11-21 19:52:57'),(37,1,'admin_refund_payment','payments',46,'{\"original_payment_id\":45}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-21 19:52:57'),(40,1,'record_onsite_cash_payment','payments',50,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261121-A93F\"}',NULL,'2026-11-21 19:55:54'),(41,1,'admin_refund_payment','payments',51,'{\"original_payment_id\":50}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-21 19:55:54'),(42,1,'record_onsite_cash_payment','payments',52,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261121-0985\"}',NULL,'2026-11-21 19:58:13'),(43,1,'admin_refund_payment','payments',53,'{\"original_payment_id\":52}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-21 19:58:13'),(46,1,'record_onsite_cash_payment','payments',57,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261121-98F0\"}',NULL,'2026-11-21 20:20:07'),(47,1,'admin_refund_payment','payments',58,'{\"original_payment_id\":57}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-21 20:20:07'),(50,1,'record_onsite_cash_payment','payments',62,NULL,'{\"target_type\":\"reservation\",\"target_id\":1,\"amount\":500,\"reference_number\":\"CASH-261122-972F\"}',NULL,'2026-11-22 21:02:19'),(51,1,'admin_refund_payment','payments',63,'{\"original_payment_id\":62}','{\"refund_amount\":500,\"reason\":\"Test refund reversal\"}',NULL,'2026-11-22 21:02:19');
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `amenities`
--

LOCK TABLES `amenities` WRITE;
/*!40000 ALTER TABLE `amenities` DISABLE KEYS */;
INSERT INTO `amenities` VALUES (1,'Kitchen with Gasul & Utensils','bi-fire','2026-11-13 01:28:58'),(2,'12 Beds with Bedsheets, Pillow & Blanket','bi-moon-stars','2026-11-13 01:28:58'),(3,'Tables and Chairs','bi-columns-gap','2026-11-13 01:28:58'),(4,'Hammock / Duyan','bi-wind','2026-11-13 01:28:58'),(5,'Grills / Ihawan','bi-fire','2026-11-13 01:28:58'),(6,'Toilet for wewe ONLY','bi-door-open','2026-11-13 01:28:58'),(7,'Flooring - WPC','bi-grid-3x3','2026-11-13 01:28:58'),(8,'SOLAR with Lights & Phone Charging','bi-lightning-charge','2026-11-13 01:28:58'),(9,'2 Unit of Kayaks (Double/Single)','bi-water','2026-11-13 01:28:58'),(10,'Lifevest (In any sizes)','bi-life-preserver','2026-11-13 01:28:58'),(11,'Shuttleboat as your Service anytime','bi-tsunami','2026-11-13 01:28:58'),(12,'Use of Toilets & Shower rooms','bi-droplet','2026-11-13 01:28:58'),(13,'Use of Ice Box','bi-snow','2026-11-13 01:28:58'),(14,'2 Lifeguards','bi-shield-check','2026-11-13 01:28:58'),(15,'2 Boatman','bi-person-badge','2026-11-13 01:28:58'),(16,'4 Tour Destinations Included','bi-compass','2026-11-13 01:28:58');
/*!40000 ALTER TABLE `amenities` ENABLE KEYS */;
UNLOCK TABLES;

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

LOCK TABLES `certificates` WRITE;
/*!40000 ALTER TABLE `certificates` DISABLE KEYS */;
INSERT INTO `certificates` VALUES (1,4,'KB-CERT-2026-0001',1,'2026-11-05','2028-11-04','Certified Coastal Hospitality Safety & BLS Responder — With Distinction','2026-11-13 01:28:59');
/*!40000 ALTER TABLE `certificates` ENABLE KEYS */;
UNLOCK TABLES;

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

LOCK TABLES `cottage_amenities` WRITE;
/*!40000 ALTER TABLE `cottage_amenities` DISABLE KEYS */;
INSERT INTO `cottage_amenities` VALUES (1,1),(1,2),(1,3),(1,4),(1,5),(1,6),(1,7),(1,8),(1,9),(1,10),(1,11),(1,12),(1,13),(1,14),(1,15),(1,16),(2,1),(2,2),(2,3),(2,4),(2,5),(2,6),(2,7),(2,8),(2,9),(2,10),(2,11),(2,12),(2,13),(2,14),(2,15),(2,16),(3,1),(3,2),(3,3),(3,4),(3,5),(3,6),(3,7),(3,8),(3,9),(3,10),(3,11),(3,12),(3,13),(3,14),(3,15),(3,16),(4,1),(4,2),(4,3),(4,4),(4,5),(4,6),(4,7),(4,8),(4,9),(4,10),(4,11),(4,12),(4,13),(4,14),(4,15),(4,16),(5,1),(5,2),(5,3),(5,4),(5,5),(5,6),(5,7),(5,8),(5,9),(5,10),(5,11),(5,12),(5,13),(5,14),(5,15),(5,16),(6,1),(6,2),(6,3),(6,4),(6,5),(6,6),(6,7),(6,8),(6,9),(6,10),(6,11),(6,12),(6,13),(6,14),(6,15),(6,16);
/*!40000 ALTER TABLE `cottage_amenities` ENABLE KEYS */;
UNLOCK TABLES;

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

LOCK TABLES `cottage_blackouts` WRITE;
/*!40000 ALTER TABLE `cottage_blackouts` DISABLE KEYS */;
INSERT INTO `cottage_blackouts` VALUES (1,5,'2026-12-16','2026-12-19','Scheduled bamboo pontoon re-lashing and solar battery inspection',1,'2026-11-13 01:28:59');
/*!40000 ALTER TABLE `cottage_blackouts` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cottage_images`
--

LOCK TABLES `cottage_images` WRITE;
/*!40000 ALTER TABLE `cottage_images` DISABLE KEYS */;
INSERT INTO `cottage_images` VALUES (1,1,'cottages/balyena.jpg','Balyena Floating House at Labunusan Sandbar',1,'2026-11-13 01:28:58'),(2,2,'cottages/bluestar.jpg','Bluestar Floating House with kayaks and upper deck',1,'2026-11-13 01:28:58'),(3,3,'cottages/pawikan.jpg','Pawikan Floating House two-story veranda at golden hour',1,'2026-11-13 01:28:58'),(4,4,'cottages/tampal-puke.jpg','Tampal Puke Floating House moored in shallow crystal water',1,'2026-11-13 01:28:58'),(5,5,'cottages/kulapo.jpg','Kulapo Floating House with view deck tower',1,'2026-11-13 01:28:58'),(6,6,'cottages/dalagang-bukid.jpg','Dalagang Bukid Floating House with upper lounge deck',1,'2026-11-13 01:28:58');
/*!40000 ALTER TABLE `cottage_images` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cottages`
--

LOCK TABLES `cottages` WRITE;
/*!40000 ALTER TABLE `cottages` DISABLE KEYS */;
INSERT INTO `cottages` VALUES (1,'Balyena','balyena','Labunusan Sandbar — Docking Area','DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).',20,12000.00,15000.00,8500.00,20000.00,'available','cottages/balyena.jpg',1,'2026-11-13 01:28:58','2026-11-18 22:54:52'),(2,'Bluestar','bluestar','Labunusan Sandbar — Docking Area','DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).',20,12000.00,15000.00,8500.00,20000.00,'available','cottages/bluestar.jpg',2,'2026-11-13 01:28:58','2026-11-18 22:54:52'),(3,'Pawikan','pawikan','Labunusan Sandbar — Docking Area','DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).',20,12000.00,15000.00,8500.00,20000.00,'available','cottages/pawikan.jpg',3,'2026-11-13 01:28:58','2026-11-18 22:54:52'),(4,'Tampal Puke','tampal-puke','Labunusan Sandbar — Docking Area','DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).',20,12000.00,15000.00,8500.00,20000.00,'available','cottages/tampal-puke.jpg',4,'2026-11-13 01:28:58','2026-11-18 22:54:52'),(5,'Kulapo','kulapo','Labunusan Sandbar — Docking Area','DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).',20,12000.00,15000.00,8500.00,20000.00,'available','cottages/kulapo.jpg',5,'2026-11-13 01:28:58','2026-11-18 22:54:52'),(6,'Dalagang Bukid','dalagang-bukid','Labunusan Sandbar — Docking Area','DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).',20,12000.00,15000.00,8500.00,20000.00,'available','cottages/dalagang-bukid.jpg',6,'2026-11-13 01:28:58','2026-11-18 22:54:52');
/*!40000 ALTER TABLE `cottages` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `educational_inquiries`
--

LOCK TABLES `educational_inquiries` WRITE;
/*!40000 ALTER TABLE `educational_inquiries` DISABLE KEYS */;
INSERT INTO `educational_inquiries` VALUES (1,'EDU-261110-SC01','Batangas State University - Science High School','Prof. Maria Theresa Santos','09175551234','mtsantos@g.batstate-u.edu.ph',45,'2026-12-03','Mangrove Ecology & Watershed Science','Field biology immersion for Grade 11 STEM learners covering mangrove appreciation and water quality sampling across Labunusan Mangrove Forest Park.','Requesting 3 certified water safety patrollers and tandem kayaks for student groups.','new',NULL,NULL,'2026-11-12 17:28:59','2026-11-12 17:28:59');
/*!40000 ALTER TABLE `educational_inquiries` ENABLE KEYS */;
UNLOCK TABLES;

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

LOCK TABLES `enrollment_assessments` WRITE;
/*!40000 ALTER TABLE `enrollment_assessments` DISABLE KEYS */;
INSERT INTO `enrollment_assessments` VALUES (1,4,'400m Timed Lagoon Swim & Treading',95.00,100.00,1,'Completed 400m in 7m 12s with strong form.',2,'2026-11-13 01:28:59'),(2,4,'Torpedo Buoy & Active Victim Tow',92.00,100.00,1,'Clean approach, secure cross-chest carry to floating platform.',2,'2026-11-13 01:28:59'),(3,4,'CPR / AED & Oxygen Administration',96.50,100.00,1,'Accurate compression depth and rapid bag-valve-mask seal.',2,'2026-11-13 01:28:59');
/*!40000 ALTER TABLE `enrollment_assessments` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=102 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_attempts`
--

LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
INSERT INTO `login_attempts` VALUES (1,'admin@konekta.test','10.99.99.1',1,'2026-11-13 01:30:29'),(2,'trainee1@konekta.test','10.99.99.2',1,'2026-11-13 01:30:29'),(3,'researcher1@konekta.test','10.99.99.3',1,'2026-11-13 01:30:29'),(10,'jason@gmail.com','::1',0,'2026-11-13 01:36:54'),(11,'client1@konekta.test','::1',1,'2026-11-13 01:37:00'),(12,'admin@konekta.test','10.99.99.1',1,'2026-11-15 16:11:51'),(13,'trainee1@konekta.test','10.99.99.2',1,'2026-11-15 16:11:51'),(14,'researcher1@konekta.test','10.99.99.3',1,'2026-11-15 16:11:51'),(21,'admin@konekta.test','10.99.99.1',1,'2026-11-15 16:27:15'),(22,'trainee1@konekta.test','10.99.99.2',1,'2026-11-15 16:27:15'),(23,'researcher1@konekta.test','10.99.99.3',1,'2026-11-15 16:27:16'),(30,'admin@konekta.test','10.99.99.1',1,'2026-11-18 22:57:54'),(31,'trainee1@konekta.test','10.99.99.2',1,'2026-11-18 22:57:54'),(32,'researcher1@konekta.test','10.99.99.3',1,'2026-11-18 22:57:54'),(39,'admin@konekta.test','10.99.99.1',1,'2026-11-18 23:11:26'),(40,'trainee1@konekta.test','10.99.99.2',1,'2026-11-18 23:11:27'),(41,'researcher1@konekta.test','10.99.99.3',1,'2026-11-18 23:11:27'),(48,'admin@konekta.test','10.99.99.1',1,'2026-11-18 23:18:11'),(49,'trainee1@konekta.test','10.99.99.2',1,'2026-11-18 23:18:11'),(50,'researcher1@konekta.test','10.99.99.3',1,'2026-11-18 23:18:12'),(57,'admin@konekta.test','10.99.99.1',1,'2026-11-18 23:35:38'),(58,'trainee1@konekta.test','10.99.99.2',1,'2026-11-18 23:35:38'),(59,'researcher1@konekta.test','10.99.99.3',1,'2026-11-18 23:35:38'),(66,'admin@konekta.test','10.99.99.1',1,'2026-11-21 19:52:52'),(67,'trainee1@konekta.test','10.99.99.2',1,'2026-11-21 19:52:52'),(68,'researcher1@konekta.test','10.99.99.3',1,'2026-11-21 19:52:52'),(75,'admin@konekta.test','10.99.99.1',1,'2026-11-21 19:58:08'),(76,'trainee1@konekta.test','10.99.99.2',1,'2026-11-21 19:58:09'),(77,'researcher1@konekta.test','10.99.99.3',1,'2026-11-21 19:58:09'),(84,'admin@konekta.test','10.99.99.1',1,'2026-11-21 20:20:01'),(85,'trainee1@konekta.test','10.99.99.2',1,'2026-11-21 20:20:01'),(86,'researcher1@konekta.test','10.99.99.3',1,'2026-11-21 20:20:01'),(93,'admin@konekta.test','10.99.99.1',1,'2026-11-22 21:02:15'),(94,'trainee1@konekta.test','10.99.99.2',1,'2026-11-22 21:02:15'),(95,'researcher1@konekta.test','10.99.99.3',1,'2026-11-22 21:02:15'),(101,'client2@konekta.test','10.99.99.99',1,'2026-11-22 21:02:15');
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `message_threads`
--

LOCK TABLES `message_threads` WRITE;
/*!40000 ALTER TABLE `message_threads` DISABLE KEYS */;
INSERT INTO `message_threads` VALUES (1,'Boat transfer schedule & vegetarian grill options (KB-261101-A101)','reservation',3,2,1,NULL,NULL,NULL,'open','2026-11-22 21:02:19','2026-11-22 21:02:19','2026-11-21 19:55:54','2026-11-13 01:28:59','2026-11-22 21:02:19'),(2,'Wet-suit & fin sizing for Open Water Rescue Batch OWL-2026-B1','training',5,2,NULL,1,NULL,NULL,'open','2026-11-13 01:28:59','2026-11-13 01:28:59','2026-11-21 19:55:54','2026-11-13 01:28:59','2026-11-21 19:55:54'),(3,'Early 06:00 AM outrigger dispatch for HOBO logger deployment','research',7,1,NULL,NULL,1,NULL,'open','2026-11-13 01:28:59',NULL,'2026-11-21 19:55:54','2026-11-13 01:28:59','2026-11-21 19:55:54');
/*!40000 ALTER TABLE `message_threads` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `messages`
--

LOCK TABLES `messages` WRITE;
/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
INSERT INTO `messages` VALUES (1,1,3,1,'Boat transfer schedule & vegetarian grill options (KB-261101-A101)','Good day Kuya Jessie team! We already submitted our 50% GCash deposit for Balsa Amihan. May we request an outrigger pickup from San Vicente pier at 1:30 PM, and can we pre-order fresh grilled fish and ensaladang lato?',NULL,1,'2026-11-13 01:30:33','2026-11-13 01:28:59'),(2,2,5,2,'Wet-suit & fin sizing for Open Water Rescue Batch OWL-2026-B1','Coach Marco, I wear EU 42 fins. Should I bring my own rescue whistle and dive mask for Day 1?',NULL,1,'2026-11-13 01:28:59','2026-11-13 01:28:59'),(3,2,2,5,'Re: Wet-suit & fin sizing for Open Water Rescue Batch OWL-2026-B1','Hi Carlo! We have EU 42 bi-fins and torpedo buoys reserved for you on Balsa Sinag. Please bring your own low-volume mask and pealess whistle.',2,0,NULL,'2026-11-13 01:28:59'),(4,3,7,1,'Early 06:00 AM outrigger dispatch for HOBO logger deployment','Hello Admin, our UPMSI field team of 4 will arrive at the main dock at 5:45 AM to catch slack low tide. Is Boatman Totoy available for the transfer to Balsa Sinag?',NULL,0,NULL,'2026-11-13 01:28:59');
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (1,3,'reservation','Reservation KB-261101-A101 Confirmed','Your booking for Balsa Amihan — Sunrise Veranda has been confirmed. Down payment of ₱4,650.00 verified.','/guest/reservations.php',0,NULL,'2026-11-13 01:28:59'),(2,4,'payment','Down Payment Verification Pending','We received your BDO transfer details (₱5,900.00) for KB-261105-B204. Our team is verifying your receipt.','/guest/reservations.php',0,NULL,'2026-11-13 01:28:59'),(3,5,'training','Enrollment Approved — OWL-2026-B1','Welcome aboard! Your enrollment in Open Water & Lagoon Rescue Lifeguard Course is approved.','/trainee/enrollments.php',0,NULL,'2026-11-13 01:28:59'),(4,7,'research','Research Request RES-2611-001 Approved','Your marine field study on Balsa Sinag has been approved. Facility fee verified.','/researcher/projects.php',0,NULL,'2026-11-13 01:28:59'),(5,1,'payment','New Payment Receipt Uploaded','Rafael Soriano submitted a ₱5,900.00 Bank Transfer proof for reservation KB-261105-B204.','/admin/reservations.php',0,NULL,'2026-11-13 01:28:59'),(6,3,'payment','Cash Payment Recorded (₱500.00)','Official cash receipt CASH-261113-E16F recorded for KB-261101-A101.','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=8',0,NULL,'2026-11-13 01:30:33'),(7,3,'payment','Payment Refund Processed (₱500.00)','Reason: Test refund reversal','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=9',0,NULL,'2026-11-13 01:30:33'),(10,3,'payment','Cash Payment Recorded (₱500.00)','Official cash receipt CASH-261115-98AB recorded for KB-261101-A101.','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=13',0,NULL,'2026-11-15 16:11:57'),(11,3,'payment','Payment Refund Processed (₱500.00)','Reason: Test refund reversal','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=14',0,NULL,'2026-11-15 16:11:57'),(14,3,'payment','Cash Payment Recorded (₱500.00)','Official cash receipt CASH-261115-8D5A recorded for KB-261101-A101.','tests/account/receipt.php?payment_id=18',0,NULL,'2026-11-15 16:14:47'),(15,3,'payment','Payment Refund Processed (₱500.00)','Reason: Test refund reversal','tests/account/receipt.php?payment_id=19',0,NULL,'2026-11-15 16:14:47'),(16,3,'payment','Cash Payment Recorded (₱500.00)','Official cash receipt CASH-261115-3F3C recorded for KB-261101-A101.','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=20',0,NULL,'2026-11-15 16:27:21'),(17,3,'payment','Payment Refund Processed (₱500.00)','Reason: Test refund reversal','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=21',0,NULL,'2026-11-15 16:27:21'),(20,3,'payment','Cash Payment Recorded (₱500.00)','Official cash receipt CASH-261118-693E recorded for KB-261101-A101.','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=25',0,NULL,'2026-11-18 22:58:00'),(21,3,'payment','Payment Refund Processed (₱500.00)','Reason: Test refund reversal','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=26',0,NULL,'2026-11-18 22:58:00'),(24,3,'payment','Cash Payment Recorded (₱500.00)','Official cash receipt CASH-261118-9148 recorded for KB-261101-A101.','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=30',0,NULL,'2026-11-18 23:11:32'),(25,3,'payment','Payment Refund Processed (₱500.00)','Reason: Test refund reversal','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=31',0,NULL,'2026-11-18 23:11:32'),(28,3,'payment','Cash Payment Recorded (₱500.00)','Official cash receipt CASH-261118-8015 recorded for KB-261101-A101.','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=35',0,NULL,'2026-11-18 23:18:17'),(29,3,'payment','Payment Refund Processed (₱500.00)','Reason: Test refund reversal','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=36',0,NULL,'2026-11-18 23:18:17'),(32,3,'payment','Cash Payment Recorded (₱500.00)','Official cash receipt CASH-261118-E03E recorded for KB-261101-A101.','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=40',0,NULL,'2026-11-18 23:35:43'),(33,3,'payment','Payment Refund Processed (₱500.00)','Reason: Test refund reversal','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=41',0,NULL,'2026-11-18 23:35:43'),(36,3,'payment','Cash Payment Recorded (₱500.00)','Official cash receipt CASH-261121-2EFA recorded for KB-261101-A101.','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=45',0,NULL,'2026-11-21 19:52:57'),(37,3,'payment','Payment Refund Processed (₱500.00)','Reason: Test refund reversal','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=46',0,NULL,'2026-11-21 19:52:57'),(40,3,'payment','Cash Payment Recorded (₱500.00)','Official cash receipt CASH-261121-A93F recorded for KB-261101-A101.','d:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=50',0,NULL,'2026-11-21 19:55:54'),(41,3,'payment','Payment Refund Processed (₱500.00)','Reason: Test refund reversal','d:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=51',0,NULL,'2026-11-21 19:55:54'),(42,3,'payment','Cash Payment Recorded (₱500.00)','Official cash receipt CASH-261121-0985 recorded for KB-261101-A101.','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=52',0,NULL,'2026-11-21 19:58:13'),(43,3,'payment','Payment Refund Processed (₱500.00)','Reason: Test refund reversal','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=53',0,NULL,'2026-11-21 19:58:13'),(46,3,'payment','Cash Payment Recorded (₱500.00)','Official cash receipt CASH-261121-98F0 recorded for KB-261101-A101.','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=57',0,NULL,'2026-11-21 20:20:07'),(47,3,'payment','Payment Refund Processed (₱500.00)','Reason: Test refund reversal','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=58',0,NULL,'2026-11-21 20:20:07'),(50,3,'payment','Cash Payment Recorded (₱500.00)','Official cash receipt CASH-261122-972F recorded for KB-261101-A101.','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=62',0,NULL,'2026-11-22 21:02:19'),(51,3,'payment','Payment Refund Processed (₱500.00)','Reason: Test refund reversal','D:/xampp/htdocs/Kuya Jessie Floating Houses/account/receipt.php?payment_id=63',0,NULL,'2026-11-22 21:02:19');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_resets`
--

LOCK TABLES `password_resets` WRITE;
/*!40000 ALTER TABLE `password_resets` DISABLE KEYS */;
INSERT INTO `password_resets` VALUES (1,4,'06c8e0a3570a388e87f11279646e01a88142f7a3adf76d3beaf209d39c818b5e','2026-11-13 02:30:30','2026-11-13 01:30:30','2026-11-13 01:30:30'),(4,4,'b293c3cf1ab0748698a59e1c31599b6a58d1326e46166168504c539afbc68f0e','2026-11-15 17:11:52','2026-11-15 16:11:52','2026-11-15 16:11:52'),(7,4,'d10f2dc8e74434769b8b861ca9e3fff81587216399a9d37ee780d4362f3b9855','2026-11-15 17:27:16','2026-11-15 16:27:16','2026-11-15 16:27:16'),(10,4,'6f5e121539b0a47676ceef28d6f662ba84040789172a5c19c76fc429447617a3','2026-11-18 23:57:55','2026-11-18 22:57:55','2026-11-18 22:57:55'),(13,4,'eae54abe581e8401bfd172b1c2116a4146bc90f2eecb8ca8d14c6a6c09fc9805','2026-11-19 00:11:28','2026-11-18 23:11:28','2026-11-18 23:11:28'),(16,4,'08f29b97488732f75277bca9b15f787b2724086fcc9167caaed015a81959b3d0','2026-11-19 00:18:12','2026-11-18 23:18:12','2026-11-18 23:18:12'),(19,4,'6ec32b1f10aa5359066c43b43d827be01a7fae367cb04b8d196326cd4ee863dc','2026-11-19 00:35:39','2026-11-18 23:35:39','2026-11-18 23:35:39'),(22,4,'561b467b0f35dfed8eecd5808a52ef5d75aa3420c6457684c7cb6cfaa4d51562','2026-11-21 20:52:52','2026-11-21 19:52:53','2026-11-21 19:52:52'),(25,4,'f70b9310e29c9ee98d4c821605d910f5bc31fd11d865aab2115bc12acbaf6d45','2026-11-21 20:58:09','2026-11-21 19:58:09','2026-11-21 19:58:09'),(28,4,'4614737d59a2b96d88a86dd45c9216f2b6d3a9addf12a0ead97b2a860c228597','2026-11-21 21:20:02','2026-11-21 20:20:02','2026-11-21 20:20:02'),(31,4,'510e748c8273fcbcdfa28103915b0fdfc6ac673b7a49afc1f1a5c0dd273631f9','2026-11-22 22:02:15','2026-11-22 21:02:15','2026-11-22 21:02:15');
/*!40000 ALTER TABLE `password_resets` ENABLE KEYS */;
UNLOCK TABLES;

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
  CONSTRAINT `chk_payments_amount` CHECK (`amount` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=67 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES (1,1,NULL,NULL,3,4650.00,'down_payment','gcash',0,'GC-9084127731',NULL,'verified',1,'2026-11-13 01:28:59',NULL,'50% down payment verified against resort GCash ledger.','2026-11-13 01:28:59',NULL),(2,2,NULL,NULL,4,5900.00,'down_payment','bank_transfer',0,'BDO-44109823',NULL,'pending',NULL,NULL,NULL,'Uploaded BDO instapay receipt; awaiting admin verification.','2026-11-13 01:28:59',NULL),(3,3,NULL,NULL,3,6400.00,'full_payment','cash',0,'OR-2026-0118',NULL,'verified',1,'2026-10-30 01:28:59',NULL,'Full settlement upon check-in.','2026-11-13 01:28:59',NULL),(4,NULL,1,NULL,5,12500.00,'full_payment','gcash',0,'GC-7721904412',NULL,'verified',1,'2026-11-13 01:28:59',NULL,'Full tuition for Open Water Lifeguard Course.','2026-11-13 01:28:59',NULL),(5,NULL,3,NULL,6,3900.00,'down_payment','demo',1,'DEMO-882104',NULL,'verified',1,'2026-11-13 01:28:59',NULL,'Demo checkout 50% tuition deposit.','2026-11-13 01:28:59',NULL),(6,NULL,4,NULL,5,9200.00,'full_payment','cash',0,'OR-2026-0094',NULL,'verified',1,'2026-10-14 01:28:59',NULL,'Paid at resort office.','2026-11-13 01:28:59',NULL),(7,NULL,NULL,1,7,3000.00,'full_payment','bank_transfer',0,'LBP-55301982',NULL,'verified',1,'2026-11-13 01:28:59',NULL,'UPMSI institutional research facility fee.','2026-11-13 01:28:59',NULL);
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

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

LOCK TABLES `research_documents` WRITE;
/*!40000 ALTER TABLE `research_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `research_documents` ENABLE KEYS */;
UNLOCK TABLES;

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

LOCK TABLES `research_reservations` WRITE;
/*!40000 ALTER TABLE `research_reservations` DISABLE KEYS */;
INSERT INTO `research_reservations` VALUES (1,'RES-2611-001',7,4,'Diel Dissolved Oxygen & Coral Recruitment Monitoring Along Mooring Channel A–D','UP Marine Science Institute','Dr. Arturo Gomez','agomez@msi.upd.edu.ph','field_study','Deployment of four HOBO temperature/light loggers and non-destructive photo-quadrat transects around floating cottage anchor blocks to assess shading effects on juvenile Porites colonies.','2026-11-21','2026-11-24',4,'Balsa Sinag rinse tank, 12V solar charging port for multi-parameter sonde, outrigger transfer at 06:00 AM.',3000.00,3000.00,'paid','approved','Approved. Coordinate with Lifeguard Instructor Marco for sanctuary buoy access.',1,'2026-11-13 01:28:59','2026-11-13 01:28:59',NULL),(2,'RES-2611-002',8,NULL,'Seagrass Macroinvertebrate Diversity in Managed Eco-Tourism Lagoons (Undergraduate Thesis)','Silliman University','Dr. Elena Pascual','researcher1@konekta.test','thesis','Visual belt-transect survey of epifaunal invertebrates across three depth zones in the seagrass buffer zone.','2026-11-29','2026-12-01',2,'Two sets of snorkel gear, quadrat frames (brought by team), and dry storage locker.',1500.00,0.00,'unpaid','pending',NULL,NULL,NULL,'2026-11-13 01:28:59',NULL);
/*!40000 ALTER TABLE `research_reservations` ENABLE KEYS */;
UNLOCK TABLES;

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

LOCK TABLES `researcher_profiles` WRITE;
/*!40000 ALTER TABLE `researcher_profiles` DISABLE KEYS */;
INSERT INTO `researcher_profiles` VALUES (7,'UP Marine Science Institute','Coral Reef Ecology Lab','PhD Marine Science','UPMSI-2024-081','Dr. Arturo Gomez','agomez@msi.upd.edu.ph','2026-11-13 01:28:59',NULL),(8,'Silliman University','Institute of Environmental & Marine Sciences','BS Marine Biology','SU-2023-4192','Dr.Elena Pascual','researcher1@konekta.test','2026-11-13 01:28:59',NULL);
/*!40000 ALTER TABLE `researcher_profiles` ENABLE KEYS */;
UNLOCK TABLES;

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

LOCK TABLES `reservation_activities` WRITE;
/*!40000 ALTER TABLE `reservation_activities` DISABLE KEYS */;
INSERT INTO `reservation_activities` VALUES (1,1,1,1,750.00,750.00,'2026-11-27','08:00:00','2026-11-13 01:28:59'),(2,1,2,1,950.00,950.00,'2026-11-27','14:00:00','2026-11-13 01:28:59'),(3,2,3,1,1400.00,1400.00,'2026-12-04','16:30:00','2026-11-13 01:28:59');
/*!40000 ALTER TABLE `reservation_activities` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reservation_status_history`
--

LOCK TABLES `reservation_status_history` WRITE;
/*!40000 ALTER TABLE `reservation_status_history` DISABLE KEYS */;
INSERT INTO `reservation_status_history` VALUES (1,1,NULL,'pending',3,'Reservation submitted by guest.','2026-11-13 01:28:59'),(2,1,'pending','confirmed',1,'50% GCash down payment verified.','2026-11-13 01:28:59'),(3,2,NULL,'pending',4,'Reservation submitted; awaiting down payment verification.','2026-11-13 01:28:59'),(4,3,'checked_in','completed',2,'Guest checked out smoothly.','2026-11-13 01:28:59');
/*!40000 ALTER TABLE `reservation_status_history` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=60 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reservations`
--

LOCK TABLES `reservations` WRITE;
/*!40000 ALTER TABLE `reservations` DISABLE KEYS */;
INSERT INTO `reservations` VALUES (1,'KB-261101-A101',3,1,'overnight','2026-11-26','2026-11-28',4,7600.00,1700.00,9300.00,4650.00,4650.00,4650.00,4650.00,'partial','confirmed',NULL,'Celebrating our anniversary; early boat transfer at 1:30 PM if available.',1,'2026-11-13 01:28:59',NULL,NULL,NULL,NULL,'2026-11-13 01:28:59','2026-11-22 21:02:19'),(2,'KB-261105-B204',4,2,'overnight','2026-12-03','2026-12-05',8,10400.00,1400.00,11800.00,5900.00,0.00,0.00,11800.00,'unpaid','pending','2026-11-22 19:55:54','Bringing two seniors; please prepare extra life vests on the transfer boat.',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-13 01:28:59','2026-11-21 19:55:54'),(3,'KB-261015-C309',3,3,'overnight','2026-11-07','2026-11-09',2,6400.00,0.00,6400.00,3200.00,6400.00,6400.00,0.00,'paid','completed',NULL,'Quiet mooring requested.',1,'2026-10-28 01:28:59',NULL,NULL,NULL,NULL,'2026-11-13 01:28:59','2026-11-21 19:55:54');
/*!40000 ALTER TABLE `reservations` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=121 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_settings`
--

LOCK TABLES `system_settings` WRITE;
/*!40000 ALTER TABLE `system_settings` DISABLE KEYS */;
INSERT INTO `system_settings` VALUES (1,'site_name','Kuya Jessie\'s Floating Houses','general','2026-11-13 01:28:58'),(2,'site_tagline','Floating Cottages & Floating Classroom Science Program in Calatagan, Batangas','general','2026-11-13 01:28:58'),(3,'site_email','reservations@kuyajessiefloatinghouses.ph','general','2026-11-13 01:28:58'),(4,'site_phone','0949 323 3940','general','2026-11-13 01:28:58'),(5,'site_address','Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas 4215, Philippines','general','2026-11-13 01:28:58'),(6,'down_payment_percent','50','payment',NULL),(7,'payment_mode','demo','payment',NULL),(8,'gcash_account_name','Jesiderio Fronda Delos Reyes','payment','2026-11-13 01:28:58'),(9,'gcash_account_number','0949 323 3940','payment','2026-11-13 01:28:58'),(10,'bank_name','BDO Bank','payment','2026-11-13 01:28:58'),(11,'bank_account_name','JESIDERIO FRONDA DELOS REYES','payment','2026-11-13 01:28:58'),(12,'bank_account_number','011820038414','payment','2026-11-13 01:28:58'),(13,'currency','PHP','payment',NULL),(14,'currency_symbol','₱','payment',NULL),(15,'max_booking_advance_days','90','reservation',NULL),(16,'min_booking_advance_hours','24','reservation',NULL),(17,'hold_expiry_hours','24','reservation',NULL),(18,'cancellation_hours','48','reservation',NULL),(19,'check_in_time','14:00','reservation',NULL),(20,'check_out_time','12:00','reservation',NULL),(21,'day_use_start_time','07:00','reservation','2026-11-13 01:28:58'),(22,'day_use_end_time','17:00','reservation',NULL),(23,'default_research_fee','1500.00','research',NULL),(24,'maintenance_mode','0','system',NULL),(25,'registration_enabled','1','system',NULL),(26,'site_phone_secondary','0956 886 3232','general',NULL),(27,'google_maps_url','https://maps.app.goo.gl/chSz7puER567gU2k7','general',NULL),(28,'min_reservation_fee','2000.00','payment',NULL),(29,'maya_account_name','Jesiderio Fronda Delos Reyes','payment',NULL),(30,'maya_account_number','0949 323 3940','payment',NULL);
/*!40000 ALTER TABLE `system_settings` ENABLE KEYS */;
UNLOCK TABLES;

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

LOCK TABLES `trainee_enrollments` WRITE;
/*!40000 ALTER TABLE `trainee_enrollments` DISABLE KEYS */;
INSERT INTO `trainee_enrollments` VALUES (1,'TRN-2611-001',5,1,'2026-11-13','approved','paid',12500.00,'Passed 300m pre-assessment swim in 5m 40s. Ready for Week 1 open-water drills.',NULL,0,1,'2026-11-13 01:28:59',NULL,NULL,'2026-11-13 01:28:59',NULL),(2,'TRN-2611-002',6,1,'2026-11-13','pending','unpaid',0.00,'Application submitted; awaiting medical clearance review.',NULL,0,NULL,NULL,NULL,NULL,'2026-11-13 01:28:59',NULL),(3,'TRN-2611-003',6,2,'2026-11-13','approved','partial',3900.00,'Approved for weekend water safety bootcamp.',NULL,0,1,'2026-11-13 01:28:59',NULL,NULL,'2026-11-13 01:28:59',NULL),(4,'TRN-2610-004',5,3,'2026-10-12','completed','paid',9200.00,'Graduated top of batch in boat-to-water extraction and BLS response.',94.50,1,1,'2026-10-13 01:28:59',NULL,'2026-11-04','2026-11-13 01:28:59',NULL);
/*!40000 ALTER TABLE `trainee_enrollments` ENABLE KEYS */;
UNLOCK TABLES;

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

LOCK TABLES `trainee_profiles` WRITE;
/*!40000 ALTER TABLE `trainee_profiles` DISABLE KEYS */;
INSERT INTO `trainee_profiles` VALUES (5,'2003-04-15','male','advanced','Roberto Bautista','09173309911','Cleared for open-water endurance swimming; no known allergies.',NULL,'2026-11-13 01:28:59',NULL),(6,'2004-09-22','female','intermediate','Lorna Reyes','09184421008','Cleared for full physical training.',NULL,'2026-11-13 01:28:59',NULL);
/*!40000 ALTER TABLE `trainee_profiles` ENABLE KEYS */;
UNLOCK TABLES;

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

LOCK TABLES `training_programs` WRITE;
/*!40000 ALTER TABLE `training_programs` DISABLE KEYS */;
INSERT INTO `training_programs` VALUES (1,'Open Water & Lagoon Rescue Lifeguard Course','open-water-lagoon-rescue-lifeguard','Comprehensive coastal and lagoon lifeguarding curriculum covering 400m timed swim, torpedo buoy & rescue board recoveries, spinal management in shallow water, CPR/AED, and oxygen administration.',6,12,12500.00,'Minimum age 18; able to swim 300m continuously (freestyle/breaststroke); medical clearance certificate.','Certified Open Water Lifeguard (Level II)','training/open-water-rescue.svg',1,'2026-11-13 01:28:58',NULL),(2,'Junior Water Safety & Lifesaving Bootcamp','junior-water-safety-lifesaving-bootcamp','Structured water confidence, survival floating, reach-and-throw rescues, and basic first aid tailored for youth and student swimmers.',4,15,7800.00,'Ages 12–17; signed parental consent form; basic 50m swim capability.','Junior Lifesaver Bronze Medallion','training/junior-lifesaver.svg',1,'2026-11-13 01:28:58',NULL),(3,'Resort & Floating Facility Emergency Responder','resort-floating-facility-responder','Intensive practical program for hospitality crew, boatmen, and eco-guides focusing on boat-to-water extraction, guest panic control, weather evacuation, and basic life support.',3,10,9200.00,'Minimum age 18; able to tread water for 5 minutes and swim 100m.','Coastal Hospitality Safety & BLS Certificate','training/resort-responder.svg',1,'2026-11-13 01:28:58',NULL);
/*!40000 ALTER TABLE `training_programs` ENABLE KEYS */;
UNLOCK TABLES;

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

LOCK TABLES `training_schedules` WRITE;
/*!40000 ALTER TABLE `training_schedules` DISABLE KEYS */;
INSERT INTO `training_schedules` VALUES (1,'OWL-2026-B1',1,2,'2026-11-23','2027-01-04','Mon / Wed / Fri · 07:00 AM – 11:30 AM','Balsa Sinag Training Platform & East Channel',12,2,'upcoming','2026-11-13 01:28:58',NULL),(2,'JWS-2026-B1',2,2,'2026-12-01','2026-12-29','Sat / Sun · 08:00 AM – 12:00 PM','Shallow Lagoon Sanctuary Zone',15,1,'upcoming','2026-11-13 01:28:58',NULL),(3,'RFR-2026-B0',3,2,'2026-10-14','2026-11-04','Tue / Thu / Sat · 08:00 AM – 12:00 PM','Main Dock & Balsa Habagat',10,1,'completed','2026-11-13 01:28:58',NULL);
/*!40000 ALTER TABLE `training_schedules` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=75 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Jessie','Dela Cruz','admin@konekta.test','09178426190','$2y$10$oyehSspctBm07l1mr9Pd7eVWxVreJqv216bFEKgjR.IeHRU5cExW.','admin',NULL,'Brgy. San Vicente Coastal Lagoon','2026-11-13 01:28:58',1,0,NULL,'2026-11-22 21:02:20','2026-11-13 01:28:58','2026-11-22 21:02:20'),(2,'Marco','Villanueva','staff@konekta.test','09175501122','$2y$10$F84bPOzMAf1zMCHZnuGoXu7VUEwqJDgk.3hFJvfmSLd1gXaeT5j4.','staff',NULL,'Poblacion, Coastal District','2026-11-13 01:28:58',1,0,NULL,'2026-11-22 21:02:19','2026-11-13 01:28:58','2026-11-22 21:02:19'),(3,'Clarisse','Mendoza','client1@konekta.test','09183349012','$2y$10$Yj9DmTJin1n0g2rOkyrjE.3WrQD53wr/Zdnht7US1bmbh/nf6BgR.','guest',NULL,'Makati City, Metro Manila','2026-11-13 01:28:58',1,0,NULL,'2026-11-22 21:02:19','2026-11-13 01:28:58','2026-11-22 21:02:19'),(4,'Rafael','Soriano','client2@konekta.test','09192284410','$2y$10$36kx17xkh7zwPYOL4isaMe.0LVBBBO.Msa18HWeOFm0m4Q6naWb1K','guest',NULL,'Cebu City, Cebu','2026-11-13 01:28:58',1,0,NULL,'2026-11-22 21:02:15','2026-11-13 01:28:58','2026-11-22 21:02:15'),(5,'Carlo','Bautista','trainee1@konekta.test','09204451988','$2y$10$qfqC/4jyRdqEKEduQIRAbuCbkl8JaIIcFjdlmkRdcmICVkt3.3G3O','trainee',NULL,'Tagbilaran City, Bohol','2026-11-13 01:28:58',1,0,NULL,'2026-11-22 21:02:18','2026-11-13 01:28:58','2026-11-22 21:02:18'),(6,'Hannah','Reyes','trainee2@konekta.test','09218837465','$2y$10$LwNcBMIAIbXMiBLcCma6Qu.bbKy6EGQQxfOG.19lo2WMPF7UfkYtu','trainee',NULL,'Dumaguete City, Negros Oriental','2026-11-13 01:28:58',1,0,NULL,NULL,'2026-11-13 01:28:58',NULL),(7,'Dr. Elena','Pascual','researcher1@konekta.test','09176632019','$2y$10$sfo4.65Gwig8IbUgOnHL6OZpKc.w3OmLfL/PN86s6.iFL.8kJv/nW','researcher',NULL,'UP Marine Science Institute, Quezon City','2026-11-13 01:28:58',1,0,NULL,'2026-11-22 21:02:19','2026-11-13 01:28:58','2026-11-22 21:02:19'),(8,'Miguel','Alcaraz','researcher2@konekta.test','09187712309','$2y$10$iUOhnRsm8F23VE9EuGdwqeD2HYQ1P3NMxlH2AOxWsuQsD7UGespxW','researcher',NULL,'Silliman University Institute of Environmental & Marine Sciences','2026-11-13 01:28:58',1,0,NULL,NULL,'2026-11-13 01:28:58',NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `water_activities`
--

LOCK TABLES `water_activities` WRITE;
/*!40000 ALTER TABLE `water_activities` DISABLE KEYS */;
INSERT INTO `water_activities` VALUES (1,'Mangrove & Lagoon Kayak Trail','mangrove-lagoon-kayak-trail','Guided paddle through calm mangrove channels and shallow patch reefs with a certified water safety guide.',750.00,90,8,8,1,'Tandem or solo sea kayak, carbon paddle, coast guard PFD, dry bag','activities/kayak-trail.svg',1,'2026-11-13 01:28:58',NULL),(2,'Coral Sanctuary Guided Snorkeling','coral-sanctuary-guided-snorkeling','Explore the Giant Clam and Coral Garden sanctuary with a resident marine guide and surface rescue float.',950.00,90,10,7,1,'Tempered glass mask, purge snorkel, open-heel fins, rescue tow float','activities/reef-snorkel.svg',1,'2026-11-13 01:28:58',NULL),(3,'Traditional Outrigger Sunset Sail','traditional-outrigger-sunset-sail','Late-afternoon sail aboard a rigged paraw outrigger across the outer bay with fresh buko refreshments.',1400.00,75,6,6,1,'Life vest, waterproof poncho, chilled coconut water','activities/sunset-sail.svg',1,'2026-11-13 01:28:58',NULL),(4,'Stand-Up Paddleboard (SUP) Session','stand-up-paddleboard-session','Morning or golden-hour flatwater paddleboarding around the floating house anchorage.',600.00,60,6,10,1,'10\'6\" all-round SUP board, ankle leash, adjustable paddle, PFD','activities/sup-session.svg',1,'2026-11-13 01:28:58',NULL),(5,'Introductory Freediving & Breath-Hold Clinic','intro-freediving-clinic','Line-assisted equalization and breath-hold fundamentals conducted off Balsa Sinag at the 8-meter drop-off.',1850.00,120,6,14,1,'Low-volume mask, bi-fins, weight belt, lanyard, surface buoy & line','activities/freedive-clinic.svg',1,'2026-11-13 01:28:58',NULL),(6,'Banana Boat Rental','banana-boat-rental','Thrilling high-speed banana boat ride towed across the calm, open waters of the Calatagan lagoon.',2500.00,15,8,7,1,'Inflatable banana boat, tow line, Coast Guard certified PFD life vests, licensed boatman & spotter','activities/banana-boat.svg',1,'2026-11-21 20:16:23',NULL),(7,'Snorkeling Adventure','snorkeling-adventure','Guided snorkeling exploration of the vibrant coral reefs, giant clams, starfish shallows, and coral nursery.',3500.00,90,10,6,1,'Tempered glass mask, purge snorkel, open-heel fins, surface rescue float, boat transfer','activities/snorkeling-adventure.svg',1,'2026-11-21 20:16:23',NULL),(8,'Kayaking Rental','kayaking-rental','Solo or tandem ocean kayak rental for exploring sandbars and lagoon shallows (2 units already included free with cottage stay).',600.00,60,2,6,1,'Single or tandem sea kayak, lightweight paddles, Coast Guard certified life vests','activities/kayak-rental.svg',1,'2026-11-21 20:16:23',NULL),(9,'Jetski Rental','jetski-rental','High-powered jet ski rental with comprehensive safety briefing across designated open-bay riding circuits.',4500.00,30,2,12,1,'Yamaha/Sea-Doo watercraft, safety tether lanyard, fitted life vest, certified safety briefing','activities/jetski-rental.svg',1,'2026-11-21 20:16:23',NULL),(10,'Sunset Viewing','sunset-viewing','Complimentary golden-hour sunset experience with panoramic views over the Calatagan horizon and coral lagoon.',0.00,60,20,0,0,'Sunset veranda access, hammock deck, cushioned lounge seating (Free & complimentary for all guests)','activities/sunset-viewing.svg',1,'2026-11-21 20:16:23',NULL),(11,'Birdwatching','birdwatching','Complimentary guided birdwatching across 75 hectares of protected mangrove wetlands and shallow sandbar resting grounds.',0.00,60,15,5,1,'Migratory bird checklist, binoculars assistance, local eco-guide (Free & complimentary for all guests)','activities/birdwatching.svg',1,'2026-11-21 20:16:23',NULL),(12,'Mangrove Tour','mangrove-tour','Complimentary guided boat excursion through the 75-hectare Labunusan Mangrove Forest Park conservation channels.',0.00,45,20,0,1,'Shuttleboat transfer, safety life vests, conservation guide (Free & included with cottage stay)','activities/mangrove-tour.svg',1,'2026-11-21 20:16:23',NULL),(13,'Seagrass Tour','seagrass-tour','Complimentary shallow-water walking and exploration tour discovering thriving seagrass beds, starfish, and marine nurseries.',0.00,45,20,4,1,'Guided shallow-water path, safety life vests, volunteer marine guide (Free & included with cottage stay)','activities/seagrass-tour.svg',1,'2026-11-21 20:16:23',NULL);
/*!40000 ALTER TABLE `water_activities` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-22 21:22:13


-- ============================================================
-- Guest Testimonials & Star Ratings (Added Nov 2026)
-- ============================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `guest_reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `cottage_id` INT UNSIGNED DEFAULT NULL,
  `guest_name` VARCHAR(120) NOT NULL,
  `stay_label` VARCHAR(120) DEFAULT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `comment` TEXT NOT NULL,
  `is_approved` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_guest_reviews_approved` (`is_approved`, `created_at`),
  INDEX `idx_guest_reviews_cottage` (`cottage_id`),
  CONSTRAINT `fk_guest_reviews_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_guest_reviews_cottage`
    FOREIGN KEY (`cottage_id`) REFERENCES `cottages` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_guest_reviews_rating`
    CHECK (`rating` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `guest_reviews` (`cottage_id`, `guest_name`, `stay_label`, `rating`, `comment`, `is_approved`, `created_at`)
SELECT * FROM (
  SELECT 1 AS cottage_id, 'Camille Reyes' AS guest_name, 'Overnight Stay · Balyena' AS stay_label, 5 AS rating,
         'Our family loved every minute on Balyena! The water around Labunusan Sandbar was crystal clear, the boatmen and lifeguards were super attentive, and waking up on the floating house at sunrise was unforgettable.' AS comment,
         1 AS is_approved, DATE_SUB(NOW(), INTERVAL 18 DAY) AS created_at
  UNION ALL
  SELECT 2, 'Mark & Bea Villanueva', 'Overnight Stay · Bluestar', 5,
         'Clean beds, complete kitchen utensils, free kayaks, and zero hassle with the shuttle boat anytime we needed to go ashore. Worth every peso for a barkada getaway in Calatagan.',
         1, DATE_SUB(NOW(), INTERVAL 14 DAY)
  UNION ALL
  SELECT 3, 'Jayson Mendoza', 'Day Tour · Pawikan', 5,
         'Booked a day tour for 14 people—smooth online reservation and quick GCash verification. The mangrove forest and coral reef snorkeling tour included in the package made the whole trip.',
         1, DATE_SUB(NOW(), INTERVAL 10 DAY)
  UNION ALL
  SELECT 4, 'Patricia Santos', 'Overnight Stay · Tampal Puke', 4,
         'Very relaxing vibe and super accommodating staff. The solar lights and charging ports worked great all night, and the kids couldn''t stop kayaking around the calm lagoon.',
         1, DATE_SUB(NOW(), INTERVAL 7 DAY)
  UNION ALL
  SELECT 5, 'Angelo Bautista', 'Overnight Stay · Kulapo', 5,
         'Best floating cottage experience in Batangas! Safe for kids because lifeguards are right there, fresh sea breeze all day, and grilling dinner right on the balsa was awesome.',
         1, DATE_SUB(NOW(), INTERVAL 4 DAY)
  UNION ALL
  SELECT 6, 'Denise Lim', 'Day Tour · Dalagang Bukid', 5,
         'Everything matched the photos. Booking online was easy on my phone, and Kuya Jessie''s team took great care of our group from docking until check-out. We''ll definitely be back!',
         1, DATE_SUB(NOW(), INTERVAL 2 DAY)
) AS seed_rows
WHERE NOT EXISTS (SELECT 1 FROM `guest_reviews` LIMIT 1);
