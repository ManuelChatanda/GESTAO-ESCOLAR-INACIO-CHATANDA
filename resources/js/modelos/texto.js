// Editor de modelos de texto. O HTML é sempre limpo no servidor antes de ser guardado.
import { $, cfg, enviarImagem, escolherImagem, estado, iniciar, mudou, tentar, urlImagem } from './comum';

const M = cfg.modelo;
const d = M.definicao;
const [folha, texto, rodape] = [$('mFolha'), $('mTexto'), $('mRodape')];
const SEM_FOTO = `data:image/svg+xml,${encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 30 40"><path fill="#e2e8f0" d="M0 0h30v40H0z"/><circle cx="15" cy="15" r="6" fill="#94a3b8"/><path fill="#94a3b8" d="M4 38c0-9 5-13 11-13s11 4 11 13z"/></svg>')}`;

function mostrarImagens(raiz) {
    raiz.querySelectorAll('img').forEach((i) => {
        if (i.dataset.ficheiro) i.src = urlImagem(i.dataset.ficheiro);
        else i.src = cfg.urls[i.dataset.campo] ?? SEM_FOTO;
        i.alt = '';
        i.draggable = false;
    });
}

function vestir() {
    const m = d.margens;
    Object.assign(folha.style, {
        width: `${M.largura_mm}mm`,
        minHeight: `${M.altura_mm}mm`,
        padding: `${m.cima}mm ${m.direita}mm ${m.baixo}mm ${m.esquerda}mm`,
        fontFamily: cfg.fontes[d.fonte],
        fontSize: `${d.tamanho}pt`,
        backgroundImage: d.fundo ? `url("${urlImagem(d.fundo)}")` : 'none',
        backgroundSize: `${M.largura_mm}mm ${M.altura_mm}mm`,
    });
    $('mSemFundo').disabled = !d.fundo;
}

/** Destaca as marcas ${…} sem mexer no texto. */
let espera;
function destacar() {
    if (!window.CSS?.highlights) return;
    const intervalos = [];
    const passo = document.createTreeWalker(folha, NodeFilter.SHOW_TEXT);
    while (passo.nextNode()) {
        for (const m of passo.currentNode.data.matchAll(/\$\{[^{}]*\}/g)) {
            const r = new Range();
            r.setStart(passo.currentNode, m.index);
            r.setEnd(passo.currentNode, m.index + m[0].length);
            intervalos.push(r);
        }
    }
    CSS.highlights.set('marcas', new Highlight(...intervalos));
}

function alterado() {
    mudou();
    clearTimeout(espera);
    espera = setTimeout(destacar, 200);
}

// ─── Selecção ───

let guardada = null;
document.addEventListener('selectionchange', () => {
    const s = getSelection();
    if (s.rangeCount && folha.contains(s.anchorNode)) {
        guardada = s.getRangeAt(0).cloneRange();
        $('mBarraTabela').hidden = !celula();
    }
});

function repor() {
    if (!guardada || !folha.contains(guardada.startContainer)) {
        guardada = document.createRange();
        guardada.selectNodeContents(texto);
        guardada.collapse(false);
    }
    const editor = rodape.contains(guardada.startContainer) ? rodape : texto;
    const r = guardada;
    editor.focus({ preventScroll: true });
    getSelection().removeAllRanges();
    getSelection().addRange(r);
}

const noActual = () => {
    const n = guardada?.commonAncestorContainer;
    return n?.nodeType === 1 ? n : n?.parentElement;
};
const celula = () => { const c = noActual()?.closest('td,th'); return c && folha.contains(c) ? c : null; };

function comando(nome, valor = null, css = true) {
    repor();
    document.execCommand('styleWithCSS', false, css);
    document.execCommand(nome, false, valor);
    alterado();
}

// O que se cola substitui o texto escolhido; imagens e tabelas entram a seguir, sem o apagar.
function inserir(html, substituir = false) {
    if (!substituir) guardada?.collapse(false);
    comando('insertHTML', html);
    mostrarImagens(folha);
}

function blocos() {
    repor();
    const r = getSelection().getRangeAt(0);
    const todos = [...folha.querySelectorAll('p,h1,h2,h3,h4,li,td,th,div:not([contenteditable])')];
    const dentro = todos.filter((b) => r.intersectsNode(b) && !b.querySelector('p,h1,h2,h3,h4,li'));
    return dentro.length ? dentro : [];
}

// ─── Barra ───

const grupos = {};
[...Object.entries(cfg.campos.texto), ...Object.entries(cfg.campos.linha)].forEach(([k, c]) => (grupos[c.grupo] ??= []).push([k, c.nome]));
if (cfg.temTabela) (grupos['Linha de notas'] ??= []).unshift(['tabela_notas', 'Tabela de notas completa']);
Object.entries(grupos).forEach(([g, campos]) => {
    const og = Object.assign(document.createElement('optgroup'), { label: g });
    campos.forEach(([k, n]) => og.append(new Option(n, k)));
    $('mCampos').append(og);
});

