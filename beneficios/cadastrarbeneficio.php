<?php

session_start();
include("../conexao.php");

if(isset($_POST['salvar'])){

    $nome = $_POST['nome'];
    $categoria = $_POST['categoria'];
    $valor = $_POST['valor'];

    $logo = "";

    if(
        isset($_FILES['logo']) &&
        $_FILES['logo']['error'] == 0
    ){

        $nomeArquivo =
            time() . "_" .
            basename($_FILES['logo']['name']);

        move_uploaded_file(
            $_FILES['logo']['tmp_name'],
            "../uploads/" . $nomeArquivo
        );

        $logo = $nomeArquivo;
    }

    $sql = "
        INSERT INTO beneficios
        (
            nome,
            categoria,
            valor,
            logo
        )
        VALUES
        (
            ?, ?, ?, ?
        )
    ";

    $stmt = mysqli_prepare(
        $conn,
        $sql
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ssis",
        $nome,
        $categoria,
        $valor,
        $logo
    );

    mysqli_stmt_execute($stmt);

}

header("Location: beneficio.php");
exit;

?>