// Editor de modelos sobre imagem: campos arrastados para o sítio, com medidas em milímetros.
import { $, cfg, enviarImagem, escolherImagem, estado, iniciar, mudou, tentar, urlImagem } from './comum';

const M = cfg.modelo;
const d = M.definicao;
const palco = $('mPalco');
const PT = 25.4 / 72;
let face = 'frente';
let sel = -1;
let z = 4; // pixéis por milímetro
let copia = null;
const historico = [];

const lista = () => d.elementos[face];
const actual = () => lista()[sel];
const esc = (t) => String(t).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
const mm = (n) => Math.round(n * 10) / 10;

function marcar() {
    historico.push(JSON.stringify(d));
    if (historico.length > 60) historico.shift();
    $('mDesfazer').disabled = false;
    mudou();
}

function desfazer() {
    const antes = historico.pop();
    if (!antes) return;
    Object.assign(d, JSON.parse(antes));
    sel = -1;
    $('mDesfazer').disabled = historico.length === 0;
    mudou();
    desenhar();
}

const exemplo = (t) => t.replace(/\$\{([^{}]+)\}/g, (tudo, k) => {
    const c = cfg.campos.texto[k.trim()];
    if (!c) return tudo;
    return $('mExemplos').checked ? c.exemplo : `[${c.nome}]`;
});

function interior(e) {
    if (e.tipo === 'texto') return esc(exemplo(e.texto));
    if (e.tipo === 'imagem') {
        const encaixe = { conter: 'contain', cobrir: 'cover', esticar: 'fill' }[e.modo] ?? 'contain';
        const src = e.ficheiro ? urlImagem(e.ficheiro) : e.campo === 'logotipo' ? cfg.urls.logotipo : '';
        const redonda = e.circular ? 'border-radius:50%;' : '';
        return src
            ? `<img src="${esc(src)}" alt="" draggable="false" style="object-fit:${e.circular && encaixe === 'contain' ? 'contain' : encaixe};${redonda}">`
            : `<div class="vazio" style="${redonda}">Fotografia</div>`;
    }
    if (e.tipo === 'tabela') return '<div class="vazio">Tabela de notas</div>';
    return '';
}

function posicionar(no, e) {
    no.style.left = `${e.x * z}px`;
    no.style.top = `${e.y * z}px`;
    // O texto não sai da folha: a caixa estreita-se e a letra encolhe, como no PDF.
    const w = e.tipo === 'texto' ? Math.max(1, Math.min(e.w, M.largura_mm - Math.max(0, e.x))) : e.w;
    no.style.width = `${w * z}px`;
    no.style.height = `${e.h * z}px`;
}

/** Encolhe o texto no ecrã como o PDF faz, para o que se vê ser o que sai. */
function caber(no, e) {
    let t = e.tamanho;
    const px = () => { no.style.fontSize = `${t * PT * z}px`; };
    px();
    if (!e.encolher) return;
    const folga = e.tamanho * PT * z * 0.35;
    while (t > e.tamanho * 0.5 && (no.scrollWidth > no.clientWidth + 1 || no.scrollHeight > Math.max(no.clientHeight, t * PT * z * 1.15) + folga)) {
        t -= 0.25;
        px();
    }
}

