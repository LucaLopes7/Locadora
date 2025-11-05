<?php
// ARQUIVO: api_devolucao.php
// Função: Encerra a reserva ativa de um carro (simulando a devolução)

include 'protege.php'; // Protege o acesso
include 'db_connect.php';

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(array("message" => "Método não permitido."));
    $conn->close();
    exit;
}

// O ID do carro a ser devolvido vem pela URL (GET)
$car_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($car_id <= 0) {
    http_response_code(400);
    echo json_encode(array("message" => "ID do carro inválido."));
    $conn->close();
    exit;
}

$hoje = date('Y-m-d');

// SQL: Encontra e deleta a reserva ATIVA para este carro HOJE.
// A lógica é: a data de devolução ainda não chegou OU a data de retirada já passou.
$sql = "
    DELETE FROM reservas 
    WHERE carro_id = ? 
    AND data_devolucao >= ? 
    AND data_retirada <= ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iss", $car_id, $hoje, $hoje); 

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        http_response_code(200);
        echo json_encode(array("message" => "Devolução registrada e reserva encerrada com sucesso!"));
    } else {
        http_response_code(404);
        echo json_encode(array("message" => "Nenhuma reserva ativa encontrada para este carro hoje."));
    }
} else {
    http_response_code(500);
    echo json_encode(array("message" => "Erro ao encerrar a reserva: " . $stmt->error));
}

$stmt->close();
$conn->close();
?>