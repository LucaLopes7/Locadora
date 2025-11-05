<?php
// ARQUIVO: api_pagamento_sucesso.php (Efetiva a Reserva)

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
$reservation_id = (int)($data->reservation_id ?? 0);

if ($reservation_id <= 0) {
    http_response_code(400);
    echo json_encode(array("message" => "ID de Reserva inválido."));
    $conn->close();
    exit;
}

// Atualiza o status de PENDENTE para CONCLUÍDA
$stmt = $conn->prepare("UPDATE reservas SET status = 'Concluída' WHERE id = ? AND status = 'Pendente'");
$stmt->bind_param("i", $reservation_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        http_response_code(200);
        echo json_encode(array("message" => "Pagamento confirmado. Reserva efetivada com sucesso!"));
    } else {
        http_response_code(404);
        echo json_encode(array("message" => "Reserva não encontrada ou já estava concluída/cancelada."));
    }
} else {
    http_response_code(500);
    echo json_encode(array("message" => "Erro ao atualizar status: " . $stmt->error));
}

$stmt->close();
$conn->close();
?>