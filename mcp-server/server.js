/**
 * Course exercise 1, adapted to the English fees application.
 * A small dependency-free JSON-RPC / MCP 2025-11-25 server over stdio.
 * The external tools use the REST API with a normal user's read-only token.
 * Authenticated site reads use a private subprocess started by Laravel.
 */
import {createInterface} from 'node:readline';
import {readFileSync} from 'node:fs';
import {pathToFileURL} from 'node:url';
import {createLaravelReadHandler} from './laravel-read.js';

import {createHandler as createProtocolHandler, error, readTool} from '../resources/js/mcp-protocol.js';

export {tools} from '../resources/js/mcp-protocol.js';

export function createApiClient({baseUrl=process.env.MCP_BASE_URL,token=process.env.MCP_SESSION_TOKEN,fetchFn=fetch}={}) {
    return async function invoke(name,args) {
        // The two static exercise tools remain available for the course's isolated
        // exercise-1 protocol check. No application records are read in this mode.
        if(!baseUrl && ['find_lecture','list_lectures'].includes(name)){
            const items=JSON.parse(readFileSync(new URL('../resources/data/course_lectures.json',import.meta.url),'utf8'));
            if(name==='list_lectures')return {data:items};
            const item=items.find(x=>x.number===args.number);
            if(!item)throw new Error('Няма такава лекция.');
            return {data:item};
        }
        if(!baseUrl||!token)throw new Error('Настройте MCP_BASE_URL и MCP_SESSION_TOKEN за вход с временна потребителска сесия.');
        const base=new URL(baseUrl);
        if((base.protocol!=='https:'&&!(base.protocol==='http:'&&['localhost','127.0.0.1','[::1]'].includes(base.hostname)))||base.username||base.password||base.search||base.hash)
            throw new Error('Използвайте HTTPS адрес или локалния учебен сървър.');
        return readTool(name,args,{apiBase:base.href.replace(/\/$/,'')+'/api/v1',token,fetchFn});
    };
}

export function createHandler(invoke=createApiClient()) {
    return createProtocolHandler(invoke);
}

export async function run(input=process.stdin,output=process.stdout,handler) {
    const lines=createInterface({input,crlfDelay:Infinity})[Symbol.asyncIterator]();
    const handle=handler??createHandler();
    // Await each request so responses are ordered. stdout is reserved for protocol only.
    for await(const line of lines){
        if(!line.trim())continue;
        let message;
        try{message=JSON.parse(line);}catch{output.write(JSON.stringify(error(null,-32700,'Parse error'))+'\n');continue;}
        try{const response=await handle(message,lines,output);if(response)output.write(JSON.stringify(response)+'\n');}
        catch{if(Object.hasOwn(message??{},'id'))output.write(JSON.stringify(error(message.id,-32603,'Internal error'))+'\n');}
    }
}

function runForLaravel() {
    let handle;
    return run(process.stdin, process.stdout, (message, lines, output) => {
        handle ??= createLaravelReadHandler(lines, output);
        return handle(message);
    });
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
    const server = process.argv[2] === '--laravel-read' ? runForLaravel() : run();
    server.catch(() => { console.error('MCP server stopped.'); process.exitCode = 1; });
}
