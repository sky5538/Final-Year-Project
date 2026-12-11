// ── Overlay helpers ───────────────────────────────────────────────────

function getBaseUrl() {
    return window.BASE_URL || '';
}

function csrfHeader() {
    return {'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || ''};
}

function openModal(id) {
    document.getElementById('backdrop').classList.remove('hidden');
    document.getElementById(id).classList.remove('hidden');
}

function closeModal(id) {
    document.getElementById(id).classList.add('hidden');
    checkBackdrop();
}

function openDrawer(orderId) {
    document.getElementById('backdrop').classList.remove('hidden');
    document.getElementById('drawer-order').classList.remove('hidden');
    setTimeout(() => document.getElementById('drawer-order').classList.add('open'), 10);

    if (orderId) {
        fetch(getBaseUrl() + '/api/v1/orders.php?id=' + orderId)
            .then(r => r.json())
            .then(data => {
                if (data.order) {
                    const noEl = document.getElementById('drawer-order-no');
                    if (noEl) noEl.textContent = data.order.order_no;
                    const sealEl = document.getElementById('drawer-order-seal');
                    if (sealEl) { sealEl.textContent = data.order.status; sealEl.className = 'seal ' + String(data.order.status).toLowerCase(); }
                    const cancelButton = document.getElementById('drawer-cancel-button');
                    if (cancelButton) cancelButton.hidden = !['Pending', 'Processing'].includes(data.order.status);
                    const bodyEl = document.getElementById('drawer-order-body');
                    if (bodyEl) bodyEl.innerHTML = data.html;
                    const refEl = document.getElementById('refund-order-id');
                    if (refEl) refEl.value = orderId;
                }
            })
            .catch(() => {
                const bodyEl = document.getElementById('drawer-order-body');
                if (bodyEl) bodyEl.innerHTML = '<p style="color:var(--danger)">Failed to load order details.</p>';
            });
    }
}

function closeDrawer() {
    document.getElementById('drawer-order').classList.remove('open');
    setTimeout(() => {
        document.getElementById('drawer-order').classList.add('hidden');
        checkBackdrop();
    }, 300);
}

function closeAllOverlays() {
    document.querySelectorAll('.modal').forEach(el => el.classList.add('hidden'));
    document.getElementById('drawer-order').classList.remove('open');
    setTimeout(() => {
        document.getElementById('drawer-order').classList.add('hidden');
        document.getElementById('backdrop').classList.add('hidden');
    }, 300);
}

function checkBackdrop() {
    const anyModal = !Array.from(document.querySelectorAll('.modal')).every(el => el.classList.contains('hidden'));
    const drawerOpen = document.getElementById('drawer-order').classList.contains('open');
    if (!anyModal && !drawerOpen) {
        document.getElementById('backdrop').classList.add('hidden');
    }
}

// ── Avatar dropdown ───────────────────────────────────────────────────

function toggleMenu(e) {
    e.stopPropagation();
    const menu = document.getElementById('avatar-menu');
    if (menu) {
        menu.style.display = menu.style.display === 'flex' ? 'none' : 'flex';
    }
}

document.addEventListener('click', () => {
    const menu = document.getElementById('avatar-menu');
    if (menu) menu.style.display = 'none';
});

// ── Toast notifications ───────────────────────────────────────────────

function showToast(message, type = 'default') {
    const container = document.getElementById('toast-container');
    if (!container) return;
    const toast = document.createElement('div');
    toast.className = 'toast';
    if (type === 'error') toast.style.background = '#9C3324';
    if (type === 'success') toast.style.background = '#4B6B44';
    toast.innerText = message;
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 2400);
}

// ── Tabs ──────────────────────────────────────────────────────────────

function switchTab(tabId, element) {
    const container = element.closest('.tabs-container');
    if (!container) return;
    container.querySelectorAll('.tab').forEach(el => el.classList.remove('active'));
    container.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
    element.classList.add('active');
    const target = document.getElementById(tabId);
    if (target) target.classList.add('active');
}

// ── Chip toggle ───────────────────────────────────────────────────────

function toggleChip(el) {
    el.classList.toggle('active');
}

// ── Settings page: add endpoint dynamically ───────────────────────────

