import {createHandler} from '../resources/js/mcp-protocol.js';

const tools = [{
    name: 'read_application_data',
    description: 'Зарежда данните за текущата удостоверена Laravel заявка.',
    inputSchema: {type: 'object', properties: {}, required: [], additionalProperties: false},
}];

export function createLaravelReadHandler(messages, output) {
    return createHandler(async () => {
        const id = 'laravel-read';
        output.write(JSON.stringify({jsonrpc: '2.0', id, method: 'laravel/read'}) + '\n');

        const {done, value} = await messages.next();
        const reply = done ? null : JSON.parse(value);
        if (reply?.jsonrpc !== '2.0' || reply.id !== id || typeof reply.result?.body !== 'string') {
            throw new Error('Laravel не върна данни за заявката.');
        }

        return reply.result;
    }, tools);
}
