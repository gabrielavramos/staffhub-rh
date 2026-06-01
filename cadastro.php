<?php 
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include("conexao.php");

$erro = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nome = $_POST['nome'];
    $email = $_POST['email'];
    $empresa = $_POST['empresa'];
    $codigo = $_POST['codigo'];
    $senha = $_POST['senha'];
    $cargo = $_POST['cargo'];
    $telefone = $_POST['telefone'];

    if (!preg_match('/\d.*\d/', $senha)) {
        $erro = "Senha inválida: escreva no mínimo 2 números";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/\.com$/i', $email)) {
        $erro = "Email inválido (deve conter @ e terminar com .com)";
    } elseif (!preg_match('/^[0-9]+$/', $codigo)) {
        $erro = "Código deve conter somente números";
    } else {
        $stmt = mysqli_prepare($conn,
            "INSERT INTO membros (nome, email, empresa, codigo, senha, cargo, telefone)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        if ($stmt === false) {
            $erro = mysqli_error($conn);
        } else {
            mysqli_stmt_bind_param($stmt, "sssssss", $nome, $email, $empresa, $codigo, $senha, $cargo, $telefone);

            if (mysqli_stmt_execute($stmt)) {
                header("Location: login.html");
                exit;
            } else {
                $erro = mysqli_error($conn);
            }
        }
    }
}

if ($erro !== "") {
    echo "<p style='color:red; font-family:Arial, sans-serif;'>Erro: " . htmlspecialchars($erro) . "</p>";
}

