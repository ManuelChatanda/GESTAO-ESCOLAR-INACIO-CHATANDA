# Guia do Utilizador — Gestão Escolar

**Versão:** guia da versão atual do sistema  
**Público:** direção, secretaria, administração e professores  
**Objetivo:** orientar a configuração inicial e o uso diário da plataforma; também pode servir de roteiro para demonstrações em escolas.

> Este guia descreve as funções existentes no sistema. Regras de avaliação, transição de classe, documentos obrigatórios e procedimentos financeiros devem ser confirmados com cada escola antes da implantação e da assinatura do contrato.

## 1. Visão geral

O sistema centraliza cadastros escolares, turmas, matrículas, salas, avaliações, resultados anuais e operações financeiras. O menu lateral segue a sequência de trabalho: preparar o ano letivo, organizar turmas, cadastrar e matricular alunos, acompanhar o financeiro e tratar avaliações e resultados.

O cadastro pessoal do aluno é independente das matrículas anuais. O estudante mantém um único cadastro e pode ter uma matrícula em cada ano letivo.

### Resumo rápido: ordem para preencher o sistema

Use esta sequência na primeira configuração. Os detalhes e as regras de cada módulo estão nas secções seguintes.

| Ordem | O que preencher | Onde / quem |
|---|---|---|
| 1 | Identificação da escola, contactos e logótipo. | **Configurações da Escola** — admin |
| 2 | Ano letivo e datas; níveis de ensino; classes; cursos e disciplinas. Deixe ativo o ano usado nas matrículas. | **Preparar ano letivo** — admin/direção |
| 3 | Valores das taxas por classe e ano, antes das matrículas novas. | **Valores das Taxas** — admin/direção |
| 4 | Contas individuais para direção, secretaria e professores; confirme o perfil e o estado de cada conta. | **Utilizadores** — admin |
| 5 | Salas e capacidade; turmas com classe, ano, curso, capacidade e sala, se aplicável. | **Salas** e **Turmas** — admin/direção |
| 6 | Disciplinas e professores atribuídos a cada turma; depois, dias, horas e salas das aulas. | **Gerir Disciplinas** e **Horários** — admin/direção |
| 7 | Dados pessoais dos alunos e documentos; em seguida, matrícula de cada aluno numa turma do ano ativo. | **Alunos** e **Matrículas** — admin/direção/secretaria |
| 8 | Cobranças, pagamentos e recibos; registe também as despesas da escola. | **Financeiro** — admin/direção/secretaria |
| 9 | Em cada período, lançar notas e registar a chamada por turma, disciplina e data. | **Mini-Pauta** e **Chamada / Assiduidade** — conforme o perfil |
| 10 | Rever e fechar pautas; emitir a pauta final; direção confirma resultados anuais calculáveis antes das renovações. | **Pautas** e **Resultados Anuais** — direção/admin |
| 11 | Acompanhar alertas e relatórios e manter backups configurados e guardados fora do computador da aplicação. | **Alertas**, **Relatórios** e procedimento de backup |

Antes de avançar de uma etapa, confira os registos e corrija duplicados ou dados incompletos. Faça primeiro um teste com dados fictícios e valide os critérios académicos e financeiros com a direção da escola.

## 2. Perfis e responsabilidades

| Perfil | Principais permissões |
|---|---|
| Admin | Gestão de utilizadores, configurações, turmas, horários, matrículas, documentos dos alunos, notas, financeiro, alertas, auditoria e resultados anuais. |
| Direção | Configuração académica, salas, turmas, horários, atribuição de disciplinas/professores, pautas, relatórios financeiros, alertas, fechamento de pautas, resultados anuais e auditoria. |
| Secretaria | Cadastro e consulta de alunos, documentos, matrículas, transferências, financeiro, relatórios, alertas, recibos, extratos e pauta final em PDF. |
| Professor | Consulta das turmas, horários e disciplinas atribuídas; lançamento de notas e registo/consulta da assiduidade nas disciplinas sob sua responsabilidade. |

