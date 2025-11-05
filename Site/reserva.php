<?php
// ARQUIVO: reserva.php (Corrigido para garantir que DATETIME completo seja salvo)

include 'db_connect.php'; 
session_start(); 

// Variáveis para pré-preenchimento
$data_retirada_pre = $_GET['retirada'] ?? '';
$horario_retirada_pre = $_GET['horario_retirada'] ?? '';
$data_devolucao_pre = $_GET['devolucao'] ?? '';
$horario_devolucao_pre = $_GET['horario_devolucao'] ?? '';
$carro_id = $_GET['carro_id'] ?? null;
$erro = '';

// --- 1. BUSCA DADOS DO CARRO ---
$carro = null;
if ($carro_id) {
    $sql_carro = "SELECT id, modelo, preco, url_imagem FROM carros WHERE id = ?";
    $stmt = $conn->prepare($sql_carro);
    $stmt->bind_param("i", $carro_id);
    $stmt->execute();
    $result_carro = $stmt->get_result();
    $carro = $result_carro->fetch_assoc();
    $stmt->close();

    if (!$carro) {
        $erro = "Carro não encontrado.";
    }
} else {
    $erro = "ID do carro não fornecido. Por favor, selecione um carro na frota.";
}


// --- 2. PROCESSAMENTO DO FORMULÁRIO (Criação da Reserva) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $carro) {
    
    // Captura dos dados do formulário
    $nome_cliente = trim($_POST['nome_completo'] ?? '');
    $email_cliente = trim($_POST['email'] ?? '');
    
    // As datas e horários vêm dos campos hidden
    $data_retirada_post = trim($_POST['data_retirada'] ?? '');
    $horario_retirada_post = trim($_POST['horario_retirada'] ?? ''); 
    $data_devolucao_post = trim($_POST['data_devolucao'] ?? '');
    $horario_devolucao_post = trim($_POST['horario_devolucao'] ?? ''); 
    
    $carro_id_post = $_POST['carro_id'] ?? $carro_id; 

    if (empty($nome_cliente) || empty($email_cliente) || empty($data_retirada_post) || empty($data_devolucao_post)) {
        $erro = "Por favor, preencha todos os campos obrigatórios.";
    } else {
        
        // Formato esperado das variáveis de entrada (Ex: 29/10/2025 13:30)
        $formato_entrada = 'd/m/Y H:i';
        
        $retirada_completa = "{$data_retirada_post} {$horario_retirada_post}";
        $devolucao_completa = "{$data_devolucao_post} {$horario_devolucao_post}";

        $data_retirada_obj = DateTime::createFromFormat($formato_entrada, $retirada_completa);
        $data_devolucao_obj = DateTime::createFromFormat($formato_entrada, $devolucao_completa);
        
        if (!$data_retirada_obj || !$data_devolucao_obj) {
            $erro = "Erro de formato de data/hora. Por favor, volte e tente novamente.";
        } else if ($data_devolucao_obj <= $data_retirada_obj) {
            $erro = "A data e hora de devolução devem ser posteriores à de retirada.";
        } else {
            
            // Cálculo do número de diárias (Ceiling para garantir 1 dia se for menos de 24h)
            $diff_interval = $data_retirada_obj->diff($data_devolucao_obj);
            $diferenca_em_horas = $diff_interval->h + ($diff_interval->days * 24);
            $dias = ceil($diferenca_em_horas / 24);

            $preco_diaria = (float)$carro['preco'];
            $total_a_pagar = $preco_diaria * $dias; // Este é o valor_total BASE (sem opcionais)

            // --- OTIMIZAÇÃO CRÍTICA: Formato de Data/Hora completo para inserção no MySQL (Y-m-d H:i:s) ---
            $data_retirada_sql = $data_retirada_obj->format('Y-m-d H:i:s');
            $data_devolucao_sql = $data_devolucao_obj->format('Y-m-d H:i:s');
            
            
            // --- INSERÇÃO NO BANCO DE DADOS (Status 'Pendente') ---
            // A consulta foi simplificada para usar apenas as colunas DATETIME
            $sql_insert = "INSERT INTO reservas 
            (carro_id, nome_cliente, email_cliente, data_retirada, data_devolucao, condutor_jovem, cadeira_bebe, bebe_conforto, valor_total, status) 
            VALUES (?, ?, ?, ?, ?, 0, 0, 0, ?, 'Pendente')"; 
            
            $stmt_insert = $conn->prepare($sql_insert);
            if ($stmt_insert) {
                
                // Tipos: i (carro_id), s (nome), s (email), s (retirada_datetime), s (devolucao_datetime), d (valor_total)
                $stmt_insert->bind_param("issssd", 
                    $carro_id_post, 
                    $nome_cliente, 
                    $email_cliente, 
                    $data_retirada_sql, // O valor completo com hora e data
                    $data_devolucao_sql, // O valor completo com hora e data
                    $total_a_pagar 
                );
                
                if ($stmt_insert->execute()) {
                    $reserva_id = $conn->insert_id; // Captura o ID da reserva criada

                    // Redireciona para a página de pagamento passando o ID
                    header("Location: pagamento.php?reserva_id={$reserva_id}");
                    exit();
                } else {
                    $erro = "Erro ao criar reserva: " . $conn->error;
                }
                $stmt_insert->close();
            } else {
                $erro = "Erro na preparação do SQL de inserção.";
            }
        }
    }
}