const accoes = {
    fonte: (v) => comando('fontName', cfg.fontes[v]),
    tamanho: (v) => {
        comando('fontSize', '7', false);
        const novos = [];
        folha.querySelectorAll('font[size="7"]').forEach((f) => {
            const s = document.createElement('span');
            s.style.fontSize = `${v}pt`;
            s.append(...f.childNodes);
            s.querySelectorAll('[style]').forEach((x) => { x.style.fontSize = ''; });
            if (f.color) s.style.color = f.color;
            if (f.face) s.style.fontFamily = f.face;
            f.replaceWith(s);
            novos.push(s);
        });
        if (novos.length) { // a troca desfez a selecção: volta a escolher o mesmo texto
            guardada = document.createRange();
            guardada.setStart(novos[0], 0);
            guardada.setEnd(novos.at(-1), novos.at(-1).childNodes.length);
            repor();
        }
        alterado();
    },
    cor: (v) => comando('foreColor', v),
    linha: (v) => { blocos().forEach((b) => { b.style.lineHeight = v; }); alterado(); },
    campo: (v) => comando('insertText', `\${${v}}`),
    logotipo: () => inserir('<img data-campo="logotipo" style="width: 28mm">'),
    insignia: () => inserir('<img data-campo="insignia" style="width: 20mm">'),
    qr: () => inserir('<img data-campo="qr" style="width: 27mm">'),
    fotografia: () => inserir('<img data-campo="fotografia" style="width: 30mm; height: 40mm">'),
    imagem: () => tentar(async () => {
        const f = await escolherImagem();
        if (!f) return;
        const r = await enviarImagem(f);
        inserir(`<img data-ficheiro="${r.ficheiro}" style="width: 40mm">`);
    }),
    tabela: () => {
        const td = '<td style="border: 0.75pt solid #000000; padding: 1mm 2mm">&nbsp;</td>';
        inserir(`<table style="width: 100%; border-collapse: collapse"><tbody>${`<tr>${td.repeat(3)}</tr>`.repeat(3)}</tbody></table><p>&nbsp;</p>`);
    },
    traco: () => comando('insertHorizontalRule'),
    pagina: () => inserir('<p style="page-break-before: always">&nbsp;</p>'),
};

$('mBarra').addEventListener('mousedown', (ev) => { if (ev.target.closest('button')) ev.preventDefault(); });
$('mBarraTabela').addEventListener('mousedown', (ev) => ev.preventDefault());
$('mBarra').addEventListener('click', (ev) => {
    const c = ev.target.closest('button')?.dataset.cmd;
    if (c) (accoes[c] ?? (() => comando(c)))();
});
$('mBarra').addEventListener('change', (ev) => {
    const c = ev.target.dataset.cmd;
    if (!c || !ev.target.value) return;
    accoes[c](ev.target.value);
    if (ev.target.tagName === 'SELECT') ev.target.value = '';
});

// Colar só com a formatação simples; o servidor volta a limpar.
folha.addEventListener('paste', (ev) => {
    const html = ev.clipboardData.getData('text/html');
    if (!html) return;
    ev.preventDefault();
    const doc = new DOMParser().parseFromString(html, 'text/html');
    doc.querySelectorAll('script,style,meta,link,title,img,iframe,object,svg').forEach((n) => n.remove());
    doc.querySelectorAll('*').forEach((n) => [...n.attributes].forEach((a) => { if (!['style', 'colspan', 'rowspan'].includes(a.name)) n.removeAttribute(a.name); }));
    inserir(doc.body.innerHTML, true);
});
folha.addEventListener('input', () => {
    if (rodape.innerHTML === '<br>') rodape.innerHTML = '';
    alterado();
});

// ─── Imagens ───

