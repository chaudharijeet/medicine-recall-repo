import { boot } from './virtual.js';

// Each operation loads the latest browser snapshot under a Web Lock. No site
// cookies, photo data or form fields leave the device.
let vm, disk, revision, transient=false;
function openDisk(){
    return new Promise((resolve,reject)=>{
        const req=indexedDB.open('dosemark-browser-v1',1);
        req.onupgradeneeded=()=>req.result.createObjectStore('snapshots');
        req.onsuccess=()=>resolve(req.result);
        req.onerror=()=>reject(req.error);
        req.onblocked=()=>reject(new Error('blocked'));
    });
}
function snapshot(state){
    return new Promise((resolve,reject)=>{
        const tx=disk.transaction('snapshots',state?'readwrite':'readonly');
        const store=tx.objectStore('snapshots');
        const req=state?store.put(state,'app'):store.get('app');
        tx.oncomplete=()=>resolve(req.result);
        tx.onabort=()=>reject(tx.error);
    });
}
async function run({wasm,query='',form=null,token=null}) {
    if (wasm) {
        vm=await boot(wasm,'WORKER');
        try { disk=await openDisk(); } catch { transient=true; }
    }
    const withState=async()=>{
        if (disk) {
            try {
                const saved=await snapshot();
                if (saved && saved.revision!==revision) {
                    vm.php.writeFile('/data/store.sqlite',saved.data);
                    for (const name of vm.php.listFiles('/state')) {
                        if (/^sess_[a-zA-Z0-9,-]+$/.test(name)) vm.php.unlink('/state/'+name);
                    }
                    vm.restore(saved.session);
                    revision=saved.revision;
                } else if (!saved && revision) {
                    throw new Error('missing');
                }
            } catch { disk=null;transient=true; }
        }
        let r;
        for(let i=0;i<6;i++){
            r=await vm.run(query.split('#')[0],form,token);
            if(r.status!==303)break;
            if(!/^\/(?:\?[a-zA-Z0-9_=&-]+(?:#pharmacies)?)?$/.test(r.location))throw new Error('invalid redirect');
            query=r.location.slice(1);
            form=null;
        }
        if(![200,404,403].includes(r.status))throw new Error('request failed');
        if (disk && !token) {
            revision=Array.from(crypto.getRandomValues(new Uint32Array(4))).join('-');
            const record={revision,session:vm.save(),data:vm.php.readFileAsBuffer('/data/store.sqlite').slice()};
            try { await snapshot(record); } catch { disk=null;transient=true; }
        }
        return {query,status:r.status,html:r.text,transient};
    };
    let locks;
    try {locks=navigator.locks;}catch{}
    return locks ? locks.request('dosemark-db',withState) : withState();
}
let chain=Promise.resolve();
self.onmessage=({data})=>{
    chain=chain.then(()=>run(data))
        .then(result=>postMessage({id:data.id,result}))
        .catch(e=>postMessage({id:data.id,error:e.name||'Error'}));
};
