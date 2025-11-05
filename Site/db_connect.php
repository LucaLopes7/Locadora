<?php
// ARQUIVO: db_connect.php

// Credenciais de conexão (AJUSTE A SENHA SE NECESSÁRIO)
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); 
define('DB_PASSWORD', '');     // DEVE SER VAZIA SE VOCÊ NÃO DEFINIU SENHA NO WAMP
define('DB_NAME', 'locadora_db'); 

// Tenta conectar ao banco de dados
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// TRATAMENTO DE ERRO DE CONEXÃO
if ($conn->connect_error) {
    // Define os cabeçalhos JSON e de erro HTTP para a API
    header("Content-Type: application/json; charset=UTF-8");
    http_response_code(500); // Internal Server Error
    
    // Mensagem de erro que será lida pelo JavaScript
    echo json_encode(array("message" => "Falha na conexão com o banco de dados."));
    
    // Interrompe o script
    die(); 
}
// A conexão foi bem-sucedida, o script continua.
?>