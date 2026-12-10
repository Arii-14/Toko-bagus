/* Toko Bagus - database (seed otomatis) */
CREATE DATABASE IF NOT EXISTS tokobagus CHARACTER SET utf8mb4;
USE tokobagus;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kategori` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(40) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nama` (`nama`)
) ENGINE=InnoDB AUTO_INCREMENT=182 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `kategori` VALUES (4,'Kebutuhan Diri & Kebersihan'),(3,'Minuman atau Minuman'),(5,'Permainan'),(2,'Rokok'),(1,'Sembako');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pengaturan` (
  `k` varchar(30) NOT NULL,
  `v` text DEFAULT NULL,
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `pengaturan` VALUES ('alamat','Medan Percut, Kec. Percut Sei Tuan, Sumatera Utara'),('jam_buka','06:30'),('jam_tutup','22:00'),('mig_foto_produk','4'),('mig_isi_dus','1'),('mig_kategori','1'),('mig_mie_sembako','1'),('mig_satuan','1'),('min_antar_qty','20'),('nama_toko','Toko Bagus'),('qris_gambar','uploads/qris-26fde217ad29.jpg'),('refund_hari','3'),('status_toko','Buka'),('wa','6281279210309');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `produk` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(120) DEFAULT NULL,
  `kategori` varchar(40) DEFAULT NULL,
  `harga_beli` int(11) DEFAULT NULL,
  `harga_jual` int(11) DEFAULT NULL,
  `isi_per_dus` int(11) DEFAULT 1,
  `stok` int(11) DEFAULT 0,
  `gambar` varchar(120) DEFAULT NULL,
  `satuan` varchar(15) NOT NULL DEFAULT 'pcs',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=136 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `produk` VALUES (2,'Indomie Rasa Kari Ayam','Sembako',116500,3000,33,99,'p2-1793080346.jpg','pcs'),(3,'Mie Gaga 100 Kuah Soto','Sembako',116500,3000,39,117,'p3-1793083741.jpg','pcs'),(4,'Indomie Rasa Ayam Geprek','Sembako',116500,3000,39,117,'p4-1793080086.jpg','pcs'),(6,'Mie Sedaap Rasa Kari Ayam Special','Sembako',108000,3000,36,108,'p6-1793087122.jpg','pcs'),(7,'Mie Sedaap Rasa Soto','Sembako',108000,3000,36,108,'p7-1793087416.jpg','pcs'),(8,'Mie Sedaap Goreng','Sembako',113000,3000,38,114,'p8-1793086541.jpg','pcs'),(9,'Mie Sedaap Goreng Davina','Sembako',115000,3000,38,114,'p9-1793086854.jpg','pcs'),(10,'Mie Sedaap Korean Spicy Chicken','Sembako',115000,3000,38,114,'p10-1793087058.jpg','pcs'),(11,'Mie Sedaap Korean Spicy Soup','Sembako',115000,3000,38,114,'p11-1793087216.jpg','pcs'),(12,'Mie Sedaap Singapore Spicy Laksa','Sembako',115000,3000,38,114,'p12-1793087286.jpg','pcs'),(13,'Mie Gaga 100 Goreng','Sembako',113000,3000,38,114,'p13-1793083598.jpg','pcs'),(14,'Indomie Soto Medan','Sembako',111500,3000,37,111,'p14-1793080519.jpg','pcs'),(15,'Sukses\'s Rasa Kari Ayam','Sembako',84000,4000,21,63,'p15-1793088106.jpg','pcs'),(16,'Sukses\'s Rasa Ayam Kremes','Sembako',86000,4000,22,66,'p16-1793087757.jpg','pcs'),(17,'Sukses\'s Mi Goreng Aceh','Sembako',86000,4000,22,66,'p17-1793087548.jpg','pcs'),(18,'Sukses\'s Rasa Ayam Geprek','Sembako',86000,4000,22,66,'p18-1793087650.jpg','pcs'),(19,'Ekonomi Rasa Soto Ayam','Sembako',46000,1500,31,93,'p19-1793079889.jpeg','pcs'),(20,'Ekonomi Goreng','Sembako',54000,1500,36,108,'p20-1793078739.jpg','pcs'),(21,'Indomie Kuah Rasa Ayam Barang','Sembako',47000,3000,47,141,'p21-1793080441.jpg','pcs'),(22,'Indomie Goreng','Sembako',54000,3000,36,108,'p22-1793080221.jpg','pcs'),(23,'Cheriami Rasa Kaldu Ayam','Sembako',36000,1000,36,108,'p23-1793083102.jpeg','pcs'),(27,'SuperMie Rasa Kaldu Ayam','Sembako',59000,2000,24,72,'p27-1793087814.jpg','pcs'),(28,'MinyaKita 1 Liter','Sembako',204000,17000,12,36,'p28-1793083811.jpg','pcs'),(29,'MinyaKita 2 Liter','Sembako',198000,33000,6,18,'p29-1793083833.jpg','pcs'),(30,'Telepon Cream Kecil','Sembako',55000,3000,18,54,'p30-1793088267.jpg','pcs'),(31,'Telepon Cream Sedang','Sembako',148000,8000,18,54,'p31-1793088336.jpg','pcs'),(32,'Telepon Cream Besar','Sembako',175000,30000,6,18,'p32-1793088249.jpg','pcs'),(33,'Tepung Segitiga Biru 1kg','Sembako',159000,13000,11,22,'p33-1793088613.jpg','pcs'),(34,'Tepung Segitiga Biru 500gr','Sembako',100000,6500,15,30,'p34-1793088560.jpg','pcs'),(35,'Gudang Garam Merah 16','Rokok',195000,19500,10,30,'p35-1793080135.jpeg','pcs'),(36,'Gudang Garam Merah 12','Rokok',165000,16500,10,40,'p36-1793084003.jpg','pcs'),(37,'Surya 16','Rokok',360000,36000,10,40,'p37-1793088225.jpg','pcs'),(38,'Surya 12','Rokok',270000,27000,10,20,'p38-1793088202.jpg','pcs'),(39,'Bosco','Rokok',104000,10000,10,20,'p39-1793077799.jpg','pcs'),(40,'Gudang Garam Filter','Rokok',270000,27000,10,40,'p40-1793079923.jpg','pcs'),(41,'Sampoerna Mild 16','Rokok',363000,36000,10,40,'p41-1793085873.jpeg','pcs'),(42,'Sampoerna Mild 12','Rokok',263000,27000,10,20,'p42-1793084626.jpeg','pcs'),(43,'Sampoerna Mild Menthol Burst','Rokok',165000,16500,10,20,'p43-1793084496.jpg','pcs'),(44,'Sampoerna Prima','Rokok',165000,16500,10,20,'p44-1793086970.jpeg','pcs'),(45,'Magnum Filter','Rokok',245000,24000,10,40,'p45-1793082319.jpeg','pcs'),(46,'Magnum Kretek','Rokok',176000,15000,10,40,'p46-1793082346.jpeg','pcs'),(47,'DJI Sam Soe Kuning','Rokok',205000,20500,10,30,'p47-1793086601.jpeg','pcs'),(48,'DJI Sam Soe Maestro','Rokok',198000,20000,10,30,'p48-1793086139.jpeg','pcs'),(49,'DJI Sam Soe Super Premium','Rokok',226000,23000,10,30,'p49-1793086323.jpg','pcs'),(50,'Marlboro 20','Rokok',403000,40000,10,30,'p50-1793083322.jpeg','pcs'),(51,'Marlboro 12','Rokok',252000,25000,10,30,'p51-1793083175.jpeg','pcs'),(52,'Club X Putih','Rokok',226000,25000,10,30,'p52-1793078340.jpeg','pcs'),(53,'Galan 12','Rokok',161000,16000,10,30,'p53-1793079403.jpeg','pcs'),(54,'Galan 10','Rokok',119000,11500,10,30,'p54-1793079635.jpeg','pcs'),(55,'Gajah Baru','Rokok',238000,22500,10,30,'p55-1793079825.jpeg','pcs'),(56,'Dunhill Fine Cut Mild','Rokok',393000,41000,10,30,'p56-1793078685.jpeg','pcs'),(57,'Mansion Merah','Rokok',117000,11500,10,30,'p57-1793082909.jpeg','pcs'),(58,'Mansion Kuning','Rokok',100000,10000,10,30,'p58-1793082873.jpeg','pcs'),(60,'Insta Putih','Rokok',112000,11000,10,30,'p60-1793081776.jpeg','pcs'),(61,'Harmoni','Rokok',132000,13000,10,30,'p61-1793080270.jpeg','pcs'),(62,'Chief','Rokok',178000,17500,10,30,'p62-1793078236.jpg','pcs'),(63,'Union','Rokok',264000,26500,10,30,'p63-1793088695.jpg','pcs'),(64,'Djalu','Rokok',100000,9000,10,30,'p64-1793078556.jpeg','pcs'),(65,'North-On','Rokok',95000,9000,10,30,'p65-1793087339.jpeg','pcs'),(66,'EVO','Rokok',240000,24000,10,47,'p66-1793078992.jpg','pcs'),(67,'Baby Happy Ukuran M','Kebutuhan Diri & Kebersihan',221000,2000,110,216,'p67-1793077157.jpg','pcs'),(68,'Baby Happy Ukuran L','Kebutuhan Diri & Kebersihan',233000,2000,116,228,'p68-1793077831.jpeg','pcs'),(69,'Baby Happy Ukuran S','Kebutuhan Diri & Kebersihan',204000,2000,102,184,'p69-1793078010.jpeg','pcs'),(70,'Baby Happy Ukuran XL','Kebutuhan Diri & Kebersihan',285000,3000,142,284,'p70-1793077207.jpg','pcs'),(71,'Tiga Sapi','Sembako',639000,13500,47,47,'p71-1793109142.jpeg','pcs'),(72,'Frisian Flag Putih','Sembako',667000,13000,46,46,'p72-1793079165.jpeg','pcs'),(73,'Sabun GIV','Kebutuhan Diri & Kebersihan',230000,3500,66,198,'p73-1793083936.png','pcs'),(74,'Sabun Harmony','Kebutuhan Diri & Kebersihan',200000,3000,67,201,'p74-1793083979.jpg','pcs'),(80,'Sabun Lifebuoy','Kebutuhan Diri & Kebersihan',56000,3500,20,14,'p80-1793088811.jpg','pcs'),(81,'Sabun Shinzui','Kebutuhan Diri & Kebersihan',56000,5000,20,15,'p81-1793088889.jpg','pcs'),(82,'Shampoo Zinc','Kebutuhan Diri & Kebersihan',56000,5000,20,15,'p82-1793088988.jpg','renteng'),(83,'Shampoo Lifebuoy','Kebutuhan Diri & Kebersihan',56000,5000,20,15,'p83-1793089020.jpg','renteng'),(84,'Shampoo Emeron','Kebutuhan Diri & Kebersihan',56000,5000,20,15,'p84-1793089132.jpg','renteng'),(85,'Shampoo Pantene','Kebutuhan Diri & Kebersihan',56000,9500,20,15,'p85-1793090595.jpg','renteng'),(86,'Shampoo Sunslik','Kebutuhan Diri & Kebersihan',56000,9500,20,15,'p86-1793090657.jpg','renteng'),(87,'Shampoo Tresemme','Kebutuhan Diri & Kebersihan',56000,9500,20,15,'p87-1793090685.jpg','renteng'),(88,'Shampoo Dove','Kebutuhan Diri & Kebersihan',56000,9500,20,15,'p88-1793112664.jpeg','renteng'),(89,'Pepsodent Kecil','Kebutuhan Diri & Kebersihan',56000,5000,20,15,'p89-1793090895.jpg','pcs'),(90,'Pepsodent Sedang','Kebutuhan Diri & Kebersihan',56000,9500,20,15,'p90-1793090930.jpg','pcs'),(91,'Pepsodent Besar','Kebutuhan Diri & Kebersihan',56000,13000,20,15,'p91-1793090983.jpg','pcs'),(92,'Laurier Active Day','Kebutuhan Diri & Kebersihan',56000,6500,20,15,'p92-1793092303.jpeg','renteng'),(93,'Hers Protex Comfort','Kebutuhan Diri & Kebersihan',56000,5000,1,15,'p93-1793092416.jpg','ball'),(94,'Daun Sirih Night','Kebutuhan Diri & Kebersihan',56000,8000,20,15,'p94-1793092505.jpeg','renteng'),(95,'Comfort Night 2 in 1','Kebutuhan Diri & Kebersihan',56000,23000,20,15,'p95-1793092566.jpeg','pads'),(96,'Bango Sedang','Sembako',56000,10000,20,15,'p96-1793092889.jpg','pcs'),(97,'Bango Besar','Sembako',56000,21000,20,15,'p97-1793092980.jpg','pcs'),(98,'Bango Sachet','Sembako',56000,10000,20,15,'p98-1793093072.jpeg','pcs'),(99,'Bango Kecil','Sembako',56000,3000,20,15,'p99-1793093169.jpg','pcs'),(100,'Saos Keraton','Sembako',56000,3000,20,15,'p100-1793109242.jpg','pcs'),(101,'Saos Tradisional','Sembako',56000,3500,20,15,'p101-1793109297.jpg','pcs'),(102,'Saos Indofood Botol','Sembako',56000,7500,20,15,'p102-1793109356.jpg','pcs'),(103,'Saos ABC Botol','Sembako',56000,7500,20,15,'p103-1793109420.jpg','pcs'),(104,'Royco 100gr','Sembako',56000,5000,20,15,'p104-1793109475.jpg','renteng'),(105,'Royco 250gr','Sembako',56000,9000,20,15,'p105-1793109545.jpg','pcs'),(106,'Royco','Sembako',56000,5000,20,15,'p106-1793109717.jpeg','renteng'),(107,'Ajinomoto 50gr','Sembako',56000,11000,20,15,'p107-1793110022.jpg','pcs'),(108,'Ajinomoto 100gr','Sembako',56000,11500,20,15,'p108-1793109939.png','pcs'),(109,'Ajinomoto Sedang','Sembako',56000,5000,20,13,'p109-1793110095.jpeg','pcs'),(110,'Ajinomoto Besar','Sembako',56000,12000,20,15,'p110-1793110142.jpeg','pcs'),(111,'Sajiku Serba Guna','Sembako',56000,25000,20,15,'p111-1793110204.jpeg','renteng'),(112,'Sajiku Nasi Goreng','Sembako',56000,6500,20,15,'p112-1793110437.jpeg','pcs'),(113,'Soffel Jeruk','Kebutuhan Diri & Kebersihan',56000,5500,20,15,'p113-1793110750.jpeg','renteng'),(114,'Soffel Jeruk 1 pack','Kebutuhan Diri & Kebersihan',56000,10500,1,15,'p114-1793110773.jpeg','pack'),(115,'Soffel Bengkoang','Kebutuhan Diri & Kebersihan',56000,10000,20,15,'p115-1793110817.jpeg','renteng'),(116,'Soffel Bengkoang 1 pack','Kebutuhan Diri & Kebersihan',56000,19500,1,15,'p116-1793110877.jpeg','pack'),(117,'Vixal Kecil','Kebutuhan Diri & Kebersihan',56000,5000,20,15,'p117-1793111073.jpeg','pcs'),(118,'Vixal Besar','Kebutuhan Diri & Kebersihan',56000,22000,20,15,'p118-1793111111.jpeg','pcs'),(119,'Rontok Pembersih Lantai','Kebutuhan Diri & Kebersihan',56000,11500,20,15,'p119-1793111187.jpeg','pcs'),(120,'Vixal Sedang','Kebutuhan Diri & Kebersihan',56000,12000,20,15,'p120-1793111314.jpeg','pcs'),(121,'Pop Mie','Minuman atau Minuman',56000,5000,20,15,'p121-1793111366.jpeg','pcs'),(124,'Aqua Sedang','Minuman atau Minuman',56000,3000,24,15,'p124-1793111598.jpg','pcs'),(125,'Aqua Besar','Minuman atau Minuman',56000,5000,24,15,'p125-1793111649.jpeg','pcs'),(126,'Aqua Gelas Link-Q','Minuman atau Minuman',56000,16500,20,15,'p126-1793111696.jpg','pcs'),(127,'Soklin Liquid','Kebutuhan Diri & Kebersihan',56000,5000,20,15,'p127-1793111792.jpeg','pcs'),(128,'Soklin Lantai','Kebutuhan Diri & Kebersihan',56000,5000,20,15,'p128-1793111826.jpeg','pcs'),(129,'WPC kecil','Kebutuhan Diri & Kebersihan',56000,5000,20,15,'p129-1793111893.jpeg','pcs'),(130,'Telur 1 papan','Sembako',56000,47000,1,15,'p130-1793111932.jpeg','papan'),(131,'Telur 1','Sembako',56000,2000,30,15,'p131-1793112008.jpeg','pcs'),(132,'Kartu Joker','Permainan',56000,34000,20,15,'p132-1793112046.jpeg','pcs'),(133,'Kartu Domino','Permainan',56000,18000,20,15,'p133-1793112088.jpeg','pcs'),(134,'Aqua Sedang 1 dus','Minuman atau Minuman',56000,47000,1,15,'p134-1793112512.jpeg','dus'),(135,'Aqua Besar 1 dus','Minuman atau Minuman',56000,54000,1,15,'p135-1793112572.jpeg','dus');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `refund` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transaksi_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `alasan` varchar(255) NOT NULL,
  `detail` text DEFAULT NULL,
  `foto` text NOT NULL,
  `jumlah` int(11) NOT NULL DEFAULT 0,
  `status` enum('Diajukan','Disetujui','Ditolak','Dana Dikembalikan') NOT NULL DEFAULT 'Diajukan',
  `catatan_admin` varchar(255) DEFAULT NULL,
  `tgl` timestamp NOT NULL DEFAULT current_timestamp(),
  `tgl_proses` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_refund_trx` (`transaksi_id`),
  KEY `transaksi_id` (`transaksi_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `refund_chat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `refund_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `role` enum('pelanggan','admin') NOT NULL,
  `pesan` text NOT NULL,
  `tgl` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `refund_id` (`refund_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `refund_item` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `refund_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `nama` varchar(120) DEFAULT NULL,
  `harga` int(11) DEFAULT NULL,
  `qty` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `refund_id` (`refund_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transaksi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `total` int(11) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `status` enum('Menunggu','Diproses','Siap Diambil','Dikirim','Selesai','Dibatalkan') DEFAULT 'Menunggu',
  `tgl` timestamp NOT NULL DEFAULT current_timestamp(),
  `metode_ambil` enum('Take Away','Diantar') NOT NULL DEFAULT 'Take Away',
  `metode_bayar` enum('Tunai','QRIS') NOT NULL DEFAULT 'Tunai',
  `status_bayar` enum('Belum Dibayar','Lunas') NOT NULL DEFAULT 'Belum Dibayar',
  `ongkir` int(11) NOT NULL DEFAULT 0,
  `catatan` varchar(255) DEFAULT NULL,
  `bukti_bayar` varchar(150) DEFAULT NULL,
  `tgl_selesai` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transaksi_item` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transaksi_id` int(11) DEFAULT NULL,
  `produk_id` int(11) DEFAULT NULL,
  `nama` varchar(120) DEFAULT NULL,
  `harga` int(11) DEFAULT NULL,
  `qty` int(11) DEFAULT NULL,
  `satuan` varchar(15) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ulasan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `produk_id` int(11) NOT NULL,
  `transaksi_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `kondisi` enum('Layak digunakan','Tidak layak digunakan') NOT NULL DEFAULT 'Layak digunakan',
  `isi` text DEFAULT NULL,
  `foto` text NOT NULL,
  `tgl` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `item_id` (`item_id`),
  KEY `produk_id` (`produk_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `pw_plain` varchar(100) DEFAULT NULL,
  `telp` varchar(20) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `foto` varchar(150) DEFAULT NULL,
  `role` enum('admin','pelanggan') DEFAULT 'pelanggan',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `users` VALUES (1,'Pemilik Toko Bagus','admin','$2b$12$KX5tgOOizZjGzyoqccvZBu59nG3AS/yQF/f2tRDQS76divf5exrqu','admin123',NULL,NULL,NULL,NULL,'admin'),(2,'Imanuel Eka Putranta Hia','imanuel','$2y$10$NLlvEXn/KDzfRs7PTK47Ruk1wZoV3VURtuYyDrwXyTuuAftXFDOXu','123456','081357026549','',NULL,NULL,'pelanggan');