As opções disponíveis variam conforme o perfil. As contas devem ser individuais; não compartilhe a conta de administrador.

## 3. Primeiro acesso e preparação da escola

### 3.1 Entrar no sistema

1. Abra o endereço da plataforma fornecido pela escola ou pela equipe de implantação.
2. Entre com seu e-mail e senha individuais.
3. Confira o nome e o perfil mostrados no cabeçalho.
4. Atualize os dados do perfil e troque a senha inicial, quando aplicável.
5. Escolha **Sair** ao terminar, especialmente em computadores partilhados.

Só o admin cria contas; não há registo público, e uma conta inativa não consegue entrar. As credenciais iniciais devem ser entregues por um canal seguro. Não inclua senhas em apresentações, documentos públicos ou grupos de mensagens.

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

A sala pode ficar associada à turma e também ser escolhida em cada aula no módulo **Horários**. Administração ou direção adiciona aulas semanais por turma, disciplina, professor, sala, dia e intervalo. O sistema impede sobreposição de horário para a mesma turma, professor ou sala. Professores podem consultar os próprios horários.

Configure as disciplinas e atribuições de professores antes de criar os horários; só é permitido agendar uma disciplina com um professor atribuído à turma.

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

Na matrícula de um aluno do tipo **Novo**, o sistema emite as taxas configuradas para matrícula, inscrição, cartão de estudante, transporte e uniforme, além da primeira propina. Configure os valores por classe e ano lectivo em **Valores das Taxas**; itens sem valor positivo configurado não são cobrados. Para alunos antigos, a renovação mantém a cobrança de renovação e a primeira propina, sem as taxas de cartão, transporte ou uniforme.

### 4.3 Renovar a matrícula

A renovação parte da ficha do aluno e não cria outro cadastro pessoal.

1. Abra **Alunos** e consulte a ficha do estudante.
2. Na área da matrícula, escolha **Renovar matrícula**.
3. A Direcção confirma em lote os resultados calculáveis na página de resultado anual, depois de fechar as pautas dos três trimestres.
4. Se a pauta anual ainda não foi confirmada ou o resultado estiver **Pendente**, a renovação fica bloqueada.
5. Se a decisão confirmada for **Transita** ou **Repete**, o sistema limita a escolha à classe indicada e sugere uma turma com vaga.
6. Se o resultado confirmado for **Conclui**, a renovação é bloqueada.
7. Informe a data e confirme a matrícula do ano seguinte.

A renovação precisa ser de um ano letivo posterior ao último ano do aluno. A confirmação é feita para os resultados calculáveis de toda a turma; os casos pendentes continuam a exigir revisão e não são renovados.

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

Na ficha, abra **Documentos** para anexar Bilhete de Identidade, certidão, fotografia, certificados, declarações ou outro ficheiro. São aceites PDF, imagens e documentos Word até 10 MB. Os ficheiros são privados e só podem ser descarregados por utilizadores autorizados; informe um título e, se necessário, uma observação.

O admin pode criar os desenhos destes documentos, a partir de uma imagem ou do Word: veja [Modelos de documentos](modelos-de-documentos.md).

O menu **Documentos escolares** permite à Administração, Direcção e Secretaria emitir declarações de notas com os registos dos três trimestres, declarações de frequência sem notas, boletins de um trimestre seleccionado com resumo da assiduidade anual e cartões de estudante. A declaração de notas não exige a selecção de trimestre; o boletim exige. O cartão utiliza a fotografia anexada à ficha quando estiver disponível. O certificado de conclusão só pode ser emitido após a Direcção confirmar o resultado anual como **Conclui**. Os PDFs são modelos de referência e devem ser revistos e assinados conforme as regras da escola antes de uso oficial.

### 5.1 Declarações e certificado

