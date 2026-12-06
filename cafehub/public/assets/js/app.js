const CAFEHUB_BASE = (window.CAFEHUB_BASE || '').replace(/\/$/, '');

function apiUrl(path) {
  return CAFEHUB_BASE + path;
}

function showToast(message, type = 'info') {
  let container = document.getElementById('toastContainer');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toastContainer';
    container.className = 'toast-container';
    document.body.appendChild(container);
  }
  const toast = document.createElement('div');
  toast.className = 'toast' + (type === 'warn' ? ' toast-warn' : '');
  toast.textContent = message;
  container.appendChild(toast);
  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transition = 'opacity 0.25s';
    setTimeout(() => toast.remove(), 260);
  }, 2800);
}

function formatRupiah(num) {
  return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
}

document.addEventListener('DOMContentLoaded', () => {
  // Mobile navbar toggle
  const toggleBtn = document.getElementById('mobileMenuToggle');
  const navLinks = document.getElementById('mainNavLinks');
  if (toggleBtn && navLinks) {
    toggleBtn.addEventListener('click', () => navLinks.classList.toggle('open'));
  }

  // Generic modal close
  document.querySelectorAll('[data-close-modal]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = btn.getAttribute('data-close-modal');
      const modal = document.getElementById(id);
      if (modal) modal.classList.remove('open');
    });
  });

  // Close modal on backdrop click
  document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
    backdrop.addEventListener('click', (e) => {
      if (e.target === backdrop) {
        backdrop.classList.remove('open');
      }
    });
  });

  // Auto-dismiss flash alerts after 6s
  document.querySelectorAll('.alert-auto-hide').forEach((el) => {
    setTimeout(() => {
      el.style.opacity = '0';
      el.style.transition = 'opacity 0.3s';
      setTimeout(() => el.remove(), 320);
    }, 6000);
  });

  // Customer reservation page
  const reserveApp = document.getElementById('reserveApp');
  if (reserveApp) {
    initReserveApp(reserveApp);
  }

  // Admin spaces interactive floor designer
  const adminSpacesApp = document.getElementById('adminSpacesApp');
  if (adminSpacesApp) {
    initAdminSpacesApp(adminSpacesApp);
  }
});

