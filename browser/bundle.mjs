import {build} from 'esbuild';
const out=await build({
    bundle:true, entryPoints:['worker.js'], platform:'browser', format:'iife', target:['es2022'],
    define:{'import.meta.url':'"https://dosemark.invalid/runtime/"'},
    outfile:'engine.js', minify:true, legalComments:'eof',metafile:true,
    external:['node:*','fs','path','ws','events','child_process','net','stream','crypto','url','buffer','util','os','http','https','tls','zlib','worker_threads','fs/promises']
});
console.log(Object.keys(out.metafile.inputs));
