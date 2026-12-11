
<?php
require_once __DIR__ . '/config/app.php';
start_app_session();
require_once __DIR__ . '/config/db.php';
require_admin();

$pdo = db();

/*
|--------------------------------------------------------------------------
| AJAX actions
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    verify_csrf();

    try {
        $action = $_POST['action'];

        if ($action === 'save') {
            $configID = (int)($_POST['configID'] ?? 0);
            $url = trim($_POST['webhookURL'] ?? '');
            $apiKey = trim($_POST['apiKey'] ?? '');
            $status = ($_POST['status'] ?? '') === 'Active'
                ? 'Active'
                : 'Inactive';

            $parts = parse_url($url);
            if ($configID < 1 || !filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower((string)($parts['scheme'] ?? '')), ['http','https'], true) || ($apiKey !== '' && (strlen($apiKey) < 16 || strlen($apiKey) > 400))) {
                throw new Exception('Enter a valid HTTP(S) URL and, when changing the key, use 16 to 400 characters.');
            }

            $check = $pdo->prepare("
                SELECT configID, apiKey
                FROM apiconfiguration
                WHERE configID = ?
            ");
            $check->execute([$configID]);

            $existing = $check->fetch(PDO::FETCH_ASSOC);
            if (!$existing) {
                throw new Exception('Channel configuration not found.');
            }
            if ($status === 'Active' && empty($existing['apiKey']) && $apiKey === '') {
                throw new Exception('Set an API key before activating this channel.');
            }

            $stmt = $pdo->prepare("
                UPDATE apiconfiguration
                SET webhookURL = ?,
                    apiKey = COALESCE(NULLIF(?, ''), apiKey),
                    status = ?
                WHERE configID = ?
            ");

            $stmt->execute([
                $url,
                $apiKey === '' ? '' : password_hash($apiKey, PASSWORD_DEFAULT),
                $status,
                $configID
            ]);

            echo json_encode([
                'success' => true,
                'message' => 'Channel settings saved successfully.'
            ]);
            exit;
        }

        if ($action === 'test') {
            $configID = (int)($_POST['configID'] ?? 0);

            $stmt = $pdo->prepare("
                SELECT platformName, webhookURL, status
                FROM apiconfiguration
                WHERE configID = ?
                LIMIT 1
            ");
            $stmt->execute([$configID]);
            $channel = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$channel) {
                throw new Exception('Channel not found.');
            }

            if (strtolower($channel['status']) !== 'active') {
                throw new Exception('This channel is inactive.');
            }

            $url = trim($channel['webhookURL'] ?? '');

            $parts = parse_url($url);
            $host = strtolower((string)($parts['host'] ?? ''));
            $port = (int)($parts['port'] ?? 80);
            if (!filter_var($url, FILTER_VALIDATE_URL) || !in_array($host, ['localhost','127.0.0.1','::1'], true) || $port < 3000 || $port > 3999) {
                throw new Exception('For local Mockoon testing, use localhost or a loopback address on port 3000–3999.');
            }

            /*
             * The test uses GET only.
             * It does not create an order or deduct stock.
             */
            if (function_exists('curl_init')) {
                $ch = curl_init($url);

                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_CONNECTTIMEOUT => 5,
                    CURLOPT_TIMEOUT => 10,
                    CURLOPT_CUSTOMREQUEST => 'GET',
                    CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                    CURLOPT_HTTPHEADER => [
                        'Accept: application/json'
                    ]
                ]);

                $response = curl_exec($ch);
                $curlError = curl_error($ch);
                $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);

                curl_close($ch);

                if ($response === false) {
                    throw new Exception('Connection failed: ' . $curlError);
                }
            } else {
                $context = stream_context_create([
                    'http' => [
                        'method' => 'GET',
                        'timeout' => 10,
                        'ignore_errors' => true,
                        'follow_location' => 0,
                        'max_redirects' => 0,
                        'header' => "Accept: application/json\r\n"
                    ]
                ]);

                $response = @file_get_contents($url, false, $context);
                $httpCode = 0;

                if (isset($http_response_header)) {
                    foreach ($http_response_header as $header) {
                        if (preg_match('/^HTTP\/\S+\s+(\d+)/', $header, $m)) {
                            $httpCode = (int)$m[1];
                            break;
                        }
                    }
                }

                if ($response === false) {
                    throw new Exception('Could not connect to endpoint.');
                }
            }

            $json = json_decode($response, true);

            if ($httpCode >= 200 && $httpCode < 300) {
                echo json_encode([
                    'success' => true,
                    'message' => $channel['platformName'] .
                        ' endpoint responded successfully.',
                    'http_status' => $httpCode,
                    'response' => $json
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Endpoint returned HTTP ' . $httpCode,
                    'http_status' => $httpCode,
                    'response' => $json ?: $response
                ]);
            }

            exit;
        }

        throw new Exception('Unknown action.');

    } catch (Throwable $e) {
        error_log('Channel settings request failed: '.$e->getMessage());
        http_response_code($e instanceof PDOException ? 500 : 400);

        echo json_encode([
            'success' => false,
            'message' => $e instanceof PDOException ? 'Settings could not be saved.' : $e->getMessage()
        ]);
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| Load channels
|--------------------------------------------------------------------------
*/
$endpoints = $pdo->query("
    SELECT configID, userID, platformName, webhookURL,
           (apiKey IS NOT NULL AND apiKey <> '') AS hasApiKey, status
    FROM apiconfiguration
    ORDER BY configID ASC
")->fetchAll(PDO::FETCH_ASSOC);

$channelDotClass = [
    'Shopee' => 'shopee',
    'Lazada' => 'lazada',
    'Website' => 'shopify',
    'Amazon' => 'amazon'
];

$pageTitle = 'API & Settings — ' . APP_NAME;
$activeNav = 'settings';
$breadcrumb = 'API & Settings';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="main-wrapper">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="content">

        <div style="margin-bottom:24px;">
            <h1 style="margin-bottom:4px;">
                API Integration &amp; System Settings
            </h1>

            <span style="color:var(--ink-faint);font-size:12px;">
                Manage channel connections and webhook credentials.
            </span>
        </div>

        <div class="tabs-container">

            <div class="tabs">
                <div class="tab active"
                     onclick="switchTab('tab-endpoints', this)">
                    Endpoints
                </div>

                <div class="tab"
                     onclick="switchTab('tab-credentials', this)">
                    Credentials
                </div>

                <div class="tab"
                     onclick="switchTab('tab-logs', this)">
                    Channel Status
                </div>
            </div>

            <!-- ENDPOINTS -->
            <div id="tab-endpoints" class="tab-content active">

                <div class="panel">
                    <div style="display:flex;justify-content:flex-end;margin-bottom:14px;">
                        <button class="btn btn-primary" onclick="openModal('modal-add-endpoint')">+ Add channel</button>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Platform</th>
                                <th>Webhook URL</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php foreach ($endpoints as $ep):
                            $dot = $channelDotClass[$ep['platformName']] ?? 'shopify';
                            $isActive = strtolower($ep['status']) === 'active';
                        ?>
                            <tr>
                                <td>
                                    <span class="channel-badge">
                                        <span class="dot <?= htmlspecialchars($dot) ?>"></span>
                                        <strong><?= htmlspecialchars($ep['platformName']) ?></strong>
                                    </span>
                                </td>

                                <td style="font-family:monospace;font-size:12px;">
                                    <?= htmlspecialchars($ep['webhookURL'] ?? '') ?>
                                </td>

                                <td>
                                    <span class="stamp <?= $isActive ? 'success' : 'neutral' ?>">
                                        <?= htmlspecialchars($ep['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <button type="button" class="btn btn-ghost btn-sm" data-edit-channel
                                        data-config-id="<?= (int)$ep['configID'] ?>"
                                        data-platform="<?= escape_html($ep['platformName']) ?>"
                                        data-url="<?= escape_html($ep['webhookURL'] ?? '') ?>"
                                        data-status="<?= escape_html($ep['status']) ?>">
                                        Edit
                                    </button>

                                    <button type="button" class="btn btn-primary btn-sm"
                                        onclick="testChannel(<?= (int)$ep['configID'] ?>)">
                                        Test
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($endpoints)): ?>
                            <tr>
                                <td colspan="4" style="text-align:center;padding:24px;">
                                    No channel endpoints configured.
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="panel" style="padding:20px;margin-top:20px;">
                    
                </div>
            </div>

            <!-- CREDENTIALS -->
            <div id="tab-credentials" class="tab-content">

                <div class="panel">
                    <table>
                        <thead>
                            <tr>
                                <th>Platform</th>
                                <th>API Key</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php foreach ($endpoints as $ep):
                            $masked = !empty($ep['hasApiKey']) ? 'Configured · secret hidden' : 'Not configured';
                        ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($ep['platformName']) ?></strong>
                                </td>

                                <td style="font-family:monospace;">
                                    <?= htmlspecialchars($masked) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ep['status']) ?>
                                </td>

                                <td>
                                    <button type="button" class="btn btn-ghost btn-sm" data-edit-channel
                                        data-config-id="<?= (int)$ep['configID'] ?>"
                                        data-platform="<?= escape_html($ep['platformName']) ?>"
                                        data-url="<?= escape_html($ep['webhookURL'] ?? '') ?>"
                                        data-status="<?= escape_html($ep['status']) ?>">
                                        Set / Update key
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- CHANNEL STATUS -->
            <div id="tab-logs" class="tab-content">

                <div class="panel">
                    <table>
                        <thead>
                            <tr>
                                <th>Channel</th>
                                <th>Webhook URL</th>
                                <th>Sync Mode</th>
                                <th>Configuration</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php foreach ($endpoints as $ep): ?>
                            <tr>
                                <td><?= htmlspecialchars($ep['platformName']) ?></td>

                                <td style="font-family:monospace;font-size:12px;">
                                    <?= htmlspecialchars($ep['webhookURL'] ?? '') ?>
                                </td>

                                <td>Webhook Callback</td>

                                <td>
                                    <span class="stamp <?= strtolower($ep['status']) === 'active' ? 'success' : 'neutral' ?>">
                                        <?= htmlspecialchars($ep['status']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>
</div>

<!-- ADD CHANNEL MODAL -->
<div class="modal hidden" id="modal-add-endpoint">
    <form onsubmit="addEndpoint(event)">
        <div class="modal-header">Add channel connection</div>
        <div class="modal-body">
            <div class="form-group"><label class="form-label" for="ep-name">Platform name</label><input id="ep-name" class="form-control" maxlength="50" required placeholder="Shopee"></div>
            <div class="form-group"><label class="form-label" for="ep-url">Mockoon callback URL</label><input id="ep-url" type="url" class="form-control" required placeholder="http://localhost:3000/api/orders"></div>
            <div class="form-group">
                <label class="form-label" for="ep-api-key">API key <span style="color:var(--ink-faint);font-weight:400;">(optional)</span></label>
                <input id="ep-api-key" type="password" class="form-control" autocomplete="new-password" minlength="16" maxlength="400" placeholder="Enter the channel API key">
                <small style="display:block;margin-top:6px;color:var(--ink-faint);">If provided, the key is stored securely and the channel is activated. You can also set it later from Credentials.</small>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-ghost" onclick="closeModal('modal-add-endpoint')">Cancel</button><button type="submit" class="btn btn-primary">Add channel</button></div>
    </form>
</div>

<!-- EDIT CHANNEL MODAL -->
<div class="modal hidden" id="channel-modal">
    <form onsubmit="saveChannel(event)">

        <div class="modal-header">
            Edit Channel Connection
        </div>

        <div class="modal-body">

            <input type="hidden" id="edit-configID">

            <div class="form-group">
                <label class="form-label">Platform</label>
                <input type="text"
                       class="form-control"
                       id="edit-platform"
                       readonly autocomplete="off">
            </div>

            <div class="form-group">
                <label class="form-label">Webhook URL</label>
                <input type="url"
                       class="form-control"
                       id="edit-url"
                       required>
            </div>

            <div class="form-group">
                <label class="form-label">API Key</label>
                <input type="password"
                       class="form-control"
                       id="edit-key"
                       autocomplete="new-password"
                       minlength="16"
                       maxlength="400"
                       placeholder="Leave blank to keep the current key">
                <small style="display:block;margin-top:6px;color:var(--ink-faint);">Enter a new key to replace the saved one. The existing key is never shown.</small>
            </div>

            <div class="form-group">
                <label class="form-label">Channel Status</label>
                <select class="form-control" id="edit-status">
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                </select>
            </div>

        </div>

        <div class="modal-footer">
            <button type="button"
                    class="btn btn-ghost"
                    onclick="closeChannelModal()">
                Cancel
            </button>

            <button type="submit" class="btn btn-primary">
                Save Changes
            </button>
        </div>

    </form>
</div>

<script>
function showResult(message) {
    alert(message);
}

function csrfValue() { return document.querySelector('meta[name="csrf-token"]')?.content || ''; }

function editChannel(id, platform, url, status) {
    document.getElementById('edit-configID').value = id;
    document.getElementById('edit-platform').value = platform;
    document.getElementById('edit-url').value = url;
    document.getElementById('edit-key').value = '';
    document.getElementById('edit-status').value = status;

    openModal('channel-modal');
}

function closeChannelModal() {
    closeModal('channel-modal');
}

document.querySelectorAll('[data-edit-channel]').forEach(button => {
    button.addEventListener('click', () => {
        editChannel(
            button.dataset.configId,
            button.dataset.platform,
            button.dataset.url,
            button.dataset.status
        );
    });
});

async function saveChannel(event) {
    event.preventDefault();

    const form = new URLSearchParams();

    form.append('action', 'save');
    form.append('configID', document.getElementById('edit-configID').value);
    form.append('webhookURL', document.getElementById('edit-url').value);
    form.append('apiKey', document.getElementById('edit-key').value);
    form.append('status', document.getElementById('edit-status').value);
    form.append('csrf_token', csrfValue());

    try {
        const response = await fetch('settings.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: form
        });

        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message);
        }

        alert(result.message);
        location.reload();

    } catch (error) {
        alert('Save failed: ' + error.message);
    }
}

async function testChannel(configID) {
    if (!confirm('Test this channel endpoint now?')) {
        return;
    }

    const form = new URLSearchParams();
    form.append('action', 'test');
    form.append('configID', configID);
    form.append('csrf_token', csrfValue());

    try {
        const response = await fetch('settings.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: form
        });

        const result = await response.json();

        let message = result.message;

        if (result.http_status) {
            message += '\nHTTP Status: ' + result.http_status;
        }

        if (result.response) {
            message += '\nResponse: ' +
                JSON.stringify(result.response, null, 2);
        }

        alert(message);

    } catch (error) {
        alert('Connection test failed: ' + error.message);
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
