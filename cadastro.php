<?php include("conexao.php"); ?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Cadastro</title>
</head>

<body>

<form method="POST">

<input type="text" name="nome" placeholder="Nome completo" required>

<input type="email" name="email" placeholder="E-mail corporativo" required>

<input type="text" name="empresa" placeholder="Empresa" required>

<input type="text" name="codigo" placeholder="Código funcionário" required>

<input type="password" name="senha" placeholder="Senha" required>

<button type="submit">Cadastrar</button>

</form>

<?php

if($_POST){

$nome = $_POST['nome'];
$email = $_POST['email'];
$empresa = $_POST['empresa'];
$codigo = $_POST['codigo'];
$senha = $_POST['senha'];

$sql = "INSERT INTO membros 
(nome,email,empresa,codigo,senha)
VALUES 
('$nome','$email','$empresa','$codigo','$senha')";

mysqli_query($conn,$sql);

header("Location:membros.php");

}

?>

</body>
</html>