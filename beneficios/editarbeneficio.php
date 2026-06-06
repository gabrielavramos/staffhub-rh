<?php

session_start();
include("../conexao.php");

if(!isset($_POST['editar'])){
    header("Location: beneficios.php");
    exit;
}

$id = $_POST['id'];
$nome = $_POST['nome'];
$categoria = $_POST['categoria'];
$valor = $_POST['valor'];

$sqlAtual =
"SELECT logo FROM beneficios WHERE id = ?";

$stmtAtual =
mysqli_prepare(
    $conn,
    $sqlAtual
);

mysqli_stmt_bind_param(
    $stmtAtual,
    "i",
    $id
);

mysqli_stmt_execute(
    $stmtAtual
);

$resultadoAtual =
mysqli_stmt_get_result(
    $stmtAtual
);

$beneficioAtual =
mysqli_fetch_assoc(
    $resultadoAtual
);

$logo =
$beneficioAtual['logo'];



if(
    isset($_FILES['logo']) &&
    $_FILES['logo']['error'] == 0
){

    $nomeArquivo =
        time() . "_" .
        basename(
            $_FILES['logo']['name']
        );

    move_uploaded_file(
        $_FILES['logo']['tmp_name'],
        "../uploads/" . $nomeArquivo
    );

    $logo = $nomeArquivo;
}



$sql = "
UPDATE beneficios
SET
    nome = ?,
    categoria = ?,
    valor = ?,
    logo = ?
WHERE id = ?
";

$stmt =
mysqli_prepare(
    $conn,
    $sql
);

mysqli_stmt_bind_param(
    $stmt,
    "ssisi",
    $nome,
    $categoria,
    $valor,
    $logo,
    $id
);

mysqli_stmt_execute(
    $stmt
);

header(
    "Location: beneficio.php"
);

exit;

?>