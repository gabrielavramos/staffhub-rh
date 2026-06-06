<?php
session_start();
include("../conexao.php");



if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../login.html");
    exit;
}

$id = $_SESSION['id_usuario'];

$sqlUsuario = "SELECT * FROM membros WHERE id = ?";

$stmtUsuario = mysqli_prepare(
    $conn,
    $sqlUsuario
);

mysqli_stmt_bind_param(
    $stmtUsuario,
    "i",
    $id
);

mysqli_stmt_execute(
    $stmtUsuario
);

$resultadoUsuario =
mysqli_stmt_get_result(
    $stmtUsuario
);

$usuario =
mysqli_fetch_assoc(
    $resultadoUsuario
);

/*
=================================
EXCLUIR BENEFÍCIO
=================================
*/

if(isset($_GET['excluir'])){

    $id = (int)$_GET['excluir'];

    mysqli_query(
        $conn,
        "DELETE FROM beneficios WHERE id = $id"
    );

    header("Location: beneficios.php");
    exit;
}

/*
=================================
CADASTRAR BENEFÍCIO
=================================
*/

if(isset($_POST['salvar'])){

    $nome = $_POST['nome'];
    $descricao = $_POST['descricao'];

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
            descricao,
            logo
        )
        VALUES
        (
            ?, ?, ?
        )
    ";

    $stmt = mysqli_prepare(
        $conn,
        $sql
    );

    mysqli_stmt_bind_param(
        $stmt,
        "sss",
        $nome,
        $descricao,
        $logo
    );

    mysqli_stmt_execute($stmt);

    header("Location: beneficios.php");
    exit;
}

/*
=================================
LISTAR BENEFÍCIOS
=================================
*/

$resultado =
mysqli_query(
    $conn,
    "SELECT * FROM beneficios ORDER BY nome"
);

?>

<!DOCTYPE html>
<html lang="pt-br">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Benefícios - StaffHub</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Segoe UI',sans-serif;
}

body{
    display:flex;
    min-height:100vh;
    background:#f4f4f4;
}

/* SIDEBAR */

.sidebar{
    width:110px;
    background:#07156e;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:space-between;
    padding:20px 0;
}

.logo{
    width:70px;
}

.menu{
    display:flex;
    flex-direction:column;
    gap:60px;
}

.menu a,
.logout{
    color:white;
    text-decoration:none;
    font-size:32px;
}

/* MAIN */

.main{
    flex:1;
    padding:40px 60px;
}

/* PESQUISA */

.search{
    width:450px;
    background:#cfd8ee;
    border-radius:30px;
    padding:12px 25px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:40px;
}

.search input{
    border:none;
    background:none;
    width:100%;
    outline:none;
}

/* MENU */

.tabs{
    display:flex;
    gap:40px;
    margin-bottom:30px;
    padding-bottom:10px;
    border-bottom:1px solid #ccc;
}

.tabs a{
    text-decoration:none;
    color:#111;
}

/* TITULO */

.titulo{
    margin-bottom:30px;
    color:#07156e;
}

/* GRID */

.beneficios-grid{

    display:grid;

    grid-template-columns:
    repeat(auto-fill,minmax(220px,1fr));

    gap:25px;
}

.profile-card{
    background:#cfd8ee;
    border-radius:4px;
    padding:20px;
    display:flex;
    align-items:center;
    gap:30px;
}

.avatar{
    width:110px;
    height:110px;
    border:2px solid #333;
    border-radius:50%;
    display:flex;
    justify-content:center;
    align-items:center;
    font-size:60px;
    color:#333;
}

.info{
    display:flex;
    gap:50px;
}

.info-section{
    padding-right:40px;
    border-right:1px solid #666;
}

.info-section:last-child{
    border-right:none;
}

.info-section h3{
    margin-bottom:10px;
}

.info-section p{
    font-size:20px;
}


/* CARD */

.beneficio-card{

    background:white;

    border-radius:12px;

    padding:15px;

    box-shadow:
    0 2px 8px rgba(0,0,0,.1);

    display:flex;
    flex-direction:column;
    align-items:center;

    transition:.3s;
}

.beneficio-card:hover{
    transform:translateY(-4px);
}

.beneficio-card img{

    width:130px;
    height:130px;

    object-fit:cover;

    border-radius:10px;

    margin-bottom:15px;
}

.beneficio-card h3{

    margin-bottom:8px;

    text-align:center;
}

.beneficio-card p{

    text-align:center;

    color:#555;

    font-size:14px;
}

/* AÇÕES */

.acoes{

    width:100%;

    display:flex;

    justify-content:flex-end;

    gap:15px;

    margin-bottom:10px;
}

.acoes a{

    color:#07156e;

    text-decoration:none;
}

/* ADD CARD */

.add-card{

    background:#cfd8ee;

    min-height:280px;

    cursor:pointer;

    justify-content:center;
}

