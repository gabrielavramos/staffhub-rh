function soma(a, b) {
return a + b;
}
// Teste automatizado
if (soma(2, 2) !== 4) {
throw new Error("Teste falhou!");
}
console.log("Teste passou com sucesso!");
