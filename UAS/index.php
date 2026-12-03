<?php
session_start();

require_once("fungsi.php");
require_once("koneksi.php");

// Mengambil flash message dan old data seminar dari session (sekali pakai)
$flashSeminarSuccess = $_SESSION["flash_seminar_success"] ?? "";
$flashSeminarError   = $_SESSION["flash_seminar_error"] ?? "";
$oldSeminar          = $_SESSION["old_seminar"] ?? [];

unset(
	$_SESSION["flash_seminar_success"],
	$_SESSION["flash_seminar_error"],
	$_SESSION["old_seminar"]
);

// Menyiapkan mode Ubah (Edit) data seminar jika parameter ?edit_seminar=ID dikirim via GET
$editSeminarId = 0;
if (isset($_GET["edit_seminar"])) {
	$editSeminarId = filter_var($_GET["edit_seminar"], FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]) ?: 0;

	if ($editSeminarId > 0) {
		$sqlGetSeminar = "SELECT id, nama_peserta, nim_peserta, prodi_peserta, pilihan_seminar, alasan_seminar FROM `tbl_seminar_2611510008` WHERE `id` = ?";
		$stmtGet = mysqli_prepare($conn, $sqlGetSeminar);

		if ($stmtGet) {
			mysqli_stmt_bind_param($stmtGet, "i", $editSeminarId);
			mysqli_stmt_execute($stmtGet);
			$resultGet = mysqli_stmt_get_result($stmtGet);
			$rowSeminarEdit = mysqli_fetch_assoc($resultGet);
			mysqli_stmt_close($stmtGet);

			if ($rowSeminarEdit) {
				// Isi oldSeminar dari database apabila belum ada input gagal dari POST
				if (empty($oldSeminar)) {
					$oldSeminar = [
						"id"              => (string) $rowSeminarEdit["id"],
						"nama_peserta"    => $rowSeminarEdit["nama_peserta"],
						"nim_peserta"     => $rowSeminarEdit["nim_peserta"],
						"prodi_peserta"   => $rowSeminarEdit["prodi_peserta"],
						"pilihan_seminar" => $rowSeminarEdit["pilihan_seminar"],
						"alasan_seminar"  => $rowSeminarEdit["alasan_seminar"],
					];
				}
			} else {
				$_SESSION["flash_seminar_error"] = "Data pendaftaran seminar yang akan diubah tidak ditemukan.";
				header("Location: index.php#seminar");
				exit;
			}
		}
	}
}

