# Backups e recuperação

O sistema cria backups criptografados do banco MySQL e dos arquivos em `storage/app`, guardando-os em `storage/app/backups`. O `.env`, o código, `vendor`, `node_modules` e a pasta dos próprios backups não são incluídos.

## Configuração

No `.env` local, defina uma senha longa e exclusiva para criptografar o arquivo:

```dotenv
BACKUP_ARCHIVE_PASSWORD=defina-uma-senha-forte-e-exclusiva
```

Guarde a senha num gestor de senhas. Sem ela, não será possível abrir os arquivos; não a envie por chat nem a grave no Git. No Laragon, o caminho do `mysqldump` já tem um padrão para a instalação local. Se sua versão estiver em outra pasta, ajuste:

```dotenv
DB_DUMP_BINARY_PATH=C:/laragon/bin/mysql/mysql-8.0.30-winx64/bin
```

Em servidores Linux, deixe `DB_DUMP_BINARY_PATH` vazio se `mysqldump` estiver no `PATH`.

## Execução e agendamento

No terminal do projeto, crie um backup manual com:

```powershell
php artisan school:backup
```

Liste os backups existentes com:

```powershell
php artisan backup:list
```

O sistema está configurado para criar um backup diariamente às 23:00 e limpar cópias antigas às 23:30. No Windows, o agendamento depende do Agendador de Tarefas: configure uma tarefa para executar `php artisan schedule:run` a cada minuto, usando a pasta do projeto como diretório inicial e o PHP do Laragon como programa. Ajuste o caminho se a versão do PHP for diferente.

A retenção mantém cópias frequentes por 30 dias, diárias por 90 dias, semanais por 52 semanas, mensais por 24 meses e anuais por 5 anos, até o limite configurado de 5 GB.

## Recuperação

1. Interrompa a aplicação e o agendador durante a recuperação.
2. Faça uma cópia do banco e de `storage/app` atuais antes de substituir qualquer dado.
3. Abra o ZIP com 7-Zip, informe `BACKUP_ARCHIVE_PASSWORD` e extraia para uma pasta temporária fora de `public` e `storage/app/backups`.
4. Localize o dump `.sql` em `db-dumps`. Importe-o para o banco correto usando o cliente MySQL do Laragon; confirme host, banco e utilizador antes de executar. No Prompt de Comando do Windows, o formato é `mysql -h 127.0.0.1 -P 3306 -u root -p nome_do_banco < caminho\para\database.sql`; o cliente solicitará a senha.
5. Copie os arquivos extraídos do backup para os locais correspondentes dentro de `storage/app`, sem substituir `storage/app/backups`.
6. Limpe os caches do Laravel e confira login, alunos, matrículas, notas e financeiro antes de reabrir o sistema.

Faça primeiro uma simulação numa cópia de teste, nunca diretamente em produção. O backup configurado fica no mesmo disco da aplicação; para proteger contra perda ou falha desse disco, copie os ZIPs periodicamente para outro disco ou armazenamento externo seguro.