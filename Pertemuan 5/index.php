<?php
#kode setelah
session_start();

require_once("fungsi.php"); #Penggunaan require_once() memastikan berkas tersebut tersedia dan tidak dimuat berulang kali.
require_once("koneksi.php"); #Memuat koneksi basis data MySQLi (RPS Pertemuan 11)

// Menyiapkan penampung old data (jika gagal submit atau sedang mode ubah)
$oldData = $_SESSION["old_data"] ?? [];
unset($_SESSION["old_data"]);

$editId = 0;

// Mengecek apakah pengguna mengklik link Ubah (?edit=ID)
if (isset($_GET["edit"])) {
	$editId = filter_var($_GET["edit"], FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]) ?: 0;

	if ($editId > 0) {
		$sqlEdit = "SELECT id, nama, email, semester, tanggal, jenis_pesan, minat, prodi, pesan FROM `tbl_kontak_2611510008` WHERE `id` = ?";
		$stmtEdit = mysqli_prepare($conn, $sqlEdit);

		if ($stmtEdit) {
			mysqli_stmt_bind_param($stmtEdit, "i", $editId);
			mysqli_stmt_execute($stmtEdit);
			$resEdit = mysqli_stmt_get_result($stmtEdit);
			$dataEdit = mysqli_fetch_assoc($resEdit);
			mysqli_stmt_close($stmtEdit);

			if ($dataEdit) {
				// Mengisi oldData dari basis data (kecuali jika baru saja gagal validasi POST)
				if (empty($oldData)) {
					$minatArray = array_filter(array_map("trim", explode(",", (string) $dataEdit["minat"])));
					$oldData = [
						"id"          => (string) $dataEdit["id"],
						"nama"        => $dataEdit["nama"],
						"email"       => $dataEdit["email"],
						"semester"    => (string) $dataEdit["semester"],
						"tanggal"     => $dataEdit["tanggal"],
						"jenis_pesan" => $dataEdit["jenis_pesan"],
						"minat"       => $minatArray,
						"prodi"       => $dataEdit["prodi"],
						"pesan"       => $dataEdit["pesan"],
					];
				}
			} else {
				$_SESSION["flash_message"] = [
					"type" => "error",
					"text" => "Data kontak yang akan diubah tidak ditemukan."
				];
				header("Location: index.php#contact");
				exit;
			}
		}
	}
}