// Memproses permintaan POST (Form Kontak UTS & CRUD Seminar UAS)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
	$formType = trim((string) ($_POST["form_type"] ?? ""));

	// =========================================================================
	// 1. PEMROSESAN CRUD PENDAFTARAN SEMINAR TEKNOLOGI (CREATE, UPDATE, DELETE)
	// =========================================================================
	if ($formType === "seminar") {
		$aksiSeminar = trim((string) ($_POST["aksi_seminar"] ?? "create"));

		// --- OPERASI DELETE (POST dengan konfirmasi pengguna & Prepared Statement) ---
		if ($aksiSeminar === "delete") {
			$idHapus = filter_var($_POST["id"] ?? 0, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);

			if (!$idHapus) {
				$_SESSION["flash_seminar_error"] = "ID pendaftaran seminar tidak valid untuk dihapus.";
			} else {
				$sqlDelete = "DELETE FROM `tbl_seminar_2611510008` WHERE `id` = ?";
				$stmtDelete = mysqli_prepare($conn, $sqlDelete);

				if ($stmtDelete) {
					mysqli_stmt_bind_param($stmtDelete, "i", $idHapus);

					if (mysqli_stmt_execute($stmtDelete)) {
						if (mysqli_stmt_affected_rows($stmtDelete) > 0) {
							$_SESSION["flash_seminar_success"] = "Data pendaftaran seminar berhasil dihapus.";
						} else {
							$_SESSION["flash_seminar_error"] = "Data pendaftaran tidak ditemukan atau sudah dihapus.";
						}
					} else {
						$_SESSION["flash_seminar_error"] = "Gagal menghapus data: " . mysqli_stmt_error($stmtDelete);
					}
					mysqli_stmt_close($stmtDelete);
				} else {
					$_SESSION["flash_seminar_error"] = "Gagal menyiapkan kueri hapus: " . mysqli_error($conn);
				}
			}

			// Pola PRG setelah DELETE
			header("Location: index.php#daftarSeminar");
			exit;
		}

		// --- NORMALISASI & VALIDASI SISI PELADEN UNTUK CREATE & UPDATE ---
		$idUpdate       = filter_var($_POST["id"] ?? 0, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]) ?: 0;
		$namaPeserta    = trim((string) ($_POST["nama_peserta"] ?? ""));
		$nimPeserta     = trim((string) ($_POST["nim_peserta"] ?? ""));
		$prodiPeserta   = trim((string) ($_POST["prodi_peserta"] ?? ""));
		$pilihanSeminar = trim((string) ($_POST["pilihan_seminar"] ?? ""));
		$alasanSeminar  = trim((string) ($_POST["alasan_seminar"] ?? ""));

		$daftarSeminarValid = ["Artificial Intelligence", "Web Development", "Cyber Security", "Data Analytics"];
		$daftarProdiValid   = ["SI", "TI"];
		$errorsSeminar      = [];

		if (mb_strlen($namaPeserta) < 3 || mb_strlen($namaPeserta) > 50) {
			$errorsSeminar[] = "Nama peserta wajib diisi 3 sampai 50 karakter.";
		}
		if (!preg_match('/^[0-9]{8,12}$/', $nimPeserta)) {
			$errorsSeminar[] = "NIM wajib berupa angka 8 sampai 12 digit.";
		}
		if (!in_array($prodiPeserta, $daftarProdiValid, true)) {
			$errorsSeminar[] = "Program studi tidak valid.";
		}
		if (!in_array($pilihanSeminar, $daftarSeminarValid, true)) {
			$errorsSeminar[] = "Pilihan seminar tidak valid.";
		}
		if (mb_strlen($alasanSeminar) < 10 || mb_strlen($alasanSeminar) > 300) {
			$errorsSeminar[] = "Alasan mengikuti seminar wajib diisi 10 sampai 300 karakter.";
		}

		$submittedSeminar = [
			"id"              => ($aksiSeminar === "update" && $idUpdate > 0) ? (string) $idUpdate : "",
			"nama_peserta"    => $namaPeserta,
			"nim_peserta"     => $nimPeserta,
			"prodi_peserta"   => $prodiPeserta,
			"pilihan_seminar" => $pilihanSeminar,
			"alasan_seminar"  => $alasanSeminar,
		];

		// Jika validasi gagal, simpan flash error & old data lalu redirect (PRG)
		if (!empty($errorsSeminar)) {
			$_SESSION["flash_seminar_error"] = implode(" ", $errorsSeminar);
			$_SESSION["old_seminar"] = $submittedSeminar;

			if ($aksiSeminar === "update" && $idUpdate > 0) {
				header("Location: index.php?edit_seminar=" . $idUpdate . "#seminar");
			} else {
				header("Location: index.php#seminar");
			}
			exit;
		}

		// --- OPERASI UPDATE (Prepared Statement) ---
		if ($aksiSeminar === "update" && $idUpdate > 0) {
			$sqlUpdate = "UPDATE `tbl_seminar_2611510008` SET `nama_peserta` = ?, `nim_peserta` = ?, `prodi_peserta` = ?, `pilihan_seminar` = ?, `alasan_seminar` = ? WHERE `id` = ?";
			$stmtUpdate = mysqli_prepare($conn, $sqlUpdate);

			if ($stmtUpdate) {
				mysqli_stmt_bind_param(
					$stmtUpdate,
					"sssssi",
					$namaPeserta,
					$nimPeserta,
					$prodiPeserta,
					$pilihanSeminar,
					$alasanSeminar,
					$idUpdate
				);

				if (mysqli_stmt_execute($stmtUpdate)) {
					$_SESSION["flash_seminar_success"] = "Data pendaftaran seminar berhasil diperbarui.";
					mysqli_stmt_close($stmtUpdate);
					header("Location: index.php#seminar");
					exit;
				} else {
					$_SESSION["flash_seminar_error"] = "Gagal memperbarui data seminar: " . mysqli_stmt_error($stmtUpdate);
					$_SESSION["old_seminar"] = $submittedSeminar;
					mysqli_stmt_close($stmtUpdate);
					header("Location: index.php?edit_seminar=" . $idUpdate . "#seminar");
					exit;
				}
			} else {
				$_SESSION["flash_seminar_error"] = "Gagal menyiapkan kueri pembaruan: " . mysqli_error($conn);
				$_SESSION["old_seminar"] = $submittedSeminar;
				header("Location: index.php?edit_seminar=" . $idUpdate . "#seminar");
				exit;
			}
		}

		// --- OPERASI CREATE / INSERT (Prepared Statement) ---
		$sqlInsert = "INSERT INTO `tbl_seminar_2611510008` (`nama_peserta`, `nim_peserta`, `prodi_peserta`, `pilihan_seminar`, `alasan_seminar`) VALUES (?, ?, ?, ?, ?)";
		$stmtInsert = mysqli_prepare($conn, $sqlInsert);

		if ($stmtInsert) {
			mysqli_stmt_bind_param(
				$stmtInsert,
				"sssss",
				$namaPeserta,
				$nimPeserta,
				$prodiPeserta,
				$pilihanSeminar,
				$alasanSeminar
			);

			if (mysqli_stmt_execute($stmtInsert)) {
				$_SESSION["flash_seminar_success"] = "Pendaftaran seminar berhasil disimpan ke basis data.";
			} else {
				$_SESSION["flash_seminar_error"] = "Gagal menyimpan pendaftaran seminar: " . mysqli_stmt_error($stmtInsert);
				$_SESSION["old_seminar"] = $submittedSeminar;
			}
			mysqli_stmt_close($stmtInsert);
		} else {
			$_SESSION["flash_seminar_error"] = "Gagal menyiapkan kueri penyimpanan: " . mysqli_error($conn);
			$_SESSION["old_seminar"] = $submittedSeminar;
		}

		// Pola PRG setelah INSERT
		header("Location: index.php#seminar");
		exit;
	}

	// =========================================================================
	// 2. PEMROSESAN FORM KONTAK UTS (TETAP DIPERTAHANKAN BERBASIS SESSION)
	// =========================================================================
	$nama = trim((string) ($_POST["nama"] ?? ""));
	$email = trim((string) ($_POST["email"] ?? ""));
	$semesterForm = trim((string) ($_POST["semester"] ?? ""));
	$tanggal = trim((string) ($_POST["tanggal"] ?? ""));
	$jenisPesan = trim((string) ($_POST["jenis_pesan"] ?? ""));
	$minat = $_POST["minat"] ?? [];
	$prodi = trim((string) ($_POST["prodi"] ?? ""));
	$pesan = trim((string) ($_POST["pesan"] ?? ""));

	if (!is_array($minat)) {
		$minat = [];
	}

	$_SESSION["nama"] = $nama;
	$_SESSION["email"] = $email;
	$_SESSION["semester"] = $semesterForm;
	$_SESSION["tanggal"] = $tanggal;
	$_SESSION["jenis_pesan"] = $jenisPesan;
	$_SESSION["minat"] = $minat;
	$_SESSION["prodi"] = $prodi;
	$_SESSION["pesan"] = $pesan;

	header("Location: index.php#contact");
	exit;
}

