<?php
// ARQUIVO: admin.php (Gerenciamento da Frota - AGORA COM EDIÇÃO)

// Inclua a conexão e a sessão de admin
include 'db_connect.php'; 
include 'protege.php';
// Assumindo que você tem uma lógica de autenticação básica:
// session_start();
// if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
//     header("Location: login.php");
//     exit;
// }

$message = '';
$message_type = ''; // 'success' ou 'danger'

// --- LÓGICA DE AÇÕES (POST) ---

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $conn->begin_transaction(); // Inicia transação para segurança

    try {
        // --- 1. Ação Adicionar Carro ---
        if ($_POST['action'] === 'adicionar_carro') {
            $modelo = trim($_POST['modelo']);
            $categoria = trim($_POST['categoria']);
            $preco = (float)$_POST['preco'];
            $url_imagem = trim($_POST['url_imagem']); 
            
            if (empty($modelo) || empty($categoria) || empty($url_imagem)) {
                throw new Exception("Preencha todos os campos obrigatórios para adicionar o carro.");
            }

            $sql = "INSERT INTO carros (modelo, categoria, preco, url_imagem, disponivel) VALUES (?, ?, ?, ?, 1)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssds", $modelo, $categoria, $preco, $url_imagem); 
            $stmt->execute();
            $stmt->close();
            $message = "Carro adicionado com sucesso!";
            $message_type = 'success';
        } 
        
        // --- 2. Ação Editar Carro (NOVO) ---
elseif ($_POST['action'] === 'editar_carro') {
    $carro_id = $_POST['carro_id'];
    $modelo = trim($_POST['modelo']);
    $categoria = trim($_POST['categoria']);
    $preco = (float)$_POST['preco'];
    $url_imagem = trim($_POST['url_imagem']); 
    // NOVO: Captura o status de disponibilidade
    $disponivel = isset($_POST['disponivel']) ? 1 : 0; // Checkbox

    if (empty($modelo) || empty($categoria) || empty($url_imagem)) {
        throw new Exception("ERRO: Todos os campos devem ser preenchidos para a edição.");
    }

    // Adiciona 'disponivel' ao UPDATE
    $sql = "UPDATE carros SET modelo = ?, categoria = ?, preco = ?, url_imagem = ?, disponivel = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssdsii", $modelo, $categoria, $preco, $url_imagem, $disponivel, $carro_id);
    $stmt->execute();
    $stmt->close();
    $message = "Carro ID $carro_id atualizado com sucesso!";
    $message_type = 'success';
}

        // --- 3. Ação Alternar Status (Disponível/Alugado) ---
        elseif (isset($_POST['carro_id']) && ($_POST['action'] === 'marcar_alugado' || $_POST['action'] === 'marcar_disponivel')) {
            $carro_id = $_POST['carro_id'];
            $new_status = ($_POST['action'] === 'marcar_alugado') ? 0 : 1;
            
            $sql = "UPDATE carros SET disponivel = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $new_status, $carro_id);
            $stmt->execute();
            $stmt->close();
            
            $status_texto = ($new_status === 0) ? 'Alugado' : 'Disponível';
            $message = "Status do carro ID $carro_id alterado para '$status_texto'.";
            $message_type = 'success';
        }
        
        // --- 4. Ação Remover Carro ---
        elseif ($_POST['action'] === 'remover_carro') {
            $carro_id = $_POST['carro_id'];
            $sql = "DELETE FROM carros WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $carro_id);
            $stmt->execute();
            $stmt->close();
            $message = "Carro ID $carro_id removido do banco de dados.";
            $message_type = 'success';
        }
        
        $conn->commit(); // Confirma as alterações

    } catch (Exception $e) {
        $conn->rollback(); // Desfaz em caso de erro
        $message = "Erro na Transação: " . $e->getMessage();
        $message_type = 'danger';
    }
}

