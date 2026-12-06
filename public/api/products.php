<?php
declare(strict_types=1);

/**
 * ITCS333 A5 starter — implement the products CRUD API per README contract.
 * Use db() from src/db.php and PREPARED STATEMENTS for all queries.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

// TODO: implement GET (list + ?id=), POST, PUT ?id=, DELETE ?id=
// Return the correct HTTP status codes and JSON per the contract.
function respond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

function findProduct(PDO $pdo, int $id): array
{
    $statement = $pdo->prepare(
        'SELECT id, name, price, stock FROM products WHERE id = ?'
    );
    $statement->execute([$id]);
    $product = $statement->fetch();

    if ($product === false) {
        respond(404, ['error' => 'not found']);
    }

    return $product;
}

if (!in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true)) {
    header('Allow: GET, POST, PUT, DELETE');
    respond(405, ['error' => 'method not allowed']);
}

if ($method === 'GET' && !isset($_GET['id'])) {
    $statement = $pdo->prepare(
        'SELECT id, name, price, stock FROM products ORDER BY id'
    );
    $statement->execute();
    respond(200, $statement->fetchAll());
}

$id = null;

if ($method !== 'POST') {
    $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);

    if ($id === false) {
        respond(404, ['error' => 'not found']);
    }
}

if ($method === 'GET') {
    respond(200, findProduct($pdo, $id));
}

if ($method === 'DELETE') {
    $statement = $pdo->prepare('DELETE FROM products WHERE id = ?');
    $statement->execute([$id]);

    if ($statement->rowCount() === 0) {
        respond(404, ['error' => 'not found']);
    }

    respond(200, ['deleted' => true]);
}

$body = json_decode(file_get_contents('php://input'));
$name = $body->name ?? null;
$price = $body->price ?? null;
$stock = is_object($body) && property_exists($body, 'stock')
    ? $body->stock
    : 0;

$fields = [];

if (!is_string($name) || preg_match('/^.{1,100}$/usD', trim($name)) !== 1) {
    $fields['name'] = 'must be 1 to 100 characters';
}

if ((!is_int($price) && !is_float($price))
    || !is_finite((float) $price)
    || $price < 0
) {
    $fields['price'] = 'must be a number greater than or equal to 0';
}

if (!is_int($stock) || $stock < 0) {
    $fields['stock'] = 'must be an integer greater than or equal to 0';
}

if ($fields !== []) {
    respond(422, ['error' => 'validation', 'fields' => $fields]);
}

$name = trim($name);

if ($method === 'POST') {
    $statement = $pdo->prepare(
        'INSERT INTO products (name, price, stock) VALUES (?, ?, ?)'
    );
    $statement->execute([$name, $price, $stock]);

    respond(201, findProduct($pdo, (int) $pdo->lastInsertId()));
}

$statement = $pdo->prepare(
    'UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?'
);
$statement->execute([$name, $price, $stock, $id]);

respond(200, findProduct($pdo, $id));
http_response_code(501);
echo json_encode(['error' => 'not implemented']);
