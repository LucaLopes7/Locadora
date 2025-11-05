<?php
// ARQUIVO: processar_pagamento.php (Design Premium e Refinado)

include 'db_connect.php'; 
session_start();

$reserva_id = null;
$total_final_exibicao = 'R$ 0,00';
$status_processamento = ''; // 'sucesso' ou 'erro'
$mensagem_processamento = '';
$mensagem_detalhe = '';

// --- 0. PREPARAÇÃO DA MENSAGEM DE EXIBIÇÃO ---

// Verifica se o resultado do processamento está na URL (após um redirecionamento interno)
if (isset($_GET['status'])) {
    $status_processamento = $_GET['status'];
    $reserva_id = $_GET['reserva_id'] ?? null;
    $total_final_url = $_GET['total'] ?? 0.00;
    $total_final_exibicao = 'R$ ' . number_format($total_final_url, 2, ',', '.');
    
    if ($status_processamento == 'sucesso') {
        // Mensagem sem focar no ID
        $mensagem_processamento = "Seu pagamento de **{$total_final_exibicao}** foi aprovado.";
        $mensagem_detalhe = "Um e-mail de confirmação com todos os detalhes da reserva e retirada foi enviado para você. Agradecemos a confiança!";
        
        unset($_SESSION['sucesso_reserva']); 

    } else {
        $mensagem_processamento = $_SESSION['erro_pagamento'] ?? "O pagamento foi recusado ou falhou.";
        $mensagem_detalhe = "Houve um problema ao processar seu pagamento. Por favor, verifique seus dados e tente novamente ou utilize outro cartão.";
        unset($_SESSION['erro_pagamento']); 
    }
}


// --- 1. PROCESSAMENTO DE FORMULÁRIO (Somente se for um POST) ---

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Captura dos dados (mantidos da versão anterior)
    $reserva_id_post = $_POST['reserva_id'] ?? null;
    $total_final = $_POST['total_final'] ?? 0.00; 
    $numero_cartao = $_POST['numero_cartao'] ?? '';
    $validade = $_POST['validade'] ?? '';
    $cvc = $_POST['cvc'] ?? '';
    $condutor_jovem = $_POST['condutor_jovem_selecionado'] ?? 0;
    $cadeira_bebe = $_POST['cadeira_bebe_selecionada'] ?? 0;
    $bebe_conforto = $_POST['bebe_conforto_selecionado'] ?? 0;

    // 1. VALIDAÇÃO SIMPLES
    if (!$reserva_id_post || (float)$total_final <= 0) {
        $_SESSION['erro_pagamento'] = "Dados de reserva inválidos ou ausentes.";
        header("Location: pagamento.php?reserva_id={$reserva_id_post}");
        exit();
    }
    if (empty($numero_cartao) || empty($validade) || empty($cvc)) {
        $_SESSION['erro_pagamento'] = "Falha no Pagamento: Por favor, preencha todos os dados do cartão.";
        header("Location: pagamento.php?reserva_id={$reserva_id_post}");
        exit();
    }
    
    // 2. SIMULAÇÃO DE PAGAMENTO E UPDATE NO DB
    $pagamento_sucesso = true; 
    
    if ($pagamento_sucesso) {
        $valor_final_db = (float)$total_final;

        // A query de UPDATE (mantida para garantir a funcionalidade)
        $sql_update = "
            UPDATE reservas 
            SET 
                condutor_jovem = ?, 
                cadeira_bebe = ?, 
                bebe_conforto = ?, 
                valor_total = ?, 
                status = 'Confirmada' 
            WHERE id = ? AND status = 'Pendente'
        ";

        $stmt_update = $conn->prepare($sql_update);
        
        if ($stmt_update) {
            $stmt_update->bind_param("iiidi", 
                $condutor_jovem, 
                $cadeira_bebe, 
                $bebe_conforto, 
                $valor_final_db, 
                $reserva_id_post
            );

            if ($stmt_update->execute()) {
                $stmt_update->close();
                $conn->close();
                
                // Redireciona para exibir o resultado SUCESSO na mesma página
                header("Location: processar_pagamento.php?status=sucesso&reserva_id={$reserva_id_post}&total={$valor_final_db}"); 
                exit();

            } else {
                $_SESSION['erro_pagamento'] = "Falha interna ao confirmar a reserva no sistema. Erro: " . $conn->error;
            }
            $stmt_update->close();
        } else {
            $_SESSION['erro_pagamento'] = "Falha na preparação da query de atualização.";
        }
    } 
    
    // Se o pagamento falhou ou o update falhou, volta para o pagamento.php
    $conn->close();
    header("Location: pagamento.php?reserva_id={$reserva_id_post}");
    exit();
}


