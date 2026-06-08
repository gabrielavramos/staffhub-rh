<?php
session_start();
include("conexao.php");

// Verifica se o usuário está logado
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.html");
    exit;
}

$id = $_SESSION['id_usuario'];

$sql = "SELECT * FROM membros WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$resultado = mysqli_stmt_get_result($stmt);
$usuario = mysqli_fetch_assoc($resultado);

// Se não encontrar o usuário
if (!$usuario) {
    echo "Usuário não encontrado.";
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Perfil - StaffHub</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Segoe UI', sans-serif;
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
    font-size:32px;
    text-decoration:none;
    transition:.3s;
}

.menu a:hover,
.logout:hover{
    transform:scale(1.1);
}

/* CONTEÚDO */

.main{
    flex:1;
    padding:40px 60px;
}

/* BARRA PESQUISA */
.search{
    width:450px;
    background:#cfd8ee;
    border-radius:30px;
    padding:25px 25px;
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

.search i{
    color:#07156e;
}
/* PERFIL */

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

/* MENU SUPERIOR */

.tabs{
    display:flex;
    gap:50px;
    margin:30px 0;
    border-bottom:1px solid #999;
    padding-bottom:10px;
}

.tabs a{
    text-decoration:none;
    color:#111;
    font-size:20px;
}

/* CARDS */

.cards{
    display:grid;
    grid-template-columns:repeat(2, 300px);
    gap:40px;
}

.card{
    background:#cfd8ee;
    padding:25px;
    display:flex;
    align-items:center;
    gap:20px;
    cursor:pointer;
    transition:.3s;
}

.card:hover{
    transform:translateY(-4px);
}

.card i{
    font-size:35px;
    color:#333;
}

.card span{
    font-size:24px;
}

/* RESPONSIVO */

@media(max-width:900px){

    .profile-card{
        flex-direction:column;
    }

    .info{
        flex-direction:column;
    }

    .info-section{
        border-right:none;
        border-bottom:1px solid #999;
        padding-bottom:10px;
    }

    .cards{
        grid-template-columns:1fr;
    }

    .search{
        width:100%;
    }
}

</style>
</head>
<body>

<!-- MENU LATERAL -->

<div class="sidebar">

    <img src="https://upload.wikimedia.org/wikipedia/commons/a/af/Tux.png" class="logo">

    <div class="menu">
        <a href="perfil.php"><i class="fa-regular fa-user"></i></a>
        <a href="ferias.php" title="Férias"><i class="fa-regular fa-calendar-check"></i></a>
        <a href="registro-ponto.html" title="Ponto"><i class="fa-regular fa-clock"></i></a>
        <a href="membros.php" title="Membros"><i class="fa-solid fa-users"></i></a>
    </div>

    <a href="login.html" class="logout">
        <i class="fa-solid fa-arrow-right-from-bracket"></i>
    </a>

</div>

<!-- CONTEÚDO -->

<div class="main">

    <!-- PESQUISA -->

    <div class="search">
        <input type="text" placeholder="Pesquisar...">
        <i class="fa-solid fa-magnifying-glass"></i>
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

    <!-- MENU -->

    <div class="tabs">
        <a href="#">Resumo</a>
        <a href="#">Mural Corporativo</a>
        <a href="#">Gerenciar</a>
    </div>

    <!-- CARDS -->

    <div class="cards">

    <a href="beneficios/beneficio.php" style="text-decoration:none;color:inherit">
        <div class="card">
            <i class="fa-regular fa-star"></i>
            <span>Benefícios</span>
        </div>
    </a>

        <a href="atestados.php" style="text-decoration:none;color:inherit">
        <div class="card">
            <i class="fa-regular fa-comments"></i>
            <span>Atestados</span>
        </div>
        </a>

        <a href="ferias.php" style="text-decoration:none;color:inherit">
        <div class="card">
            <i class="fa-solid fa-umbrella-beach"></i>
            <span>Férias</span>
        </div>
        </a>

        <div class="card">
            <i class="fa-solid fa-sitemap"></i>
            <span>Gerenciar</span>
        </div>


        <a href="feedback.php" style="text-decoration:none;color:inherit">
    <div class="card">
        <i class="fa-solid fa-sitemap"></i>
        <span>Feedback</span>
    </div>
</a>

    </div>

</div>

</body>
</html>