<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);

include("conexao.php");

if (!isset($_GET['id'])) {
    die("ID não informado");
}

$id = intval($_GET['id']);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $sql = "DELETE FROM membros WHERE id = $id";
    
    if (mysqli_query($conn, $sql)) {
        header("Location: membros.php");
        exit;
    } else {
        $erro = "Erro ao excluir: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title>Excluir Membro</title>
<link rel="icon" href="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png" type="image/png">
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Georgia, serif;
}

body {
    display: flex;
    height: 100vh;
}

/* ESQUERDA */
.left {
    width: 50%;
    background-color: #0d1b5e;
    display: flex;
    justify-content: center;
    align-items: center;
}

.left img {
    width: 250px;
}

/* DIREITA */
.right {
    width: 50%;
    background-color: #f4f4f4;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    position: relative;
}

/* LOGO */
.logo {
    text-align: center;
    margin-bottom: 30px;
}

.logo img {
    width: 100px;
}

.logo h1 {
    font-weight: normal;
}

/* TEXTO */
.texto {
    margin-bottom: 20px;
    color: #333;
}

/* BOTÕES */
.btn {
    width: 260px;
    padding: 12px;
    margin: 8px 0;
    border: none;
    cursor: pointer;
    font-size: 16px;
    position: relative;
}

/* botão excluir */
.btn-delete {
    background-color: #c94c4c;
    color: white;
}

.btn-delete:hover {
    background-color: #a73737;
}

/* botão cancelar */
.btn-cancel {
    background-color: #aeb8cf;
}

.btn-cancel:hover {
    background-color: #8f9bb8;
}

/* seta padrão */
.btn::after {
    content: ">|";
    position: absolute;
    right: 15px;
}

/* erro */
.erro {
    color: red;
    margin-bottom: 10px;
}

/* rodapé */
.footer {
    position: absolute;
    bottom: 20px;
    width: 100%;
    display: flex;
    justify-content: space-between;
    padding: 0 40px;
    font-size: 14px;
    color: #333;
}
</style>
</head>

<body>

<div class="left">
    <img src="pinguim-branco.png" alt="Logo">
</div>

<div class="right">

    <div class="logo">
        <img src="pinguim-preto.png" alt="Logo">
        <h1>StaffHub</h1>
    </div>

    <div class="texto">
        Tem certeza que deseja excluir este colaborador?
    </div>

    <?php if (isset($erro)) : ?>
        <div class="erro"><?php echo $erro; ?></div>
    <?php endif; ?>

    <form method="post">
        <button type="submit" class="btn btn-delete">
            Confirmar exclusão
        </button>
    </form>

    <a href="membros.php">
        <button class="btn btn-cancel">
            Cancelar
        </button>
    </a>

    <div class="footer">
        <span>Versão 1.0</span>
        <span>Fale conosco ☎</span>
    </div>

</div>

</body>
</html>