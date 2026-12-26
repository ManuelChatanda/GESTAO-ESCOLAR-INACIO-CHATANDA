# Gestão Escolar

Aplicação web para escolas angolanas, do Ensino Primário ao II Ciclo. Cobre o ano lectivo completo: matrículas, horários, chamada, notas, pautas, resultados anuais, propinas, caixa e documentos escolares.

Feita em Laravel 10, PHP 8.1+, MySQL 8, Bootstrap 5 e Vite. Os PDFs são gerados com DomPDF.

- [Guia do utilizador](docs/guia-do-utilizador.md)
- [Modelos de documentos](docs/modelos-de-documentos.md)
- [Backups e recuperação](docs/backup-and-restore.md)
- [Melhorias de Dezembro de 2026](docs/melhorias-dezembro-2026.md)

## O ano lectivo, de ponta a ponta

<img src="docs/diagramas/ano-lectivo.png" width="560" alt="Fluxo do ano lectivo: o admin configura, a direcção prepara, a secretaria matricula e cobra, o professor lança notas, a direcção confirma e a secretaria renova ou emite o certificado">

## Perfis

| Área | Admin | Direcção | Secretaria | Professor |
|---|:-:|:-:|:-:|:-:|
| Configurações da escola e utilizadores | ✔ | | | |
| Ano lectivo, classes, disciplinas, salas, taxas | ✔ | ✔ | | |
| Criar turmas, atribuir professores e horários | ✔ | ✔ | | |
| Fechar pautas, recurso e resultados anuais | ✔ | ✔ | | |
| Auditoria | ✔ | ✔ | | |
| Modelos de cartão, certificado e declarações | ✔ | | | |
| Alunos, matrículas e transferências | ✔ | ✔ | ✔ | |
| Financeiro, caixa e documentos escolares | ✔ | ✔ | ✔ | |
| Consultar a pauta geral | ✔ | ✔ | ✔ | |
| Notas, avaliação contínua e chamada | ✔ | ✔ | | Só as suas |
| Consultar turmas e horários | ✔ | ✔ | ✔ | Só os seus |

Não há registo público: o admin cria todas as contas. Só o admin reabre um caixa fechado.

## Como se calcula o resultado

A média trimestral (MT) junta a avaliação contínua (MAC), a prova do professor (NPP) e a prova trimestral (NPT).

| Média | Fórmula | Quando |
|---|---|---|
| MT | (MAC + NPP + NPT) / 3 | Cada trimestre |
| MFD | (MT1 + MT2 + MT3) / 3 | Disciplina sem Exame Nacional |
| MFED | 60% × MT3 + 40% × Exame | 6.ª e 9.ª, com Exame Nacional |
| MFED | 50% × MT3 + 50% × Exame | 12.ª, com Exame Nacional |

A positiva é 5 na 5.ª e 6.ª Classes (escala de 1 a 10) e 10 no Ensino Secundário (escala de 0 a 20). Da 1.ª à 4.ª a avaliação é qualitativa.

<img src="docs/diagramas/resultado.png" width="560" alt="Decisão do resultado anual: faltas, notas em falta, negativas, recurso e transição com negativas">

As regras com `*` são do Decreto Executivo n.º 106/26. Vêm desligadas e activam-se em **Configurações → Regras de avaliação**; as condições estão no [guia, secção 6.2](docs/guia-do-utilizador.md). Só um resultado confirmado pela Direcção permite renovar a matrícula, e alterar uma nota anula essa confirmação.

> Confirme com a Direcção Pedagógica os pesos do exame e a regra da 13.ª Classe antes de emitir pautas oficiais.

## Documentos pagos

Cada documento com valor definido em **Valores das Taxas** exige pagamento antes da emissão. Sem valor definido, é gratuito.

<img src="docs/diagramas/documentos-pagos.png" width="560" alt="Emissão de um documento pago: pedido, cobrança, pagamento e PDF">

