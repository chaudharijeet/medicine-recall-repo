import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readLabel } from '../public/assets/label.js';

const sample = {value:'1', name:'Novacil 500 mg', maker:'Cresta Labs'};
const catalog = [sample, {value:'2', name:'Velora 10 mg', maker:'Juniper Pharma'}];
const read = text => readLabel(text, catalog);

test('recognises labelled codes without changing case, punctuation or zeros', () => {
    for (const key of ['Batch:', 'B.No.', 'B No:', 'LOT #', 'Batch number -', 'Lot No.']) {
        assert.deepEqual(read('Novacil 500mg\nCresta Labs\n' + key + ' 00O-a_B/7.1'),
            {batch:'00O-a_B/7.1', product:'1'});
    }
});
test('never guesses a medicine without a matching name and maker', () => {
    assert.deepEqual(read('Novacil 500 mg\nBatch: 002'),{product:'',batch:'002'});
    assert.deepEqual(read('Novacil 50.0 mg\nCresta Labs\nBatch: 002'),{product:'',batch:'002'});
    assert.deepEqual(readLabel('Novacil 500mg Cresta Labs Batch: Aa', [sample,{...sample,value:'3'}]),
        {product:'',batch:'Aa'});
});
test('multiple batch labels or known product names require a narrower photo', () => {
    assert.match(read('Batch: NV-2841\nBatch: NV-3012').problem,/Several/);
    assert.match(read('Novacil 500mg Cresta Labs\nVelora 10mg Batch: AA').problem,/Several/);
});
test('does not silently shorten a long or unsupported identifier', () => {
    assert.ok(read('Batch: ' + 'A'.repeat(33)).problem);
    assert.ok(read('Batch: Aa@004').problem);
    assert.ok(read('Batch No.\nEXP 12/30').problem);
    assert.ok(read('Unlabelled 22442').problem);
    assert.deepEqual(read('Novacil 500mg Cresta Labs'),{product:'1',batch:''});
});