function desenhar() {
    const fora = $('mPalcoFora').clientWidth - 28;
    z = Math.max(1.2, Math.min(fora / M.largura_mm, (window.innerHeight * 0.95) / M.altura_mm, 12));
    palco.style.width = `${M.largura_mm * z}px`;
    palco.style.height = `${M.altura_mm * z}px`;
    const fundo = d.fundo[face];
    palco.style.backgroundImage = fundo ? `url("${urlImagem(fundo)}")` : 'none';
    palco.innerHTML = '';
    lista().forEach((e, i) => {
        const no = document.createElement('div');
        no.className = `el${i === sel ? ' sel' : ''}`;
        no.dataset.i = i;
        no.innerHTML = interior(e);
        posicionar(no, e);
        if (e.tipo === 'texto') {
            Object.assign(no.style, {
                fontFamily: cfg.fontes[e.fonte] ?? cfg.fontes.helvetica,
                color: e.cor,
                fontWeight: e.negrito ? 'bold' : 'normal',
                fontStyle: e.italico ? 'italic' : 'normal',
                textTransform: e.maiusculas ? 'uppercase' : 'none',
                textAlign: e.alinhar,
            });
        }
        if (e.tipo === 'forma') {
            no.style.background = e.cor;
            if (e.contorno && e.espessura) no.style.border = `${e.espessura * z}px solid ${e.contorno}`;
        }
        palco.append(no);
        if (e.tipo === 'texto') caber(no, e);
        if (i === sel) no.insertAdjacentHTML('beforeend', '<span class="pega"></span>');
    });
    document.querySelectorAll('[data-face]').forEach((b) => b.classList.toggle('active', b.dataset.face === face));
    $('mEndireitar').disabled = $('mSemFundo').disabled = !fundo;
    painel();
}

// ─── Painel de propriedades ───

const numero = (p, nome, passo = 0.5) => `<label class="small col-6">${nome}<input type="number" step="${passo}" class="form-control form-control-sm" data-p="${p}" value="${mm(actual()[p])}"></label>`;
const visto = (p, nome) => `<label class="small d-block"><input type="checkbox" data-p="${p}" ${actual()[p] ? 'checked' : ''}> ${nome}</label>`;
const escolha = (p, nome, opcoes) => `<label class="small d-block mb-1">${nome}<select class="form-select form-select-sm" data-p="${p}">${opcoes.map(([v, n]) => `<option value="${v}" ${actual()[p] === v ? 'selected' : ''}>${n}</option>`).join('')}</select></label>`;
const cor = (p, nome) => `<label class="small col-6">${nome}<input type="color" class="form-control form-control-sm form-control-color w-100" data-p="${p}" value="${actual()[p] || '#000000'}"></label>`;

function painel() {
    const e = actual();
    if (!e) {
        $('mPropriedades').innerHTML = `<h2 class="h6">Documento</h2>
            <div class="row g-2">
                <label class="small col-6">Largura (mm)<input type="number" step="0.1" min="30" max="450" class="form-control form-control-sm" data-folha="largura_mm" value="${M.largura_mm}"></label>
                <label class="small col-6">Altura (mm)<input type="number" step="0.1" min="30" max="450" class="form-control form-control-sm" data-folha="altura_mm" value="${M.altura_mm}"></label>
            </div>
            <label class="small d-block mt-2"><input type="checkbox" id="mVerso" ${d.verso ? 'checked' : ''}> Imprimir também o verso</label>
            <p class="small text-muted mt-3 mb-0">Carregue num campo do documento para mudar a letra, a cor ou o tamanho.</p>`;
        return;
    }
    let h = '';
    if (e.tipo === 'texto') {
        h += `<label class="small d-block mb-1">Texto<textarea class="form-control form-control-sm" rows="3" data-p="texto">${esc(e.texto)}</textarea></label>
            ${escolha('fonte', 'Letra', [['helvetica', 'Arial'], ['times', 'Times'], ['courier', 'Courier'], ['dejavu', 'DejaVu Sans']])}
            <div class="row g-2 mb-1">${numero('tamanho', 'Tamanho (pt)')}${cor('cor', 'Cor')}</div>
            ${escolha('alinhar', 'Alinhar', [['left', 'À esquerda'], ['center', 'Ao centro'], ['right', 'À direita']])}
            ${visto('negrito', 'Negrito')}${visto('italico', 'Itálico')}${visto('maiusculas', 'Maiúsculas')}${visto('encolher', 'Encolher se não couber')}`;
    } else if (e.tipo === 'imagem') {
        h += `${escolha('modo', 'Ajuste', [['conter', 'Mostrar inteira'], ['cobrir', 'Encher e cortar'], ['esticar', 'Esticar']])}${visto('circular', 'Recortar em círculo')}`;
        if (e.campo === 'logotipo' || e.ficheiro) {
            h += `<button type="button" class="btn btn-sm btn-outline-secondary w-100 mt-1" data-acao="trocar">${e.campo === 'logotipo' && !e.ficheiro ? 'Usar outro logótipo só aqui' : 'Trocar imagem'}</button>`;
        }
        if (e.campo === 'logotipo' && e.ficheiro) h += '<button type="button" class="btn btn-sm btn-link w-100" data-acao="logoEscola">Voltar ao logótipo da escola</button>';
    } else if (e.tipo === 'forma') {
        h += `<div class="row g-2 mb-1">${cor('cor', 'Cor')}${cor('contorno', 'Contorno')}${numero('espessura', 'Espessura (mm)', 0.1)}</div>
            <p class="small text-muted mb-1">Com a cor do fundo, tapa dados que já venham na fotografia.</p>`;
    } else {
        h += `<div class="row g-2 mb-1">${numero('tamanho', 'Letra (pt)')}${cor('cor', 'Cor')}</div>`;
    }
    $('mPropriedades').innerHTML = `<h2 class="h6">${{ texto: 'Texto', imagem: 'Imagem', forma: 'Rectângulo', tabela: 'Tabela de notas' }[e.tipo]}</h2>${h}
        <div class="row g-2 mt-1">${numero('x', 'Da esquerda (mm)')}${numero('y', 'De cima (mm)')}${numero('w', 'Largura (mm)')}${numero('h', 'Altura (mm)')}</div>
        <div class="d-flex flex-wrap gap-1 mt-2">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-acao="centrar">Centrar</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-acao="frente">Para a frente</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-acao="tras">Para trás</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-acao="duplicar">Duplicar</button>
            <button type="button" class="btn btn-sm btn-outline-danger" data-acao="apagar">Apagar</button>
        </div>`;
}

