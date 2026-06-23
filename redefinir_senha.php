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
$senha = $_POST['senha']       ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($senha) < 6) {
    echo json_encode(['ok' => false, 'erro' => 'Dados inválidos.']);
    exit;
}

$stmt = $conn->prepare('UPDATE usuarios SET senha = ? WHERE email = ?');
if (!$stmt) {
    echo json_encode(['ok' => false, 'erro' => 'Erro prepare: ' . $conn->error]);
    exit;
}
$stmt->bind_param('ss', $senha, $email);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo json_encode(['ok' => true]);
} else {
    echo json_encode(['ok' => false, 'erro' => 'E-mail não encontrado.']);
}

$stmt->close();
$conn->close();