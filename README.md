# Gestão Escolar

Aplicação web para escolas angolanas, do Ensino Primário ao II Ciclo. Cobre o ano lectivo completo: matrículas, horários, chamada, notas, pautas, resultados anuais, propinas, caixa e documentos escolares.

Feita em Laravel 10, PHP 8.1+, MySQL 8, Bootstrap 5 e Vite. Os PDFs são gerados com DomPDF.

- [Guia do utilizador](docs/guia-do-utilizador.md)
- [Backups e recuperação](docs/backup-and-restore.md)
- [Melhorias de Dezembro de 2026](docs/melhorias-dezembro-2026.md)

## O ano lectivo, de ponta a ponta

```mermaid
flowchart TD
    A["<b>Admin</b><br/>Configura a escola e cria as contas"] --> B["<b>Direcção</b><br/>Ano lectivo, classes, disciplinas, salas"]
    B --> C["<b>Direcção</b><br/>Turmas, professores, horários e taxas"]
    C --> D["<b>Secretaria</b><br/>Regista e matricula os alunos"]
    D --> E["<b>Secretaria</b><br/>Cobra taxas e propinas"]
    D --> F["<b>Professor</b><br/>Faz a chamada e lança as notas"]
    F --> G["<b>Direcção</b><br/>Fecha as pautas dos 3 trimestres"]
    G --> H{"Há alunos<br/>em recurso?"}
    H -- Sim --> I["<b>Direcção</b><br/>Lança as notas de recurso"]
    H -- Não --> J["<b>Direcção</b><br/>Confirma os resultados anuais"]
    I --> J
    J --> K{"Resultado"}
    K -- Transita --> L["<b>Secretaria</b><br/>Renova na classe seguinte"]
    K -- Repete --> M["<b>Secretaria</b><br/>Renova na mesma classe"]
    K -- Conclui --> N["<b>Secretaria</b><br/>Emite o certificado"]
    L --> O["Novo ano lectivo"]
    M --> O
    O -.-> C
```

## Perfis

| Área | Admin | Direcção | Secretaria | Professor |
|---|:-:|:-:|:-:|:-:|
| Configurações da escola e utilizadores | ✔ | | | |
| Ano lectivo, classes, disciplinas, salas, taxas | ✔ | ✔ | | |
| Criar turmas, atribuir professores e horários | ✔ | ✔ | | |
| Fechar pautas, recurso e resultados anuais | ✔ | ✔ | | |
| Auditoria | ✔ | ✔ | | |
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

```mermaid
flowchart TD
    A["Notas dos 3 trimestres"] --> F{"Reprovado<br/>por faltas? *"}
    F -- Sim --> R["REPETE"]
    F -- Não --> B{"Falta alguma<br/>nota ou exame?"}
    B -- Sim --> P["PENDENTE"]
    B -- Não --> C{"Há negativas?"}
    C -- Não --> T["TRANSITA<br/>ou CONCLUI"]
    C -- Sim --> D{"Admitido<br/>a recurso? *"}
    D -- Sim --> E["Exame de Recurso"]
    E -- Positiva --> T
    E -- Negativa --> R
    D -- Não --> G{"Pode transitar<br/>com negativas? *"}
    G -- Sim --> H["TRANSITA (C)<br/>com Exame Extraordinário"]
    G -- Não --> R
```

As regras com `*` são do Decreto Executivo n.º 106/26. Vêm desligadas e activam-se em **Configurações → Regras de avaliação**; as condições estão no [guia, secção 6.2](docs/guia-do-utilizador.md). Só um resultado confirmado pela Direcção permite renovar a matrícula, e alterar uma nota anula essa confirmação.

> Confirme com a Direcção Pedagógica os pesos do exame e a regra da 13.ª Classe antes de emitir pautas oficiais.

## Documentos pagos

Cada documento com valor definido em **Valores das Taxas** exige pagamento antes da emissão. Sem valor definido, é gratuito.

```mermaid
sequenceDiagram
    actor S as Secretaria
    participant D as Documentos
    participant F as Financeiro
    S->>D: Pede o documento
    alt Certificado sem conclusão confirmada
        D-->>S: Recusa, sem cobrar
    else Ainda não foi pago
        D->>F: Cria a cobrança
        D-->>S: Pede o pagamento
        S->>F: Regista o recebimento
        S->>D: Pede de novo
        D-->>S: PDF
    else Já foi pago
        D-->>S: PDF
    end
```

Uma segunda via gera nova cobrança. Repetir o pedido nos 5 minutos seguintes não.

## Dados principais

```mermaid
erDiagram
    ALUNO ||--o{ MATRICULA : tem
    ANO_LECTIVO ||--o{ TURMA : organiza
    CLASSE ||--o{ TURMA : define
    CLASSE ||--o{ DISCIPLINA : inclui
    CURSO |o--o{ DISCIPLINA : especifica
    TURMA ||--o{ MATRICULA : recebe
    TURMA ||--o{ HORARIO : cumpre
    MATRICULA ||--o{ NOTA : regista
    MATRICULA ||--o{ PRESENCA : regista
    MATRICULA ||--o{ MENSALIDADE : gera
    MATRICULA ||--o| RESULTADO_ANUAL : obtem
    DISCIPLINA ||--o{ NOTA : avalia
    MENSALIDADE ||--o{ PAGAMENTO : recebe
```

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
| `app/Http/Controllers` | Um controlador por módulo |
| `resources/views` | Ecrãs e modelos dos PDFs |
| `routes/web.php` | Rotas e perfis autorizados |
| `database/migrations` | Estrutura da base de dados |
| `tests` | Testes automáticos |

Para mudar uma regra de aprovação, comece em `app/Services/CalculadoraResultadoAnual.php`: a pauta, a mini pauta e a confirmação usam todas esse cálculo.
