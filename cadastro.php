const mysql = require("mysql2");

// ================== VALIDAÇÕES ==================

function validarSenha(senha) {
  const numeros = senha.match(/\d/g);
  return numeros && numeros.length >= 2;
}

function validarEmail(email) {
  return email.includes("@") && email.includes(".com");
}

function validarCodigo(codigo) {
  return /^[0-9]+$/.test(codigo);
}

// ================== TESTE DO CÓDIGO ==================

function testarCodigo() {
  console.log("Iniciando teste do campo código...");

  // válido
  if (!validarCodigo("123")) {
    console.error("Erro: código numérico não passou ❌");
    process.exit(1);
  }

  console.log("Código numérico OK ✔");

  // inválido
  if (validarCodigo("12A")) {
    console.error("Erro: código com letra passou ❌");
    process.exit(1);
  }

  console.log("Código com letra bloqueado ✔");
  console.log("Teste do código finalizado com sucesso ✔\n");
}

// ================== DADOS ==================

const dados = {
  nome: "Teste",
  email: "teste@teste.com",
  empresa: "Empresa",
  codigo: "123",
  senha: "123"
};

// ================== VALIDAÇÃO ==================

function validarDados(dados) {
  if (!validarSenha(dados.senha)) {
    throw new Error("Senha inválida");
  }

  if (!validarEmail(dados.email)) {
    throw new Error("Email inválido");
  }

  if (!validarCodigo(dados.codigo)) {
    throw new Error("Código inválido");
  }
}

// ================== CONEXÃO ==================

const connection = mysql.createConnection({
  host: "127.0.0.1",
  port: 3306,
  user: "root",
  password: "root",
  database: "staffhub"
});

// ================== EXECUÇÃO ==================

testarCodigo(); // 👈 roda o teste antes de tudo

connection.connect((err) => {
  if (err) {
    console.error("Erro na conexão:", err);
    process.exit(1);
  }

  console.log("Conectado ao banco ✔");

  try {
    validarDados(dados);
  } catch (error) {
    console.error(error.message);
    connection.end();
    process.exit(1);
  }

  // CREATE
  connection.query(
    "INSERT INTO membros (nome, email, empresa, codigo, senha) VALUES (?, ?, ?, ?, ?)",
    [dados.nome, dados.email, dados.empresa, dados.codigo, dados.senha],
    (err, result) => {
      if (err) {
        console.error("Erro no CREATE:", err);
        connection.end();
        process.exit(1);
      }

      const id = result.insertId;
      console.log("CREATE OK ✔");

      // READ
      connection.query(
        "SELECT * FROM membros WHERE id = ?",
        [id],
        (err, rows) => {
          if (err || rows.length === 0) {
            console.error("Erro no READ:", err);
            connection.end();
            process.exit(1);
          }

          console.log("READ OK ✔");

          // UPDATE
          connection.query(
            "UPDATE membros SET nome = ? WHERE id = ?",
            ["Teste Atualizado", id],
            (err) => {
              if (err) {
                console.error("Erro no UPDATE:", err);
                connection.end();
                process.exit(1);
              }

              console.log("UPDATE OK ✔");

              // DELETE
              connection.query(
                "DELETE FROM membros WHERE id = ?",
                [id],
                (err) => {
                  if (err) {
                    console.error("Erro no DELETE:", err);
                    connection.end();
                    process.exit(1);
                  }

                  console.log("DELETE OK ✔");
                  console.log("todos os testes passaram!!");

                  connection.end();
                  process.exit(0);
                }
              );
            }
          );
        }
      );
    }
  );
});

// segurança contra travamento
setTimeout(() => {
  console.error("Timeout: teste demorou demais");
  process.exit(1);
}, 20000);