function initReserveApp(root) {
  const dateInput = document.getElementById('visitDateInput');
  const timeInput = document.getElementById('visitTimeInput');
  const guestInput = document.getElementById('guestCountInput');
  const floorStage = document.getElementById('floorStage');
  const selectedTableIdInput = document.getElementById('selectedTableId');
  const selectedTableSummary = document.getElementById('selectedTableSummary');
  const summaryTableFee = document.getElementById('summaryTableFee');
  const summaryMenuSubtotal = document.getElementById('summaryMenuSubtotal');
  const summaryTotalAmount = document.getElementById('summaryTotalAmount');
  const summaryItemsList = document.getElementById('summaryItemsList');
  const paymentRadios = document.querySelectorAll('input[name="payment_method"]');
  const transferBox = document.getElementById('transferProofBox');
  const proofInput = document.getElementById('proofFileInput');
  const menuSearchInput = document.getElementById('menuLiveSearch');

  let activeRoomId = root.dataset.roomId || 'all';
  let activeMenuCat = 'Semua';
  let tablesCache = JSON.parse(root.dataset.tables || '[]');
  let selectedTable = null;
  const cart = {}; // menuId -> { name, price, qty, stock }

  function renderFloorPlan() {
    if (!floorStage) return;
    floorStage.querySelectorAll('.table-node').forEach((n) => n.remove());

    const filtered = tablesCache.filter((t) => activeRoomId === 'all' || String(t.room_id) === String(activeRoomId));
    filtered.forEach((t) => {
      const node = document.createElement('button');
      node.type = 'button';
      const status = t.effective_status || t.status;
      const isAvail = status === 'Tersedia';
      const isSel = selectedTable && Number(selectedTable.id) === Number(t.id);
      node.className = `table-node shape-${t.shape} status-${status}` + (isSel ? ' is-selected' : '') + (!isAvail ? ' is-disabled' : '');
      node.style.left = `${t.pos_x}%`;
      node.style.top = `${t.pos_y}%`;
      node.title = `${t.table_code} • ${t.room_name} • Kapasitas ${t.capacity} org • Status: ${status}`;
      node.innerHTML = `<span class="t-code">${t.table_code}</span><span class="t-cap">${t.capacity} org • ${status}</span>`;

      node.addEventListener('click', () => {
        if (!isAvail) {
          showToast(`Meja ${t.table_code} berstatus "${status}" pada jadwal ini.`, 'warn');
          return;
        }
        const guests = Number(guestInput.value || 1);
        if (guests > Number(t.capacity)) {
          showToast(`Kapasitas meja ${t.table_code} (${t.capacity} org) lebih kecil dari ${guests} tamu.`, 'warn');
          return;
        }
        selectedTable = t;
        selectedTableIdInput.value = t.id;
        renderFloorPlan();
        updateSummary();
        showToast(`Meja ${t.table_code} (${t.room_name}) dipilih.`);
      });

      floorStage.appendChild(node);
    });
  }

  async function refreshAvailability() {
    const date = dateInput.value;
    const time = timeInput.value;
    try {
      const res = await fetch(apiUrl(`/api/tables?date=${encodeURIComponent(date)}&time=${encodeURIComponent(time)}`));
      const json = await res.json();
      if (json.ok) {
        tablesCache = json.data;
        if (selectedTable) {
          const updated = tablesCache.find((x) => Number(x.id) === Number(selectedTable.id));
          if (!updated || updated.effective_status !== 'Tersedia') {
            selectedTable = null;
            selectedTableIdInput.value = '';
          } else {
            selectedTable = updated;
          }
        }
        renderFloorPlan();
        updateSummary();
      }
    } catch (e) {
      console.error('Gagal memuat denah meja:', e);
    }
  }

  function updateSummary() {
    if (selectedTable) {
      selectedTableSummary.innerHTML = `<strong>${selectedTable.table_code}</strong> (${selectedTable.room_name}) • Kapasitas ${selectedTable.capacity} orang`;
    } else {
      selectedTableSummary.innerHTML = `<span style="color:var(--danger-fg);">Belum ada meja dipilih</span>`;
    }

    const tableFee = selectedTable ? Number(selectedTable.reservation_fee || 0) : 0;
    let menuSubtotal = 0;
    const itemLines = [];
    Object.entries(cart).forEach(([, item]) => {
      if (item.qty > 0) {
        const sub = item.price * item.qty;
        menuSubtotal += sub;
        itemLines.push(`<div style="display:flex;justify-content:space-between;font-size:0.85rem;margin-bottom:0.25rem;"><span>${item.name} × ${item.qty}</span><strong>${formatRupiah(sub)}</strong></div>`);
      }
    });

    summaryItemsList.innerHTML = itemLines.length ? itemLines.join('') : '<div style="font-size:0.84rem;color:var(--muted);">Belum ada menu dipilih (opsional).</div>';
    summaryTableFee.textContent = formatRupiah(tableFee);
    summaryMenuSubtotal.textContent = formatRupiah(menuSubtotal);
    summaryTotalAmount.textContent = formatRupiah(tableFee + menuSubtotal);
  }

  function filterMenuCards() {
    const query = (menuSearchInput ? menuSearchInput.value : '').trim().toLowerCase();
    document.querySelectorAll('.menu-select-card').forEach((card) => {
      const catOk = activeMenuCat === 'Semua' || card.dataset.category === activeMenuCat;
      const nameOk = !query || card.dataset.menuName.toLowerCase().includes(query);
      card.style.display = (catOk && nameOk) ? 'flex' : 'none';
    });
  }

  document.querySelectorAll('.floor-tab[data-room]').forEach((tab) => {
    tab.addEventListener('click', () => {
      document.querySelectorAll('.floor-tab[data-room]').forEach((b) => b.classList.remove('active'));
      tab.classList.add('active');
      activeRoomId = tab.dataset.room;
      renderFloorPlan();
    });
  });

  if (dateInput) dateInput.addEventListener('change', refreshAvailability);
  if (timeInput) timeInput.addEventListener('change', refreshAvailability);
  if (menuSearchInput) menuSearchInput.addEventListener('input', filterMenuCards);

  document.querySelectorAll('[data-menu-cat]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-menu-cat]').forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      activeMenuCat = btn.dataset.menuCat;
      filterMenuCards();
    });
  });

  document.querySelectorAll('.menu-select-card').forEach((card) => {
    const id = card.dataset.menuId;
    const name = card.dataset.menuName;
    const price = Number(card.dataset.menuPrice);
    const stock = Number(card.dataset.menuStock);
    const input = card.querySelector('.qty-input');
    const valSpan = card.querySelector('.qty-val');
    const minusBtn = card.querySelector('.qty-minus');
    const plusBtn = card.querySelector('.qty-plus');

    cart[id] = { name, price, qty: 0, stock };

    if (minusBtn && plusBtn && input && valSpan) {
      minusBtn.addEventListener('click', () => {
        if (cart[id].qty > 0) {
          cart[id].qty--;
          input.value = cart[id].qty;
          valSpan.textContent = cart[id].qty;
          updateSummary();
        }
      });
      plusBtn.addEventListener('click', () => {
        if (cart[id].qty < stock) {
          cart[id].qty++;
          input.value = cart[id].qty;
          valSpan.textContent = cart[id].qty;
          updateSummary();
        } else {
          showToast(`Maksimal stok ${name} adalah ${stock}.`, 'warn');
        }
      });
    }
  });

  function toggleTransferBox() {
    const checked = document.querySelector('input[name="payment_method"]:checked');
    const isTransfer = checked && checked.value === 'Transfer Bank';
    if (transferBox) transferBox.style.display = isTransfer ? 'block' : 'none';
    if (proofInput) proofInput.required = isTransfer;
  }
  paymentRadios.forEach((r) => r.addEventListener('change', toggleTransferBox));
  toggleTransferBox();

  const form = document.getElementById('bookingForm');
  if (form) {
    form.addEventListener('submit', (e) => {
      if (!selectedTableIdInput.value) {
        e.preventDefault();
        showToast('Pilih meja pada denah interaktif terlebih dahulu!', 'warn');
        floorStage.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    });
  }

  renderFloorPlan();
  updateSummary();
}

