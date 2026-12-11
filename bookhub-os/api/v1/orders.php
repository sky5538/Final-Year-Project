<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
start_app_session();
require_once __DIR__ . '/../../config/db.php';

// Set the base HTTP headers
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// ==========================================
// Helper function definitions
// ==========================================

/**
 * Shared JSON response helper
 */
function respond(int $status, array $data): never { 
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit; 
}

/**
 * Verify that the user is signed in (used by the admin panel)
 */
function api_user(): void { 
    if (empty($_SESSION['user_id'])) {
        respond(401, ['success' => false, 'message' => 'Sign in required.']); 
    }
}

/**
 * Validate the CSRF token
 */
function require_api_csrf(): void { 
    verify_csrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''); 
}

/**
 * Core order cancellation logic
 */
function cancel_order(PDO $pdo, int $orderID): void {
    // 1. Retrieve and lock the order to prevent concurrent modifications
    $q = $pdo->prepare('SELECT orderStatus, externalOrderRef FROM orders WHERE orderID=? FOR UPDATE');
    $q->execute([$orderID]);
    $order = $q->fetch();
    
    if (!$order) {
        throw new RuntimeException('Order not found.');
    }
    if ($order['orderStatus'] === 'Cancelled') {
        return; // The order is already cancelled; return immediately
    }
    if (!in_array($order['orderStatus'], ['Pending', 'Processing'], true)) {
        throw new RuntimeException('Only pending or processing orders can be cancelled in the hub. Update the marketplace separately.');
    }
    
    // 2. Retrieve the order items
    $q = $pdo->prepare('SELECT ISBN, quantity FROM orderitems WHERE orderID=? ORDER BY ISBN');
    $q->execute([$orderID]);
    $items = $q->fetchAll();
    
    // 3. Restore stock and record the stock movement
    foreach ($items as $item) {
        // Lock the book's stock record
        $lock = $pdo->prepare('SELECT stockQuantity FROM book WHERE ISBN=? FOR UPDATE');
        $lock->execute([$item['ISBN']]);
        $stock = $lock->fetchColumn();
        
        if ($stock === false) continue;
        
        // Update the stock quantity
        $new = (int)$stock + (int)$item['quantity'];
        $pdo->prepare('UPDATE book SET stockQuantity=?, updatedAt=NOW() WHERE ISBN=?')
            ->execute([$new, $item['ISBN']]);
            
        // Record the stock movement
        $pdo->prepare("INSERT INTO stockmovements(ISBN, type, quantity, note, operator) VALUES(?, 'in', ?, ?, ?)")
            ->execute([
                $item['ISBN'],
                $item['quantity'],
                'Order ' . $order['externalOrderRef'] . ' cancelled; stock returned',
                substr((string)($_SESSION['user_name'] ?? 'Staff'), 0, 100)
            ]);
    }
    
    // 4. Update the order status to Cancelled
    $pdo->prepare("UPDATE orders SET orderStatus='Cancelled', updatedAt=NOW() WHERE orderID=?")
        ->execute([$orderID]);
}

// ==========================================
// Route handlers (controller logic)
// ==========================================

$method = $_SERVER['REQUEST_METHOD'];

