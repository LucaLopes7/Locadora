<?php
// ARQUIVO: reservas_admin.php (Painel Admin - COMPLETO, Corrigido com Transação e Hora)

include 'db_connect.php'; 
include 'protege.php'; // Incluído para segurança

// --- 1. FUNÇÕES AUXILIARES ---

// Função para exibir os opcionais com badges
function displayAdicionais($reserva) {
    $adicionais = [];

    if (isset($reserva['condutor_jovem']) && $reserva['condutor_jovem'] == 1) {
        $adicionais[] = 'Condutor Jovem (18-20)';
    }

    if (isset($reserva['cadeira_bebe']) && $reserva['cadeira_bebe'] == 1) {
        $adicionais[] = 'Cadeira de Bebê';
    }

    if (isset($reserva['bebe_conforto']) && $reserva['bebe_conforto'] == 1) { 
        $adicionais[] = 'Bebê Conforto'; 
    }

    if (empty($adicionais)) {
        return '<span class="badge bg-secondary">Nenhum</span>';
    }

    // Retorna a Lista de itens adicionais com estilo para garantir que fiquem na mesma linha
    return '<div style="white-space: nowrap; overflow-x: auto; display: inline-block; max-width: 100%;">' . 
        '<span class="badge bg-info me-1">' . 
        implode('</span><span class="badge bg-info me-1">', $adicionais) . 
        '</span>' . 
        '</div>'; 
}

// --- 2. TRATAMENTO DE AÇÕES (CANCELAR/REMOVER/DEVOLVER) ---

$mensagem_sucesso = '';
$mensagem_erro = '';

if (isset($_GET['action']) && isset($_GET['id'])) {
    $reserva_id_action = $_GET['id'];
    $action = $_GET['action'];
    $allowed_actions = ['cancelar', 'remover_bd', 'devolver'];

    if (in_array($action, $allowed_actions) && is_numeric($reserva_id_action)) {
        
        if ($action === 'cancelar') {
            // Lógica de CANCELAR (apenas UPDATE de status)
            $sql = "UPDATE reservas SET status = 'Cancelada' WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $reserva_id_action);
            if ($stmt->execute()) {
                $mensagem_sucesso = "Reserva ID {$reserva_id_action} cancelada com sucesso. O carro NÃO foi devolvido ao estoque automaticamente.";
            } else {
                $mensagem_erro = "Erro ao cancelar reserva: " . $conn->error;
            }
            $stmt->close();
        
        } elseif ($action === 'remover_bd') {
            // Lógica de REMOVER PERMANENTEMENTE (APENAS delete, sem liberar carro!)
            // Esta ação só deve ser usada para limpar o DB de lixos.
            $sql = "DELETE FROM reservas WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $reserva_id_action);
            if ($stmt->execute()) {
                $mensagem_sucesso = "Reserva ID {$reserva_id_action} removida permanentemente do banco de dados. Verifique manualmente se o carro foi liberado.";
            } else {
                $mensagem_erro = "Erro ao remover reserva: " . $conn->error;
            }
            $stmt->close();

        } elseif ($action === 'devolver') {
            
            // --- AÇÃO CRÍTICA: DEVOLUÇÃO COM TRANSAÇÃO ---
            $carro_id_para_liberar = null;
            
            // 1. Inicia a transação
            $conn->begin_transaction();
            $sucesso_transacao = false;

            try {
                // A. Busca o carro_id
                $sql_carro = "SELECT carro_id FROM reservas WHERE id = ?";
                $stmt_carro = $conn->prepare($sql_carro);
                $stmt_carro->bind_param("i", $reserva_id_action);
                $stmt_carro->execute();
                $result_carro = $stmt_carro->get_result();
                
                if ($row = $result_carro->fetch_assoc()) {
                    $carro_id_para_liberar = $row['carro_id'];
                } else {
                    throw new Exception("Carro não encontrado na reserva ID: {$reserva_id_action}");
                }
                $stmt_carro->close();

                // B. Deleta a reserva (Devolução)
                $sql_delete = "DELETE FROM reservas WHERE id = ?";
                $stmt_delete = $conn->prepare($sql_delete);
                $stmt_delete->bind_param("i", $reserva_id_action);
                if (!$stmt_delete->execute()) {
                    throw new Exception("Falha ao deletar reserva.");
                }
                $stmt_delete->close();
                
                // C. Libera o carro (disponivel = 1)
                $sql_update_carro = "UPDATE carros SET disponivel = 1 WHERE id = ?";
                $stmt_update_carro = $conn->prepare($sql_update_carro);
                $stmt_update_carro->bind_param("i", $carro_id_para_liberar);
                if (!$stmt_update_carro->execute()) {
                    throw new Exception("Falha ao liberar o carro.");
                }
                $stmt_update_carro->close();

                // D. Confirma (Commit) a transação
                $conn->commit();
                $mensagem_sucesso = "Devolução concluída! Reserva ID {$reserva_id_action} deletada e Carro ID {$carro_id_para_liberar} liberado para aluguel.";
                $sucesso_transacao = true;

            } catch (Exception $e) {
                // Em caso de falha, desfaz (Rollback)
                $conn->rollback();
                $mensagem_erro = "Erro na Devolução (Transação Desfeita): " . $e->getMessage() . ". Nenhuma alteração foi feita.";
            }
            // --- FIM DA TRANSAÇÃO ---
        }
    }
    
    // Redireciona para limpar os parâmetros da URL
    $redirect_url = "reservas_admin.php";
    if (!empty($mensagem_sucesso)) {
        $redirect_url .= "?sucesso=" . urlencode($mensagem_sucesso);
    } elseif (!empty($mensagem_erro)) {
        $redirect_url .= "?erro=" . urlencode($mensagem_erro);
    }
    header("Location: " . $redirect_url);
    exit();
}

