<?php
session_start();

include("conexao.php");

$email = $_POST['email'];
$senha = $_POST['senha'];

$sql = "SELECT * FROM membros
        WHERE email = '$email'
        AND senha = '$senha'";

$resultado = mysqli_query($conn, $sql);

if(mysqli_num_rows($resultado) > 0){

    $usuario = mysqli_fetch_assoc($resultado);

    $_SESSION['id_usuario'] = $usuario['id'];

    header("Location: perfil.php");
    exit;

}else{
    echo "Login inválido";
}
?>