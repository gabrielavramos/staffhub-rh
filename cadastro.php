<?php include("conexao.php"); ?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Cadastro</title>

<style>
    body {
        margin: 0;
        font-family: Arial, sans-serif;
        display: flex;
        height: 100vh;
    }

    /* Lado esquerdo (azul) */
    .left {
        width: 50%;
        background-color: #1f2c73;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .left img {
        width: 220px;
    }

    /* Lado direito (formulário) */
    .right {
        width: 50%;
        background-color: #f5f6fa;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .form-box {
        width: 320px;
        text-align: center;
    }

    .form-box img {
        width: 70px;
        margin-bottom: 10px;
    }

    h2 {
        margin-bottom: 20px;
        color: #333;
    }

    input {
        width: 100%;
        padding: 12px;
        margin: 8px 0;
        border: none;
        background-color: #e1e5ee;
        border-radius: 4px;
        font-size: 14px;
    }

    button {
        width: 100%;
        padding: 12px;
        margin-top: 10px;
        background-color: #c7ccd6;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 14px;
    }

    button:hover {
        background-color: #b0b5c0;
    }
</style>

</head>

<body>

<!-- LADO ESQUERDO -->
<div class="left">
    <img src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png">
</div>

<!-- LADO DIREITO -->
<div class="right">
    <div class="form-box">

        <img src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png">
        <h2>StaffHub</h2>

        <form method="POST">

            <input type="text" name="nome" placeholder="Nome completo" required>

            <input type="email" name="email" placeholder="E-mail corporativo" required>

            <input type="text" name="empresa" placeholder="Empresa" required>

            <input type="text" name="codigo" placeholder="Código funcionário" required>

            <input type="password" name="senha" placeholder="Senha" required>

            <button type="submit">Cadastrar →</button>

        </form>

    </div>
</div>

<?php

if($_POST){

$nome = $_POST['nome'];
$email = $_POST['email'];
$empresa = $_POST['empresa'];
$codigo = $_POST['codigo'];
$senha = $_POST['senha'];

$sql = "INSERT INTO membros 
(nome,email,empresa,codigo,senha)
VALUES 
('$nome','$email','$empresa','$codigo','$senha')";

mysqli_query($conn,$sql);

header("Location:membros.php");

}

?>

</body>
</html>