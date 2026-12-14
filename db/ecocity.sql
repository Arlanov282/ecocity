-- EcoCity: дамп базы данных (структура и демонстрационные данные Приложения А)
-- Создан командой: mysqldump --single-transaction --routines --databases ecocity
-- Содержит внешние ключи, уникальные и CHECK-ограничения, индексы и генерируемые столбцы.
-- Даты демонстрационных данных относятся к моменту создания дампа; для свежих данных используйте php artisan migrate:fresh --seed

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

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `ecocity` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `ecocity`;
DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(60) NOT NULL,
  `object_type` varchar(40) DEFAULT NULL,
  `object_id` bigint(20) unsigned DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `audit_logs_object_type_object_id_index` (`object_type`,`object_id`),
  KEY `audit_logs_action_index` (`action`),
  KEY `audit_logs_object_type_index` (`object_type`),
  KEY `audit_logs_created_at_index` (`created_at`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `directions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `directions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(50) NOT NULL,
  `description` varchar(500) NOT NULL,
  `icon` varchar(50) NOT NULL,
  `placeholder` varchar(100) NOT NULL,
  `sort` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `directions_name_unique` (`name`),
  UNIQUE KEY `directions_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `directions` WRITE;
/*!40000 ALTER TABLE `directions` DISABLE KEYS */;
INSERT INTO `directions` VALUES
(1,'Уборка парков и скверов','parks','Очищаем зелёные зоны от мусора, листвы и сухих веток.','tree','parks.jpg',1),
(2,'Очистка берегов водоёмов','water','Собираем пластик и бытовые отходы на берегах рек и озёр.','water','water.jpg',2),
(3,'Уборка городских улиц','streets','Приводим в порядок дворы, улицы и общественные пространства.','broom','streets.jpg',3),
(4,'Озеленение территорий','greening','Высаживаем деревья, кустарники и цветы и ухаживаем за посадками.','sprout','greening.jpg',4);
/*!40000 ALTER TABLE `directions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `event_status_changes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_status_changes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint(20) unsigned NOT NULL,
  `from_status` enum('draft','open','closed','completed','cancelled') DEFAULT NULL,
  `to_status` enum('draft','open','closed','completed','cancelled') NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `comment` varchar(1000) DEFAULT NULL,
  `created_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  KEY `event_status_changes_event_id_foreign` (`event_id`),
  KEY `event_status_changes_user_id_foreign` (`user_id`),
  KEY `event_status_changes_created_at_index` (`created_at`),
  CONSTRAINT `event_status_changes_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `event_status_changes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `event_status_changes` WRITE;
/*!40000 ALTER TABLE `event_status_changes` DISABLE KEYS */;
INSERT INTO `event_status_changes` VALUES
(1,1,NULL,'draft',1,'Создание','2026-12-07 19:10:23'),
(2,1,'draft','open',1,NULL,'2026-12-09 18:10:23'),
(3,2,NULL,'draft',1,'Создание','2026-12-07 19:10:23'),
(4,2,'draft','open',1,NULL,'2026-12-09 18:10:23'),
(5,3,NULL,'draft',1,'Создание','2026-12-09 19:10:23'),
(6,3,'draft','open',1,NULL,'2026-12-11 18:10:23'),
(7,4,NULL,'draft',1,'Создание','2026-12-02 19:10:23'),
(8,4,'draft','open',1,NULL,'2026-12-04 18:10:23'),
(9,4,'open','closed',1,NULL,'2026-12-13 19:15:23'),
(10,5,NULL,'draft',1,'Создание','2026-11-07 19:10:23'),
(11,5,'draft','open',1,NULL,'2026-11-09 18:10:23'),
(12,5,'open','closed',1,NULL,'2026-11-22 19:15:23'),
(13,5,'closed','completed',1,NULL,'2026-11-25 09:00:00'),
(14,6,NULL,'draft',1,'Создание','2026-12-02 19:10:23'),
(15,6,'draft','open',1,NULL,'2026-12-04 18:10:23'),
(16,6,'open','cancelled',1,'Неблагоприятный прогноз погоды: штормовое предупреждение','2026-12-13 19:10:23'),
(17,7,NULL,'draft',1,'Создание','2026-12-12 19:10:23'),
(18,8,NULL,'draft',1,'Создание','2026-12-12 19:10:23'),
(19,8,'draft','open',1,NULL,'2026-12-13 19:10:23');
/*!40000 ALTER TABLE `event_status_changes` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(150) NOT NULL,
  `direction_id` bigint(20) unsigned NOT NULL,
  `description` text NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `address` varchar(255) NOT NULL,
  `capacity` smallint(5) unsigned NOT NULL,
  `registration_starts_at` datetime NOT NULL,
  `registration_ends_at` datetime NOT NULL,
  `status` enum('draft','open','closed','completed','cancelled') NOT NULL DEFAULT 'draft',
  `cancel_reason` varchar(1000) DEFAULT NULL,
  `image` varchar(64) DEFAULT NULL,
  `version` int(10) unsigned NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `events_direction_id_foreign` (`direction_id`),
  KEY `events_created_by_foreign` (`created_by`),
  KEY `events_title_index` (`title`),
  KEY `events_status_starts_at_index` (`status`,`starts_at`),
  KEY `events_starts_at_index` (`starts_at`),
  KEY `events_registration_ends_at_index` (`registration_ends_at`),
  KEY `events_status_index` (`status`),
  CONSTRAINT `events_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `events_direction_id_foreign` FOREIGN KEY (`direction_id`) REFERENCES `directions` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_events_capacity` CHECK (`capacity` > 0),
  CONSTRAINT `chk_events_period` CHECK (`ends_at` > `starts_at`),
  CONSTRAINT `chk_events_registration` CHECK (`registration_ends_at` >= `registration_starts_at`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
INSERT INTO `events` VALUES
(1,'Субботник в Центральном парке',1,'Весенний субботник на аллеях и газонах Центрального парка. Соберём мусор, прошлогоднюю листву и сухие ветки, приведём в порядок зоны отдыха.\nПерчатки, мешки и инвентарь выдаются на месте, перед началом — инструктаж по технике безопасности.','2026-12-22 05:00:00','2026-12-22 09:00:00','Центральный парк, ул. Кенесары, Астана',20,'2026-12-09 19:10:23','2026-12-19 19:10:23','open',NULL,'em3bgwdurpvho8vpzatrp5gn2wjxvu9t',1,1,'2026-12-07 19:10:23','2026-12-07 19:10:23'),
(2,'Очистка берега реки Есиль',2,'Очищаем береговую линию от пластика и бытовых отходов, которые попадают в воду. Собранный пластик будет отправлен на переработку.\nВозьмите удобную обувь и головной убор.','2026-12-22 08:00:00','2026-12-22 12:00:00','Набережная реки Есиль, Астана',15,'2026-12-09 19:10:23','2026-12-20 19:10:23','open',NULL,'xqgqznzh5mf73ljwzrrnnkwzba9tzelx',1,1,'2026-12-07 19:10:23','2026-12-07 19:10:23'),
(3,'Чистые улицы Старого города',3,'Уборка тротуаров, газонов и остановок общественного транспорта в исторической части города. Работаем небольшими группами, вывоз мусора организует EcoCity.','2026-12-27 04:00:00','2026-12-27 07:00:00','ул. Абая, Старый город, Астана',10,'2026-12-11 19:10:23','2026-12-24 19:10:23','open',NULL,'tvxj3rrfydmzbpxow4xibtvdoctpri2y',1,1,'2026-12-09 19:10:23','2026-12-09 19:10:23'),
(4,'Высадка деревьев в сквере Победы',4,'Высаживаем молодые деревья и кустарники, разбиваем клумбы. EcoCity обеспечивает инвентарь и саженцы, участники получают сертификаты волонтёров.','2026-12-17 05:00:00','2026-12-17 10:00:00','Сквер Победы, Астана',30,'2026-12-04 19:10:23','2026-12-13 19:10:23','closed',NULL,'gzriyb2szdbx8bnijp4o9aygppjcuyxn',1,1,'2026-12-02 19:10:23','2026-12-02 19:10:23'),
(5,'Весенняя уборка набережной',2,'Большая весенняя уборка набережной после зимы: собираем пластик, стекло и бытовой мусор вдоль прогулочной зоны и у воды.','2026-11-25 05:00:00','2026-11-25 08:00:00','Набережная Есиля у моста Атырау, Астана',25,'2026-11-09 19:10:23','2026-11-22 19:10:23','completed',NULL,NULL,1,1,'2026-11-07 19:10:23','2026-11-07 19:10:23'),
(6,'Эко-марафон',3,'Эко-марафон по главным улицам города: команды соревнуются, кто соберёт больше мусора и правильно его отсортирует.','2026-12-30 03:00:00','2026-12-30 07:00:00','Проспект Мангилик Ел, Астана',50,'2026-12-04 19:10:23','2026-12-24 19:10:23','cancelled','Неблагоприятный прогноз погоды: штормовое предупреждение',NULL,1,1,'2026-12-02 19:10:23','2026-12-02 19:10:23'),
(7,'Озеленение школьного двора',4,'Вместе с учениками и родителями высаживаем кустарники и цветы во дворе школы, оборудуем клумбы и учимся ухаживать за растениями.','2027-01-14 05:00:00','2027-01-14 08:00:00','Школа-лицей №15, Астана',20,'2026-12-19 19:10:23','2027-01-08 19:10:23','draft',NULL,NULL,1,1,'2026-12-12 19:10:23','2026-12-12 19:10:23'),
(8,'Уборка лесопарка',1,'Уборка прогулочных троп и полян лесопарка. Собираем мусор, расчищаем тропинки от сухостоя и сортируем отходы на месте.','2027-01-09 05:00:00','2027-01-09 09:00:00','Лесопарк «Жеруйык», Астана',40,'2026-12-16 19:10:23','2027-01-03 19:10:23','open',NULL,'mtq3dqybuwh0iiwbmsnd4sa3owxpf0xf',1,1,'2026-12-12 19:10:23','2026-12-12 19:10:23');
/*!40000 ALTER TABLE `events` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `invites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `invites` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint(20) unsigned NOT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` timestamp NOT NULL,
  `max_uses` smallint(5) unsigned NOT NULL,
  `uses` smallint(5) unsigned NOT NULL DEFAULT 0,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invites_token_hash_unique` (`token_hash`),
  KEY `invites_team_id_foreign` (`team_id`),
  KEY `invites_created_by_foreign` (`created_by`),
  KEY `invites_expires_at_index` (`expires_at`),
  CONSTRAINT `invites_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `invites_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_invite_uses` CHECK (`max_uses` > 0 and `uses` <= `max_uses`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `invites` WRITE;
/*!40000 ALTER TABLE `invites` DISABLE KEYS */;
INSERT INTO `invites` VALUES
(1,2,8,'cbd8f1b417015a1fc501b5f27bf3ec16a9d7bf1339ee6a2d7010785cbfd72049','2026-12-17 19:10:23',5,0,NULL,'2026-12-14 19:10:23','2026-12-14 19:10:23'),
(2,2,8,'81c799a9f61191b9b7fd95abc388644848070f5c6e54e6716675239ea526ae04','2026-12-14 18:10:23',5,0,NULL,'2026-12-11 18:10:23','2026-12-11 18:10:23');
/*!40000 ALTER TABLE `invites` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `join_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `join_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `status` enum('pending','approved','rejected','withdrawn','annulled') NOT NULL DEFAULT 'pending',
  `comment` varchar(1000) DEFAULT NULL,
  `decided_by` bigint(20) unsigned DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `pending_key` varchar(41) GENERATED ALWAYS AS (if(`status` = 'pending',concat(`team_id`,'-',`user_id`),NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `join_requests_one_pending` (`pending_key`),
  KEY `join_requests_decided_by_foreign` (`decided_by`),
  KEY `join_requests_team_id_status_index` (`team_id`,`status`),
  KEY `join_requests_user_id_status_index` (`user_id`,`status`),
  CONSTRAINT `join_requests_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `join_requests_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`),
  CONSTRAINT `join_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `join_requests` WRITE;
/*!40000 ALTER TABLE `join_requests` DISABLE KEYS */;
INSERT INTO `join_requests` VALUES
(1,4,29,'pending',NULL,NULL,NULL,'2026-12-11 19:10:23','2026-12-11 19:10:23','4-29'),
(2,1,30,'pending',NULL,NULL,NULL,'2026-12-12 19:10:23','2026-12-12 19:10:23','1-30'),
(3,3,30,'pending',NULL,NULL,NULL,'2026-12-13 19:10:23','2026-12-13 19:10:23','3-30'),
(4,2,31,'rejected','Команда сейчас укомплектована.',8,'2026-12-14 17:10:23','2026-12-13 19:10:23','2026-12-14 17:10:23',NULL);
/*!40000 ALTER TABLE `join_requests` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES
(1,'0001_01_01_000000_create_users_table',1),
(2,'0001_01_01_000001_create_cache_table',1),
(3,'0001_01_01_000002_create_jobs_table',1),
(4,'2026_12_01_000010_create_directions_table',1),
(5,'2026_12_01_000020_create_teams_tables',1),
(6,'2026_12_01_000030_create_events_tables',1),
(7,'2026_12_01_000040_create_volunteer_applications_table',1),
(8,'2026_12_01_000050_create_notifications_table',1),
(9,'2026_12_01_000060_create_audit_logs_table',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`),
  KEY `notifications_notifiable_type_notifiable_id_read_at_index` (`notifiable_type`,`notifiable_id`,`read_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES
('72135646-8689-48fe-aef6-e70f9e53fc29','App\\Notifications\\EcoNotification','App\\Models\\User',3,'{\"kind\":\"registration_confirmed\",\"message\":\"Регистрация команды «Зелёный патруль» на мероприятие «Субботник в Центральном парке» подтверждена.\",\"url\":null}','2026-12-11 19:10:23','2026-12-10 19:10:23','2026-12-10 19:10:23'),
('e1cbaf7b-1faa-4b54-b411-c227e86bbb1d','App\\Notifications\\EcoNotification','App\\Models\\User',3,'{\"kind\":\"event_status\",\"message\":\"Статус мероприятия «Весенняя уборка набережной» изменён: Завершено.\",\"url\":null}',NULL,'2026-12-12 19:10:23','2026-12-12 19:10:23'),
('ea9338ad-089d-406c-8233-7f236cb888c7','App\\Notifications\\EcoNotification','App\\Models\\User',3,'{\"kind\":\"join_request_new\",\"message\":\"Новая заявка на вступление в команду «Зелёный патруль» от пользователя Ильяс Нурпеисов.\",\"url\":null}',NULL,'2026-12-11 19:10:23','2026-12-11 19:10:23');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `registration_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `registration_members` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `registration_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `attended` tinyint(1) DEFAULT NULL,
  `attendance_marked_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `registration_members_registration_id_user_id_unique` (`registration_id`,`user_id`),
  KEY `registration_members_user_id_attended_index` (`user_id`,`attended`),
  CONSTRAINT `registration_members_registration_id_foreign` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `registration_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `registration_members` WRITE;
/*!40000 ALTER TABLE `registration_members` DISABLE KEYS */;
INSERT INTO `registration_members` VALUES
(1,1,3,NULL,NULL),
(2,1,4,NULL,NULL),
(3,1,5,NULL,NULL),
(4,1,6,NULL,NULL),
(5,1,7,NULL,NULL),
(6,2,8,NULL,NULL),
(7,2,9,NULL,NULL),
(8,2,10,NULL,NULL),
(9,2,11,NULL,NULL),
(10,2,12,NULL,NULL),
(11,2,13,NULL,NULL),
(12,2,14,NULL,NULL),
(13,3,15,NULL,NULL),
(14,3,16,NULL,NULL),
(15,3,17,NULL,NULL),
(16,3,18,NULL,NULL),
(17,3,19,NULL,NULL),
(18,3,20,NULL,NULL),
(19,3,21,NULL,NULL),
(20,3,22,NULL,NULL),
(21,4,15,NULL,NULL),
(22,4,16,NULL,NULL),
(23,4,17,NULL,NULL),
(24,4,18,NULL,NULL),
(25,4,19,NULL,NULL),
(26,4,20,NULL,NULL),
(27,4,21,NULL,NULL),
(28,4,22,NULL,NULL),
(29,6,23,NULL,NULL),
(30,6,24,NULL,NULL),
(31,6,25,NULL,NULL),
(32,7,26,NULL,NULL),
(33,7,27,NULL,NULL),
(34,8,3,1,'2026-11-25 10:00:00'),
(35,8,4,1,'2026-11-25 10:00:00'),
(36,8,5,1,'2026-11-25 10:00:00'),
(37,8,6,1,'2026-11-25 10:00:00'),
(38,9,15,1,'2026-11-25 10:00:00'),
(39,9,16,1,'2026-11-25 10:00:00'),
(40,9,17,1,'2026-11-25 10:00:00'),
(41,9,18,1,'2026-11-25 10:00:00'),
(42,9,19,1,'2026-11-25 10:00:00'),
(43,9,20,1,'2026-11-25 10:00:00'),
(44,9,21,0,'2026-11-25 10:00:00'),
(45,9,22,0,'2026-11-25 10:00:00'),
(46,10,8,NULL,NULL),
(47,10,9,NULL,NULL),
(48,10,10,NULL,NULL),
(49,10,11,NULL,NULL),
(50,10,12,NULL,NULL),
(51,10,13,NULL,NULL),
(52,10,14,NULL,NULL);
/*!40000 ALTER TABLE `registration_members` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `registrations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint(20) unsigned NOT NULL,
  `team_id` bigint(20) unsigned NOT NULL,
  `status` enum('confirmed','waitlist','cancelled_team','excluded_admin','cancelled_event','waitlist_expired') NOT NULL,
  `team_size` smallint(5) unsigned NOT NULL,
  `waitlisted_at` timestamp NULL DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancel_reason` varchar(1000) DEFAULT NULL,
  `cancelled_by` bigint(20) unsigned DEFAULT NULL,
  `snapshot_locked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `active_key` varchar(41) GENERATED ALWAYS AS (if(`status` in ('confirmed','waitlist'),concat(`event_id`,'-',`team_id`),NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `registrations_one_active` (`active_key`),
  KEY `registrations_cancelled_by_foreign` (`cancelled_by`),
  KEY `registrations_event_id_status_waitlisted_at_index` (`event_id`,`status`,`waitlisted_at`),
  KEY `registrations_team_id_status_index` (`team_id`,`status`),
  CONSTRAINT `registrations_cancelled_by_foreign` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `registrations_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`),
  CONSTRAINT `registrations_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`),
  CONSTRAINT `chk_registrations_size` CHECK (`team_size` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `registrations` WRITE;
/*!40000 ALTER TABLE `registrations` DISABLE KEYS */;
INSERT INTO `registrations` VALUES
(1,1,1,'confirmed',5,NULL,'2026-12-10 19:10:23',NULL,NULL,NULL,NULL,'2026-12-10 19:10:23','2026-12-10 19:10:23','1-1'),
(2,1,2,'confirmed',7,NULL,'2026-12-11 19:10:23',NULL,NULL,NULL,NULL,'2026-12-11 19:10:23','2026-12-11 19:10:23','1-2'),
(3,2,3,'confirmed',8,NULL,'2026-12-10 19:10:23',NULL,NULL,NULL,NULL,'2026-12-10 19:10:23','2026-12-10 19:10:23','2-3'),
(4,3,3,'confirmed',8,NULL,'2026-12-12 19:10:23',NULL,NULL,NULL,NULL,'2026-12-12 19:10:23','2026-12-12 19:10:23','3-3'),
(5,3,1,'waitlist',5,'2026-12-13 19:10:23',NULL,NULL,NULL,NULL,NULL,'2026-12-13 19:10:23','2026-12-13 19:10:23','3-1'),
(6,4,4,'confirmed',3,NULL,'2026-12-06 19:10:23',NULL,NULL,NULL,'2026-12-13 19:10:23','2026-12-06 19:10:23','2026-12-06 19:10:23','4-4'),
(7,4,5,'confirmed',2,NULL,'2026-12-07 19:10:23',NULL,NULL,NULL,'2026-12-13 19:10:23','2026-12-07 19:10:23','2026-12-07 19:10:23','4-5'),
(8,5,1,'confirmed',4,NULL,'2026-11-14 19:10:23',NULL,NULL,NULL,'2026-11-22 19:10:23','2026-11-14 19:10:23','2026-11-14 19:10:23','5-1'),
(9,5,3,'confirmed',8,NULL,'2026-11-15 19:10:23',NULL,NULL,NULL,'2026-11-22 19:10:23','2026-11-15 19:10:23','2026-11-15 19:10:23','5-3'),
(10,6,2,'cancelled_event',7,NULL,'2026-12-08 19:10:23','2026-12-13 19:10:23','Неблагоприятный прогноз погоды: штормовое предупреждение',1,NULL,'2026-12-08 19:10:23','2026-12-14 19:10:24',NULL);
/*!40000 ALTER TABLE `registrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `team_memberships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_memberships` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `is_captain` tinyint(1) NOT NULL DEFAULT 0,
  `joined_at` timestamp NOT NULL,
  `left_at` timestamp NULL DEFAULT NULL,
  `end_reason` enum('left','kicked_by_captain','kicked_by_admin','blocked','disbanded') DEFAULT NULL,
  `active_user_key` bigint(20) unsigned GENERATED ALWAYS AS (if(`left_at` is null,`user_id`,NULL)) STORED,
  `captain_team_key` bigint(20) unsigned GENERATED ALWAYS AS (if(`left_at` is null and `is_captain` = 1,`team_id`,NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `memberships_one_active_per_user` (`active_user_key`),
  UNIQUE KEY `memberships_one_captain_per_team` (`captain_team_key`),
  KEY `team_memberships_user_id_foreign` (`user_id`),
  KEY `team_memberships_team_id_left_at_index` (`team_id`,`left_at`),
  CONSTRAINT `team_memberships_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`),
  CONSTRAINT `team_memberships_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `chk_membership_dates` CHECK (`left_at` is null or `left_at` >= `joined_at`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `team_memberships` WRITE;
/*!40000 ALTER TABLE `team_memberships` DISABLE KEYS */;
INSERT INTO `team_memberships` VALUES
(1,1,3,1,'2026-11-04 19:10:23',NULL,NULL,3,1),
(2,1,4,0,'2026-11-04 19:10:23',NULL,NULL,4,NULL),
(3,1,5,0,'2026-11-04 19:10:23',NULL,NULL,5,NULL),
(4,1,6,0,'2026-11-04 19:10:23',NULL,NULL,6,NULL),
(5,1,7,0,'2026-12-04 19:10:23',NULL,NULL,7,NULL),
(6,2,8,1,'2026-11-04 19:10:23',NULL,NULL,8,2),
(7,2,9,0,'2026-11-04 19:10:23',NULL,NULL,9,NULL),
(8,2,10,0,'2026-11-04 19:10:23',NULL,NULL,10,NULL),
(9,2,11,0,'2026-11-04 19:10:23',NULL,NULL,11,NULL),
(10,2,12,0,'2026-11-04 19:10:23',NULL,NULL,12,NULL),
(11,2,13,0,'2026-11-04 19:10:23',NULL,NULL,13,NULL),
(12,2,14,0,'2026-11-04 19:10:23',NULL,NULL,14,NULL),
(13,3,15,1,'2026-11-04 19:10:23',NULL,NULL,15,3),
(14,3,16,0,'2026-11-04 19:10:23',NULL,NULL,16,NULL),
(15,3,17,0,'2026-11-04 19:10:23',NULL,NULL,17,NULL),
(16,3,18,0,'2026-11-04 19:10:23',NULL,NULL,18,NULL),
(17,3,19,0,'2026-11-04 19:10:23',NULL,NULL,19,NULL),
(18,3,20,0,'2026-11-04 19:10:23',NULL,NULL,20,NULL),
(19,3,21,0,'2026-11-04 19:10:23',NULL,NULL,21,NULL),
(20,3,22,0,'2026-11-04 19:10:23',NULL,NULL,22,NULL),
(21,4,23,1,'2026-11-09 19:10:23',NULL,NULL,23,4),
(22,4,24,0,'2026-11-09 19:10:23',NULL,NULL,24,NULL),
(23,4,25,0,'2026-11-09 19:10:23',NULL,NULL,25,NULL),
(24,5,26,1,'2026-11-14 19:10:23',NULL,NULL,26,5),
(25,5,27,0,'2026-11-14 19:10:23',NULL,NULL,27,NULL),
(26,6,28,1,'2026-11-24 19:10:23',NULL,NULL,28,6),
(27,7,29,1,'2026-10-05 19:10:23','2026-11-14 19:10:23','disbanded',NULL,NULL);
/*!40000 ALTER TABLE `team_memberships` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `teams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `teams` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `disbanded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `active_name_key` varchar(50) GENERATED ALWAYS AS (if(`disbanded_at` is null,lcase(`name`),NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `teams_active_name_unique` (`active_name_key`),
  KEY `teams_name_index` (`name`),
  KEY `teams_disbanded_at_index` (`disbanded_at`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `teams` WRITE;
/*!40000 ALTER TABLE `teams` DISABLE KEYS */;
INSERT INTO `teams` VALUES
(1,'Зелёный патруль','Патрулируем парки центра города и убираем их каждые выходные.',NULL,'2026-11-04 19:10:23','2026-11-04 19:10:23','зелёный патруль'),
(2,'Чистый берег','Очищаем берега Есиля и городских озёр от пластика.',NULL,'2026-11-04 19:10:23','2026-11-04 19:10:23','чистый берег'),
(3,'Эко-десант','Быстрые выезды на самые загрязнённые участки города.',NULL,'2026-11-04 19:10:23','2026-11-04 19:10:23','эко-десант'),
(4,'Листопад','Осенняя и весенняя уборка скверов и дворов.',NULL,'2026-11-09 19:10:23','2026-11-09 19:10:23','листопад'),
(5,'Городские садовники','Сажаем деревья и цветы, ухаживаем за посадками.',NULL,'2026-11-14 19:10:23','2026-11-14 19:10:23','городские садовники'),
(6,'Одиночка','Пока в команде один участник — присоединяйтесь!',NULL,'2026-11-24 19:10:23','2026-11-24 19:10:23','одиночка'),
(7,'Старая гвардия','Команда ветеранов первых субботников.','2026-11-14 19:10:23','2026-10-05 19:10:23','2026-12-14 19:10:24',NULL);
/*!40000 ALTER TABLE `teams` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `phone` varchar(12) NOT NULL,
  `email` varchar(191) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `is_blocked` tinyint(1) NOT NULL DEFAULT 0,
  `blocked_reason` varchar(500) DEFAULT NULL,
  `blocked_at` timestamp NULL DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_phone_unique` (`phone`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_created_at_index` (`created_at`),
  KEY `users_name_index` (`name`),
  KEY `users_role_index` (`role`),
  KEY `users_is_blocked_index` (`is_blocked`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'Администратор EcoCity','+77010000001','admin@ecocity.wsk','$2y$12$0nWkj3aBD7ImQcGqX5.Nu.C8AuRutlPwXy6jIGR8TgIcPstG4wepG','admin',0,NULL,NULL,0,NULL,'2026-09-15 19:10:23','2026-09-15 19:10:23'),
(2,'Второй администратор','+77010000002','admin2@ecocity.wsk','$2y$12$moLJJ6b0eMhgM8E/WDyFZuMfdCGLOnsy70.5mPKIS.iPdHMK5hPB.','admin',0,NULL,NULL,0,NULL,'2026-09-15 19:10:23','2026-09-15 19:10:23'),
(3,'Айгерим Сеитова','+77011007919','user01@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-10-16 19:10:23','2026-10-16 19:10:23'),
(4,'Нурлан Абенов','+77011015838','user02@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-10-17 19:10:23','2026-10-17 19:10:23'),
(5,'Екатерина Смирнова','+77011023757','user03@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-10-18 19:10:23','2026-10-18 19:10:23'),
(6,'Данияр Касымов','+77011031676','user04@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-10-19 19:10:23','2026-10-19 19:10:23'),
(7,'Алия Жумабаева','+77011039595','user05@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-10-20 19:10:23','2026-10-20 19:10:23'),
(8,'Ерлан Тулегенов','+77011047514','user06@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-10-21 19:10:23','2026-10-21 19:10:23'),
(9,'Мария Ковалёва','+77011055433','user07@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-10-22 19:10:23','2026-10-22 19:10:23'),
(10,'Тимур Ахметов','+77011063352','user08@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-10-23 19:10:23','2026-10-23 19:10:23'),
(11,'Динара Омарова','+77011071271','user09@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-10-24 19:10:23','2026-10-24 19:10:23'),
(12,'Сергей Петров','+77011079190','user10@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-10-25 19:10:23','2026-10-25 19:10:23'),
(13,'Асель Нуртазина','+77011087109','user11@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-10-26 19:10:23','2026-10-26 19:10:23'),
(14,'Арман Ибраев','+77011095028','user12@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-10-27 19:10:23','2026-10-27 19:10:23'),
(15,'Жанна Исмаилова','+77011102947','user13@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-10-28 19:10:23','2026-10-28 19:10:23'),
(16,'Руслан Бекмуханов','+77011110866','user14@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-10-29 19:10:23','2026-10-29 19:10:23'),
(17,'Ольга Ким','+77011118785','user15@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-10-30 19:10:23','2026-10-30 19:10:23'),
(18,'Бауыржан Сапаров','+77011126704','user16@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-10-31 19:10:23','2026-10-31 19:10:23'),
(19,'Камила Есенова','+77011134623','user17@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-11-01 19:10:23','2026-11-01 19:10:23'),
(20,'Максим Волков','+77011142542','user18@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-11-02 19:10:23','2026-11-02 19:10:23'),
(21,'Гульнара Тлеубаева','+77011150461','user19@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-11-03 19:10:23','2026-11-03 19:10:23'),
(22,'Азамат Мусин','+77011158380','user20@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-11-04 19:10:23','2026-11-04 19:10:23'),
(23,'Анна Лебедева','+77011166299','user21@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-11-05 19:10:23','2026-11-05 19:10:23'),
(24,'Ерболат Каримов','+77011174218','user22@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-11-06 19:10:23','2026-11-06 19:10:23'),
(25,'Сабина Алиева','+77011182137','user23@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-11-07 19:10:23','2026-11-07 19:10:23'),
(26,'Дмитрий Новиков','+77011190056','user24@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-11-08 19:10:23','2026-11-08 19:10:23'),
(27,'Айдана Кенжебаева','+77011197975','user25@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-11-09 19:10:23','2026-11-09 19:10:23'),
(28,'Олжас Байжанов','+77011205894','user26@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-11-10 19:10:23','2026-11-10 19:10:23'),
(29,'Виктория Морозова','+77011213813','user27@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-11-11 19:10:23','2026-11-11 19:10:23'),
(30,'Ильяс Нурпеисов','+77011221732','user28@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-11-12 19:10:23','2026-11-12 19:10:23'),
(31,'Мадина Ахмедова','+77011229651','user29@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',0,NULL,NULL,0,NULL,'2026-11-13 19:10:23','2026-11-13 19:10:23'),
(32,'Павел Соколов','+77011237570','user30@ecocity.wsk','$2y$12$ej0vtvzwq4QIxoccd9QAo.mnOW1rQ6DHqGjpbPEv3wz92yUlKF6wG','user',1,'Нарушение правил сообщества','2026-12-11 19:10:23',0,NULL,'2026-11-14 19:10:23','2026-12-14 19:10:24');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `volunteer_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `volunteer_applications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(191) NOT NULL,
  `phone` varchar(12) NOT NULL,
  `format` enum('individual','team') NOT NULL,
  `team_name` varchar(50) DEFAULT NULL,
  `direction_id` bigint(20) unsigned NOT NULL,
  `time_slots` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`time_slots`)),
  `comment` varchar(1000) DEFAULT NULL,
  `consent_at` timestamp NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `reject_reason` varchar(1000) DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `volunteer_applications_user_id_unique` (`user_id`),
  KEY `volunteer_applications_direction_id_foreign` (`direction_id`),
  KEY `volunteer_applications_reviewed_by_foreign` (`reviewed_by`),
  KEY `volunteer_applications_status_created_at_index` (`status`,`created_at`),
  KEY `volunteer_applications_full_name_index` (`full_name`),
  KEY `volunteer_applications_email_index` (`email`),
  CONSTRAINT `volunteer_applications_direction_id_foreign` FOREIGN KEY (`direction_id`) REFERENCES `directions` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `volunteer_applications_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `volunteer_applications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `volunteer_applications` WRITE;
/*!40000 ALTER TABLE `volunteer_applications` DISABLE KEYS */;
INSERT INTO `volunteer_applications` VALUES
(1,'Айжан Темирова','aizhan.t@example.kz','+77051112233','individual',NULL,1,'[\"weekend\"]','Хочу участвовать в уборках по выходным.','2026-12-11 19:10:23','127.0.0.1','pending',NULL,NULL,NULL,NULL,'2026-12-11 19:10:23','2026-12-11 19:10:23'),
(2,'Ринат Галиев','rinat.galiev@example.kz','+77052223344','team','Листопад',4,'[\"weekday_evening\",\"weekend\"]',NULL,'2026-12-12 19:10:23','127.0.0.1','pending',NULL,NULL,NULL,NULL,'2026-12-12 19:10:23','2026-12-12 19:10:23'),
(3,'Светлана Орлова','svetlana.orlova@example.kz','+77053334455','team','Новые лица',2,'[\"weekday_morning\"]','Мы с друзьями хотим создать свою команду.','2026-12-13 19:10:23','127.0.0.1','pending',NULL,NULL,NULL,NULL,'2026-12-13 19:10:23','2026-12-13 19:10:23'),
(4,'Мадина Ахмедова','user29@ecocity.wsk','+77011229651','individual',NULL,3,'[\"weekend\"]',NULL,'2026-11-29 19:10:23','127.0.0.1','approved',1,'2026-11-30 19:10:23',NULL,31,'2026-11-29 19:10:23','2026-11-29 19:10:23'),
(5,'Игорь Белов','igor.belov@example.kz','+77054445566','individual',NULL,1,'[\"weekday_morning\"]','Реклама услуг клининга.','2026-12-04 19:10:23','127.0.0.1','rejected',1,'2026-12-05 19:10:23','Заявка не относится к волонтёрской деятельности.',NULL,'2026-12-04 19:10:23','2026-12-04 19:10:23');
/*!40000 ALTER TABLE `volunteer_applications` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

