// Partes comuns aos dois editores de modelos: guardar, pré-visualizar e enviar imagens.
export const $ = (id) => document.getElementById(id);
export const cfg = JSON.parse($('mConfig').textContent);

const token = cfg.token;
let porGuardar = false;

export function estado(texto, cor = 'muted') {
    $('mEstado').className = `small mb-2 text-${cor}`;
    $('mEstado').textContent = texto;
}

export function mudou() {
    porGuardar = true;
    estado('Há alterações por guardar.');
}

async function pedir(url, corpo, metodo = 'POST') {
    corpo.append('_token', token);
    if (metodo !== 'POST') corpo.append('_method', metodo);
    const r = await fetch(url, { method: 'POST', body: corpo, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
    if (r.ok) return r;
    if (r.status === 413) throw new Error(`O ficheiro é demasiado grande. O máximo é ${cfg.limiteMb} MB.`);
    if (r.status === 419 || r.status === 401) throw new Error('A sessão terminou. Abra o sistema noutro separador, entre de novo e volte a guardar.');
    const erro = await r.json().catch(() => ({}));
    throw new Error(Object.values(erro.errors ?? {})[0]?.[0] ?? 'Não foi possível concluir. Tente de novo.');
}

export async function enviarImagem(ficheiro) {
    if (ficheiro.size > cfg.limiteMb * 1048576) throw new Error(`A imagem é demasiado grande. O máximo é ${cfg.limiteMb} MB.`);
    const corpo = new FormData();
    corpo.append('imagem', ficheiro, ficheiro.name ?? 'imagem.jpg');
    return (await pedir(cfg.urls.enviar, corpo)).json();
}

export function escolherImagem() {
    return new Promise((resolver) => {
        const campo = Object.assign(document.createElement('input'), { type: 'file', accept: 'image/jpeg,image/png' });
        campo.onchange = () => resolver(campo.files[0]);
        campo.click();
    });
}

export const urlImagem = (ficheiro) => cfg.urls.imagem.replace('FICHEIRO', ficheiro);

/** Corre uma acção e mostra o erro na página, se houver. */
export async function tentar(accao) {
    try {
        return await accao();
    } catch (e) {
        estado(e.message, 'danger');
        $('mEstado').scrollIntoView({ block: 'nearest' });
        return null;
    }
}

export function iniciar(definicao) {
    const corpo = () => {
        const f = new FormData();
        f.append('nome', $('mNome').value);
        f.append('largura_mm', cfg.modelo.largura_mm);
        f.append('altura_mm', cfg.modelo.altura_mm);
        f.append('definicao', JSON.stringify(definicao()));
        return f;
    };
    const avisar = (marcas, inicio) => {
        if (marcas.length) estado(`${inicio}Há campos que o sistema não conhece: ${marcas.join(', ')}. Corrija-os ou apague-os.`, 'danger');
        else if (inicio) estado(inicio, 'success');
    };
    const guardar = () => tentar(async () => {
        estado('A guardar…');
        porGuardar = false;
        try {
            const r = await (await pedir(cfg.urls.guardar, corpo(), 'PUT')).json();
            if (!porGuardar) avisar(r.avisos, 'Guardado. ');
            return true;
        } catch (e) {
            porGuardar = true;
            throw e;
        }
    });

    $('mGuardar').onclick = guardar;
    $('mNome').oninput = mudou;
    $('mPrevia').onclick = () => tentar(async () => {
        const janela = window.open('', '_blank'); // aberta já, senão o browser bloqueia-a
        try {
            estado('A criar o PDF…');
            const f = corpo();
            f.append('aluno', $('mAluno').value.trim());
            const pdf = await (await pedir(cfg.urls.previa, f)).blob();
            const url = URL.createObjectURL(pdf);
            if (janela) janela.location = url;
            else window.location = url;
            estado(porGuardar ? 'Há alterações por guardar.' : '');
        } catch (e) {
            janela?.close();
            throw e;
        }
    });
    $('mActivar')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (await guardar()) e.target.submit();
    });
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
            e.preventDefault();
            guardar();
        }
    });
    window.addEventListener('beforeunload', (e) => {
        if (porGuardar) e.preventDefault();
    });
    avisar(cfg.avisos, '');
}