// Exibe mensagem de sucesso/erro se vier da ação
if (isset($_GET['sucesso']) && $_GET['sucesso'] !== '') {
    $mensagem_sucesso = htmlspecialchars($_GET['sucesso']);
}
if (isset($_GET['erro']) && $_GET['erro'] !== '') {
    $mensagem_erro = htmlspecialchars($_GET['erro']);
}


// --- 3. FILTROS E BUSCA ---

$filtro_status = $_GET['filtro_status'] ?? 'Todos';
$termo_busca = trim($_GET['busca'] ?? '');

$where_sql = " WHERE 1=1 ";
$bind_params = [];
$bind_types = '';

// Filtro por Status
if ($filtro_status !== 'Todos') {
    $where_sql .= " AND r.status = ? ";
    $bind_types .= 's';
    $bind_params[] = $filtro_status;
}

// Filtro por Termo de Busca (Nome, Email ou Modelo)
if (!empty($termo_busca)) {
    $termo_busca_like = "%" . $termo_busca . "%";
    $where_sql .= " AND (r.nome_cliente LIKE ? OR r.email_cliente LIKE ? OR c.modelo LIKE ?) ";
    $bind_types .= 'sss';
    $bind_params[] = $termo_busca_like;
    $bind_params[] = $termo_busca_like;
    $bind_params[] = $termo_busca_like;
}


// --- 4. CONSULTA DAS RESERVAS ---

$reservas = [];

$sql = "SELECT
    r.id, r.nome_cliente, r.email_cliente, r.data_retirada, r.data_devolucao, r.status,
    c.modelo, c.preco,
    r.condutor_jovem,
    r.cadeira_bebe,
    r.bebe_conforto, 
    r.valor_total
    FROM reservas r
    JOIN carros c ON r.carro_id = c.id
    {$where_sql}
    ORDER BY r.data_retirada DESC";

$stmt = $conn->prepare($sql);

