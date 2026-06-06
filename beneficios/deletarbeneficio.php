<?php
session_start();
include("../conexao.php");

if(isset($_GET['excluir'])){

    $id = (int)$_GET['excluir'];

    mysqli_query(
        $conn,
        "DELETE FROM beneficios WHERE id = $id"
    );

    header("Location: beneficio.php");
    exit;
}

?>