// Memproses permintaan POST (Insert, Update, dan Delete) dengan pola PRG
if ($_SERVER["REQUEST_METHOD"] === "POST") {
	$aksi = trim((string) ($_POST["aksi"] ?? "insert"));

	// --- PROSES HAPUS (DELETE via POST) ---
	if ($aksi === "delete") {
		$idHapus = filter_var($_POST["id"] ?? 0, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);

		if (!$idHapus) {
			$_SESSION["flash_message"] = [
				"type" => "error",
				"text" => "ID data kontak tidak valid untuk dihapus."
			];
		} else {
			$sqlDelete = "DELETE FROM `tbl_kontak_2611510008` WHERE `id` = ?";
			$stmtDel = mysqli_prepare($conn, $sqlDelete);

			if ($stmtDel) {
				mysqli_stmt_bind_param($stmtDel, "i", $idHapus);

				if (mysqli_stmt_execute($stmtDel)) {
					if (mysqli_stmt_affected_rows($stmtDel) > 0) {
						$_SESSION["flash_message"] = [
							"type" => "success",
							"text" => "Data kontak berhasil dihapus."
						];
					} else {
						$_SESSION["flash_message"] = [
							"type" => "error",
							"text" => "Data tidak ditemukan atau sudah terhapus."
						];
					}
				} else {
					$_SESSION["flash_message"] = [
						"type" => "error",
						"text" => "Gagal menghapus data: " . mysqli_stmt_error($stmtDel)
					];
				}
				mysqli_stmt_close($stmtDel);
			} else {
				$_SESSION["flash_message"] = [
					"type" => "error",
					"text" => "Gagal menyiapkan kueri hapus: " . mysqli_error($conn)
				];
			}
		}

		// PRG setelah DELETE
		header("Location: index.php#hasilKontak");
		exit;
	}

	// --- AMBIL DATA FORM UNTUK INSERT / UPDATE ---
	$idForm       = filter_var($_POST["id"] ?? 0, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]) ?: 0;
	$nama         = trim((string) ($_POST["nama"] ?? ""));
	$email        = trim((string) ($_POST["email"] ?? ""));
	$semesterForm = trim((string) ($_POST["semester"] ?? ""));
	$tanggal      = trim((string) ($_POST["tanggal"] ?? ""));
	$jenisPesan   = trim((string) ($_POST["jenis_pesan"] ?? ""));
	$minat        = $_POST["minat"] ?? [];
	$prodi        = trim((string) ($_POST["prodi"] ?? ""));
	$pesan        = trim((string) ($_POST["pesan"] ?? ""));

	if (!is_array($minat)) {
		$minat = [];
	}

	$minatString = implode(", ", $minat);
	$semesterInt = (int) $semesterForm;

	// Simpan sementara ke oldData untuk berjaga-jaga jika proses gagal
	$submittedData = [
		"id"          => $idForm > 0 ? (string) $idForm : "",
		"nama"        => $nama,
		"email"       => $email,
		"semester"    => $semesterForm,
		"tanggal"     => $tanggal,
		"jenis_pesan" => $jenisPesan,
		"minat"       => $minat,
		"prodi"       => $prodi,
		"pesan"       => $pesan,
	];

	// --- PROSES UBAH (UPDATE) ---
	if ($aksi === "update" && $idForm > 0) {
		$sqlUpdate = "UPDATE `tbl_kontak_2611510008` SET `nama` = ?, `email` = ?, `semester` = ?, `tanggal` = ?, `jenis_pesan` = ?, `minat` = ?, `prodi` = ?, `pesan` = ? WHERE `id` = ?";
		$stmtUpd = mysqli_prepare($conn, $sqlUpdate);

		if ($stmtUpd) {
			mysqli_stmt_bind_param(
				$stmtUpd,
				"ssisssssi",
				$nama,
				$email,
				$semesterInt,
				$tanggal,
				$jenisPesan,
				$minatString,
				$prodi,
				$pesan,
				$idForm
			);

			if (mysqli_stmt_execute($stmtUpd)) {
				$_SESSION["flash_message"] = [
					"type" => "success",
					"text" => "Data kontak berhasil diperbarui."
				];
				mysqli_stmt_close($stmtUpd);

				// PRG kembali ke tampilan normal
				header("Location: index.php#contact");
				exit;
			} else {
				$_SESSION["flash_message"] = [
					"type" => "error",
					"text" => "Gagal memperbarui data: " . mysqli_stmt_error($stmtUpd)
				];
				$_SESSION["old_data"] = $submittedData;
				mysqli_stmt_close($stmtUpd);

				header("Location: index.php?edit=" . $idForm . "#contact");
				exit;
			}
		} else {
			$_SESSION["flash_message"] = [
				"type" => "error",
				"text" => "Gagal menyiapkan kueri ubah: " . mysqli_error($conn)
			];
			$_SESSION["old_data"] = $submittedData;

			header("Location: index.php?edit=" . $idForm . "#contact");
			exit;
		}
	}

	// --- PROSES SIMPAN BARU (INSERT) ---
	$sqlInsert = "INSERT INTO `tbl_kontak_2611510008` (`nama`, `email`, `semester`, `tanggal`, `jenis_pesan`, `minat`, `prodi`, `pesan`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
	$stmt = mysqli_prepare($conn, $sqlInsert);

	if ($stmt) {
		mysqli_stmt_bind_param(
			$stmt,
			"ssisssss",
			$nama,
			$email,
			$semesterInt,
			$tanggal,
			$jenisPesan,
			$minatString,
			$prodi,
			$pesan
		);

		if (mysqli_stmt_execute($stmt)) {
			$_SESSION["flash_message"] = [
				"type" => "success",
				"text" => "Data berhasil disimpan ke basis data."
			];
		} else {
			$_SESSION["flash_message"] = [
				"type" => "error",
				"text" => "Gagal menyimpan data: " . mysqli_stmt_error($stmt)
			];
			$_SESSION["old_data"] = $submittedData;
		}

		mysqli_stmt_close($stmt);
	} else {
		$_SESSION["flash_message"] = [
			"type" => "error",
			"text" => "Gagal menyiapkan kueri: " . mysqli_error($conn)
		];
		$_SESSION["old_data"] = $submittedData;
	}

	// PRG: mengarahkan kembali ke halaman sebelum menghasilkan keluaran HTML.
	header("Location: index.php#contact");
	exit;
}

