import {test} from 'node:test';
import assert from 'node:assert/strict';
import {Readable,Writable} from 'node:stream';
import {createApiClient,createHandler,run,tools} from './server.js';
import {createLaravelReadHandler} from './laravel-read.js';

const msg=(id,method,params={})=>({jsonrpc:'2.0',id,method,params});
test('[AC-15] initialize, notification, ping and discovery',async()=>{
    const h=createHandler(async()=>({}));
    const init=await h(msg(1,'initialize',{protocolVersion:'2025-11-25'}));
    assert.equal(init.id,1);assert.equal(init.result.protocolVersion,'2025-11-25');
    assert.deepEqual(init.result.capabilities,{tools:{}});
    assert.equal(await h({jsonrpc:'2.0',method:'notifications/initialized'}),null);
    assert.deepEqual((await h(msg(2,'ping'))).result,{});
    const listed=(await h(msg(3,'tools/list'))).result.tools;
    assert.equal(listed.length,8);assert.ok(listed.every(t=>t.description.length>=20));
    assert.equal((await h(msg(5,'tools/call',{name:'read_application_data'}))).error.code,-32602);
    assert.equal((await h(msg(4,'initialize'))).result.protocolVersion,'2025-11-25');
});

test('[AC-15] the private MCP tool requests the current Laravel read and returns its payload', async () => {
    const body = Buffer.from('Данни').toString('base64');
    const source = Readable.from([
        JSON.stringify({jsonrpc:'2.0', id:'laravel-read', result:{body}}),
        JSON.stringify({jsonrpc:'2.0', id:'unexpected'}),
    ])[Symbol.asyncIterator]();
    const requests = [];
    const handle = createLaravelReadHandler(source, {write: line => requests.push(JSON.parse(line))});
    const listed = (await handle(msg(1, 'tools/list'))).result.tools;
    assert.deepEqual(listed.map(tool => tool.name), ['read_application_data']);
    const tool = {name:'read_application_data', arguments:{}};
    const result = await handle(msg(2, 'tools/call', tool));
    assert.deepEqual(requests[0], {jsonrpc:'2.0', id:'laravel-read', method:'laravel/read'});
    assert.deepEqual(JSON.parse(result.result.content[0].text), {body});
    assert.equal((await handle(msg(3, 'tools/call', tool))).result.isError, true);
});
test('[AC-15] domain tool uses the same REST endpoint and the supplied user token',async()=>{
    const calls=[];
    const client=createApiClient({baseUrl:'http://127.0.0.1:8000',token:'fake-session-token',fetchFn:async(url,options)=>{
        calls.push({url:String(url),options});return {ok:true,json:async()=>({data:[{id:7,amount_cents:4500}]})};
    }});
    const h=createHandler(client);
    const result=await h(msg(1,'tools/call',{name:'monthly_fees',arguments:{child_id:7,academic_year:'2026-2027'}}));
    assert.equal(result.result.isError,false);
    assert.equal(JSON.parse(result.result.content[0].text).data[0].amount_cents,4500);
    assert.equal(calls[0].url,'http://127.0.0.1:8000/api/v1/children/7/fees?academic_year=2026-2027');
    assert.equal(calls[0].options.headers.Authorization,'Bearer fake-session-token');
    for(const [tool,args] of [['find_lecture',{number:5}],['list_lectures',{}],['my_children',{}],['child_visits',{child_id:7}],['my_payments',{}],['my_applications',{}],['explain_monthly_fee',{fee_id:5}]]){
        assert.equal((await h(msg(2,'tools/call',{name:tool,arguments:args}))).result.isError,false);
    }
    assert.equal(calls.length,8);
});
test('[AC-15] normal errors do not terminate the protocol',async()=>{
    const h=createHandler(async()=>{throw new Error('Нямате достъп.');});
    for(const args of [{child_id:0},{child_id:'7'},{child_id:1,academic_year:'2026-2028'},{child_id:1,extra:true},[]]){
        assert.equal((await h(msg(1,'tools/call',{name:'monthly_fees',arguments:args}))).result.isError,true);
    }
    assert.equal((await h(msg(2,'tools/call',{name:'bad'}))).error.code,-32602);
    assert.equal((await h(msg(3,'bad'))).error.code,-32601);
    assert.equal((await h(msg(4,'tools/call',{name:'my_children'}))).result.isError,true);
    assert.equal((await h({method:'ping'})).error.code,-32600);
    let out='';
    await run(Readable.from(['not json\n','{"jsonrpc":"2.0","method":"notifications/initialized"}\n','{"jsonrpc":"2.0","id":9,"method":"ping"}\n']),new Writable({write(chunk,_,cb){out+=chunk;cb();}}),h);
    const lines=out.trim().split('\n').map(JSON.parse);assert.equal(lines.length,2);assert.equal(lines[0].error.code,-32700);assert.equal(lines[1].id,9);
});
test('[AC-15] exercise tools and absent/expired user session',async()=>{
    const local=createApiClient({baseUrl:'',token:''});
    assert.equal((await local('find_lecture',{number:5})).data.title,'What the agent built, part 1');
    assert.ok((await local('list_lectures',{})).data.length>5);
    await assert.rejects(()=>local('find_lecture',{number:99}));
    await assert.rejects(()=>local('my_children',{}));
    const bad=createApiClient({baseUrl:'http://example.com',token:'x'});await assert.rejects(()=>bad('my_children',{}));
    const denied=createApiClient({baseUrl:'https://example.test',token:'fake',fetchFn:async()=>({ok:false,json:async()=>({message:'Сесийният токен е изтекъл.'})})});
    await assert.rejects(()=>denied('my_children',{}),/изтекъл/);
});
