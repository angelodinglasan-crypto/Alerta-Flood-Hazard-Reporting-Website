/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `advisories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `advisories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `template_id` int unsigned DEFAULT NULL,
  `type` enum('advisory','evacuation_order','all_clear') COLLATE utf8mb4_unicode_ci NOT NULL,
  `incident_report_id` bigint unsigned DEFAULT NULL,
  `audience_role_id` tinyint unsigned DEFAULT NULL,
  `title_en` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body_en` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `title_fil` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body_fil` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('draft','pending_approval','approved','sent','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `created_by` bigint unsigned DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_adv_status` (`status`,`type`),
  KEY `idx_adv_sent_at` (`sent_at`),
  KEY `idx_adv_template` (`template_id`),
  KEY `idx_adv_incident` (`incident_report_id`),
  KEY `idx_adv_created_by` (`created_by`),
  KEY `idx_adv_approved_by` (`approved_by`),
  KEY `fk_adv_audience_role` (`audience_role_id`),
  CONSTRAINT `fk_adv_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_adv_audience_role` FOREIGN KEY (`audience_role_id`) REFERENCES `roles` (`id`),
  CONSTRAINT `fk_adv_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_adv_incident` FOREIGN KEY (`incident_report_id`) REFERENCES `incident_reports` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_adv_template` FOREIGN KEY (`template_id`) REFERENCES `advisory_templates` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_adv_approved` CHECK (((`status` not in (_utf8mb4'approved',_utf8mb4'sent')) or (`approved_at` is not null))),
  CONSTRAINT `chk_adv_sent` CHECK (((`status` <> _utf8mb4'sent') or (`sent_at` is not null)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `advisory_target_areas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `advisory_target_areas` (
  `advisory_id` bigint unsigned NOT NULL,
  `purok_id` smallint unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`advisory_id`,`purok_id`),
  KEY `idx_ata_purok` (`purok_id`),
  CONSTRAINT `fk_ata_advisory` FOREIGN KEY (`advisory_id`) REFERENCES `advisories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ata_purok` FOREIGN KEY (`purok_id`) REFERENCES `puroks` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `advisory_target_teams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `advisory_target_teams` (
  `advisory_id` bigint unsigned NOT NULL,
  `team_id` int unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`advisory_id`,`team_id`),
  KEY `idx_advisory_target_teams_team` (`team_id`),
  CONSTRAINT `fk_advisory_target_teams_advisory` FOREIGN KEY (`advisory_id`) REFERENCES `advisories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_advisory_target_teams_team` FOREIGN KEY (`team_id`) REFERENCES `responder_teams` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `advisory_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `advisory_templates` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('advisory','evacuation_order','all_clear') COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_advisory_templates_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `actor_id` bigint unsigned DEFAULT NULL COMMENT 'NULL = system or guest',
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` bigint unsigned DEFAULT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_al_entity` (`entity_type`,`entity_id`),
  KEY `idx_al_actor` (`actor_id`,`created_at`),
  KEY `idx_al_created` (`created_at`),
  CONSTRAINT `fk_al_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dispatch_evidence`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dispatch_evidence` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `dispatch_id` bigint unsigned NOT NULL,
  `uploaded_by` bigint unsigned DEFAULT NULL,
  `file_path` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_size_bytes` int unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dispatch_evidence_dispatch_id_unique` (`dispatch_id`),
  KEY `dispatch_evidence_uploaded_by_foreign` (`uploaded_by`),
  CONSTRAINT `dispatch_evidence_dispatch_id_foreign` FOREIGN KEY (`dispatch_id`) REFERENCES `dispatches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `dispatch_evidence_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dispatches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dispatches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `report_id` bigint unsigned NOT NULL,
  `team_id` int unsigned NOT NULL,
  `assigned_by` bigint unsigned DEFAULT NULL,
  `assigned_at` datetime NOT NULL,
  `dispatched_at` datetime DEFAULT NULL,
  `arrived_at` datetime DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `notes` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_disp_report` (`report_id`),
  KEY `idx_disp_team` (`team_id`,`assigned_at`),
  KEY `idx_disp_assigned_by` (`assigned_by`),
  CONSTRAINT `fk_disp_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_disp_report` FOREIGN KEY (`report_id`) REFERENCES `incident_reports` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_disp_team` FOREIGN KEY (`team_id`) REFERENCES `responder_teams` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_disp_arrived` CHECK (((`arrived_at` is null) or ((`dispatched_at` is not null) and (`arrived_at` >= `dispatched_at`)))),
  CONSTRAINT `chk_disp_dispatched` CHECK (((`dispatched_at` is null) or (`dispatched_at` >= `assigned_at`))),
  CONSTRAINT `chk_disp_resolved` CHECK (((`resolved_at` is null) or ((`arrived_at` is not null) and (`resolved_at` >= `arrived_at`))))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `duplicate_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `duplicate_groups` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `primary_report_id` bigint unsigned DEFAULT NULL COMMENT 'FK added later via ALTER TABLE',
  `radius_m` smallint unsigned NOT NULL DEFAULT '100',
  `time_window_min` smallint unsigned NOT NULL DEFAULT '60',
  `created_by_type` enum('system','user') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'system',
  `created_by_user` bigint unsigned DEFAULT NULL,
  `confirmed_by` bigint unsigned DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_dg_primary` (`primary_report_id`),
  KEY `idx_dg_created_by` (`created_by_user`),
  KEY `idx_dg_confirmed_by` (`confirmed_by`),
  CONSTRAINT `fk_dg_confirmed_by` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_dg_created_by` FOREIGN KEY (`created_by_user`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_dg_primary_report` FOREIGN KEY (`primary_report_id`) REFERENCES `incident_reports` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_dg_radius` CHECK ((`radius_m` > 0)),
  CONSTRAINT `chk_dg_window` CHECK ((`time_window_min` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `evacuation_sites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `evacuation_sites` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` enum('school','gymnasium','barangay_hall','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'school',
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `location` point NOT NULL /*!80003 SRID 4326 */ COMMENT 'ST_SRID(POINT(longitude, latitude), 4326)',
  `capacity` smallint unsigned NOT NULL,
  `current_occupancy` smallint unsigned NOT NULL DEFAULT '0',
  `status` enum('open','full','closed','standby') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'standby',
  `contact_person` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_number` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `purok_id` smallint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  SPATIAL KEY `spx_es_location` (`location`),
  KEY `idx_es_status` (`status`,`deleted_at`),
  KEY `idx_es_purok` (`purok_id`),
  CONSTRAINT `fk_es_purok` FOREIGN KEY (`purok_id`) REFERENCES `puroks` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_es_capacity` CHECK ((`capacity` > 0)),
  CONSTRAINT `chk_es_lat` CHECK ((`latitude` between -(90) and 90)),
  CONSTRAINT `chk_es_lng` CHECK ((`longitude` between -(180) and 180)),
  CONSTRAINT `chk_es_occupancy` CHECK ((`current_occupancy` <= `capacity`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hazard_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hazard_types` (
  `id` smallint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_en` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_fil` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'icon class or file name used by the map',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hazard_types_code` (`code`),
  CONSTRAINT `chk_hazard_types_active` CHECK ((`is_active` in (0,1)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `incident_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `incident_reports` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `hazard_type_id` smallint unsigned NOT NULL,
  `severity_id` tinyint unsigned NOT NULL,
  `current_status_id` tinyint unsigned NOT NULL,
  `source` enum('web','phone','sms','social_media','paper_log') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'web',
  `reporter_id` bigint unsigned DEFAULT NULL COMMENT 'NULL for guests / anonymous reports',
  `reporter_identity` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'guest',
  `reporter_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reporter_phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `barangay_resident_id` bigint unsigned DEFAULT NULL,
  `encoded_by` bigint unsigned DEFAULT NULL COMMENT 'official who encoded a non-web report; NULL for web',
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `location` point NOT NULL /*!80003 SRID 4326 */ COMMENT 'ST_SRID(POINT(longitude, latitude), 4326)',
  `location_method` enum('gps','manual_pin') COLLATE utf8mb4_unicode_ci NOT NULL,
  `purok_id` smallint unsigned DEFAULT NULL,
  `landmark` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `street_id` int unsigned DEFAULT NULL,
  `reported_at` datetime NOT NULL,
  `credibility_score` decimal(5,2) NOT NULL DEFAULT '50.00',
  `publish_state` enum('pending_review','published','hidden') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending_review',
  `duplicate_group_id` bigint unsigned DEFAULT NULL,
  `is_primary_report` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  SPATIAL KEY `spx_ir_location` (`location`),
  KEY `idx_ir_map` (`current_status_id`,`publish_state`,`deleted_at`,`reported_at`),
  KEY `idx_ir_dup` (`hazard_type_id`,`reported_at`,`latitude`,`longitude`),
  KEY `idx_ir_severity` (`severity_id`),
  KEY `idx_ir_street` (`street_id`),
  KEY `idx_ir_purok` (`purok_id`,`reported_at`),
  KEY `idx_ir_reported_at` (`reported_at`),
  KEY `idx_ir_analytics` (`reported_at`,`purok_id`),
  KEY `idx_ir_reporter` (`reporter_id`),
  KEY `idx_ir_barangay_resident` (`barangay_resident_id`),
  KEY `idx_ir_encoded_by` (`encoded_by`),
  KEY `idx_ir_dup_group` (`duplicate_group_id`),
  CONSTRAINT `fk_ir_dup_group` FOREIGN KEY (`duplicate_group_id`) REFERENCES `duplicate_groups` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ir_encoded_by` FOREIGN KEY (`encoded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ir_hazard` FOREIGN KEY (`hazard_type_id`) REFERENCES `hazard_types` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_ir_purok` FOREIGN KEY (`purok_id`) REFERENCES `puroks` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_ir_reporter` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ir_severity` FOREIGN KEY (`severity_id`) REFERENCES `severity_levels` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_ir_status` FOREIGN KEY (`current_status_id`) REFERENCES `report_statuses` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_ir_street` FOREIGN KEY (`street_id`) REFERENCES `streets` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_ir_cred` CHECK ((`credibility_score` between 0 and 100)),
  CONSTRAINT `chk_ir_lat` CHECK ((`latitude` between -(90) and 90)),
  CONSTRAINT `chk_ir_lng` CHECK ((`longitude` between -(180) and 180)),
  CONSTRAINT `chk_ir_primary` CHECK ((`is_primary_report` in (0,1)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `before_incident_insert` BEFORE INSERT ON `incident_reports` FOR EACH ROW BEGIN
    IF NEW.location IS NULL THEN
        SET NEW.location = ST_SRID(POINT(NEW.longitude, NEW.latitude), 4326);
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `puroks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `puroks` (
  `id` smallint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_puroks_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `report_photos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `report_photos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `report_id` bigint unsigned NOT NULL,
  `file_path` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_size_bytes` int unsigned NOT NULL,
  `sort_order` smallint unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_rp_report` (`report_id`,`sort_order`),
  CONSTRAINT `fk_rp_report` FOREIGN KEY (`report_id`) REFERENCES `incident_reports` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_rp_mime` CHECK ((`mime_type` in (_utf8mb4'image/jpeg',_utf8mb4'image/png',_utf8mb4'image/webp'))),
  CONSTRAINT `chk_rp_size` CHECK ((`file_size_bytes` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `report_statuses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `report_statuses` (
  `id` tinyint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_en` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_fil` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` tinyint unsigned NOT NULL DEFAULT '0',
  `is_terminal` tinyint(1) NOT NULL DEFAULT '0' COMMENT '1 = workflow ends here',
  `is_public` tinyint(1) NOT NULL DEFAULT '0' COMMENT '1 = may appear on the public map',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_report_statuses_code` (`code`),
  UNIQUE KEY `uq_report_statuses_sort` (`sort_order`),
  CONSTRAINT `chk_status_public` CHECK ((`is_public` in (0,1))),
  CONSTRAINT `chk_status_terminal` CHECK ((`is_terminal` in (0,1)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `responder_team_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `responder_team_members` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `team_id` int unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `full_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position_title` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_number` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_team_leader` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rtm_team_user` (`team_id`,`user_id`),
  KEY `idx_rtm_user` (`user_id`),
  CONSTRAINT `fk_rtm_team` FOREIGN KEY (`team_id`) REFERENCES `responder_teams` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_rtm_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_rtm_leader` CHECK ((`is_team_leader` in (0,1)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `responder_teams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `responder_teams` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact_number` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_responder_teams_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` tinyint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `severity_levels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `severity_levels` (
  `id` tinyint unsigned NOT NULL AUTO_INCREMENT,
  `severity_rank` tinyint unsigned NOT NULL COMMENT '1 = lowest severity',
  `name_en` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_fil` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `map_color` char(7) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'hex color such as #FF0000',
  `heatmap_weight` decimal(4,2) NOT NULL DEFAULT '1.00',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_severity_rank` (`severity_rank`),
  CONSTRAINT `chk_severity_color` CHECK (regexp_like(`map_color`,_utf8mb4'^#[0-9A-Fa-f]{6}$')),
  CONSTRAINT `chk_severity_rank` CHECK ((`severity_rank` > 0)),
  CONSTRAINT `chk_severity_weight` CHECK ((`heatmap_weight` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `streets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `streets` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `purok_id` smallint unsigned NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_streets_purok_name` (`purok_id`,`name`),
  CONSTRAINT `fk_streets_purok` FOREIGN KEY (`purok_id`) REFERENCES `puroks` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `role_id` tinyint unsigned NOT NULL,
  `superadmin_role_slot` tinyint unsigned GENERATED ALWAYS AS ((case when (`role_id` = 4) then 1 else NULL end)) VIRTUAL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'bcrypt/argon2 hash only, never plain text',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `preferred_language` enum('en','fil') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en',
  `sms_opt_in` tinyint(1) NOT NULL DEFAULT '0',
  `email_opt_in` tinyint(1) NOT NULL DEFAULT '0',
  `is_verified` tinyint(1) NOT NULL DEFAULT '0',
  `trust_score` decimal(5,2) NOT NULL DEFAULT '50.00' COMMENT '0-100, higher = more reliable reporter',
  `status` enum('active','suspended','pending') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `age` int DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `admin_note` text COLLATE utf8mb4_unicode_ci,
  `national_id_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `barangay` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `application_status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rejection_reason` text COLLATE utf8mb4_unicode_ci,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_phone` (`phone`),
  UNIQUE KEY `users_superadmin_role_slot_unique` (`superadmin_role_slot`),
  KEY `idx_users_role` (`role_id`),
  KEY `idx_users_status` (`status`,`deleted_at`),
  KEY `users_application_status_index` (`application_status`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `users_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_users_contact` CHECK (((`email` is not null) or (`phone` is not null))),
  CONSTRAINT `chk_users_email` CHECK ((`email_opt_in` in (0,1))),
  CONSTRAINT `chk_users_sms` CHECK ((`sms_opt_in` in (0,1))),
  CONSTRAINT `chk_users_trust` CHECK ((`trust_score` between 0 and 100)),
  CONSTRAINT `chk_users_verif` CHECK ((`is_verified` in (0,1)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `barangay_residents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `barangay_residents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `normalized_name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sitio` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_number` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `normalized_contact` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `imported_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `barangay_residents_name_contact_unique` (`normalized_name`,`normalized_contact`),
  KEY `barangay_residents_imported_by_foreign` (`imported_by`),
  CONSTRAINT `barangay_residents_imported_by_foreign` FOREIGN KEY (`imported_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
ALTER TABLE `incident_reports`
  ADD CONSTRAINT `incident_reports_barangay_resident_id_foreign`
    FOREIGN KEY (`barangay_resident_id`) REFERENCES `barangay_residents` (`id`) ON DELETE SET NULL;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (1,'2026_12_04_111205_add_landmark_and_optional_purok_to_incident_reports',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (2,'2026_12_04_213824_add_email_verified_at_to_users_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (3,'2026_12_04_223842_archive_rejected_users_for_email_reuse',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (4,'2026_12_05_012622_add_audience_role_id_to_advisories_table',4);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (5,'2026_12_05_015833_release_contacts_from_soft_deleted_users',5);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (6,'2026_12_05_025444_create_advisory_target_teams_table',6);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (7,'2026_12_05_030335_create_dispatch_evidence_table',7);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (8,'2026_12_05_033608_add_admin_note_to_users_table',8);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (9,'2026_12_05_035905_add_national_id_path_to_users_table',9);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (10,'2026_12_10_215338_add_citizen_addresses_application_status_and_residents',10);