let aEscrever = null; // uma sequência de teclas no mesmo campo conta como uma só alteração
$('mPropriedades').addEventListener('input', (ev) => {
    const { p, folha } = ev.target.dataset;
    const chave = `${face}${sel}${p}`;
    if (folha) {
        const v = parseFloat(ev.target.value);
        if (v >= 30 && v <= 450) {
            M[folha] = v;
            mudou();
            const foco = ev.target;
            palco.style.width = `${M.largura_mm * z}px`;
            palco.style.height = `${M.altura_mm * z}px`;
            foco.onchange = () => { desenhar(); verificarFundo(); };
        }
        return;
    }
    if (ev.target.id === 'mVerso') {
        marcar();
        d.verso = ev.target.checked;
        return;
    }
    if (!p) return;
    if (aEscrever !== chave) marcar();
    else mudou();
    aEscrever = chave;
    const e = actual();
    if (ev.target.type === 'checkbox') e[p] = ev.target.checked;
    else if (ev.target.type === 'number') {
        const v = parseFloat(ev.target.value);
        if (Number.isNaN(v) || (['w', 'h', 'tamanho'].includes(p) && v <= 0)) return;
        e[p] = v;
    } else e[p] = ev.target.value;
    if (p === 'contorno' && !e.espessura) e.espessura = 0.3;
    redesenharSemPainel();
});
$('mPropriedades').addEventListener('change', () => { aEscrever = null; });

function redesenharSemPainel() {
    const guardado = $('mPropriedades');
    const foco = document.activeElement;
    const nos = [...guardado.childNodes];
    desenhar();
    guardado.replaceChildren(...nos); // o painel não se refaz, para não perder o cursor
    foco?.focus?.({ preventScroll: true });
}

$('mPropriedades').addEventListener('click', (ev) => {
    const acao = ev.target.closest('[data-acao]')?.dataset.acao;
    if (acao) executar(acao);
});

