<?php 
include("conexao.php");

$erro = "";

if ($_POST) {

    $nome = $_POST['nome'];
    $email = $_POST['email'];
    $empresa = $_POST['empresa'];
    $codigo = $_POST['codigo'];
    $senha = $_POST['senha'];

    // ================= VALIDAÇÕES =================

    // senha: pelo menos 2 números
    if (!preg_match('/\d.*\d/', $senha)) {
        $erro = "Senha inválida: mínimo 2 números";
    }

    // email: precisa terminar com .com
    elseif (!str_contains($email, '@') || !str_ends_with($email, '.com')) {
        $erro = "Email inválido (deve conter @ e terminar com .com)";
    }

    // código: apenas números
    elseif (!preg_match('/^[0-9]+$/', $codigo)) {
        $erro = "Código deve conter apenas números";
    }

    // ================= INSERT =================
    else {

        $stmt = mysqli_prepare($conn,
            "INSERT INTO membros (nome, email, empresa, codigo, senha)
             VALUES (?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param($stmt, "sssss", $nome, $email, $empresa, $codigo, $senha);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: membros.php");
            exit;
        } else {
            $erro = "Erro ao cadastrar";
        }
    }
}
?>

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
}

button {
    width: 100%;
    padding: 12px;
    margin-top: 10px;
    background-color: #c7ccd6;
    border: none;
    border-radius: 4px;
    cursor: pointer;
}

button:hover {
    background-color: #b0b5c0;
}

.erro {
    color: red;
    font-size: 14px;
}
</style>
</head>

<body>

<div class="left">
    <img src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png">
</div>

<div class="right">
    <div class="form-box">

        <h2>StaffHub</h2>

        <!-- mensagem de erro -->
        <?php if ($erro) echo "<p class='erro'>$erro</p>"; ?>

        <form method="POST">

            <input type="text" name="nome" placeholder="Nome completo" required>

            <input type="email" name="email" placeholder="E-mail corporativo" required>

            <input type="text" name="empresa" placeholder="Empresa" required>

            <!-- apenas números -->
            <input type="number" name="codigo" placeholder="Código funcionário" required>

            <input type="password" name="senha" placeholder="Senha" required>

            <button type="submit">Cadastrar →</button>

        </form>

    </div>
</div>

</body>
</html>