Ao emitir uma declaração ou um certificado, o sistema abre um formulário. Nenhum campo é obrigatório:

| Campo | Se preencher | Se deixar em branco |
|---|---|---|
| Número do documento | Sai `15/2026`. O ano é acrescentado pelo sistema | Sai um traço, para escrever à mão |
| Código ou link da Plataforma Nacional (certificado) | O código é impresso; se for um link `https://`, o QR leva a esse link | O QR leva à página de verificação da escola |

- O formulário mostra o último número usado no ano. As duas declarações partilham a numeração; o certificado tem a sua. Um número já usado noutro documento é recusado; a segunda via pode repetir o seu.
- O formulário avisa o que falta na ficha do aluno: filiação, nacionalidade, naturalidade, província, BI ou Identificador Único. O que faltar sai com um traço.
- A **média geral** é a média simples das médias finais das disciplinas dessa classe, arredondada à unidade. Só é calculada quando todas têm média final; até lá, fica em branco no certificado e não aparece na declaração. Não se aplica às classes com avaliação qualitativa.

**Plano de estudos e QNQ.** Em **Configurações da Escola → Planos de estudos e qualificações**, o admin escreve o decreto que aprova o plano de estudos e o nível do Quadro Nacional de Qualificações, por nível de ensino e por curso. Um curso com um campo vazio usa o do seu nível de ensino. Se nenhum dos dois estiver preenchido, a informação não aparece no documento.

**Verificação.** Cada declaração e certificado fica registado com um código. O QR do certificado abre uma página pública que mostra o nome do aluno, a classe, a turma, o ano, a média geral e o resultado, tal como estavam no dia da emissão. Não mostra o BI nem a filiação. Quem recebe o papel compara os dois.

O QR só abre fora da escola se o sistema estiver publicado na Internet e o `APP_URL` do ficheiro `.env` tiver esse endereço. Este QR é da escola: não substitui o da Plataforma Nacional de Certificação, previsto no Decreto Presidencial n.º 227/25.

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

A configuração inicial segue como referência o Regulamento da Avaliação das Aprendizagens aprovado pelo Decreto Executivo n.º 106/26:

- 1.ª à 4.ª Classe: registo qualitativo e descritivo, com Excelente, Bom, Suficiente e Insuficiente.
- 5.ª e 6.ª Classes: registo combinado, com escala quantitativa de 1 a 10 e classificação qualitativa correspondente.
- Ensino Secundário: registo combinado, com escala quantitativa de 0 a 20 e os níveis Excelente, Bom, Suficiente, Insuficiente e Mau.
- As classificações numéricas são arredondadas à unidade. A apreciação descritiva acompanha o percurso avaliativo.

O sistema calcula, nesta configuração inicial, a média trimestral a partir de MAC, prova do professor e prova trimestral. A média final de cada disciplina é calculada assim:

- **MFD** = (MT1 + MT2 + MT3) / 3, nas disciplinas sem Exame Nacional.
- **MFED** = 60% × MT3 + 40% × Exame na 6.ª e 9.ª Classes, e 50% × MT3 + 50% × Exame na 12.ª, só nas disciplinas com Exame Nacional.

Em **Disciplinas**, o campo **Exame Nacional** indica se a disciplina tem exame. O valor inicial segue o Decreto Executivo n.º 81/26: Língua Portuguesa e Matemática na 6.ª e na 9.ª, e a lista de disciplinas da 12.ª. Se num ano não houver exame, escolha **Não**; note que a alteração se aplica também às pautas de anos anteriores.

Em **Configurações da Escola → Regras de avaliação**, o admin pode activar três regras do Decreto Executivo n.º 106/26. Vêm todas desligadas; sem elas, uma negativa final gera “Repete”.

