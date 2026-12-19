import { PHP, loadPHPRuntime } from '@php-wasm/universal';
import * as loader from './node_modules/@php-wasm/web-8-4/asyncify/php_8_4.js';
import sources from './app.json' with {type:'json'};
const enc=new TextEncoder();
export async function boot(wasmBinary,runtime){
 const php=new PHP(await loadPHPRuntime({init:(type,opts)=>loader.init(runtime || type,opts)}, {wasmBinary}));
 for(const d of ['/www','/www/views','/www/public','/www/app','/state','/data']) php.mkdir(d);
 for(const [filename,content] of Object.entries(sources))php.writeFile('/www/'+filename,content);
 let cookie='';
 return {php,
  save(){
   return {cookie,entries:php.listFiles('/state').filter(k=>k.startsWith('sess_')).map(k=>[k,php.readFileAsBuffer('/state/'+k).slice()])};
  },
  restore(state){
   if(!state) return;
   cookie=state.cookie;
   for(const [name,data] of state.entries) if(/^sess_[a-zA-Z0-9,-]+$/.test(name))php.writeFile('/state/'+name,data);
  },
  async run(query='',form=null,token=null){
   const path=token?'/updates.php':'/index.php';
   const options={relativeUri:path+query,scriptPath:'/www/public'+path,method:form===null?'GET':'POST',headers:{host:'localhost',cookie},server:{DOCUMENT_ROOT:'/www/public'}};
   if(token) options.headers['x-dosemark-view']=token;
   if(form!==null){
    options.headers['content-type']='application/x-www-form-urlencoded';
    options.body=enc.encode(form);
   }
   const r=await php.run(options);
   const cookies=r.headers['set-cookie']||[];
   if(cookies.length)cookie=cookies.at(-1).split(';')[0];
   return {text:r.text,status:r.httpStatusCode,location:r.headers.location?.[0],errors:r.errors};
  }
 };
}