function executar(acao) {
    const e = actual();
    if (!e) return;
    if (acao === 'trocar') {
        tentar(async () => {
            const f = await escolherImagem();
            if (!f) return;
            const r = await enviarImagem(f);
            marcar();
            e.ficheiro = r.ficheiro;
            desenhar();
        });
        return;
    }
    marcar();
    const l = lista();
    if (acao === 'logoEscola') e.ficheiro = null;
    if (acao === 'centrar') e.x = mm((M.largura_mm - e.w) / 2);
    if (acao === 'apagar') { l.splice(sel, 1); sel = -1; }
    if (acao === 'duplicar') { l.push({ ...e, x: e.x + 3, y: e.y + 3 }); sel = l.length - 1; }
    if (acao === 'frente' && sel < l.length - 1) { [l[sel], l[sel + 1]] = [l[sel + 1], l[sel]]; sel += 1; }
    if (acao === 'tras' && sel > 0) { [l[sel], l[sel - 1]] = [l[sel - 1], l[sel]]; sel -= 1; }
    desenhar();
}

// ─── Juntar campos ───

function juntar(e) {
    marcar();
    const w = Math.min(e.w, M.largura_mm);
    const h = Math.min(e.h, M.altura_mm);
    lista().push({ x: mm((M.largura_mm - w) / 2), y: mm((M.altura_mm - h) / 2), ...e, w, h });
    sel = lista().length - 1;
    desenhar();
    palco.focus({ preventScroll: true });
}

const pequeno = M.largura_mm < 120;
const novoTexto = (texto) => ({ tipo: 'texto', texto, w: pequeno ? 45 : 90, h: pequeno ? 5 : 8, tamanho: pequeno ? 8 : 12, fonte: 'helvetica', cor: '#000000', negrito: false, italico: false, maiusculas: false, alinhar: 'left', encolher: true });

const grupos = {};
Object.entries(cfg.campos.texto).forEach(([k, c]) => (grupos[c.grupo] ??= []).push([k, c.nome]));
$('mCampos').innerHTML = `<h3>Imagens</h3>${Object.entries(cfg.campos.imagens).map(([k, c]) => `<button type="button" class="campo" data-imagem="${k}">${c.nome}</button>`).join('')}
    ${cfg.temTabela ? '<h3>Notas</h3><button type="button" class="campo" data-tabela="1">Tabela de notas</button>' : ''}
    ${Object.entries(grupos).map(([g, cs]) => `<h3>${g}</h3>${cs.map(([k, n]) => `<button type="button" class="campo" data-campo="${k}">${esc(n)}</button>`).join('')}`).join('')}`;

document.querySelector('.modelo-grelha').addEventListener('click', (ev) => {
    const b = ev.target.closest('[data-campo],[data-imagem],[data-tabela],[data-juntar],[data-face]');
    if (!b) return;
    const lado = pequeno ? 22 : 35;
    if (b.dataset.campo) juntar(novoTexto(`\${${b.dataset.campo}}`));
    else if (b.dataset.imagem === 'fotografia') juntar({ tipo: 'imagem', campo: 'fotografia', ficheiro: null, modo: 'cobrir', circular: false, w: lado * 0.75, h: lado });
    else if (b.dataset.imagem) juntar({ tipo: 'imagem', campo: 'logotipo', ficheiro: null, modo: 'conter', circular: false, w: lado * 0.7, h: lado * 0.7 });
    else if (b.dataset.tabela) juntar({ tipo: 'tabela', w: M.largura_mm * 0.8, h: M.altura_mm * 0.3, tamanho: 10, fonte: 'helvetica', cor: '#000000', negrito: false, italico: false, maiusculas: false, alinhar: 'left' });
    else if (b.dataset.juntar === 'texto') juntar(novoTexto('Escreva aqui'));
    else if (b.dataset.juntar === 'forma') juntar({ tipo: 'forma', w: lado, h: lado / 3, cor: '#ffffff', contorno: '', espessura: 0 });
    else if (b.dataset.juntar === 'ficheiro') {
        tentar(async () => {
            const f = await escolherImagem();
            if (!f) return;
            const r = await enviarImagem(f);
            const w = Math.min(lado, M.largura_mm);
            juntar({ tipo: 'imagem', campo: null, ficheiro: r.ficheiro, modo: 'conter', circular: false, w, h: mm(w * r.altura / r.largura) });
        });
    } else if (b.dataset.face) {
        face = b.dataset.face;
        sel = -1;
        if (face === 'verso' && !d.verso) {
            marcar();
            d.verso = true;
        }
        desenhar();
    }
});

