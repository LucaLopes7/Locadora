<?php
// ARQUIVO: frota.php (Página Principal com Pesquisa Dinâmica e Horários - USANDO <SELECT>)

include 'db_connect.php'; 
session_start(); 

// --- 1. CONFIGURAÇÃO DE HORÁRIOS FIXOS E LOCALIZAÇÃO ---
$cidade_fixa = "Porto Seguro/BA";
$cidade_pesquisa = $cidade_fixa; 

// Lista de horários permitidos (10:00 a 22:00, de 30 em 30 minutos)
$horarios_permitidos = [
    '10:00', '10:30', '11:00', '11:30', '12:00', '12:30', '13:00', '13:30',
    '14:00', '14:30', '15:00', '15:30', '16:00', '16:30', '17:00', '17:30',
    '18:00', '18:30', '19:00', '19:30', '20:00', '20:30', '21:00', '21:30', '22:00'
];

// --- 2. CAPTURA E VALIDAÇÃO DOS NOVOS CAMPOS DE PESQUISA ---
$data_retirada_pesquisa = $_GET['data_retirada'] ?? '';
$horario_retirada_pesquisa = $_GET['horario_retirada'] ?? '';
$data_devolucao_pesquisa = $_GET['data_devolucao'] ?? '';
// O horário de devolução é pego do campo hidden ou definido como o mesmo do de retirada
$horario_devolucao_pesquisa = $_GET['horario_devolucao'] ?? ''; 
$erro_pesquisa = '';

// Variáveis para a busca SQL
$data_retirada_completa_sql = null;
$data_devolucao_completa_sql = null;

// --- 3. VALIDAÇÃO COMPLETA DE DATA E HORA ---
$pesquisa_valida = false;

if (
    !empty($data_retirada_pesquisa) && 
    !empty($horario_retirada_pesquisa) && 
    !empty($data_devolucao_pesquisa) &&
    !empty($horario_devolucao_pesquisa) // Adicionado para garantir que o hidden foi preenchido
) {
    // 3.1. Tenta criar os objetos DateTime completos
    $formato_data = 'd/m/Y H:i';
    
    $retirada_str = "{$data_retirada_pesquisa} {$horario_retirada_pesquisa}";
    $devolucao_str = "{$data_devolucao_pesquisa} {$horario_devolucao_pesquisa}";

    $retirada_obj = DateTime::createFromFormat($formato_data, $retirada_str);
    $devolucao_obj = DateTime::createFromFormat($formato_data, $devolucao_str);
    
    // 3.2. Validação de Lógica
    if ($retirada_obj && $devolucao_obj) {
        $agora = new DateTime();

        if ($retirada_obj <= $agora) {
            $erro_pesquisa = "A data e hora de retirada devem ser futuras.";
        } else if ($devolucao_obj <= $retirada_obj) {
            $erro_pesquisa = "A data e hora de devolução devem ser posteriores à de retirada.";
        } else {
            // Sucesso na validação!
            // Para a busca SQL, convertemos para YYYY-MM-DD HH:MM:SS
            $data_retirada_completa_sql = $retirada_obj->format('Y-m-d H:i:s');
            $data_devolucao_completa_sql = $devolucao_obj->format('Y-m-d H:i:s');
            $pesquisa_valida = true;
        }
    } else {
        $erro_pesquisa = "Dados de Data/Horário inválidos. Verifique os campos.";
    }
} else if (
    !empty($data_retirada_pesquisa) || 
    !empty($horario_retirada_pesquisa) ||
    !empty($data_devolucao_pesquisa) ||
    !empty($horario_devolucao_pesquisa)
) {
    $erro_pesquisa = "Preencha todos os campos de Data e Horário para verificar a disponibilidade.";
}


// --- 4. BUSCA TODOS OS CARROS ---
$carros = [];
// NOTA: A busca é feita em todos os carros ATIVOS, e a disponibilidade é checada no loop abaixo.
$sql_carros = "SELECT id, modelo, categoria, preco, url_imagem, disponivel FROM carros WHERE disponivel = 1";
$result_carros = $conn->query($sql_carros);

if ($result_carros) {
    while ($carro = $result_carros->fetch_assoc()) {
        $carros[] = $carro;
    }
}

// --- 5. VERIFICA DISPONIBILIDADE (SE A PESQUISA FOR COMPLETA E VÁLIDA) ---
$carros_disponiveis = [];