// ------------------------------------------
// GET: Retrieve order details and render the HTML panel
// ------------------------------------------
if ($method === 'GET') {
    if (!isset($_GET['id'])) {
        respond(200, ['success' => true, 'message' => 'Central Hub order webhook is ready.', 'accepted_method' => 'POST']);
    }
    
    api_user(); // Admin sign-in is required
    $id = (int)$_GET['id'];
    $pdo = db();
    
    // Retrieve the order information
    $q = $pdo->prepare('SELECT o.*, c.platformName FROM orders o LEFT JOIN apiconfiguration c ON c.configID=o.configID WHERE o.orderID=?');
    $q->execute([$id]);
    $order = $q->fetch();
    
    if (!$order) {
        respond(404, ['success' => false, 'message' => 'Order not found.']);
    }
    
    // Retrieve the order items
    $q = $pdo->prepare('SELECT oi.ISBN, oi.quantity, oi.unitPrice, oi.subtotal, b.title FROM orderitems oi LEFT JOIN book b ON b.ISBN=oi.ISBN WHERE oi.orderID=? ORDER BY b.title');
    $q->execute([$id]);
    $items = $q->fetchAll();
    $status = (string)$order['orderStatus'];
    
    // Build the HTML for direct rendering by the frontend
    $html = '<div class="detail-grid">
                <div><small>CHANNEL</small><strong>' . escape_html($order['platformName'] ?? 'Direct') . '</strong></div>
                <div><small>ORDER TIME</small><strong>' . escape_html(date('d M Y, h:i A', strtotime($order['orderDate']))) . '</strong></div>
                <div><small>CUSTOMER</small><strong>' . escape_html($order['customerName'] ?: 'Guest') . '</strong></div>
                <div><small>CONTACT</small><strong>' . escape_html($order['contactNo'] ?: '—') . '</strong></div>
             </div>
             <h3>Items</h3>
             <table class="detail-items">
                <thead><tr><th>Book</th><th>Qty</th><th>Unit price</th><th>Subtotal</th></tr></thead>
                <tbody>';
    
    foreach ($items as $item) {
        $html .= '<tr>
                    <td>' . escape_html($item['title'] ?: $item['ISBN']) . '<small>' . escape_html($item['ISBN']) . '</small></td>
                    <td>' . (int)$item['quantity'] . '</td>
                    <td>RM ' . number_format((float)$item['unitPrice'], 2) . '</td>
                    <td>RM ' . number_format((float)$item['subtotal'], 2) . '</td>
                  </tr>';
    }
    
    $html .= '</tbody></table>
              <div class="detail-total">Total <strong>RM ' . number_format((float)$order['totalAmount'], 2) . '</strong></div>';
    
    // Show the status update dropdown when the order can be processed
    if (in_array($status, ['Pending', 'Processing'], true)) {
        $selectedProcessing = $status === 'Processing' ? ' selected' : '';
        $html .= '<div class="detail-status">
                    <label for="order-status-select">Update local status</label>
                    <select id="order-status-select">
                        <option value="Processing"' . $selectedProcessing . '>Processing</option>
                        <option value="Completed">Completed</option>
                    </select>
                    <button class="btn btn-primary" onclick="updateOrderStatus(' . $id . ')">Save status</button>
                  </div>';
    }
    
    respond(200, [
        'success' => true,
        'order'   => ['id' => $id, 'order_no' => (string)$order['externalOrderRef'], 'status' => $status],
        'html'    => $html
    ]);
}

// ------------------------------------------
// PATCH: Update the local order status (Processing/Completed)
// ------------------------------------------
if ($method === 'PATCH') {
    api_user(); 
    require_api_csrf(); 
    
    $body = request_body(); // Assume this custom function retrieves the parsed request body
    $id = (int)($body['id'] ?? 0);
    $status = trim((string)($body['status'] ?? ''));
    
    if ($id < 1 || !in_array($status, ['Processing', 'Completed'], true)) {
        respond(400, ['success' => false, 'message' => 'Invalid order or status.']);
    }
    
    try {
        $pdo = db();
        $q = $pdo->prepare("UPDATE orders SET orderStatus=?, updatedAt=NOW() WHERE orderID=? AND orderStatus IN ('Pending', 'Processing')");
        $q->execute([$status, $id]);
        
        // Check whether the update succeeded
        if ($q->rowCount() === 0) {
            $check = $pdo->prepare('SELECT orderID FROM orders WHERE orderID=?');
            $check->execute([$id]);
            if (!$check->fetch()) {
                respond(404, ['success' => false, 'message' => 'Order not found.']);
            }
        }
        
        $q = $pdo->prepare('SELECT externalOrderRef FROM orders WHERE orderID=?');
        $q->execute([$id]);
        respond(200, ['success' => true, 'order_no' => $q->fetchColumn(), 'status' => $status]);
        
    } catch (Throwable $e) {
        error_log('Order status update failed: ' . $e->getMessage());
        respond(500, ['success' => false, 'message' => 'Order status could not be updated.']);
    }
}

// ------------------------------------------
// POST (method override): Cancel an order (admin action)
// ------------------------------------------
if ($method === 'POST' && ($_POST['_method'] ?? '') === 'CANCEL') {
    api_user(); 
    require_api_csrf();
    
    $id = (int)($_POST['order_id'] ?? 0);
    if ($id < 1) respond(400, ['success' => false, 'message' => 'Order ID is required.']);
    
    try {
        $pdo = db();
        $pdo->beginTransaction();
        cancel_order($pdo, $id);
        $pdo->commit();
        respond(200, ['success' => true, 'message' => 'Order cancelled in the local hub. Cancel it separately on the marketplace.']);
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
        if (!($e instanceof RuntimeException)) {
            error_log('Order cancellation failed: ' . $e->getMessage());
        }
        respond($e instanceof RuntimeException ? 409 : 500, [
            'success' => false,
            'message' => $e instanceof RuntimeException ? $e->getMessage() : 'Order could not be cancelled.'
        ]);
    }
}