// ─── Rato, toque e teclado ───

palco.addEventListener('pointerdown', (ev) => {
    const no = ev.target.closest('.el');
    const antes = sel;
    sel = no ? Number(no.dataset.i) : -1;
    if (sel !== antes) desenhar();
    palco.focus({ preventScroll: true });
    if (sel < 0) return;
    ev.preventDefault();

    const e = actual();
    const puxar = ev.target.classList.contains('pega');
    const inicio = { x: ev.clientX, y: ev.clientY, ex: e.x, ey: e.y, ew: e.w, eh: e.h };
    let mexeu = false;
    palco.setPointerCapture(ev.pointerId);
    const mover = (m) => {
        const dx = (m.clientX - inicio.x) / z;
        const dy = (m.clientY - inicio.y) / z;
        if (!mexeu && Math.hypot(dx, dy) * z < 3) return;
        if (!mexeu) { marcar(); mexeu = true; }
        if (puxar) {
            e.w = mm(Math.max(2, inicio.ew + dx));
            e.h = e.tipo === 'imagem' && !m.shiftKey ? mm(e.w * inicio.eh / inicio.ew) : mm(Math.max(1, inicio.eh + dy));
        } else {
            e.x = mm(Math.min(M.largura_mm - 1, Math.max(1 - e.w, inicio.ex + dx)));
            e.y = mm(Math.min(M.altura_mm - 1, Math.max(1 - e.h, inicio.ey + dy)));
        }
        posicionar(palco.children[sel], e);
    };
    const largar = () => {
        palco.removeEventListener('pointermove', mover);
        palco.removeEventListener('pointerup', largar);
        palco.removeEventListener('pointercancel', largar);
        if (mexeu) desenhar();
    };
    palco.addEventListener('pointermove', mover);
    palco.addEventListener('pointerup', largar);
    palco.addEventListener('pointercancel', largar);
});

document.addEventListener('keydown', (ev) => {
    if (/^(INPUT|TEXTAREA|SELECT)$/.test(ev.target.tagName)) return;
    const ctrl = ev.ctrlKey || ev.metaKey;
    const k = ev.key.toLowerCase();
    if (ctrl && k === 'z') { ev.preventDefault(); desfazer(); return; }
    if (ctrl && k === 'v' && copia) { marcar(); lista().push({ ...copia, x: copia.x + 3, y: copia.y + 3 }); sel = lista().length - 1; desenhar(); return; }
    const e = actual();
    if (!e || document.activeElement !== palco) return;
    const passo = ev.shiftKey ? 5 : 0.5;
    const seta = { arrowleft: [-1, 0], arrowright: [1, 0], arrowup: [0, -1], arrowdown: [0, 1] }[k];
    if (seta) {
        ev.preventDefault();
        if (!ev.repeat) marcar();
        e.x = mm(e.x + seta[0] * passo);
        e.y = mm(e.y + seta[1] * passo);
        desenhar();
    } else if (k === 'delete' || k === 'backspace') { ev.preventDefault(); executar('apagar'); } else if (k === 'escape') { sel = -1; desenhar(); } else if (ctrl && k === 'c') copia = { ...e };
});
$('mDesfazer').onclick = desfazer;
$('mExemplos').onchange = desenhar;
window.addEventListener('resize', () => { if (!$('mPropriedades').contains(document.activeElement)) desenhar(); });

// ─── Fundo: trocar, endireitar e recortar ───

