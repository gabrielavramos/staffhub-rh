<?php include("conexao.php"); ?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Membros</title>
<link rel="icon" href="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png" type="image/png">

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


.right {
    width: 60%;
    padding: 40px;
}


h2 {
    margin-bottom: 20px;
}


table {
    width: 100%;
    border-collapse: collapse;
    background-color: white;
    border-radius: 10px;
    overflow: hidden;
}


th {
    background-color: #1e2a78;
    color: white;
    padding: 12px;
    text-align: left;
}


td {
    padding: 12px;
    border-bottom: 1px solid #ddd;
}


tr:hover {
    background-color: #f1f1f1;
}


a {
    text-decoration: none;
    padding: 6px 10px;
    border-radius: 5px;
    font-size: 14px;
}

.btn-edit {
    background-color: #4CAF50;
    color: white;
}


.btn-delete {
    background-color: #e74c3c;
    color: white;
}

</style>

</head>

<body>

<div class="container">

    <div class="left">
        <img src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png">
    </div>

    <div class="right">

        <h2>Membros cadastrados</h2>

        <table>

        <tr>
        <th>Nome</th>
        <th>Email</th>
        <th>Empresa</th>
        <th>Código</th>
        <th>Ações</th>
        </tr>

        <?php

        $sql = "SELECT * FROM membros";
        $result = mysqli_query($conn,$sql);

        while($dados = mysqli_fetch_assoc($result)){

        echo "

        <tr>

        <td>".$dados['nome']."</td>
        <td>".$dados['email']."</td>
        <td>".$dados['empresa']."</td>
        <td>".$dados['codigo']."</td>

        <td>

        <a class='btn-edit' href='editar.php?id=".$dados['id']."'>Editar</a>
        <a class='btn-delete' href='deletar.php?id=".$dados['id']."'>Excluir</a>

        </td>

        </tr>

        ";

        }

        ?>

        </table>

    </div>

</div>

</body>
</html>