// =========================================================================
// OPERASI READ DATA PENDAFTARAN SEMINAR DARI BASIS DATA
// =========================================================================
$sqlReadSeminar = "SELECT id, nama_peserta, nim_peserta, prodi_peserta, pilihan_seminar, alasan_seminar, created_at FROM `tbl_seminar_2611510008` ORDER BY id DESC";
$resultReadSeminar = mysqli_query($conn, $sqlReadSeminar);

$errorReadSeminar = "";
$daftarSeminar = [];

if (!$resultReadSeminar) {
	$errorReadSeminar = "Gagal mengambil data pendaftaran seminar: " . mysqli_error($conn);
} else {
	while ($row = mysqli_fetch_assoc($resultReadSeminar)) {
		$daftarSeminar[] = $row;
	}
	mysqli_free_result($resultReadSeminar);
}

// Penanda mode edit form seminar
$isEditSeminar = (!empty($oldSeminar["id"]) && (int) $oldSeminar["id"] > 0);

// P6: PHP dasar dan pemrograman sisi peladen (Data Profil Mahasiswa UTS)
$nim = "0344300002";
$namaMahasiswa = "Cantika Putih";
$programStudi = "SI";
$tahunAkademik = "2026/2027";
$semester = 4;
$ipk = 3.75;
$statusAktif = true;
$catatanTambahan = null;

