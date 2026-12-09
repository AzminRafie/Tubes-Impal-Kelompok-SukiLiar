<?php
// Entry point Admin Dashboard (Car Management + Payment & Collateral Verification)
session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: katalog.php');
    exit;
}

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../controllers/AdminController.php';

$admin = new AdminController($_SESSION['role'] ?? 'admin', db());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $_SESSION['flash_error'] = 'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan muat ulang halaman.';
        header('Location: admin_dashboard.php');
        exit;
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'add_car') {
        $mobil = new Mobil(
            null,
            trim((string)($_POST['nama_mobil'] ?? '')),
            trim((string)($_POST['plat_nomor'] ?? '')),
            (int)($_POST['harga_perhari'] ?? 0),
            (int)($_POST['kapasitas_kursi'] ?? 0),
            trim((string)($_POST['transmisi'] ?? 'Matic')),
            null,
            trim((string)($_POST['status_sediaan'] ?? 'Tersedia'))
        );

        if ($admin->tambahMobil($mobil)) {
            $_SESSION['flash_success'] = $admin->getLastSuccess();
        } else {
            $_SESSION['flash_error'] = $admin->getLastError() ?? 'Gagal menambahkan mobil.';
            $_SESSION['flash_add_car'] = [
                'nama_mobil'      => $_POST['nama_mobil'] ?? '',
                'plat_nomor'      => $_POST['plat_nomor'] ?? '',
                'harga_perhari'   => $_POST['harga_perhari'] ?? '',
                'kapasitas_kursi' => $_POST['kapasitas_kursi'] ?? '7',
                'transmisi'       => $_POST['transmisi'] ?? 'Matic',
                'status_sediaan'  => $_POST['status_sediaan'] ?? 'Tersedia',
            ];
        }
        header('Location: admin_dashboard.php#secCarManagement');
        exit;
    }

    if ($action === 'edit_car') {
        $mobilId = (int)($_POST['mobil_id'] ?? 0);
        $admin->setEditData([
            'nama_mobil'      => $_POST['nama_mobil'] ?? '',
            'plat_nomor'      => $_POST['plat_nomor'] ?? '',
            'harga_perhari'   => $_POST['harga_perhari'] ?? 0,
            'kapasitas_kursi' => $_POST['kapasitas_kursi'] ?? 0,
            'transmisi'       => $_POST['transmisi'] ?? 'Matic',
            'status_sediaan'  => $_POST['status_sediaan'] ?? 'Tersedia',
        ], 'foto_mobil_edit');

        if ($admin->editMobil($mobilId)) {
            $_SESSION['flash_success'] = $admin->getLastSuccess();
        } else {
            $_SESSION['flash_error'] = $admin->getLastError() ?? 'Gagal memperbarui data mobil.';
        }
        header('Location: admin_dashboard.php#secCarManagement');
        exit;
    }

    if ($action === 'delete_car') {
        $mobilId = (int)($_POST['mobil_id'] ?? 0);
        if ($admin->hapusMobil($mobilId)) {
            $_SESSION['flash_success'] = $admin->getLastSuccess();
        } else {
            $_SESSION['flash_error'] = $admin->getLastError() ?? 'Gagal menghapus mobil.';
        }
        header('Location: admin_dashboard.php#secCarManagement');
        exit;
    }

    if ($action === 'verify_doc') {
        $rentalId = (int)($_POST['rental_id'] ?? 0);
        $docType  = (string)($_POST['doc_type'] ?? '');
        $decision = (string)($_POST['decision'] ?? 'approve');
        $reason   = trim((string)($_POST['reason'] ?? ''));

        $admin->setVerifikasiContext($docType, $decision, $reason);
        if ($admin->verifikasiDokumen($rentalId)) {
            $_SESSION['flash_success'] = $admin->getLastSuccess();
        } else {
            $_SESSION['flash_error'] = $admin->getLastError() ?? 'Gagal memproses verifikasi dokumen.';
        }
        header('Location: admin_dashboard.php#secVerification');
        exit;
    }

    if ($action === 'update_rental_status') {
        $rentalId = (int)($_POST['rental_id'] ?? 0);
        $status   = (string)($_POST['status_pesanan'] ?? '');
        $admin->updateStatusRental($rentalId, $status);

        if ($admin->getLastError()) {
            $_SESSION['flash_error'] = $admin->getLastError();
        } else {
            $_SESSION['flash_success'] = $admin->getLastSuccess() ?? 'Status pesanan berhasil diperbarui.';
        }
        header('Location: admin_dashboard.php#secVerification');
        exit;
    }

    $_SESSION['flash_error'] = 'Aksi tidak dikenali.';
    header('Location: admin_dashboard.php');
    exit;
}

$dashboard = $admin->getDashboardData();
$cars          = $dashboard['cars'];
$carStats      = $dashboard['carStats'];
$verifications = $dashboard['verifications'];
$verifyStats   = $dashboard['verifyStats'];

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
$oldAddCar    = $_SESSION['flash_add_car'] ?? [];
unset($_SESSION['flash_success'], $_SESSION['flash_error'], $_SESSION['flash_add_car']);

$csrfToken = csrfToken();
$namaAdmin = $_SESSION['nama'] ?? 'Admin';

require __DIR__ . '/../views/admin_dashboard.php';
