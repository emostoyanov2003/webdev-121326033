import {request, show} from './course-api.js';
import {createHandler, readTool} from './mcp-protocol.js';

const money = new Intl.NumberFormat('bg-BG', {style: 'currency', currency: 'EUR'});
const month = new Intl.DateTimeFormat('bg-BG', {month: 'long', year: 'numeric', timeZone: 'UTC'});
const date = new Intl.DateTimeFormat('bg-BG', {dateStyle: 'medium', timeZone: 'UTC'});
const reports = {
    monthly_fees: {
        title: 'Месечни такси',
        describe(fee) {
            const period = month.format(new Date(fee.period + '-01T00:00:00Z'));
            return period + ' · Начислено ' + money.format(fee.amount_cents / 100)
                + ' · Платено ' + money.format(fee.paid_cents / 100)
                + ' · Остатък ' + money.format(fee.due_cents / 100);
        },
    },
    child_visits: {
        title: 'Посещения',
        describe(visit) {
            return date.format(new Date(visit.date + 'T00:00:00Z'))
                + ' · ' + (visit.type === 'double' ? 'Двойно посещение' : 'Стандартно посещение');
        },
    },
};

export function initMcpDemo(panel) {
    const start = panel.querySelector('[data-mcp-start]');
    const stop = panel.querySelector('[data-mcp-stop]');
    const status = panel.querySelector('[data-mcp-status]');
    const queries = panel.querySelector('[data-mcp-queries]');
    const children = panel.querySelector('[data-mcp-child]');
    const result = panel.querySelector('[data-mcp-result]');
    const resultTitle = panel.querySelector('[data-mcp-result-title]');
    const items = panel.querySelector('[data-mcp-items]');
    const empty = panel.querySelector('[data-mcp-empty]');
    const inspect = panel.querySelector('[data-mcp-inspect]');
    const trace = panel.querySelector('[data-mcp-trace]');
    const {sessionUrl, academicYear} = panel.dataset;
    const apiBase = new URL(panel.dataset.apiBase, document.baseURI);

    if (apiBase.origin !== document.location.origin) {
        show(status, 'error', 'Адресът на REST API трябва да съвпада с адреса на приложението.');
        return;
    }

    let handle = null;
    let busy = false;
    let requestId = 0;
    let httpStatus;

    function updateControls() {
        const connected = handle !== null;
        start.hidden = connected && (busy || status.dataset.state !== 'error');
        start.disabled = busy;
        stop.hidden = !connected;
        stop.disabled = busy;
        queries.hidden = !connected || children.options.length === 0;
        queries.disabled = busy;
        panel.setAttribute('aria-busy', String(busy));
    }

    function clearSession() {
        handle = null;
        children.replaceChildren();
        items.replaceChildren();
        result.hidden = true;
    }

    async function perform(message, action) {
        if (busy) return;
        busy = true;
        httpStatus = undefined;
        updateControls();
        show(status, 'loading', message);
        try {
            await action();
        } catch (error) {
            if (httpStatus === 401) clearSession();
            show(status, 'error', error.message || 'Действието не е изпълнено. Опитайте отново.');
        } finally {
            busy = false;
            updateControls();
            status.focus();
        }
    }

    async function send(method, params) {
        const message = {jsonrpc: '2.0', id: ++requestId, method, params};
        const response = await handle(message);
        inspect.hidden = false;
        trace.textContent = JSON.stringify({request: message, response}, null, 2);
        if (response.error) throw new Error(response.error.message);
        return response.result;
    }

    function toolParams(name, args) {
        return {name, arguments: {academic_year: academicYear, ...args}};
    }

    async function read(name, args = {}) {
        const reply = await send('tools/call', toolParams(name, args));
        const text = reply.content[0].text;
        if (reply.isError) throw new Error(text);
        return JSON.parse(text).data;
    }

    start.addEventListener('click', () => perform('Свързване с MCP…', async () => {
        children.replaceChildren();
        result.hidden = true;
        const {token} = await request(sessionUrl, 'POST');
        if (!/^[a-f0-9]{64}$/.test(token)) throw new Error('Сървърът не върна валидна MCP сесия.');
        handle = createHandler((name, args) => readTool(name, args, {
            apiBase: apiBase.href,
            token,
            fetchFn: async (url, options) => {
                const response = await fetch(url, options);
                httpStatus = response.status;
                return response;
            },
        }));

        await send('initialize', {
            protocolVersion: '2025-11-25',
            capabilities: {},
            clientInfo: {name: 'english-fees-demo', version: '1.0.0'},
        });
        await handle({jsonrpc: '2.0', method: 'notifications/initialized'});
        const {tools} = await send('tools/list');
        const records = await read('my_children');
        children.replaceChildren(...records.map(child => {
            const option = document.createElement('option');
            option.value = child.id;
            option.textContent = child.name;
            return option;
        }));
        show(status, records.length ? 'success' : 'empty',
            'Активна сесия за четене · 120 минути · Инструменти: ' + tools.length
            + (records.length ? ' · Достъпни деца: ' + records.length : ' · Няма достъпни деца за тази учебна година.'));
    }));

    stop.addEventListener('click', () => perform('Прекратяване на MCP сесията…', async () => {
        await request(sessionUrl, 'DELETE');
        try {
            await send('tools/call', toolParams('my_children'));
        } finally {
            clearSession();
        }
        if (httpStatus !== 401) throw new Error('Сесията е прекратена. Проверката на отнетия токен не върна HTTP 401.');
        show(status, 'success', 'Сесията е прекратена. Приложението отказа достъп с отнетия токен (HTTP 401).');
    }));

    children.addEventListener('change', () => { result.hidden = true; });
    for (const button of panel.querySelectorAll('[data-mcp-query]')) {
        button.addEventListener('click', () => perform('Зареждане на справката…', async () => {
            const name = button.dataset.mcpQuery;
            const report = reports[name];
            result.hidden = true;
            const records = await read(name, {child_id: Number(children.value)});
            resultTitle.textContent = report.title + ' · ' + children.selectedOptions[0].textContent;
            items.replaceChildren(...records.map(record => {
                const item = document.createElement('li');
                item.textContent = report.describe(record);
                return item;
            }));
            empty.hidden = records.length > 0;
            result.hidden = false;
            show(status, records.length ? 'success' : 'empty', 'Записи в справката: ' + records.length + '.');
        }));
    }
    updateControls();
}
