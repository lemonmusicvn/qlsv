/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.16-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: qlsv_db
-- ------------------------------------------------------
-- Server version	10.11.16-MariaDB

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
-- Current Database: `qlsv_db`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `qlsv_db` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `qlsv_db`;

--
-- Table structure for table `diem`
--

DROP TABLE IF EXISTS `diem`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `diem` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ma_sv` varchar(10) NOT NULL,
  `ma_mh` varchar(10) NOT NULL,
  `hoc_ky` varchar(10) NOT NULL,
  `diem_chuyen_can` decimal(4,2) DEFAULT NULL CHECK (`diem_chuyen_can` between 0 and 10),
  `diem_giua_ky` decimal(4,2) DEFAULT NULL CHECK (`diem_giua_ky` between 0 and 10),
  `diem_cuoi_ky` decimal(4,2) DEFAULT NULL CHECK (`diem_cuoi_ky` between 0 and 10),
  `diem_tong` decimal(4,2) GENERATED ALWAYS AS (round(`diem_chuyen_can` * 0.1 + `diem_giua_ky` * 0.3 + `diem_cuoi_ky` * 0.6,2)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ma_sv` (`ma_sv`,`ma_mh`,`hoc_ky`),
  KEY `ma_mh` (`ma_mh`),
  CONSTRAINT `diem_ibfk_1` FOREIGN KEY (`ma_sv`) REFERENCES `sinhvien` (`ma_sv`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `diem_ibfk_2` FOREIGN KEY (`ma_mh`) REFERENCES `mon_hoc` (`ma_mh`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `diem`
--

LOCK TABLES `diem` WRITE;
/*!40000 ALTER TABLE `diem` DISABLE KEYS */;
INSERT INTO `diem` VALUES
(1,'SV001','LTW','2025-1',10.00,8.50,9.00,8.95),
(2,'SV001','CSDL','2025-1',9.00,7.00,8.00,7.80),
(3,'SV001','TA1','2025-1',8.00,6.00,7.00,6.80),
(4,'SV002','LTW','2025-1',9.00,6.00,5.50,6.00),
(5,'SV002','CSDL','2025-1',8.00,4.00,3.00,3.80),
(6,'SV003','LTW','2025-1',7.00,5.00,2.50,3.70),
(7,'SV003','CSDL','2025-1',6.00,3.50,3.00,3.45),
(8,'SV004','LTW','2025-1',10.00,9.00,9.50,9.40),
(9,'SV004','CTDL','2025-1',10.00,8.00,8.50,8.50),
(10,'SV005','CTDL','2025-1',8.00,7.00,6.50,6.80),
(11,'SV006','NLKT','2025-1',9.00,7.50,8.00,7.95),
(12,'SV006','TA1','2025-1',10.00,8.00,9.00,8.80),
(13,'SV007','NLKT','2025-1',7.00,5.00,6.00,5.80),
(14,'SV001','CTDL','2025-2',9.00,8.00,8.50,8.40),
(15,'SV002','CSDL','2025-2',9.00,6.00,6.50,6.60);
/*!40000 ALTER TABLE `diem` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `email_log`
--

DROP TABLE IF EXISTS `email_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `email_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ma_sv` varchar(10) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `tieu_de` varchar(200) NOT NULL,
  `hoc_ky` varchar(10) DEFAULT NULL,
  `trang_thai` enum('thanh_cong','that_bai') NOT NULL,
  `loi` varchar(500) DEFAULT NULL,
  `gui_boi` varchar(50) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ma_sv` (`ma_sv`,`hoc_ky`),
  CONSTRAINT `email_log_ibfk_1` FOREIGN KEY (`ma_sv`) REFERENCES `sinhvien` (`ma_sv`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `email_log`
--

LOCK TABLES `email_log` WRITE;
/*!40000 ALTER TABLE `email_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `email_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lop`
--

DROP TABLE IF EXISTS `lop`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `lop` (
  `ma_lop` varchar(10) NOT NULL,
  `ten_lop` varchar(100) NOT NULL,
  `nganh` varchar(100) NOT NULL,
  `nam_nhap_hoc` int(11) NOT NULL,
  PRIMARY KEY (`ma_lop`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lop`
--

LOCK TABLES `lop` WRITE;
/*!40000 ALTER TABLE `lop` DISABLE KEYS */;
INSERT INTO `lop` VALUES
('CNTT01','Công nghệ thông tin 01','Công nghệ thông tin',2023),
('CNTT02','Công nghệ thông tin 02','Công nghệ thông tin',2023),
('KT01','Kế toán 01','Kế toán',2024);
/*!40000 ALTER TABLE `lop` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mon_hoc`
--

DROP TABLE IF EXISTS `mon_hoc`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mon_hoc` (
  `ma_mh` varchar(10) NOT NULL,
  `ten_mh` varchar(100) NOT NULL,
  `so_tin_chi` int(11) NOT NULL CHECK (`so_tin_chi` between 1 and 10),
  PRIMARY KEY (`ma_mh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mon_hoc`
--

LOCK TABLES `mon_hoc` WRITE;
/*!40000 ALTER TABLE `mon_hoc` DISABLE KEYS */;
INSERT INTO `mon_hoc` VALUES
('CSDL','Cơ sở dữ liệu',3),
('CTDL','Cấu trúc dữ liệu và GT',4),
('LTW','Lập trình Web',3),
('NLKT','Nguyên lý kế toán',3),
('TA1','Tiếng Anh 1',2);
/*!40000 ALTER TABLE `mon_hoc` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sinhvien`
--

DROP TABLE IF EXISTS `sinhvien`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sinhvien` (
  `ma_sv` varchar(10) NOT NULL,
  `ho_ten` varchar(100) NOT NULL,
  `ngay_sinh` date DEFAULT NULL,
  `gioi_tinh` enum('Nam','Nữ','Khác') NOT NULL DEFAULT 'Nam',
  `email` varchar(100) NOT NULL,
  `so_dt` varchar(15) DEFAULT NULL,
  `dia_chi` varchar(200) DEFAULT NULL,
  `ma_lop` varchar(10) NOT NULL,
  PRIMARY KEY (`ma_sv`),
  UNIQUE KEY `email` (`email`),
  KEY `ma_lop` (`ma_lop`),
  CONSTRAINT `sinhvien_ibfk_1` FOREIGN KEY (`ma_lop`) REFERENCES `lop` (`ma_lop`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sinhvien`
--

LOCK TABLES `sinhvien` WRITE;
/*!40000 ALTER TABLE `sinhvien` DISABLE KEYS */;
INSERT INTO `sinhvien` VALUES
('SV001','Nguyễn Văn Lan','2005-03-12','Nữ','an.nv@example.com','0901000001','Hà Nội','CNTT01'),
('SV002','Trần Thị Bình','2005-07-25','Nữ','binh.tt@example.com','0901000002','Hải Phòng','CNTT01'),
('SV003','Lê Hoàng Cường','2005-01-08','Nam','cuong.lh@example.com','0901000003','Nam Định','CNTT01'),
('SV004','Phạm Thu Dung','2005-11-30','Nữ','dung.pt@example.com','0901000004','Hà Nội','CNTT02'),
('SV005','Hoàng Minh Đức','2005-05-17','Nam','duc.hm@example.com','0901000005','Thái Bình','CNTT02'),
('SV006','Vũ Ngọc Hà','2006-02-14','Nữ','ha.vn@example.com','0901000006','Bắc Ninh','KT01'),
('SV007','Đặng Quốc Huy','2006-09-03','Nam','huy.dq@example.com','0901000007','Hưng Yên','KT01');
/*!40000 ALTER TABLE `sinhvien` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `taikhoan`
--

DROP TABLE IF EXISTS `taikhoan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `taikhoan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','sinhvien') NOT NULL DEFAULT 'sinhvien',
  `ma_sv` varchar(10) DEFAULT NULL,
  `doi_mat_khau` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `ma_sv` (`ma_sv`),
  CONSTRAINT `taikhoan_ibfk_1` FOREIGN KEY (`ma_sv`) REFERENCES `sinhvien` (`ma_sv`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `taikhoan`
--

LOCK TABLES `taikhoan` WRITE;
/*!40000 ALTER TABLE `taikhoan` DISABLE KEYS */;
INSERT INTO `taikhoan` VALUES
(1,'admin','$2y$10$0UnZy6A4k1F7zWBarHE5i.noYEPOReKWooE.oB9qo.SbFzhO0xJ6e','admin',NULL,0,'2026-11-04 09:47:42'),
(2,'SV001','$2y$10$XWrHP0C/gBr9w9Rn3co3CeyXzB13aj7gN/C.bSk23NNQ7POqvydfG','sinhvien','SV001',1,'2026-11-04 09:47:42'),
(3,'SV002','$2y$10$XWrHP0C/gBr9w9Rn3co3CeyXzB13aj7gN/C.bSk23NNQ7POqvydfG','sinhvien','SV002',1,'2026-11-04 09:47:42'),
(4,'SV003','$2y$10$XWrHP0C/gBr9w9Rn3co3CeyXzB13aj7gN/C.bSk23NNQ7POqvydfG','sinhvien','SV003',1,'2026-11-04 09:47:42'),
(5,'SV004','$2y$10$XWrHP0C/gBr9w9Rn3co3CeyXzB13aj7gN/C.bSk23NNQ7POqvydfG','sinhvien','SV004',1,'2026-11-04 09:47:42'),
(6,'SV005','$2y$10$XWrHP0C/gBr9w9Rn3co3CeyXzB13aj7gN/C.bSk23NNQ7POqvydfG','sinhvien','SV005',1,'2026-11-04 09:47:42'),
(7,'SV006','$2y$10$XWrHP0C/gBr9w9Rn3co3CeyXzB13aj7gN/C.bSk23NNQ7POqvydfG','sinhvien','SV006',1,'2026-11-04 09:47:42'),
(8,'SV007','$2y$10$XWrHP0C/gBr9w9Rn3co3CeyXzB13aj7gN/C.bSk23NNQ7POqvydfG','sinhvien','SV007',1,'2026-11-04 09:47:42');
/*!40000 ALTER TABLE `taikhoan` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-17  2:41:15