$conn->close(); 
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resultado da Reserva</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        /* Cores e Fundo */
        body { background-color: #f0f4f8; /* Fundo mais claro e suave */ }
        .main-card { 
            max-width: 550px; 
            margin: 80px auto; 
            border-radius: 20px; /* Borda mais suave */
            box-shadow: 0 10px 40px rgba(0,0,0,0.15); /* Sombra mais profunda */
            background-color: white; 
            padding: 40px; 
            border-top: 5px solid var(--main-color, #007bff); /* Linha de destaque */
        }
        
        /* Headers e Status */
        .status-header { 
            padding: 25px; 
            border-radius: 15px; 
            margin-bottom: 25px;
            font-size: 1.6rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .status-header i {
            font-size: 2rem;
            margin-right: 15px;
        }
        
        /* Sucesso */
        .success-bg { 
            background-color: #e6ffed; /* Verde muito suave */
            color: #1e7e34; /* Verde escuro */
            border: 1px solid #c8e6c9;
        }
        /* Erro */
        .error-bg { 
            background-color: #ffebe6; /* Vermelho muito suave */
            color: #cc0000; /* Vermelho escuro */
            border: 1px solid #f5c6cb;
        }

        /* Botões personalizados */
        .btn-primary {
            background-color: #007bff;
            border-color: #007bff;
            font-weight: bold;
            transition: background-color 0.3s;
        }
        .btn-primary:hover {
            background-color: #0056b3;
            border-color: #004085;
        }
        .btn-warning {
            background-color: #ffc107;
            border-color: #ffc107;
            color: #343a40;
            font-weight: bold;
        }
        .btn-warning:hover {
            background-color: #e0a800;
            border-color: #d39e00;
        }

        /* Destaque do Valor Pago */
        .value-highlight {
            font-size: 2rem;
            font-weight: 900;
            color: #dc3545; /* Vermelho de destaque */
            margin-top: 10px;
            display: block;
        }

        /* Detalhes */
        .text-muted-detail {
            color: #6c757d !important;
            line-height: 1.6;
        }
    </style>
</head>
<body>

<div class="main-card text-center">
    
    <?php if ($status_processamento === 'sucesso'): ?>
        
        <div class="status-header success-bg">
            <i class="bi bi-check-circle-fill"></i> Reserva Confirmada!
        </div>
        
        <p class="lead fw-normal text-dark">
            Seu pagamento no valor de:
            <span class="value-highlight"><?php echo $total_final_exibicao; ?></span>
            foi aprovado com sucesso!
        </p>
        
        <p class="text-muted-detail mb-5">
            <?php echo $mensagem_detalhe; ?>
        </p>
        
        <hr class="mt-4 mb-4">
        
        <a href="frota.php" class="btn btn-primary btn-lg w-100 shadow-sm"><i class="bi bi-car-fill me-2"></i> Voltar à Frota</a>
        
        <p class="text-sm-start text-muted small mt-3 mb-0">
        </p>
    
    <?php elseif ($status_processamento === 'erro'): ?>
        
        <div class="status-header error-bg">
            <i class="bi bi-exclamation-octagon-fill"></i> Falha no Pagamento
        </div>
        
        <p class="lead fw-normal text-dark"><?php echo htmlspecialchars($mensagem_processamento); ?></p>
        
        <p class="text-muted-detail mb-5">
            <?php echo $mensagem_detalhe; ?>
        </p>
        
        <hr class="mt-4 mb-4">
        <a href="pagamento.php?reserva_id=<?php echo htmlspecialchars($reserva_id); ?>" class="btn btn-warning btn-lg w-100 shadow-sm"><i class="bi bi-arrow-left-circle-fill me-2"></i> Tentar Novamente</a>

    <?php else: ?>
        
        <div class="status-header error-bg">
            <i class="bi bi-question-circle-fill"></i> Acesso Inválido
        </div>
        <p class="fs-5 text-muted">Esta página não deve ser acessada diretamente. Por favor, inicie uma nova reserva.</p>
        <hr>
        <a href="frota.php" class="btn btn-primary btn-lg w-100">Ir para a Frota</a>
    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>