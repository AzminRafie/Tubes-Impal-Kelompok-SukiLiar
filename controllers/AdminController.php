<?php

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../models/Mobil.php';
require_once __DIR__ . '/../models/Rental.php';
require_once __DIR__ . '/../models/Pembayaran.php';

class AdminController {
    public const MAX_UPLOAD_BYTES = 5242880; // 5 MB
    public const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
    ];
    public const STATUS_SEDIAN_VALID = ['Tersedia', 'Disewa'];
    public const TRANSMISI_VALID     = ['Manual', 'Matic'];
    public const STATUS_PESANAN_VALID = [
        'Menunggu Pembayaran',
        'Menunggu Verifikasi',
        'Disewa',
        'Selesai',
        'Dibatalkan',
    ];

    private ?string $adminRole;
    private ?PDO $db = null;
    private ?string $lastError = null;
    private ?string $lastSuccess = null;

    // Konteks operasi untuk method signature sesuai Class Diagram
    private array $editPayload = [];
    private ?string $editFotoInputKey = null;
    private string $verifyDocType = 'both'; // 'payment' | 'ktp' | 'both'
    private string $verifyDecision = 'approve'; // 'approve' | 'reject'
    private ?string $verifyReason = null;

    public function __construct(?string $adminRole = 'admin', ?PDO $pdo = null) {
        $this->adminRole = $adminRole;
        if ($pdo !== null) {
            $this->db = $pdo;
        } elseif (function_exists('db')) {
            $this->db = db();
        }
        if ($this->db !== null) {
            $this->ensureSchemaColumns();
        }
    }

    // ─── Schema Guard (aman untuk DB yang sudah ada) ────────

    private function ensureSchemaColumns(): void {
        static $checked = false;
        if ($checked || !$this->db) {
            return;
        }
        $checked = true;

        try {
            $colsRental = $this->db->query('SHOW COLUMNS FROM rental')->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('status_ktp', $colsRental, true)) {
                $this->db->exec("ALTER TABLE rental ADD COLUMN status_ktp VARCHAR(30) NOT NULL DEFAULT 'Menunggu Verifikasi'");
                $this->db->exec("UPDATE rental SET status_ktp = 'Terverifikasi' WHERE status_pesanan IN ('Disewa', 'Selesai')");
            }
            if (!in_array('catatan_ktp', $colsRental, true)) {
                $this->db->exec("ALTER TABLE rental ADD COLUMN catatan_ktp TEXT NULL");
            }

            $colsBayar = $this->db->query('SHOW COLUMNS FROM pembayaran')->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('catatan_penolakan', $colsBayar, true)) {
                $this->db->exec("ALTER TABLE pembayaran ADD COLUMN catatan_penolakan TEXT NULL");
            }
        } catch (Throwable $e) {
            // Biarkan tetap berjalan jika user DB tidak memiliki hak ALTER
        }
    }

    // ─── Konteks & Getter Status ─────────────────────────────

    public function getLastError(): ?string {
        return $this->lastError;
    }

    public function getLastSuccess(): ?string {
        return $this->lastSuccess;
    }

    public function setEditData(array $data, ?string $fotoInputKey = null): void {
        $this->editPayload = $data;
        $this->editFotoInputKey = $fotoInputKey;
    }

    public function setVerifikasiContext(string $docType, string $decision, ?string $reason = null): void {
        $this->verifyDocType  = in_array($docType, ['payment', 'ktp', 'both'], true) ? $docType : 'both';
        $this->verifyDecision = $decision === 'reject' ? 'reject' : 'approve';
        $this->verifyReason   = $reason !== null ? trim($reason) : null;
    }

    // ─── Method Utama Sesuai Class Diagram ───────────────────

    // +boolean tambahMobil(Mobil data)
    public function tambahMobil(Mobil $data): bool {
        $this->lastError = null;
        $this->lastSuccess = null;

        if (!$this->db) {
            $this->lastError = 'Koneksi database tidak tersedia.';
            return false;
        }

        $nama      = trim((string)$data->getNamaMobil());
        $plat      = strtoupper(trim((string)$data->getPlatNomor()));
        $harga     = (int)($data->getHargaPerhari() ?? 0);
        $kursi     = (int)($data->getKapasitasKursi() ?? 0);
        $transmisi = $this->normalisasiTransmisi((string)$data->getTransmisi());
        $status    = $this->normalisasiStatusMobil((string)$data->getStatusSediaan());

        if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
            $this->lastError = 'Nama mobil wajib diisi (2–100 karakter).';
            return false;
        }
        if (mb_strlen($plat) < 3 || mb_strlen($plat) > 20) {
            $this->lastError = 'Plat nomor wajib diisi dengan benar (mis. D 1234 ABC).';
            return false;
        }
        if ($harga <= 0) {
            $this->lastError = 'Harga per hari harus lebih dari 0.';
            return false;
        }
        if ($kursi < 2 || $kursi > 20) {
            $this->lastError = 'Kapasitas kursi harus antara 2 hingga 20.';
            return false;
        }

        // Cek duplikasi plat nomor
        $stmtCek = $this->db->prepare('SELECT mobil_id FROM mobil WHERE UPPER(plat_nomor) = :plat LIMIT 1');
        $stmtCek->execute([':plat' => $plat]);
        if ($stmtCek->fetch()) {
            $this->lastError = 'Plat nomor "' . $plat . '" sudah terdaftar pada mobil lain.';
            return false;
        }

        $fotoNama = $data->getFotoMobil();
        if (isset($_FILES['foto_mobil']) && ($_FILES['foto_mobil']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploaded = $this->prosesUploadFotoMobil('foto_mobil');
            if ($uploaded === null) {
                return false;
            }
            $fotoNama = $uploaded;
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO mobil (nama_mobil, plat_nomor, harga_perhari, kapasitas_kursi, transmisi, foto_mobil, status_sediaan)
                 VALUES (:nama, :plat, :harga, :kursi, :transmisi, :foto, :status)'
            );
            $stmt->execute([
                ':nama'      => $nama,
                ':plat'      => $plat,
                ':harga'     => $harga,
                ':kursi'     => $kursi,
                ':transmisi' => $transmisi,
                ':foto'      => $fotoNama,
                ':status'    => $status,
            ]);
            $data->setMobilId((int)$this->db->lastInsertId());
            $data->setFotoMobil($fotoNama);
            $this->lastSuccess = 'Mobil "' . $nama . '" berhasil ditambahkan ke armada.';
            return true;
        } catch (Throwable $e) {
            if (!empty($uploaded)) {
                $this->hapusFotoMobil($uploaded);
            }
            $this->lastError = 'Gagal menyimpan data mobil ke database.';
            return false;
        }
    }

    // +boolean editMobil(int mobilId)
    public function editMobil(int $mobilId): bool {
        $this->lastError = null;
        $this->lastSuccess = null;

        if (!$this->db || $mobilId <= 0) {
            $this->lastError = 'Data mobil tidak valid.';
            return false;
        }

        $stmt = $this->db->prepare('SELECT * FROM mobil WHERE mobil_id = :id LIMIT 1');
        $stmt->execute([':id' => $mobilId]);
        $existing = $stmt->fetch();
        if (!$existing) {
            $this->lastError = 'Mobil tidak ditemukan.';
            return false;
        }

        $nama      = trim((string)($this->editPayload['nama_mobil'] ?? $existing['nama_mobil']));
        $plat      = strtoupper(trim((string)($this->editPayload['plat_nomor'] ?? $existing['plat_nomor'])));
        $harga     = (int)($this->editPayload['harga_perhari'] ?? $existing['harga_perhari']);
        $kursi     = (int)($this->editPayload['kapasitas_kursi'] ?? $existing['kapasitas_kursi']);
        $transmisi = $this->normalisasiTransmisi((string)($this->editPayload['transmisi'] ?? $existing['transmisi']));
        $status    = $this->normalisasiStatusMobil((string)($this->editPayload['status_sediaan'] ?? $existing['status_sediaan']));

        if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
            $this->lastError = 'Nama mobil wajib diisi (2–100 karakter).';
            return false;
        }
        if (mb_strlen($plat) < 3 || mb_strlen($plat) > 20) {
            $this->lastError = 'Plat nomor wajib diisi dengan benar.';
            return false;
        }
        if ($harga <= 0) {
            $this->lastError = 'Harga per hari harus lebih dari 0.';
            return false;
        }
        if ($kursi < 2 || $kursi > 20) {
            $this->lastError = 'Kapasitas kursi harus antara 2 hingga 20.';
            return false;
        }

        $stmtCek = $this->db->prepare('SELECT mobil_id FROM mobil WHERE UPPER(plat_nomor) = :plat AND mobil_id <> :id LIMIT 1');
        $stmtCek->execute([':plat' => $plat, ':id' => $mobilId]);
        if ($stmtCek->fetch()) {
            $this->lastError = 'Plat nomor "' . $plat . '" sudah digunakan mobil lain.';
            return false;
        }

        $fotoNama = $existing['foto_mobil'];
        $newUploaded = null;
        $fileKey = $this->editFotoInputKey ?? 'foto_mobil';
        if (isset($_FILES[$fileKey]) && ($_FILES[$fileKey]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $newUploaded = $this->prosesUploadFotoMobil($fileKey);
            if ($newUploaded === null) {
                return false;
            }
            $fotoNama = $newUploaded;
        }

        try {
            $stmtUp = $this->db->prepare(
                'UPDATE mobil
                 SET nama_mobil = :nama,
                     plat_nomor = :plat,
                     harga_perhari = :harga,
                     kapasitas_kursi = :kursi,
                     transmisi = :transmisi,
                     foto_mobil = :foto,
                     status_sediaan = :status
                 WHERE mobil_id = :id'
            );
            $stmtUp->execute([
                ':nama'      => $nama,
                ':plat'      => $plat,
                ':harga'     => $harga,
                ':kursi'     => $kursi,
                ':transmisi' => $transmisi,
                ':foto'      => $fotoNama,
                ':status'    => $status,
                ':id'        => $mobilId,
            ]);

            if ($newUploaded && !empty($existing['foto_mobil']) && $existing['foto_mobil'] !== $newUploaded) {
                $this->hapusFotoMobil($existing['foto_mobil']);
            }
            $this->lastSuccess = 'Perubahan data mobil "' . $nama . '" berhasil disimpan.';
            return true;
        } catch (Throwable $e) {
            if ($newUploaded) {
                $this->hapusFotoMobil($newUploaded);
            }
            $this->lastError = 'Gagal memperbarui data mobil.';
            return false;
        }
    }

    // +boolean hapusMobil(int mobilId)
    public function hapusMobil(int $mobilId): bool {
        $this->lastError = null;
        $this->lastSuccess = null;

        if (!$this->db || $mobilId <= 0) {
            $this->lastError = 'ID mobil tidak valid.';
            return false;
        }

        $stmt = $this->db->prepare('SELECT mobil_id, nama_mobil, foto_mobil FROM mobil WHERE mobil_id = :id LIMIT 1');
        $stmt->execute([':id' => $mobilId]);
        $mobil = $stmt->fetch();
        if (!$mobil) {
            $this->lastError = 'Mobil tidak ditemukan.';
            return false;
        }

        // Cek pesanan aktif terlebih dahulu
        $stmtAktif = $this->db->prepare(
            "SELECT COUNT(*) FROM rental
             WHERE mobil_id = :id AND status_pesanan IN ('Menunggu Pembayaran', 'Menunggu Verifikasi', 'Disewa')"
        );
        $stmtAktif->execute([':id' => $mobilId]);
        if ((int)$stmtAktif->fetchColumn() > 0) {
            $this->lastError = 'Mobil "' . $mobil['nama_mobil'] . '" tidak dapat dihapus karena masih memiliki pesanan aktif.';
            return false;
        }

        // Cek riwayat rental agar tidak melanggar foreign key constraint
        $stmtRiwayat = $this->db->prepare('SELECT COUNT(*) FROM rental WHERE mobil_id = :id');
        $stmtRiwayat->execute([':id' => $mobilId]);
        if ((int)$stmtRiwayat->fetchColumn() > 0) {
            $this->lastError = 'Mobil "' . $mobil['nama_mobil'] . '" memiliki riwayat transaksi sehingga tidak dapat dihapus permanen.';
            return false;
        }

        try {
            $stmtDel = $this->db->prepare('DELETE FROM mobil WHERE mobil_id = :id');
            $stmtDel->execute([':id' => $mobilId]);
            if (!empty($mobil['foto_mobil'])) {
                $this->hapusFotoMobil($mobil['foto_mobil']);
            }
            $this->lastSuccess = 'Mobil "' . $mobil['nama_mobil'] . '" berhasil dihapus.';
            return true;
        } catch (Throwable $e) {
            $this->lastError = 'Gagal menghapus mobil dari database.';
            return false;
        }
    }

    // +boolean verifikasiDokumen(int rentalId)
    public function verifikasiDokumen(int $rentalId): bool {
        $this->lastError = null;
        $this->lastSuccess = null;

        if (!$this->db || $rentalId <= 0) {
            $this->lastError = 'ID pesanan tidak valid.';
            return false;
        }

        if ($this->verifyDecision === 'reject' && mb_strlen((string)$this->verifyReason) < 3) {
            $this->lastError = 'Alasan penolakan wajib diisi minimal 3 karakter.';
            return false;
        }

        try {
            $this->db->beginTransaction();

            $stmtRental = $this->db->prepare(
                'SELECT rental_id, mobil_id, foto_ktp, status_pesanan, status_ktp
                 FROM rental WHERE rental_id = :rid FOR UPDATE'
            );
            $stmtRental->execute([':rid' => $rentalId]);
            $rental = $stmtRental->fetch();

            if (!$rental) {
                $this->db->rollBack();
                $this->lastError = 'Data pesanan tidak ditemukan.';
                return false;
            }

            if (in_array($rental['status_pesanan'], ['Selesai', 'Dibatalkan'], true)) {
                $this->db->rollBack();
                $this->lastError = 'Pesanan yang sudah selesai atau dibatalkan tidak dapat diverifikasi ulang.';
                return false;
            }

            if ($this->verifyDocType === 'payment' || $this->verifyDocType === 'both') {
                $stmtPay = $this->db->prepare(
                    'SELECT pembayaran_id, bukti_transfer, status_pembayaran
                     FROM pembayaran WHERE rental_id = :rid ORDER BY pembayaran_id DESC LIMIT 1 FOR UPDATE'
                );
                $stmtPay->execute([':rid' => $rentalId]);
                $pay = $stmtPay->fetch();

                if (!$pay || empty($pay['bukti_transfer'])) {
                    $this->db->rollBack();
                    $this->lastError = 'Customer belum mengunggah bukti pembayaran untuk pesanan ini.';
                    return false;
                }

                if ($this->verifyDecision === 'approve') {
                    $stmtUpPay = $this->db->prepare(
                        "UPDATE pembayaran SET status_pembayaran = 'Lunas', catatan_penolakan = NULL WHERE pembayaran_id = :pid"
                    );
                    $stmtUpPay->execute([':pid' => (int)$pay['pembayaran_id']]);
                } else {
                    $stmtUpPay = $this->db->prepare(
                        "UPDATE pembayaran SET status_pembayaran = 'Ditolak', catatan_penolakan = :reason WHERE pembayaran_id = :pid"
                    );
                    $stmtUpPay->execute([
                        ':reason' => $this->verifyReason,
                        ':pid'    => (int)$pay['pembayaran_id'],
                    ]);
                    // Kembalikan status pesanan ke Menunggu Pembayaran jika masih menunggu verifikasi
                    if ($rental['status_pesanan'] === 'Menunggu Verifikasi') {
                        $stmtUpR = $this->db->prepare("UPDATE rental SET status_pesanan = 'Menunggu Pembayaran' WHERE rental_id = :rid");
                        $stmtUpR->execute([':rid' => $rentalId]);
                    }
                }
            }

            if ($this->verifyDocType === 'ktp' || $this->verifyDocType === 'both') {
                if (empty($rental['foto_ktp'])) {
                    $this->db->rollBack();
                    $this->lastError = 'Foto KTP / jaminan belum diunggah oleh customer.';
                    return false;
                }

                if ($this->verifyDecision === 'approve') {
                    $stmtUpKtp = $this->db->prepare(
                        "UPDATE rental SET status_ktp = 'Terverifikasi', catatan_ktp = NULL WHERE rental_id = :rid"
                    );
                    $stmtUpKtp->execute([':rid' => $rentalId]);
                } else {
                    $stmtUpKtp = $this->db->prepare(
                        "UPDATE rental SET status_ktp = 'Ditolak', catatan_ktp = :reason WHERE rental_id = :rid"
                    );
                    $stmtUpKtp->execute([
                        ':reason' => $this->verifyReason,
                        ':rid'    => $rentalId,
                    ]);
                }
            }

            $this->db->commit();

            if ($this->verifyDecision === 'approve') {
                $label = $this->verifyDocType === 'payment' ? 'Bukti pembayaran' : ($this->verifyDocType === 'ktp' ? 'Dokumen KTP / SIM' : 'Semua dokumen');
                $this->lastSuccess = $label . ' berhasil disetujui.';
            } else {
                $label = $this->verifyDocType === 'payment' ? 'Bukti pembayaran' : ($this->verifyDocType === 'ktp' ? 'Dokumen KTP / SIM' : 'Dokumen');
                $this->lastSuccess = $label . ' ditolak dengan catatan untuk customer.';
            }
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->lastError = 'Gagal memperbarui status verifikasi dokumen.';
            return false;
        }
    }

    // +void updateStatusRental(int rentalId, String status)
    public function updateStatusRental(int $rentalId, string $status): void {
        $this->lastError = null;
        $this->lastSuccess = null;

        if (!$this->db || $rentalId <= 0) {
            $this->lastError = 'ID rental tidak valid.';
            return;
        }
        if (!in_array($status, self::STATUS_PESANAN_VALID, true)) {
            $this->lastError = 'Status rental tidak dikenali.';
            return;
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                'SELECT r.rental_id, r.mobil_id, r.tanggal_mulai, r.status_pesanan, r.status_ktp,
                        p.status_pembayaran
                 FROM rental r
                 LEFT JOIN pembayaran p ON p.pembayaran_id = (
                     SELECT MAX(p2.pembayaran_id) FROM pembayaran p2 WHERE p2.rental_id = r.rental_id
                 )
                 WHERE r.rental_id = :rid
                 FOR UPDATE'
            );
            $stmt->execute([':rid' => $rentalId]);
            $rental = $stmt->fetch();

            if (!$rental) {
                $this->db->rollBack();
                $this->lastError = 'Pesanan tidak ditemukan.';
                return;
            }

            if ($status === 'Disewa') {
                $payOk = ($rental['status_pembayaran'] ?? '') === 'Lunas';
                $ktpOk = ($rental['status_ktp'] ?? '') === 'Terverifikasi';
                if (!$payOk || !$ktpOk) {
                    $this->db->rollBack();
                    $this->lastError = 'Setujui bukti pembayaran dan dokumen KTP / SIM terlebih dahulu sebelum mengonfirmasi pesanan.';
                    return;
                }
            }

            $stmtUp = $this->db->prepare('UPDATE rental SET status_pesanan = :status WHERE rental_id = :rid');
            $stmtUp->execute([':status' => $status, ':rid' => $rentalId]);

            $mobilId = (int)$rental['mobil_id'];
            if ($status === 'Disewa') {
                $stmtMob = $this->db->prepare("UPDATE mobil SET status_sediaan = 'Disewa' WHERE mobil_id = :mid");
                $stmtMob->execute([':mid' => $mobilId]);
            } elseif (in_array($status, ['Selesai', 'Dibatalkan'], true)) {
                $stmtOther = $this->db->prepare(
                    "SELECT COUNT(*) FROM rental WHERE mobil_id = :mid AND status_pesanan = 'Disewa' AND rental_id <> :rid"
                );
                $stmtOther->execute([':mid' => $mobilId, ':rid' => $rentalId]);
                if ((int)$stmtOther->fetchColumn() === 0) {
                    $stmtMob = $this->db->prepare("UPDATE mobil SET status_sediaan = 'Tersedia' WHERE mobil_id = :mid");
                    $stmtMob->execute([':mid' => $mobilId]);
                }
            }

            $this->db->commit();

            $kode = kodeBooking($rentalId, $rental['tanggal_mulai']);
            $this->lastSuccess = match ($status) {
                'Disewa'     => 'Pesanan ' . $kode . ' berhasil dikonfirmasi. Status mobil kini Rented.',
                'Selesai'    => 'Pesanan ' . $kode . ' ditandai selesai. Mobil kembali tersedia.',
                'Dibatalkan' => 'Pesanan ' . $kode . ' telah dibatalkan.',
                default      => 'Status pesanan ' . $kode . ' diperbarui menjadi ' . $status . '.',
            };
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->lastError = 'Gagal memperbarui status rental.';
        }
    }

    // ─── Query Data untuk Dashboard Admin ────────────────────

    public function getDashboardData(): array {
        if (!$this->db) {
            return [
                'cars'          => [],
                'carStats'      => ['total' => 0, 'available' => 0, 'rented' => 0],
                'verifications' => [],
                'verifyStats'   => ['total' => 0, 'pending' => 0, 'rented' => 0],
            ];
        }

        // 1. Ambil seluruh daftar mobil
        $cars = $this->db->query(
            'SELECT mobil_id, nama_mobil, plat_nomor, harga_perhari, kapasitas_kursi, transmisi, foto_mobil, status_sediaan
             FROM mobil
             ORDER BY mobil_id ASC'
        )->fetchAll();

        // Ambil rental aktif ('Disewa') untuk ditampilkan sebagai Tenant details di View/Edit Car
        $activeRentals = $this->db->query(
            "SELECT r.rental_id, r.mobil_id, r.tanggal_mulai, r.tanggal_selesai, r.total_harga,
                    r.alamat_penjemputan, r.status_pesanan,
                    u.nama AS customer_nama, u.email AS customer_email
             FROM rental r
             JOIN user u ON u.user_id = r.user_id
             WHERE r.status_pesanan = 'Disewa'
             ORDER BY r.rental_id DESC"
        )->fetchAll();

        $tenantByMobil = [];
        foreach ($activeRentals as $ar) {
            $mid = (int)$ar['mobil_id'];
            if (!isset($tenantByMobil[$mid])) {
                $ar['kode']   = kodeBooking((int)$ar['rental_id'], $ar['tanggal_mulai']);
                $ar['durasi'] = durasiHari($ar['tanggal_mulai'], $ar['tanggal_selesai']);
                $ar['rentang'] = rentangTanggal($ar['tanggal_mulai'], $ar['tanggal_selesai']);
                $tenantByMobil[$mid] = $ar;
            }
        }

        $availCount = 0;
        $rentedCount = 0;
        foreach ($cars as &$car) {
            $mid = (int)$car['mobil_id'];
            $car['kode_mobil']    = 'CAR-' . str_pad((string)$mid, 3, '0', STR_PAD_LEFT);
            $car['foto_url']      = $this->fotoMobilUrl($car['foto_mobil']);
            $car['active_tenant'] = $tenantByMobil[$mid] ?? null;
            if ($car['status_sediaan'] === 'Tersedia') {
                $availCount++;
            } else {
                $rentedCount++;
            }
        }
        unset($car);

        // 2. Ambil seluruh pesanan beserta user, mobil, dan pembayaran terbaru
        $verifications = $this->db->query(
            "SELECT r.rental_id, r.user_id, r.mobil_id, r.tanggal_mulai, r.tanggal_selesai,
                    r.total_harga, r.alamat_penjemputan, r.foto_ktp, r.status_pesanan,
                    r.status_ktp, r.catatan_ktp,
                    u.nama AS customer_nama, u.email AS customer_email,
                    m.nama_mobil, m.plat_nomor, m.harga_perhari, m.transmisi,
                    p.pembayaran_id, p.metode_pembayaran, COALESCE(p.jumlah_bayar, r.total_harga) AS jumlah_bayar,
                    p.bukti_transfer, p.status_pembayaran, p.catatan_penolakan
             FROM rental r
             JOIN user u ON u.user_id = r.user_id
             JOIN mobil m ON m.mobil_id = r.mobil_id
             LEFT JOIN pembayaran p ON p.pembayaran_id = (
                 SELECT MAX(p2.pembayaran_id) FROM pembayaran p2 WHERE p2.rental_id = r.rental_id
             )
             ORDER BY
               CASE r.status_pesanan
                 WHEN 'Menunggu Verifikasi' THEN 0
                 WHEN 'Menunggu Pembayaran' THEN 1
                 WHEN 'Disewa' THEN 2
                 WHEN 'Selesai' THEN 3
                 ELSE 4
               END,
               r.rental_id DESC"
        )->fetchAll();

        $pendingCount = 0;
        $activeBookingCount = 0;
        foreach ($verifications as &$v) {
            $rid = (int)$v['rental_id'];
            $v['kode']    = kodeBooking($rid, $v['tanggal_mulai']);
            $v['durasi']  = durasiHari($v['tanggal_mulai'], $v['tanggal_selesai']);
            $v['rentang'] = rentangTanggal($v['tanggal_mulai'], $v['tanggal_selesai']);
            $v['bukti_url'] = $this->uploadPublicUrl($v['bukti_transfer'] ?? null, 'bukti_transfer');
            $v['ktp_url']   = $this->uploadPublicUrl($v['foto_ktp'] ?? null, 'ktp');
            $v['bukti_filename'] = !empty($v['bukti_transfer']) ? basename(str_replace('\\', '/', $v['bukti_transfer'])) : null;
            $v['ktp_filename']   = !empty($v['foto_ktp']) ? basename(str_replace('\\', '/', $v['foto_ktp'])) : null;

            $v['payment_approved'] = ($v['status_pembayaran'] ?? '') === 'Lunas';
            $v['payment_rejected'] = ($v['status_pembayaran'] ?? '') === 'Ditolak';
            $v['ktp_approved']     = ($v['status_ktp'] ?? '') === 'Terverifikasi';
            $v['ktp_rejected']     = ($v['status_ktp'] ?? '') === 'Ditolak';

            $v['can_confirm'] = $v['payment_approved']
                && $v['ktp_approved']
                && in_array($v['status_pesanan'], ['Menunggu Pembayaran', 'Menunggu Verifikasi'], true);

            if (in_array($v['status_pesanan'], ['Menunggu Pembayaran', 'Menunggu Verifikasi'], true)) {
                $pendingCount++;
            }
            if ($v['status_pesanan'] === 'Disewa') {
                $activeBookingCount++;
            }
        }
        unset($v);

        return [
            'cars' => $cars,
            'carStats' => [
                'total'     => count($cars),
                'available' => $availCount,
                'rented'    => $rentedCount,
            ],
            'verifications' => $verifications,
            'verifyStats' => [
                'total'   => count($verifications),
                'pending' => $pendingCount,
                'rented'  => $activeBookingCount,
            ],
        ];
    }

    // ─── Internal Helpers ────────────────────────────────────

    private function normalisasiTransmisi(string $val): string {
        $v = strtolower(trim($val));
        if (in_array($v, ['matic', 'automatic', 'auto'], true)) {
            return 'Matic';
        }
        return 'Manual';
    }

    private function normalisasiStatusMobil(string $val): string {
        $v = strtolower(trim($val));
        if (in_array($v, ['disewa', 'rented'], true)) {
            return 'Disewa';
        }
        return 'Tersedia';
    }

    private function prosesUploadFotoMobil(string $fileInput): ?string {
        if (!isset($_FILES[$fileInput]) || !is_array($_FILES[$fileInput])) {
            $this->lastError = 'File foto mobil tidak ditemukan.';
            return null;
        }
        $file = $_FILES[$fileInput];
        $err  = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err !== UPLOAD_ERR_OK) {
            $this->lastError = match ($err) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran foto mobil melebihi batas maksimal 5 MB.',
                default => 'Gagal mengunggah foto mobil.',
            };
            return null;
        }

        $tmpPath  = (string)($file['tmp_name'] ?? '');
        $origName = (string)($file['name'] ?? '');
        $size     = (int)($file['size'] ?? 0);

        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            $this->lastError = 'File unggahan tidak valid.';
            return null;
        }
        if ($size <= 0 || $size > self::MAX_UPLOAD_BYTES) {
            $this->lastError = 'Ukuran foto mobil maksimal 5 MB.';
            return null;
        }

        $extOrig = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($extOrig, ['jpg', 'jpeg', 'png'], true)) {
            $this->lastError = 'Format foto mobil harus JPG, JPEG, atau PNG.';
            return null;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($tmpPath);
        if (!is_string($mime) || !array_key_exists($mime, self::ALLOWED_MIME)) {
            $this->lastError = 'Tipe file tidak valid. Pastikan file adalah gambar JPG atau PNG asli.';
            return null;
        }
        if (@getimagesize($tmpPath) === false) {
            $this->lastError = 'File gambar rusak atau tidak valid.';
            return null;
        }

        $targetDir = __DIR__ . '/../public/uploads/mobil';
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            $this->lastError = 'Direktori upload mobil tidak dapat dibuat.';
            return null;
        }

        $safeExt  = self::ALLOWED_MIME[$mime];
        $fileName = 'mobil_' . date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $safeExt;
        $destPath = $targetDir . '/' . $fileName;

        if (!move_uploaded_file($tmpPath, $destPath)) {
            $this->lastError = 'Gagal menyimpan foto mobil ke server.';
            return null;
        }

        return $fileName;
    }

    private function hapusFotoMobil(?string $namaFile): void {
        if (!$namaFile) {
            return;
        }
        $nama = basename($namaFile);
        $fullPath = realpath(__DIR__ . '/../public/uploads/mobil/' . $nama);
        $baseDir  = realpath(__DIR__ . '/../public/uploads/mobil');
        if ($fullPath && $baseDir && str_starts_with($fullPath, $baseDir) && is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    private function fotoMobilUrl(?string $nama): ?string {
        if (!$nama) {
            return null;
        }
        $nama = basename($nama);
        $path = __DIR__ . '/../public/uploads/mobil/' . $nama;
        return is_file($path) ? 'uploads/mobil/' . rawurlencode($nama) : null;
    }

    private function uploadPublicUrl(?string $storedPath, string $subFolder): ?string {
        if (!$storedPath) {
            return null;
        }
        $normalized = ltrim(str_replace('\\', '/', $storedPath), '/');
        $fileName   = basename($normalized);
        $fullPath   = __DIR__ . '/../public/uploads/' . $subFolder . '/' . $fileName;
        return is_file($fullPath) ? 'uploads/' . $subFolder . '/' . rawurlencode($fileName) : null;
    }

    // Getters and Setters
    public function getAdminRole(): ?string {
        return $this->adminRole;
    }

    public function setAdminRole(?string $adminRole): void {
        $this->adminRole = $adminRole;
    }
}