// Operasi READ pada tbl_kontak_2611510008 menggunakan kueri SELECT
$sqlKontak = "SELECT id, nama, email, semester, tanggal, jenis_pesan, minat, prodi, pesan FROM tbl_kontak_2611510008 ORDER BY id DESC";
$resultKontak = mysqli_query($conn, $sqlKontak);

$errorQueryKontak = "";
$daftarKontak = [];

if (!$resultKontak) {
	$errorQueryKontak = "Gagal mengambil data kontak: " . mysqli_error($conn);
} else {
	while ($row = mysqli_fetch_assoc($resultKontak)) {
		$daftarKontak[] = $row;
	}
	mysqli_free_result($resultKontak);
}

// P6: PHP dasar dan pemrograman sisi peladen
// Bagian 1: Variabel dan konstanta
$nim = "2611510008";
$namaMahasiswa = "Afriza Hendriansyah";
$programStudi = "TI";
$tahunAkademik = "2026/2027";
$semester = 4;
$ipk = 3.75;
$statusAktif = true;
$catatanTambahan = null;

const NAMA_MATA_KULIAH = "Pemrograman Web Dasar";
const PROFIL_GITHUB = "captani";

// Bagian 2: Operator
$batasSemester = 8;
$sisaSemester = $batasSemester - $semester;
$semesterValid = $semester >= 1 && $semester <= $batasSemester;
$statusSemester = ($semesterValid && $statusAktif) ? "Sesuai rentang" : "Perlu diperiksa";

// Bagian 3: Percabangan if-elseif-else
if ($semester < 3) {
	$keteranganSemester = "Semester awal";
} elseif ($semester <= 6) {
	$keteranganSemester = "Semester menengah";
} else {
	$keteranganSemester = "Semester akhir";
}

$namaProdi = ($programStudi == "SI") ? "Sistem Informasi" : (($programStudi == "TI") ? "Teknik Informatika" : "Lainnya");

// Bagian 4: Percabangan switch-case-default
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

// P9: Larik terindeks untuk menyimpan teknologi web yang dipelajari.
$teknologiWeb = ["HTML", "CSS", "JavaScript", "PHP", "MySQL"];

// Penanda mode form (Ubah atau Tambah baru)
$isEditMode = (!empty($oldData["id"]) && (int) $oldData["id"] > 0);
$oldMinat   = is_array($oldData["minat"] ?? null) ? $oldData["minat"] : [];
?>
<!doctype html>
<html lang="id">