| Regra | O que faz |
|---|---|
| Exame de Recurso (6.ª, 9.ª e 12.ª) | Admite até 2 negativas de 3 a 4 na 6.ª, e até 3 negativas de 6 a 9 na 9.ª e na 12.ª. Na 6.ª e na 9.ª não podem ser Língua Portuguesa e Matemática ao mesmo tempo. Na 12.ª não podem ser as duas mais uma específica, nem uma delas mais duas específicas. O aluno fica pendente até a Direcção lançar a nota de recurso na página de resultados anuais; essa nota substitui a média final. Se o aluno faltar ao recurso, lance a nota mínima da escala. |
| Transição com negativas (7.ª, 8.ª, 10.ª e 11.ª) | Aceita negativas de 7 a 9: até 2 na 7.ª e 8.ª, excepto Língua Portuguesa com Matemática; até 3 na 10.ª e 11.ª, excepto Língua Portuguesa com duas específicas. O resultado indica as disciplinas do Exame Extraordinário, que o sistema não regista. |
| Reprovação por faltas | Da 7.ª Classe em diante, faltas não justificadas numa disciplina e num trimestre: 3 com um tempo semanal, 4 com dois, 5 com mais de dois. Precisa do **horário** da turma e do início do 2.º e 3.º trimestre no **ano lectivo**; sem esses dados não se aplica. No Primário, exige presença em 2/3 das aulas com chamada registada. |

Uma disciplina conta como **específica** quando está ligada a um curso em **Disciplinas**. A 13.ª Classe não consta do regulamento e continua pendente de revisão.

Antes de emitir documentos oficiais, a Direcção Pedagógica deve confirmar a fórmula aplicável no Anexo III do regulamento e os modelos oficiais de mini-pauta e pauta.

### 6.3 Fechar e reabrir uma pauta

Administração ou direção pode fechar a pauta de uma turma, disciplina e trimestre. Uma pauta fechada impede novos lançamentos e alterações. Apenas admin/direção pode reabri-la. Feche depois de conferir os lançamentos do período; o fechamento é registado na auditoria.

### 6.4 Emitir a Pauta Final

1. Abra **Pauta Final**.
2. Selecione turma e ano letivo.
3. Confira alunos e disciplinas.
4. Descarregue o PDF para revisão. A pauta usa o brasão da República de Angola e agrupa os três trimestres por disciplina. Resultados ainda não confirmados aparecem como propostas.

O PDF é emitido em A3 horizontal, com os alunos por ordem alfabética. As propostas usam a MFD, a MFED ou a nota de recurso (assinalada com R) e as regras activas em 6.2. O nome do Governo Provincial no cabeçalho define-se em **Configurações da Escola**.

### 6.5 Consultar o resultado anual automático

Administração ou direção pode consultar **Ver resultados calculados** na Pauta Final. Depois de fechar os três períodos de todas as disciplinas da turma, pode confirmar em lote os resultados calculáveis; não é necessário decidir aluno por aluno. Casos pendentes não são confirmados e não permitem renovação.

O sistema calcula Transita, Repete ou Conclui para os casos cobertos pelas regras programadas e mostra a classe de destino. Quando faltam médias/classificações, a classe seguinte não está configurada, há uma condição específica do curso ou falta a nota de um Exame Nacional, o resultado aparece automaticamente como Pendente de revisão. Corrija/cadastre os dados necessários; não escolha manualmente a situação do aluno.

O cálculo atual usa a MFD ou a MFED nas classes numéricas e as classificações registadas nas classes qualitativas. Nas classes numéricas, a regra operacional configurada exige que cada disciplina alcance a positiva; uma negativa gera a proposta “Repete”, salvo se as regras de recurso ou de transição com negativas estiverem activas (ver 6.2). Esta regra foi configurada conforme a orientação da escola e ainda deve ser confrontada com o texto integral do Anexo III antes de ser considerada critério legal certificado. A confirmação em lote não substitui essa validação. Exames extraordinários e ocorrências disciplinares ainda não estão integrados no cálculo. Na 6.ª, 9.ª e 12.ª Classes o aluno fica pendente enquanto faltar a nota de exame numa disciplina com Exame Nacional. Se uma nota for alterada, a confirmação anual é anulada e a turma deve ser revista e confirmada novamente.

