-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: it_support_db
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
-- Table structure for table `articles`
--

DROP TABLE IF EXISTS `articles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `articles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(150) NOT NULL,
  `category` varchar(60) DEFAULT NULL,
  `body` text NOT NULL,
  `visibility` varchar(20) NOT NULL DEFAULT 'internal',
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `articles_created_by_foreign` (`created_by`),
  KEY `articles_visibility_is_published_index` (`visibility`,`is_published`),
  CONSTRAINT `articles_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `articles`
--

LOCK TABLES `articles` WRITE;
/*!40000 ALTER TABLE `articles` DISABLE KEYS */;
INSERT INTO `articles` VALUES (1,'The printer is not working','clean it','Clean properly and it will work','public',1,1,'2026-12-19 11:45:51','2026-12-19 11:45:51');
/*!40000 ALTER TABLE `articles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attachments`
--

DROP TABLE IF EXISTS `attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `attachments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` bigint(20) unsigned NOT NULL,
  `uploaded_by` bigint(20) unsigned NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `path` varchar(255) NOT NULL,
  `mime_type` varchar(100) DEFAULT NULL,
  `size` int(10) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `attachments_ticket_id_foreign` (`ticket_id`),
  KEY `attachments_uploaded_by_foreign` (`uploaded_by`),
  CONSTRAINT `attachments_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `attachments_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attachments`
--

LOCK TABLES `attachments` WRITE;
/*!40000 ALTER TABLE `attachments` DISABLE KEYS */;
INSERT INTO `attachments` VALUES (1,2,1,'Screenshot 2026-12-17 173457.png','tickets/2/f2vANoza4MTcBHf6Fk1TGZk1ehOXKHWc9ZysedBM.png','image/png',115038,'2026-12-17 10:34:42','2026-12-17 10:34:42'),(2,3,4,'Screenshot 2026-12-17 173930.png','tickets/3/wDdzrj03zlHNg6eFbtYcmnlWaTe66ohHT4sYrLFi.png','image/png',77899,'2026-12-17 20:57:43','2026-12-17 20:57:43');
/*!40000 ALTER TABLE `attachments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ticket_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(30) NOT NULL,
  `description` varchar(255) NOT NULL,
  `auditable_type` varchar(255) DEFAULT NULL,
  `auditable_id` bigint(20) unsigned DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `audit_logs_auditable_type_auditable_id_index` (`auditable_type`,`auditable_id`),
  KEY `audit_logs_ticket_id_index` (`ticket_id`),
  KEY `audit_logs_action_index` (`action`),
  KEY `audit_logs_created_at_index` (`created_at`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=95 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,1,NULL,'login','System Admin logged in','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-18 04:57:53'),(2,1,NULL,'updated','Category Email & Accounts updated (description)','App\\Models\\Category',4,'{\"description\":null}','{\"description\":\"Monitor\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-18 05:47:44'),(3,1,NULL,'logout','System Admin logged out','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-18 07:40:38'),(4,2,NULL,'login','Ram Technician logged in','App\\Models\\User',2,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-18 07:40:47'),(5,2,NULL,'logout','Ram Technician logged out','App\\Models\\User',2,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-18 07:41:17'),(6,1,NULL,'login','System Admin logged in','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 03:49:53'),(7,1,NULL,'created','User ashim created','App\\Models\\User',6,NULL,'{\"name\":\"ashim\",\"email\":\"ashimrai828@gmal.com\",\"phone\":\"9815002299\",\"role\":\"technician\",\"status\":\"active\",\"password\":\"[hidden]\",\"must_change_password\":true,\"id\":6}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 03:50:55'),(8,1,NULL,'updated','User ashim updated (email)','App\\Models\\User',6,'{\"email\":\"ashimrai828@gmal.com\"}','{\"email\":\"ashimrai828@gmail.com\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 03:52:37'),(9,1,NULL,'updated','User ashim updated (must_change_password, password)','App\\Models\\User',6,'{\"must_change_password\":1,\"password\":\"[hidden]\"}','{\"must_change_password\":true,\"password\":\"[hidden]\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 03:54:10'),(10,1,NULL,'created','User rex created','App\\Models\\User',7,NULL,'{\"name\":\"rex\",\"email\":\"ashimrai322@gmail.com\",\"phone\":\"9815002299\",\"role\":\"requester\",\"status\":\"active\",\"password\":\"[hidden]\",\"must_change_password\":true,\"id\":7}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 03:55:24'),(11,1,1,'updated','Ticket IT-2026-00001 status changed: In Progress → Assigned','App\\Models\\Ticket',1,'{\"assigned_to\":2,\"status\":\"in_progress\"}','{\"assigned_to\":6,\"status\":\"assigned\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 03:57:47'),(12,1,NULL,'login','System Admin logged in','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 04:31:48'),(13,1,NULL,'updated','User ashim updated (must_change_password, password)','App\\Models\\User',6,'{\"must_change_password\":1,\"password\":\"[hidden]\"}','{\"must_change_password\":true,\"password\":\"[hidden]\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 04:32:59'),(14,1,NULL,'logout','System Admin logged out','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 04:37:31'),(15,4,NULL,'login','ashim logged in','App\\Models\\User',4,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 04:37:41'),(16,4,4,'created','Ticket #4 created','App\\Models\\Ticket',4,NULL,'{\"title\":\"wifi error\",\"description\":\"wifi is very slow\",\"category_id\":\"3\",\"priority\":\"high\",\"requester_id\":4,\"branch_id\":1,\"status\":\"open\",\"id\":4}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 04:38:31'),(17,4,5,'created','Ticket #5 created','App\\Models\\Ticket',5,NULL,'{\"title\":\"cc tv camera is not working\",\"description\":\"finish  it quickly\",\"category_id\":\"1\",\"priority\":\"critical\",\"requester_id\":4,\"branch_id\":1,\"status\":\"open\",\"id\":5}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 04:40:06'),(18,4,NULL,'logout','ashim logged out','App\\Models\\User',4,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 04:40:29'),(19,1,NULL,'login','System Admin logged in','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 04:40:42'),(20,1,5,'updated','Ticket IT-2026-00005 status changed: Open → Assigned','App\\Models\\Ticket',5,'{\"assigned_to\":null,\"status\":\"open\"}','{\"assigned_to\":6,\"status\":\"assigned\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 04:41:39'),(21,1,NULL,'updated','User ashim updated (must_change_password, password)','App\\Models\\User',6,'{\"must_change_password\":1,\"password\":\"[hidden]\"}','{\"must_change_password\":true,\"password\":\"[hidden]\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 04:49:35'),(22,1,NULL,'logout','System Admin logged out','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 04:51:01'),(23,6,NULL,'login','ashim logged in','App\\Models\\User',6,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 04:51:09'),(24,6,NULL,'logout','ashim logged out','App\\Models\\User',6,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 04:51:26'),(25,6,NULL,'login','ashim logged in','App\\Models\\User',6,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 04:51:30'),(26,6,NULL,'updated','User ashim updated (must_change_password, password)','App\\Models\\User',6,'{\"must_change_password\":1,\"password\":\"[hidden]\"}','{\"must_change_password\":false,\"password\":\"[hidden]\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 04:52:00'),(27,6,NULL,'logout','ashim logged out','App\\Models\\User',6,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 04:52:25'),(28,NULL,NULL,'login_failed','Failed login attempt for ashimrai828@gmal.com',NULL,NULL,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 04:52:33'),(29,NULL,NULL,'login_failed','Failed login attempt for ashimrai828@gmal.com',NULL,NULL,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 04:52:41'),(30,6,NULL,'login','ashim logged in','App\\Models\\User',6,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 04:52:52'),(31,6,NULL,'logout','ashim logged out','App\\Models\\User',6,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 04:52:57'),(32,4,NULL,'login','ashim logged in','App\\Models\\User',4,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 04:53:02'),(33,4,6,'created','Ticket #6 created','App\\Models\\Ticket',6,NULL,'{\"title\":\"NOte counting machine is not working\",\"description\":\"i need quick response\",\"branch_id\":\"3\",\"contact_phone\":\"9814973773\",\"category_id\":\"6\",\"priority\":\"medium\",\"requester_id\":4,\"status\":\"open\",\"id\":6}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 05:17:43'),(34,4,NULL,'logout','ashim logged out','App\\Models\\User',4,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 05:17:59'),(35,1,NULL,'login','System Admin logged in','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 05:18:05'),(36,1,NULL,'updated','User rex updated (branch_id)','App\\Models\\User',7,'{\"branch_id\":null}','{\"branch_id\":\"3\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 05:19:13'),(37,1,NULL,'login','System Admin logged in','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 11:24:10'),(38,1,NULL,'created','Article The printer is not working created','App\\Models\\Article',1,NULL,'{\"title\":\"The printer is not working\",\"category\":\"clean it\",\"body\":\"Clean properly and it will work\",\"visibility\":\"public\",\"is_published\":true,\"created_by\":1,\"id\":1}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 11:45:51'),(39,1,NULL,'logout','System Admin logged out','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 11:45:58'),(40,1,NULL,'login','System Admin logged in','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 11:50:23'),(41,1,NULL,'created','Setting help_phone created','App\\Models\\Setting',1,NULL,'{\"name\":\"help_phone\",\"value\":\"9815002299\",\"id\":1}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 11:54:33'),(42,1,NULL,'created','Setting help_email created','App\\Models\\Setting',2,NULL,'{\"name\":\"help_email\",\"value\":\"ashimrai828@gmail.com\",\"id\":2}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 11:54:33'),(43,1,NULL,'created','Setting help_hours created','App\\Models\\Setting',3,NULL,'{\"name\":\"help_hours\",\"value\":\"friday 1am to 4pm\",\"id\":3}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 11:54:33'),(44,1,NULL,'created','Setting help_location created','App\\Models\\Setting',4,NULL,'{\"name\":\"help_location\",\"value\":\"KAKARVITTA\",\"id\":4}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 11:54:33'),(45,1,NULL,'created','Setting help_announcement created','App\\Models\\Setting',5,NULL,'{\"name\":\"help_announcement\",\"value\":\"email will be down tonight\",\"id\":5}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 11:54:33'),(46,1,NULL,'logout','System Admin logged out','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 11:54:54'),(47,1,NULL,'login','System Admin logged in','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 11:55:29'),(48,1,NULL,'updated','Setting help_phone updated (value)','App\\Models\\Setting',1,'{\"value\":\"9815002299\"}','{\"value\":null}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 11:55:49'),(49,1,NULL,'updated','Setting help_email updated (value)','App\\Models\\Setting',2,'{\"value\":\"ashimrai828@gmail.com\"}','{\"value\":null}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 11:55:49'),(50,1,NULL,'updated','Setting help_hours updated (value)','App\\Models\\Setting',3,'{\"value\":\"friday 1am to 4pm\"}','{\"value\":null}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 11:55:49'),(51,1,NULL,'updated','Setting help_location updated (value)','App\\Models\\Setting',4,'{\"value\":\"KAKARVITTA\"}','{\"value\":null}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 11:55:49'),(52,1,NULL,'updated','Setting help_announcement updated (value)','App\\Models\\Setting',5,'{\"value\":\"email will be down tonight\"}','{\"value\":null}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 11:55:49'),(53,1,NULL,'logout','System Admin logged out','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 11:55:54'),(54,2,NULL,'login','Ram Technician logged in','App\\Models\\User',2,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-19 11:56:10'),(55,1,NULL,'login','System Admin logged in','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-20 01:57:56'),(56,1,NULL,'logout','System Admin logged out','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-20 01:58:02'),(57,1,NULL,'login','System Admin logged in','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-20 01:58:09'),(58,1,NULL,'login','System Admin logged in','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-20 09:35:47'),(59,1,NULL,'logout','System Admin logged out','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-20 10:12:17'),(60,6,NULL,'login','ashim logged in','App\\Models\\User',6,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 10:23:25'),(61,6,NULL,'logout','ashim logged out','App\\Models\\User',6,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 10:23:35'),(62,4,NULL,'login','ashim logged in','App\\Models\\User',4,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 10:23:41'),(63,4,NULL,'logout','ashim logged out','App\\Models\\User',4,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 10:24:08'),(64,1,NULL,'login','System Admin logged in','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 10:26:40'),(65,1,NULL,'login','System Admin logged in','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 21:50:42'),(66,1,NULL,'logout','System Admin logged out','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 21:51:30'),(67,4,NULL,'login','ashim logged in','App\\Models\\User',4,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 21:51:49'),(68,4,NULL,'logout','ashim logged out','App\\Models\\User',4,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 21:52:05'),(69,NULL,NULL,'created','User Guest Requester created','App\\Models\\User',8,NULL,'{\"email\":\"guest@it-support.local\",\"name\":\"Guest Requester\",\"password\":\"[hidden]\",\"role\":\"requester\",\"status\":\"active\",\"id\":8}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 22:15:04'),(70,NULL,7,'created','Ticket #7 created','App\\Models\\Ticket',7,NULL,'{\"requester_id\":8,\"is_guest\":true,\"guest_name\":\"Ashim  Rai\",\"guest_email\":\"ashimrai113@gmail.com\",\"guest_ip\":\"127.0.0.1\",\"branch_id\":\"2\",\"contact_phone\":\"9814973773\",\"category_id\":\"5\",\"priority\":\"medium\",\"title\":\"printer issue\",\"description\":\"please solve this problem quickloy\",\"status\":\"open\",\"id\":7}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 22:15:04'),(71,1,NULL,'login','System Admin logged in','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 22:15:33'),(72,1,7,'updated','Ticket IT-2026-00007 status changed: Open → Assigned','App\\Models\\Ticket',7,'{\"assigned_to\":null,\"status\":\"open\"}','{\"assigned_to\":6,\"status\":\"assigned\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 22:20:33'),(73,1,NULL,'logout','System Admin logged out','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 22:20:42'),(74,6,NULL,'login','ashim logged in','App\\Models\\User',6,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 22:20:48'),(75,6,7,'updated','Ticket IT-2026-00007 status changed: Assigned → In Progress','App\\Models\\Ticket',7,'{\"status\":\"assigned\",\"started_at\":null}','{\"status\":\"in_progress\",\"started_at\":\"2026-12-23 04:05:57\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 22:20:57'),(76,6,7,'updated','Ticket IT-2026-00007 status changed: In Progress → Resolved','App\\Models\\Ticket',7,'{\"status\":\"in_progress\",\"resolved_at\":null,\"resolution_notes\":null}','{\"status\":\"resolved\",\"resolved_at\":\"2026-12-23 04:07:18\",\"resolution_notes\":\"change ink\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 22:22:18'),(77,6,NULL,'logout','ashim logged out','App\\Models\\User',6,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 22:22:21'),(78,4,NULL,'login','ashim logged in','App\\Models\\User',4,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 22:22:46'),(79,4,NULL,'logout','ashim logged out','App\\Models\\User',4,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 22:23:12'),(80,1,NULL,'login','System Admin logged in','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 22:23:17'),(81,1,7,'updated','Ticket IT-2026-00007 status changed: Resolved → Closed','App\\Models\\Ticket',7,'{\"status\":\"resolved\",\"closed_at\":null}','{\"status\":\"closed\",\"closed_at\":\"2026-12-23 04:08:53\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 22:23:53'),(82,1,NULL,'logout','System Admin logged out','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 22:50:38'),(83,1,NULL,'login','System Admin logged in','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 22:51:12'),(84,1,NULL,'logout','System Admin logged out','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 23:13:55'),(85,NULL,8,'created','Ticket #8 created','App\\Models\\Ticket',8,NULL,'{\"requester_id\":8,\"is_guest\":true,\"guest_name\":\"Rex\",\"guest_email\":\"herohim752@gmail.com\",\"guest_ip\":\"127.0.0.1\",\"branch_id\":\"2\",\"contact_phone\":\"9842633879\",\"category_id\":\"3\",\"priority\":\"high\",\"title\":\"wifi slow\",\"description\":\"please fix it quick\",\"status\":\"open\",\"id\":8}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 23:15:15'),(86,1,NULL,'login','System Admin logged in','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 23:15:26'),(87,1,8,'updated','Ticket IT-2026-00008 status changed: Open → Assigned','App\\Models\\Ticket',8,'{\"assigned_to\":null,\"status\":\"open\"}','{\"assigned_to\":6,\"status\":\"assigned\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 23:17:53'),(88,1,NULL,'logout','System Admin logged out','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 23:18:24'),(89,6,NULL,'login','ashim logged in','App\\Models\\User',6,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 23:18:33'),(90,6,8,'updated','Ticket IT-2026-00008 status changed: Assigned → In Progress','App\\Models\\Ticket',8,'{\"status\":\"assigned\",\"started_at\":null}','{\"status\":\"in_progress\",\"started_at\":\"2026-12-23 05:03:46\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 23:18:46'),(91,6,8,'updated','Ticket IT-2026-00008 status changed: In Progress → Resolved','App\\Models\\Ticket',8,'{\"status\":\"in_progress\",\"resolved_at\":null,\"resolution_notes\":null}','{\"status\":\"resolved\",\"resolved_at\":\"2026-12-23 05:04:07\",\"resolution_notes\":\"Router change\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 23:19:07'),(92,6,NULL,'logout','ashim logged out','App\\Models\\User',6,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 23:19:11'),(93,1,NULL,'login','System Admin logged in','App\\Models\\User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 23:19:16'),(94,1,8,'updated','Ticket IT-2026-00008 status changed: Resolved → Closed','App\\Models\\Ticket',8,'{\"status\":\"resolved\",\"closed_at\":null}','{\"status\":\"closed\",\"closed_at\":\"2026-12-23 05:04:35\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 23:19:35');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `branches`
--

DROP TABLE IF EXISTS `branches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `branches` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `code` varchar(10) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `branches_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `branches`
--

LOCK TABLES `branches` WRITE;
/*!40000 ALTER TABLE `branches` DISABLE KEYS */;
INSERT INTO `branches` VALUES (1,'Head Office','HO',NULL,NULL,'active','2026-12-16 07:09:54','2026-12-16 07:09:54'),(2,'Dharan Branch','DHR',NULL,NULL,'active','2026-12-16 07:09:54','2026-12-16 07:09:54'),(3,'Biratnagar Branch','BRT',NULL,NULL,'active','2026-12-16 07:09:54','2026-12-16 07:09:54');
/*!40000 ALTER TABLE `branches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
INSERT INTO `cache` VALUES ('it-support-and-help-desk-cache-5c785c036466adea360111aa28563bfd556b5fba','i:1;',1798002075),('it-support-and-help-desk-cache-5c785c036466adea360111aa28563bfd556b5fba:timer','i:1798002075;',1798002075);
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Hardware',NULL,'active','2026-12-16 07:09:54','2026-12-16 07:09:54'),(2,'Software',NULL,'active','2026-12-16 07:09:54','2026-12-16 07:09:54'),(3,'Network',NULL,'active','2026-12-16 07:09:54','2026-12-16 07:09:54'),(4,'Email & Accounts','Monitor','active','2026-12-16 07:09:54','2026-12-18 05:47:44'),(5,'Printer',NULL,'active','2026-12-16 07:09:54','2026-12-16 07:09:54'),(6,'Other',NULL,'active','2026-12-16 07:09:54','2026-12-16 07:09:54');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `comments`
--

DROP TABLE IF EXISTS `comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `comments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `body` text NOT NULL,
  `is_internal` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `comments_ticket_id_foreign` (`ticket_id`),
  KEY `comments_user_id_foreign` (`user_id`),
  CONSTRAINT `comments_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `comments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `comments`
--

LOCK TABLES `comments` WRITE;
/*!40000 ALTER TABLE `comments` DISABLE KEYS */;
INSERT INTO `comments` VALUES (1,3,4,'quick',0,'2026-12-17 20:57:53','2026-12-17 20:57:53');
/*!40000 ALTER TABLE `comments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_10_18_134746_add_role_fields_to_users_table',1),(5,'2026_12_16_092330_create_branches_table',2),(6,'2026_12_16_092342_create_categories_table',2),(7,'2026_12_16_092349_add_branch_id_to_users_table',2),(8,'2026_12_17_101023_create_tickets_table',3),(9,'2026_12_17_144016_create_ticket_status_histories_table',4),(10,'2026_12_17_160050_create_work_logs_table',5),(11,'2026_12_17_160059_create_comments_table',5),(12,'2026_12_17_160105_create_attachments_table',5),(13,'2026_12_17_160111_add_work_fields_to_tickets_table',5),(14,'2026_12_18_021919_add_review_fields_to_tickets_table',6),(15,'2026_12_18_102611_create_audit_logs_table',7),(16,'2026_12_18_120026_create_notifications_table',8),(17,'2026_12_19_032528_add_must_change_password_to_users_table',9),(18,'2026_12_19_104927_add_contact_phone_to_tickets_table',10),(19,'2026_12_19_165039_create_articles_table',11),(20,'2026_12_19_165045_create_settings_table',11),(21,'2026_12_23_024811_add_guest_ip_to_tickets_table',12),(22,'2026_12_26_022202_create_sessions_and_password_reset_tokens_tables',13);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(255) NOT NULL,
  `notifiable_type` varchar(255) NOT NULL,
  `notifiable_id` bigint(20) unsigned NOT NULL,
  `data` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES ('051a3438-0d77-41bc-98cb-d253a9fa8565','App\\Notifications\\TicketNotification','App\\Models\\User',6,'{\"ticket_id\":7,\"ticket_number\":\"IT-2026-00007\",\"message\":\"Ticket IT-2026-00007 was assigned to you\",\"color\":\"info\"}',NULL,'2026-12-22 22:20:33','2026-12-22 22:20:33'),('069af057-df18-434e-b09d-ebdb3b51a47b','App\\Notifications\\TicketNotification','App\\Models\\User',8,'{\"ticket_id\":8,\"ticket_number\":\"IT-2026-00008\",\"message\":\"Your ticket IT-2026-00008 was resolved. Please check the result.\",\"color\":\"success\"}',NULL,'2026-12-22 23:19:07','2026-12-22 23:19:07'),('07d13eaf-1146-4718-8ffd-4592bc64a93b','App\\Notifications\\TicketNotification','App\\Models\\User',1,'{\"ticket_id\":4,\"ticket_number\":\"IT-2026-00004\",\"message\":\"New ticket IT-2026-00004: wifi error\",\"color\":\"primary\"}','2026-12-20 02:01:41','2026-12-19 04:38:31','2026-12-20 02:01:41'),('1eb94f1c-251a-4d5b-9043-23fc2dfddbe3','App\\Notifications\\TicketNotification','App\\Models\\User',1,'{\"ticket_id\":7,\"ticket_number\":\"IT-2026-00007\",\"message\":\"Ticket IT-2026-00007 was resolved and is waiting for your review\",\"color\":\"success\"}','2026-12-22 22:23:28','2026-12-22 22:22:18','2026-12-22 22:23:28'),('305f761c-c50e-4410-b6a0-4f55c06e277c','App\\Notifications\\TicketNotification','App\\Models\\User',8,'{\"ticket_id\":7,\"ticket_number\":\"IT-2026-00007\",\"message\":\"Your ticket IT-2026-00007 was resolved. Please check the result.\",\"color\":\"success\"}',NULL,'2026-12-22 22:22:18','2026-12-22 22:22:18'),('339a4d11-7483-482c-9307-a82189335149','App\\Notifications\\TicketNotification','App\\Models\\User',8,'{\"ticket_id\":8,\"ticket_number\":\"IT-2026-00008\",\"message\":\"Your ticket IT-2026-00008 was assigned to ashim\",\"color\":\"info\"}',NULL,'2026-12-22 23:17:53','2026-12-22 23:17:53'),('62ecbae3-31fe-4d72-bf81-dc66bbb72749','App\\Notifications\\TicketNotification','App\\Models\\User',8,'{\"ticket_id\":8,\"ticket_number\":\"IT-2026-00008\",\"message\":\"Ticket IT-2026-00008 was closed\",\"color\":\"secondary\"}',NULL,'2026-12-22 23:19:35','2026-12-22 23:19:35'),('6a41acf9-d3d9-4ba0-81c4-525fb300f932','App\\Notifications\\TicketNotification','App\\Models\\User',6,'{\"ticket_id\":8,\"ticket_number\":\"IT-2026-00008\",\"message\":\"Ticket IT-2026-00008 was assigned to you\",\"color\":\"info\"}',NULL,'2026-12-22 23:17:53','2026-12-22 23:17:53'),('7609f734-ed9e-4c84-b3f4-5595d5837112','App\\Notifications\\TicketNotification','App\\Models\\User',6,'{\"ticket_id\":1,\"ticket_number\":\"IT-2026-00001\",\"message\":\"Ticket IT-2026-00001 was assigned to you\",\"color\":\"info\"}',NULL,'2026-12-19 03:57:47','2026-12-19 03:57:47'),('7cdc3bf0-3c78-4c52-8bf8-5e4819c3782c','App\\Notifications\\TicketNotification','App\\Models\\User',1,'{\"ticket_id\":6,\"ticket_number\":\"IT-2026-00006\",\"message\":\"New ticket IT-2026-00006: NOte counting machine is not working\",\"color\":\"primary\"}',NULL,'2026-12-19 05:17:43','2026-12-19 05:17:43'),('82379a07-8886-4d13-a5a1-5d91e1a53ade','App\\Notifications\\TicketNotification','App\\Models\\User',1,'{\"ticket_id\":5,\"ticket_number\":\"IT-2026-00005\",\"message\":\"New ticket IT-2026-00005: cc tv camera is not working\",\"color\":\"primary\"}',NULL,'2026-12-19 04:40:07','2026-12-19 04:40:07'),('8262e212-2a22-4cf8-b303-5c2717128f3c','App\\Notifications\\TicketNotification','App\\Models\\User',8,'{\"ticket_id\":7,\"ticket_number\":\"IT-2026-00007\",\"message\":\"Your ticket IT-2026-00007 was assigned to ashim\",\"color\":\"info\"}',NULL,'2026-12-22 22:20:33','2026-12-22 22:20:33'),('848e4fdd-879b-455d-a81c-67d951dd0588','App\\Notifications\\TicketNotification','App\\Models\\User',2,'{\"ticket_id\":1,\"ticket_number\":\"IT-2026-00001\",\"message\":\"Ticket IT-2026-00001 was reassigned to someone else\",\"color\":\"secondary\"}',NULL,'2026-12-19 03:57:47','2026-12-19 03:57:47'),('8b73d5e1-4ba0-4952-8cf0-4798d53e4df3','App\\Notifications\\TicketNotification','App\\Models\\User',4,'{\"ticket_id\":1,\"ticket_number\":\"IT-2026-00001\",\"message\":\"Your ticket IT-2026-00001 was assigned to ashim\",\"color\":\"info\"}',NULL,'2026-12-19 03:57:47','2026-12-19 03:57:47'),('9333ed40-3dc7-4345-a2fc-f289767c3922','App\\Notifications\\TicketNotification','App\\Models\\User',6,'{\"ticket_id\":8,\"ticket_number\":\"IT-2026-00008\",\"message\":\"Ticket IT-2026-00008 was closed\",\"color\":\"secondary\"}',NULL,'2026-12-22 23:19:35','2026-12-22 23:19:35'),('976d1a4a-8df1-4848-90bb-24f3a69b5fb0','App\\Notifications\\TicketNotification','App\\Models\\User',1,'{\"ticket_id\":8,\"ticket_number\":\"IT-2026-00008\",\"message\":\"New ticket IT-2026-00008: wifi slow\",\"color\":\"primary\"}',NULL,'2026-12-22 23:15:15','2026-12-22 23:15:15'),('a73d633d-51dc-4cf9-91fa-31d05ccf39e9','App\\Notifications\\TicketNotification','App\\Models\\User',6,'{\"ticket_id\":7,\"ticket_number\":\"IT-2026-00007\",\"message\":\"Ticket IT-2026-00007 was closed\",\"color\":\"secondary\"}',NULL,'2026-12-22 22:23:53','2026-12-22 22:23:53'),('bd16fb1c-191c-4751-8226-c5871ad883e8','App\\Notifications\\TicketNotification','App\\Models\\User',8,'{\"ticket_id\":7,\"ticket_number\":\"IT-2026-00007\",\"message\":\"Work has started on your ticket IT-2026-00007\",\"color\":\"warning\"}',NULL,'2026-12-22 22:20:57','2026-12-22 22:20:57'),('caa364be-8784-451c-b02b-1e8c22869440','App\\Notifications\\TicketNotification','App\\Models\\User',6,'{\"ticket_id\":5,\"ticket_number\":\"IT-2026-00005\",\"message\":\"Ticket IT-2026-00005 was assigned to you\",\"color\":\"info\"}',NULL,'2026-12-19 04:41:39','2026-12-19 04:41:39'),('cd8cde82-62f4-4aa1-bf4b-0da8290e8b2c','App\\Notifications\\TicketNotification','App\\Models\\User',4,'{\"ticket_id\":5,\"ticket_number\":\"IT-2026-00005\",\"message\":\"Your ticket IT-2026-00005 was assigned to ashim\",\"color\":\"info\"}',NULL,'2026-12-19 04:41:39','2026-12-19 04:41:39'),('d062ed26-9c5f-43b0-b65e-81d494020003','App\\Notifications\\TicketNotification','App\\Models\\User',1,'{\"ticket_id\":8,\"ticket_number\":\"IT-2026-00008\",\"message\":\"Ticket IT-2026-00008 was resolved and is waiting for your review\",\"color\":\"success\"}',NULL,'2026-12-22 23:19:07','2026-12-22 23:19:07'),('daa8b2e5-0d39-4c65-927c-026927d815cb','App\\Notifications\\TicketNotification','App\\Models\\User',1,'{\"ticket_id\":7,\"ticket_number\":\"IT-2026-00007\",\"message\":\"New ticket IT-2026-00007: printer issue\",\"color\":\"primary\"}',NULL,'2026-12-22 22:15:04','2026-12-22 22:15:04'),('f53d6501-cce9-498f-ae8d-b6d07316c19b','App\\Notifications\\TicketNotification','App\\Models\\User',8,'{\"ticket_id\":7,\"ticket_number\":\"IT-2026-00007\",\"message\":\"Ticket IT-2026-00007 was closed\",\"color\":\"secondary\"}',NULL,'2026-12-22 22:23:53','2026-12-22 22:23:53'),('f5d200ce-90cc-4743-a0a7-798554d6603d','App\\Notifications\\TicketNotification','App\\Models\\User',8,'{\"ticket_id\":8,\"ticket_number\":\"IT-2026-00008\",\"message\":\"Work has started on your ticket IT-2026-00008\",\"color\":\"warning\"}',NULL,'2026-12-22 23:18:46','2026-12-22 23:18:46');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `value` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'help_phone',NULL,'2026-12-19 11:54:33','2026-12-19 11:55:49'),(2,'help_email',NULL,'2026-12-19 11:54:33','2026-12-19 11:55:49'),(3,'help_hours',NULL,'2026-12-19 11:54:33','2026-12-19 11:55:49'),(4,'help_location',NULL,'2026-12-19 11:54:33','2026-12-19 11:55:49'),(5,'help_announcement',NULL,'2026-12-19 11:54:33','2026-12-19 11:55:49');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ticket_status_histories`
--

DROP TABLE IF EXISTS `ticket_status_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ticket_status_histories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` bigint(20) unsigned NOT NULL,
  `from_status` varchar(20) DEFAULT NULL,
  `to_status` varchar(20) NOT NULL,
  `changed_by` bigint(20) unsigned DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ticket_status_histories_changed_by_foreign` (`changed_by`),
  KEY `ticket_status_histories_ticket_id_created_at_index` (`ticket_id`,`created_at`),
  CONSTRAINT `ticket_status_histories_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ticket_status_histories_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ticket_status_histories`
--

LOCK TABLES `ticket_status_histories` WRITE;
/*!40000 ALTER TABLE `ticket_status_histories` DISABLE KEYS */;
INSERT INTO `ticket_status_histories` VALUES (1,1,NULL,'open',4,'Ticket created','2026-12-17 09:08:54','2026-12-17 09:08:54'),(2,2,NULL,'open',4,'Ticket created','2026-12-17 09:08:54','2026-12-17 09:08:54'),(3,2,'open','assigned',1,'Assigned to Ram Technician','2026-12-17 09:12:31','2026-12-17 09:12:31'),(4,1,'open','assigned',2,'Claimed by Ram Technician','2026-12-17 09:13:37','2026-12-17 09:13:37'),(5,1,'assigned','in_progress',2,'Work started','2026-12-17 10:32:53','2026-12-17 10:32:53'),(6,2,'assigned','in_progress',2,'Work started','2026-12-17 20:54:08','2026-12-17 20:54:08'),(7,2,'in_progress','resolved',2,'Marked as resolved','2026-12-17 20:54:29','2026-12-17 20:54:29'),(8,2,'resolved','closed',1,'Closed: work complete','2026-12-17 20:55:37','2026-12-17 20:55:37'),(9,3,NULL,'open',4,'Ticket created','2026-12-17 20:57:18','2026-12-17 20:57:18'),(10,1,'in_progress','assigned',1,'Reassigned from Ram Technician to ashim','2026-12-19 03:57:47','2026-12-19 03:57:47'),(11,4,NULL,'open',4,'Ticket created','2026-12-19 04:38:31','2026-12-19 04:38:31'),(12,5,NULL,'open',4,'Ticket created','2026-12-19 04:40:07','2026-12-19 04:40:07'),(13,5,'open','assigned',1,'Assigned to ashim','2026-12-19 04:41:39','2026-12-19 04:41:39'),(14,6,NULL,'open',4,'Ticket created','2026-12-19 05:17:43','2026-12-19 05:17:43'),(15,7,NULL,'open',8,'Ticket created by guest Ashim  Rai','2026-12-22 22:15:04','2026-12-22 22:15:04'),(16,7,'open','assigned',1,'Assigned to ashim','2026-12-22 22:20:33','2026-12-22 22:20:33'),(17,7,'assigned','in_progress',6,'Work started','2026-12-22 22:20:57','2026-12-22 22:20:57'),(18,7,'in_progress','resolved',6,'Marked as resolved','2026-12-22 22:22:18','2026-12-22 22:22:18'),(19,7,'resolved','closed',1,'Closed: your work had completed','2026-12-22 22:23:53','2026-12-22 22:23:53'),(20,8,NULL,'open',8,'Ticket created by guest Rex','2026-12-22 23:15:15','2026-12-22 23:15:15'),(21,8,'open','assigned',1,'Assigned to ashim','2026-12-22 23:17:53','2026-12-22 23:17:53'),(22,8,'assigned','in_progress',6,'Work started','2026-12-22 23:18:46','2026-12-22 23:18:46'),(23,8,'in_progress','resolved',6,'Marked as resolved','2026-12-22 23:19:07','2026-12-22 23:19:07'),(24,8,'resolved','closed',1,'Ticket closed','2026-12-22 23:19:35','2026-12-22 23:19:35');
/*!40000 ALTER TABLE `ticket_status_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tickets`
--

DROP TABLE IF EXISTS `tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tickets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_number` varchar(20) DEFAULT NULL,
  `requester_id` bigint(20) unsigned NOT NULL,
  `is_guest` tinyint(1) NOT NULL DEFAULT 0,
  `branch_id` bigint(20) unsigned DEFAULT NULL,
  `contact_phone` varchar(20) DEFAULT NULL,
  `category_id` bigint(20) unsigned NOT NULL,
  `assigned_to` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `priority` varchar(20) NOT NULL DEFAULT 'medium',
  `status` varchar(20) NOT NULL DEFAULT 'open',
  `started_at` timestamp NULL DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancellation_reason` text DEFAULT NULL,
  `resolution_notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `guest_name` varchar(100) DEFAULT NULL,
  `guest_email` varchar(150) DEFAULT NULL,
  `guest_ip` varchar(45) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tickets_ticket_number_unique` (`ticket_number`),
  KEY `tickets_requester_id_foreign` (`requester_id`),
  KEY `tickets_branch_id_foreign` (`branch_id`),
  KEY `tickets_category_id_foreign` (`category_id`),
  KEY `tickets_assigned_to_foreign` (`assigned_to`),
  KEY `tickets_status_index` (`status`),
  KEY `tickets_priority_index` (`priority`),
  KEY `tickets_guest_limit_index` (`is_guest`,`guest_ip`,`created_at`),
  CONSTRAINT `tickets_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tickets_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tickets_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  CONSTRAINT `tickets_requester_id_foreign` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tickets`
--

LOCK TABLES `tickets` WRITE;
/*!40000 ALTER TABLE `tickets` DISABLE KEYS */;
INSERT INTO `tickets` VALUES (1,'IT-2026-00001',4,0,1,NULL,3,6,'printer','hello it is good where are you','low','assigned','2026-12-17 10:32:53',NULL,NULL,NULL,NULL,NULL,'2026-12-17 06:11:11','2026-12-19 03:57:47',NULL,NULL,NULL),(2,'IT-2026-00002',4,0,1,NULL,3,2,'printer','hello it is good where are you','low','closed','2026-12-17 20:54:08','2026-12-17 20:54:29','2026-12-17 20:55:37',NULL,NULL,'printer problem solve','2026-12-17 06:11:13','2026-12-17 20:55:37',NULL,NULL,NULL),(3,'IT-2026-00003',4,0,1,NULL,3,NULL,'laptop isssue','laptop isnot working','medium','open',NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-17 20:57:18','2026-12-17 20:57:18',NULL,NULL,NULL),(4,'IT-2026-00004',4,0,1,NULL,3,NULL,'wifi error','wifi is very slow','high','open',NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-19 04:38:31','2026-12-19 04:38:31',NULL,NULL,NULL),(5,'IT-2026-00005',4,0,1,NULL,1,6,'cc tv camera is not working','finish  it quickly','critical','assigned',NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-19 04:40:06','2026-12-19 04:41:39',NULL,NULL,NULL),(6,'IT-2026-00006',4,0,3,'9814973773',6,NULL,'NOte counting machine is not working','i need quick response','medium','open',NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-19 05:17:43','2026-12-19 05:17:43',NULL,NULL,NULL),(7,'IT-2026-00007',8,1,2,'9814973773',5,6,'printer issue','please solve this problem quickloy','medium','closed','2026-12-22 22:20:57','2026-12-22 22:22:18','2026-12-22 22:23:53',NULL,NULL,'change ink','2026-12-22 22:15:04','2026-12-22 22:23:53','Ashim  Rai','ashimrai113@gmail.com','127.0.0.1'),(8,'IT-2026-00008',8,1,2,'9842633879',3,6,'wifi slow','please fix it quick','high','closed','2026-12-22 23:18:46','2026-12-22 23:19:07','2026-12-22 23:19:35',NULL,NULL,'Router change','2026-12-22 23:15:15','2026-12-22 23:19:35','Rex','herohim752@gmail.com','127.0.0.1');
/*!40000 ALTER TABLE `tickets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `branch_id` bigint(20) unsigned DEFAULT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'requester',
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_index` (`role`),
  KEY `users_branch_id_foreign` (`branch_id`),
  CONSTRAINT `users_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'System Admin','admin@example.com',NULL,1,'admin','active',0,NULL,'$2y$12$Wbx60Bk.Om39Puz9W5AQNOvHZ9IjB23QM8K4OBjQfCQaQjRSun70.','pvwGdFS2MCOUrXMnBkXHpBzFaVWiIKARyb4VY8zYKUOfsNyXkRMxoANBcTcU','2026-12-15 08:37:33','2026-12-17 04:38:03'),(2,'Ram Technician','tech@example.com',NULL,1,'technician','active',0,NULL,'$2y$12$IZhhlPDAnbiJDnzGmaT21.PGBNMmY5NjK7HMx4hoArl2F8GQLnPdi','ElS1OMTwQlMvdL6qIgcqNSE9sU6EGcQSM5pffhK95Pg0BZf4GZjWXEJFjNYT','2026-12-15 08:37:33','2026-12-17 04:38:03'),(3,'Sita Employee','employee@example.com',NULL,1,'requester','active',0,NULL,'$2y$12$QUpxtYBi2Qjm159l1TBocexQwj8vrW/CbQuA3lfJdKb4UZ9XE9432',NULL,'2026-12-15 08:37:34','2026-12-17 04:38:03'),(4,'ashim','ashimrai999@gmail.com',NULL,1,'requester','active',0,NULL,'$2y$12$q7C5L2YXpHDhqz7XX8u7X.HgSeP8WgQFsM1Wya8PvHc4fgFlA9Ede','eLQATizKhyTcZ87jVofjIm6HhqVwP3Eci9UZrydHILos0ShNN0SXUV9g4fgX','2026-12-15 08:54:47','2026-12-17 04:38:03'),(5,'ashim','ashimrai113@gmail.com',NULL,1,'requester','active',0,NULL,'$2y$12$0ozwa8Qukq3ofP4.u8fBZejvd2Bp0z3G98Ub1Ahl4mw8KXPO/tbcy',NULL,'2026-12-15 09:01:33','2026-12-17 04:38:03'),(6,'ashim','ashimrai828@gmail.com','9815002299',NULL,'technician','active',0,NULL,'$2y$12$WArcZbBzcjvgVfWs.mMcaeVCGlGh3lovjWfrFBQRi98gVDY4UlZbW',NULL,'2026-12-19 03:50:55','2026-12-19 04:52:00'),(7,'rex','ashimrai322@gmail.com','9815002299',3,'requester','active',1,NULL,'$2y$12$gkX3W1qejXklHYCwdzKLDOiu0xgwisGkj.bgBXXY5UnRTxopy8Dxe',NULL,'2026-12-19 03:55:24','2026-12-19 05:19:13'),(8,'Guest Requester','guest@it-support.local',NULL,NULL,'requester','active',0,NULL,'$2y$12$GVEY5TB4dNASFbW4POmPWeTdE.bCwtNWWgipOqLXKtWgExRLnwESS',NULL,'2026-12-22 22:15:04','2026-12-22 22:15:04');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `work_logs`
--

DROP TABLE IF EXISTS `work_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `work_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `description` text NOT NULL,
  `minutes_spent` smallint(5) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `work_logs_ticket_id_foreign` (`ticket_id`),
  KEY `work_logs_user_id_foreign` (`user_id`),
  CONSTRAINT `work_logs_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `work_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `work_logs`
--

LOCK TABLES `work_logs` WRITE;
/*!40000 ALTER TABLE `work_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `work_logs` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-26  8:25:17
