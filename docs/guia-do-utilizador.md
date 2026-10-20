# Guia do Utilizador — Gestão Escolar

**Versão:** guia da versão atual do sistema  
**Público:** direção, secretaria, administração e professores  
**Objetivo:** orientar a configuração inicial e o uso diário da plataforma; também pode servir de roteiro para demonstrações em escolas.

> Este guia descreve as funções existentes no sistema. Regras de avaliação, transição de classe, documentos obrigatórios e procedimentos financeiros devem ser confirmados com cada escola antes da implantação e da assinatura do contrato.

## 1. Visão geral

O sistema centraliza cadastros escolares, turmas, matrículas, salas, avaliações, resultados anuais e operações financeiras. O menu lateral segue a sequência de trabalho: preparar o ano letivo, organizar turmas, cadastrar e matricular alunos, acompanhar o financeiro e tratar avaliações e resultados.

O cadastro pessoal do aluno é independente das matrículas anuais. O estudante mantém um único cadastro e pode ter uma matrícula em cada ano letivo.

## 2. Perfis e responsabilidades

| Perfil | Principais permissões |
|---|---|
| Admin | Gestão de utilizadores, configurações, turmas, matrículas, notas, financeiro, auditoria e resultados anuais. |
| Direção | Configuração académica, salas, turmas, atribuição de disciplinas/professores, pautas, fechamento de pautas, decisão anual e auditoria. |
| Secretaria | Cadastro e consulta de alunos, matrículas, transferências, financeiro, recibos, extratos e pauta final em PDF. |
| Professor | Consulta das turmas e disciplinas atribuídas e lançamento de notas nas disciplinas sob sua responsabilidade. |

As opções disponíveis variam conforme o perfil. As contas devem ser individuais; não compartilhe a conta de administrador.

## 3. Primeiro acesso e preparação da escola

### 3.1 Entrar no sistema

1. Abra o endereço da plataforma fornecido pela escola ou pela equipe de implantação.
2. Entre com seu e-mail e senha individuais.
3. Confira o nome e o perfil mostrados no cabeçalho.
4. Atualize os dados do perfil e troque a senha inicial, quando aplicável.
5. Escolha **Sair** ao terminar, especialmente em computadores partilhados.

As credenciais iniciais devem ser entregues por um canal seguro. Não inclua senhas em apresentações, documentos públicos ou grupos de mensagens.

### 3.2 Criar o ano letivo

Administração ou direção começa em **1. Preparar ano letivo → Anos Lectivos**.

1. Registe a designação, por exemplo, `2026/2027`.
2. Informe as datas de início e fim.
3. Ative o ano usado nas novas turmas e matrículas.
4. Confirme com a escola qual ano deve estar ativo.

O ano letivo associado à turma determina a que período pertence a matrícula.

### 3.3 Preparar a estrutura académica

Em **1. Preparar ano letivo**, configure os catálogos:

1. **Níveis de Ensino:** registe os níveis utilizados pela escola.
2. **Classes:** associe cada classe ao nível e à ordem correspondente.
3. **Cursos:** registe os cursos oferecidos, especialmente os que diferenciam turmas do II Ciclo.
4. **Disciplinas:** associe cada disciplina à classe e, quando necessário, ao curso.
5. **Salas:** cadastre código/número, bloco ou edifício, capacidade e estado.
6. **Utilizadores:** o admin cria contas individuais para direção, secretaria e professores.

A configuração dos níveis, classes, cursos e disciplinas afeta as opções ao criar turmas e lançar notas. Evite duplicados para a mesma classe ou disciplina.

### 3.4 Cadastrar salas

Acesse **1. Preparar ano letivo → Salas**.

1. Escolha **Nova sala**.
2. Informe um código único, como `B-03` ou `12`.
3. Preencha o bloco/edifício se a escola usar essa identificação.
4. Informe a capacidade máxima real.
5. Deixe a sala ativa para permitir novas associações.
6. Guarde.

