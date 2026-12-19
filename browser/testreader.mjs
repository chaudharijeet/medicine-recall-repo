import { readFileSync } from 'node:fs';
import { gunzipSync } from 'node:zlib';
import { strict as assert } from 'node:assert';
import vm from 'node:vm';
const dir='./dist/';
const payload=k=>gunzipSync(readFileSync(dir+k+'.bin'));
let reply,seq=0;const handlers=[];
const ctx=vm.createContext({
  addEventListener:(name,callback)=>{if(name==='message')handlers.push(callback);},
  postMessage:(r)=>{if(r.status==='resolve')reply.resolve(r.data);if(r.status==='reject')reply.reject(new Error(JSON.stringify(r.data)));},
  setTimeout,clearTimeout,setInterval,clearInterval,atob,btoa,console,TextEncoder,TextDecoder,URL,Blob,File,performance,crypto,MessageChannel,
  importScripts:()=>{throw Error('Unexpected external script');},fetch:(url,opts)=>{if(String(url).startsWith('data:'))return fetch(url,opts);throw Error('network disabled');},location:{href:'blob:https://demo.example.org/worker'}
},{codeGeneration:{wasm:true,strings:false}});
vm.runInContext('self=globalThis;',ctx);
vm.runInContext(payload('reader').toString('utf8'),ctx);
const bytes=b=>vm.runInContext('new Uint8Array('+b.length+')',ctx).map((v,i)=>b[i]);
function doJob(action,payload){
    return new Promise((resolve,reject)=>{
        reply={resolve,reject};
        const data={jobId:'job'+(++seq),workerId:'Worker-0',action,payload};for(const handler of handlers)handler({data});
    });
}
const langs=[{code:'eng',data:bytes(payload('english'))}];
await doJob('load',{options:{lstmOnly:true}});
await doJob('loadLanguage',{langs,options:{cacheMethod:'none',gzip:false,lstmOnly:true}});
await doJob('initialize',{langs,oem:1,config:{}});
const image=bytes(readFileSync('../public/assets/images/scan-demo.png'));
const {text}=await doJob('recognize',{image,options:{},output:{text:true}});
console.log(text.slice(0,220));
assert.match(text,/NV-2841/);
assert.match(text,/Novacil/i);
console.log('On-device reader recognized the simulated packet from its bundled resources.');
