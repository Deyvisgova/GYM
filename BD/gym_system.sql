-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: localhost    Database: gym_system
-- ------------------------------------------------------
-- Server version	8.4.3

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

--
-- Current Database: `gym_system`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `gym_system` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `gym_system`;

--
-- Table structure for table `asistencias`
--

DROP TABLE IF EXISTS `asistencias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `asistencias` (
  `id` int NOT NULL AUTO_INCREMENT,
  `socio_id` int NOT NULL,
  `suscripcion_id` int DEFAULT NULL,
  `origen` enum('manual','qr') NOT NULL DEFAULT 'manual',
  `fecha_hora` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `socio_id` (`socio_id`),
  KEY `idx_asistencias_suscripcion` (`suscripcion_id`),
  CONSTRAINT `asistencias_ibfk_1` FOREIGN KEY (`socio_id`) REFERENCES `socios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_asistencia_suscripcion` FOREIGN KEY (`suscripcion_id`) REFERENCES `suscripciones` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `asistencias`
--

LOCK TABLES `asistencias` WRITE;
/*!40000 ALTER TABLE `asistencias` DISABLE KEYS */;
INSERT INTO `asistencias` VALUES (1,2,NULL,'manual','2026-03-11 22:24:00'),(2,4,NULL,'manual','2026-03-15 21:58:00'),(3,3,NULL,'manual','2026-03-10 12:28:00'),(4,6,NULL,'manual','2026-03-12 07:55:00'),(5,2,NULL,'manual','2026-03-15 22:25:00'),(6,10,NULL,'manual','2026-03-15 07:13:00'),(7,10,NULL,'manual','2026-03-13 11:30:00'),(8,5,NULL,'manual','2026-03-12 22:09:00'),(9,5,NULL,'manual','2026-03-10 15:49:00'),(10,3,NULL,'manual','2026-03-15 08:51:00'),(14,13,NULL,'manual','2026-06-29 17:24:23'),(22,10,26,'qr','2026-07-02 11:10:53');
/*!40000 ALTER TABLE `asistencias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `auditoria`
--

DROP TABLE IF EXISTS `auditoria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `auditoria` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` int DEFAULT NULL,
  `usuario_nombre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `accion` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `modulo` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entidad_tipo` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `entidad_id` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `descripcion` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `datos_json` json DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_auditoria_fecha` (`creado_en`),
  KEY `idx_auditoria_usuario` (`usuario_id`,`creado_en`),
  KEY `idx_auditoria_modulo` (`modulo`,`creado_en`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `auditoria`
--

LOCK TABLES `auditoria` WRITE;
/*!40000 ALTER TABLE `auditoria` DISABLE KEYS */;
INSERT INTO `auditoria` VALUES (2,1,'Administrador','plan_estado_cambiado','planes','plan','21','Estado del plan cambiado a inactivo.','{\"estado\": \"inactivo\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','2026-07-03 08:17:17'),(3,1,'Administrador','plan_estado_cambiado','planes','plan','21','Estado del plan cambiado a activo.','{\"estado\": \"activo\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','2026-07-03 08:19:12'),(4,1,'Administrador','inicio_sesion','seguridad','usuario','1','Inicio de sesión correcto.','{\"rol\": \"admin\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','2026-07-04 07:24:02'),(5,1,'Administrador','promocion_creada','promociones','promocion','2','Promoción grupal creada: promo fiestas pratias.','{\"plan_id\": 5, \"vigencia\": [\"2026-07-04\", \"2026-07-31\"], \"precio_total\": 150, \"beneficiarios\": 3}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','2026-07-04 07:25:57'),(6,1,'Administrador','promocion_estado','promociones','promocion','2','Estado de promoción cambiado a inactivo.',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','2026-07-04 07:26:05'),(7,1,'Administrador','promocion_estado','promociones','promocion','2','Estado de promoción cambiado a activo.',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','2026-07-04 07:26:06'),(8,1,'Administrador','caja_abierta','caja','caja','11','Caja abierta con una base inicial de S/100.00.','{\"monto_inicial\": 100}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','2026-07-04 07:26:28'),(9,1,'Administrador','promocion_vendida','promocion_ventas','venta','3','Promoción promo fiestas pratias vendida a 3 socios.','{\"monto\": 150, \"metodo\": \"efectivo\", \"socios\": [4, 9, 7], \"caja_id\": 11, \"promocion_id\": 2, \"suscripciones\": [35, 36, 37]}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','2026-07-04 07:27:15'),(10,1,'Administrador','promocion_vendida','promocion_ventas','venta','4','Promoción promo fiestas pratias vendida a 3 socios.','{\"monto\": 150, \"metodo\": \"efectivo\", \"socios\": [1, 2, 3], \"caja_id\": 11, \"promocion_id\": 2, \"suscripciones\": [38, 39, 40]}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','2026-07-04 07:27:34'),(11,1,'Administrador','inicio_sesion','seguridad','usuario','1','Inicio de sesión correcto.','{\"rol\": \"admin\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-08-03 22:06:02');
/*!40000 ALTER TABLE `auditoria` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `avisos_audio`
--

DROP TABLE IF EXISTS `avisos_audio`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `avisos_audio` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mensaje` varchar(700) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tono` enum('suave','doble','ninguno') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'suave',
  `velocidad` decimal(3,2) NOT NULL DEFAULT '1.15',
  `volumen` decimal(3,2) NOT NULL DEFAULT '1.00',
  `creado_por` int DEFAULT NULL,
  `es_predeterminado` tinyint(1) NOT NULL DEFAULT '0',
  `estado` enum('activo','inactivo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'activo',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_avisos_audio_creado_por` (`creado_por`),
  CONSTRAINT `fk_avisos_audio_usuario` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `avisos_audio`
--