.add-card i{

    font-size:60px;

    color:#07156e;
}

.add-card span{

    margin-top:10px;

    font-weight:bold;
}

/* MODAL */

.modal{

    display:none;

    position:fixed;

    left:0;
    top:0;

    width:100%;
    height:100%;

    background:rgba(0,0,0,.5);
}

.modal-content{

    background:white;

    width:450px;

    padding:30px;

    border-radius:10px;

    margin:80px auto;

    position:relative;
}

.close{

    position:absolute;

    right:20px;
    top:10px;

    font-size:30px;

    cursor:pointer;
}

form{

    display:flex;
    flex-direction:column;

    gap:15px;

    margin-top:20px;
}

input,
textarea{

    padding:10px;

    border:1px solid #ccc;

    border-radius:6px;
}

button{

    background:#07156e;

    color:white;

    border:none;

    padding:12px;

    border-radius:6px;

    cursor:pointer;
}

button:hover{
    opacity:.9;
}



</style>

</head>

<body>

<div class="sidebar">

    <img
    src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png"
    class="logo">

    <div class="menu">

        <a href="../perfil.php">
            <i class="fa-regular fa-user"></i>
        </a>

        <a href="#">
            <i class="fa-regular fa-star"></i>
        </a>

        <a href="#">
            <i class="fa-regular fa-comments"></i>
        </a>

        <a href="#">
            <i class="fa-solid fa-sitemap"></i>
        </a>

    </div>

    <a href="../login.html" class="logout">
        <i class="fa-solid fa-arrow-right-from-bracket"></i>
    </a>


</div>

<div class="main">

    <div class="search">

        <input
        type="text"
        placeholder="Pesquisar...">

        <i
        class="fa-solid fa-magnifying-glass">
        </i>

    </div>



    <!-- PERFIL -->

    <div class="profile-card">

        <div class="avatar">
            <i class="fa-regular fa-user"></i>
        </div>

        <div class="info">

            <div class="info-section">
                <h3>Nome</h3>
                <p><?= htmlspecialchars($usuario['nome']) ?></p>
            </div>

            <div class="info-section">
                <h3>Cargo</h3>
                 <p><?= htmlspecialchars($usuario['cargo']) ?></p>
            </div>

            <div class="info-section">
                <h3>Empresa</h3>
                <p><?= htmlspecialchars($usuario['empresa']) ?></p>
            </div>
        </div>

    </div>

    <div class="tabs">

        <a href="../perfil.php">
            Resumo
        </a>

        <a href="#">
            Mural Corporativo
        </a>

        <a href="#">
            Gerenciar
        </a>

        <a href="../beneficios/beneficios.php">
            Benefícios
        </a>

    </div>

    <h1 class="titulo">
        Benefícios
    </h1>

    <div class="beneficios-grid">

        <?php while($beneficio = mysqli_fetch_assoc($resultado)){ ?>

        <div class="beneficio-card">

            <div class="acoes">

                <a
                href="#">

                    <i
                    class="fa-solid fa-pen">
                    </i>

                </a>

                <a
                href="?excluir=<?= $beneficio['id'] ?>"
                onclick="return confirm('Excluir benefício?')">

                    <i
                    class="fa-solid fa-trash">
                    </i>

                </a>

            </div>

            <img
            src="../uploads/<?= htmlspecialchars($beneficio['logo']) ?>"
            alt="<?= htmlspecialchars($beneficio['nome']) ?>">

            <h3>
                <?= htmlspecialchars($beneficio['nome']) ?>
            </h3>

            <p>
                <?= htmlspecialchars($beneficio['descricao']) ?>
            </p>

        </div>

        <?php } ?>

        <div
        class="beneficio-card add-card"
        onclick="abrirModal()">

            <i class="fa-solid fa-plus"></i>

            <span>
                Novo Benefício
            </span>

        </div>

    </div>

</div>

<div
id="modalBeneficio"
class="modal">

    <div class="modal-content">

        <span
        class="close"
        onclick="fecharModal()">

            &times;

        </span>

        <h2>
            Novo Benefício
        </h2>

        <form
        method="POST"
        enctype="multipart/form-data">

            <input
            type="text"
            name="nome"
            placeholder="Nome do benefício"
            required>

            <textarea
            name="descricao"
            placeholder="Descrição">
            </textarea>

            <input
            type="file"
            name="logo"
            accept="image/*"
            required>

            <button
            type="submit"
            name="salvar">

                Salvar

            </button>

        </form>

    </div>

</div>

<script>

function abrirModal(){

    document
    .getElementById(
        "modalBeneficio"
    )
    .style.display = "block";
}

function fecharModal(){

    document
    .getElementById(
        "modalBeneficio"
    )
    .style.display = "none";
}

window.onclick = function(event){

    let modal =
    document.getElementById(
        "modalBeneficio"
    );

    if(event.target == modal){

        modal.style.display =
        "none";
    }
}

</script>

</body>
</html>