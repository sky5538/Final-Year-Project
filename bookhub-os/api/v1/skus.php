<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
start_app_session();
require_once __DIR__ . '/../../config/db.php';
require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed'], 405);
}

verify_csrf();

$isbn = trim((string) ($_POST['ISBN'] ?? ''));
$title = trim((string) ($_POST['title'] ?? ''));
$author = trim((string) ($_POST['author'] ?? ''));
$publisher = trim((string) ($_POST['publisher'] ?? ''));
$price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
$stock = filter_var($_POST['stockQuantity'] ?? null, FILTER_VALIDATE_INT);
$lowStock = filter_var($_POST['lowStock'] ?? 5, FILTER_VALIDATE_INT);

if (
    $isbn === ''
    || mb_strlen($isbn) > 20
    || $title === ''
    || $price === false
    || $price < 0
    || $stock === false
    || $stock < 0
    || $lowStock === false
    || $lowStock < 0
) {
    http_response_code(400);
    exit('Check ISBN, title, price and stock values.');
}

$upload = $_FILES['photo'] ?? null;
if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    http_response_code(400);
    exit('Upload a book cover image.');
}

$maxUploadBytes = 5 * 1024 * 1024;
if (($upload['size'] ?? 0) < 1 || $upload['size'] > $maxUploadBytes) {
    http_response_code(400);
    exit('The cover image must be between 1 byte and 5 MB.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($upload['tmp_name']);
$imageInfo = @getimagesize($upload['tmp_name']);
$allowedMimeTypes = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];

if (
    !isset($allowedMimeTypes[$mimeType])
    || $imageInfo === false
    || ($imageInfo['mime'] ?? '') !== $mimeType
) {
    http_response_code(400);
    exit('Cover image must be a valid JPG, PNG or WEBP file.');
}

$uploadDirectory = __DIR__ . '/../../shopee-simulator/assets/images/books';
if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
    http_response_code(500);
    exit('The cover image directory is unavailable.');
}

$filename = bin2hex(random_bytes(16)) . '.' . $allowedMimeTypes[$mimeType];
$relativePhotoPath = 'assets/images/books/' . $filename;
$destination = $uploadDirectory . DIRECTORY_SEPARATOR . $filename;
$fileWasMoved = false;

try {
    $pdo = db();
    $pdo->beginTransaction();

    $statement = $pdo->prepare(
        'INSERT INTO book (ISBN, title, author, publisher, price, stockQuantity, lowStock, photo)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $statement->execute([
        $isbn,
        $title,
        $author,
        $publisher === '' ? null : $publisher,
        $price,
        $stock,
        $lowStock,
        $relativePhotoPath,
    ]);

    if (!move_uploaded_file($upload['tmp_name'], $destination)) {
        throw new RuntimeException('The cover image could not be saved.');
    }
    $fileWasMoved = true;

    if ($stock > 0) {
        $movement = $pdo->prepare(
            "INSERT INTO stockmovements (ISBN, type, quantity, note, operator)
             VALUES (?, 'in', ?, 'Initial stock', ?)"
        );
        $movement->execute([
            $isbn,
            $stock,
            substr((string) ($_SESSION['user_name'] ?? 'Staff'), 0, 100),
        ]);
    }

    $pdo->commit();
    redirect('/inventory.php');
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($fileWasMoved && is_file($destination)) {
        unlink($destination);
    }

    if ($e->getCode() === '23000') {
        http_response_code(409);
        exit('This ISBN already exists. Use stock adjustment to update its quantity.');
    }

    error_log('Book creation failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Book could not be saved.');
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($fileWasMoved && is_file($destination)) {
        unlink($destination);
    }

    error_log('Book creation failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Book could not be saved.');
}