Uma sala associada a uma turma não pode ser eliminada; deve ser inativada. A inativação impede novas atribuições e preserva as associações existentes.

### 3.5 Criar turmas e associar professores

Administração ou direção acessa **2. Organizar turmas → Turmas**.

1. Escolha **Nova Turma** e informe o nome, por exemplo, `7ª A`.
2. Selecione classe, ano letivo e, se aplicável, curso.
3. Selecione uma sala ativa, se a turma tiver sala fixa. A sala é opcional.
4. Defina a capacidade máxima da turma. Ela não pode exceder a capacidade da sala selecionada.
5. Guarde a turma.
6. Abra a turma, escolha **Gerir Disciplinas** e associe disciplinas e professores ativos.

A sala é associada à turma. Esta versão não inclui horários nem detecta conflitos de uso simultâneo da mesma sala.

## 4. Cadastro, matrícula e transferência

### 4.1 Cadastrar um aluno novo

Administração, direção ou secretaria acessa **3. Cadastrar e matricular → Alunos**.

1. Escolha **Cadastrar Aluno**.
2. Informe os dados pessoais e do encarregado solicitados.
3. O número de matrícula do aluno é gerado pelo sistema.
4. Guarde o cadastro; o fluxo encaminha para a matrícula inicial.

O cadastro pessoal é feito uma vez. Registe apenas os dados necessários conforme as regras da escola.

### 4.2 Fazer a matrícula inicial

1. Confirme o aluno selecionado.
2. Escolha uma turma do ano letivo atual.
3. Confira a ocupação e a disponibilidade de vagas.
4. Informe a data e confirme.

O sistema verifica a capacidade no servidor e impede ultrapassar o limite da turma.

### 4.3 Renovar a matrícula

A renovação parte da ficha do aluno e não cria outro cadastro pessoal.

1. Abra **Alunos** e consulte a ficha do estudante.
2. Na área da matrícula, escolha **Renovar matrícula**.
3. Se a direção registou **Transita** ou **Repete**, o sistema limita a escolha à classe indicada e sugere uma turma com vaga.
4. Se o resultado estiver **Pendente** ou não tiver sido registado, a tela avisa que a escolha manual deve ser confirmada com a direção.
5. Se o resultado for **Conclui**, a renovação é bloqueada.
6. Informe a data e confirme a matrícula do ano seguinte.

A renovação precisa ser de um ano letivo posterior ao último ano do aluno. A decisão é da direção; o sistema não promove automaticamente.

### 4.4 Transferir de turma no mesmo ano

1. Abra a ficha do aluno e localize a matrícula ativa do ano atual.
2. Escolha **Transferir de turma**.
3. Selecione uma turma de destino do mesmo ano letivo com vaga.
4. Informe data e, se necessário, motivo.
5. Confirme.

O sistema muda a turma atual e registra origem, destino, data, motivo e responsável. O histórico fica na ficha do aluno.

### 4.5 Cancelar uma matrícula

O cancelamento altera o estado da matrícula sem apagar o histórico. Para mudança de turma no mesmo ano, use **Transferir de turma**.

## 5. Ficha do aluno e lista de turma

A ficha do aluno reúne dados pessoais, matrícula atual, histórico de matrículas/transferências e acesso ao extrato financeiro para perfis autorizados. A lista da turma mostra apenas matrículas ativas daquele ano letivo.

Na ficha da turma, escolha **Lista de Alunos** para consultar ou exportar a relação. Estão disponíveis impressão pelo navegador e downloads em PDF, Excel (`.xlsx`), Word (`.docx`) e CSV. Os arquivos incluem identificação da turma e sala. Confira o ano letivo antes de partilhar; a lista contém dados pessoais.

## 6. Avaliação e pauta

### 6.1 Lançar notas na Mini-Pauta

Professor, admin ou direção acessa **5. Avaliar e encerrar o ano → Mini-Pauta**.

