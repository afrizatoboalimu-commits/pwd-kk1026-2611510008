-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.0.30 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.1.0.6537
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

-- Dumping data for table db_pwd_2611510008.tbl_kontak_2611510008: ~6 rows (approximately)
INSERT IGNORE INTO `tbl_kontak_2611510008` (`id`, `nama`, `email`, `semester`, `tanggal`, `jenis_pesan`, `minat`, `prodi`, `pesan`) VALUES
	(1, 'Yohanes Setiawan Japriadi', 'ysetiawanj@atmaluhur.ac.id', 2, '2026-11-15', 'saran', 'HTML, CSS', 'TI', 'rajin-rajin lah belajar, jangan sampai menyesal kemudian atau ngeribetin dosen'),
	(2, 'Andi', 'andi@example.com', 2, '2026-11-15', 'pertanyaan', 'HTML, CSS', 'TI', 'Saya ingin belajar pemrograman web.'),
	(3, 'Afriza Hendriansyah', 'ganteng@gmail.comm', 1, '2026-11-21', 'saran', 'HTML', 'TI', 'saya mau jadi pengusaha kaya raya'),
	(4, 'Surya Abraham', 'ganteng@gmail.comm', 1, '2026-11-21', 'saran', 'HTML', 'TI', 'saya mau jadi pekebun sawit sukses'),
	(5, 'alifia', 'cantik@gmail.comm', 5, '2026-12-01', 'pertanyaan', 'HTML', 'SI', 'saya mau jadi pekebun sawit sukses');

-- Dumping data for table db_pwd_2611510008.tbl_seminar_2611510008: ~0 rows (approximately)
INSERT IGNORE INTO `tbl_seminar_2611510008` (`id`, `nama_peserta`, `nim_peserta`, `prodi_peserta`, `pilihan_seminar`, `alasan_seminar`) VALUES
	(1, 'afriza', '2611510008', 'SI', 'Artificial Intelligence', 'ada sayang'),
	(2, 'alif', '23376858879', 'SI', 'Data Analytics', 'ada ada saaja'),
	(4, 'maila', '2455617778', 'SI', 'Web Development', 'ingin tahu saja'),
	(5, 'riki anduka', '5466672899', 'TI', 'Web Development', 'siapa tau bisa');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