<head>
	<meta charset="UTF-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<title>Profil Mahasiswa</title>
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
			</ul>
		</nav>
	</header>

	<main>
		<section id="home">
			<h2>Selamat Datang</h2>
			<p>Halo, saya <?= tebal($namaMahasiswa); ?>. Saya sedang mempelajari matakuliah <strong><?= bersihkan(NAMA_MATA_KULIAH); ?></strong> pada tahun akademik <?= bersihkan($tahunAkademik); ?>.</p>

			<img src="img/foto-profil.PNG" alt="Foto profil Nama Mahasiswa" />
		</section>

		<section id="about">
			<h2>Tentang Saya</h2>

			<article>
				<h3>Profil Singkat</h3>
				<p>Program Studi: <?= bersihkan($namaProdi . " (" . $programStudi . ")"); ?></p>
				<p>Fokus program studi: <?= bersihkan($fokusProgramStudi); ?></p>
				<p>Status mahasiswa: <?= $statusAktif ? "Aktif" : "Tidak aktif"; ?></p>
				<p>Semester: <?= bersihkan($semester . " (" . $keteranganSemester . ")"); ?></p>
				<p>Sisa semester hingga batas: <?= bersihkan($sisaSemester); ?></p>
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

				<!-- P9: contoh penggunaan array terindeks -->
				<h3>Teknologi Web yang Dipelajari</h3>

				<p>
					Teknologi pertama yang dipelajari:
					<?= bersihkan($teknologiWeb[0]); ?>
				</p>

				<p>Daftar teknologi yang dipelajari:</p>

				<ul>
					<?php foreach ($teknologiWeb as $teknologi): ?>
						<li><?= bersihkan($teknologi); ?></li>
					<?php endforeach; ?>
				</ul>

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

				<?php
				// Tampilkan hasil flash message
				if (isset($_SESSION["flash_message"])):
					$flashClass = ($_SESSION["flash_message"]["type"] === "success")
						? "form-feedback-success"
						: "form-feedback-error";
				?>
					<p class="<?= $flashClass; ?>" role="status" aria-live="polite">
						<?= bersihkan($_SESSION["flash_message"]["text"]); ?>
					</p>
					<?php unset($_SESSION["flash_message"]); ?>
				<?php endif; ?>

				<!-- Penanda aksi insert atau update -->
				<input type="hidden" name="aksi" value="<?= $isEditMode ? "update" : "insert"; ?>" />
				<?php if ($isEditMode): ?>
					<input type="hidden" name="id" value="<?= bersihkan((string) $oldData["id"]); ?>" />
				<?php endif; ?>

				<div class="form-group">
					<label for="nama">Nama Lengkap</label><br />
					<input
						class="input-form"
						type="text"
						id="nama"
						name="nama"
						value="<?= bersihkan($oldData["nama"] ?? ""); ?>"
						placeholder="Masukkan nama lengkap"
						minlength="3"
						maxlength="50"
						required />
				</div>

				<div class="form-group">
					<label for="email">Email</label><br />
					<input
						class="input-form"
						type="email"
						id="email"
						name="email"
						value="<?= bersihkan($oldData["email"] ?? ""); ?>"
						placeholder="nama@email.com"
						required />
				</div>

				<div class="form-group">
					<label for="semester">Semester</label><br />
					<input
						class="input-form"
						type="number"
						id="semester"
						name="semester"
						value="<?= bersihkan($oldData["semester"] ?? ""); ?>"
						min="1"
						max="14"
						required />
				</div>

				<div class="form-group">
					<label for="tanggal">Tanggal Kunjungan</label><br />
					<input
						class="input-form"
						type="date"
						id="tanggal"
						name="tanggal"
						value="<?= bersihkan($oldData["tanggal"] ?? ""); ?>"
						required />
				</div>

				<div class="form-group">
					<p>Jenis Pesan</p>
					<input
						type="radio"
						id="pertanyaan"
						name="jenis_pesan"
						value="pertanyaan"
						<?= (($oldData["jenis_pesan"] ?? "") === "pertanyaan") ? "checked" : ""; ?>
						required />
					<label for="pertanyaan">Pertanyaan</label>

					<input
						type="radio"
						id="saran"
						name="jenis_pesan"
						value="saran"
						<?= (($oldData["jenis_pesan"] ?? "") === "saran") ? "checked" : ""; ?> />
					<label for="saran">Saran</label>
				</div>

				<div class="form-group">
					<p>Topik yang Diminati</p>
					<input
						type="checkbox"
						id="minat-html"
						name="minat[]"
						value="HTML"
						<?= in_array("HTML", $oldMinat, true) ? "checked" : ""; ?> />
					<label for="minat-html">HTML</label>

					<input
						type="checkbox"
						id="minat-css"
						name="minat[]"
						value="CSS"
						<?= in_array("CSS", $oldMinat, true) ? "checked" : ""; ?> />
					<label for="minat-css">CSS</label>
				</div>

				<div class="form-group">
					<label for="prodi">Program Studi</label><br />
					<select class="input-form" id="prodi" name="prodi" required>
						<option value="">-- Pilih Program Studi --</option>
						<option value="SI" <?= (($oldData["prodi"] ?? "") === "SI") ? "selected" : ""; ?>>Sistem Informasi</option>
						<option value="TI" <?= (($oldData["prodi"] ?? "") === "TI") ? "selected" : ""; ?>>Teknik Informatika</option>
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
						required><?= bersihkan($oldData["pesan"] ?? ""); ?></textarea>
				</div>

				<button type="submit"><?= $isEditMode ? "Perbarui" : "Kirim"; ?></button>
				<?php if ($isEditMode): ?>
					<a href="index.php#contact" class="btn-batal-edit">Batal Ubah</a>
				<?php else: ?>
					<button type="reset">Batal</button>
				<?php endif; ?>
				<p class="form-feedback" data-form-feedback aria-live="polite"></p>
			</form>

			<!-- Menampilkan data dari tbl_kontak_2611510008 tersusun ke bawah seperti Data Formulir -->
			<section id="hasilKontak" aria-live="polite">
				<h3>Daftar Pesan Kontak (Basis Data)</h3>

				<?php if ($errorQueryKontak !== ""): ?>
					<p class="form-feedback-error"><?= bersihkan($errorQueryKontak); ?></p>
				<?php elseif (count($daftarKontak) === 0): ?>
					<p>Belum ada data kontak yang tersedia di dalam basis data.</p>
				<?php else: ?>
					<?php $no = 1; ?>
					<?php foreach ($daftarKontak as $kontak): ?>
						<article class="submission-result contact-card">
							<h4>Data Kontak #<?= $no++; ?></h4>
							<div class="card-actions">
								<a href="index.php?edit=<?= (int) $kontak["id"]; ?>#contact" class="btn-edit">Ubah</a>
								<form action="index.php" method="post" class="inline-delete-form" onsubmit="return confirm('Yakin ingin menghapus data kontak ini?');">
									<input type="hidden" name="aksi" value="delete" />
									<input type="hidden" name="id" value="<?= (int) $kontak["id"]; ?>" />
									<button type="submit" class="btn-delete">Hapus</button>
								</form>
							</div>
							<p><strong>Nama Lengkap:</strong> <?= bersihkan($kontak["nama"]); ?></p>
							<p><strong>Email:</strong> <?= bersihkan($kontak["email"]); ?></p>
							<p><strong>Semester:</strong> <?= bersihkan((string) $kontak["semester"]); ?></p>
							<p><strong>Tanggal Kunjungan:</strong> <?= bersihkan($kontak["tanggal"]); ?></p>
							<p><strong>Jenis Pesan:</strong> <?= bersihkan($kontak["jenis_pesan"]); ?></p>
							<p><strong>Topik yang Diminati:</strong> <?= bersihkan($kontak["minat"]); ?></p>
							<p><strong>Program Studi:</strong> <?= bersihkan($kontak["prodi"]); ?></p>
							<p><strong>Pesan:</strong> <?= nl2br(bersihkan($kontak["pesan"])); ?></p>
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