let img = null;
const medida = (v) => {
    const m = /^([\d.]+)(mm|cm|in|pt|px)$/.exec(v ?? '');
    return m ? Math.round(m[1] * { mm: 1, cm: 10, in: 25.4, pt: 25.4 / 72, px: 25.4 / 96 }[m[2]] * 10) / 10 : '';
};
function escolher(nova) {
    img?.classList.remove('sel');
    img = nova;
    $('mBarraImagem').hidden = !img;
    if (!img) return;
    img.classList.add('sel');
    $('mImgW').value = medida(img.style.width) || Math.round(img.offsetWidth * 25.4 / 96);
    $('mImgH').value = medida(img.style.height);
    $('mImgLado').value = img.style.float || '';
    $('mImgTrocar').hidden = img.dataset.campo === 'fotografia';
}
folha.addEventListener('click', (ev) => escolher(ev.target.tagName === 'IMG' ? ev.target : null));
$('mImgW').oninput = (ev) => {
    if (!(ev.target.value > 0)) return;
    const antes = medida(img.style.width);
    const h = medida(img.style.height);
    img.style.width = `${ev.target.value}mm`;
    if (h && antes) { // mantém a proporção
        const nova = Math.round(h * ev.target.value / antes * 10) / 10;
        img.style.height = `${nova}mm`;
        $('mImgH').value = nova;
    }
    alterado();
};
$('mImgH').oninput = (ev) => { img.style.height = ev.target.value > 0 ? `${ev.target.value}mm` : ''; alterado(); };
$('mImgLado').onchange = (ev) => { img.style.float = ev.target.value; alterado(); };
$('mImgTirar').onclick = () => { img.remove(); escolher(null); alterado(); };
$('mImgTrocar').onclick = () => tentar(async () => {
    const alvo = img;
    const f = await escolherImagem();
    if (!f) return;
    const r = await enviarImagem(f);
    delete alvo.dataset.campo;
    alvo.dataset.ficheiro = r.ficheiro;
    alvo.style.height = '';
    mostrarImagens(folha);
    alterado();
});

// ─── Tabelas ───

$('mBarraTabela').addEventListener('click', (ev) => {
    const acao = ev.target.dataset.tabela;
    const c = celula();
    if (!acao || !c) return;
    const tr = c.parentElement;
    const tabela = c.closest('table');
    const i = c.cellIndex;
    const limpa = (x) => { const n = x.cloneNode(false); n.innerHTML = '&nbsp;'; return n; };
    if (acao === 'linha+') {
        const nova = tr.cloneNode(false);
        [...tr.cells].forEach((x) => nova.append(limpa(x)));
        tr.after(nova);
    }
    if (acao === 'linha-') (tabela.rows.length > 1 ? tr : tabela).remove();
    if (acao === 'coluna+') [...tabela.rows].forEach((l) => { const x = l.cells[Math.min(i, l.cells.length - 1)]; x?.after(limpa(x)); });
    if (acao === 'coluna-') {
        if (tr.cells.length === 1) tabela.remove();
        else [...tabela.rows].forEach((l) => l.cells[i]?.remove());
    }
    if (acao.startsWith('coluna')) [...tabela.querySelectorAll('td,th')].forEach((x) => { x.style.width = ''; });
    if (acao === 'bordas') {
        const tem = [...tabela.querySelectorAll('td,th')].some((x) => /solid|double|dotted|dashed/.test(x.style.cssText));
        tabela.querySelectorAll('td,th').forEach((x) => { x.style.border = tem ? 'none' : '0.75pt solid #000000'; });
    }
    if (acao === 'tirar') tabela.remove();
    if (!tabela.isConnected) $('mBarraTabela').hidden = true;
    alterado();
});

// ─── Folha ───

[['mLargura', 'largura_mm'], ['mAltura', 'altura_mm']].forEach(([id, k]) => {
    $(id).value = M[k];
    $(id).oninput = (ev) => { if (ev.target.value >= 30 && ev.target.value <= 450) { M[k] = Number(ev.target.value); vestir(); mudou(); } };
});
document.querySelectorAll('[data-margem]').forEach((i) => {
    i.value = d.margens[i.dataset.margem];
    i.oninput = () => { d.margens[i.dataset.margem] = Math.min(80, Math.max(0, Number(i.value))); vestir(); mudou(); };
});
$('mFundo').onclick = () => tentar(async () => {
    const f = await escolherImagem();
    if (!f) return;
    estado('A enviar a imagem…');
    d.fundo = (await enviarImagem(f)).ficheiro;
    vestir();
    mudou();
});
$('mSemFundo').onclick = () => { d.fundo = null; vestir(); mudou(); };
$('mWord').querySelector('input').onchange = (ev) => {
    const f = ev.target.files[0];
    if (!f) return;
    if (f.size > cfg.limiteMb * 1048576) estado(`O ficheiro é demasiado grande. O máximo é ${cfg.limiteMb} MB.`, 'danger');
    else if (confirm('O texto actual deste modelo vai ser substituído pelo do Word. Continuar?')) { $('mWord').submit(); return; }
    ev.target.value = '';
};

document.execCommand('defaultParagraphSeparator', false, 'p');
texto.innerHTML = d.html;
rodape.innerHTML = d.rodape;
mostrarImagens(folha);
vestir();
destacar();
iniciar(() => {
    const limpo = (raiz) => {
        const c = raiz.cloneNode(true);
        c.querySelectorAll('img').forEach((i) => { i.removeAttribute('src'); i.removeAttribute('class'); });
        return c.innerHTML.trim();
    };
    return { ...d, html: limpo(texto), rodape: limpo(rodape) };
});
