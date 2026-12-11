<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
start_app_session();
require_once __DIR__ . '/../../config/db.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

verify_csrf();

$action = trim((string) ($_POST['action'] ?? ''));
$isbn = trim((string) ($_POST['ISBN'] ?? ''));

if ($isbn === '' || mb_strlen($isbn) > 20) {
    http_response_code(400);
    exit('A valid ISBN is required.');
}

if (!in_array($action, ['update', 'archive', 'restore'], true)) {
    http_response_code(400);
    exit('Invalid book action.');
}

$pdo = db();
$newPhotoPath = null;
$newPhotoFile = null;
$oldPhotoPath = null;

try {
    $pdo->beginTransaction();

    $find = $pdo->prepare('SELECT photo, isActive FROM book WHERE ISBN=? FOR UPDATE');
    $find->execute([$isbn]);
    $book = $find->fetch();

    if (!$book) {
        $pdo->rollBack();
        http_response_code(404);
        exit('Book not found.');
    }

    if ($action === 'archive' || $action === 'restore') {
        $active = $action === 'restore' ? 1 : 0;
        $update = $pdo->prepare('UPDATE book SET isActive=?, updatedAt=NOW() WHERE ISBN=?');
        $update->execute([$active, $isbn]);
        $pdo->commit();
        redirect('/inventory.php?book=' . ($active ? 'restored' : 'archived'));
    }

    $title = trim((string) ($_POST['title'] ?? ''));
    $author = trim((string) ($_POST['author'] ?? ''));
    $publisher = trim((string) ($_POST['publisher'] ?? ''));
    $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
    $lowStock = filter_var($_POST['lowStock'] ?? null, FILTER_VALIDATE_INT);

    if (
        $title === ''
        || mb_strlen($title) > 255
        || $author === ''
        || mb_strlen($author) > 150
        || mb_strlen($publisher) > 150
        || $price === false
        || $price < 0
        || $price > 99999999.99
        || $lowStock === false
        || $lowStock < 0
    ) {
        $pdo->rollBack();
        http_response_code(400);
        exit('Check the title, author, publisher, price and low-stock values.');
    }

    $upload = $_FILES['photo'] ?? null;
    if (is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('The replacement cover could not be uploaded.');
        }

        $maxUploadBytes = 5 * 1024 * 1024;
        if (($upload['size'] ?? 0) < 1 || $upload['size'] > $maxUploadBytes) {
            throw new RuntimeException('The cover image must be between 1 byte and 5 MB.');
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
            throw new RuntimeException('Cover image must be a valid JPG, PNG or WEBP file.');
        }

        $uploadDirectory = __DIR__ . '/../../shopee-simulator/assets/images/books';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
            throw new RuntimeException('The cover image directory is unavailable.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $allowedMimeTypes[$mimeType];
        $newPhotoPath = 'assets/images/books/' . $filename;
        $newPhotoFile = $uploadDirectory . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($upload['tmp_name'], $newPhotoFile)) {
            throw new RuntimeException('The replacement cover could not be saved.');
        }
    }

    $oldPhotoPath = (string) ($book['photo'] ?? '');
    $update = $pdo->prepare(
        'UPDATE book
         SET title=?, author=?, publisher=?, price=?, lowStock=?, photo=COALESCE(?, photo), updatedAt=NOW()
         WHERE ISBN=?'
    );
    $update->execute([
        $title,
        $author,
        $publisher === '' ? null : $publisher,
        $price,
        $lowStock,
        $newPhotoPath,
        $isbn,
    ]);

    $pdo->commit();

    if ($newPhotoPath !== null && str_starts_with($oldPhotoPath, 'assets/images/books/')) {
        $oldFilename = basename($oldPhotoPath);
        $oldFile = __DIR__ . '/../../shopee-simulator/assets/images/books/' . $oldFilename;
        if (
            preg_match('/^[A-Za-z0-9._-]+\.(?:jpe?g|png|webp)$/i', $oldFilename)
            && is_file($oldFile)
        ) {
            $uses = $pdo->prepare('SELECT COUNT(*) FROM book WHERE photo=?');
            $uses->execute([$oldPhotoPath]);
            if ((int) $uses->fetchColumn() === 0) {
                unlink($oldFile);
            }
        }
    }

    redirect('/inventory.php?book=updated');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($newPhotoFile !== null && is_file($newPhotoFile)) {
        unlink($newPhotoFile);
    }
    error_log('Book update failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Book information could not be saved.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($newPhotoFile !== null && is_file($newPhotoFile)) {
        unlink($newPhotoFile);
    }
    error_log('Book update failed: ' . $e->getMessage());
    http_response_code(400);
    exit($e->getMessage());
}
