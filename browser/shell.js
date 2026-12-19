(()=>{
'use strict';
const localFile=location.protocol==='file:';
const packed=Object.fromEntries(Array.from(document.querySelectorAll('script[data-resource]'),e=>[e.id,e.textContent]));
const assets=__ART__;
const icons=__ICONS__;
const kits=__KIT__;
const credits=__CREDITS__;
let next=0,transport,busy=false,loaded=false,stopUI=()=>{};
const pending=new Map(), resources=new Map();
const fromBase64=t=>{
    if (Uint8Array.fromBase64) return Uint8Array.fromBase64(t);
    const s=atob(t),bytes=new Uint8Array(s.length);
    for(let i=0;i<s.length;i++)bytes[i]=s.charCodeAt(i);
    return bytes;
};
function toBase64(bytes){
    if(bytes.toBase64)return bytes.toBase64();
    let s='';
    for(let i=0;i<bytes.length;i+=32768)s+=String.fromCharCode(...bytes.subarray(i,i+32768));
    return btoa(s);
}
async function unpack(bytes){
    if(bytes[0]!==31||bytes[1]!==139)return bytes;
    const stream=new Blob([bytes]).stream().pipeThrough(new DecompressionStream('gzip'));
    return new Uint8Array(await new Response(stream).arrayBuffer());
}
async function resource(key){
    if (!resources.has(key)) {
        const get=async()=>{
            const code=packed[key];
            if(!code.startsWith('@'))return fromBase64(code);
            const r=await fetch('./'+key+'.bin');
            if(!r.ok)throw new Error('Download failed');
            const bytes=new Uint8Array(await r.arrayBuffer());
            if (bytes[0]!==31||bytes[1]!==139)throw new Error('Check sign-in');
            return bytes;
        };
        resources.set(key,get().catch(e=>{resources.delete(key);throw e;}));
    }
    return resources.get(key);
}
const asScript=bytes=>URL.createObjectURL(new Blob([bytes],{type:'text/javascript'}));
let scanTools=null;
async function readerFiles(){
    if (!scanTools) {
        const [client,worker,lang]=await Promise.all(['client','reader','english'].map(async k=>unpack(await resource(k))));
        scanTools={lib:asScript(client), worker:asScript(worker), lang};
    }
    return scanTools;
}
function download(blob,filename) {
    const src=URL.createObjectURL(blob), a=document.createElement('a');
    a.download=filename;
    a.href=src;
    document.body.append(a);
    a.click();
    a.remove();
    setTimeout(()=>URL.revokeObjectURL(src),60000);
}
async function offline(button){
    if(button.getAttribute('aria-disabled')==='true')return;
    const label=button.innerHTML;
    button.setAttribute('aria-disabled','true');
    button.textContent='Preparing offline copy…';
    try{
        let page=await (await fetch('./index.html')).text();
        if(!page.includes('data-resource')||!page.includes('Dosemark'))throw new Error('App unavailable');
        const entries=await Promise.all(Object.keys(packed).map(async key=>[key,await resource(key)]));
        for(const [key,bytes] of entries) page=page.replace('@'+key+'.bin@',toBase64(bytes));
        if(/@[a-z]+\.bin@/.test(page)) throw new Error('Missing offline component');
        download(new Blob([page],{type:'text/html;charset=utf-8'}),'Dosemark.html');
        button.textContent='Open Dosemark.html in Downloads';
    } catch {
        button.textContent='Check your connection and try again';
    } finally {
        button.removeAttribute('aria-disabled');
        setTimeout(()=>{button.innerHTML=label;},7000);
    }
}
function installUI(){
    let cleanup=()=>{};
__ORIGINALUI__
    return cleanup;
}
function call(data){
    return new Promise((resolve,reject)=>{
        const id=++next;
        pending.set(id,{resolve,reject});
        transport.postMessage({...data,id},data.wasm?[data.wasm.buffer]:[]);
    });
}
function failed(){
    for(const p of pending.values())p.reject(new Error('Browser runtime unavailable'));
    pending.clear();
}
function errorState(expired=false){
    stopUI();
    const main=document.createElement('main');
    main.className='launch';
    main.innerHTML='<img src="'+assets['logo.svg']+'" width="53" height="53" alt=""><h1>Dosemark</h1><p role="status"></p><button class="btn primary">Reload demo</button>';
    main.querySelector('p').textContent=expired?'The practice session changed. Reload before trying again.':localFile?'The demo couldn’t open here. Open the downloaded HTML file directly in a current Chrome or Safari browser.':'The demo couldn’t load. Check your connection and open this link in a current Chrome or Safari browser.';
    main.querySelector('button').onclick=()=>{location.hash='';location.reload();};
    document.body.replaceChildren(main);
}
function readRoute(){
    const anchor=location.hash.slice(1);
    return /^\?[a-zA-Z0-9_=&-]{1,130}(?:#pharmacies)?$/.test(anchor)?anchor:'';
}
function page(response,mode){
    if(response.status===403)return errorState(true);
    const body=response.html.match(/<body>([\s\S]*?)<\/body>/i)?.[1];
    if(!body)throw new Error('Missing page');
    const title=document.createElement('textarea');
    title.innerHTML=response.html.match(/<title>([^<]*)<\/title>/i)?.[1]||'Dosemark';
    document.title=title.value;
    const rendered=body.replaceAll('href="/assets/icons.svg#','href="#symbol-')
      .replace(/src="\/assets\/([a-zA-Z0-9/.\-]+)"/g,(_,path)=>'src="'+assets[path]+'"')
      .replaceAll('href="/assets/classroom-kit.pdf"','href="#kit" data-kit')
      .replace(/href="\/(\?[^"]*)?"/g,(_,path)=>'href="#'+(path||'')+'" data-route');
    const root=document.createElement('body');
    root.innerHTML=icons+rendered;
    if(response.transient){
        const reminder=document.createElement('p');
        reminder.className='callout';
        reminder.textContent='Storage is unavailable. These practice records will last only until you reload or close this tab.';
        root.querySelector('main')?.prepend(reminder);
    }
    if (localFile)for(const link of root.querySelectorAll('.offline'))link.remove();
    stopUI();
    document.body.replaceWith(root);
    const fragment=response.query?'#'+response.query:'';
    if(location.hash!==fragment){
        const newurl=new URL(location.href);
        newurl.hash=fragment;
        try {history[mode==='push'?'pushState':'replaceState'](null,'',newurl.href);}
        catch {location.hash=fragment;}
    }
    stopUI=installUI();
    scrollTo(0,0);
    if(loaded){
        const content=document.querySelector('#main');
        content?.setAttribute('tabindex','-1');
        content?.focus({preventScroll:true});
    }
    if(response.query.endsWith('#pharmacies'))document.getElementById('pharmacies')?.scrollIntoView();
    loaded=true;
}
async function navigate(query,form,mode='push',wasm){
    if(busy)return;
    busy=true;
    document.body.setAttribute('aria-busy','true');
    try { page(await call({query,form,wasm}),mode); }
    catch { errorState(); }
    finally {busy=false;document.body.removeAttribute('aria-busy');}
}
document.addEventListener('click',e=>{
    const a=e.target.closest('a');
    if(!a||e.defaultPrevented)return;
    if(a.hasAttribute('data-route')){
        if (e.metaKey||e.ctrlKey||e.shiftKey||e.altKey||e.button!==0)return;
        e.preventDefault();
        navigate(a.getAttribute('href').slice(1));
    } else if(a.hasAttribute('data-kit')){
        e.preventDefault();download(new Blob([fromBase64(kits)],{type:'application/pdf'}),'Dosemark-classroom-kit.pdf');
    } else if(a.classList.contains('offline')){
        e.preventDefault();offline(a);
    } else if(a.hasAttribute('data-credits')){
        e.preventDefault();download(new Blob([credits],{type:'text/plain;charset=utf-8'}),'Dosemark-credits.txt');
    } else if(a.classList.contains('skip')){
        e.preventDefault();
        const main=document.getElementById('main');main.tabIndex=-1;main.focus();main.scrollIntoView();
    }
});
document.addEventListener('submit',e=>{
    if(e.defaultPrevented||e.target.method!=='post')return;
    e.preventDefault();
    if(busy)return;
    const fd=new FormData(e.target);
    if(e.submitter?.name)fd.append(e.submitter.name,e.submitter.value);
    navigate(readRoute(),new URLSearchParams(fd).toString());
});
window.addEventListener('popstate',()=>{if(loaded)navigate(readRoute(),null,'replace');});
async function start(){
    try{
        const [engine,wasm]=await Promise.all(['engine','runtime'].map(async k=>unpack(await resource(k))));
        const url=asScript(engine);
        transport=new Worker(url);
        transport.onmessage=({data})=>{
            const p=pending.get(data.id);
            pending.delete(data.id);
            if(data.error)p?.reject(new Error(data.error));
            else p?.resolve(data.result);
        };
        transport.onerror=failed;
        transport.onmessageerror=failed;
        await navigate(readRoute(),null,'replace',wasm);
        URL.revokeObjectURL(url);
    }catch{errorState();}
}
start();
})();
