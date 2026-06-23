<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

$host     = 'localhost';
$banco    = 'biotech';
$usr      = 'root';
$senha_db = '';

$conn = new mysqli($host, $usr, $senha_db, $banco);
if ($conn->connect_error) {
    echo json_encode(['ok' => false, 'erro' => 'Conexão falhou: ' . $conn->connect_error]);
    exit;
}
$conn->set_charset('utf8mb4');

$email = trim($_POST['email'] ?? '');

if (!$email) {
    echo json_encode(['ok' => false, 'erro' => 'Nenhum email recebido.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['ok' => false, 'erro' => 'E-mail inválido.']);
    exit;
}

$stmt = $conn->prepare('SELECT id FROM usuarios WHERE email = ? LIMIT 1');
if (!$stmt) {
    echo json_encode(['ok' => false, 'erro' => 'Erro prepare: ' . $conn->error]);
    exit;
}
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    echo json_encode(['ok' => true]);
} else {
    echo json_encode(['ok' => false, 'erro' => 'E-mail não encontrado no sistema.']);
}

$stmt->close();
$conn->close();