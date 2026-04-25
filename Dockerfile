# 1. Imagem base: Node.js versão 18
FROM node:18
# 2. Define o diretório de trabalho dentro do container
WORKDIR /app
# 3. Copia os arquivos de dependências
COPY package*.json ./
# 4. Instala as dependências
RUN npm install
# 5. Copia o restante do código
COPY . .
# 6. Expõe a porta que a aplicação usa
EXPOSE 3000
# 7. Comando que inicia a aplicação
CMD ["node", "index.js"]

