<?php
// ARQUIVO: api_status.php (NOVO ARQUIVO)

include 'protege.php'; // Proteção de Sessão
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

$data = json_decode(file_get_contents("php://input"));

// 1. Validação de Dados
if (empty($data->car_id) || !is_numeric($data->car_id) || $data->car_id <= 0) {
    http_response_code(400);
    echo json_encode(array("message" => "ID do carro inválido."));
    $conn->close();
    exit;
}

// O valor 1 = Disponível, 0 = Indisponível
if (!isset($data->status) || !is_numeric($data->status) || ($data->status != 0 && $data->status != 1)) {
    http_response_code(400);
    echo json_encode(array("message" => "Status de disponibilidade inválido."));
    $conn->close();
    exit;
}

$car_id = (int)$data->car_id;
$status = (int)$data->status;

// 2. Executa a Atualização no Banco de Dados
$stmt = $conn->prepare("UPDATE carros SET disponivel = ? WHERE id = ?");
$stmt->bind_param("ii", $status, $car_id); // 'i' para integer

if ($stmt->execute()) {
    $acao = $status == 1 ? 'disponível' : 'indisponível';
    http_response_code(200);
    echo json_encode(array("message" => "Status do carro ID {$car_id} atualizado para '{$acao}'."));
} else {
    http_response_code(500);
    echo json_encode(array("message" => "Erro ao atualizar o status: " . $stmt->error));
}

$stmt->close();
$conn->close();
?>