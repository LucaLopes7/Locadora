<?php
// ARQUIVO: pagamento.php (Com design atualizado)

include 'db_connect.php'; 
session_start();

// --- 1. VERIFICAÇÃO E OBTENÇÃO DOS DADOS DA RESERVA ---

$reserva_id = $_GET['reserva_id'] ?? $_SESSION['reserva_id'] ?? null;

if (!$reserva_id) {
    // Para evitar o "Erro: ID da Reserva não fornecido."
    // Redirecionamos para um local seguro ou exibimos uma mensagem mais amigável
    die("Erro Crítico: ID da Reserva não fornecido. Por favor, volte para a página inicial.");
}

// Busca os dados da reserva (e carro). Esta query exige as colunas: cliente_nome, valor_base
// CORREÇÃO: A coluna deve ser 'nome_cliente' conforme a tabela (você usou 'cliente_nome' no código anterior e nos screenshots). 
// Assumo que o nome da coluna no seu DB é 'nome_cliente' (padrão que usamos).
$sql_reserva = "
    SELECT 
        r.id, r.nome_cliente, r.data_retirada, r.data_devolucao, r.carro_id, r.valor_total as valor_base,
        c.modelo, c.preco as preco_diaria
    FROM reservas r
    JOIN carros c ON r.carro_id = c.id
    WHERE r.id = ? AND r.status = 'Pendente'
";

$stmt = $conn->prepare($sql_reserva);
// Se você está usando 'cliente_nome' no seu DB e obteve o erro 'Unknown column 'cliente_nome' no pagamento.php',
// isso indica que o nome correto é, de fato, 'nome_cliente'. O código acima usa 'r.nome_cliente'.
$stmt->bind_param("i", $reserva_id);
$stmt->execute();
$result = $stmt->get_result();
$reserva = $result->fetch_assoc();
$stmt->close();

if (!$reserva) {
    die("Erro Crítico: Reserva não encontrada ou já confirmada. ID: " . $reserva_id);
}

// CORREÇÃO: Usa 'nome_cliente' em vez de 'cliente_nome'
$carro_id = $reserva['carro_id'];
$cliente_nome = $reserva['nome_cliente']; // Nome da coluna corrigido
$carro_modelo = $reserva['modelo'];
$data_retirada = new DateTime($reserva['data_retirada']);
$data_devolucao = new DateTime($reserva['data_devolucao']);
$total_a_pagar_base = (float)$reserva['valor_base'];

// Cálculo do número de diárias
$diferenca = $data_retirada->diff($data_devolucao);
$dias = $diferenca->days;
// Se a diferença for menor que 24h, o diff->days será 0. A reserva.php usa o cálculo em horas arredondando para cima (ceil),
// então garantimos que 1 dia seja o mínimo (a menos que a data/hora seja exatamente igual, que não deve ocorrer).
if ($dias == 0 && $data_retirada != $data_devolucao) {
    $dias = 1;
}

// --- 2. CONFIGURAÇÕES DOS OPCIONAIS ---
$preco_condutor_jovem = 38.95;
$preco_cadeira_bebe = 34.95;
$preco_bebe_conforto = 34.95;
$numero_de_diarias = $dias;

