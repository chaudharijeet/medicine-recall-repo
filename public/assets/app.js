import { readLabel } from './label.js';

const get = (selector, root = document) => root.querySelector(selector);
const all = (selector, root = document) => Array.from(root.querySelectorAll(selector));

function openDialog(id) {
    const old = get('dialog[open]');
    if (old) old.close();
    get('#' + id).showModal();
}

document.addEventListener('click', event => {
    for (const menu of all('.dropdown[open]')) {
        if (!menu.contains(event.target) || event.target.closest('.menu button')) menu.open = false;
    }
    const button = event.target.closest('button');
    if (!button) return;
    if (button.dataset.open) openDialog(button.dataset.open);
    if (button.hasAttribute('data-close')) button.closest('dialog').close();
    if (button.hasAttribute('data-dismiss')) button.closest('.flash').remove();
});

document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
        for (const dropdown of all('.dropdown[open]')) {
            dropdown.open = false;
            get('summary', dropdown).focus();
        }
    }
});

for (const section of all('[data-collection]')) {
    const filters = all('[data-filter]', section);
    const search = get('[data-search]', section);
    const cards = get('.cards', section);
    const items = all('[data-item]', section);
    const refresh = () => {
        const active = get('[data-filter][aria-pressed=true]', section).dataset.filter;
        const term = search.value.trim().toLowerCase();
        let matches = 0;
        for (const item of items) {
            item.hidden = !item.dataset.groups.split(' ').includes(active) || !item.dataset.item.toLowerCase().includes(term);
            if (!item.hidden) matches++;
        }
        get('[data-empty]', section).hidden = matches > 0;
    };
    for (const f of filters) {
        f.addEventListener('click', () => {
            for (const other of filters) other.setAttribute('aria-pressed', String(f === other));
            refresh();
        });
    }
    search.addEventListener('input', refresh);
    refresh();
    if (cards) {
        const display = mode => {
            cards.classList.toggle('list', mode === 'list');
            for (const b of all('[data-mode]', section)) b.setAttribute('aria-pressed', String(b.dataset.mode === mode));
        };
        for (const b of all('[data-mode]', section)) {
            b.addEventListener('click', () => {
                display(b.dataset.mode);
                try { localStorage.setItem('dosemark-view', b.dataset.mode); } catch {}
            });
        }
        try { if (localStorage.getItem('dosemark-view') === 'list') display('list'); } catch {}
    }
}

for (const button of all('[data-copy]')) {
    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(button.dataset.copy);
            button.textContent = 'Copied';
            setTimeout(() => button.textContent = button.dataset.copy, 1500);
        } catch {
            const range = document.createRange();
            range.selectNodeContents(button);
            window.getSelection().removeAllRanges();
            window.getSelection().addRange(range);
        }
    });
}

for (const check of all('[name=unknown], [name=all_batches]')) {
    const update = () => {
        const input = check.form.elements.batch;
        input.disabled = check.checked;
        if (get('#unknown-hint')) get('#unknown-hint').hidden = !check.checked;
    };
    check.addEventListener('change', update);
    update();
}

const packet = get('#packet-form');
function resetEntry(scanned) {
    packet.reset();
    const f = packet.elements;
    f.scanned.disabled = f.verified.disabled = !scanned;
    get('#ocr-result').hidden = get('#ocr-confirm').hidden = !scanned;
    f.unknown.dispatchEvent(new Event('change'));
}
if (packet) {
    const select = packet.elements.product;
    const custom = get('#custom');
    const update = () => {
        custom.hidden = custom.disabled = select.value !== 'new';
        if (custom.disabled) get('[name=qty]', packet).title = 'Number of units in this packet';
    };
    select.addEventListener('change', update);
    for (const add of all('[data-add]')) {
        add.addEventListener('click', () => {
            resetEntry(false);
            if (add.dataset.add) select.value = add.dataset.add;
            update();
            openDialog('add');
        });
    }
    update();
}

const compare = get('#compare');
if (compare) {
    const output = get('output', compare);
    compare.addEventListener('input', () => { output.textContent = ''; });
    compare.addEventListener('submit', e => {
        e.preventDefault();
        const raw = compare.elements.compare.value.trim();
        output.textContent = !/^[a-zA-Z0-9][a-zA-Z0-9.\/_-]{0,31}$/.test(raw)
            ? 'Enter the exact printed batch without spaces.'
            : raw === compare.dataset.batch
                ? 'Batch matches this notice. Confirm the product and contact a pharmacist.'
                : 'Different batch text. Check case, letters and zeros. This cannot confirm safety.';
    });
}

