<!-- Profile Modal -->
<div class="modal hidden" id="modal-profile">
    <form action="<?= url('/api/v1/profile.php') ?>" method="POST">
        <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
        <div class="modal-header">Manage Profile</div>
        <div class="modal-body">
            <div class="form-group">
                <label class="form-label">Role</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($_SESSION['user_role'] ?? 'Administrator') ?>" readonly style="background:#FAFAFA;color:var(--ink-faint);">
            </div>
            <div class="form-group">
                <label class="form-label">Name</label>
                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($_SESSION['user_name'] ?? 'Admin User') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?= escape_html($_SESSION['user_email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Contact Number</label>
                <input type="text" name="phone" class="form-control" placeholder="e.g. 012-3456789">
            </div>
            <div class="form-group">
                <label class="form-label">Current Password <span style="color:var(--ink-faint)">(required to change password)</span></label>
                <input type="password" name="current_password" class="form-control" autocomplete="current-password">
            </div>
            <div class="form-group">
                <label class="form-label">New Password <span style="color:var(--ink-faint)">(leave blank to keep current)</span></label>
                <input type="password" name="password" class="form-control">
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-ghost" onclick="closeModal('modal-profile')">Cancel</button>
            <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
    </form>
</div>

<!-- Backdrop -->
<div class="backdrop hidden" id="backdrop" onclick="closeAllOverlays()"></div>

<!-- Drawer: Order Detail (populated by JS / AJAX) -->
<div class="drawer hidden" id="drawer-order">
    <div class="drawer-header">
        <div>
            <div style="font-size:11.5px;color:var(--ink-faint);margin-bottom:4px;">ORDER DETAILS</div>
            <h2 style="margin:0;font-size:21px;" class="fraunces" id="drawer-order-no">—</h2>
        </div>
        <div id="drawer-order-seal" class="seal pending">Pending</div>
    </div>
    <div class="drawer-body" id="drawer-order-body">
        <p style="color:var(--ink-faint);font-size:13px;">Loading…</p>
    </div>
    <div class="drawer-footer">
        <button class="btn btn-danger" id="drawer-cancel-button" onclick="openModal('modal-refund')" hidden>Cancel order</button>
        <button class="btn btn-default" onclick="closeDrawer()">Close</button>
    </div>
</div>

<!-- Refund Modal -->
<div class="modal hidden" id="modal-refund">
    <form action="<?= url('/api/v1/orders.php') ?>" method="POST" id="form-refund">
        <input type="hidden" name="_method" value="CANCEL">
        <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
        <input type="hidden" name="order_id" id="refund-order-id">
        <div class="modal-header" style="color:var(--danger)">Cancel order in local hub</div>
        <div class="modal-body">
            <p style="margin-top:0;font-size:13px;color:var(--ink-soft);">This returns the units to local stock. It does not cancel the order or issue a refund on the external marketplace; handle that separately there.</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-ghost" onclick="closeModal('modal-refund')">Back</button>
            <button type="submit" class="btn btn-danger">Cancel locally and return stock</button>
        </div>
    </form>
</div>

<!-- Toast container -->
<div class="toast-container" id="toast-container"></div>

<script src="<?= url('/assets/js/app.js') ?>?v=<?= (int) filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
</body>
</html>