// ==========================================
// Reject invalid requests (non-POST requests are rejected here)
// ==========================================
if ($method !== 'POST') {
    header('Allow: GET, POST, PATCH');
    respond(405, ['success' => false, 'message' => 'Method not allowed.']);
}

// ------------------------------------------
// POST (webhook): Receive a new order from an external platform
// ------------------------------------------
$rawBody = file_get_contents('php://input');

// Prevent oversized payload attacks
if (strlen($rawBody) > 1048576) { // 1 MB limit
    respond(413, ['success' => false, 'message' => 'Order payload is too large.']);
}

$data = json_decode($rawBody, true);
if (!is_array($data)) {
    respond(400, ['success' => false, 'message' => 'Invalid JSON request body.']);
}

// Parse and validate webhook parameters
$platform     = trim((string)($data['platform'] ?? ''));
$externalRef  = trim((string)($data['external_order_ref'] ?? $data['order_id'] ?? ''));
$customerName = trim((string)($data['customer_name'] ?? ''));
$contactNo    = trim((string)($data['phone'] ?? ''));
$address      = trim((string)($data['address'] ?? ''));
$items        = $data['items'] ?? null;

// Validate the input format
if (!in_array($platform, ['Shopee', 'Lazada', 'Website', 'Own Website'], true) 
    || $externalRef === '' || mb_strlen($externalRef) > 150 
    || !is_array($items) || count($items) < 1 || count($items) > 100
) {
    respond(400, ['success' => false, 'message' => 'Provide a supported platform, order reference (max 150 characters) and 1–100 items.']);
}

