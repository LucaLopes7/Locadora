<?php
// ARQUIVO: api_carros.php (FILTRANDO APENAS POR DISPONIBILIDADE MANUAL)

include 'db_connect.php';

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type");

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    // MODO: Retornar detalhes de um carro específico
    $car_id = $_GET['id'];
    
    // Filtra pelo ID E se está disponível
    $stmt = $conn->prepare("SELECT id, modelo, categoria, preco, imagem_url FROM carros WHERE id = ? AND disponivel = 1 LIMIT 1");
    $stmt->bind_param("i", $car_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($carro = $result->fetch_assoc()) {
        http_response_code(200);
        echo json_encode($carro);
    } else {
        http_response_code(404);
        echo json_encode(array("message" => "Carro não encontrado ou indisponível."));
    }
    $stmt->close();

} else {
    // MODO: Retornar APENAS carros disponíveis (disponivel = 1)
    $sql = "SELECT id, modelo, categoria, preco, imagem_url FROM carros WHERE disponivel = 1";
    $result = $conn->query($sql);
    
    if (!$result) {
        http_response_code(500);
        echo json_encode(array("message" => "Erro na consulta SQL: " . $conn->error));
        $conn->close();
        exit;
    }

    $carros = [];
    while($row = $result->fetch_assoc()) {
        $carros[] = $row;
    }
    http_response_code(200);
    echo json_encode($carros);
}

$conn->close();
?>