1. Selecione turma, disciplina e trimestre.
2. Confira se a lista corresponde aos alunos ativos da turma e do ano letivo.
3. Preencha as componentes apresentadas.
4. Guarde as notas.

O professor só pode gravar notas em disciplinas que lhe foram atribuídas. O sistema valida os valores no servidor e calcula médias/situações conforme os critérios programados.

### 6.2 Critérios atualmente configurados

A versão atual prevê:

- Até à 4.ª Classe do Primário: avaliação qualitativa, com Excelente, Bom, Suficiente e Insuficiente.
- 5.ª e 6.ª Classes do Primário: escala de 1 a 10; aprovação por disciplina a partir de 5.
- Ensino Secundário: escala de 0 a 20; aprovação por disciplina a partir de 10.
- Nas pautas numéricas, a média trimestral só é calculada quando MAC, prova do professor e prova trimestral estão preenchidas. O exame é registado separadamente.

Esses são os critérios implementados e devem ser validados pela escola antes do uso oficial, pois podem variar conforme o regulamento aplicável.

### 6.3 Fechar e reabrir uma pauta

Administração ou direção pode fechar a pauta de uma turma, disciplina e trimestre. Uma pauta fechada impede novos lançamentos e alterações. Apenas admin/direção pode reabri-la. Feche depois de conferir os lançamentos do período; o fechamento é registado na auditoria.

### 6.4 Emitir a Pauta Final

1. Abra **Pauta Final**.
2. Selecione turma e ano letivo.
3. Confira alunos e disciplinas.
4. Descarregue o PDF para revisão.

A pauta reúne os três trimestres. Para escalas numéricas, a média anual é informativa e só aparece quando os três resultados existem; não determina automaticamente a transição de classe.

### 6.5 Registar o resultado anual

Administração ou direção escolhe **Registar resultados anuais** na Pauta Final.

1. Confira médias/classificações e pendências por disciplina.
2. Registe a decisão da escola: Pendente, Transita, Repete ou Conclui.
3. Para Transita ou Repete, selecione a classe seguinte.
4. Se necessário, escreva uma observação e guarde.

O sistema registra quem tomou a decisão e quando. A decisão é manual e não substitui o conselho de classe nem as regras oficiais da escola.

## 7. Financeiro

O módulo é acessível a admin, direção e secretaria. Valores são apresentados em kwanzas (Kz).

### 7.1 Emitir cobranças mensais

1. Abra **4. Acompanhar a escola → Financeiro**.
2. Selecione turma, mês, ano civil, valor por aluno e vencimento.
3. Emita as cobranças.

As cobranças são geradas para matrículas ativas. Cobranças existentes para o mesmo aluno, mês e ano são preservadas.

### 7.2 Registar pagamentos

1. Localize a cobrança do aluno.
2. Escolha **Registar recebimento**.
3. Informe valor, data e método; inclua referência quando aplicável.
4. Guarde e descarregue o recibo PDF.

São aceites pagamentos parciais. O sistema calcula o saldo e rejeita pagamento acima do valor devido. Situações como pago, parcial e atrasado são calculadas a partir de valores e vencimentos.

### 7.3 Registar despesas

Informe categoria, descrição, valor, data, método e referência. Despesas são contabilizadas separadamente das mensalidades.

### 7.4 Consultar extrato de um aluno

Na ficha do aluno, escolha **Extrato financeiro** e selecione um ano letivo com matrícula. O extrato reúne total cobrado, pago, saldo em aberto, atrasos e recibos. O filtro usa o ano letivo da matrícula, mesmo que atravesse dois anos civis.

## 8. Auditoria

Administração e direção acessam **6. Controlo → Auditoria**. É possível filtrar por registo, ação, utilizador e período, e consultar dados anteriores e posteriores.

A auditoria registra eventos de notas, matrículas, mensalidades, pagamentos, transferências e resultados anuais. O histórico começa na ativação; não recupera alterações antigas nem ações feitas diretamente fora da aplicação.

## 9. Dashboard

