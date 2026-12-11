<?php
declare(strict_types=1);

// ==========================================
// 1. Initialize and perform security checks
// ==========================================
require_once __DIR__ . '/../../config/app.php';
start_app_session();

require_once __DIR__ . '/../../config/db.php';
require_auth(); // Only signed-in users can access this page

// Allow POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

// Validate the CSRF token to prevent cross-site request forgery
verify_csrf();

// ==========================================
// 2. Receive and sanitize input data
// ==========================================
$name            = trim((string)($_POST['name'] ?? ''));
$email           = trim((string)($_POST['email'] ?? ''));
$phone           = trim((string)($_POST['phone'] ?? ''));
$newPassword     = (string)($_POST['password'] ?? '');
$currentPassword = (string)($_POST['current_password'] ?? '');

// ==========================================
// 3. Perform basic form validation
// ==========================================
if (
    $name === '' || 
    mb_strlen($name) > 100 || 
    !filter_var($email, FILTER_VALIDATE_EMAIL) || 
    mb_strlen($email) > 150
) {
    http_response_code(400);
    exit('Enter a valid name and email address.');
}

// ==========================================
// 4. Update the database
// ==========================================
try {
    $pdo = db();
    
    // Retrieve the current user's password hash
    $q = $pdo->prepare('SELECT password FROM users WHERE userID=?');
    $q->execute([(int)$_SESSION['user_id']]);
    $row = $q->fetch();
    
    // Defensive check: force sign-out if the current session user no longer exists in the database (for example, if the account was hard-deleted)
    if (!$row) {
        session_destroy();
        redirect('/login.php');
    }
    
    // Initialize the base update fields and parameters
    // Store an empty phone number as null
    $params = [$name, $email, $phone === '' ? null : $phone];
    $sql = 'UPDATE users SET username=?, email=?, contactNo=?';
    
    // ------------------------------------------
    // Handle password changes when a new password is provided
    // ------------------------------------------
    if ($newPassword !== '') {
        // Verify the current password (supports password_hash and legacy plaintext or hashes)
        $valid = password_verify($currentPassword, (string)$row['password']) || hash_equals((string)$row['password'], $currentPassword);
        
        if (!$valid) {
            http_response_code(400);
            exit('Current password is incorrect.');
        }
        
        // Validate password complexity
        if (strlen($newPassword) < 10) {
            http_response_code(400);
            exit('New password must contain at least 10 characters.');
        }
        
        // Append the password update to the SQL statement and hash the new password
        $sql .= ', password=?';
        $params[] = password_hash($newPassword, PASSWORD_DEFAULT);
    }
    
    // ------------------------------------------
    // Build and execute the final SQL statement
    // ------------------------------------------
    $sql .= ' WHERE userID=?';
    $params[] = (int)$_SESSION['user_id'];
    
    $pdo->prepare($sql)->execute($params);
    
    // 5. Refresh the user information cached in the session after a successful update
    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;
    
    // Redirect to the dashboard
    redirect('/dashboard.php');
    
} catch (PDOException $e) {
    // Error code 23000 usually indicates a unique constraint violation (in this case, the email is already registered by another user)
    if ($e->getCode() === '23000') {
        http_response_code(409);
        exit('That email is already in use.');
    }
    
    // For other database errors, write to the log and return HTTP 500
    error_log('Profile update failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Profile could not be saved.');
}