// --- LÓGICA PARA CARREGAR CARRO PARA EDIÇÃO (GET) ---
$carro_para_edicao = null;
if (isset($_GET['edit_id']) && is_numeric($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    $sql_edit = "SELECT id, modelo, categoria, preco, url_imagem, disponivel FROM carros WHERE id = ?";
    $stmt_edit = $conn->prepare($sql_edit);
    $stmt_edit->bind_param("i", $edit_id);
    $stmt_edit->execute();
    $result_edit = $stmt_edit->get_result();
    
    if ($result_edit->num_rows > 0) {
        $carro_para_edicao = $result_edit->fetch_assoc();
    }
    $stmt_edit->close();
}


// --- BUSCA TODOS OS CARROS PARA EXIBIÇÃO ---
$carros = [];
$sql_carros = "SELECT id, modelo, categoria, preco, disponivel FROM carros ORDER BY id ASC";
$result_carros = $conn->query($sql_carros);

if ($result_carros) {
    while ($carro = $result_carros->fetch_assoc()) {
        $carros[] = $carro;
    }
}

$conn->close();

function formatPrice($price) {
    return number_format((float)$price, 2, ',', '.');
}

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Admin - Gerenciar Frota</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .container { max-width: 900px; }
    </style>
</head>
<body>

    <div class="container my-5">
        <div class="card shadow-lg p-4">
            <h2 class="text-center mb-4">Painel de Gerenciamento da Frota</h2>

            <div class="d-flex justify-content-center mb-4">
                <a href="admin.php" class="btn btn-primary me-2">Gerenciar Frota</a>
                <a href="reservas_admin.php" class="btn btn-secondary me-2">Gerenciar Reservas</a>
                <a href="logout.php" class="btn btn-danger">Sair do Painel Admin</a>
            </div>
            
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo htmlspecialchars($message_type); ?> text-center" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if ($carro_para_edicao): ?>
                <div class="border p-4 mb-4 bg-warning-subtle rounded">
                    <h3 class="text-warning-emphasis">Editar Carro ID <?php echo htmlspecialchars($carro_para_edicao['id']); ?></h3>
                    <form method="POST" action="admin.php">
                        <input type="hidden" name="action" value="editar_carro">
                        <input type="hidden" name="carro_id" value="<?php echo htmlspecialchars($carro_para_edicao['id']); ?>">
                        
                        <div class="mb-3">
                            <label for="modelo_edit" class="form-label">Modelo:</label>
                            <input type="text" class="form-control" id="modelo_edit" name="modelo" value="<?php echo htmlspecialchars($carro_para_edicao['modelo']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="categoria_edit" class="form-label">Categoria:</label>
                            <input type="text" class="form-control" id="categoria_edit" name="categoria" value="<?php echo htmlspecialchars($carro_para_edicao['categoria']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="preco_edit" class="form-label">Preço por Dia (R$):</label>
                            <input type="number" step="0.01" class="form-control" id="preco_edit" name="preco" value="<?php echo htmlspecialchars($carro_para_edicao['preco']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="url_imagem_edit" class="form-label">URL da Imagem:</label>
                            <input type="text" class="form-control" id="url_imagem_edit" name="url_imagem" value="<?php echo htmlspecialchars($carro_para_edicao['url_imagem']); ?>" required>
                        </div>
                        
                        <button type="submit" class="btn btn-warning w-100">Salvar Alterações</button>
                        <a href="admin.php" class="btn btn-outline-secondary w-100 mt-2">Cancelar Edição</a>
                    </form>
                </div>
            <?php endif; ?>


            <div class="border p-4 mb-4 rounded <?php echo $carro_para_edicao ? 'd-none' : ''; ?>">
                <h3 class="text-success">Adicionar Novo Carro</h3>
                <form method="POST" action="admin.php">
                    <input type="hidden" name="action" value="adicionar_carro">
                    <div class="mb-3">
                        <label for="modelo" class="form-label">Modelo:</label>
                        <input type="text" class="form-control" id="modelo" name="modelo" required>
                    </div>
                    <div class="mb-3">
                        <label for="categoria" class="form-label">Categoria:</label>
                        <input type="text" class="form-control" id="categoria" name="categoria" required>
                    </div>
                    <div class="mb-3">
                        <label for="preco" class="form-label">Preço por Dia (R$):</label>
                        <input type="number" step="0.01" class="form-control" id="preco" name="preco" required>
                    </div>
                    <div class="mb-3">
                        <label for="url_imagem" class="form-label">URL da Imagem:</label>
                        <input type="text" class="form-control" id="url_imagem" name="url_imagem" value="https://via.placeholder.com/150" required>
                    </div>
                    
                    <button type="submit" class="btn btn-success w-100">Adicionar Carro</button>
                </form>
            </div>

<div class="mt-4">
                <h3 class="mb-3">Gerenciar Carros Existentes</h3>
                
                <?php if (empty($carros)): ?>
                    <div class="alert alert-info text-center">Nenhum carro cadastrado.</div>
                <?php endif; ?>

                <ul class="list-group">
                    <?php foreach ($carros as $carro): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div class="flex-grow-1 me-3">
                                <span class="fw-bold fs-5 me-2"><?php echo htmlspecialchars($carro['modelo']); ?></span> 
                                <span class="text-muted">(<?php echo htmlspecialchars($carro['categoria']); ?>)</span>
                                <span class="d-block text-primary">R$ <?php echo formatPrice($carro['preco']); ?>/dia</span>
                            </div>
                            
                            <div class="d-flex align-items-center flex-shrink-0">
                                <span class="badge bg-<?php echo $carro['disponivel'] ? 'success' : 'danger'; ?> me-3 py-2 px-3 fs-6">
                                    <?php echo $carro['disponivel'] ? 'DISPONÍVEL' : 'ALUGADO'; ?>
                                </span>
                                
                                <a href="admin.php?edit_id=<?php echo $carro['id']; ?>" class="btn btn-sm btn-info me-2">Editar</a>

                                <form method="POST" action="admin.php" class="d-inline me-2">
                                    <input type="hidden" name="carro_id" value="<?php echo htmlspecialchars($carro['id']); ?>">
                                    <input type="hidden" name="action" value="<?php echo $carro['disponivel'] ? 'marcar_alugado' : 'marcar_disponivel'; ?>">
                                    <button type="submit" class="btn btn-sm btn-<?php echo $carro['disponivel'] ? 'warning' : 'success'; ?>">
                                        <?php echo $carro['disponivel'] ? 'Marcar como Alugado' : 'Marcar como Disponível'; ?>
                                    </button>
                                </form>

                                <form method="POST" action="admin.php" class="d-inline" onsubmit="return confirm('Tem certeza que deseja remover o carro <?php echo htmlspecialchars($carro['modelo']); ?>?');">
                                    <input type="hidden" name="carro_id" value="<?php echo htmlspecialchars($carro['id']); ?>">
                                    <input type="hidden" name="action" value="remover_carro">
                                    <button type="submit" class="btn btn-sm btn-danger">Remover</button>
                                </form>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>