O Dashboard apresenta resumos de alunos, turmas, disciplinas, classes e anos letivos conforme o perfil. Para direção e secretaria, também mostra cobranças pendentes, valores em dívida e alertas de atraso. Os cartões levam aos módulos correspondentes.

## 10. Backups e recuperação

O backup criptografado inclui o banco MySQL e arquivos de `storage/app`, guardados em `storage/app/backups`. Para ativá-lo:

1. Defina uma senha forte em `BACKUP_ARCHIVE_PASSWORD` no `.env` e guarde-a num gestor de senhas.
2. Confira `DB_DUMP_BINARY_PATH` se a pasta do `mysqldump` diferir da configuração local.
3. Crie um backup manual com `php artisan school:backup`.
4. No Windows, configure o Agendador de Tarefas para executar `php artisan schedule:run` a cada minuto.
5. Copie os ZIPs periodicamente para outro disco ou armazenamento externo.

O backup local sozinho não protege contra perda do disco da aplicação. Restaurações devem ser feitas com cópia prévia dos dados atuais e preferencialmente simuladas num ambiente de teste. Consulte [Backups e recuperação](backup-and-restore.md) para os passos completos.

## 11. Rotina recomendada

### Início do ano letivo

1. Confirmar ano ativo e datas.
2. Rever níveis, classes, cursos e disciplinas.
3. Cadastrar/ativar salas.
4. Criar contas e atribuir professores.
5. Criar turmas, definir capacidades e salas fixas, se aplicável.
6. Cadastrar alunos novos e concluir matrículas.
7. Renovar alunos que continuam, respeitando o resultado registado.
8. Conferir dados antes de emitir cobranças.

### Durante o ano

1. Atualizar dados cadastrais.
2. Registar transferências usando a ação própria.
3. Emitir cobranças, lançar pagamentos e entregar recibos.
4. Lançar notas nos períodos definidos pela escola.
5. Conferir pautas antes de fechar.
6. Acompanhar alertas no Dashboard e saldos nos extratos.

### Encerramento do ano

1. Conferir notas dos três períodos.
2. Emitir e revisar a Pauta Final.
3. A direção registra decisão anual e classe seguinte.
4. A secretaria usa a decisão para orientar a renovação.
5. Fazer e verificar backups antes de manutenção ou mudança de ano.

## 12. Escopo atual e validações antes do contrato

Para evitar apresentar como disponível algo que ainda não está operacional, valide estes pontos com a escola:

- **Presenças:** há estrutura de dados, mas ainda não há tela operacional de chamada.
- **Horários e conflitos de sala:** a sala é associada à turma; não há calendário nem detecção de uso simultâneo.
- **Promoção:** a decisão anual é manual; médias não promovem automaticamente.
- **Critérios académicos:** valide as escalas e limites programados com o regulamento da escola.
- **Backups:** dependem da senha no `.env` e do Agendador do Windows; armazenamento externo exige configuração adicional.
- **Documentos oficiais:** confirme cabeçalhos, assinaturas, marca e requisitos antes de usar PDFs oficialmente.

## 13. Roteiro de demonstração

1. Mostrar Dashboard e diferença de permissões por perfil.
2. Configurar ano letivo e catálogos.
3. Cadastrar sala e criar turma com capacidade compatível.
4. Cadastrar aluno e concluir matrícula.
5. Mostrar renovação e transferência na ficha do aluno.
6. Associar professor à disciplina e lançar nota de demonstração.
7. Emitir Pauta Final e registar um resultado anual de demonstração.
8. Emitir uma cobrança, registar pagamento parcial, abrir recibo e consultar extrato.
9. Exportar lista de turma em PDF, Excel, Word e CSV.
10. Mostrar auditoria e explicar a configuração necessária de backup.

Use dados fictícios na demonstração. Antes da contratação, valide perfis, critérios académicos, documentos, fluxo financeiro, migração de dados, armazenamento de backups e suporte esperado.
