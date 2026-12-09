/**
 * Admin Dashboard interactivity:
 * - View/Edit Car Modal (termasuk segmented status toggle & Tenant details)
 * - Delete Car Confirmation Modal
 * - Fullscreen Document Preview Overlay (Payment receipt & KTP collateral) + zoom
 * - Reject Reason Modal
 */
document.addEventListener('DOMContentLoaded', () => {
  // ─── 1. View / Edit Car Modal ─────────────────────────────
  const carModalEl = document.getElementById('modalEditCar');
  const carModal = carModalEl ? new bootstrap.Modal(carModalEl) : null;

  const elSub = document.getElementById('editCarSubtitle');
  const elImg = document.getElementById('editCarPreviewImg');
  const elPlaceholder = document.getElementById('editCarPlaceholder');
  const elSumName = document.getElementById('editCarSummaryName');
  const elSumTrans = document.getElementById('editCarSummaryTrans');
  const elSumSpec = document.getElementById('editCarSummarySpec');
  const elSumPrice = document.getElementById('editCarSummaryPrice');
  const elSumBadge = document.getElementById('editCarSummaryBadge');

  const inpId = document.getElementById('editMobilId');
  const inpName = document.getElementById('editNamaMobil');
  const inpTrans = document.getElementById('editTransmisi');
  const inpPrice = document.getElementById('editHargaPerhari');
  const inpSeats = document.getElementById('editKapasitasKursi');
  const inpPlat = document.getElementById('editPlatNomor');
  const inpStatus = document.getElementById('editStatusSediaan');
  const inpFoto = document.getElementById('editFotoMobil');

  const btnStatusAvail = document.getElementById('btnToggleAvail');
  const btnStatusRented = document.getElementById('btnToggleRented');
  const boxAvailNotice = document.getElementById('boxCarAvailableNotice');
  const boxTenant = document.getElementById('boxCarTenantDetails');
  const lblTenantName = document.getElementById('lblTenantName');
  const lblTenantEmail = document.getElementById('lblTenantEmail');
  const lblTenantAddr = document.getElementById('lblTenantAddr');
  const lblTenantBooking = document.getElementById('lblTenantBooking');
  const lblTenantPeriod = document.getElementById('lblTenantPeriod');

  let currentCarTenant = null;

  function formatRupiah(num) {
    const val = parseInt(num, 10) || 0;
    return 'Rp' + val.toLocaleString('id-ID');
  }

  function setStatusToggle(statusVal) {
    const isAvail = statusVal === 'Tersedia';
    inpStatus.value = isAvail ? 'Tersedia' : 'Disewa';

    btnStatusAvail.classList.toggle('active', isAvail);
    btnStatusAvail.innerHTML = isAvail ? '<i class="bi bi-check2 me-1"></i>Available' : 'Available';

    btnStatusRented.classList.toggle('active', !isAvail);
    btnStatusRented.innerHTML = !isAvail ? '<i class="bi bi-check2 me-1"></i>Rented' : 'Rented';

    elSumBadge.textContent = isAvail ? 'Available' : 'Rented';
    elSumBadge.className = 'badge rm-badge ' + (isAvail ? 'rm-badge-ok' : 'rm-badge-rented');

    if (isAvail) {
      boxAvailNotice.classList.remove('d-none');
      boxTenant.classList.add('d-none');
    } else {
      boxAvailNotice.classList.add('d-none');
      boxTenant.classList.remove('d-none');
      if (currentCarTenant) {
        lblTenantName.textContent = currentCarTenant.customer_nama || '-';
        lblTenantEmail.textContent = currentCarTenant.customer_email || '-';
        lblTenantAddr.textContent = currentCarTenant.alamat_penjemputan || '-';
        lblTenantBooking.textContent = (currentCarTenant.kode || '-') + ' • ' + (currentCarTenant.rentang || '-');
        lblTenantPeriod.textContent = '09:00 → 09:00 • ' + (currentCarTenant.durasi || 1) + ' days • ' + formatRupiah(currentCarTenant.total_harga || 0);
      } else {
        lblTenantName.textContent = 'Manual Rented Status';
        lblTenantEmail.textContent = 'No active booking assigned yet';
        lblTenantAddr.textContent = '—';
        lblTenantBooking.textContent = '—';
        lblTenantPeriod.textContent = 'Set status back to Available when ready.';
      }
    }
  }

  if (btnStatusAvail && btnStatusRented) {
    btnStatusAvail.addEventListener('click', () => setStatusToggle('Tersedia'));
    btnStatusRented.addEventListener('click', () => setStatusToggle('Disewa'));
  }

  document.querySelectorAll('.btn-open-car-modal').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (!carModal) return;
      const car = JSON.parse(btn.dataset.car || '{}');
      const focusEdit = btn.dataset.mode === 'edit';

      currentCarTenant = car.active_tenant || null;
      elSub.textContent = `${car.kode_mobil || ''} • ${car.nama_mobil || ''} • Bandung`;

      if (car.foto_url) {
        elImg.src = car.foto_url;
        elImg.classList.remove('d-none');
        elPlaceholder.classList.add('d-none');
      } else {
        elImg.src = '';
        elImg.classList.add('d-none');
        elPlaceholder.classList.remove('d-none');
      }

      elSumName.textContent = car.nama_mobil || '-';
      elSumTrans.textContent = (car.transmisi === 'Matic' ? 'Automatic' : 'Manual') + ' transmission';
      elSumSpec.textContent = `${car.kapasitas_kursi || 0} seats • ${car.plat_nomor || '-'}`;
      elSumPrice.textContent = formatRupiah(car.harga_perhari) + ' / day';

      inpId.value = car.mobil_id || '';
      inpName.value = car.nama_mobil || '';
      inpTrans.value = car.transmisi === 'Matic' ? 'Matic' : 'Manual';
      inpPrice.value = car.harga_perhari || '';
      inpSeats.value = car.kapasitas_kursi || '';
      inpPlat.value = car.plat_nomor || '';
      if (inpFoto) inpFoto.value = '';

      setStatusToggle(car.status_sediaan === 'Disewa' ? 'Disewa' : 'Tersedia');
      carModal.show();

      if (focusEdit) {
        setTimeout(() => inpName.focus(), 200);
      }
    });
  });

  // Preview photo live saat memilih file baru di modal Edit Car
  if (inpFoto) {
    inpFoto.addEventListener('change', () => {
      const f = inpFoto.files && inpFoto.files[0];
      if (!f) return;
      const reader = new FileReader();
      reader.onload = (e) => {
        elImg.src = e.target.result;
        elImg.classList.remove('d-none');
        elPlaceholder.classList.add('d-none');
      };
      reader.readAsDataURL(f);
    });
  }

  // ─── 2. Delete Car Modal ──────────────────────────────────
  const deleteModalEl = document.getElementById('modalDeleteCar');
  const deleteModal = deleteModalEl ? new bootstrap.Modal(deleteModalEl) : null;
  const delMobilId = document.getElementById('deleteMobilId');
  const delCarLabel = document.getElementById('deleteCarLabel');

  document.querySelectorAll('.btn-delete-car').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (!deleteModal) return;
      delMobilId.value = btn.dataset.mobilId || '';
      delCarLabel.textContent = btn.dataset.carName || 'this car';
      deleteModal.show();
    });
  });

  // ─── 3. Document Preview Overlay & Reject Reason Modal ────
  const docOverlay = document.getElementById('docPreviewOverlay');
  const docSub = document.getElementById('docPreviewSub');
  const docZoomPct = document.getElementById('docZoomPct');
  const btnDocZoom = document.getElementById('btnDocZoom');
  const btnDocClose = document.getElementById('btnDocClose');
  const docImg = document.getElementById('docPreviewImg');
  const docMissing = document.getElementById('docPreviewMissing');

  const docSideTitle = document.getElementById('docSideTitle');
  const docSideBadge = document.getElementById('docSideBadge');
  const docSideKode = document.getElementById('docSideKode');
  const docSideCustomer = document.getElementById('docSideCustomer');
  const docSideCar = document.getElementById('docSideCar');
  const docSideDates = document.getElementById('docSideDates');
  const docSideExtraLabel = document.getElementById('docSideExtraLabel');
  const docSideExtraMain = document.getElementById('docSideExtraMain');
  const docSideExtraSub = document.getElementById('docSideExtraSub');
  const docSideHint = document.getElementById('docSideHint');
  const docSideRejectNote = document.getElementById('docSideRejectNote');
  const docBottomNote = document.getElementById('docBottomNote');

  const approveRentalId = document.getElementById('approveDocRentalId');
  const approveDocType = document.getElementById('approveDocType');
  const btnApproveDoc = document.getElementById('btnApproveDocOverlay');
  const btnOpenReject = document.getElementById('btnOpenRejectModal');

  const rejectModalEl = document.getElementById('modalRejectReason');
  const rejectModal = rejectModalEl ? new bootstrap.Modal(rejectModalEl) : null;
  const rejectRentalId = document.getElementById('rejectDocRentalId');
  const rejectDocType = document.getElementById('rejectDocType');
  const rejectDesc = document.getElementById('rejectModalDesc');
  const rejectReasonInput = document.getElementById('txtRejectReason');

  let currentDocContext = null;

  function setZoom(zoomed) {
    if (!docImg) return;
    docImg.classList.toggle('zoomed', zoomed);
    if (docZoomPct) docZoomPct.textContent = zoomed ? '145%' : '100%';
  }

  function closeDocOverlay() {
    if (!docOverlay) return;
    docOverlay.classList.add('d-none');
    document.body.style.overflow = '';
    setZoom(false);
  }

  if (btnDocClose) btnDocClose.addEventListener('click', closeDocOverlay);
  if (btnDocZoom) {
    btnDocZoom.addEventListener('click', () => {
      setZoom(!docImg.classList.contains('zoomed'));
    });
  }
  if (docImg) {
    docImg.addEventListener('click', () => {
      setZoom(!docImg.classList.contains('zoomed'));
    });
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && docOverlay && !docOverlay.classList.contains('d-none')) {
      if (rejectModalEl && rejectModalEl.classList.contains('show')) return;
      closeDocOverlay();
    }
  });

  document.querySelectorAll('.btn-preview-doc').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (!docOverlay) return;
      const item = JSON.parse(btn.dataset.booking || '{}');
      const docType = btn.dataset.docType || 'payment'; // 'payment' | 'ktp'
      currentDocContext = { item, docType };

      const isPay = docType === 'payment';
      const fileUrl = isPay ? item.bukti_url : item.ktp_url;
      const rawFilename = isPay ? item.bukti_filename : item.ktp_filename;
      const fileName = rawFilename || 'No file';
      const isApproved = isPay ? !!item.payment_approved : !!item.ktp_approved;
      const isRejected = isPay ? !!item.payment_rejected : !!item.ktp_rejected;
      const rejectNote = isPay ? item.catatan_penolakan : item.catatan_ktp;
      const isFinal = item.status_pesanan === 'Selesai' || item.status_pesanan === 'Dibatalkan';

      docSub.textContent = `${fileName} • ${isPay ? 'Bank Transfer' : 'KTP / SIM Collateral'}`;
      setZoom(false);

      if (fileUrl) {
        docImg.src = fileUrl;
        docImg.classList.remove('d-none');
        docMissing.classList.add('d-none');
      } else {
        docImg.src = '';
        docImg.classList.add('d-none');
        const missingTitle = document.getElementById('docPreviewMissingTitle');
        if (missingTitle) {
          missingTitle.textContent = rawFilename
            ? `File "${rawFilename}" merupakan data sampel / tidak ditemukan di folder uploads`
            : 'Dokumen belum diunggah oleh customer';
        }
        docMissing.classList.remove('d-none');
      }

      docSideTitle.textContent = isPay ? 'Payment verification' : 'KTP / SIM verification';
      if (isApproved) {
        docSideBadge.textContent = 'Approved';
        docSideBadge.className = 'badge rm-badge rm-badge-ok mb-3';
      } else if (isRejected) {
        docSideBadge.textContent = 'Rejected';
        docSideBadge.className = 'badge rm-badge rm-badge-cancel mb-3';
      } else {
        docSideBadge.textContent = 'Pending confirmation';
        docSideBadge.className = 'badge rm-badge rm-badge-wait mb-3';
      }

      docSideKode.textContent = item.kode || '-';
      docSideCustomer.textContent = item.customer_nama || '-';
      docSideCar.textContent = item.nama_mobil || '-';
      docSideDates.textContent = `${item.rentang || '-'} • ${item.durasi || 1} days`;

      if (isPay) {
        docSideExtraLabel.textContent = 'Expected amount';
        docSideExtraMain.textContent = formatRupiah(item.total_harga || 0);
        docSideExtraSub.textContent = `${item.durasi || 1} × ${formatRupiah(item.harga_perhari || 0)} • ${item.metode_pembayaran || 'Transfer'}`;
        docSideHint.textContent = 'Check the amount, recipient and booking reference before approving this document.';
        docBottomNote.textContent = 'Review this payment receipt. KTP / SIM verification is handled separately.';
      } else {
        docSideExtraLabel.textContent = 'Tenant & Pickup Address';
        docSideExtraMain.textContent = item.customer_nama || '-';
        docSideExtraSub.textContent = (item.customer_email || '-') + ' • ' + (item.alamat_penjemputan || '-');
        docSideHint.textContent = 'Check that the KTP / SIM photo is sharp, legible, and matches the customer name.';
        docBottomNote.textContent = 'Review this KTP / SIM collateral. Payment receipt verification is handled separately.';
      }

      if (isRejected && rejectNote) {
        docSideRejectNote.textContent = 'Previous rejection reason: ' + rejectNote;
        docSideRejectNote.classList.remove('d-none');
      } else {
        docSideRejectNote.classList.add('d-none');
      }

      approveRentalId.value = item.rental_id || '';
      approveDocType.value = docType;
      const canAct = !!rawFilename && !isFinal;
      btnApproveDoc.disabled = !canAct || isApproved;
      btnOpenReject.disabled = !canAct;

      docOverlay.classList.remove('d-none');
      document.body.style.overflow = 'hidden';
    });
  });

  if (btnOpenReject) {
    btnOpenReject.addEventListener('click', () => {
      if (!currentDocContext || !rejectModal) return;
      const { item, docType } = currentDocContext;
      const fileName = docType === 'payment' ? (item.bukti_filename || 'receipt') : (item.ktp_filename || 'KTP document');
      rejectRentalId.value = item.rental_id || '';
      rejectDocType.value = docType;
      rejectDesc.textContent = `Rejecting ${fileName} for booking ${item.kode}. Tell the customer what needs to be corrected.`;
      rejectReasonInput.value = '';
      rejectModal.show();
      setTimeout(() => rejectReasonInput.focus(), 200);
    });
  }
});
