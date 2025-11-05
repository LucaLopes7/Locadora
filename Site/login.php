<?php
// ARQUIVO: login.php (Sistema de Login Admin)

// Inicia a sessão no topo do arquivo
session_start();

// Inclui o arquivo de conexão com o banco de dados
include 'db_connect.php'; 

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

// 1. Busca o usuário no banco de dados
    $stmt = $conn->prepare("SELECT password_hash FROM administradores WHERE username = ? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        $hashed_password = $row['password_hash'];

// 2. Verifica a senha usando password_verify()
        if (password_verify($password, $hashed_password)) {

 // Sucesso no login: Cria a sessão e redireciona
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['username'] = $username;

// Redireciona para o painel de administração
            header("Location: admin.php"); 
            exit; 

        } else {
// Senha incorreta
            $message = "Usuário ou senha inválidos.";
        }
    } else {
// Usuário não encontrado
        $message = "Usuário ou senha inválidos.";
    }

    $stmt->close();
}

$conn->close();

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acesso Administrativo</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    
    <style>
     /* Estilos para o Background com Gradiente */
        body { 
            /* Gradiente Linear Suave (Azul/Roxo) */
            background: linear-gradient(135deg, #0984e3 0%, #6c5ce7 100%);
            display: flex; 
            justify-content: center; 
            align-items: center; 
            min-height: 100vh; 
            font-family: 'Inter', sans-serif;
        }

     /* Card com Sombra Acentuada */
        .card {
            border: none; 
            border-radius: 1.25rem; /* Borda mais arredondada */
            width: 400px; /* Levemente mais largo */
            /* Sombra moderna e profunda */
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
        }
        
        .card-header-custom {
            /* Fundo com gradiente no cabeçalho (Substitui bg-danger) */
            background: linear-gradient(45deg, #0984e3, #6c5ce7) !important;
            border-bottom: none;
            border-top-left-radius: 1.25rem;
            border-top-right-radius: 1.25rem;
            padding: 1.5rem;
            color: white;
        }
        
        .card-title-custom {
            font-weight: 700;
            letter-spacing: 0.5px;
        }

     /* Botão Personalizado (Substitui btn-danger) */
        .btn-custom {
            background-color: #0984e3; 
            border-color: #0984e3;
            font-weight: 600;
            font-size: 1.1rem;
            border-radius: 0.75rem; 
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .btn-custom:hover {
            background-color: #6c5ce7;
            border-color: #6c5ce7;
            transform: translateY(-2px); 
            box-shadow: 0 6px 8px rgba(0, 0, 0, 0.2);
        }

     /* Inputs com Foco Acentuado */
        .form-control:focus {
            border-color: #6c5ce7; 
            box-shadow: 0 0 0 0.25rem rgba(108, 92, 231, 0.25);
        }
        
    </style>
</head>
<body>
    <div class="card shadow-lg" style="width: 400px;"> <div class="card-header card-header-custom text-white text-center">
            <h4 class="mb-0 card-title-custom">Acesso de Gerência</h4>
        </div>
        <div class="card-body p-5"> <?php if (!empty($message)): ?>
                <div class="alert alert-danger" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="mb-3">
                    <label for="username" class="form-label fw-semibold">Usuário:</label> <input type="text" class="form-control" id="username" name="username" placeholder="Digite seu nome de usuário" required autocomplete="username">
                </div>
                <div class="mb-4"> <label for="password" class="form-label fw-semibold">Senha:</label> <input type="password" class="form-control" id="password" name="password" placeholder="Digite sua senha" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-custom text-white btn-lg w-100 mt-3">ENTRAR</button>
            </form>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html> 