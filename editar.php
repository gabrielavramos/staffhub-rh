<?php
include("conexao.php");

$id = $_GET['id'];

$sql = "SELECT * FROM membros WHERE id=$id";
$result = mysqli_query($conn,$sql);
$membro = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Editar Membro</title>

<style>

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background-color: #f3f4f6;
}

.container {
    display: flex;
    height: 100vh;
}

/* Lado esquerdo */
.left {
    width: 40%;
    background-color: #1e2a78;
    display: flex;
    align-items: center;
    justify-content: center;
}

.left img {
    width: 200px;
}

/* Lado direito */
.right {
    width: 60%;
    display: flex;
    justify-content: center;
    align-items: center;
}

/* Card */
.card {
    background-color: white;
    padding: 30px;
    border-radius: 10px;
    width: 350px;
}

/* Título */
h2 {
    text-align: center;
    margin-bottom: 20px;
}

/* Inputs */
input {
    width: 100%;
    padding: 10px;
    margin-bottom: 10px;
    border: none;
    border-radius: 5px;
    background-color: #e5e7eb;
}

/* Botão */
button {
    width: 100%;
    padding: 10px;
    background-color: #1e2a78;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

button:hover {
    opacity: 0.9;
}

</style>

</head>

<body>

<div class="container">

    <!-- ESQUERDA -->
    <div class="left">
        <img src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png">
    </div>

    <!-- DIREITA -->
    <div class="right">
        <div class="card">

            <h2>Editar Membro</h2>

            <form method="POST">

                <input type="text" name="nome" value="<?= $membro['nome'] ?>" required>

                <input type="email" name="email" value="<?= $membro['email'] ?>" required>

                <input type="text" name="empresa" value="<?= $membro['empresa'] ?>" required>

                <input type="text" name="codigo" value="<?= $membro['codigo'] ?>" required>

                <input type="password" name="senha" value="<?= $membro['senha'] ?>" required>

                <button>Atualizar</button>

            </form>

        </div>
    </div>

</div>

</body>
</html>

<?php

if($_POST){

$nome = $_POST['nome'];
$email = $_POST['email'];
$empresa = $_POST['empresa'];
$codigo = $_POST['codigo'];
$senha = $_POST['senha'];

$sql = "UPDATE membros SET
nome='$nome',
email='$email',
empresa='$empresa',
codigo='$codigo',
senha='$senha'
WHERE id=$id";

mysqli_query($conn,$sql);

header("Location: membros.php");
exit;
}
?>