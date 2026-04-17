<?php include("conexao.php"); ?>

<h2>Membros cadastrados</h2>

<table border="1">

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

<a href='editar.php?id=".$dados['id']."'>Editar</a>

<a href='deletar.php?id=".$dados['id']."'>Excluir</a>

</td>

</tr>

";

}

?>

</table>