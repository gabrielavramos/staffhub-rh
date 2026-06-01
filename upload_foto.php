<?php
session_start();
include("conexao.php");

$id = $_SESSION['id_usuario'];

if(isset($_FILES['foto'])){

    $nomeArquivo = time() . "_" . $_FILES['foto']['name'];

    $caminho = "uploads/" . $nomeArquivo;

    if(move_uploaded_file($_FILES['foto']['tmp_name'], $caminho)){

        $sql = "UPDATE membros SET foto=? WHERE id=?";
        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param($stmt, "si", $nomeArquivo, $id);
        mysqli_stmt_execute($stmt);

        header("Location: perfil.php");
        exit;
    }
}
?>