LOCK TABLES `avisos_audio` WRITE;
/*!40000 ALTER TABLE `avisos_audio` DISABLE KEYS */;
INSERT INTO `avisos_audio` VALUES (1,'Cierre del gimnasio','Atención, estimados socios. Estamos próximos a finalizar nuestra jornada. Les agradecemos ordenar las pesas y colocar cada implemento en su lugar. Gracias por entrenar con nosotros. Que tengan una excelente noche.','suave',1.15,1.00,NULL,1,'activo','2026-06-30 08:40:47','2026-06-30 09:09:39');
/*!40000 ALTER TABLE `avisos_audio` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `avisos_whatsapp`
--

DROP TABLE IF EXISTS `avisos_whatsapp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `avisos_whatsapp` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `socio_id` int NOT NULL,
  `suscripcion_id` int DEFAULT NULL,
  `tipo` enum('cumpleanios','vencimiento','renovacion') COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_evento` date NOT NULL,
  `clave_unica` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mensaje` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` enum('pendiente','enviado','error','sin_configurar') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendiente',
  `intentos` tinyint unsigned NOT NULL DEFAULT '0',
  `respuesta` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `enviado_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_aviso_clave` (`clave_unica`),
  KEY `idx_aviso_estado` (`estado`,`fecha_evento`),
  KEY `idx_aviso_socio` (`socio_id`,`created_at`),
  KEY `fk_aviso_suscripcion` (`suscripcion_id`),
  CONSTRAINT `fk_aviso_socio` FOREIGN KEY (`socio_id`) REFERENCES `socios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_aviso_suscripcion` FOREIGN KEY (`suscripcion_id`) REFERENCES `suscripciones` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `avisos_whatsapp`
--

LOCK TABLES `avisos_whatsapp` WRITE;
/*!40000 ALTER TABLE `avisos_whatsapp` DISABLE KEYS */;
/*!40000 ALTER TABLE `avisos_whatsapp` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cajas`
--

DROP TABLE IF EXISTS `cajas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cajas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `monto_inicial` decimal(10,2) NOT NULL,
  `monto_final` decimal(10,2) DEFAULT '0.00',
  `total_ventas` decimal(10,2) DEFAULT '0.00',
  `total_efectivo` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total_tarjeta` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total_billetera` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total_productos` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total_suscripciones` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total_gastos` decimal(10,2) DEFAULT '0.00',
  `diferencia` decimal(10,2) DEFAULT '0.00',
  `fecha_apertura` datetime DEFAULT CURRENT_TIMESTAMP,
  `fecha_cierre` datetime DEFAULT NULL,
  `estado` enum('abierta','cerrada') DEFAULT 'abierta',
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `cajas_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cajas`
--

LOCK TABLES `cajas` WRITE;
/*!40000 ALTER TABLE `cajas` DISABLE KEYS */;
INSERT INTO `cajas` VALUES (8,1,10.00,142.00,132.00,132.00,0.00,0.00,10.00,122.00,0.00,0.00,'2026-07-01 10:22:48','2026-07-01 10:25:35','cerrada'),(11,1,100.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,'2026-07-04 07:26:28',NULL,'abierta');
/*!40000 ALTER TABLE `cajas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categorias`
--

DROP TABLE IF EXISTS `categorias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categorias` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categorias`
--

LOCK TABLES `categorias` WRITE;
/*!40000 ALTER TABLE `categorias` DISABLE KEYS */;
INSERT INTO `categorias` VALUES (1,'Bebidas','activo'),(2,'Suplementos','activo'),(3,'Accesorios','activo'),(4,'Batidos','activo');
/*!40000 ALTER TABLE `categorias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clientes`
--

DROP TABLE IF EXISTS `clientes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `clientes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tipo_documento` enum('dni','ruc') NOT NULL,
  `numero_documento` varchar(11) NOT NULL,
  `nombre_razon_social` varchar(255) NOT NULL,
  `direccion` varchar(500) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `origen` enum('socio','api','manual') NOT NULL DEFAULT 'manual',
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_clientes_documento` (`tipo_documento`,`numero_documento`)
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clientes`
--

LOCK TABLES `clientes` WRITE;
/*!40000 ALTER TABLE `clientes` DISABLE KEYS */;
INSERT INTO `clientes` VALUES (1,'dni','88880001','Socio Prueba 1',NULL,'socio1@test.com','999888771','socio','activo','2026-06-28 21:33:48','2026-07-04 07:27:34'),(2,'dni','88880002','Socio Prueba 2',NULL,'socio2@test.com','999888772','socio','activo','2026-06-28 21:33:48','2026-06-28 21:34:18'),(3,'dni','88880003','Socio Prueba 3',NULL,'socio3@test.com','999888773','socio','activo','2026-06-28 21:33:48','2026-06-28 21:34:18'),(4,'dni','88880004','Socio Prueba 4',NULL,'socio4@test.com','999888774','socio','activo','2026-06-28 21:33:48','2026-07-04 07:27:15'),(5,'dni','88880005','Socio Prueba 5',NULL,'socio5@test.com','999888775','socio','activo','2026-06-28 21:33:48','2026-06-28 21:34:18'),(6,'dni','88880006','Socio Prueba 6',NULL,'socio6@test.com','999888776','socio','activo','2026-06-28 21:33:48','2026-06-28 21:34:18'),(7,'dni','88880007','Socio Prueba 7',NULL,'socio7@test.com','999888777','socio','activo','2026-06-28 21:33:48','2026-06-28 21:34:18'),(8,'dni','88880008','Socio Prueba 8',NULL,'socio8@test.com','999888778','socio','activo','2026-06-28 21:33:48','2026-06-28 21:44:12'),(9,'dni','88880009','Socio Prueba 9',NULL,'socio9@test.com','999888779','socio','activo','2026-06-28 21:33:48','2026-06-28 21:34:18'),(10,'dni','88880010','Socio Prueba 10',NULL,'socio10@test.com','9998887710','socio','activo','2026-06-28 21:33:48','2026-07-01 10:23:09'),(16,'ruc','20100017491','INTEGRATEL PERÚ S.A.A.','JR. DOMINGO MARTINEZ LUJAN NRO. 1130, LIMA - LIMA - SURQUILLO',NULL,NULL,'api','activo','2026-06-28 21:33:48','2026-06-28 21:34:18'),(24,'dni','44447787','ESPADA REQUENA, LEOCADIA VALERIA',NULL,NULL,NULL,'api','activo','2026-06-29 07:03:09','2026-06-29 07:03:09'),(26,'dni','70166165','OLANO PINEDO, TITO JORDAN',NULL,NULL,NULL,'api','activo','2026-06-29 16:09:38','2026-06-29 16:09:38'),(29,'dni','75622402','BUSTAMANTE SABOYA, THALIA',NULL,'lagosfitadmi@gmail.com','981194188','api','activo','2026-06-29 17:18:19','2026-06-30 20:04:13'),(39,'dni','27419358','PERALTA TONGO, JOSE PASION',NULL,NULL,NULL,'api','activo','2026-07-02 08:17:55','2026-07-02 08:17:55'),(40,'dni','00829716','MENDOZA RENGIFO, CELINDA VICTORIA',NULL,NULL,NULL,'api','activo','2026-07-02 09:50:52','2026-07-02 09:50:52'),(41,'dni','00829710','RODRIGUEZ SANCHEZ, ELENA',NULL,NULL,NULL,'api','activo','2026-07-02 09:51:00','2026-07-02 09:51:00');
/*!40000 ALTER TABLE `clientes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `configuracion`
--

DROP TABLE IF EXISTS `configuracion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `configuracion` (
  `id` int NOT NULL,
  `nombre_sistema` varchar(100) DEFAULT NULL,
  `ruc` varchar(20) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `moneda` varchar(10) DEFAULT '$',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `configuracion`
--

LOCK TABLES `configuracion` WRITE;
/*!40000 ALTER TABLE `configuracion` DISABLE KEYS */;
INSERT INTO `configuracion` VALUES (1,'LAGOSFIT','20600000001','Av. Principal 123, Moyobamba','937714896','ventas@lagosfit.com','logo_empresa.jpg','S/');
/*!40000 ALTER TABLE `configuracion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `congelaciones_suscripciones`
--

DROP TABLE IF EXISTS `congelaciones_suscripciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `congelaciones_suscripciones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `suscripcion_id` int NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin_programada` date NOT NULL,
  `fecha_fin_real` date DEFAULT NULL,
  `fecha_retorno` date NOT NULL,
  `dias_programados` int NOT NULL,
  `dias_aplicados` int DEFAULT NULL,
  `vencimiento_original` date NOT NULL,
  `vencimiento_extendido` date NOT NULL,
  `motivo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `registrado_por` int DEFAULT NULL,
  `estado` enum('activa','finalizada','cancelada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'activa',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_congelacion_suscripcion` (`suscripcion_id`),
  KEY `idx_congelacion_estado` (`estado`,`fecha_fin_programada`),
  KEY `idx_congelacion_usuario` (`registrado_por`),
  CONSTRAINT `fk_congelacion_suscripcion` FOREIGN KEY (`suscripcion_id`) REFERENCES `suscripciones` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_congelacion_usuario` FOREIGN KEY (`registrado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `congelaciones_suscripciones`
--

LOCK TABLES `congelaciones_suscripciones` WRITE;
/*!40000 ALTER TABLE `congelaciones_suscripciones` DISABLE KEYS */;
/*!40000 ALTER TABLE `congelaciones_suscripciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detalle_ventas`
--

DROP TABLE IF EXISTS `detalle_ventas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `detalle_ventas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `venta_id` int NOT NULL,
  `producto_id` int NOT NULL,
  `cantidad` int NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `venta_id` (`venta_id`),
  KEY `producto_id` (`producto_id`),
  CONSTRAINT `detalle_ventas_ibfk_1` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `detalle_ventas_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detalle_ventas`
--

LOCK TABLES `detalle_ventas` WRITE;
/*!40000 ALTER TABLE `detalle_ventas` DISABLE KEYS */;
/*!40000 ALTER TABLE `detalle_ventas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `disciplinas`
--

DROP TABLE IF EXISTS `disciplinas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `disciplinas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo` enum('libre','grupal') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'libre',
  `color` varchar(7) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#6366F1',
  `descripcion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('activo','inactivo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'activo',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_disciplina_nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `disciplinas`
--

LOCK TABLES `disciplinas` WRITE;
/*!40000 ALTER TABLE `disciplinas` DISABLE KEYS */;
INSERT INTO `disciplinas` VALUES (1,'Sala de máquinas','libre','#6366F1','Entrenamiento libre con pesas y máquinas','activo','2026-06-30 16:41:02'),(2,'Entrenamiento funcional','grupal','#10B981','Clases funcionales dirigidas por un entrenador','activo','2026-06-30 16:41:02');
/*!40000 ALTER TABLE `disciplinas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `documento_consultas`
--

DROP TABLE IF EXISTS `documento_consultas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `documento_consultas` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `tipo` enum('dni','ruc') COLLATE utf8mb4_unicode_ci NOT NULL,
  `documento` varchar(11) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `direccion` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `condicion` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `proveedor` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `consultado_en` datetime DEFAULT CURRENT_TIMESTAMP,
  `actualizado_en` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_documento_consultas_tipo_documento` (`tipo`,`documento`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `documento_consultas`
--

LOCK TABLES `documento_consultas` WRITE;
/*!40000 ALTER TABLE `documento_consultas` DISABLE KEYS */;
INSERT INTO `documento_consultas` VALUES (2,'ruc','20100017491','INTEGRATEL PERÚ S.A.A.','JR. DOMINGO MARTINEZ LUJAN NRO. 1130, LIMA - LIMA - SURQUILLO','ACTIVO','HABIDO','ApiPeru.dev','2026-06-28 10:10:01','2026-06-28 10:10:01'),(4,'dni','44447787','ESPADA REQUENA, LEOCADIA VALERIA',NULL,NULL,NULL,'ApiPeru.dev','2026-06-29 07:03:09','2026-06-29 07:03:09'),(6,'dni','70166165','OLANO PINEDO, TITO JORDAN',NULL,NULL,NULL,'ApiPeru.dev','2026-06-29 16:09:38','2026-06-29 16:09:38'),(7,'dni','75622402','BUSTAMANTE SABOYA, THALIA',NULL,NULL,NULL,'ApiPeru.dev','2026-06-29 17:18:19','2026-06-29 17:18:19'),(8,'dni','70166160','GOICOCHEA VASQUEZ, DEYVIS',NULL,NULL,NULL,'ApiPeru.dev','2026-07-01 10:29:30','2026-07-01 10:29:30'),(9,'dni','27419358','PERALTA TONGO, JOSE PASION',NULL,NULL,NULL,'ApiPeru.dev','2026-07-02 08:17:55','2026-07-02 08:17:55'),(10,'dni','00829716','MENDOZA RENGIFO, CELINDA VICTORIA',NULL,NULL,NULL,'ApiPeru.dev','2026-07-02 09:50:52','2026-07-02 09:50:52'),(11,'dni','00829710','RODRIGUEZ SANCHEZ, ELENA',NULL,NULL,NULL,'ApiPeru.dev','2026-07-02 09:51:00','2026-07-02 09:51:00');
/*!40000 ALTER TABLE `documento_consultas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gastos`
--

DROP TABLE IF EXISTS `gastos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `gastos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `caja_id` int DEFAULT NULL,
  `descripcion` varchar(255) NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `fecha` date NOT NULL,
  `estado` enum('creado','anulado') DEFAULT 'creado',
  `motivo_anulacion` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_gastos_caja_id` (`caja_id`),
  CONSTRAINT `fk_gastos_caja` FOREIGN KEY (`caja_id`) REFERENCES `cajas` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gastos`
--

LOCK TABLES `gastos` WRITE;
/*!40000 ALTER TABLE `gastos` DISABLE KEYS */;
INSERT INTO `gastos` VALUES (1,NULL,'Gasto de prueba 1',482.00,'2026-02-25','creado',NULL),(2,NULL,'Gasto de prueba 2',186.00,'2026-02-16','creado',NULL),(3,NULL,'Gasto de prueba 3',379.00,'2026-02-15','creado',NULL),(4,NULL,'Gasto de prueba 4',369.00,'2026-02-24','creado',NULL),(5,NULL,'Gasto de prueba 5',357.00,'2026-02-26','creado',NULL),(6,NULL,'Gasto de prueba 6',285.00,'2026-02-18','creado',NULL),(7,NULL,'Gasto de prueba 7',100.00,'2026-03-11','creado',NULL),(8,NULL,'Gasto de prueba 8',500.00,'2026-02-26','creado',NULL),(9,NULL,'Gasto de prueba 9',196.00,'2026-03-07','anulado','prueba 1'),(10,NULL,'Gasto de prueba 10',488.00,'2026-02-21','creado',NULL);
/*!40000 ALTER TABLE `gastos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `grupos_disciplina`
--

DROP TABLE IF EXISTS `grupos_disciplina`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `grupos_disciplina` (
  `id` int NOT NULL AUTO_INCREMENT,
  `disciplina_id` int NOT NULL,
  `entrenador_id` int NOT NULL,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dias_semana` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL,
  `cupo` int NOT NULL DEFAULT '20',
  `estado` enum('activo','inactivo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'activo',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_grupo_disciplina` (`disciplina_id`),
  KEY `idx_grupo_entrenador` (`entrenador_id`),
  CONSTRAINT `fk_grupo_disciplina` FOREIGN KEY (`disciplina_id`) REFERENCES `disciplinas` (`id`),
  CONSTRAINT `fk_grupo_entrenador` FOREIGN KEY (`entrenador_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `grupos_disciplina`
--

LOCK TABLES `grupos_disciplina` WRITE;
/*!40000 ALTER TABLE `grupos_disciplina` DISABLE KEYS */;
INSERT INTO `grupos_disciplina` VALUES (1,2,4,'Mañana','Lun, Mié, Vie','07:00:00','08:00:00',10,'activo','2026-06-30 20:02:49'),(2,2,4,'LOS MAÑANEROS','Lun, Mar, Mié, Jue, Vie, Sáb','08:00:00','09:00:00',20,'activo','2026-07-02 10:57:19');
/*!40000 ALTER TABLE `grupos_disciplina` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inscripciones_grupo`
--

DROP TABLE IF EXISTS `inscripciones_grupo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `inscripciones_grupo` (
  `id` int NOT NULL AUTO_INCREMENT,
  `suscripcion_id` int NOT NULL,
  `grupo_id` int NOT NULL,
  `fecha_asignacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `estado` enum('activa','finalizada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'activa',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_inscripcion_suscripcion` (`suscripcion_id`),
  KEY `idx_inscripcion_grupo` (`grupo_id`),
  CONSTRAINT `fk_inscripcion_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `grupos_disciplina` (`id`),
  CONSTRAINT `fk_inscripcion_suscripcion` FOREIGN KEY (`suscripcion_id`) REFERENCES `suscripciones` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inscripciones_grupo`
--

LOCK TABLES `inscripciones_grupo` WRITE;
/*!40000 ALTER TABLE `inscripciones_grupo` DISABLE KEYS */;
/*!40000 ALTER TABLE `inscripciones_grupo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventario_lotes`
--

DROP TABLE IF EXISTS `inventario_lotes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `inventario_lotes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `producto_id` int NOT NULL,
  `codigo_lote` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  `cantidad_inicial` int NOT NULL,
  `cantidad_actual` int NOT NULL,
  `creado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lotes_producto` (`producto_id`),
  KEY `idx_lotes_vencimiento` (`fecha_vencimiento`,`cantidad_actual`),
  CONSTRAINT `fk_lotes_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventario_lotes`
--

LOCK TABLES `inventario_lotes` WRITE;
/*!40000 ALTER TABLE `inventario_lotes` DISABLE KEYS */;
INSERT INTO `inventario_lotes` VALUES (2,1,'SALDO-INICIAL-1',NULL,15,15,'2026-07-03 09:32:04','2026-07-03 09:32:04'),(3,2,'SALDO-INICIAL-2',NULL,37,37,'2026-07-03 09:32:04','2026-07-03 09:32:04'),(4,3,'SALDO-INICIAL-3',NULL,34,34,'2026-07-03 09:32:04','2026-07-03 09:32:04'),(5,4,'SALDO-INICIAL-4',NULL,85,85,'2026-07-03 09:32:04','2026-07-03 09:32:04'),(6,5,'SALDO-INICIAL-5',NULL,28,28,'2026-07-03 09:32:04','2026-07-03 09:32:04'),(7,6,'SALDO-INICIAL-6',NULL,94,94,'2026-07-03 09:32:04','2026-07-03 09:32:04'),(8,7,'SALDO-INICIAL-7',NULL,13,13,'2026-07-03 09:32:04','2026-07-03 09:32:04'),(9,8,'SALDO-INICIAL-8',NULL,44,44,'2026-07-03 09:32:04','2026-07-03 09:32:04'),(10,9,'SALDO-INICIAL-9',NULL,84,84,'2026-07-03 09:32:04','2026-07-03 09:32:04'),(11,10,'SALDO-INICIAL-10',NULL,58,58,'2026-07-03 09:32:04','2026-07-03 09:32:04');
/*!40000 ALTER TABLE `inventario_lotes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_intentos`
--

DROP TABLE IF EXISTS `login_intentos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `login_intentos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `exitoso` tinyint(1) NOT NULL DEFAULT '0',
  `creado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_email_fecha` (`email`,`creado_en`),
  KEY `idx_login_ip_fecha` (`ip`,`creado_en`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_intentos`
--

LOCK TABLES `login_intentos` WRITE;
/*!40000 ALTER TABLE `login_intentos` DISABLE KEYS */;
/*!40000 ALTER TABLE `login_intentos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `medidas`
--

DROP TABLE IF EXISTS `medidas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `medidas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `socio_id` int NOT NULL,
  `peso` decimal(5,2) DEFAULT NULL,
  `grasa` decimal(5,2) DEFAULT NULL,
  `cintura` decimal(5,2) DEFAULT NULL,
  `brazo` decimal(5,2) DEFAULT NULL,
  `fecha` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `socio_id` (`socio_id`),
  CONSTRAINT `medidas_ibfk_1` FOREIGN KEY (`socio_id`) REFERENCES `socios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `medidas`
--

LOCK TABLES `medidas` WRITE;
/*!40000 ALTER TABLE `medidas` DISABLE KEYS */;
INSERT INTO `medidas` VALUES (1,10,54.00,63.00,90.00,30.00,'2026-06-23'),(2,10,60.00,10.00,80.00,50.00,'2026-06-23'),(3,13,50.00,20.00,90.00,20.00,'2026-06-29'),(4,13,45.00,10.00,80.00,30.00,'2026-06-29');
/*!40000 ALTER TABLE `medidas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `movimientos_inventario`
--

DROP TABLE IF EXISTS `movimientos_inventario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `movimientos_inventario` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `producto_id` int NOT NULL,
  `usuario_id` int DEFAULT NULL,
  `tipo` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cantidad` int NOT NULL,
  `stock_anterior` int NOT NULL,
  `stock_nuevo` int NOT NULL,
  `motivo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `referencia_tipo` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referencia_id` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lote_codigo` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_mov_producto_fecha` (`producto_id`,`creado_en`),
  KEY `idx_mov_fecha` (`creado_en`),
  KEY `fk_mov_usuario` (`usuario_id`),
  CONSTRAINT `fk_mov_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  CONSTRAINT `fk_mov_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `movimientos_inventario`
--

LOCK TABLES `movimientos_inventario` WRITE;
/*!40000 ALTER TABLE `movimientos_inventario` DISABLE KEYS */;
INSERT INTO `movimientos_inventario` VALUES (3,1,NULL,'saldo_inicial',15,0,15,'Saldo existente al activar inventario inteligente','migracion',NULL,NULL,NULL,'2026-07-03 09:32:04'),(4,2,NULL,'saldo_inicial',37,0,37,'Saldo existente al activar inventario inteligente','migracion',NULL,NULL,NULL,'2026-07-03 09:32:04'),(5,3,NULL,'saldo_inicial',34,0,34,'Saldo existente al activar inventario inteligente','migracion',NULL,NULL,NULL,'2026-07-03 09:32:04'),(6,4,NULL,'saldo_inicial',85,0,85,'Saldo existente al activar inventario inteligente','migracion',NULL,NULL,NULL,'2026-07-03 09:32:04'),(7,5,NULL,'saldo_inicial',28,0,28,'Saldo existente al activar inventario inteligente','migracion',NULL,NULL,NULL,'2026-07-03 09:32:04'),(8,6,NULL,'saldo_inicial',94,0,94,'Saldo existente al activar inventario inteligente','migracion',NULL,NULL,NULL,'2026-07-03 09:32:04'),(9,7,NULL,'saldo_inicial',13,0,13,'Saldo existente al activar inventario inteligente','migracion',NULL,NULL,NULL,'2026-07-03 09:32:04'),(10,8,NULL,'saldo_inicial',44,0,44,'Saldo existente al activar inventario inteligente','migracion',NULL,NULL,NULL,'2026-07-03 09:32:04'),(11,9,NULL,'saldo_inicial',84,0,84,'Saldo existente al activar inventario inteligente','migracion',NULL,NULL,NULL,'2026-07-03 09:32:04'),(12,10,NULL,'saldo_inicial',58,0,58,'Saldo existente al activar inventario inteligente','migracion',NULL,NULL,NULL,'2026-07-03 09:32:04');
/*!40000 ALTER TABLE `movimientos_inventario` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pagos_suscripciones`
--

DROP TABLE IF EXISTS `pagos_suscripciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pagos_suscripciones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `suscripcion_id` int NOT NULL,
  `caja_id` int NOT NULL,
  `socio_id` int NOT NULL,
  `cliente_id` int DEFAULT NULL,
  `monto` decimal(10,2) NOT NULL,
  `metodo_pago` enum('efectivo','tarjeta','billetera') NOT NULL DEFAULT 'efectivo',
  `tipo_comprobante` enum('nota','boleta','factura') NOT NULL DEFAULT 'boleta',
  `referencia` varchar(100) DEFAULT NULL,
  `promocion_venta_id` int DEFAULT NULL,
  `fecha_pago` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `estado` enum('pagado','anulado') NOT NULL DEFAULT 'pagado',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_pago_suscripcion` (`suscripcion_id`),
  KEY `idx_pagos_suscripciones_caja` (`caja_id`),
  KEY `idx_pagos_suscripciones_socio` (`socio_id`),
  KEY `idx_pagos_suscripciones_cliente` (`cliente_id`),
  KEY `idx_pago_promocion_venta` (`promocion_venta_id`),
  CONSTRAINT `fk_pago_caja` FOREIGN KEY (`caja_id`) REFERENCES `cajas` (`id`),
  CONSTRAINT `fk_pago_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pago_promocion_venta` FOREIGN KEY (`promocion_venta_id`) REFERENCES `promocion_ventas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pago_socio` FOREIGN KEY (`socio_id`) REFERENCES `socios` (`id`),
  CONSTRAINT `fk_pago_suscripcion` FOREIGN KEY (`suscripcion_id`) REFERENCES `suscripciones` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pagos_suscripciones`
--

LOCK TABLES `pagos_suscripciones` WRITE;
/*!40000 ALTER TABLE `pagos_suscripciones` DISABLE KEYS */;
INSERT INTO `pagos_suscripciones` VALUES (7,26,8,10,10,122.00,'efectivo','boleta',NULL,NULL,'2026-07-01 10:23:09','pagado'),(14,35,11,4,4,50.00,'efectivo','boleta',NULL,3,'2026-07-04 07:27:15','pagado'),(15,36,11,9,4,50.00,'efectivo','boleta',NULL,3,'2026-07-04 07:27:15','pagado'),(16,37,11,7,4,50.00,'efectivo','boleta',NULL,3,'2026-07-04 07:27:15','pagado'),(17,38,11,1,1,50.00,'efectivo','boleta',NULL,4,'2026-07-04 07:27:34','pagado'),(18,39,11,2,1,50.00,'efectivo','boleta',NULL,4,'2026-07-04 07:27:34','pagado'),(19,40,11,3,1,50.00,'efectivo','boleta',NULL,4,'2026-07-04 07:27:34','pagado');
/*!40000 ALTER TABLE `pagos_suscripciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `planes`
--

DROP TABLE IF EXISTS `planes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `planes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `disciplina_id` int DEFAULT NULL,
  `nombre` varchar(50) NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  `duracion_dias` int NOT NULL,
  `duracion_cantidad` int NOT NULL DEFAULT '1',
  `duracion_unidad` enum('dias','semanas','meses','anios') NOT NULL DEFAULT 'dias',
  `controla_clases` tinyint(1) NOT NULL DEFAULT '0',
  `clases_incluidas` int DEFAULT NULL,
  `descripcion` text,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  PRIMARY KEY (`id`),
  KEY `fk_plan_disciplina` (`disciplina_id`),
  CONSTRAINT `fk_plan_disciplina` FOREIGN KEY (`disciplina_id`) REFERENCES `disciplinas` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `planes`
--

LOCK TABLES `planes` WRITE;
/*!40000 ALTER TABLE `planes` DISABLE KEYS */;
INSERT INTO `planes` VALUES (1,1,'Plan Dummy 1',194.00,311,311,'dias',0,NULL,'Descripción del plan 1','activo'),(2,1,'Plan Dummy 2',162.00,37,37,'dias',0,NULL,'Descripción del plan 2','activo'),(3,1,'Plan Dummy 3',109.00,46,46,'dias',0,NULL,'Descripción del plan 3','activo'),(4,1,'Plan Dummy 4',256.00,195,195,'dias',0,NULL,'Descripción del plan 4','activo'),(5,1,'Plan Dummy 5',77.00,128,128,'dias',0,NULL,'Descripción del plan 5','activo'),(6,1,'Plan Dummy 6',148.00,324,324,'dias',0,NULL,'Descripción del plan 6','activo'),(7,1,'Plan Dummy 7',122.00,44,44,'dias',0,NULL,'Descripción del plan 7','activo'),(8,1,'Plan Dummy 8',203.00,127,127,'dias',0,NULL,'Descripción del plan 8','activo'),(9,1,'Plan Dummy 9',224.00,283,283,'dias',0,NULL,'Descripción del plan 9','activo'),(10,1,'Plan Dummy 10',231.00,219,219,'dias',0,NULL,'Descripción del plan 10','activo'),(21,1,'INTERDIARIO',60.00,30,1,'meses',1,13,'','activo');
/*!40000 ALTER TABLE `planes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `productos`
--

DROP TABLE IF EXISTS `productos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `productos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `categoria_id` int NOT NULL,
  `codigo` varchar(50) DEFAULT NULL,
  `nombre` varchar(150) NOT NULL,
  `tipo_item` enum('producto','servicio') NOT NULL DEFAULT 'producto',
  `controla_stock` tinyint(1) NOT NULL DEFAULT '1',
  `precio_compra` decimal(10,2) NOT NULL,
  `precio_venta` decimal(10,2) NOT NULL,
  `stock` int DEFAULT '0',
  `stock_minimo` int NOT NULL DEFAULT '5',
  `foto` varchar(255) DEFAULT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  PRIMARY KEY (`id`),
  KEY `categoria_id` (`categoria_id`),
  CONSTRAINT `productos_ibfk_1` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `productos`
--

LOCK TABLES `productos` WRITE;
/*!40000 ALTER TABLE `productos` DISABLE KEYS */;
INSERT INTO `productos` VALUES (1,1,'PROD-001','Producto Prueba 1','producto',1,26.00,49.00,15,5,NULL,'activo'),(2,1,'PROD-002','Producto Prueba 2','producto',1,28.00,52.00,37,5,NULL,'activo'),(3,1,'PROD-003','Producto Prueba 3','producto',1,45.00,68.00,34,5,NULL,'activo'),(4,2,'PROD-004','Producto Prueba 4','producto',1,39.00,57.00,85,5,NULL,'activo'),(5,1,'PROD-005','Producto Prueba 5','producto',1,48.00,69.00,28,5,NULL,'activo'),(6,2,'PROD-006','Producto Prueba 6','producto',1,15.00,40.00,94,5,NULL,'activo'),(7,3,'PROD-007','Producto Prueba 7','producto',1,17.00,34.00,13,5,NULL,'activo'),(8,1,'PROD-008','Producto Prueba 8','producto',1,26.00,52.00,44,5,NULL,'activo'),(9,3,'PROD-009','Producto Prueba 9','producto',1,30.00,54.00,84,5,NULL,'activo'),(10,1,'PROD-0010','Producto Prueba 10','producto',1,12.00,29.00,58,5,NULL,'activo'),(11,4,'','Batidos de leche con mago','servicio',0,0.00,10.00,0,5,'','activo');
/*!40000 ALTER TABLE `productos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `promocion_venta_beneficiarios`
--

DROP TABLE IF EXISTS `promocion_venta_beneficiarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `promocion_venta_beneficiarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `promocion_venta_id` int NOT NULL,
  `socio_id` int NOT NULL,
  `suscripcion_id` int NOT NULL,
  `monto_asignado` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_promo_venta_socio` (`promocion_venta_id`,`socio_id`),
  UNIQUE KEY `uq_promo_venta_suscripcion` (`suscripcion_id`),
  KEY `fk_promo_beneficiario_socio` (`socio_id`),
  CONSTRAINT `fk_promo_beneficiario_socio` FOREIGN KEY (`socio_id`) REFERENCES `socios` (`id`),
  CONSTRAINT `fk_promo_beneficiario_suscripcion` FOREIGN KEY (`suscripcion_id`) REFERENCES `suscripciones` (`id`),
  CONSTRAINT `fk_promo_beneficiario_venta` FOREIGN KEY (`promocion_venta_id`) REFERENCES `promocion_ventas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `promocion_venta_beneficiarios`
--

LOCK TABLES `promocion_venta_beneficiarios` WRITE;
/*!40000 ALTER TABLE `promocion_venta_beneficiarios` DISABLE KEYS */;
INSERT INTO `promocion_venta_beneficiarios` VALUES (7,3,4,35,50.00),(8,3,9,36,50.00),(9,3,7,37,50.00),(10,4,1,38,50.00),(11,4,2,39,50.00),(12,4,3,40,50.00);
/*!40000 ALTER TABLE `promocion_venta_beneficiarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `promocion_ventas`
--

DROP TABLE IF EXISTS `promocion_ventas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `promocion_ventas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `promocion_id` int NOT NULL,
  `caja_id` int NOT NULL,
  `cliente_id` int DEFAULT NULL,
  `pagador_socio_id` int NOT NULL,
  `monto_total` decimal(10,2) NOT NULL,
  `metodo_pago` enum('efectivo','tarjeta','billetera') COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_comprobante` enum('nota','boleta','factura') COLLATE utf8mb4_unicode_ci NOT NULL,
  `referencia` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `registrado_por` int DEFAULT NULL,
  `fecha_venta` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `estado` enum('pagado','anulado') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pagado',
  PRIMARY KEY (`id`),
  KEY `idx_promo_venta_fecha` (`fecha_venta`),
  KEY `idx_promo_venta_caja` (`caja_id`),
  KEY `fk_promo_venta_promocion` (`promocion_id`),
  KEY `fk_promo_venta_cliente` (`cliente_id`),
  KEY `fk_promo_venta_pagador` (`pagador_socio_id`),
  KEY `fk_promo_venta_usuario` (`registrado_por`),
  CONSTRAINT `fk_promo_venta_caja` FOREIGN KEY (`caja_id`) REFERENCES `cajas` (`id`),
  CONSTRAINT `fk_promo_venta_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_promo_venta_pagador` FOREIGN KEY (`pagador_socio_id`) REFERENCES `socios` (`id`),
  CONSTRAINT `fk_promo_venta_promocion` FOREIGN KEY (`promocion_id`) REFERENCES `promociones` (`id`),
  CONSTRAINT `fk_promo_venta_usuario` FOREIGN KEY (`registrado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `promocion_ventas`
--

LOCK TABLES `promocion_ventas` WRITE;
/*!40000 ALTER TABLE `promocion_ventas` DISABLE KEYS */;
INSERT INTO `promocion_ventas` VALUES (3,2,11,4,4,150.00,'efectivo','boleta',NULL,1,'2026-07-04 07:27:15','pagado'),(4,2,11,1,1,150.00,'efectivo','boleta',NULL,1,'2026-07-04 07:27:34','pagado');
/*!40000 ALTER TABLE `promocion_ventas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `promociones`
--

DROP TABLE IF EXISTS `promociones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `promociones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `plan_id` int NOT NULL,
  `nombre` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `precio_total` decimal(10,2) NOT NULL,
  `cantidad_beneficiarios` smallint unsigned NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `descripcion` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('activo','inactivo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'activo',
  `creado_por` int DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_promocion_vigencia` (`estado`,`fecha_inicio`,`fecha_fin`),
  KEY `fk_promocion_plan` (`plan_id`),
  KEY `fk_promocion_usuario` (`creado_por`),
  CONSTRAINT `fk_promocion_plan` FOREIGN KEY (`plan_id`) REFERENCES `planes` (`id`),
  CONSTRAINT `fk_promocion_usuario` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `promociones`
--

LOCK TABLES `promociones` WRITE;
/*!40000 ALTER TABLE `promociones` DISABLE KEYS */;
INSERT INTO `promociones` VALUES (2,5,'promo fiestas pratias',150.00,3,'2026-07-04','2026-07-31','la mejo r','activo',1,'2026-07-04 07:25:57','2026-07-04 07:26:06');
/*!40000 ALTER TABLE `promociones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rutinas`
--

DROP TABLE IF EXISTS `rutinas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rutinas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `socio_id` int NOT NULL,
  `dia1` text,
  `dia2` text,
  `dia3` text,
  `dia4` text,
  `dia5` text,
  `dia6` text,
  `dia7` text,
  `observaciones` text,
  `fecha_asignacion` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `socio_id` (`socio_id`),
  CONSTRAINT `rutinas_ibfk_1` FOREIGN KEY (`socio_id`) REFERENCES `socios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rutinas`
--

LOCK TABLES `rutinas` WRITE;
/*!40000 ALTER TABLE `rutinas` DISABLE KEYS */;
INSERT INTO `rutinas` VALUES (1,10,'pres blanca ','','','','','',NULL,'','2026-06-23 07:51:29');
/*!40000 ALTER TABLE `rutinas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `socio_clientes`
--

DROP TABLE IF EXISTS `socio_clientes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `socio_clientes` (
  `socio_id` int NOT NULL,
  `cliente_id` int NOT NULL,
  `es_principal` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`socio_id`,`cliente_id`),
  KEY `idx_socio_clientes_cliente` (`cliente_id`),
  CONSTRAINT `fk_socio_clientes_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_socio_clientes_socio` FOREIGN KEY (`socio_id`) REFERENCES `socios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `socio_clientes`
--

LOCK TABLES `socio_clientes` WRITE;
/*!40000 ALTER TABLE `socio_clientes` DISABLE KEYS */;
INSERT INTO `socio_clientes` VALUES (1,1,1,'2026-06-28 21:34:18'),(2,2,1,'2026-06-28 21:34:18'),(3,3,1,'2026-06-28 21:34:18'),(4,4,1,'2026-06-28 21:34:18'),(5,5,1,'2026-06-28 21:34:18'),(6,6,1,'2026-06-28 21:34:18'),(7,7,1,'2026-06-28 21:34:18'),(8,8,1,'2026-06-28 21:34:18'),(9,9,1,'2026-06-28 21:34:18'),(10,10,1,'2026-06-28 21:34:18'),(13,29,1,'2026-06-29 17:18:37');
/*!40000 ALTER TABLE `socio_clientes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `socios`
--

DROP TABLE IF EXISTS `socios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `socios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `dni` varchar(20) NOT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `whatsapp_api_key` varchar(50) DEFAULT NULL,
  `fecha_registro` datetime DEFAULT CURRENT_TIMESTAMP,
  `estado` enum('activo','inactivo','pendiente') DEFAULT 'activo',
  `foto` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dni` (`dni`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `socios`
--

LOCK TABLES `socios` WRITE;
/*!40000 ALTER TABLE `socios` DISABLE KEYS */;
INSERT INTO `socios` VALUES (1,'Socio Prueba 1','88880001',NULL,'socio1@test.com','999888771',NULL,'2026-03-15 08:41:54','activo',NULL),(2,'Socio Prueba 2','88880002',NULL,'socio2@test.com','999888772',NULL,'2026-03-15 08:41:54','activo',NULL),(3,'Socio Prueba 3','88880003',NULL,'socio3@test.com','999888773',NULL,'2026-03-15 08:41:54','activo',NULL),(4,'Socio Prueba 4','88880004',NULL,'socio4@test.com','999888774',NULL,'2026-03-15 08:41:54','activo',NULL),(5,'Socio Prueba 5','88880005',NULL,'socio5@test.com','999888775',NULL,'2026-03-15 08:41:54','activo',NULL),(6,'Socio Prueba 6','88880006',NULL,'socio6@test.com','999888776',NULL,'2026-03-15 08:41:54','activo',NULL),(7,'Socio Prueba 7','88880007',NULL,'socio7@test.com','999888777',NULL,'2026-03-15 08:41:54','activo',NULL),(8,'Socio Prueba 8','88880008',NULL,'socio8@test.com','999888778',NULL,'2026-03-15 08:41:54','activo',NULL),(9,'Socio Prueba 9','88880009',NULL,'socio9@test.com','999888779',NULL,'2026-03-15 08:41:54','activo',NULL),(10,'Socio Prueba 10','88880010',NULL,'socio10@test.com','9998887710',NULL,'2026-03-15 08:41:54','activo',NULL),(13,'BUSTAMANTE SABOYA, THALIA','75622402',NULL,'lagosfitadmi@gmail.com','981194188',NULL,'2026-06-29 17:18:37','activo',NULL);
/*!40000 ALTER TABLE `socios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `suscripciones`
--

DROP TABLE IF EXISTS `suscripciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `suscripciones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `socio_id` int DEFAULT NULL,
  `plan_id` int DEFAULT NULL,
  `fecha_inicio` date DEFAULT NULL,
  `fecha_fin` date DEFAULT NULL,
  `estado` enum('pendiente','activa','congelada','vencida') NOT NULL DEFAULT 'pendiente',
  `duracion_cantidad` int NOT NULL DEFAULT '1',
  `duracion_unidad` enum('dias','semanas','meses','anios') NOT NULL DEFAULT 'dias',
  `clases_incluidas` int DEFAULT NULL,
  `clases_usadas` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `socio_id` (`socio_id`),
  KEY `plan_id` (`plan_id`),
  CONSTRAINT `suscripciones_ibfk_1` FOREIGN KEY (`socio_id`) REFERENCES `socios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `suscripciones_ibfk_2` FOREIGN KEY (`plan_id`) REFERENCES `planes` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `suscripciones`
--

LOCK TABLES `suscripciones` WRITE;
/*!40000 ALTER TABLE `suscripciones` DISABLE KEYS */;
INSERT INTO `suscripciones` VALUES (1,1,8,'2026-01-16','2026-02-15','vencida',127,'dias',NULL,0),(2,2,4,'2026-02-08','2026-03-10','vencida',195,'dias',NULL,0),(3,3,1,'2026-03-05','2026-04-04','vencida',311,'dias',NULL,0),(4,4,3,'2026-02-15','2026-03-17','vencida',46,'dias',NULL,0),(5,5,1,'2026-02-17','2026-03-19','vencida',311,'dias',NULL,0),(6,6,10,'2026-03-09','2026-04-08','vencida',219,'dias',NULL,0),(7,7,2,'2026-02-10','2026-03-12','vencida',37,'dias',NULL,0),(8,8,10,'2026-02-23','2026-03-25','vencida',219,'dias',NULL,0),(9,9,7,'2026-01-26','2026-02-25','vencida',44,'dias',NULL,0),(10,10,1,'2026-02-28','2026-03-30','vencida',311,'dias',NULL,0),(26,10,7,'2026-07-02','2026-08-14','activa',44,'dias',NULL,0),(35,4,5,NULL,NULL,'pendiente',128,'dias',NULL,0),(36,9,5,NULL,NULL,'pendiente',128,'dias',NULL,0),(37,7,5,NULL,NULL,'pendiente',128,'dias',NULL,0),(38,1,5,NULL,NULL,'pendiente',128,'dias',NULL,0),(39,2,5,NULL,NULL,'pendiente',128,'dias',NULL,0),(40,3,5,NULL,NULL,'pendiente',128,'dias',NULL,0);
/*!40000 ALTER TABLE `suscripciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `dni` varchar(8) DEFAULT NULL,
  `nombre` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `rol` enum('admin','recepcionista','entrenador') DEFAULT 'recepcionista',
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `uk_usuarios_dni` (`dni`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES (1,NULL,'Administrador','admin@gym.com','$2y$10$8lmGJQ1fPMX3uFkt0q1V1.WnXmYSRMb3hZRPneAUtnfxkD5L5vsC2','admin','activo'),(3,NULL,'Vendedor Turno Mañana','recepcion@gym.com','$2y$10$jQ6AjA3SOAf6YVcG5XHlhu1UMWKHxMhcttCLW250rCbHmbHffOjYa','recepcionista','activo'),(4,NULL,'ENTRENADOR 1','entrenador@gym.com','$2y$10$7CBhV9sSpY8rH17U0V/j3OvPtAGmCnVEmPhYa5Htub47dNoTW5kZy','entrenador','activo'),(7,'27419358','PERALTA TONGO, JOSE PASION','albert62748f@outlook.com','$2y$10$YftL85Yej3vYryNQkFVm/Of98uAZefL8EPdTG5mNlccLlenBoKjbi','recepcionista','activo');
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ventas`
--

DROP TABLE IF EXISTS `ventas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ventas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `caja_id` int NOT NULL,
  `socio_id` int DEFAULT NULL,
  `cliente_id` int DEFAULT NULL,
  `total` decimal(10,2) NOT NULL,
  `descuento` decimal(10,2) NOT NULL DEFAULT '0.00',
  `metodo_pago` enum('efectivo','tarjeta','billetera') NOT NULL DEFAULT 'efectivo',
  `tipo_comprobante` enum('nota','boleta','factura') NOT NULL DEFAULT 'boleta',
  `referencia_pago` varchar(100) DEFAULT NULL,
  `informacion_adicional` varchar(500) DEFAULT NULL,
  `efectivo_recibido` decimal(10,2) DEFAULT NULL,
  `vuelto` decimal(10,2) DEFAULT NULL,
  `fecha` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `caja_id` (`caja_id`),
  KEY `socio_id` (`socio_id`),
  KEY `idx_ventas_cliente_id` (`cliente_id`),
  CONSTRAINT `fk_ventas_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `ventas_ibfk_1` FOREIGN KEY (`caja_id`) REFERENCES `cajas` (`id`),
  CONSTRAINT `ventas_ibfk_2` FOREIGN KEY (`socio_id`) REFERENCES `socios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ventas`
--

LOCK TABLES `ventas` WRITE;
/*!40000 ALTER TABLE `ventas` DISABLE KEYS */;
/*!40000 ALTER TABLE `ventas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'gym_system'
--

--
-- Dumping routines for database 'gym_system'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-08-03 22:40:29