$conn->close();

function formatPrice($price) {
    return 'R$ ' . number_format((float)$price, 2, ',', '.');
}

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservar Carro - <?php echo htmlspecialchars($carro['modelo'] ?? 'Carro'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background-color: #f4f7f6; }
        .card { max-width: 600px; margin: 50px auto; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
        .card-header { background-color: #007bff; color: white; border-radius: 15px 15px 0 0; }
        .price-box { background-color: #e9ecef; padding: 15px; border-radius: 8px; font-size: 1.1rem; }
    </style>
</head>
<body>

<div class="card">
    <div class="card-header text-center py-3">
        <h3 class="mb-0">Reservar Carro</h3>
    </div>
    <div class="card-body p-4">

        <?php if ($erro): ?>
            <div class="alert alert-danger text-center"><i class="bi bi-x-octagon-fill me-2"></i><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>

        <?php if ($carro): ?>
            <h4 class="mb-4">Detalhes do Carro: <?php echo htmlspecialchars($carro['modelo']); ?></h4>
            <div class="price-box mb-4 text-center">
                <strong>Preço por dia:</strong> <span class="text-primary fs-5"><?php echo formatPrice($carro['preco']); ?></span>
            </div>

            <form method="POST" action="reserva.php?carro_id=<?php echo $carro_id; ?>">
                
                <input type="hidden" name="carro_id" value="<?php echo $carro_id; ?>">
                <input type="hidden" name="data_retirada" value="<?php echo htmlspecialchars($data_retirada_pre); ?>">
                <input type="hidden" name="horario_retirada" value="<?php echo htmlspecialchars($horario_retirada_pre); ?>">
                <input type="hidden" name="data_devolucao" value="<?php echo htmlspecialchars($data_devolucao_pre); ?>">
                <input type="hidden" name="horario_devolucao" value="<?php echo htmlspecialchars($horario_devolucao_pre); ?>">
                
                <h5 class="mt-4 mb-3 text-secondary">Informações de Contato</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="nome_completo" class="form-label">Nome Completo</label>
                        <input type="text" class="form-control" id="nome_completo" name="nome_completo" required value="<?php echo htmlspecialchars($_POST['nome_completo'] ?? ''); ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">E-mail</label>
                        <input type="email" class="form-control" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>
                </div>

                <h5 class="mt-4 mb-3 text-secondary">Datas da Locação</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="data_retirada_display" class="form-label">Data de Retirada</label>
                        <input type="text" class="form-control" id="data_retirada_display" required 
                            value="<?php echo htmlspecialchars($data_retirada_pre . ' ' . $horario_retirada_pre); ?>" readonly disabled>
                    </div>
                    <div class="col-md-6">
                        <label for="data_devolucao_display" class="form-label">Data de Devolução</label>
                        <input type="text" class="form-control" id="data_devolucao_display" required 
                            value="<?php echo htmlspecialchars($data_devolucao_pre . ' ' . $horario_devolucao_pre); ?>" readonly disabled>
                    </div>
                    <p class="text-muted small mt-2">
                        <i class="bi bi-info-circle-fill me-1"></i> Certifique-se de que as datas e horas estão corretas.
                    </p>
                </div>
                

                <div class="d-grid gap-2 mt-4">
                    <button type="submit" class="btn btn-success btn-lg"><i class="bi bi-bag-fill me-2"></i>Criar Reserva e Ir para Pagamento</button>
                    <a href="frota.php" class="btn btn-secondary btn-sm">Voltar para a Frota</a>
                </div>
            </form>
        <?php else: ?>
            <div class="alert alert-warning text-center">Não foi possível carregar os detalhes do carro. Por favor, volte para a frota e tente novamente.</div>
            <div class="d-grid mt-3">
                <a href="frota.php" class="btn btn-primary btn-lg">Ir para Frota</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>