
<?php

// 1. Inicia a sessão em todas as páginas
session_start();

// 2. Verifica se a variável de sessão de login está definida
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    // Se não estiver logado, destrói qualquer sessão e redireciona
    session_destroy();
    header("location: login.php");
    exit; // Para a execução do script imediatamente
}

// Se o código chegar aqui, o usuário está logado e o script continua.
?>