Cada documento usa o modelo que a escola tiver [em uso](docs/modelos-de-documentos.md) ou, se não houver nenhum, o desenho de origem do sistema.

Uma segunda via gera nova cobrança. Repetir o pedido nos 5 minutos seguintes não.

## Dados principais

<img src="docs/diagramas/dados.png" width="760" alt="Relações entre aluno, matrícula, turma, notas, presenças, mensalidades e resultado anual">

A matrícula é o centro do sistema: liga o aluno a uma turma num ano lectivo, e dela dependem notas, faltas, cobranças e o resultado anual. Uma disciplina ligada a um curso conta como específica.

## Instalar

Precisa de PHP 8.1+ (com `gd`, `zip` e `pdo_mysql`), Composer, Node.js 18+ e MySQL 8. No Windows, o Laragon serve.

1. Descarregar e instalar as dependências:

   ```bash
   git clone https://github.com/ManuelChatanda/GESTAO-ESCOLAR-INACIO-CHATANDA.git
   cd GESTAO-ESCOLAR-INACIO-CHATANDA
   composer install
   npm install
   ```

2. Copiar `.env.example` para `.env` e gerar a chave com `php artisan key:generate`.

3. Criar uma base de dados vazia e preencher o `.env`:

   | Variável | Para quê |
   |---|---|
   | `APP_ENV`, `APP_DEBUG` | Numa escola: `production` e `false` |
   | `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Ligação ao MySQL |
   | `ADMIN_PASSWORD` | Senha inicial do admin. Vazia: é gerada e mostrada no passo 4 |
   | `LICENCA_EMAIL`, `LICENCA_CODIGO` | Renovar a licença em `/renovar-licenca`. Vazias: renovação desactivada |
   | `BACKUP_ARCHIVE_PASSWORD` | Cifrar os backups |

4. Criar as tabelas, os dados de base e os ficheiros do ecrã:

   ```bash
   php artisan migrate --seed
   php artisan storage:link
   npm run build
   ```

5. Arrancar com `php artisan serve` e abrir `http://127.0.0.1:8000`. O primeiro utilizador é `admin@gmail.com`.

Em ambiente `local`, o passo 4 cria também contas de teste de professor e secretaria.

### Actualizar

Faça primeiro um backup.

```bash
git pull
composer install
npm install
npm run build
php artisan migrate
```

### Tarefas automáticas

Agende `php artisan schedule:run` para correr a cada minuto.

| Hora | Tarefa |
|---|---|
| 06:00 | Gera os alertas escolares |
| 23:00 | Faz o backup |
| 23:30 | Apaga backups antigos |

## Testes

Os testes precisam de MySQL, porque as migrations não correm em SQLite. **Use uma base de dados só para testes: o seu conteúdo é apagado.**

```bash
DB_CONNECTION=mysql DB_DATABASE=escola_testes php vendor/bin/phpunit
```

No PowerShell:

```powershell
$env:DB_CONNECTION = 'mysql'; $env:DB_DATABASE = 'escola_testes'; php vendor/bin/phpunit
```

Use `phpunit` directamente: `php artisan test` ignora estas variáveis quando já existem no `.env`.

## Onde está cada coisa

| Pasta | Conteúdo |
|---|---|
| `app/Services` | Cálculo de notas, resultado anual, faltas, taxas e financeiro |
| `app/Services/Modelos` | Modelos de documentos: campos, importação do Word e PDF |
| `app/Http/Controllers` | Um controlador por módulo |
| `resources/views` | Ecrãs e modelos dos PDFs |
| `routes/web.php` | Rotas e perfis autorizados |
| `database/migrations` | Estrutura da base de dados |
| `tests` | Testes automáticos |
| `docs/diagramas` | Diagramas deste README: imagem `.png` e texto Mermaid `.mmd` |

Para mudar uma regra de aprovação, comece em `app/Services/CalculadoraResultadoAnual.php`: a pauta, a mini pauta e a confirmação usam todas esse cálculo.