// Only load recognition software after the visitor requests it. The worker, model,
// and image all stay on this origin. No uploaded photo is sent to PHP.
if (get('#scan')) {
    const modal = get('#scan');
    const photo = get('#photo');
    const status = get('#scan-status');
    const sample = get('#try-scan');
    const preview = get('#scan-preview');
    const example = preview.src;
    let useCompare = false;
    let generation = 0;
    let worker;
    let imageURL;
    function openScan(forCompare) {
        useCompare = forCompare;
        if (forCompare) {
            compare.reset();
            get('output', compare).textContent = '';
        }
        get('[data-add]', modal).hidden = forCompare;
        status.textContent = 'Use a sample or a fictional test image. Check every letter and digit before saving.';
        photo.value = '';
        preview.src = example;
        sample.disabled = photo.disabled = false;
        openDialog('scan');
    }
    for (const trigger of all('[data-scan]')) trigger.addEventListener('click', () => openScan(false));
    get('[data-compare-scan]')?.addEventListener('click', () => openScan(true));
    modal.addEventListener('close', () => {
        generation++;
        worker?.terminate();
        worker = null;
        if (imageURL) URL.revokeObjectURL(imageURL);
    });
    function acceptResult(text) {
        const f = packet.elements;
        const catalog = Array.from(f.product.options).filter(o => o.dataset.name)
            .map(o => ({value: o.value, name: o.dataset.name, maker: o.dataset.maker}));
        const {batch, product, problem} = readLabel(text, catalog);
        if (problem) {
            status.textContent = problem;
            return;
        }
        if (useCompare) {
            if (product && product !== compare.dataset.product) {
                status.textContent = 'This looks like a different medicine. Check the name, strength and manufacturer.';
                return;
            }
            if (!batch) {
                status.textContent = 'No clear batch detected. Try a closer photo of the printed batch.';
                return;
            }
            compare.elements.compare.value = batch;
            get('output', compare).textContent = 'Check the medicine and scanned text before comparing.';
            modal.close();
            compare.elements.compare.focus();
            return;
        }
        resetEntry(true);
        f.product.value = product;
        f.product.dispatchEvent(new Event('change'));
        f.batch.value = batch;
        get('#ocr-result').textContent = 'Photo read on this device. ' +
            (!batch ? 'No clear batch detected. ' : '') +
            (!product ? 'Select the medicine manually. ' : '') +
            'Check each field against the packet.';
        openDialog('add');
    }
    async function read(file) {
        const token = ++generation;
        sample.disabled = photo.disabled = true;
        status.textContent = 'Loading the on-device text reader…';
        try {
            if (file && (!['image/jpeg','image/png','image/webp'].includes(file.type) || file.size > 10*1024*1024)) {
                status.textContent = 'Choose a JPEG, PNG or WebP photo under 10 MB.';
                return;
            }
            if (imageURL) URL.revokeObjectURL(imageURL);
            preview.src = file ? (imageURL = URL.createObjectURL(file)) : example;
            await preview.decode();
            if (token !== generation) return;
            const scale = Math.min(1, 1900 / Math.max(preview.naturalWidth, preview.naturalHeight));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(preview.naturalWidth * scale);
            canvas.height = Math.round(preview.naturalHeight * scale);
            canvas.getContext('2d').drawImage(preview, 0, 0, canvas.width, canvas.height);
            if (!window.Tesseract) {
                await new Promise((resolve, reject) => {
                    const lib = document.createElement('script');
                    lib.src = '/assets/reader/tesseract.min.js';
                    lib.onload = resolve; lib.onerror = reject;
                    document.head.append(lib);
                });
            }
            if (token !== generation) return;
            const path = location.origin + '/assets/reader';
            const reader = await Tesseract.createWorker('eng', 1, {
                workerPath: path + '/worker.min.js', workerBlobURL: false,
                corePath: path + '/tesseract-core-lstm.wasm.js', langPath: path,
                cacheMethod: 'none',
                logger: msg => {
                    if (msg.status === 'recognizing text' && token === generation) {
                        status.textContent = 'Reading text… ' + Math.round(msg.progress * 100) + '%';
                    }
                }
            });
            if (token !== generation) { reader.terminate(); return; }
            worker = reader;
            const result = await reader.recognize(canvas);
            if (token === generation) acceptResult(result.data.text);
        } catch {
            if (token === generation) status.textContent = 'Couldn’t read this photo. Try a tighter crop or type the printed batch manually.';
        } finally {
            if (token === generation) {
                worker?.terminate();
                worker = null;
                sample.disabled = photo.disabled = false;
                photo.value = '';
            }
        }
    }
    sample.addEventListener('click', () => read(null));
    photo.addEventListener('change', () => { if (photo.files[0]) read(photo.files[0]); });
}

// Poll only while a customer is looking at the site. A banner keeps drafts and
// in-progress scans intact when another practice session publishes a notice.
const updates = get('#updates');
if (updates) {
    const link = get('a', updates);
    const nav = get('nav a[href="/?page=alerts"]');
    const token = get('input[name=csrf]').value;
    const announce = (message, href = '/') => {
        if (link.textContent !== message) {
            link.href = href;
            link.textContent = message;
        }
        updates.hidden = false;
    };
    let pending = false;
    const checkUpdates = async () => {
        if (pending || document.hidden) return;
        pending = true;
        const request = new AbortController();
        const timeout = setTimeout(() => request.abort(), 8000);
        try {
            const response = await fetch('/updates.php', {
                cache:'no-store', headers:{'X-Dosemark-View':token}, signal:request.signal
            });
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (data.changedSession) {
                announce('Your session changed. Return to the current workspace.');
                return;
            }
            let count = get('.count', nav);
            if (data.unread) {
                if (!count) {
                    count = document.createElement('span');
                    count.className = 'count';
                    nav.append(count);
                }
                count.textContent = data.unread;
            } else {
                count?.remove();
            }
            if (data.latestAlert > Number(updates.dataset.alert)) {
                announce('New recall information is available. Review your alerts.', '/?page=alerts');
            } else if (data.latestPurchase > Number(updates.dataset.purchase)) {
                announce('A packet was added. View your purchases.', '/?page=purchases');
            } else {
                updates.hidden = true;
            }
        } catch {
            announce('Could not check for updates. Reconnect and reload this page.', location.href);
        } finally {
            clearTimeout(timeout);
            pending = false;
        }
    };
    setInterval(checkUpdates, 15000);
    document.addEventListener('visibilitychange', checkUpdates);
    window.addEventListener('online', checkUpdates);
    window.addEventListener('pageshow', e => { if (e.persisted) checkUpdates(); });
}