const dialogo = $('mRecorte');
const tela = $('mTela');
const ctx = tela.getContext('2d');
let foto = null;
let cantos = [];

function carregar(src) {
    return new Promise((ok, falha) => {
        const i = new Image();
        i.onload = () => ok(i);
        i.onerror = () => falha(new Error('Não foi possível abrir a imagem.'));
        i.src = src;
    });
}

async function abrirRecorte(src) {
    foto = await carregar(src);
    dialogo.showModal();
    const escala = Math.min((window.innerWidth * 0.85) / foto.naturalWidth, (window.innerHeight * 0.68) / foto.naturalHeight, 1);
    tela.width = Math.round(foto.naturalWidth * escala);
    tela.height = Math.round(foto.naturalHeight * escala);
    const [w, h] = [tela.width, tela.height];
    cantos = [[0, 0], [w, 0], [w, h], [0, h]];
    pintar();
}

function pintar() {
    ctx.clearRect(0, 0, tela.width, tela.height);
    ctx.drawImage(foto, 0, 0, tela.width, tela.height);
    ctx.beginPath();
    cantos.forEach(([x, y], i) => (i ? ctx.lineTo(x, y) : ctx.moveTo(x, y)));
    ctx.closePath();
    ctx.lineWidth = 2;
    ctx.strokeStyle = '#2563eb';
    ctx.stroke();
    cantos.forEach(([x, y]) => {
        ctx.beginPath();
        ctx.arc(x, y, 10, 0, 7);
        ctx.fillStyle = 'rgba(37,99,235,.55)';
        ctx.fill();
        ctx.strokeStyle = '#fff';
        ctx.stroke();
    });
}

tela.addEventListener('pointerdown', (ev) => {
    const ponto = (m) => {
        const r = tela.getBoundingClientRect();
        return [
            Math.min(tela.width, Math.max(0, (m.clientX - r.left) * tela.width / r.width)),
            Math.min(tela.height, Math.max(0, (m.clientY - r.top) * tela.height / r.height)),
        ];
    };
    const [px, py] = ponto(ev);
    const distancias = cantos.map(([x, y]) => Math.hypot(x - px, y - py));
    const i = distancias.indexOf(Math.min(...distancias));
    tela.setPointerCapture(ev.pointerId);
    const mover = (m) => { cantos[i] = ponto(m); pintar(); };
    mover(ev);
    tela.addEventListener('pointermove', mover);
    tela.addEventListener('pointerup', () => tela.removeEventListener('pointermove', mover), { once: true });
});

