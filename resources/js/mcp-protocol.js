// JSON-RPC handlers and the REST transport are shared by the stdio server and the browser demo.
const integer = {type: 'integer', minimum: 1};
const academicYear = {type: 'string', pattern: '^\\d{4}-\\d{4}$', description: 'Учебна година, например 2026-2027.'};
const schema = (properties = {}, required = []) => ({type: 'object', properties, required, additionalProperties: false});
const definitions = [
    ['find_lecture','Намира учебната лекция от упражнение 1 по нейния номер и връща заглавие и теми.',schema({number:integer},['number'])],
    ['list_lectures','Показва списъка с лекции и темите за подготовка за университетската защита.',schema()],
    ['my_children','Изброява само децата, които текущият родител или преподавател има право да вижда.',schema({academic_year:academicYear})],
    ['child_visits','Връща отчетените стандартни и двойни посещения за достъпно дете и учебна година.',schema({child_id:integer,academic_year:academicYear},['child_id'])],
    ['monthly_fees','Показва записаните месечни начисления, цени, отстъпки и остатък за достъпно дете.',schema({child_id:integer,academic_year:academicYear},['child_id'])],
    ['my_payments','Показва потвърдените плащания и разпределението им по месечни начисления за видимите деца.',schema({academic_year:academicYear})],
    ['my_applications','Показва заявленията за записване на собствени деца и текущия им статус; само за родител.',schema({academic_year:academicYear})],
    ['explain_monthly_fee','Иска проверено AI или стандартно обяснение за собствена месечна такса, без промяна на данни.',schema({fee_id:integer,academic_year:academicYear},['fee_id'])],
];
export const tools=definitions.map(([name,description,inputSchema])=>({name,description,inputSchema,annotations:{readOnlyHint:true,destructiveHint:false}}));
const routes={
    find_lecture:a=>'/lectures/'+a.number,
    list_lectures:()=>'/lectures',
    my_children:()=>'/children',
    child_visits:a=>'/children/'+a.child_id+'/visits',
    monthly_fees:a=>'/children/'+a.child_id+'/fees',
    my_payments:()=>'/payments',
    my_applications:()=>'/applications',
    explain_monthly_fee:a=>'/fees/'+a.fee_id+'/explanation',
};
const rpc=(id,result)=>({jsonrpc:'2.0',id,result});
export const error=(id,code,message)=>({jsonrpc:'2.0',id,error:{code,message}});
const toolResult=(data,isError=false)=>({content:[{type:'text',text:typeof data==='string'?data:JSON.stringify(data,null,2)}],isError});

function validateArgs(tool,args) {
    if(!args||typeof args!=='object'||Array.isArray(args))return false;
    const s=tool.inputSchema;
    if(s.required.some(k=>!(k in args))||Object.keys(args).some(k=>!Object.hasOwn(s.properties,k)))return false;
    return Object.keys(args).every(k=> {
        const spec=s.properties[k],v=args[k];
        if(spec.type==='integer')return Number.isSafeInteger(v)&&v>=1;
        return typeof v==='string'&&new RegExp(spec.pattern).test(v)&&Number(v.slice(5))===Number(v.slice(0,4))+1;
    });
}

export async function readTool(name, args, {apiBase, token, fetchFn = fetch}) {
    const url = new URL(apiBase.replace(/\/$/, '') + routes[name](args));
    if (args.academic_year) url.searchParams.set('academic_year', args.academic_year);

    const response = await fetchFn(url, {
        credentials: 'omit',
        cache: 'no-store',
        headers: {Authorization: 'Bearer ' + token, Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
        redirect: 'error',
        signal: AbortSignal.timeout(20000),
    });
    const body = await response.json();
    if (!response.ok) {
        throw new Error(typeof body.message === 'string' ? body.message : 'Заявката до приложението е неуспешна.');
    }
    return body;
}

export function createHandler(invoke, availableTools = tools) {
    return async function handle(message) {
        if(!message||typeof message!=='object'||Array.isArray(message)||message.jsonrpc!=='2.0'||typeof message.method!=='string')
            return error(message?.id??null,-32600,'Invalid request');
        // Notifications never receive a reply.
        if(!Object.hasOwn(message,'id'))return null;
        const id=message.id;
        switch(message.method){
            case 'initialize':
                return rpc(id,{protocolVersion:['2024-11-05','2025-03-26','2025-06-18','2025-11-25'].includes(message.params?.protocolVersion)?message.params.protocolVersion:'2025-11-25',
                    capabilities:{tools:{}},serverInfo:{name:'english-fees-course',version:'1.0.0'}});
            case 'ping':return rpc(id,{});
            case 'tools/list':return rpc(id,{tools:availableTools});
            case 'tools/call': {
                const tool=availableTools.find(t=>t.name===message.params?.name);
                if(!tool)return error(id,-32602,'Unknown tool');
                const args=message.params?.arguments??{};
                if(!validateArgs(tool,args))return rpc(id,toolResult('Невалидни аргументи: проверете схемата на инструмента.',true));
                try{return rpc(id,toolResult(await invoke(tool.name,args)));}
                catch(e){return rpc(id,toolResult(e instanceof Error?e.message:'Услугата не е достъпна.',true));}
            }
            default:return error(id,-32601,'Method not found');
        }
    };
}

