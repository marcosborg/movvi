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

async function analyse(pdf, row) {
    const response = await fetch(row.querySelector('a').href, {
        mode:'same-origin', cache:'no-store', redirect:'error', signal:AbortSignal.timeout(30000)
    });
    if (!response.ok || !response.headers.get('Content-Type')?.startsWith('application/pdf')) return null;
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
        const pdf = await import('./pdfjs-6.5.438/pdf.min.js');
        pdf.GlobalWorkerOptions.workerSrc = new URL('./pdfjs-6.5.438/pdf.worker.min.js', import.meta.url).href;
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
