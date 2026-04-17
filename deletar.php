<?php

include("conexao.php");

$id = $_GET['id'];

$sql = "DELETE FROM membros WHERE id = $id";

mysqli_query($conn,$sql);

header("Location:membros.php");

?>