# Melhorias de Dezembro de 2026

Branch `melhoria/pautas-classes-exame`, pull request n.º 1.

## 1. Pautas e classes de exame

- O resultado de cada aluno é calculado num só sítio. Pauta geral, mini pauta, resultados anuais e confirmação mostram sempre a mesma média.
- Cada disciplina indica se tem **Exame Nacional**. O valor inicial segue o Decreto Executivo n.º 81/26 e pode ser alterado em **Disciplinas**.
- Fórmulas:
  - Sem exame: MFD = (MT1 + MT2 + MT3) / 3.
  - Com exame, 6.ª e 9.ª: MFED = 60% × MT3 + 40% × Exame.
  - Com exame, 12.ª: MFED = 50% × MT3 + 50% × Exame.
- Se faltar a nota de um exame, o aluno fica **Pendente**.
- A página de resultados anuais, que dava erro 500, voltou a funcionar.
- Alterar uma nota anula a confirmação anual desse aluno.
- A pauta geral cabe na largura do A3, mesmo com 12 disciplinas, sem perder a coluna do resultado final.
- Alunos por ordem alfabética nas pautas, no lançamento de notas, na avaliação contínua e na chamada.
- Pauta geral e mini pauta com o mesmo cabeçalho. O nome do Governo Provincial define-se em **Configurações**.

## 2. Regras do Decreto Executivo n.º 106/26

Activam-se em **Configurações → Regras de avaliação**. Vêm desligadas; sem elas, uma negativa final reprova o aluno.

| Regra | Classes | Condições |
|---|---|---|
| Exame de Recurso | 6.ª | Até 2 negativas de 3 a 4, sem Língua Portuguesa e Matemática juntas |
| Exame de Recurso | 9.ª | Até 3 negativas de 6 a 9, sem Língua Portuguesa e Matemática juntas |
| Exame de Recurso | 12.ª | Até 3 negativas de 6 a 9, com limites nas disciplinas específicas |
| Transição com negativas | 7.ª e 8.ª | Até 2 negativas de 7 a 9, sem Língua Portuguesa e Matemática juntas |
| Transição com negativas | 10.ª e 11.ª | Até 3 negativas de 7 a 9, sem Língua Portuguesa e duas específicas juntas |
| Reprovação por faltas | 7.ª em diante | 3, 4 ou 5 faltas não justificadas por trimestre, conforme os tempos semanais |
| Reprovação por faltas | Primário | Presença inferior a 2/3 das aulas com chamada registada |

- A Direcção lança a nota de recurso em **Resultados anuais**. Essa nota substitui a média final e aparece assinalada com **R**.
- Da 7.ª em diante, as faltas só contam se existirem o horário da turma e as datas dos trimestres no ano lectivo.

## 3. Segurança

- As credenciais de renovação da licença passaram para o `.env`, com limite de tentativas.
- Só o admin abre e altera as Configurações.
- O registo público foi retirado; as contas são criadas pelo admin.
- Uma conta inativa não entra e perde a sessão que tiver aberta.
- As senhas iniciais já não são fixas: vêm do `.env` ou são geradas ao criar a base de dados.

## 4. Ciclo completo verificado

O ano lectivo foi percorrido nos ecrãs com os quatro perfis, desde a criação das contas até à renovação e ao certificado. Foram corrigidos estes problemas:

- **Transferir de turma** dava erro 500. Um aluno com notas só pode mudar para uma turma da mesma classe e curso.
- **Editar turma** dava erro 500.
- **Documentos pagos depois do fim do ano lectivo** não eram emitidos e o sistema criava nova cobrança.
- **Certificado:** já não é cobrado antes de a conclusão estar confirmada.
- **Professor e secretaria** viam botões de turmas que os levavam a "Acesso Negado".
- **Painel financeiro:** as devoluções tinham uma ligação para um recibo inexistente.

## 5. Testes

Os 107 testes automáticos passam. As 7 falhas que já existiam foram resolvidas: a da transferência era um erro real da aplicação; nas outras seis, os testes estavam desactualizados.

## 6. Para actualizar uma instalação

1. Fazer uma cópia de segurança da base de dados.
2. Definir `LICENCA_EMAIL` e `LICENCA_CODIGO` no `.env`, com um código **novo**. Sem isso, a renovação fica desactivada.
3. Correr `php artisan migrate`.
4. Trocar as senhas das contas que ainda usem as senhas iniciais antigas.
5. Rever o campo **Exame Nacional** em **Disciplinas**.
6. Se a escola quiser as novas regras, activá-las em **Configurações**.

## 7. Por fazer ou confirmar

- Confirmar no Anexo III do regulamento os pesos do exame (40% e 50%).
- Decidir a regra da 13.ª Classe, que não consta do regulamento e fica pendente.
- Registar a nota do Exame Extraordinário; por agora o sistema só indica as disciplinas.
- Reduzir a mini pauta a uma página; com 20 alunos ocupa duas.
