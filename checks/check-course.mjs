import {readFileSync,readdirSync,existsSync} from 'node:fs';
import {resolve} from 'node:path';
const source=readFileSync('SPEC.md','utf8');
const criteria=[...source.matchAll(/^\s*-\s*\[AC-(\d+)\]/gm)].map(m=>m[1]);
const files=[];
function walk(dir){for(const entry of readdirSync(dir,{withFileTypes:true})){const path=resolve(dir,entry.name);if(entry.isDirectory())walk(path);else if(/\.(php|js|py)$/.test(path))files.push(path);}}
walk('tests');walk('mcp-server');
const tests=files.map(f=>readFileSync(f,'utf8')).join('\n');
const failures=[];
if(criteria.length<8||new Set(criteria).size!==criteria.length)failures.push('Acceptance criteria must have unique IDs.');
for(const id of criteria)if(!new RegExp('\\bAC-'+id+'\\b').test(tests))failures.push('No test title for AC-'+id);
for(const name of ['AGENTS.md','Dockerfile','course.json','.github/workflows/ci.yml','.env.example'])if(!existsSync(name))failures.push('Missing '+name);
const info=JSON.parse(readFileSync('course.json','utf8'));
if(!info.mcp||!info.test||!info.coverage)failures.push('Missing course.json commands.');
for(const err of failures)console.error('FAIL '+err);
if(failures.length)process.exit(1);
console.log('OK: '+criteria.length+' unique acceptance criteria have named tests; required local assets exist.');
if(!info.liveUrl)console.log('PENDING: liveUrl must be filled with the actual public HTTPS deployment URL after authorization.');
