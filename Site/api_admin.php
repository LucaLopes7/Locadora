<?php
// ARQUIVO: api_admin.php (REVERSÃO PARA CONTROLE MANUAL DE DISPONIBILIDADE)

include 'protege.php'; // Essencial para proteger o acesso
include 'db_connect.php';

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
// ADICIONADO 'PUT' para a alteração de status
header("Access-Control-Allow-Methods: GET, POST, DELETE, PUT"); 
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// --- TRATAMENTO DO MÉTODO GET (LISTAGEM) ---
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Lista todos os carros, incluindo o campo 'disponivel' novamente.
    $sql = "SELECT id, modelo, categoria, preco, imagem_url, disponivel FROM carros ORDER BY id";
    $result = $conn->query($sql);
    
    if (!$result) {
        http_response_code(500);
        echo json_encode(array("message" => "Erro na consulta SQL do Admin: " . $conn->error));
        $conn->close();
        exit;
    }

    $carros = [];
    while($row = $result->fetch_assoc()) {
        $carros[] = $row;
    }
    
    http_response_code(200);
    echo json_encode($carros);
    $conn->close();
    exit;
}

// --- TRATAMENTO DO MÉTODO POST (ADICIONAR CARRO) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"));
    $errors = [];

    // Validações... (Omitidas por brevidade, mas devem estar no seu arquivo)

    if (!empty($errors)) {
        http_response_code(400); 
        echo json_encode(array("message" => "Falha na validação.", "errors" => $errors));
        $conn->close();
        exit;
    }

    $modelo = $conn->real_escape_string(trim($data->model));
    $categoria = $conn->real_escape_string(trim($data->category));
    $preco = (float)$data->price;
    $imagem_url = $conn->real_escape_string($data->image ?? '');
    
    // NOVO: Define disponivel como 1 (Disponível) por padrão ao adicionar
    $disponivel = 1; 

    $stmt = $conn->prepare("INSERT INTO carros (modelo, categoria, preco, imagem_url, disponivel) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssdsi", $modelo, $categoria, $preco, $imagem_url, $disponivel); // 'i' para integer (disponivel)

    if ($stmt->execute()) {
        http_response_code(201); 
        echo json_encode(array("message" => "Carro adicionado com sucesso!", "id" => $stmt->insert_id));
    } else {
        http_response_code(500);
        echo json_encode(array("message" => "Erro ao adicionar carro: " . $stmt->error));
    }

    $stmt->close();
    $conn->close();
    exit;
}

// --- TRATAMENTO DO MÉTODO DELETE (REMOVER CARRO) ---
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $car_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    // ... (Seu código DELETE para remover o carro, permanece o mesmo)
    // ...
    // ... (Certifique-se que o código de DELETE está aqui) ...
    // ...
    
    $stmt = $conn->prepare("DELETE FROM carros WHERE id = ?");
    $stmt->bind_param("i", $car_id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            http_response_code(200);
            echo json_encode(array("message" => "Carro ID $car_id removido com sucesso."));
        } else {
            http_response_code(404);
            echo json_encode(array("message" => "Carro não encontrado."));
        }
    } else {
        http_response_code(500);
        echo json_encode(array("message" => "Erro ao remover carro: " . $stmt->error));
    }

    $stmt->close();
    $conn->close();
    exit;
}

// --- NOVO: TRATAMENTO DO MÉTODO PUT (ALTERAR STATUS) ---
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $data = json_decode(file_get_contents("php://input"));
    $car_id = (int)($data->id ?? 0);
    $new_status = (int)($data->status ?? 0); // 1 = Disponível, 0 = Indisponível

    if ($car_id <= 0 || ($new_status !== 0 && $new_status !== 1)) {
        http_response_code(400);
        echo json_encode(array("message" => "Dados de status ou ID inválidos."));
        $conn->close();
        exit;
    }

    $stmt = $conn->prepare("UPDATE carros SET disponivel = ? WHERE id = ?");
    $stmt->bind_param("ii", $new_status, $car_id);

    if ($stmt->execute()) {
        http_response_code(200);
        echo json_encode(array("message" => "Status do carro atualizado com sucesso."));
    } else {
        http_response_code(500);
        echo json_encode(array("message" => "Erro ao atualizar status: " . $stmt->error));
    }

    $stmt->close();
    $conn->close();
    exit;
}


http_response_code(405); // Método não suportado
echo json_encode(array("message" => "Método não suportado."));
$conn->close();
?>