function initAdminSpacesApp(root) {
  const stage = document.getElementById('adminFloorStage');
  const tables = JSON.parse(root.dataset.tables || '[]');
  const posXInput = document.getElementById('newTablePosX');
  const posYInput = document.getElementById('newTablePosY');
  const roomSelect = document.getElementById('newTableRoom');
  const codeInput = document.getElementById('newTableCode');
  const suggestedCodes = JSON.parse(root.dataset.suggested || '{}');
  let activeRoomId = 'all';
  let pinEl = null;

  if (roomSelect && codeInput) {
    roomSelect.addEventListener('change', () => {
      codeInput.value = suggestedCodes[roomSelect.value] || '';
      activeRoomId = roomSelect.value;
      document.querySelectorAll('.admin-room-tab').forEach((t) => {
        t.classList.toggle('active', t.dataset.room === activeRoomId);
      });
      renderAdminFloor();
    });
  }

  function renderAdminFloor() {
    if (!stage) return;
    stage.querySelectorAll('.table-node').forEach((n) => n.remove());

    const list = tables.filter((t) => activeRoomId === 'all' || String(t.room_id) === String(activeRoomId));
    list.forEach((t) => {
      const node = document.createElement('button');
      node.type = 'button';
      node.className = `table-node admin-node shape-${t.shape} status-${t.status}`;
      node.style.left = `${t.pos_x}%`;
      node.style.top = `${t.pos_y}%`;
      node.title = `${t.table_code} (${t.room_name}) • Kapasitas ${t.capacity} • Status: ${t.status}`;
      node.innerHTML = `<span class="t-code">${t.table_code}</span><span class="t-cap">${t.capacity} org • ${t.status}</span>`;
      node.addEventListener('click', (e) => {
        e.stopPropagation();
        document.querySelectorAll('tr[data-table-row]').forEach((tr) => tr.classList.remove('row-highlight'));
        const targetRow = document.querySelector(`tr[data-table-row="${t.id}"]`);
        if (targetRow) {
          targetRow.classList.add('row-highlight');
          targetRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
          showToast(`Meja ${t.table_code} disorot pada tabel edit.`);
        }
      });
      stage.appendChild(node);
    });
  }

  if (stage) {
    stage.addEventListener('click', (e) => {
      const rect = stage.getBoundingClientRect();
      const x = Math.max(8, Math.min(92, Math.round(((e.clientX - rect.left) / rect.width) * 100)));
      const y = Math.max(12, Math.min(88, Math.round(((e.clientY - rect.top) / rect.height) * 100)));
      if (posXInput) posXInput.value = x;
      if (posYInput) posYInput.value = y;

      if (!pinEl) {
        pinEl = document.createElement('div');
        pinEl.className = 'placement-pin';
        stage.appendChild(pinEl);
      }
      pinEl.style.left = `${x}%`;
      pinEl.style.top = `${y}%`;
      showToast(`Koordinat meja baru diset ke X=${x}%, Y=${y}%`);
    });
  }

  document.querySelectorAll('.admin-room-tab').forEach((tab) => {
    tab.addEventListener('click', () => {
      document.querySelectorAll('.admin-room-tab').forEach((b) => b.classList.remove('active'));
      tab.classList.add('active');
      activeRoomId = tab.dataset.room;
      renderAdminFloor();
    });
  });

  renderAdminFloor();
}

function fillDemoLogin(email, password) {
  const emailEl = document.getElementById('email');
  const passEl = document.getElementById('password');
  if (emailEl && passEl) {
    emailEl.value = email;
    passEl.value = password;
    showToast(`Kredensial ${email} diisi. Klik Masuk Sekarang.`);
  }
}

function openProofModal(fileUrl, bookingCode) {
  const modal = document.getElementById('proofPreviewModal');
  const body = document.getElementById('proofPreviewBody');
  const title = document.getElementById('proofPreviewTitle');
  if (!modal || !body || !title) return;
  title.textContent = 'Bukti Pembayaran — ' + bookingCode;
  if (fileUrl.toLowerCase().endsWith('.pdf')) {
    body.innerHTML = `<iframe src="${fileUrl}" style="width:100%;height:420px;border:1px solid var(--border);border-radius:10px;"></iframe>`;
  } else {
    body.innerHTML = `<img src="${fileUrl}" alt="Bukti Transfer" style="max-height:440px;margin:0 auto;border-radius:10px;border:1px solid var(--border);">`;
  }
  modal.classList.add('open');
}
