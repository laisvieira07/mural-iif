# MuralIF

Um mural compartilhado para organizar tarefas da equipe. Cada pessoa cria uma conta e, depois de entrar, pode publicar e acompanhar as tarefas no mesmo quadro.

O projeto usa PHP e MySQL. Para rodar localmente, você pode usar o XAMPP.

## O que precisa

- XAMPP com Apache e MySQL iniciados
- PHP com PDO, PDO MySQL e mbstring habilitados (já incluídos na instalação padrão do XAMPP)

## Como iniciar no XAMPP

1. Coloque a pasta `Mural-IF` em `C:\xampp\htdocs`.
2. No painel do XAMPP, inicie **Apache** e **MySQL**.
3. Abra [phpMyAdmin](http://localhost/phpmyadmin), clique em **Importar** e selecione `database/muralif.sql`. Isso cria o banco e as tabelas do mural.
4. Configure o acesso ao banco no Apache. No arquivo `C:\xampp\apache\conf\httpd.conf`, adicione:

   ```apache
   SetEnv MURALIF_DB_HOST "127.0.0.1"
   SetEnv MURALIF_DB_NAME "muralif"
   SetEnv MURALIF_DB_USER "root"
   SetEnv MURALIF_DB_PASSWORD ""
   ```

   Essas credenciais são as padrão em muitas instalações locais do XAMPP. Se você configurou uma senha para o MySQL, informe-a em `MURALIF_DB_PASSWORD`. Depois, reinicie o Apache para aplicar a configuração.

5. Abra a página de cadastro e crie sua conta. A matrícula deve ter 14 números.
6. Entre com a matrícula e a senha para acessar o mural.

## Pastas e arquivos

```text
Mural-IF/
├── api/                 # Operações do mural
├── assets/
│   ├── css/             # Estilos
│   └── js/              # Interface e comunicação com a API
├── config/              # Conexão, sessão e autenticação
├── database/            # Estrutura do banco de dados
├── cadastro.php         # Criação de conta
├── index.php            # Mural (requer login)
├── login.php            # Acesso à conta
└── logout.php           # Encerramento da sessão
```

## Sobre as tarefas

As tarefas ficam salvas no banco, não no navegador. Por isso, quem entrar no mesmo mural vê o quadro compartilhado. A lista é atualizada automaticamente a cada 12 segundos.

Para testar o compartilhamento, abra o mural em dois navegadores, crie contas diferentes e publique uma tarefa em um deles. Ela deve aparecer no outro após a atualização.

## Acessar de outro dispositivo

Para usar o celular na mesma rede Wi-Fi, abra no navegador do celular o endereço IP local do computador que está rodando o XAMPP, seguido de `/Mural-IF/`. O IP pode mudar; no Windows, você pode encontrá-lo executando `ipconfig` e procurando o **Endereço IPv4** da rede Wi-Fi.

Para acessar de outra rede, o projeto precisa estar hospedado em um servidor acessível pela internet. Não exponha diretamente o XAMPP à internet sem configurar segurança, HTTPS e permissões adequadas.

## Links para abrir o site

Estes endereços funcionam no computador que está rodando o XAMPP:

- [Abrir o mural](http://localhost/Mural-IF/)
- [Entrar](http://localhost/Mural-IF/login.php)
- [Criar uma conta](http://localhost/Mural-IF/cadastro.php)
