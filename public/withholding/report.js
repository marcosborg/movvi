import { lines, withholding } from './amount.js';

const button = document.querySelector('#analyse');
const summary = document.querySelector('#summary');
const filter = document.querySelector('#result');
const rows = [...document.querySelectorAll('#documents tr')];
const pdfs = rows.filter(row => row.dataset.pdf === '1');
const currency = new Intl.NumberFormat('pt-PT', {style:'currency', currency:'EUR'});

function refresh(progress = '') {
    const counts = {yes:0, no:0, review:0};
    for (const row of rows) {
        counts[row.dataset.state]++;
        row.hidden = !!filter.value && filter.value !== row.dataset.state;
    }
    summary.textContent = progress + counts.yes + ' com retenção · ' + counts.no +
        ' sem retenção · ' + counts.review + ' a conferir';
}

async function loadReader() {
    const pdf = await import('./pdfjs-6.5.438/pdf.min.js');
    pdf.GlobalWorkerOptions.workerSrc = new URL('./pdfjs-6.5.438/pdf.worker.min.js', import.meta.url).href;
    return pdf;
}

async function original(row) {
    const response = await fetch(row.querySelector('a').href, {
        mode:'same-origin', cache:'no-store', redirect:'error', signal:AbortSignal.timeout(30000)
    });
    if (!response.ok) throw new Error('Documento indisponível');
    return response;
}

async function analyse(pdf, row) {
    const response = await original(row);
    if (!response.headers.get('Content-Type')?.startsWith('application/pdf')) return null;
    const data = await response.arrayBuffer();
    if (data.byteLength > 10485760) return null;
    const task = pdf.getDocument({data, useWasm:false, disableFontFace:true, isEvalSupported:false});
    try {
        const doc = await task.promise;
        if (doc.numPages > 6) return null;
        const text = [];
        for (let page = 1; page <= doc.numPages; page++) {
            const content = await (await doc.getPage(page)).getTextContent();
            text.push(...lines(content.items));
        }
        return withholding(text);
    } finally {
        await task.destroy();
    }
}

filter.onchange = () => refresh();
button.disabled = !pdfs.length;
refresh();
button.onclick = async () => {
    button.disabled = filter.disabled = true;
    filter.value = '';
    try {
        const pdf = await loadReader();
        for (const [i,row] of pdfs.entries()) {
            refresh('A ler PDF ' + (i+1) + ' de ' + pdfs.length + ' · ');
            const cents = await analyse(pdf, row).catch(() => null);
            row.dataset.state = cents === null ? 'review' : cents ? 'yes' : 'no';
            row.querySelector('[data-value]').textContent = cents === null ? 'Conferir original' :
                (cents ? currency.format(cents/100) : 'Sem retenção (0,00 €)');
        }
        refresh('Leitura concluída · ');
    } catch {
        summary.textContent = 'Não foi possível iniciar a leitura. Atualize a página ou confira os originais.';
    } finally {
        button.disabled = filter.disabled = false;
    }
};

// Render locally. No embedded viewer, external service or persistent copy.
const dialog = document.querySelector('#original');
const content = document.querySelector('#preview-content');
let current;
document.querySelector('#close-preview').onclick = () => dialog.close();
dialog.onclose = () => {
    current = null;
    content.replaceChildren();
};

async function preview(row) {
    const frame = document.createElement('div');
    current = frame;
    content.replaceChildren(frame);
    frame.textContent = 'A abrir…';
    document.querySelector('#preview-title').textContent = 'Recibo ' + row.cells[1].textContent;
    dialog.showModal();
    let task;
    try {
        const response = await original(row);
        const blob = await response.blob();
        if (blob.size > 10485760 || current !== frame) throw new Error();
        if (blob.type.startsWith('image/')) {
            const img = new Image();
            img.style.width = '100%';
            const url = URL.createObjectURL(blob);
            try {
                img.src = url;
                await img.decode();
                frame.replaceChildren(img);
            } finally {
                URL.revokeObjectURL(url);
            }
            return;
        }
        if (blob.type !== 'application/pdf') throw new Error();
        const pdf = await loadReader();
        task = pdf.getDocument({data:await blob.arrayBuffer(),useWasm:false,isEvalSupported:false});
        const doc = await task.promise;
        if (doc.numPages > 6) throw new Error();
        frame.replaceChildren();
        for (let n = 1; n <= doc.numPages && current === frame; n++) {
            const page = await doc.getPage(n);
            const size = page.getViewport({scale:1});
            const viewport = page.getViewport({scale:Math.min(1400/size.width,2100/size.height)});
            const canvas = document.createElement('canvas');
            canvas.width = viewport.width;
            canvas.height = viewport.height;
            canvas.style.width = '100%';
            await page.render({canvas,viewport}).promise;
            frame.append(canvas);
        }
    } catch {
        frame.textContent = 'Pré-visualização indisponível. Descarregue o original para conferir.';
    } finally {
        if (task) await task.destroy();
    }
}

for (const button of document.querySelectorAll('[data-preview]')) {
    button.onclick = () => preview(button.closest('tr'));
}
