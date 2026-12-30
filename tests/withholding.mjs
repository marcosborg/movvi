import assert from 'node:assert/strict';
import {lines, withholding} from '../public/withholding/amount.js';

assert.equal(withholding(['Retenção na fonte de IRS 1.230,45 €']),123045);
assert.equal(withholding(['IRS retido 25,50 EUR','IRS retido 25,50 EUR']),2550);
assert.equal(withholding(['Retenção na fonte IRS 0,00 €']),0);
assert.equal(withholding(lines([{str:'15,30 €',transform:[1,0,0,1,400,120]},
    {str:'Retenção na fonte',transform:[1,0,0,1,20,121]}])),1530);
for (const rows of [[], ['IVA 23,00 €'], ['IRS 23,00 %'], ['Base de incidência em IRS 100,00 €'],
    ['IRS retido 10,00 €','Retenção 12,00 €'],['Sem retenção','Retenção 1,00 €'],
    ['Anulado','IRS 20,00 €'], ['Retenção na fonte','Valor líquido 500,00 €']]) {
    assert.equal(withholding(rows), null);
}
