<?php
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "GET method required"
    ]);
    exit;
}

require_once __DIR__ . "/../config/db.php";

function coverPathFromDatabase(?string $photo): ?string
{
    $photo = trim((string) $photo);
    $prefix = "assets/images/books/";

    if (!str_starts_with($photo, $prefix)) {
        return null;
    }

    $filename = substr($photo, strlen($prefix));
    if (!preg_match('/^[A-Za-z0-9._-]+\\.(?:jpe?g|png|webp)$/i', $filename)) {
        return null;
    }

    return $prefix . rawurlencode($filename);
}

try {
    $keyword = trim($_GET["q"] ?? "");
    $sort = $_GET["sort"] ?? "latest";

    $sql = "
        SELECT
            ISBN AS id,
            title,
            author,
            price,
            stockQuantity AS stock,
            photo
        FROM book
        WHERE isActive = 1
    ";
    $params = [];

    if ($keyword !== "") {
        $sql .= " AND (title LIKE :q OR author LIKE :q)";
        $params[":q"] = "%" . $keyword . "%";
    }

    switch ($sort) {
        case "price_low":
            $sql .= " ORDER BY price ASC, createdAt DESC";
            break;
        case "price_high":
            $sql .= " ORDER BY price DESC, createdAt DESC";
            break;
        case "title":
            $sql .= " ORDER BY title ASC";
            break;
        default:
            $sql .= " ORDER BY createdAt DESC";
            break;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $books = $stmt->fetchAll();

    foreach ($books as &$book) {
        $book["id"] = (string) $book["id"];
        $book["price"] = (float) $book["price"];
        $book["stock"] = (int) $book["stock"];
        $book["photo_url"] = coverPathFromDatabase($book["photo"] ?? null);
        unset($book["photo"]);
    }
    unset($book);

    echo json_encode(
        [
            "success" => true,
            "count" => count($books),
            "books" => $books
        ],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
} catch (Throwable $e) {
    error_log("Book catalogue API failed: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to load the live book catalogue."
    ]);
}
