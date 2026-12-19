// Run with an installed Chromium. The test opens the actual ZIP in a new,
// offline browser profile and fails if it tries to reach a web server.
const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const { mkdtempSync, rmSync } = require('node:fs');
const { tmpdir } = require('node:os');
const { resolve, join } = require('node:path');
const { pathToFileURL } = require('node:url');
const archive = resolve(process.argv[2] || 'Dosemark.zip');

async function exercise() {
    const folder = mkdtempSync(join(tmpdir(), 'dosemark-'));
    const file = join(folder, 'Dosemark.html');
    let browser;
    try {
        execFileSync('python3', ['-c', [
            'from zipfile import ZipFile',
            'import sys',
            'with ZipFile(sys.argv[1]) as z:',
            '    assert z.namelist() == ["Dosemark.html"]',
            '    assert z.infolist()[0].file_size < 30000000',
            '    z.extract("Dosemark.html", sys.argv[2])',
        ].join('\n'), archive, folder]);
        browser = await chromium.launch({executablePath: process.env.CHROME || undefined});
        const context = await browser.newContext({offline:true, viewport:{width:1360,height:900}});
        const p = await context.newPage();
        p.setDefaultTimeout(15000);
        const errors = [], external = [];
        // On managed computers where file: navigation is disabled, deliver
        // just the document from memory. No web server or network is used.
        const fixture = 'http://127.0.0.1/Dosemark.html';
        const memory = process.env.OFFLINE_FIXTURE === '1';
        if (memory) {
            await p.route(fixture, route=>route.fulfill({path:file,contentType:'text/html; charset=utf-8'}));
        }
        p.on('request',r=>{if(/^https?:/.test(r.url()) && !(memory && r.url()===fixture && r.isNavigationRequest()))external.push(new URL(r.url()).host);});
        p.on('pageerror',e=>errors.push(e.message.slice(0,180)));
        p.on('console',msg=>{if(msg.type()==='error')errors.push(msg.text().slice(0,180));});
        try {
            await p.goto(memory ? fixture : pathToFileURL(file).href);
            const pick = s => p.locator(s);
            await pick('.hero').waitFor();
            assert.match(await pick('.hero').innerText(),/NV-2841/);
            assert.match(await pick('.hero').innerText(),/simulated recall/i);
            assert.equal(await pick('[data-item]:visible').count(),6);
            await pick('footer [data-open=about]').click();
            assert.match(await pick('#about').innerText(),/PHP 8\.4\.29 with SQLite/);
            await pick('#about .primary').click();
            for (const width of [320,390,768,1360]) {
                await p.setViewportSize({width,height:900});
                assert(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'Overflow at '+width);
            }
            if (process.env.DASHBOARD_CAPTURE) await p.screenshot({path:process.env.DASHBOARD_CAPTURE,fullPage:true});
            await pick('.hero a').first().click();
            await pick('[name=compare]').fill('NV-3012');
            await pick('#compare .primary').click();
            assert.match(await pick('#compare output').innerText(),/Different batch/);
            await pick('[data-compare-scan]').click();
            await pick('#try-scan').click();
            await pick('#scan').waitFor({state:'hidden',timeout:30000});
            assert.equal(await pick('[name=compare]').inputValue(),'NV-2841');
            await pick('#compare .primary').click();
            assert.match(await pick('#compare output').innerText(),/Batch matches/);
            await pick('.brand').click();
            await pick('.page-title [data-add]').click();
            await pick('#packet-form [name=product]').selectOption('1');
            await pick('#packet-form [name=batch]').fill('DEMO-990');
            await pick('#packet-form [name=qty]').fill('3');
            await pick('#packet-form .primary').click();
            await pick('main').getByText('DEMO-990',{exact:false}).first().waitFor();
            await p.reload();
            await pick('main').getByText('DEMO-990',{exact:false}).first().waitFor();
            await pick('.demo-switch').click();
            await pick('button[value=cedar]').click();
            await p.getByRole('heading',{name:'Record a sale'}).waitFor();
            await pick('.demo-switch').click();
            await pick('button[value=customer]').click();
            await pick('.hero').waitFor();
            assert.deepEqual(external,[]);
            assert.deepEqual(errors,[]);
            console.log(memory ? 'Offline in-memory document' : 'Direct file', 'ZIP passed in Chromium. PHP 8.4.29, local OCR, recall comparison, purchase persistence, roles, widths and zero external requests.');
        } catch (e) {
            console.error(errors.slice(0,5), external, (await p.locator('body').innerText()).slice(0,220));
            throw e;
        }
    } finally {
        if (browser) await browser.close();
        rmSync(folder,{recursive:true,force:true});
    }
}
exercise().catch(e=>{console.error(e);process.exitCode=1;});
