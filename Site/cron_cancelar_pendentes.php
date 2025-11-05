<?php
// ARQUIVO: cron_cancelar_pendentes.php

// Este script é executado via Cron Job e não precisa de sessão ou HTML.

// Inclua a conexão com o banco de dados
include 'db_connect.php'; 

// === DEFINIÇÕES ===
// Tempo limite em minutos para cancelar reservas pendentes
$tempo_limite_minutos = 30;

// Calcula o timestamp limite. Tudo antes deste tempo será cancelado.
// NOW() - INTERVAL 30 MINUTE (no MySQL) ou a data atual - 30 minutos (no PHP)
$data_limite = date('Y-m-d H:i:s', strtotime("-{$tempo_limite_minutos} minutes"));

// Mensagem de log
$log_message = date('Y-m-d H:i:s') . " - Executando cancelamento de reservas pendentes. Limite: {$data_limite}\n";

// A consulta SQL:
// 1. Procura reservas com status 'Pendente'.
// 2. Onde a data de criação/reserva (data_reserva) é anterior à data_limite.

$sql = "UPDATE reservas 
        SET status = 'Cancelada', 
            motivo_cancelamento = 'Expirou o tempo de pagamento' 
        WHERE status = 'Pendente' 
        AND data_reserva < ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $data_limite);

if ($stmt->execute()) {
    $linhas_afetadas = $stmt->affected_rows;
    $log_message .= "Sucesso. Total de reservas canceladas: {$linhas_afetadas}\n";
    
    // OPCIONAL: Se você quiser liberar o carro para nova reserva imediatamente:
    // Você teria que adicionar uma lógica aqui para buscar os IDs dos carros dessas reservas e atualizar a tabela `carros` para `disponivel = 1`. 
    // Por simplicidade, assumimos que a reserva "Cancelada" já libera o slot.
} else {
    $log_message .= "ERRO ao executar o script: " . $stmt->error . "\n";
}

$stmt->close();
$conn->close();

// === 2. Geração de Log (Opcional, mas recomendado) ===
// Salva a saída em um arquivo de log para monitoramento
file_put_contents('cron_log.txt', $log_message, FILE_APPEND);

// Fim do script
echo $log_message;
?>