if ($pesquisa_valida) {
    
    foreach ($carros as $carro) {
        $carro_id = $carro['id'];
        $carro['status_disponibilidade'] = 'Disponível'; 

        // CONSULTA DE CONFLITO 
        // A lógica de conflito usa as datas completas (com horário) no formato SQL
        $conflito_sql = "SELECT id FROM reservas 
                        WHERE carro_id = ? 
                        AND status IN ('Pendente', 'Confirmada') 
                        AND data_devolucao >= ? 
                        AND data_retirada <= ? 
                        LIMIT 1";

        $stmt_conflito = $conn->prepare($conflito_sql);
        // O data_retirada e data_devolucao no DB devem ter sido definidos como DATETIME ou incluir o horário
        $stmt_conflito->bind_param("iss", $carro_id, $data_retirada_completa_sql, $data_devolucao_completa_sql);
        $stmt_conflito->execute();
        $result_conflito = $stmt_conflito->get_result();

        if ($result_conflito->num_rows > 0) {
            $carro['status_disponibilidade'] = 'Reservado';
        }
        $stmt_conflito->close();
        $carros_disponiveis[] = $carro;
    }
} else {
    // Se a pesquisa não for válida, a frota não será exibida
    $carros_disponiveis = []; 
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
    <title>Sua Locadora - Frota Disponível</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <style>
        /* Cores: #004d99 (Marinho Principal), #007bff (Azul Secundário), #f8f9fa (Fundo Leve) */
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; }
        
        /* HEADER (Novo Design) */
        header { 
            background-color: #004d99; /* Azul Marinho mais escuro */
            color: white; 
            padding: 40px 0; /* Mais padding */
            margin-bottom: 0; 
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }
        header .display-5 {
            font-weight: 700;
        }
        header .lead {
            font-size: 1.15rem;
            color: #cce0ff; /* Azul claro para o texto secundário */
        }
        header a.btn {
            background-color: #007bff; /* Azul Secundário */
            border-color: #007bff;
            color: white;
            transition: background-color 0.2s;
        }
        header a.btn:hover {
            background-color: #0056b3;
            border-color: #0056b3;
        }
        
        /* SEARCH BOX (Caixa de Pesquisa) */
        .search-box { 
            background-color: white; 
            border-radius: 15px; 
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15); /* Sombra mais destacada */
            margin-top: -60px; /* Sobe mais para o header */
            position: relative;
            padding: 30px;
            z-index: 10;
        }
        .search-box h4 {
            font-weight: 600;
            color: #004d99 !important; /* Marinho */
        }
        .form-control, .form-select {
            border-radius: 8px;
            padding: 10px 15px;
            height: 48px; /* Altura padrão */
        }
        .form-label {
            font-size: 0.9rem;
            font-weight: 500;
            color: #6c757d !important;
            margin-bottom: 5px;
        }
        
        /* CARD CARRO (Frota) */
        .card-carro {
            transition: transform 0.3s, box-shadow 0.3s;
            border: none; /* Remove borda padrão */
            border-radius: 12px;
            overflow: hidden; /* Garante que a imagem siga o border-radius */
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        .card-carro:hover {
            transform: translateY(-8px); /* Efeito de elevação maior */
            box-shadow: 0 12px 25px rgba(0, 0, 0, 0.1);
        }
        .card-carro.reserved {
            opacity: 0.8;
            background-color: #ffe5e8; /* Fundo levemente vermelho */
        }
        .card-img-top {
            height: 200px; /* Imagem um pouco maior */
            object-fit: cover;
        }
        .reserved-label {
            top: 15px;
            right: 15px;
            background-color: #dc3545;
            color: white;
            padding: 5px 12px;
            border-radius: 50rem; /* Pill shape */
            font-size: 0.85rem;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .car-price {
            font-size: 1.8rem; /* Preço maior */
            color: #28a745; /* Verde para destacar preço */
            font-weight: 700;
        }
        .card-footer {
            background-color: #f8f9fa !important; /* Fundo cinza claro no footer */
            border-top: 1px solid #e9ecef !important;
        }
        .card-title {
            font-weight: 700;
            color: #004d99;
        }
        
        /* Botões e Alertas */
        .btn-primary {
            background-color: #007bff;
            border-color: #007bff;
        }
        .btn-primary:hover {
            background-color: #0056b3;
            border-color: #0056b3;
        }
        .btn-success {
            font-weight: 600;
        }
        .alert-info, .alert-warning {
            border-radius: 10px;
            font-size: 1.05rem;
            padding: 1.25rem;
        }
        .text-secondary {
            color: #004d99 !important; /* Título da frota em Marinho */
            font-weight: 600;
        }
    </style>
</head>
<body>

    <header class="text-center">
        <div class="container">
            <h1 class="display-5">Alugue o Carro Perfeito.</h1>
            <p class="lead">Encontre a melhor opção para sua viagem em Porto Seguro.</p>
            <a href="login.php" class="btn btn-sm mt-3"><i class="bi bi-person-fill-lock me-1"></i> Acesso Administrativo</a>
        </div>
    </header>

    <div class="container my-5">
        
        <div class="search-box mx-auto">
            <h4 class="text-center mb-4"><i class="bi bi-calendar-check me-2"></i>Buscar Disponibilidade</h4>
            
            <?php if (!empty($erro_pesquisa)): ?>
                <div class="alert alert-danger text-center" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($erro_pesquisa); ?>
                </div>
            <?php endif; ?>
            
            <form method="GET" action="frota.php" id="form-pesquisa">
                <div class="row g-3 mb-4">
                    <div class="col-lg-4 col-md-4 col-12">
                        <label for="cidade" class="form-label">Local de Retirada</label>
                        <input type="text" class="form-control" name="cidade_display" value="<?php echo htmlspecialchars($cidade_fixa); ?>" disabled>
                        <input type="hidden" name="cidade" value="<?php echo htmlspecialchars($cidade_fixa); ?>">
                    </div>
                    <div class="col-lg-4 col-md-4 col-12">
                        <label for="data_retirada_pesquisa" class="form-label">Data de Retirada</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-calendar"></i></span>
                            <input type="text" class="form-control" id="data_retirada_pesquisa" name="data_retirada" placeholder="DD/MM/AAAA" value="<?php echo htmlspecialchars($data_retirada_pesquisa); ?>" required>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-4 col-12">
                        <label for="horario_retirada_pesquisa" class="form-label">Horário de Retirada</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-clock"></i></span>
                            <select class="form-select" id="horario_retirada_pesquisa" name="horario_retirada" required>
                                <option value="">Selecione o Horário</option>
                                <?php foreach ($horarios_permitidos as $h): ?>
                                    <option value="<?php echo $h; ?>" <?php echo ($horario_retirada_pesquisa === $h) ? 'selected' : ''; ?>>
                                        <?php echo $h; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-4 align-items-end" id="devolucao-fields" style="<?php echo ($data_devolucao_pesquisa) ? 'display: flex;' : 'display: none;'; ?>">
                    <div class="col-lg-4 col-md-4 col-12 d-flex align-items-center">
                        <i class="bi bi-arrow-down-up me-2 text-primary" style="font-size: 1.5rem;"></i>
                        <p class="mb-0 text-muted fw-bold">Devolução</p>
                    </div>
                    <div class="col-lg-4 col-md-4 col-12">
                        <label for="data_devolucao_pesquisa" class="form-label">Data de Devolução</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-calendar"></i></span>
                            <input type="text" class="form-control" id="data_devolucao_pesquisa" name="data_devolucao" placeholder="DD/MM/AAAA" value="<?php echo htmlspecialchars($data_devolucao_pesquisa); ?>" required>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-4 col-12">
                        <label for="horario_devolucao_pesquisa" class="form-label">Horário de Devolução</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-clock"></i></span>
                            <input type="text" class="form-control" id="horario_devolucao_pesquisa" placeholder="HH:MM" value="<?php echo htmlspecialchars($horario_devolucao_pesquisa); ?>" required readonly disabled>
                            <input type="hidden" id="horario_devolucao_hidden" name="horario_devolucao" value="<?php echo htmlspecialchars($horario_devolucao_pesquisa); ?>">
                        </div>
                    </div>
                </div>

                <div class="row g-3 mt-2">
                    <div class="col-12 text-center">
                        <button type="submit" class="btn btn-primary btn-lg px-5">
                            <i class="bi bi-car-front-fill me-2"></i>Buscar Carros
                        </button>
                    </div>
                </div>
                
                <?php if ($pesquisa_valida || !empty($erro_pesquisa)): ?>
                    <div class="col-12 text-end mt-3">
                        <a href="frota.php" class="btn btn-link btn-sm text-secondary">
                            <i class="bi bi-x-circle-fill me-1"></i>Limpar Pesquisa
                        </a>
                    </div>
                <?php endif; ?>
            </form>
        </div>
        
        <h3 class="mb-4 mt-5 text-secondary"><i class="bi bi-list me-2"></i>Nossa Frota</h3>
        
        <?php if ($pesquisa_valida): ?>
            <div class="alert alert-info mb-4 text-center border-0 border-start border-4 border-info">
                <i class="bi bi-calendar-check me-2"></i>Mostrando carros disponíveis de 
                <strong class="text-primary"><?php echo htmlspecialchars($data_retirada_pesquisa . ' ' . $horario_retirada_pesquisa); ?></strong> 
                até 
                <strong class="text-primary"><?php echo htmlspecialchars($data_devolucao_pesquisa . ' ' . $horario_devolucao_pesquisa); ?></strong>
            </div>

            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
                <?php if (count($carros_disponiveis) === 0): ?>
                    <div class="col-12">
                        <div class="alert alert-warning text-center border-0 border-start border-4 border-warning">
                            <i class="bi bi-slash-circle me-2"></i>Nenhum carro encontrado para o período selecionado.
                        </div>
                    </div>
                <?php endif; ?>

                <?php foreach ($carros_disponiveis as $carro): 
                    $status = $carro['status_disponibilidade'];
                    $is_reserved = $status === 'Reservado';
                ?>
                    <div class="col">
                        <div class="card h-100 card-carro <?php echo $is_reserved ? 'reserved' : ''; ?>">
                            
                            <?php if ($is_reserved): ?>
                                <div class="reserved-label">RESERVADO</div>
                            <?php endif; ?>
                            
                            <img src="<?php echo htmlspecialchars($carro['url_imagem'] ?? 'https://via.placeholder.com/400x200/007bff/ffffff?text=Carro+Foto'); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($carro['modelo']); ?>">
                            <div class="card-body text-center d-flex flex-column justify-content-between">
                                <div>
                                    <h5 class="card-title"><?php echo htmlspecialchars($carro['modelo']); ?></h5>
                                    <p class="card-text text-muted mb-3">
                                        <i class="bi bi-tag-fill me-1"></i><?php echo htmlspecialchars($carro['categoria']); ?>
                                    </p>
                                </div>
                                <div class="mt-2">
                                    <p class="car-price mb-2"><?php echo formatPrice($carro['preco']); ?>/dia</p>
                                </div>
                            </div>
                            <div class="card-footer bg-white border-0 p-3">
                                <?php 
                                if ($is_reserved): ?>
                                    <button class="btn btn-danger w-100" disabled>
                                        <i class="bi bi-calendar-x me-1"></i>Indisponível
                                    </button>
                                <?php else: 
                                    // Se a pesquisa for válida, o link passa todos os 4 parâmetros para reserva.php
                                    $reserva_link = "reserva.php?carro_id={$carro['id']}";
                                    $reserva_link .= "&retirada=" . urlencode($data_retirada_pesquisa);
                                    $reserva_link .= "&horario_retirada=" . urlencode($horario_retirada_pesquisa);
                                    $reserva_link .= "&devolucao=" . urlencode($data_devolucao_pesquisa);
                                    $reserva_link .= "&horario_devolucao=" . urlencode($horario_devolucao_pesquisa);
                                ?>
                                    <a href="<?php echo $reserva_link; ?>" class="btn btn-success w-100">
                                        <i class="bi bi-check-circle-fill me-1"></i>Reservar
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php elseif (!empty($data_retirada_pesquisa) || !empty($horario_retirada_pesquisa) || !empty($data_devolucao_pesquisa) || !empty($erro_pesquisa)): ?>
            <div class="alert alert-warning mb-4 text-center border-0 border-start border-4 border-warning">
                <i class="bi bi-info-circle me-2"></i>Por favor, preencha todos os campos de Data e Horário e clique em "Buscar Carros" para verificar a disponibilidade.
            </div>
        <?php else: ?>
            <div class="alert alert-info mb-4 text-center border-0 border-start border-4 border-info">
                <i class="bi bi-car-front-fill me-2"></i>Selecione as datas e o horário desejados acima e clique em "Buscar Carros" para ver a frota disponível.
            </div>
        <?php endif; ?>


    </div>

    <footer class="text-center py-4 text-white mt-5" style="background-color: #343a40;">
        &copy; 2025 Sua Locadora. Todos os direitos reservados.
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://npmcdn.com/flatpickr/dist/l10n/pt.js"></script> <script>
        document.addEventListener('DOMContentLoaded', function() {
            
            const retiradaDateInput = document.getElementById('data_retirada_pesquisa');
            const retiradaTimeSelect = document.getElementById('horario_retirada_pesquisa'); // Agora é um select
            const devolucaoDateInput = document.getElementById('data_devolucao_pesquisa');
            const devolucaoTimeInput = document.getElementById('horario_devolucao_pesquisa'); // Input de texto desabilitado
            const devolucaoTimeHidden = document.getElementById('horario_devolucao_hidden'); // Input hidden para enviar o valor
            const devolucaoFields = document.getElementById('devolucao-fields');
            
            
            // --- FUNÇÃO DE CONTROLE DE EXIBIÇÃO E CÓPIA DE HORÁRIO ---
            // Chamada ao mudar a data de retirada OU ao selecionar um horário
            function checkInputs() {
                const dateRetiradaFilled = retiradaDateInput.value.length > 0;
                const timeRetiradaSelected = retiradaTimeSelect.value !== "";
                const selectedTime = retiradaTimeSelect.value;
                
                if (dateRetiradaFilled && timeRetiradaSelected) {
                    // 1. Exibir campos de devolução
                    // Use 'flex' explicitamente para o layout em linha, conforme o Bootstrap row g-3
                    devolucaoFields.style.display = 'flex'; 
                    devolucaoDateInput.setAttribute('required', 'required');
                    
                    // 2. Copiar o Horário de Retirada para o campo de Devolução (Visível e Hidden)
                    devolucaoTimeInput.value = selectedTime;
                    devolucaoTimeHidden.value = selectedTime;

                    // 3. Configurar minDate da Devolução (dia seguinte)
                    if(retiradaDatePicker.selectedDates.length > 0){
                        const nextDay = new Date(retiradaDatePicker.selectedDates[0]);
                        // O dia mínimo para devolução deve ser o dia seguinte à retirada.
                        nextDay.setDate(nextDay.getDate() + 1); 
                        
                        // Atualiza a minDate e garante que a data atual de devolução seja reavaliada
                        devolucaoDatePicker.set('minDate', nextDay);
                        
                        // Se a data de devolução for anterior à nova minDate, limpa.
                        if (devolucaoDatePicker.selectedDates.length > 0 && devolucaoDatePicker.selectedDates[0] < nextDay) {
                            devolucaoDateInput.value = '';
                            devolucaoDatePicker.clear();
                        }
                        
                        devolucaoDatePicker.redraw();
                    }

                } else {
                    // Ocultar e limpar campos
                    devolucaoFields.style.display = 'none'; 
                    devolucaoDateInput.removeAttribute('required');
                    
                    // Limpar valores
                    devolucaoDateInput.value = '';
                    devolucaoTimeInput.value = '';
                    devolucaoTimeHidden.value = '';
                }
            }


            // --- 1. Inicializa DatePicker de Retirada ---
            const retiradaDatePicker = flatpickr(retiradaDateInput, {
                minDate: "today",
                dateFormat: "d/m/Y",
                locale: "pt", // Adiciona o locale em português
                onChange: function(selectedDates, dateStr, instance) {
                checkInputs();
                }
            });

            // --- 2. Inicializa DatePicker de Devolução ---
            const devolucaoDatePicker = flatpickr(devolucaoDateInput, {
                minDate: "today",
                dateFormat: "d/m/Y",
                locale: "pt", // Adiciona o locale em português
                onChange: checkInputs // Apenas verifica se a devolução está completa
            });

            // Adiciona listener para o <select>
            retiradaTimeSelect.addEventListener('change', checkInputs);
            
            // Adiciona listener para a data de devolução caso ela seja alterada
            devolucaoDateInput.addEventListener('change', checkInputs);


            // Garante a configuração inicial na recarga da página (ex: se o usuário voltou com o botão Limpar Pesquisa)
            // É importante chamar esta função no final para aplicar as regras de visibilidade e minDate corretamente
            if (retiradaDateInput.value) {
                // Força o Flatpickr a reconhecer o valor do GET e recalcular o minDate da devolução
                retiradaDatePicker.setDate(retiradaDateInput.value, true); 
            }
             checkInputs(); // Chamada final para garantir o estado inicial.
        });
    </script>
</body>
</html>