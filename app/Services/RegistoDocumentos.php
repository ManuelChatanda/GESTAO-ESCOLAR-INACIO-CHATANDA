<?php

namespace App\Services;

use App\Models\DocumentoEmitido;
use App\Models\Matricula;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Número, código de verificação e registo das declarações e certificados. */
class RegistoDocumentos
{
    /** Repetir a emissão neste intervalo (F5, duplo clique) não cria outro registo. */
    private const MINUTOS_REPETICAO = 5;

    /** Valida o que se escreveu e prepara o registo, sem o gravar: só se grava depois de o PDF sair. */
    public function preparar(Request $request, Matricula $matricula, string $tipo): DocumentoEmitido
    {
        $dados = $request->validate([
            'numero' => ['nullable', 'integer', 'min:1', 'max:99999999'],
            'codigo_nacional' => ['nullable', 'string', 'max:300'],
        ], [
            'numero.*' => 'O número do documento só pode ter algarismos (o ano é acrescentado pelo sistema).',
            'codigo_nacional.max' => 'O código da Plataforma Nacional é demasiado comprido.',
        ]);
        $numero = isset($dados['numero']) ? (int) $dados['numero'] : null;
        $nacional = $dados['codigo_nacional'] ?? null;
        $ano = now('Africa/Luanda')->year;

        $recente = DocumentoEmitido::where('matricula_id', $matricula->id)
            ->where('tipo', $tipo)
            ->where('created_at', '>=', now()->subMinutes(self::MINUTOS_REPETICAO))
            // Um link sem número repete a última emissão; com o formulário, só se for o mesmo pedido.
            ->when($request->has('numero'), fn ($q) => $q->where('numero', $numero)->where('codigo_nacional', $nacional))
            ->latest('id')
            ->first();
        if ($recente) {
            return $recente;
        }

        if ($numero !== null) {
            $usado = DocumentoEmitido::daSerie($tipo)->where('ano', $ano)->where('numero', $numero)
                // A segunda via do mesmo documento mantém o número.
                ->whereNot(fn ($q) => $q->where('matricula_id', $matricula->id)->where('tipo', $tipo))
                ->first();
            if ($usado) {
                throw ValidationException::withMessages(['numero' => sprintf(
                    'O número %d/%d já foi usado: %s de %s.',
                    $numero, $ano, DocumentoEmitido::NOMES[$usado->tipo], $usado->dados['nome_aluno'] ?? 'outro aluno'
                )]);
            }
        }

        return new DocumentoEmitido([
            'matricula_id' => $matricula->id,
            'tipo' => $tipo,
            'numero' => $numero,
            'ano' => $ano,
            'codigo' => DocumentoEmitido::novoCodigo(),
            'codigo_nacional' => $nacional,
            'emitido_por' => $request->user()?->id,
        ]);
    }

    /** Guarda o que o documento dizia, para a verificação não mudar se a ficha mudar depois. */
    public function gravar(DocumentoEmitido $registo, array $contexto): void
    {
        $registo->dados = [
            'nome_aluno' => $contexto['aluno']->nome_completo,
            'classe' => $contexto['turma']?->classe?->nome,
            'turma' => $contexto['turma']?->nome,
            'curso' => $contexto['turma']?->curso?->nome,
            'ano_lectivo' => $contexto['anoLectivo']?->designacao,
            'media_geral' => $contexto['mediaGeral']['texto'] ?? null,
            'resultado' => $contexto['resultadoFinal'] ?? null,
        ];
        $registo->save();
    }

    /** O maior número já usado este ano, para quem emite saber qual é o seguinte. */
    public function ultimoNumero(string $tipo): ?int
    {
        return DocumentoEmitido::daSerie($tipo)->where('ano', now('Africa/Luanda')->year)->max('numero');
    }
}