### 6.6 Registar e consultar assiduidade

Em **Chamada / Assiduidade**, selecione turma, disciplina e data para registar presença, falta, falta justificada ou atraso. Pode acrescentar uma observação/justificação. O relatório permite filtrar por turma, disciplina, período e ocorrência, mostra totais e percentagem de assiduidade e exporta CSV. Atrasos contam como presença no cálculo. A assiduidade só altera o resultado anual se a regra de reprovação por faltas estiver activa (ver 6.2).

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

O recibo PDF identifica a escola com o nome e o logótipo definidos em **Configurações da Escola**; se não houver logótipo configurado, usa a imagem padrão do sistema.

### 7.3 Registar a devolução de um pagamento

No histórico de movimentos, escolha **Registar devolução** no recebimento correspondente, informe o valor (total ou parcial), a data e um motivo. O sistema cria um movimento negativo separado, mantém o recebimento original e atualiza o saldo da cobrança. A devolução não pode exceder o valor ainda não devolvido. Para corrigir um valor ou método, registe a devolução do movimento incorreto e faça um novo recebimento correto; não altere o histórico original.

### 7.4 Fechar o caixa diário

No início do dia, abra **Fecho de caixa** e registe o fundo inicial antes de receber ou pagar em dinheiro. A abertura é única por operador e data; transferências, Multicaixa/TPA e depósitos não dependem dela. No fim do dia, informe o dinheiro contado. O esperado é o fundo inicial mais recebimentos em dinheiro, menos devoluções e despesas em dinheiro. Use **Descarregar PDF do dia** para guardar o resumo e a lista de movimentos com o nome do operador. Depois do fecho, o utilizador não pode lançar novos recebimentos ou despesas para aquele dia. Apenas o admin pode reabrir um fecho, sempre com motivo; cada nova versão mantém o fecho anterior no histórico.

### 7.5 Reconciliar pagamentos

Abra **Reconciliação**, filtre por datas e confira os movimentos com o extrato externo. Marque cada recebimento ou devolução como conferido e, quando existir, informe a referência do extrato. Se precisar desfazer uma reconciliação, registe o motivo; a alteração fica na auditoria. Esta é uma conferência manual: não existe ligação automática ao banco.

### 7.6 Registar despesas

Informe categoria, descrição, valor, data, método e referência. Despesas são contabilizadas separadamente das mensalidades.

### 7.7 Exportar para contabilidade

Na página Financeiro, selecione o período e descarregue a exportação CSV genérica. O ficheiro inclui recebimentos, devoluções e despesas, com valores negativos para devoluções e despesas. É um formato de transferência, não uma integração certificada com um software contabilístico específico; confirme o mapeamento de contas e campos com a contabilidade da escola.

### 7.8 Consultar extrato de um aluno

Na ficha do aluno, escolha **Extrato financeiro** e selecione um ano letivo com matrícula. O extrato reúne total cobrado, pago, saldo em aberto, atrasos e recibos. O filtro usa o ano letivo da matrícula, mesmo que atravesse dois anos civis.

### 7.9 Consultar relatórios financeiros

Abra **Relatórios financeiros** para filtrar por período, ano letivo, turma e tipo de cobrança. O resumo apresenta valores cobrados, recebidos, despesas e saldo em aberto; as despesas são agrupadas por categoria. Use **Exportar CSV** para descarregar um ficheiro compatível com folhas de cálculo, com detalhes das cobranças, pagamentos e despesas. O saldo em aberto considera as cobranças com vencimento dentro do período seleccionado e desconta todos os pagamentos já registados.

## 8. Auditoria

