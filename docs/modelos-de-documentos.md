# Modelos de documentos

O admin cria os desenhos do cartão, do certificado, das declarações e do boletim em **Administração → Modelos de documentos**. A secretaria emite como sempre, e o documento sai em PDF.

## Que ponto de partida escolher

| Começar por | Bom para | Como funciona |
|---|---|---|
| Foto ou imagem | Cartão, certificado | A imagem é o fundo e os campos arrastam-se para o sítio |
| Documento Word | Declarações | Escreve-se no Word com marcas como `${nome_aluno}` |
| Texto do sistema | Quem não tem modelo | Parte de um texto já escrito e altera-se no ecrã |

## Cartão ou certificado a partir de uma imagem

1. Carregue em **Novo modelo**, escolha o documento, o tamanho e a imagem da frente. O verso é opcional.
2. Se for uma fotografia, use **Endireitar e recortar** e arraste os quatro pontos para os cantos do documento.
3. Arraste os campos para o sítio. À direita muda-se a letra, a cor, o tamanho e a posição em milímetros.
4. Se a imagem já trouxer dados de um aluno, tape-os com um **Rectângulo** da cor do fundo.
5. Carregue em **Ver PDF**. Pode escrever o número de um aluno para ver com dados reais.
6. Carregue em **Guardar e usar**.

Para imprimir bem, a imagem deve ter 300 ppp: 1011 × 638 pixéis num cartão e 2480 × 3508 numa folha A4. O editor avisa quando a resolução é baixa.

Um nome comprido encolhe até caber. Um aluno sem fotografia registada sai com a indicação "Sem fotografia".

## Declaração a partir do Word

1. No Word, escreva a declaração com as marcas nos sítios dos dados. A página **Novo modelo** tem a lista completa e um exemplo para descarregar.
2. Guarde em `.docx` e carregue o ficheiro.
3. Confirme o resultado no editor. Aí pode mudar o texto, as tabelas, as imagens, o rodapé, as margens e o papel timbrado.
4. Carregue em **Guardar e usar**.

O ficheiro Word não fica guardado: só serve para criar o modelo.

| Marca | O que faz |
|---|---|
| `${tabela_notas}` | Escreve a tabela de notas completa |
| `${disciplina}` numa linha de tabela | Repete a linha para cada disciplina |
| `${logotipo}`, `${fotografia}` | Colocam a imagem |
| `${media_final}` numa linha de tabela | Escreve a média final da disciplina, igual à da pauta geral |
| `${insignia}` | Coloca a insígnia da República |
| `${nacionalidade}`, `${identificador_unico}` | Dados da ficha do aluno |
| `${numero_documento}` | Número e ano, como `15/2026`; sem número, `______/2026` (declarações e certificado) |
| `${media_geral}`, `${media_geral_extenso}` | Média geral, quando todas as disciplinas têm média final (declaração com notas e certificado) |
| `${qr}`, `${codigo_verificacao}` | Código QR e código escrito que confirmam o documento (declarações e certificado) |
| `${plano_estudos}`, `${nivel_qnq}` | Decreto do plano de estudos e nível do QNQ; vazios se não estiverem nas configurações |
| `${codigo_nacional}` | Código da Plataforma Nacional, se foi escrito na emissão |
| `matriculad${o_a}` | Escreve "matriculado" ou "matriculada" |

Num texto, um dado que falte na ficha do aluno sai como `____________`, para preencher à mão.

**O que não passa do Word:** formas desenhadas, molduras de página e imagens EMF ou WMF. As caixas de texto passam a texto normal. As letras são Arial, Times, Courier ou DejaVu; as outras são trocadas pela mais parecida. O sistema avisa quando isto acontece.

## Logótipo

O logótipo carregado em **Dados da escola** aparece em todos os modelos. Para usar outro só num documento, escolha-o no editor e carregue em **Usar outro logótipo só aqui** (ou **Trocar imagem**, nos modelos de texto).

Prefira um PNG com fundo transparente e pelo menos 1000 pixéis de largura.

## O desenho de origem

Sem modelo em uso, as declarações e o certificado saem com os elementos do artigo 8.º do Decreto Presidencial n.º 227/25 que o sistema conhece: insígnia, Ministério da Educação, decreto de criação da escola, filiação, naturalidade, BI, notas e assinatura do Director.

- Preencha o decreto de criação e os nomes do Director e do Subdirector em **Dados da escola**.
- O que faltar na ficha do aluno sai com um traço, para preencher à mão.
- O número, a média geral e o QR estão explicados no [Guia do utilizador](guia-do-utilizador.md#51-declarações-e-certificado).
- O decreto do plano de estudos e o nível do Quadro Nacional de Qualificações (QNQ) só aparecem se estiverem preenchidos em **Configurações da Escola → Planos de estudos e qualificações**.

A pauta geral não usa modelos: tem um desenho próprio em A3, com visto do Director, estatística por sexo e as cores do artigo 37.º do Decreto Executivo n.º 106/26. Compare-a com os modelos dos anexos IV a VII desse decreto antes do uso oficial.

## Gerir os modelos

- Só um modelo de cada tipo está em uso. Activar outro desactiva o anterior.
- Sem modelo em uso, sai o desenho de origem do sistema.
- **Duplicar** serve para experimentar sem estragar o que está em uso.
- **Eliminar** é definitivo.
- Os documentos já entregues não mudam, mas uma segunda via sai com o modelo que estiver em uso nesse dia.
- **Outro documento** cria documentos que o sistema não tem, como um termo ou uma autorização. São emitidos sem cobrança.

Um modelo só pode ser usado se tiver o nome do aluno. As regras de emissão não mudam: o documento continua a exigir o pagamento, e o certificado a conclusão confirmada.

## Tamanho dos ficheiros

O sistema aceita até 10 MB por ficheiro, mas o PHP vem muitas vezes limitado a 2 MB. O limite real aparece na página. Para o aumentar, mude no `php.ini` e reinicie o servidor:

```ini
upload_max_filesize = 12M
post_max_size = 16M
```