function addEndpoint(e) {
    e.preventDefault();
    const name = document.getElementById('ep-name').value;
    const url  = document.getElementById('ep-url').value;
    const apiKey = document.getElementById('ep-api-key').value;

    fetch(getBaseUrl() + '/api/v1/endpoints.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', ...csrfHeader() },
        body: JSON.stringify({ name, url, apiKey })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            closeModal('modal-add-endpoint');
            showToast(data.message || 'Channel saved.', 'success');
            setTimeout(() => location.reload(), 500);
        } else {
            showToast(data.error || 'Failed to save endpoint.', 'error');
        }
    })
    .catch(() => showToast('Network error.', 'error'));
}

// ── Settings page: add credential dynamically ─────────────────────────

function addCredential(e) {
    e.preventDefault();
    const channel = document.getElementById('cred-channel').value;
    const key     = document.getElementById('cred-key').value;
    const errEl   = document.getElementById('cred-error');

    if (!key.trim()) {
        if (errEl) errEl.classList.remove('hidden');
        return;
    }
    if (errEl) errEl.classList.add('hidden');

    fetch(getBaseUrl() + '/api/v1/credentials.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', ...csrfHeader() },
        body: JSON.stringify({ channel, token: key })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            closeModal('modal-add-credential');
            showToast('Credential saved.', 'success');
            setTimeout(() => location.reload(), 500);
        } else {
            showToast(data.error || 'Verification failed.', 'error');
        }
    })
    .catch(() => showToast('Network error.', 'error'));
}

// ── Stock adjust form ─────────────────────────────────────────────────

function submitStockAdjust(e) {
    e.preventDefault();
    const form = e.target;
    const isbnInput = form.querySelector('[name="ISBN"]') || form.querySelector('[name="sku_id"]');
    if (!isbnInput) { showToast('Book ISBN is missing.', 'error'); return; }
    const data = {
        ISBN: isbnInput.value,
        type: form.querySelector('[name="type"]').value,
        qty: form.querySelector('[name="qty"]').value,
        note: form.querySelector('[name="note"]').value,
    };
    fetch(getBaseUrl() + '/api/v1/stock.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', ...csrfHeader() },
        body: JSON.stringify(data)
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            closeModal('modal-adjust-stock');
            showToast('Stock updated successfully.', 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast(d.error || 'Failed.', 'error');
        }
    })
    .catch(() => showToast('Network error.', 'error'));
}

// ── Order status update ───────────────────────────────────────────────

function updateOrderStatus(orderId) {
    const sel = document.getElementById('order-status-select');
    if (!sel) return;

    fetch(getBaseUrl() + '/api/v1/orders.php', {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', ...csrfHeader() },
        body: JSON.stringify({ id: orderId, status: sel.value })
    })
    .then(parseOrderApiResponse)
    .then(() => {
        showToast('Status updated.', 'success');
        setTimeout(() => location.reload(), 500);
    })
    .catch(error => showToast(error.message || 'Could not update order status.', 'error'));
}

function parseOrderApiResponse(response) {
    return response.text().then(text => {
        let data;

        try {
            data = JSON.parse(text);
        } catch (error) {
            if (response.status === 419) {
                throw new Error('Your session expired. Refresh the page and try again.');
            }
            if (!response.ok) {
                throw new Error(`Request failed (HTTP ${response.status}).`);
            }
            throw new Error('The server returned an unreadable response.');
        }

        if (!response.ok || data.success === false) {
            throw new Error(data.message || data.error || `Request failed (HTTP ${response.status}).`);
        }

        return data;
    });
}

const cancelOrderForm = document.getElementById('form-refund');
if (cancelOrderForm) {
    cancelOrderForm.addEventListener('submit', event => {
        event.preventDefault();

        const submitButton = cancelOrderForm.querySelector('[type="submit"]');
        if (submitButton) submitButton.disabled = true;

        fetch(cancelOrderForm.action, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
            body: new URLSearchParams(new FormData(cancelOrderForm)),
            credentials: 'same-origin'
        })
        .then(parseOrderApiResponse)
        .then(data => {
            closeModal('modal-refund');
            showToast(data.message || 'Order cancelled in the local hub.', 'success');
            setTimeout(() => location.reload(), 700);
        })
        .catch(error => {
            showToast(error.message || 'Could not cancel this order.', 'error');
            if (submitButton) submitButton.disabled = false;
        });
    });
}
