<?php

$servidor = "localhost";
$usuario = "root";
$senha = "";
$banco = "staffhub";

$conn = mysqli_connect($servidor, $usuario, $senha, $banco);

if (!$conn) {
    die("Erro conexão: " . mysqli_connect_error());
}
