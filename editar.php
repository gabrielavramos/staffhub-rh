<?php

include("conexao.php");

$id = $_GET['id'];

$sql = "SELECT * FROM membros WHERE id=$id";

$result = mysqli_query($conn,$sql);

$membro = mysqli_fetch_assoc($result);

?>

<form method="POST">

<input type="text" name="nome" value="<?= $membro['nome'] ?>">

<input type="email" name="email" value="<?= $membro['email'] ?>">

<input type="text" name="empresa" value="<?= $membro['empresa'] ?>">

<input type="text" name="codigo" value="<?= $membro['codigo'] ?>">

<input type="text" name="senha" value="<?= $membro['senha'] ?>">

<button>Atualizar</button>

</form>

<?php

if($_POST){

$nome = $_POST['nome'];
$email = $_POST['email'];
$empresa = $_POST['empresa'];
$codigo = $_POST['codigo'];
$senha = $_POST['senha'];

$sql = "UPDATE membros SET
nome='$nome',
email='$email',
empresa='$empresa',
codigo='$codigo',
senha='$senha'
WHERE id=$id";

mysqli_query($conn,$sql);

header("Location:membros.php");

}

?>