const NAMA_MATA_KULIAH = "Pemrograman Web Dasar";
const PROFIL_GITHUB = "satpamal";

$batasSemester = 8;
$sisaSemester = $batasSemester - $semester;
$semesterValid = $semester >= 1 && $semester <= $batasSemester;
$statusSemester = ($semesterValid && $statusAktif) ? "Sesuai rentang" : "Perlu diperiksa";

if ($semester < 3) {
	$keteranganSemester = "Semester awal";
} elseif ($semester <= 6) {
	$keteranganSemester = "Semester menengah";
} else {
	$keteranganSemester = "Semester akhir";
}

$namaProdi = ($programStudi == "SI") ? "Sistem Informasi" : (($programStudi == "TI") ? "Teknik Informatika" : "Lainnya");

switch ($programStudi) {
	case "SI":
		$fokusProgramStudi = "Sistem informasi dan proses bisnis";
		break;
	case "TI":
		$fokusProgramStudi = "Komputasi dan pengembangan perangkat lunak";
		break;
	default:
		$fokusProgramStudi = "Belum ditentukan";
}
?>
<!doctype html>
<html lang="id">

<head>
	<meta charset="UTF-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<title>Profil Mahasiswa - Pendaftaran Seminar Teknologi</title>
	<link rel="stylesheet" href="style.css" />
</head>