Administração e direção acessam **6. Controlo → Auditoria**. É possível filtrar por registo, ação, utilizador e período, e consultar dados anteriores e posteriores.

A auditoria registra eventos de notas, matrículas, mensalidades, pagamentos, reconciliações, devoluções, fechos/reaberturas de caixa, transferências e resultados anuais. O histórico começa na ativação; não recupera alterações antigas nem ações feitas diretamente fora da aplicação.

## 9. Dashboard

O Dashboard apresenta resumos de alunos, turmas, disciplinas, classes e anos letivos conforme o perfil. Para direção e secretaria, também mostra cobranças pendentes, valores em dívida e alertas de atraso. A opção **Alertas** apresenta avisos de cobranças vencidas/a vencer, renovação de matrícula próxima e resultados anuais por confirmar; os alertas lidos permanecem no histórico até serem resolvidos pelo sistema.

## 10. Backups e recuperação

O backup criptografado inclui o banco MySQL e arquivos de `storage/app`, guardados em `storage/app/backups`. Para ativá-lo:

1. Defina uma senha forte em `BACKUP_ARCHIVE_PASSWORD` no `.env` e guarde-a num gestor de senhas.
2. Confira `DB_DUMP_BINARY_PATH` se a pasta do `mysqldump` diferir da configuração local.
3. Crie um backup manual com `php artisan school:backup`.
4. No Windows, configure o Agendador de Tarefas para executar `php artisan schedule:run` a cada minuto. O comando `school:alerts` é agendado diariamente às 06:00; os alertas aparecem dentro do sistema e não enviam e-mail/SMS.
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
7. Renovar alunos, respeitando o resultado calculado automaticamente.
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
3. O sistema calcula os resultados anuais com as notas registadas.
4. A Direcção confirma em lote os resultados calculáveis; a secretaria usa apenas os resultados confirmados para orientar a renovação.
5. Fazer e verificar backups antes de manutenção ou mudança de ano.

## 12. Escopo atual e validações antes do contrato

Para evitar apresentar como disponível algo que ainda não está operacional, valide estes pontos com a escola:

- **Assiduidade:** a chamada e o relatório estão disponíveis; as faltas só reprovam se a regra estiver activa nas Configurações (ver 6.2).
- **Horários:** é possível registar aulas semanais; o sistema impede sobreposição da turma, do professor ou da sala.
- **Resultados anuais:** são calculados como proposta; só resultados confirmados pela Direcção permitem renovação. Casos que dependem de exame nacional ou de condições do curso sem dados integrados ficam pendentes.
- **Critérios académicos:** confirme as fórmulas do Anexo III e os modelos de pauta dos Anexos IV a VII do Decreto Executivo n.º 106/26 com a Direcção Pedagógica.
- **Backups:** dependem da senha no `.env` e do Agendador do Windows; armazenamento externo exige configuração adicional.
- **Documentos oficiais:** confirme cabeçalhos, assinaturas, marca e requisitos antes de usar PDFs oficialmente.

## 13. Roteiro de demonstração

1. Mostrar Dashboard e diferença de permissões por perfil.
2. Configurar ano letivo e catálogos.
3. Cadastrar sala e criar turma com capacidade compatível.
4. Cadastrar aluno e concluir matrícula.
5. Mostrar renovação e transferência na ficha do aluno.
6. Associar professor à disciplina e lançar nota de demonstração.
7. Emitir a Pauta Final e conferir os resultados anuais calculados automaticamente.
8. Emitir uma cobrança, registar pagamento parcial, abrir recibo e consultar extrato.
9. Exportar lista de turma em PDF, Excel, Word e CSV.
10. Mostrar auditoria e explicar a configuração necessária de backup.

Use dados fictícios na demonstração. Antes da contratação, valide perfis, critérios académicos, documentos, fluxo financeiro, migração de dados, armazenamento de backups e suporte esperado.