// Formatação para exibição
$periodo_str = $data_retirada->format('d/m/Y') . ' a ' . $data_devolucao->format('d/m/Y');
$total_formatado_base = number_format($total_a_pagar_base, 2, ',', '.');
$total_para_js = number_format($total_a_pagar_base, 2, '.', ''); // Ponto para JS
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmação de Reserva #<?php echo $reserva_id; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background-color: #eef2f7; }
        .main-card { max-width: 800px; margin: 50px auto; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); background-color: white; }
        .header-bg { background-color: #007bff; color: white; border-radius: 15px 15px 0 0; }
        .resumo-box { background-color: #f8f9fa; border-radius: 8px; border: 1px solid #dee2e6; }
        .adicional-item { border: 1px solid #ced4da; border-radius: 8px; padding: 15px; margin-bottom: 10px; transition: all 0.3s; cursor: pointer; }
        .adicional-item.checked { border-color: #28a745; background-color: #e6ffed; box-shadow: 0 0 5px rgba(40, 167, 69, 0.5); }
        .total-box { background-color: #dc3545; color: white; padding: 20px; border-radius: 10px; margin-top: 20px; }
    </style>
</head>
<body>

<div class="main-card">
    <div class="header-bg text-center py-3">
        <h4 class="mb-0"><i class="bi bi-cart-check-fill me-2"></i> Confirmação e Pagamento</h4>
    </div>
    <div class="card-body p-4">
        
        <form method="POST" action="processar_pagamento.php">
            <input type="hidden" name="reserva_id" value="<?php echo $reserva_id; ?>"> 
            <input type="hidden" name="total_final" id="form-total-final" value="<?php echo $total_para_js; ?>">
            <input type="hidden" name="dias" value="<?php echo $numero_de_diarias; ?>">
            
            <input type="hidden" name="condutor_jovem_selecionado" id="condutor_jovem_selecionado" value="0">
            <input type="hidden" name="cadeira_bebe_selecionada" id="cadeira_bebe_selecionada" value="0">
            <input type="hidden" name="bebe_conforto_selecionado" id="bebe_conforto_selecionado" value="0">


            <div class="row">
                <div class="col-md-7">
                    
                    <h5 class="mt-2 mb-3 text-primary"><i class="bi bi-shield-lock-fill me-2"></i>1. Proteções</h5>
                    <div class="adicional-item" id="item-condutorJovem">
                        <div class="form-check">
                            <input class="form-check-input check-adicional" type="checkbox" 
                                value="<?php echo $preco_condutor_jovem; ?>" 
                                id="condutorJovem" data-diarias="<?php echo $numero_de_diarias; ?>">
                            <label class="form-check-label w-100" for="condutorJovem">
                                <strong>Condutor Jovem:</strong> <span class="float-end text-success fw-bold">R$ <?php echo number_format($preco_condutor_jovem, 2, ',', '.'); ?>/dia</span>
                            </label>
                        </div>
                        <p class="text-muted small mt-2 mb-0">
                            <i class="bi bi-info-circle me-1"></i> Se você tem entre 18 e 20 anos, adicione para fazer sua reserva.
                        </p>
                    </div>

                    <h5 class="mt-4 mb-3 text-primary"><i class="bi bi-gear-fill me-2"></i>2. Itens Opcionais</h5>
                    
                    <div class="adicional-item" id="item-cadeiraBebe">
                        <div class="form-check">
                            <input class="form-check-input check-adicional" type="checkbox" 
                                value="<?php echo $preco_cadeira_bebe; ?>" 
                                id="cadeiraBebe" data-diarias="<?php echo $numero_de_diarias; ?>">
                            <label class="form-check-label w-100" for="cadeiraBebe">
                                <strong>Cadeira de Bebê:</strong> <span class="float-end text-success fw-bold">R$ <?php echo number_format($preco_cadeira_bebe, 2, ',', '.'); ?>/dia</span>
                            </label>
                        </div>
                    </div>

                    <div class="adicional-item" id="item-bebeConforto">
                        <div class="form-check">
                            <input class="form-check-input check-adicional" type="checkbox" 
                                value="<?php echo $preco_bebe_conforto; ?>" 
                                id="bebeConforto" data-diarias="<?php echo $numero_de_diarias; ?>">
                            <label class="form-check-label w-100" for="bebeConforto">
                                <strong>Bebê Conforto:</strong> <span class="float-end text-success fw-bold">R$ <?php echo number_format($preco_bebe_conforto, 2, ',', '.'); ?>/dia</span>
                            </label>
                        </div>
                    </div>

                </div>

                <div class="col-md-5">
                    
                    <h5 class="mt-2 mb-3 text-primary"><i class="bi bi-list-task me-2"></i>Resumo</h5>
                    <div class="p-3 resumo-box mb-4">
                        <p class="mb-1"><strong>Cliente:</strong> <?php echo htmlspecialchars($cliente_nome); ?></p>
                        <p class="mb-1"><strong>Carro:</strong> <?php echo htmlspecialchars($carro_modelo); ?></p>
                        <p class="mb-1"><strong>Período:</strong> <?php echo $periodo_str; ?></p>
                        <p class="mb-0"><strong>Total de Diárias:</strong> <span class="badge bg-primary"><?php echo $numero_de_diarias; ?></span></p>
                    </div>

                    <div class="total-box text-center">
                        <h5 class="text-white mb-2">Total a Pagar</h5>
                        <strong style="font-size: 2rem;">R$ <span id="total-final"><?php echo $total_formatado_base; ?></span></strong>
                    </div>

                    <h5 class="mt-4 mb-3 text-primary"><i class="bi bi-credit-card-fill me-2"></i>Pagamento</h5>
                    <div class="mb-3">
                        <label for="numeroCartao" class="form-label small">Número do Cartão</label>
                        <input type="text" class="form-control" id="numeroCartao" name="numero_cartao" placeholder="XXXX.XXXX.XXXX.XXXX" required>
                    </div>
                    <div class="row mb-4">
                        <div class="col-6">
                            <label for="validade" class="form-label small">Validade (MM/AA)</label>
                            <input type="text" class="form-control" id="validade" name="validade" placeholder="MM/AA" required>
                        </div>
                        <div class="col-6">
                            <label for="cvc" class="form-label small">CVC</label>
                            <input type="text" class="form-control" id="cvc" name="cvc" placeholder="CVC" required>
                        </div>
                    </div>
                </div>
            </div> <hr class="mt-4">

            <div class="d-grid mt-4">
                <button type="submit" class="btn btn-success btn-lg"><i class="bi bi-check-circle-fill me-2"></i>Pagar e Confirmar Reserva</button>
            </div>
            <div class="d-grid mt-2">
                <a href="javascript:history.back()" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-left me-2"></i>Cancelar e Voltar</a>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Usa o total base da reserva criada (sem opcionais)
        const totalBase = <?php echo $total_para_js; ?>; 
        const checkAdicionais = document.querySelectorAll('.check-adicional');
        const totalFinalSpan = document.getElementById('total-final');
        const formTotalFinal = document.getElementById('form-total-final');
        
        // Hidden fields para enviar estado dos checkboxes ao processar_pagamento.php
        const condutorJovemHidden = document.getElementById('condutor_jovem_selecionado');
        const cadeiraBebeHidden = document.getElementById('cadeira_bebe_selecionada');
        const bebeConfortoHidden = document.getElementById('bebe_conforto_selecionado');


        function calcularTotal() {
            let totalAtual = totalBase;
            
            // Reinicia os hidden fields para 0 antes do cálculo
            condutorJovemHidden.value = 0;
            cadeiraBebeHidden.value = 0;
            bebeConfortoHidden.value = 0;

            // Loopa por todos os checkboxes de adicionais
            checkAdicionais.forEach(checkbox => {
                const itemContainer = document.getElementById('item-' + checkbox.id);
                
                if (checkbox.checked) {
                    const precoDiario = parseFloat(checkbox.value);
                    const diarias = parseInt(checkbox.getAttribute('data-diarias'));
                    const custoAdicional = precoDiario * diarias;
                    totalAtual += custoAdicional;
                    
                    itemContainer.classList.add('checked'); // Adiciona classe para destaque visual
                    
                    // Atualiza o valor dos campos hidden para o processar_pagamento.php
                    if (checkbox.id === 'condutorJovem') {
                        condutorJovemHidden.value = 1; 
                    } else if (checkbox.id === 'cadeiraBebe') {
                        cadeiraBebeHidden.value = 1;
                    } else if (checkbox.id === 'bebeConforto') {
                        bebeConfortoHidden.value = 1;
                    }
                } else {
                    itemContainer.classList.remove('checked'); // Remove classe
                }
            });

            // Formata o valor para exibição (R$ X.XXX,XX)
            const totalFormatado = totalAtual.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            totalFinalSpan.textContent = totalFormatado;

            // Define o valor para envio (Xxxx.xx)
            const totalParaEnvio = totalAtual.toFixed(2);
            formTotalFinal.value = totalParaEnvio;
        }

        // Adiciona o listener para recalcular o total ao mudar qualquer checkbox
        checkAdicionais.forEach(checkbox => {
            checkbox.addEventListener('change', calcularTotal);
        });
        
        // Adiciona listener para clicar no container e ativar o checkbox (melhora UX)
        document.querySelectorAll('.adicional-item').forEach(item => {
            item.addEventListener('click', function(event) {
                const checkbox = this.querySelector('.form-check-input');
                // Garante que o clique não está vindo do próprio checkbox para evitar loop
                if (event.target !== checkbox && event.target.tagName !== 'INPUT') { 
                    checkbox.checked = !checkbox.checked;
                }
                calcularTotal(); // Recalcula o total
            });
        });
        
        // Garante que o cálculo inicial seja executado (para exibir o total base corretamente)
        calcularTotal();
    });
</script>
</body>
</html>