<body>
	<header>
		<div class="header-top">
			<h1>Profil Mahasiswa</h1>

			<button
				class="nav-toggle"
				id="navToggle"
				type="button"
				aria-label="Buka navigasi"
				aria-controls="navMenu"
				aria-expanded="false">
				&#9776;
			</button>
		</div>

		<nav>
			<ul id="navMenu">
				<li><a href="#home">Beranda</a></li>
				<li><a href="#about">Tentang</a></li>
				<li><a href="#contact">Kontak</a></li>
				<li><a href="#seminar">Pendaftaran Seminar</a></li>
			</ul>
		</nav>
	</header>

	<main>
		<section id="home">
			<h2>Selamat Datang</h2>
			<p>Halo, saya <strong><?= bersihkan($namaMahasiswa); ?></strong>. Saya sedang mempelajari matakuliah <strong><?= bersihkan(NAMA_MATA_KULIAH); ?></strong> pada tahun akademik <?= bersihkan($tahunAkademik); ?>.</p>

			<img src="img/foto-profil.jpg" alt="Foto profil Nama Mahasiswa" />
		</section>

		<section id="about">
			<h2>Tentang Saya</h2>

			<article>
				<h3>Profil Singkat</h3>
				<p>Program Studi: <?= bersihkan($namaProdi . " (" . $programStudi . ")"); ?></p>
				<p>Fokus program studi: <?= bersihkan($fokusProgramStudi); ?></p>
				<p>Status mahasiswa: <?= $statusAktif ? "Aktif" : "Tidak aktif"; ?></p>
				<p>Semester: <?= bersihkan($semester . " (" . $keteranganSemester . ")"); ?></p>
				<p>Sisa semester hingga batas: <?= bersihkan((string) $sisaSemester); ?></p>
				<p>Pemeriksaan rentang semester: <?= bersihkan($statusSemester); ?></p>
				<p>IPK: <?= number_format($ipk, 2, ',', '.'); ?></p>
				<p>Catatan tambahan: <?= $catatanTambahan === null ? "Belum ada" : bersihkan($catatanTambahan); ?></p>

				<h3>Target Belajar (Perulangan for)</h3>
				<ol>
					<?php
					for ($i = 1; $i <= 5; $i++) {
						echo "<li>Target belajar ke-" . $i . ": ";
						switch ($i) {
							case 1:
								echo "Memahami sintaks dasar PHP.";
								break;
							case 2:
								echo "Menggunakan variabel dan konstanta.";
								break;
							case 3:
								echo "Menerapkan operator dan percabangan.";
								break;
							case 4:
								echo "Menggunakan perulangan for dan while.";
								break;
							default:
								echo "Belum dipetakan";
								break;
						}
						echo "</li>";
					}
					?>
				</ol>

				<h3>Semester (Perulangan while):</h3>
				<ol>
					<?php
					$nomorSemester = 1;
					while ($nomorSemester <= 3) {
						echo "<li>Semester " . $nomorSemester . "</li>";
						$nomorSemester++;
					}
					?>
				</ol>
			</article>
		</section>

		<section id="contact">
			<h2>Kontak</h2>

			<p>
				Kunjungi
				<a target="_blank" href="https://github.com/<?= bersihkan(PROFIL_GITHUB); ?>">profil GitHub saya</a>.
			</p>

			<form id="contactForm" class="js-contact-form" data-validation="contact" action="index.php" method="post" novalidate>
				<input type="hidden" name="form_type" value="contact" />
				<div class="form-group">
					<label for="nama">Nama Lengkap</label><br />
					<input
						class="input-form"
						type="text"
						id="nama"
						name="nama"
						placeholder="Masukkan nama lengkap"
						minlength="3"
						maxlength="50"
						required />
				</div>

				<div class="form-group">
					<label for="email">Email</label><br />
					<input class="input-form" type="email" id="email" name="email" placeholder="nama@email.com" required />
				</div>

				<div class="form-group">
					<label for="semester">Semester</label><br />
					<input class="input-form" type="number" id="semester" name="semester" min="1" max="14" required />
				</div>

				<div class="form-group">
					<label for="tanggal">Tanggal Kunjungan</label><br />
					<input class="input-form" type="date" id="tanggal" name="tanggal" required />
				</div>

				<div class="form-group">
					<p>Jenis Pesan</p>
					<input type="radio" id="pertanyaan" name="jenis_pesan" value="pertanyaan" required />
					<label for="pertanyaan">Pertanyaan</label>

					<input type="radio" id="saran" name="jenis_pesan" value="saran" />
					<label for="saran">Saran</label>
				</div>

				<div class="form-group">
					<p>Topik yang Diminati</p>
					<input type="checkbox" id="minat-html" name="minat[]" value="HTML" />
					<label for="minat-html">HTML</label>

					<input type="checkbox" id="minat-css" name="minat[]" value="CSS" />
					<label for="minat-css">CSS</label>
				</div>

				<div class="form-group">
					<label for="prodi">Program Studi</label><br />
					<select class="input-form" id="prodi" name="prodi" required>
						<option value="">-- Pilih Program Studi --</option>
						<option value="SI">Sistem Informasi</option>
						<option value="TI">Teknik Informatika</option>
					</select>
				</div>

				<div class="form-group">
					<label for="pesan">Pesan</label><br />
					<textarea
						class="input-form"
						id="pesan"
						name="pesan"
						maxlength="300"
						placeholder="Tulis pesan Anda"
						required></textarea>
				</div>

				<button type="submit">Kirim</button>
				<button type="reset">Batal</button>
				<p class="form-feedback" data-form-feedback aria-live="polite"></p>
			</form>

			<?php if (isset($_SESSION["nama"])): ?>
				<article id="hasilKontak" class="submission-result" aria-live="polite">
					<h3>Data Formulir yang Dikirim</h3>
					<p><strong>Nama Lengkap:</strong> <?= bersihkan($_SESSION["nama"] ?? ""); ?></p>
					<p><strong>Email:</strong> <?= bersihkan($_SESSION["email"] ?? ""); ?></p>
					<p><strong>Semester:</strong> <?= bersihkan($_SESSION["semester"] ?? ""); ?></p>
					<p><strong>Tanggal Kunjungan:</strong> <?= bersihkan($_SESSION["tanggal"] ?? ""); ?></p>
					<p><strong>Jenis Pesan:</strong> <?= bersihkan($_SESSION["jenis_pesan"] ?? ""); ?></p>
					<p><strong>Topik yang Diminati:</strong>
						<?= bersihkan(implode(", ", $_SESSION["minat"] ?? [])); ?>
					</p>
					<p><strong>Program Studi:</strong> <?= bersihkan($_SESSION["prodi"] ?? ""); ?></p>
					<p><strong>Pesan:</strong> <?= nl2br(bersihkan($_SESSION["pesan"] ?? "")); ?></p>
				</article>
			<?php endif; ?>
		</section>

		<section id="seminar">
			<h2><?= $isEditSeminar ? "Ubah Data Pendaftaran Seminar Teknologi" : "Pendaftaran Seminar Teknologi"; ?></h2>

			<!-- Flash Message Berbasis Session -->
			<?php if ($flashSeminarSuccess !== ""): ?>
				<p class="form-feedback-success" role="status" aria-live="polite">
					<?= bersihkan($flashSeminarSuccess); ?>
				</p>
			<?php endif; ?>

			<?php if ($flashSeminarError !== ""): ?>
				<p class="form-feedback-error" role="alert" aria-live="polite">
					<?= bersihkan($flashSeminarError); ?>
				</p>
			<?php endif; ?>

			<form id="seminarForm" class="js-seminar-form" action="index.php" method="post" novalidate>
				<input type="hidden" name="form_type" value="seminar" />
				<input type="hidden" name="aksi_seminar" value="<?= $isEditSeminar ? "update" : "create"; ?>" />
				<?php if ($isEditSeminar): ?>
					<input type="hidden" name="id" value="<?= bersihkan((string) $oldSeminar["id"]); ?>" />
				<?php endif; ?>

				<div class="form-group">
					<label for="nama_peserta">Nama Peserta</label><br />
					<input
						class="input-form"
						type="text"
						id="nama_peserta"
						name="nama_peserta"
						value="<?= bersihkan($oldSeminar["nama_peserta"] ?? ""); ?>"
						placeholder="Masukkan nama peserta"
						minlength="3"
						maxlength="50"
						required />
				</div>

				<div class="form-group">
					<label for="nim_peserta">NIM</label><br />
					<input
						class="input-form"
						type="text"
						id="nim_peserta"
						name="nim_peserta"
						value="<?= bersihkan($oldSeminar["nim_peserta"] ?? ""); ?>"
						placeholder="Masukkan NIM (contoh: 2611510008)"
						pattern="[0-9]{8,12}"
						maxlength="12"
						required />
				</div>

				<div class="form-group">
					<label for="prodi_peserta">Program Studi</label><br />
					<select class="input-form" id="prodi_peserta" name="prodi_peserta" required>
						<option value="">-- Pilih Program Studi --</option>
						<option value="SI" <?= (($oldSeminar["prodi_peserta"] ?? "") === "SI") ? "selected" : ""; ?>>Sistem Informasi</option>
						<option value="TI" <?= (($oldSeminar["prodi_peserta"] ?? "") === "TI") ? "selected" : ""; ?>>Teknik Informatika</option>
					</select>
				</div>

				<div class="form-group">
					<label for="pilihan_seminar">Pilihan Seminar</label><br />
					<select class="input-form" id="pilihan_seminar" name="pilihan_seminar" required>
						<option value="">-- Pilih Topik Seminar --</option>
						<option value="Artificial Intelligence" <?= (($oldSeminar["pilihan_seminar"] ?? "") === "Artificial Intelligence") ? "selected" : ""; ?>>Artificial Intelligence</option>
						<option value="Web Development" <?= (($oldSeminar["pilihan_seminar"] ?? "") === "Web Development") ? "selected" : ""; ?>>Web Development</option>
						<option value="Cyber Security" <?= (($oldSeminar["pilihan_seminar"] ?? "") === "Cyber Security") ? "selected" : ""; ?>>Cyber Security</option>
						<option value="Data Analytics" <?= (($oldSeminar["pilihan_seminar"] ?? "") === "Data Analytics") ? "selected" : ""; ?>>Data Analytics</option>
					</select>
				</div>

				<div class="form-group">
					<label for="alasan_seminar">Alasan Mengikuti Seminar</label><br />
					<textarea
						class="input-form"
						id="alasan_seminar"
						name="alasan_seminar"
						minlength="10"
						maxlength="300"
						placeholder="Tuliskan alasan Anda mengikuti seminar ini"
						required><?= bersihkan($oldSeminar["alasan_seminar"] ?? ""); ?></textarea>
				</div>

				<button type="submit"><?= $isEditSeminar ? "Perbarui Data" : "Kirim"; ?></button>
				<?php if ($isEditSeminar): ?>
					<a href="index.php#seminar" class="btn-batal-edit">Batal Ubah</a>
				<?php else: ?>
					<button type="reset">Batal</button>
				<?php endif; ?>
				<p id="seminarFeedback" class="form-feedback" aria-live="polite"></p>
			</form>

			<!-- Operasi READ: Menampilkan Seluruh Data Pendaftaran Seminar dari Basis Data -->
			<section id="daftarSeminar" aria-live="polite">
				<h3>Daftar Peserta Seminar Teknologi (Basis Data)</h3>

				<?php if ($errorReadSeminar !== ""): ?>
					<p class="form-feedback-error"><?= bersihkan($errorReadSeminar); ?></p>
				<?php elseif (count($daftarSeminar) === 0): ?>
					<p>Belum ada data pendaftaran seminar yang tersimpan di basis data.</p>
				<?php else: ?>
					<?php $no = 1; ?>
					<?php foreach ($daftarSeminar as $peserta): ?>
						<article class="submission-result seminar-card">
							<h4>Peserta #<?= $no++; ?></h4>
							<div class="card-actions">
								<a href="index.php?edit_seminar=<?= (int) $peserta["id"]; ?>#seminar" class="btn-edit">Ubah</a>
								<form action="index.php" method="post" class="inline-delete-form" onsubmit="return confirm('Yakin ingin menghapus data pendaftaran peserta ini?');">
									<input type="hidden" name="form_type" value="seminar" />
									<input type="hidden" name="aksi_seminar" value="delete" />
									<input type="hidden" name="id" value="<?= (int) $peserta["id"]; ?>" />
									<button type="submit" class="btn-delete">Hapus</button>
								</form>
							</div>
							<p><strong>Nama Peserta:</strong> <?= bersihkan($peserta["nama_peserta"]); ?></p>
							<p><strong>NIM:</strong> <?= bersihkan($peserta["nim_peserta"]); ?></p>
							<p><strong>Program Studi:</strong> <?= bersihkan($peserta["prodi_peserta"] === "SI" ? "Sistem Informasi (SI)" : "Teknik Informatika (TI)"); ?></p>
							<p><strong>Pilihan Seminar:</strong> <?= bersihkan($peserta["pilihan_seminar"]); ?></p>
							<p><strong>Alasan Mengikuti Seminar:</strong> <?= nl2br(bersihkan($peserta["alasan_seminar"])); ?></p>
						</article>
					<?php endforeach; ?>
				<?php endif; ?>
			</section>
		</section>
	</main>

	<footer>
		<p>&copy; <?= date("Y"); ?> <?= bersihkan($namaMahasiswa); ?> [<?= bersihkan($nim); ?>]</p>
	</footer>
	<script src="script.js"></script>
</body>

</html>