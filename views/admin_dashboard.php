<?php
/** View (MVC) - Admin Dashboard (Car Management + Payment & Collateral Verification). */
$labelTransmisiShort = ['Manual' => 'Manual', 'Matic' => 'Auto'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Dashboard | RentAMobil</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="assets/css/katalog.css" rel="stylesheet">
  <link href="assets/css/admin.css" rel="stylesheet">
</head>
<body>

<!-- Navbar Admin -->
<nav class="navbar navbar-expand rm-navbar">
  <div class="container">
    <a class="navbar-brand fw-bold" href="admin_dashboard.php">
      <i class="bi bi-car-front me-2"></i>RentAMobil
    </a>
    <ul class="navbar-nav me-auto small">
      <li class="nav-item">
        <a class="nav-link text-white fw-semibold" href="#secCarManagement">Car Management</a>
      </li>
      <li class="nav-item">
        <a class="nav-link text-white opacity-75" href="#secVerification">Verification</a>
      </li>
    </ul>
    <div class="dropdown">
      <a class="nav-link dropdown-toggle text-white small" href="#" data-bs-toggle="dropdown" aria-expanded="false">
        <?= e($namaAdmin) ?>
      </a>
      <ul class="dropdown-menu dropdown-menu-end shadow-sm">
        <li><span class="dropdown-item-text small text-secondary">Signed in as <strong>Administrator</strong></span></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-1"></i>Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<main class="container py-4">
  <!-- Header Page -->
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
      <h1 class="h4 fw-bold mb-1">Admin Dashboard</h1>
      <p class="text-secondary small mb-0">Manage the Bandung fleet, verify documents and update rental status.</p>
    </div>
    <span class="rm-admin-role-pill">Administrator</span>
  </div>

  <?php if (!empty($flashSuccess)): ?>
    <div class="alert alert-success alert-dismissible fade show small d-flex align-items-center" role="alert">
      <i class="bi bi-check-circle-fill me-2"></i>
      <div><?= e($flashSuccess) ?></div>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>

  <?php if (!empty($flashError)): ?>
    <div class="alert alert-danger alert-dismissible fade show small d-flex align-items-center" role="alert">
      <i class="bi bi-exclamation-triangle-fill me-2"></i>
      <div><?= e($flashError) ?></div>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>

  <!-- Top Row: Car Management + Add Car -->
  <div class="row g-4 mb-4" id="secCarManagement">
    <!-- Kiri: Car Management Table -->
    <div class="col-lg-7 col-xl-8">
      <section class="card rm-card h-100">
        <div class="card-header bg-light fw-semibold small py-2 px-3">
          Car Management (<?= (int)$carStats['total'] ?> cars)
        </div>
        <div class="card-body p-3 d-flex flex-column">
          <div class="table-responsive border rounded">
            <table class="table rm-admin-table mb-0">
              <thead>
                <tr>
                  <th>Car / ID</th>
                  <th>Trans.</th>
                  <th>IDR / day</th>
                  <th>Status</th>
                  <th class="text-end">CRUD actions</th>
                </tr>
              </thead>
              <tbody>
              <?php if (!$cars): ?>
                <tr>
                  <td colspan="5" class="text-center text-secondary py-4">
                    Belum ada unit mobil terdaftar. Tambahkan mobil baru pada panel di samping.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($cars as $car):
                  $isAvail = $car['status_sediaan'] === 'Tersedia';
                  $carJson = htmlspecialchars(json_encode($car, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                ?>
                <tr>
                  <td>
                    <div class="fw-semibold text-dark"><?= e($car['nama_mobil']) ?></div>
                    <div class="text-secondary" style="font-size: 0.76rem;">
                      <?= e($car['kode_mobil']) ?> &bull; <?= (int)$car['kapasitas_kursi'] ?> seats &bull; <?= e($car['plat_nomor']) ?>
                    </div>
                  </td>
                  <td><?= e($labelTransmisiShort[$car['transmisi']] ?? $car['transmisi']) ?></td>
                  <td class="text-nowrap"><?= rupiah((int)$car['harga_perhari']) ?></td>
                  <td>
                    <?php if ($isAvail): ?>
                      <span class="badge rm-badge rm-badge-ok">Available</span>
                    <?php else: ?>
                      <span class="badge rm-badge rm-badge-rented">Rented</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end text-nowrap">
                    <button type="button" class="btn btn-outline-secondary rm-btn-xs btn-open-car-modal"
                            data-mode="view" data-car="<?= $carJson ?>">View</button>
                    <button type="button" class="btn btn-outline-secondary rm-btn-xs btn-open-car-modal"
                            data-mode="edit" data-car="<?= $carJson ?>">Edit</button>
                    <button type="button" class="btn btn-danger rm-btn-xs btn-delete-car"
                            data-mobil-id="<?= (int)$car['mobil_id'] ?>"
                            data-car-name="<?= e($car['nama_mobil']) ?> (<?= e($car['kode_mobil']) ?>)">Delete</button>
                  </td>
                </tr>
                <?php endforeach; ?>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
          <div class="text-secondary mt-3 mb-0" style="font-size: 0.76rem;">
            <?= (int)$carStats['available'] ?> available &bull; <?= (int)$carStats['rented'] ?> rented &bull; Use View, Edit or Delete to manage a car.
          </div>
        </div>
      </section>
    </div>

    <!-- Kanan: Add Car Form -->
    <div class="col-lg-5 col-xl-4">
      <section class="card rm-card h-100">
        <div class="card-header bg-light fw-semibold small py-2 px-3">Add Car</div>
        <div class="card-body p-3">
          <form method="post" action="admin_dashboard.php" enctype="multipart/form-data" id="formAddCar">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="add_car">

            <div class="mb-2">
              <label for="addNamaMobil" class="form-label small fw-semibold mb-1">Car name</label>
              <input type="text" name="nama_mobil" id="addNamaMobil" class="form-control form-control-sm"
                     placeholder="Toyota Rush" maxlength="100" required
                     value="<?= e($oldAddCar['nama_mobil'] ?? '') ?>">
            </div>

            <div class="row g-2 mb-2">
              <div class="col-7">
                <label for="addTransmisi" class="form-label small fw-semibold mb-1">Transmission</label>
                <select name="transmisi" id="addTransmisi" class="form-select form-select-sm">
                  <option value="Matic" <?= ($oldAddCar['transmisi'] ?? 'Matic') === 'Matic' ? 'selected' : '' ?>>Automatic</option>
                  <option value="Manual" <?= ($oldAddCar['transmisi'] ?? '') === 'Manual' ? 'selected' : '' ?>>Manual</option>
                </select>
              </div>
              <div class="col-5">
                <label for="addSeats" class="form-label small fw-semibold mb-1">Seats</label>
                <input type="number" name="kapasitas_kursi" id="addSeats" class="form-control form-control-sm"
                       min="2" max="20" required value="<?= e((string)($oldAddCar['kapasitas_kursi'] ?? '7')) ?>">
              </div>
            </div>

            <div class="row g-2 mb-2">
              <div class="col-7">
                <label for="addHarga" class="form-label small fw-semibold mb-1">Price / day (IDR)</label>
                <input type="number" name="harga_perhari" id="addHarga" class="form-control form-control-sm"
                       min="1000" step="1000" placeholder="350000" required
                       value="<?= e((string)($oldAddCar['harga_perhari'] ?? '')) ?>">
              </div>
              <div class="col-5">
                <label for="addPlat" class="form-label small fw-semibold mb-1">License plate</label>
                <input type="text" name="plat_nomor" id="addPlat" class="form-control form-control-sm"
                       placeholder="D 1234 ABC" maxlength="20" required
                       value="<?= e($oldAddCar['plat_nomor'] ?? '') ?>">
              </div>
            </div>

            <div class="mb-2">
              <label for="addFotoMobil" class="form-label small fw-semibold mb-1">Car photo</label>
              <input type="file" name="foto_mobil" id="addFotoMobil" class="form-control form-control-sm"
                     accept=".jpg,.jpeg,.png,image/jpeg,image/png">
              <div class="form-text" style="font-size: 0.72rem;">JPG atau PNG, maks. 5 MB (opsional).</div>
            </div>

            <div class="mb-3">
              <label for="addStatus" class="form-label small fw-semibold mb-1">Initial status</label>
              <select name="status_sediaan" id="addStatus" class="form-select form-select-sm">
                <option value="Tersedia" <?= ($oldAddCar['status_sediaan'] ?? 'Tersedia') === 'Tersedia' ? 'selected' : '' ?>>Available</option>
                <option value="Disewa" <?= ($oldAddCar['status_sediaan'] ?? '') === 'Disewa' ? 'selected' : '' ?>>Rented</option>
              </select>
            </div>

            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-rm btn-sm px-3">Add Car</button>
              <button type="reset" class="btn btn-outline-secondary btn-sm px-3">Reset</button>
            </div>
          </form>
        </div>
      </section>
    </div>
  </div>

  <!-- Bottom Row: Payment & Collateral Verification -->
  <section class="card rm-card" id="secVerification">
    <div class="card-header bg-light d-flex justify-content-between align-items-center py-2 px-3">
      <span class="fw-semibold small">Payment &amp; Collateral Verification</span>
      <span class="text-secondary" style="font-size: 0.76rem;">
        <?= (int)$verifyStats['pending'] ?> pending &bull; <?= (int)$verifyStats['rented'] ?> active rented
      </span>
    </div>
    <div class="card-body p-3">
      <div class="table-responsive border rounded">
        <table class="table rm-admin-table mb-0">
          <thead>
            <tr>
              <th>Booking / customer</th>
              <th>Payment receipt</th>
              <th>KTP / SIM collateral</th>
              <th>Amount</th>
              <th>Booking status</th>
            </tr>
          </thead>
          <tbody>
          <?php if (!$verifications): ?>
            <tr>
              <td colspan="5" class="text-center text-secondary py-4">
                Belum ada transaksi penyewaan yang masuk.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($verifications as $v):
              $vJson = htmlspecialchars(json_encode($v, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
              $isFinal = in_array($v['status_pesanan'], ['Selesai', 'Dibatalkan'], true);
            ?>
            <tr>
              <td>
                <div class="fw-semibold text-dark"><?= e($v['kode']) ?> &bull; <?= e($v['customer_nama']) ?></div>
                <div class="text-secondary" style="font-size: 0.78rem;"><?= e($v['nama_mobil']) ?></div>
                <div class="text-secondary" style="font-size: 0.76rem;">
                  <?= e($v['rentang']) ?>, 09:00 &bull; <?= (int)$v['durasi'] ?> day<?= $v['durasi'] > 1 ? 's' : '' ?>
                </div>
                <div class="text-secondary" style="font-size: 0.76rem;">
                  <?= rupiah((int)$v['harga_perhari']) ?> / day
                </div>
              </td>

              <!-- Kolom Payment Receipt -->
              <td>
                <div class="mb-1 text-truncate" style="max-width: 180px; font-size: 0.78rem;" title="<?= e($v['bukti_filename'] ?? 'Belum diunggah') ?>">
                  <?= e($v['bukti_filename'] ?? 'Belum diunggah') ?>
                </div>
                <div class="d-flex flex-wrap gap-1 align-items-center">
                  <?php if (!empty($v['bukti_filename'])): ?>
                    <button type="button" class="btn btn-outline-secondary rm-btn-xs btn-preview-doc"
                            data-doc-type="payment" data-booking="<?= $vJson ?>">View</button>
                  <?php else: ?>
                    <button type="button" class="btn btn-outline-secondary rm-btn-xs" disabled>View</button>
                  <?php endif; ?>

                  <?php if ($v['payment_approved']): ?>
                    <span class="btn rm-btn-xs rm-btn-approved">Approved</span>
                  <?php elseif ($v['payment_rejected']): ?>
                    <span class="badge rm-badge rm-badge-cancel">Rejected</span>
                  <?php elseif (!empty($v['bukti_filename']) && !$isFinal): ?>
                    <form method="post" action="admin_dashboard.php" class="d-inline">
                      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                      <input type="hidden" name="action" value="verify_doc">
                      <input type="hidden" name="rental_id" value="<?= (int)$v['rental_id'] ?>">
                      <input type="hidden" name="doc_type" value="payment">
                      <input type="hidden" name="decision" value="approve">
                      <button type="submit" class="btn btn-rm rm-btn-xs">Approve</button>
                    </form>
                  <?php else: ?>
                    <button type="button" class="btn rm-btn-xs rm-btn-approved" disabled>Approve</button>
                  <?php endif; ?>
                </div>
              </td>

              <!-- Kolom KTP / SIM Collateral -->
              <td>
                <div class="mb-1 text-truncate" style="max-width: 180px; font-size: 0.78rem;" title="<?= e($v['ktp_filename'] ?? 'Belum diunggah') ?>">
                  <?= e($v['ktp_filename'] ?? 'Belum diunggah') ?>
                </div>
                <div class="d-flex flex-wrap gap-1 align-items-center">
                  <?php if (!empty($v['ktp_filename'])): ?>
                    <button type="button" class="btn btn-outline-secondary rm-btn-xs btn-preview-doc"
                            data-doc-type="ktp" data-booking="<?= $vJson ?>">View</button>
                  <?php else: ?>
                    <button type="button" class="btn btn-outline-secondary rm-btn-xs" disabled>View</button>
                  <?php endif; ?>

                  <?php if ($v['ktp_approved']): ?>
                    <span class="btn rm-btn-xs rm-btn-approved">Approved</span>
                  <?php elseif ($v['ktp_rejected']): ?>
                    <span class="badge rm-badge rm-badge-cancel">Rejected</span>
                  <?php elseif (!empty($v['ktp_filename']) && !$isFinal): ?>
                    <form method="post" action="admin_dashboard.php" class="d-inline">
                      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                      <input type="hidden" name="action" value="verify_doc">
                      <input type="hidden" name="rental_id" value="<?= (int)$v['rental_id'] ?>">
                      <input type="hidden" name="doc_type" value="ktp">
                      <input type="hidden" name="decision" value="approve">
                      <button type="submit" class="btn btn-rm rm-btn-xs">Approve</button>
                    </form>
                  <?php else: ?>
                    <button type="button" class="btn rm-btn-xs rm-btn-approved" disabled>Approve</button>
                  <?php endif; ?>
                </div>
              </td>

              <!-- Kolom Amount -->
              <td class="text-nowrap">
                <div class="fw-semibold text-dark"><?= rupiah((int)$v['total_harga']) ?></div>
                <div class="text-secondary" style="font-size: 0.76rem;">
                  <?= e(!empty($v['metode_pembayaran']) ? $v['metode_pembayaran'] : 'Belum dipilih') ?>
                </div>
              </td>

              <!-- Kolom Booking Status & Action -->
              <td>
                <?php if ($v['status_pesanan'] === 'Disewa'): ?>
                  <div class="mb-1">
                    <span class="badge rm-badge rm-badge-rented">Rented &bull; Both proofs approved</span>
                  </div>
                  <div class="d-flex flex-wrap gap-1">
                    <form method="post" action="admin_dashboard.php" class="d-inline">
                      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                      <input type="hidden" name="action" value="update_rental_status">
                      <input type="hidden" name="rental_id" value="<?= (int)$v['rental_id'] ?>">
                      <input type="hidden" name="status_pesanan" value="Selesai">
                      <button type="submit" class="btn btn-outline-success rm-btn-xs">Complete Rental</button>
                    </form>
                  </div>
                <?php elseif ($v['status_pesanan'] === 'Selesai'): ?>
                  <span class="badge rm-badge rm-badge-ok">Completed</span>
                <?php elseif ($v['status_pesanan'] === 'Dibatalkan'): ?>
                  <span class="badge rm-badge rm-badge-cancel">Cancelled</span>
                <?php else:
                  [$lblPesanan, $clsPesanan] = badgeStatus($v['status_pesanan']);
                ?>
                  <div class="mb-1">
                    <span class="badge rm-badge <?= $clsPesanan ?>"><?= e($lblPesanan) ?></span>
                  </div>
                  <?php if ($v['can_confirm']): ?>
                    <form method="post" action="admin_dashboard.php" class="d-inline">
                      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                      <input type="hidden" name="action" value="update_rental_status">
                      <input type="hidden" name="rental_id" value="<?= (int)$v['rental_id'] ?>">
                      <input type="hidden" name="status_pesanan" value="Disewa">
                      <button type="submit" class="btn btn-rm rm-btn-xs">Confirm Booking</button>
                    </form>
                  <?php else: ?>
                    <button type="button" class="btn rm-btn-xs rm-btn-approved" disabled>Confirm Booking</button>
                    <div class="text-secondary mt-1" style="font-size: 0.72rem;">Approve both proofs to confirm.</div>
                  <?php endif; ?>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
      <div class="text-secondary mt-3 mb-0" style="font-size: 0.76rem;">
        Verify both payment receipt and KTP / SIM collateral before confirming a booking.
      </div>
    </div>
  </section>
</main>

<!-- Modal 1: View / Edit Car -->
<div class="modal fade" id="modalEditCar" tabindex="-1" aria-labelledby="editCarTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <form method="post" action="admin_dashboard.php" enctype="multipart/form-data" id="formEditCar">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="action" value="edit_car">
        <input type="hidden" name="mobil_id" id="editMobilId">
        <input type="hidden" name="status_sediaan" id="editStatusSediaan" value="Tersedia">

        <div class="modal-header border-0 pb-1">
          <div>
            <h2 class="modal-title h5 fw-bold mb-0" id="editCarTitle">View/Edit Car</h2>
            <div class="text-secondary small" id="editCarSubtitle">CAR-001 &bull; Bandung</div>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body pt-2">
          <div class="row g-4">
            <!-- Kiri: Preview & Summary -->
            <div class="col-md-5">
              <div class="mb-3">
                <img id="editCarPreviewImg" src="" alt="Car photo" class="rm-modal-car-photo d-none">
                <div id="editCarPlaceholder" class="rm-modal-car-photo rm-photo-empty">
                  <i class="bi bi-car-front"></i>
                </div>
              </div>
              <h3 class="h6 fw-bold mb-2" id="editCarSummaryName">-</h3>
              <div class="border rounded p-2 px-3 small bg-light bg-opacity-50 mb-2">
                <div class="text-secondary mb-1" id="editCarSummaryTrans">-</div>
                <div class="text-secondary mb-1" id="editCarSummarySpec">-</div>
                <div class="fw-bold text-dark" id="editCarSummaryPrice">Rp0 / day</div>
              </div>
              <span id="editCarSummaryBadge" class="badge rm-badge rm-badge-ok">Available</span>
            </div>

            <!-- Kanan: Form Edit -->
            <div class="col-md-7">
              <div class="mb-3">
                <label for="editNamaMobil" class="form-label small fw-semibold mb-1">Name</label>
                <input type="text" name="nama_mobil" id="editNamaMobil" class="form-control form-control-sm" required maxlength="100">
              </div>

              <div class="row g-2 mb-3">
                <div class="col-6">
                  <label for="editTransmisi" class="form-label small fw-semibold mb-1">Transmission</label>
                  <select name="transmisi" id="editTransmisi" class="form-select form-select-sm">
                    <option value="Matic">Automatic</option>
                    <option value="Manual">Manual</option>
                  </select>
                </div>
                <div class="col-6">
                  <label for="editHargaPerhari" class="form-label small fw-semibold mb-1">Price</label>
                  <input type="number" name="harga_perhari" id="editHargaPerhari" class="form-control form-control-sm" min="1000" step="1000" required>
                  <div class="form-text" style="font-size: 0.72rem;">IDR per day</div>
                </div>
              </div>

              <div class="row g-2 mb-3">
                <div class="col-6">
                  <label for="editKapasitasKursi" class="form-label small fw-semibold mb-1">Seats</label>
                  <input type="number" name="kapasitas_kursi" id="editKapasitasKursi" class="form-control form-control-sm" min="2" max="20" required>
                </div>
                <div class="col-6">
                  <label for="editPlatNomor" class="form-label small fw-semibold mb-1">License Plate</label>
                  <input type="text" name="plat_nomor" id="editPlatNomor" class="form-control form-control-sm" maxlength="20" required>
                </div>
              </div>

              <div class="mb-3">
                <label for="editFotoMobil" class="form-label small fw-semibold mb-1">Photo</label>
                <input type="file" name="foto_mobil_edit" id="editFotoMobil" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                <div class="form-text" style="font-size: 0.72rem;">JPG or PNG, up to 5 MB. Current photo shown alongside.</div>
              </div>

              <div class="mb-2">
                <label class="form-label small fw-semibold mb-1">Rental Status</label>
                <div class="rm-status-toggle">
                  <button type="button" class="rm-status-toggle-btn active" id="btnToggleAvail">Available</button>
                  <button type="button" class="rm-status-toggle-btn" id="btnToggleRented">Rented</button>
                </div>
              </div>

              <div id="boxCarAvailableNotice" class="rm-avail-box">
                This car is available for new bookings. No active rental is assigned.
              </div>

              <div id="boxCarTenantDetails" class="rm-tenant-box d-none">
                <div class="fw-bold text-dark mb-1">Tenant details</div>
                <div class="fw-semibold text-dark" id="lblTenantName">-</div>
                <div class="text-secondary" id="lblTenantEmail">-</div>
                <div class="text-secondary mb-2" id="lblTenantAddr">-</div>
                <div class="text-dark" id="lblTenantBooking">-</div>
                <div class="text-secondary" id="lblTenantPeriod">-</div>
              </div>
            </div>
          </div>
        </div>

        <div class="modal-footer border-0 pt-1">
          <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-rm btn-sm px-3">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal 2: Delete Car Confirmation -->
<div class="modal fade" id="modalDeleteCar" tabindex="-1" aria-labelledby="deleteCarTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <form method="post" action="admin_dashboard.php">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="action" value="delete_car">
        <input type="hidden" name="mobil_id" id="deleteMobilId">

        <div class="modal-header border-0 pb-0">
          <h2 class="modal-title h6 fw-bold text-danger" id="deleteCarTitle">
            <i class="bi bi-trash3 me-1"></i>Delete Car
          </h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body small">
          Apakah Anda yakin ingin menghapus <strong id="deleteCarLabel">mobil ini</strong>? Tindakan ini tidak dapat dibatalkan.
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger btn-sm">Delete</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Overlay 3: Fullscreen Document Preview -->
<div id="docPreviewOverlay" class="rm-doc-overlay d-none" role="dialog" aria-modal="true" aria-labelledby="docPreviewHeading">
  <div class="rm-doc-topbar">
    <div>
      <div class="fw-bold" id="docPreviewHeading">Document Preview</div>
      <div class="small text-secondary" id="docPreviewSub" style="color: #94a3b8 !important;">-</div>
    </div>
    <div class="d-flex align-items-center gap-3">
      <span class="small text-light opacity-75" id="docZoomPct">100%</span>
      <button type="button" class="btn btn-sm btn-outline-light border-0" id="btnDocZoom" title="Zoom">
        <i class="bi bi-zoom-in"></i>
      </button>
      <button type="button" class="btn btn-sm btn-outline-light border-0 fs-5 lh-1" id="btnDocClose" title="Close">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>
  </div>

  <div class="rm-doc-body">
    <div class="rm-doc-stage">
      <img id="docPreviewImg" src="" alt="Document Preview" class="rm-doc-img">
      <div id="docPreviewMissing" class="text-center p-5 text-light opacity-75 d-none">
        <i class="bi bi-file-earmark-image fs-1 d-block mb-2"></i>
        <div class="fw-semibold mb-1" id="docPreviewMissingTitle">File dokumen belum tersedia secara fisik</div>
        <div class="small" id="docPreviewMissingText">Anda tetap dapat memeriksa detail pesanan di samping lalu menyetujui atau menolak dokumen.</div>
      </div>
    </div>

    <aside class="rm-doc-sidecard">
      <div class="fw-bold fs-6 mb-2" id="docSideTitle">Payment verification</div>
      <span id="docSideBadge" class="badge rm-badge rm-badge-wait mb-3">Pending confirmation</span>

      <div class="text-secondary small" style="color: #94a3b8 !important;">Booking ID</div>
      <div class="fw-bold mb-1" id="docSideKode">-</div>
      <div class="mb-2" id="docSideCustomer">-</div>

      <div class="mb-1" id="docSideCar">-</div>
      <div class="small opacity-75" id="docSideDates">-</div>
      <div class="small opacity-75 mb-3">09:00 &rarr; 09:00</div>

      <hr class="border-secondary opacity-25 my-3">

      <div class="text-secondary small" id="docSideExtraLabel" style="color: #94a3b8 !important;">Expected amount</div>
      <div class="fw-bold fs-5 mb-1" id="docSideExtraMain">-</div>
      <div class="small opacity-75 mb-3" id="docSideExtraSub">-</div>

      <div class="small opacity-75" id="docSideHint">-</div>
      <div id="docSideRejectNote" class="alert alert-danger small py-2 px-2 mt-3 mb-0 d-none"></div>
    </aside>
  </div>

  <div class="rm-doc-bottombar">
    <div class="small d-flex align-items-center gap-2">
      <i class="bi bi-shield-check text-secondary fs-6"></i>
      <span id="docBottomNote">Review this payment receipt. KTP / SIM verification is handled separately.</span>
    </div>
    <div class="d-flex gap-2 justify-content-end">
      <button type="button" class="btn btn-danger btn-sm px-3" id="btnOpenRejectModal">
        <i class="bi bi-x-lg me-1"></i>Reject Document
      </button>
      <form method="post" action="admin_dashboard.php" class="d-inline">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="action" value="verify_doc">
        <input type="hidden" name="rental_id" id="approveDocRentalId">
        <input type="hidden" name="doc_type" id="approveDocType">
        <input type="hidden" name="decision" value="approve">
        <button type="submit" class="btn btn-success btn-sm px-3" id="btnApproveDocOverlay">
          <i class="bi bi-check-lg me-1"></i>Approve Document
        </button>
      </form>
    </div>
  </div>
</div>

<!-- Modal 4: Reject Reason -->
<div class="modal fade" id="modalRejectReason" tabindex="-1" aria-labelledby="rejectReasonTitle" aria-hidden="true" style="z-index: 1070;">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="post" action="admin_dashboard.php">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="action" value="verify_doc">
        <input type="hidden" name="rental_id" id="rejectDocRentalId">
        <input type="hidden" name="doc_type" id="rejectDocType">
        <input type="hidden" name="decision" value="reject">

        <div class="modal-header border-0 pb-1">
          <h2 class="modal-title h6 fw-bold mb-0" id="rejectReasonTitle">
            <i class="bi bi-exclamation-triangle text-danger me-1"></i>Reject Reason
          </h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body small">
          <p class="text-secondary mb-3" id="rejectModalDesc">
            Rejecting document. Tell the customer what needs to be corrected.
          </p>
          <div class="mb-2">
            <label for="txtRejectReason" class="form-label fw-semibold mb-1">Rejection reason</label>
            <textarea name="reason" id="txtRejectReason" rows="3" class="form-control form-control-sm"
                      placeholder="Enter rejection reason (e.g., blurry image)" required minlength="3"></textarea>
          </div>
          <div class="text-secondary" style="font-size: 0.75rem;">
            The customer can upload a corrected document after rejection.
          </div>
        </div>
        <div class="modal-footer border-0 pt-1">
          <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger btn-sm">Confirm Reject</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
<script src="assets/js/admin.js"></script>
</body>
</html>
