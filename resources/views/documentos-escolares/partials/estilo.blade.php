{{-- Aspecto comum às declarações e ao certificado: papel oficial, letra Times. --}}
<style>
    @page { margin: 14mm 20mm 18mm 22mm; }
    body { font-family: Times, serif; color: #000; font-size: 12pt; line-height: 1.15; }
    .cabecalho { width: 100%; border-collapse: collapse; }
    .cabecalho td { vertical-align: top; text-align: center; padding: 0; }
    .cabecalho .lado { width: 27mm; padding-top: 6mm; }
    .cabecalho .logo { max-width: 25mm; max-height: 25mm; }
    .qr { width: 27mm; height: 27mm; }
    .codigo { font-size: 7.5pt; word-wrap: break-word; }
    .insignia { height: 23mm; margin-bottom: 1.5mm; }
    .instituicao { font-weight: bold; text-transform: uppercase; font-size: 11.5pt; line-height: 1.3; }
    .escola { font-size: 13pt; }
    .criacao { font-size: 9.5pt; font-style: italic; margin-top: 1mm; }
    h1 { text-align: center; font-size: 16pt; margin: 8mm 0 7mm; text-transform: uppercase; text-decoration: underline; }
    p { line-height: 1.6; text-align: justify; margin: 0 0 3.5mm; }
    .notas { width: 100%; border-collapse: collapse; margin: 1mm 0 4mm; font-size: 11pt; }
    .notas.compacta { font-size: 10pt; }
    .notas th, .notas td { border: 0.6pt solid #000; padding: 1.1mm 2mm; }
    .notas.compacta th, .notas.compacta td { padding: 0.7mm 2mm; }
    .notas th { background: #e8e8e8; text-align: center; font-size: 10pt; }
    .notas .centro { text-align: center; }
    .notas .final { font-weight: bold; }
    .notas .negativa { color: #c00000; font-weight: bold; }
    /* Muitas disciplinas: aperta-se o texto para a assinatura ficar na mesma folha. */
    .cheio p { line-height: 1.35; margin-bottom: 2.5mm; font-size: 11.5pt; }
    .cheio h1 { margin: 4mm 0; }
    .cheio .notas { margin-bottom: 3mm; }
    .cheio .notas th, .cheio .notas td { padding-top: 0.5mm; padding-bottom: 0.5mm; }
    .cheio .data { margin-top: 3mm; }
    .cheio .assinatura { margin-top: 4mm; }
    .cheio .assinatura .linha { margin-top: 11mm; }
    .fecho { page-break-inside: avoid; }
    .data { text-align: center; margin: 5mm 0 0; }
    .assinatura { text-align: center; margin-top: 7mm; }
    .assinatura .linha { width: 80mm; margin: 13mm auto 1mm; border-top: 0.6pt solid #000; }
    .rodape { position: fixed; bottom: -11mm; left: 0; right: 0; border-top: 0.4pt solid #777; padding-top: 1.2mm; text-align: center; font-size: 8.5pt; color: #444; }
</style>