/** Transforma o quadrilátero marcado num rectângulo com o tamanho da folha, a 300 ppp. */
function endireitar() {
    const k = foto.naturalWidth / tela.width;
    const [[x0, y0], [x1, y1], [x2, y2], [x3, y3]] = cantos.map(([x, y]) => [x * k, y * k]);
    const ppp = Math.min(300, 3600 / (Math.max(M.largura_mm, M.altura_mm) / 25.4));
    const w = Math.round(M.largura_mm / 25.4 * ppp);
    const h = Math.round(M.altura_mm / 25.4 * ppp);

    const origem = document.createElement('canvas');
    origem.width = foto.naturalWidth;
    origem.height = foto.naturalHeight;
    const o = origem.getContext('2d', { willReadFrequently: true });
    o.fillStyle = '#fff';
    o.fillRect(0, 0, origem.width, origem.height);
    o.drawImage(foto, 0, 0);
    const s = o.getImageData(0, 0, origem.width, origem.height).data;
    const [sw, sh] = [origem.width, origem.height];

    const [dx1, dx2, sx] = [x1 - x2, x3 - x2, x0 - x1 + x2 - x3];
    const [dy1, dy2, sy] = [y1 - y2, y3 - y2, y0 - y1 + y2 - y3];
    const den = dx1 * dy2 - dx2 * dy1;
    if (Math.abs(den) < 100) throw new Error('Os quatro pontos estão demasiado juntos ou alinhados.');
    const g = (sx * dy2 - dx2 * sy) / den;
    const q = (dx1 * sy - sx * dy1) / den;
    const [a, b, d1, e1] = [x1 - x0 + g * x1, x3 - x0 + q * x3, y1 - y0 + g * y1, y3 - y0 + q * y3];

    const destino = document.createElement('canvas');
    destino.width = w;
    destino.height = h;
    const c = destino.getContext('2d');
    const img = c.createImageData(w, h);
    const t = img.data;
    for (let j = 0, n = 0; j < h; j++) {
        const v = (j + 0.5) / h;
        for (let i = 0; i < w; i++, n += 4) {
            const u = (i + 0.5) / w;
            const r = g * u + q * v + 1;
            const x = Math.min(sw - 1.001, Math.max(0, (a * u + b * v + x0) / r - 0.5));
            const y = Math.min(sh - 1.001, Math.max(0, (d1 * u + e1 * v + y0) / r - 0.5));
            const xi = x | 0;
            const yi = y | 0;
            const fx = x - xi;
            const fy = y - yi;
            const p = (yi * sw + xi) * 4;
            const baixo = yi + 1 < sh ? sw * 4 : 0;
            const lado = xi + 1 < sw ? 4 : 0;
            for (let m = 0; m < 3; m++) {
                t[n + m] = (s[p + m] * (1 - fx) + s[p + lado + m] * fx) * (1 - fy) + (s[p + baixo + m] * (1 - fx) + s[p + baixo + lado + m] * fx) * fy;
            }
            t[n + 3] = 255;
        }
    }
    c.putImageData(img, 0, 0);
    return new Promise((ok) => destino.toBlob(ok, 'image/jpeg', 0.95));
}

let doDisco = null; // ficheiro acabado de escolher, ainda por enviar
async function usarFundo(ficheiro) {
    estado('A enviar a imagem…');
    const r = await enviarImagem(ficheiro);
    marcar();
    d.fundo[face] = r.ficheiro;
    desenhar();
    await verificarFundo();
}

dialogo.addEventListener('click', (ev) => {
    const acao = ev.target.dataset.recorte;
    if (!acao) return;
    dialogo.close();
    tentar(async () => {
        if (acao === 'aplicar') await usarFundo(new File([await endireitar()], 'fundo.jpg', { type: 'image/jpeg' }));
        if (acao === 'inteira' && doDisco) await usarFundo(doDisco);
        doDisco = null;
    });
});
$('mFundo').onclick = () => tentar(async () => {
    const f = await escolherImagem();
    if (!f) return;
    doDisco = f;
    await abrirRecorte(URL.createObjectURL(f));
});
$('mEndireitar').onclick = () => tentar(() => { doDisco = null; return abrirRecorte(urlImagem(d.fundo[face])); });
$('mSemFundo').onclick = () => { marcar(); d.fundo[face] = null; $('mAvisoFundo').hidden = true; desenhar(); };

/** Avisa se a imagem vai sair deformada ou desfocada. */
async function verificarFundo() {
    const aviso = $('mAvisoFundo');
    aviso.hidden = true;
    if (!d.fundo[face]) return;
    const i = await carregar(urlImagem(d.fundo[face]));
    const diferenca = Math.abs((i.naturalWidth / i.naturalHeight) / (M.largura_mm / M.altura_mm) - 1);
    const ppp = i.naturalWidth / (M.largura_mm / 25.4);
    if (diferenca > 0.04) aviso.textContent = 'A imagem não tem a forma da folha e está esticada. Use “Endireitar e recortar”, ou corrija o tamanho do documento.';
    else if (ppp < 140) aviso.textContent = `A imagem tem pouca resolução (${Math.round(ppp)} ppp) e pode sair desfocada na impressão. O ideal são 300 ppp.`;
    aviso.hidden = aviso.textContent === '' || !(diferenca > 0.04 || ppp < 140);
}

iniciar(() => d);
desenhar();
verificarFundo().catch(() => {});
