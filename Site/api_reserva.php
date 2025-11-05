<?php
// ARQUIVO: api_reserva.php (ATUALIZADO: Cria a reserva com status 'Pendente')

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
$errors = [];

// ... (Validações de dados omitidas por brevidade, assumindo que já estão ok)
if (empty($data->car_id) || !is_numeric($data->car_id)) $errors[] = "ID do carro inválido.";
if (empty($data->client_name)) $errors[] = "Nome do cliente é obrigatório.";
if (!filter_var($data->client_email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email inválido.";
if (empty($data->pickup_date)) $errors[] = "Data de retirada é obrigatória.";
if (empty($data->return_date)) $errors[] = "Data de devolução é obrigatória.";

$carro_id = (int)$data->car_id;
$data_retirada = $data->pickup_date;
$data_devolucao = $data->return_date;

$hoje = date('Y-m-d');
if ($data_retirada < $hoje) $errors[] = "A retirada não pode ser no passado.";
if ($data_devolucao <= $data_retirada) $errors[] = "A devolução deve ser posterior à retirada.";

if (!empty($errors)) {
    http_response_code(400); 
    echo json_encode(array("message" => "Falha na validação dos dados.", "errors" => $errors));
    $conn->close();
    exit; 
}


// 2. VERIFICAÇÃO DE DISPONIBILIDADE MANUAL (Admin)
// ... (Mantida a mesma lógica)
// =========================================================
$stmt_disp = $conn->prepare("SELECT disponivel FROM carros WHERE id = ? LIMIT 1");
$stmt_disp->bind_param("i", $carro_id);
$stmt_disp->execute();
$result_disp = $stmt_disp->get_result();

if ($result_disp->num_rows === 0 || $result_disp->fetch_assoc()['disponivel'] == 0) {
    http_response_code(409); 
    echo json_encode(array("message" => "O carro selecionado está indisponível para aluguel (marcado pelo administrador)."));
    $stmt_disp->close();
    $conn->close();
    exit;
}
$stmt_disp->close();


// 3. VERIFICAÇÃO DE CONFLITO DE DATAS
// O CONFLITO é verificado em reservas com status 'Pendente' OU 'Concluída'.
// =========================================================
$sql_conflito = "
    SELECT id FROM reservas 
    WHERE carro_id = ? 
    AND (
        data_devolucao >= ? AND data_retirada <= ? 
    )
    -- Importante: Não checamos status, pois até mesmo um 'Pendente' bloqueia o carro.
    LIMIT 1 
";

$stmt_conflito = $conn->prepare($sql_conflito);
$stmt_conflito->bind_param("iss", $carro_id, $data_retirada, $data_devolucao); 
$stmt_conflito->execute();
$result_conflito = $stmt_conflito->get_result();

if ($result_conflito->num_rows > 0) {
    // CONFLITO ENCONTRADO
    http_response_code(409); 
    echo json_encode(array("message" => "O carro já possui uma reserva (pendente ou confirmada) e está indisponível para este período. Por favor, ajuste as datas."));
    $stmt_conflito->close();
    $conn->close();
    exit;
}
$stmt_conflito->close();


// 4. INSERÇÃO DA RESERVA (COM STATUS 'Pendente')
// =========================================================
try {
    $nome_cliente = $conn->real_escape_string(trim($data->client_name));
    $email_cliente = $conn->real_escape_string(trim($data->client_email));
    $status_inicial = 'Pendente'; // NOVO: Define o status inicial

    $stmt = $conn->prepare("INSERT INTO reservas (carro_id, nome_cliente, email_cliente, data_retirada, data_devolucao, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssss", // i, s, s, s, s, s
        $carro_id, 
        $nome_cliente, 
        $email_cliente, 
        $data_retirada, 
        $data_devolucao,
        $status_inicial // NOVO CAMPO
    );

    if ($stmt->execute()) {
        $reservation_id = $stmt->insert_id;
        $stmt->close();
        
        http_response_code(201); // Created
        echo json_encode(array(
            "message" => "Reserva criada com status PENDENTE. Redirecionando para o pagamento.", 
            "reservation_id" => $reservation_id // NOVO: Retorna o ID da reserva
        ));
    } else {
        http_response_code(500);
        echo json_encode(array("message" => "Erro interno ao registrar reserva: " . $stmt->error));
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array("message" => "Erro fatal no servidor.")); 
} finally {
    if (isset($conn)) $conn->close();
}
?>