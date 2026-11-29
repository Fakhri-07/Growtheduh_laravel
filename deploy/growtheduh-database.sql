
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `article_article_category`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `article_article_category` (
  `article_id` bigint unsigned NOT NULL,
  `article_category_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`article_id`,`article_category_id`),
  KEY `article_article_category_article_category_id_foreign` (`article_category_id`),
  CONSTRAINT `article_article_category_article_category_id_foreign` FOREIGN KEY (`article_category_id`) REFERENCES `article_categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `article_article_category_article_id_foreign` FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `article_article_category` WRITE;
/*!40000 ALTER TABLE `article_article_category` DISABLE KEYS */;
/*!40000 ALTER TABLE `article_article_category` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `article_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `article_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(400) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `article_categories_name_unique` (`name`),
  UNIQUE KEY `article_categories_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `article_categories` WRITE;
/*!40000 ALTER TABLE `article_categories` DISABLE KEYS */;
INSERT INTO `article_categories` VALUES (1,'Kesehatan Mental','kesehatan-mental',NULL,1,'2026-11-26 04:41:57','2026-11-26 04:41:57'),(2,'Tumbuh Kembang Anak','tumbuh-kembang-anak',NULL,2,'2026-11-26 04:41:57','2026-11-26 04:41:57'),(3,'Parenting','parenting',NULL,3,'2026-11-26 04:41:57','2026-11-26 04:41:57'),(4,'Pengembangan Diri','pengembangan-diri',NULL,4,'2026-11-26 04:41:57','2026-11-26 04:41:57'),(5,'Hubungan dan Keluarga','hubungan-dan-keluarga',NULL,5,'2026-11-26 04:41:57','2026-11-26 04:41:57'),(6,'Pendidikan dan Karir','pendidikan-dan-karir',NULL,6,'2026-11-26 04:41:57','2026-11-26 04:41:57');
/*!40000 ALTER TABLE `article_categories` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `articles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `articles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `excerpt` varchar(400) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `featured_image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `featured_image_alt` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `author_id` bigint unsigned DEFAULT NULL,
  `author_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('draft','published') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `published_at` timestamp NULL DEFAULT NULL,
  `seo_title` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `seo_description` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `articles_slug_unique` (`slug`),
  KEY `articles_author_id_foreign` (`author_id`),
  KEY `articles_status_published_at_index` (`status`,`published_at`),
  CONSTRAINT `articles_author_id_foreign` FOREIGN KEY (`author_id`) REFERENCES `team_members` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `articles` WRITE;
/*!40000 ALTER TABLE `articles` DISABLE KEYS */;
INSERT INTO `articles` VALUES (1,'contoh-panduan-format-artikel','[CONTOH] Panduan Format Artikel','Draf contoh untuk admin: cara menulis artikel dengan format Markdown. Jangan dipublikasikan.','Ini adalah **draf contoh** untuk membantu admin memahami format penulisan. Hapus artikel ini setelah tidak dibutuhkan.\n\n## Subjudul\n\nGunakan `##` untuk subjudul dan `###` untuk sub-subjudul.\n\n- Daftar poin menggunakan tanda minus\n- Teks **tebal** dan *miring*\n\n> Kutipan ditulis dengan tanda lebih besar (>).\n\nSemua artikel edukatif perlu ditinjau oleh tim GROWTHEDUH sebelum dipublikasikan.',NULL,NULL,NULL,'Tim GROWTHEDUH','draft',0,NULL,NULL,NULL,'2026-11-26 04:41:57','2026-11-26 04:41:57');
/*!40000 ALTER TABLE `articles` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `faqs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `faqs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `question` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL,
  `answer` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `faqs_is_published_sort_order_index` (`is_published`,`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `faqs` WRITE;
/*!40000 ALTER TABLE `faqs` DISABLE KEYS */;
INSERT INTO `faqs` VALUES (1,'Bagaimana cara memulai konsultasi dengan GROWTHEDUH?','Silakan hubungi admin GROWTHEDUH melalui tombol WhatsApp di website ini. Admin akan membantu menjelaskan layanan yang sesuai dengan kebutuhan Anda serta informasi jadwal yang tersedia.',1,1,'2026-11-26 04:41:57','2026-11-26 04:41:57'),(2,'Apakah layanan tersedia secara online dan offline?','Ya. GROWTHEDUH menyediakan pilihan konseling secara online maupun offline. Ketersediaan format sesi dapat ditanyakan langsung kepada admin.',1,2,'2026-11-26 04:41:57','2026-11-26 04:41:57'),(3,'Apakah cerita dan data saya dijaga kerahasiaannya?','GROWTHEDUH menjunjung tinggi kerahasiaan. Informasi yang Anda sampaikan dalam sesi layanan tidak dipublikasikan. Mohon tidak menuliskan informasi pribadi atau kondisi kesehatan secara detail di formulir publik seperti ulasan.',1,3,'2026-11-26 04:41:57','2026-11-26 04:41:57'),(4,'Berapa biaya layanan di GROWTHEDUH?','Informasi biaya bergantung pada jenis layanan yang dibutuhkan. Silakan hubungi admin melalui WhatsApp untuk mendapatkan informasi terbaru.',1,4,'2026-11-26 04:41:57','2026-11-26 04:41:57'),(5,'Apakah artikel di website ini dapat menggantikan konsultasi?','Tidak. Artikel di website ini bersifat edukatif dan tidak menggantikan konsultasi dengan tenaga profesional. Untuk kebutuhan yang spesifik, silakan berkonsultasi secara langsung.',1,5,'2026-11-26 04:41:57','2026-11-26 04:41:57');
/*!40000 ALTER TABLE `faqs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_11_26_000100_create_growtheduh_tables',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `services` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `summary` varchar(400) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `items` text COLLATE utf8mb4_unicode_ci,
  `icon` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `whatsapp_message` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price_info` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `duration_info` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `location_info` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `services_slug_unique` (`slug`),
  KEY `services_is_published_sort_order_index` (`is_published`,`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `services` WRITE;
/*!40000 ALTER TABLE `services` DISABLE KEYS */;
INSERT INTO `services` VALUES (1,'konseling-profesional','Konseling Profesional','Ruang aman untuk bercerita dan memahami diri, mulai dari tumbuh kembang anak hingga tantangan remaja dan dewasa.','Layanan konseling yang mendampingi individu dalam memahami permasalahan yang sedang dihadapi dan menemukan langkah yang sesuai untuk bertumbuh.','Konseling tumbuh kembang anak / ABK\nKonseling remaja dan dewasa\nKonseling pendidikan dan karir\nPendampingan kesehatan mental dan pengembangan diri','message-circle-heart',NULL,'Halo GROWTHEDUH, saya ingin bertanya mengenai layanan Konseling Profesional. Boleh saya mendapatkan informasi lebih lanjut?',NULL,NULL,NULL,1,1,'2026-11-26 04:41:57','2026-11-26 04:41:57'),(2,'konseling-pernikahan-dan-keluarga','Konseling Pernikahan dan Keluarga','Pendampingan bagi pasangan dan keluarga untuk membangun komunikasi serta hubungan yang lebih sehat.','Layanan pendampingan yang membantu pasangan dan keluarga memahami dinamika hubungan, memperbaiki komunikasi, dan menata pola pengasuhan.','Pendampingan pasangan dan keluarga\nKomunikasi dan pengasuhan\nMembangun hubungan yang lebih sehat','users',NULL,'Halo GROWTHEDUH, saya ingin bertanya mengenai layanan Konseling Pernikahan dan Keluarga. Boleh saya mendapatkan informasi lebih lanjut?',NULL,NULL,NULL,1,2,'2026-11-26 04:41:57','2026-11-26 04:41:57'),(3,'pendampingan-anak-berkebutuhan-khusus','Pendampingan Anak Berkebutuhan Khusus','Asesmen dan pendampingan untuk memahami potensi serta kebutuhan perkembangan setiap anak.','Layanan pendampingan bagi anak berkebutuhan khusus (ABK) dan keluarganya untuk memahami potensi serta kebutuhan perkembangan anak.','Asesmen dan pendampingan\nMemahami potensi dan kebutuhan perkembangan\nLayanan shadow teacher (sesuai ketersediaan)','sprout',NULL,'Halo GROWTHEDUH, saya ingin bertanya mengenai layanan Pendampingan Anak Berkebutuhan Khusus. Boleh saya mendapatkan informasi lebih lanjut?',NULL,NULL,NULL,1,3,'2026-11-26 04:41:57','2026-11-26 04:41:57'),(4,'layanan-asesmen-psikologi','Layanan Asesmen Psikologi','Asesmen untuk mengenali kondisi, minat, bakat, dan kesiapan sebagai dasar langkah selanjutnya.','Layanan asesmen psikologi untuk membantu memperoleh gambaran yang lebih jelas mengenai kondisi, potensi, dan kebutuhan individu.','Asesmen ABK\nSkrining tumbuh kembang anak\nMinat bakat dan pengembangan diri\nTes kesiapan sekolah TK dan SD','clipboard-check',NULL,'Halo GROWTHEDUH, saya ingin bertanya mengenai layanan Layanan Asesmen Psikologi. Boleh saya mendapatkan informasi lebih lanjut?',NULL,NULL,NULL,1,4,'2026-11-26 04:41:57','2026-11-26 04:41:57'),(5,'konseling-online-dan-offline','Konseling Online dan Offline','Pilihan sesi konseling secara daring maupun tatap muka sesuai kebutuhan dan kenyamanan Anda.','Layanan konseling dapat dilakukan secara online maupun offline. Silakan hubungi admin untuk informasi ketersediaan jadwal dan format sesi.',NULL,'monitor-smartphone',NULL,'Halo GROWTHEDUH, saya ingin bertanya mengenai layanan Konseling Online dan Offline. Boleh saya mendapatkan informasi lebih lanjut?',NULL,NULL,NULL,1,5,'2026-11-26 04:41:57','2026-11-26 04:41:57'),(6,'layanan-hrd','Layanan HRD','Dukungan psikologi untuk kebutuhan organisasi dan pengembangan sumber daya manusia.','Layanan psikologi untuk mendukung kebutuhan organisasi terkait sumber daya manusia. Detail cakupan layanan dapat ditanyakan langsung kepada admin.',NULL,'briefcase',NULL,'Halo GROWTHEDUH, saya ingin bertanya mengenai layanan Layanan HRD. Boleh saya mendapatkan informasi lebih lanjut?',NULL,NULL,NULL,1,6,'2026-11-26 04:41:57','2026-11-26 04:41:57');
/*!40000 ALTER TABLE `services` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `site_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'GROWTHEDUH',
  `tagline` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `whatsapp_number` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `whatsapp_message` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `instagram_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tiktok_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `linkedin_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `maps_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_hours` text COLLATE utf8mb4_unicode_ci,
  `hero_headline` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hero_description` varchar(600) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `about_intro` text COLLATE utf8mb4_unicode_ci,
  `brand_story` text COLLATE utf8mb4_unicode_ci,
  `vision` text COLLATE utf8mb4_unicode_ci,
  `mission` text COLLATE utf8mb4_unicode_ci,
  `values_text` text COLLATE utf8mb4_unicode_ci,
  `footer_description` varchar(400) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_info` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `site_settings` WRITE;
/*!40000 ALTER TABLE `site_settings` DISABLE KEYS */;
INSERT INTO `site_settings` VALUES (1,'GROWTHEDUH','Tempat Bertumbuh, Memahami Diri, dan Menemukan Solusi Bersama.',NULL,'089524141255','Halo GROWTHEDUH, saya ingin bertanya mengenai layanan konsultasi psikologi. Boleh saya mendapatkan informasi lebih lanjut?','growtheduh@gmail.com','https://www.instagram.com/growtheduh','https://www.tiktok.com/@growtheduh_official',NULL,NULL,NULL,NULL,'Tempat Bertumbuh, Memahami Diri, dan Menemukan Solusi Bersama.','GROWTHEDUH hadir sebagai platform pengembangan diri dan layanan psikologis yang membantu individu bertumbuh, memahami diri, serta menemukan solusi terbaik dalam menghadapi berbagai tantangan kehidupan.','GROWTHEDUH hadir sebagai platform pengembangan diri dan layanan psikologis yang membantu individu bertumbuh, memahami diri, serta menemukan solusi terbaik dalam menghadapi berbagai tantangan kehidupan.',NULL,'Membangun budaya peduli kesehatan mental melalui edukasi dan layanan psikologi yang inklusif dan berbasis ilmu.','Menyediakan konten edukasi psikologi melalui media digital yang akurat, mudah dipahami, dan relevan dengan kehidupan sehari-hari, yang bertujuan menjangkau berbagai kalangan masyarakat dan meningkatkan kesadaran tentang pentingnya kesehatan mental.\nMengangkat isu kesehatan mental dan menciptakan ruang diskusi yang aman yang sering dialami masyarakat agar lebih dipahami.\nMemberikan layanan profesional psikologi dengan berkolaborasi bersama psikolog, akademisi, organisasi serta komunitas yang responsif, aman, dan berorientasi pada kebutuhan anak, remaja, dewasa serta keluarga, untuk menyebarkan pengetahuan psikologi yang terpercaya.\nMendukung orang tua dalam memahami, menerima, dan mengoptimalkan potensi anak, baik anak dengan perkembangan tipikal maupun anak berkebutuhan khusus (ABK), melalui layanan deteksi dan pemantauan tumbuh kembang secara profesional.',NULL,'Platform pengembangan diri dan layanan psikologis untuk membantu Anda bertumbuh, memahami diri, dan menemukan solusi bersama.','Jika Anda atau orang di sekitar Anda berada dalam kondisi darurat atau memiliki pikiran untuk menyakiti diri sendiri, segera hubungi layanan darurat 112, datangi IGD rumah sakit terdekat, atau hubungi layanan kesehatan jiwa resmi di wilayah Anda. Website ini bukan layanan krisis.','2026-11-26 04:41:56','2026-11-26 04:59:50');
/*!40000 ALTER TABLE `site_settings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `team_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `professional_title` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `portrait_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `short_bio` varchar(400) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `biography` text COLLATE utf8mb4_unicode_ci,
  `education` text COLLATE utf8mb4_unicode_ci,
  `experience` text COLLATE utf8mb4_unicode_ci,
  `specializations` text COLLATE utf8mb4_unicode_ci,
  `qualifications` text COLLATE utf8mb4_unicode_ci,
  `linkedin_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `profile_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `is_published` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_members_slug_unique` (`slug`),
  KEY `team_members_is_published_sort_order_index` (`is_published`,`sort_order`),
  KEY `team_members_is_featured_index` (`is_featured`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `team_members` WRITE;
/*!40000 ALTER TABLE `team_members` DISABLE KEYS */;
INSERT INTO `team_members` VALUES (1,'tri-wisda','Tri Wisda, S.Psi., M.Psi.','Psikolog (Kekhususan Klinis Anak)','images/tri-wisda.jpg',NULL,NULL,'S1 Psikologi – UIN Sunan Gunung Djati Bandung\nS2 Profesi Psikologi – Universitas Sumatera Utara','Psychologist di Klinik Khalifa Medika\nAssociate Psychologist di Fiqih Pernikahan\nFounder dan Psychologist di GROWTHEDUH','Psikologi klinis anak\nTumbuh kembang anak\nPendampingan anak berkebutuhan khusus\nKonsultasi orang tua dan keluarga','SILP: SILP-C6F23C2EEE73',NULL,NULL,1,1,1,'2026-11-26 04:41:57','2026-11-26 04:41:57');
/*!40000 ALTER TABLE `team_members` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `testimonials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `testimonials` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `display_name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rating` tinyint unsigned NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `service_category` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `claims_client` tinyint(1) NOT NULL DEFAULT '0',
  `consent_publication` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `is_verified` tinyint(1) NOT NULL DEFAULT '0',
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `testimonials_status_created_at_index` (`status`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `testimonials` WRITE;
/*!40000 ALTER TABLE `testimonials` DISABLE KEYS */;
/*!40000 ALTER TABLE `testimonials` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_admin` tinyint(1) NOT NULL DEFAULT '0',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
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
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