try {
    $pdo = db();
    
    // 1. Validate the platform API key (authorization)
    $q = $pdo->prepare("SELECT configID, userID, platformName, apiKey FROM apiconfiguration WHERE LOWER(platformName)=LOWER(?) AND status='Active' ORDER BY configID LIMIT 1");
    $q->execute([$platform]);
    $channel = $q->fetch();
    
    if (!$channel) respond(403, ['success' => false, 'message' => 'No active channel is configured.']);
    
    $stored = (string)($channel['apiKey'] ?? '');
    $received = (string)($_SERVER['HTTP_X_API_KEY'] ?? '');
    $valid = $stored !== '' && $received !== '' && (password_verify($received, $stored) || hash_equals($stored, $received));
    
    if (!$valid) respond(401, ['success' => false, 'message' => 'Invalid or missing API key.']);
    
    // If a plaintext API key matches, automatically upgrade it to password_hash storage
    if (!password_verify($received, $stored)) {
        $pdo->prepare('UPDATE apiconfiguration SET apiKey=? WHERE configID=?')
            ->execute([password_hash($received, PASSWORD_DEFAULT), (int)$channel['configID']]);
    }
    
    $configID = (int)$channel['configID'];
    
    // 2. Normalize order items and combine entries with the same ISBN
    $byISBN = [];
    foreach ($items as $item) {
        if (!is_array($item)) throw new RuntimeException('Invalid item format.');
        $isbn = trim((string)($item['ISBN'] ?? $item['isbn'] ?? ''));
        $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
        
        if ($isbn === '' || $quantity === false || $quantity < 1 || $quantity > 1000) {
            throw new RuntimeException('Invalid ISBN or quantity (must be 1–1000).');
        }
        $byISBN[$isbn] = ($byISBN[$isbn] ?? 0) + $quantity;
    }
    ksort($byISBN, SORT_STRING); // Sort to prevent deadlocks
    
    $pdo->beginTransaction();
    
    // 3. Verify that books exist and check stock
    $q = $pdo->prepare('SELECT ISBN, title, price, stockQuantity FROM book WHERE ISBN=? AND isActive=1 FOR UPDATE');
    $validated = [];
    $total = 0.0;
    $conflicts = [];
    
    foreach ($byISBN as $isbn => $quantity) {
        $q->execute([$isbn]);
        $book = $q->fetch();
        if (!$book) throw new RuntimeException('Book not found: ' . $isbn);
        
        $validated[] = ['book' => $book, 'quantity' => $quantity];
        $total += (float)$book['price'] * $quantity;
        
        // Check for overselling
        if ((int)$book['stockQuantity'] < $quantity) {
            $conflicts[] = ['isbn' => $isbn, 'quantity' => $quantity, 'stock' => (int)$book['stockQuantity']];
        }
    }
    
    // 4. Check for duplicate orders (idempotency)
    $check = $pdo->prepare('SELECT orderID FROM orders WHERE configID=? AND externalOrderRef=?');
    $check->execute([$configID, $externalRef]);
    if ($check->fetch()) {
        $pdo->rollBack();
        respond(200, ['success' => true, 'duplicate' => true, 'external_order_ref' => $externalRef]);
    }
    
    // 5. Insert the order header
    $status = $conflicts ? 'Conflict' : 'Pending';
    $q = $pdo->prepare('INSERT INTO orders(configID, totalAmount, orderStatus, externalOrderRef, customerName, contactNo, shippingAddress) VALUES(?,?,?,?,?,?,?)');
    $q->execute([
        $configID, 
        round($total, 2), 
        $status, 
        mb_substr($externalRef, 0, 150), 
        mb_substr($customerName, 0, 150), 
        mb_substr($contactNo, 0, 30), 
        $address
    ]);
    $orderID = (int)$pdo->lastInsertId();
    
    // 6. Insert the order items
    $insItem = $pdo->prepare('INSERT INTO orderitems(orderID, ISBN, quantity, unitPrice) VALUES(?,?,?,?)');
    foreach ($validated as $line) {
        $b = $line['book'];
        $qty = $line['quantity'];
        $insItem->execute([$orderID, $b['ISBN'], $qty, $b['price']]);
    }
    
    // 7. Handle conflicts when stock is insufficient (overselling)
    if ($conflicts) {
        $log = $pdo->prepare("INSERT INTO conflictlogs(userID, configID, orderID, ISBN, conflictType, description, status) VALUES(?,?,?,?, 'Oversell Risk',?,'Open')");
        foreach ($conflicts as $c) {
            $log->execute([
                (int)$channel['userID'], 
                $configID, 
                $orderID, 
                $c['isbn'], 
                'Order ' . $externalRef . ': requested ' . $c['quantity'] . ', available ' . $c['stock']
            ]);
        }
        $pdo->commit();
        respond(409, [
            'success'   => false, 
            'status'    => 'Conflict', 
            'order_id'  => $orderID, 
            'message'   => 'Order recorded for manual review. No local stock was deducted.', 
            'conflicts' => $conflicts
        ]);
    }
    
    // 8. Deduct stock and record the stock movement
    $deduct = $pdo->prepare('UPDATE book SET stockQuantity=stockQuantity-?, updatedAt=NOW() WHERE ISBN=? AND stockQuantity>=?');
    $movement = $pdo->prepare("INSERT INTO stockmovements(ISBN, type, quantity, note, operator) VALUES(?, 'order', ?, ?, ?)");
    
    foreach ($validated as $line) {
        $b = $line['book'];
        $qty = $line['quantity'];
        
        $deduct->execute([$qty, $b['ISBN'], $qty]);
        // Optimistic lock check: another request may have deducted the stock before this update
        if ($deduct->rowCount() !== 1) {
            throw new RuntimeException('Stock changed while the order was being processed.');
        }
        
        $movement->execute([
            $b['ISBN'], 
            -$qty, 
            'Order ' . $externalRef . ' auto-deduct', 
            mb_substr($platform . ' webhook', 0, 100)
        ]);
    }
    
    // Commit the transaction
    $pdo->commit();
    respond(201, [
        'success'            => true, 
        'message'            => 'Order received by Central Hub.', 
        'order_id'           => $orderID, 
        'external_order_ref' => $externalRef, 
        'platform'           => $platform, 
        'total_amount'       => number_format($total, 2, '.', ''), 
        'status'             => 'Pending'
    ]);
    
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('Central Hub webhook error: ' . $e->getMessage());
    
    // Catch unique-key violations (prevent concurrent insertion of the same order)
    if ($e instanceof PDOException && $e->getCode() === '23000') {
        respond(200, ['success' => true, 'duplicate' => true, 'external_order_ref' => $externalRef]);
    }
    if ($e instanceof RuntimeException) {
        respond(400, ['success' => false, 'message' => $e->getMessage()]);
    }
    respond(500, ['success' => false, 'message' => 'Order could not be processed. Check server logs.']);
}