if ($stmt) {
    if (!empty($bind_params)) {
        // Cria uma lista de referências para o bind_param
        $bind_refs = array_merge([$bind_types], $bind_params);
        $stmt->bind_param(...$bind_refs);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $reservas[] = $row;
    }
    $stmt->close();
} else {
    $mensagem_erro = "Erro na preparação da consulta: " . $conn->error;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciamento de Reservas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .admin-container { 
            max-width: 1200px; 
            margin: 50px auto; 
            padding: 30px;
            background-color: white; 
            border-radius: 10px; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        h2 { border-bottom: 2px solid #007bff; padding-bottom: 10px; margin-bottom: 20px; }
        .table-reservas th { background-color: #007bff; color: white; }
        
        /* Estilos de Status */
        .status-badge {
            font-size: 0.85em;
            font-weight: bold;
            padding: .3em .6em;
            border-radius: .3rem;
        }
        .status-Confirmada { background-color: #28a745; color: white; }
        .status-Pendente { background-color: #ffc107; color: #343a40; }
        .status-Cancelada { background-color: #dc3545; color: white; }
        
        /* Estilos de Ações */
        .btn-action { margin: 2px; }
        .badge { white-space: nowrap; } /* Garante que os badges na tabela não quebrem */
    </style>
</head>
<body>

<div class="admin-container">
    <h2 class="text-center mb-4">Gerenciamento de Reservas</h2>

    <div class="d-flex justify-content-center mb-4">
        <a href="admin.php" class="btn btn-primary me-2"><i class="bi bi-car-front-fill me-1"></i> Gerenciar Frota</a>
        <a href="#" class="btn btn-danger disabled me-2"><i class="bi bi-calendar-check-fill me-1"></i> Gerenciar Reservas</a>
        <a href="logout.php" class="btn btn-secondary"><i class="bi bi-box-arrow-right me-1"></i> Sair do Painel Admin</a>
    </div>

    <?php if (!empty($mensagem_sucesso)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> <?php echo $mensagem_sucesso; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($mensagem_erro)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-x-octagon-fill me-2"></i> <?php echo $mensagem_erro; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <form method="GET" class="mb-4 p-3 border rounded bg-light">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="filtro_status" class="form-label">Filtrar Status:</label>
                <select name="filtro_status" id="filtro_status" class="form-select">
                    <option value="Todos" <?php if ($filtro_status == 'Todos') echo 'selected'; ?>>Todos</option>
                    <option value="Pendente" <?php if ($filtro_status == 'Pendente') echo 'selected'; ?>>Pendente</option>
                    <option value="Confirmada" <?php if ($filtro_status == 'Confirmada') echo 'selected'; ?>>Confirmada</option>
                    <option value="Cancelada" <?php if ($filtro_status == 'Cancelada') echo 'selected'; ?>>Cancelada</option>
                </select>
            </div>
            <div class="col-md-5">
                <label for="busca" class="form-label">Buscar (Nome, Email ou Modelo):</label>
                <input type="text" name="busca" id="busca" class="form-control" placeholder="Digite o termo de busca" value="<?php echo htmlspecialchars($termo_busca); ?>">
            </div>
            <div class="col-md-4 d-flex">
                <button type="submit" class="btn btn-primary me-2 w-50"><i class="bi bi-search me-1"></i> Buscar</button>
                <a href="reservas_admin.php" class="btn btn-secondary w-50"><i class="bi bi-x-circle-fill me-1"></i> Limpar Filtro</a>
            </div>
        </div>
    </form>


    <div class="table-responsive">
        <table class="table table-bordered table-striped table-hover table-reservas align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Carro</th>
                    <th>Cliente</th>
                    <th>Período</th>
                    <th>Opcionais</th>
                    <th>Dias/Total</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($reservas)): ?>
                    <?php foreach ($reservas as $reserva): 
                        // --- CORREÇÃO DA HORA E CÁLCULO DE DIAS ---
                        $data_inicio = new DateTime($reserva['data_retirada']);
                        $data_fim = new DateTime($reserva['data_devolucao']);
                        
                        $intervalo = $data_inicio->diff($data_fim);
                        $dias = $intervalo->days; // Calcula apenas dias completos
                        
                        // Formatação correta com hora e minuto (H:i)
                        $data_retirada_formatada = $data_inicio->format('d/m/Y H:i');
                        $data_devolucao_formatada = $data_fim->format('d/m/Y H:i');
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($reserva['id']); ?></td>
                            <td><?php echo htmlspecialchars($reserva['modelo']); ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($reserva['nome_cliente']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($reserva['email_cliente']); ?></small>
                            </td>
                            <td>
                                Retirada: <?php echo $data_retirada_formatada; ?><br>
                                Devolução: <?php echo $data_devolucao_formatada; ?>
                            </td>
                            <td>
                                <?php echo displayAdicionais($reserva); ?>
                            </td>
                            <td>
                                <?php echo $dias; ?> dias<br>
                                <strong><?php echo 'R$ ' . number_format($reserva['valor_total'], 2, ',', '.'); ?></strong>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo htmlspecialchars($reserva['status']); ?>">
                                    <?php echo htmlspecialchars($reserva['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($reserva['status'] !== 'Cancelada'): ?>
                                    <a href="reservas_admin.php?action=devolver&id=<?php echo htmlspecialchars($reserva['id']); ?>" 
                                    class="btn btn-sm btn-success btn-action" 
                                    onclick="return confirm('TEM CERTEZA QUE DESEJA CONCLUIR A DEVOLUÇÃO da reserva #<?php echo htmlspecialchars($reserva['id']); ?>? Isso irá DELETAR a reserva e LIBERAR o carro no estoque.')">
                                        <i class="bi bi-arrow-return-left me-1"></i> Devolver
                                    </a>

                                    <a href="reservas_admin.php?action=cancelar&id=<?php echo htmlspecialchars($reserva['id']); ?>" 
                                    class="btn btn-sm btn-warning btn-action" 
                                    onclick="return confirm('Tem certeza que deseja CANCELAR a reserva #<?php echo htmlspecialchars($reserva['id']); ?>? Isso a manterá no DB, mas mudará o status.')">
                                        <i class="bi bi-x-octagon me-1"></i> Cancelar
                                    </a>
                                <?php endif; ?>
                                
                                <a href="reservas_admin.php?action=remover_bd&id=<?php echo htmlspecialchars($reserva['id']); ?>" 
                                class="btn btn-sm btn-danger btn-action" 
                                onclick="return confirm('AVISO: Tem certeza que deseja REMOVER a reserva #<?php echo htmlspecialchars($reserva['id']); ?> PERMANENTEMENTE do banco de dados?')">
                                    <i class="bi bi-trash me-1"></i> Remover BD
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center p-4">Nenhuma reserva encontrada com os filtros atuais.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>