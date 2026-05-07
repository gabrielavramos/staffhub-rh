<?php
include("conexao.php");

$id = $_GET['id'];

if (isset($_POST['confirmar'])) {

    $stmt = mysqli_prepare($conn,
        "DELETE FROM membros WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);

    mysqli_stmt_execute($stmt);

    header("Location: membros.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Excluir membro</title>

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family: Arial, sans-serif;
}

body{
    display:flex;
    height:100vh;
    background:#f5f6fa;
}

/* LADO ESQUERDO */

.left{
    width:50%;
    background:#1f2c73;
    display:flex;
    justify-content:center;
    align-items:center;
}

.left img{
    width:250px;
}

/* LADO DIREITO */

.right{
    width:50%;
    display:flex;
    justify-content:center;
    align-items:center;
}

.card{
    width:350px;
    background:white;
    padding:40px;
    border-radius:12px;
    box-shadow:0 4px 12px rgba(0,0,0,0.1);
    text-align:center;
}

.card h1{
    margin-bottom:15px;
    color:#1f2c73;
}

.card p{
    margin-bottom:30px;
    color:#555;
    font-size:16px;
}

/* BOTÕES */

.btn{
    width:100%;
    padding:12px;
    border:none;
    border-radius:6px;
    cursor:pointer;
    font-size:15px;
    margin-top:10px;
    transition:0.2s;
}

.btn-danger{
    background:#e74c3c;
    color:white;
}

.btn-danger:hover{
    background:#c0392b;
}

.btn-secondary{
    background:#dcdde1;
    color:#333;
}

.btn-secondary:hover{
    background:#b2bec3;
}

a{
    text-decoration:none;
}

</style>
</head>

<body>

<div class="left">
    <img src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png">
</div>

<div class="right">

    <div class="card">

        <h1>Excluir membro</h1>

        <p>Tem certeza que deseja excluir este colaborador?</p>

        <form method="POST">

            <button
                type="submit"
                name="confirmar"
                class="btn btn-danger">
                Confirmar exclusão
            </button>

        </form>

        <a href="membros.php">
            <button class="btn btn-secondary">
                Cancelar
            </button>
        </a>

    </div>

</div>

</body>
</html>
