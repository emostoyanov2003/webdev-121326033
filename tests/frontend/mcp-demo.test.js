import {test} from 'node:test';
import assert from 'node:assert/strict';
import {JSDOM} from 'jsdom';
import {initMcpDemo} from '../../resources/js/mcp-demo.js';

const response = (body, status = 200) => ({ok: status < 400, status, json: async () => body});
const finish = () => new Promise(resolve => setImmediate(resolve));

test('[AC-14] [AC-15] MCP demo uses a temporary bearer only after start and proves revocation', async () => {
    const dom = new JSDOM(`<meta name="csrf-token" content="fixture-csrf">
        <section data-mcp-demo data-session-url="/course/public/english/mcp/demo-session"
                 data-api-base="http://localhost/course/public/api/v1" data-academic-year="2026-2027">
            <button data-mcp-start>Start</button><button data-mcp-stop>Stop</button>
            <div data-mcp-status tabindex="-1"></div>
            <fieldset data-mcp-queries><select data-mcp-child></select>
                <button data-mcp-query="monthly_fees">Fees</button>
                <button data-mcp-query="child_visits">Visits</button>
            </fieldset>
            <section data-mcp-result><h2 data-mcp-result-title></h2>
                <ul data-mcp-items></ul><p data-mcp-empty>Empty</p>
            </section>
            <details data-mcp-inspect><pre data-mcp-trace></pre></details>
        </section>`, {url: 'http://localhost/course/public/english/mcp'});
    globalThis.document = dom.window.document;
    const token = 'a'.repeat(64);
    const calls = [];
    let active = false;
    let childrenUnavailable = true;
    let visits = [{date: '2026-10-12', type: 'double'}];
    globalThis.fetch = async (target, options) => {
        const url = new URL(target, document.baseURI);
        calls.push(url.pathname);
        if (url.pathname.endsWith('/demo-session')) {
            assert.equal(options.headers['X-CSRF-TOKEN'], 'fixture-csrf');
            assert.equal(options.credentials, 'same-origin');
            active = options.method === 'POST';
            return active ? response({token}, 201) : response({status: 'revoked'});
        }

        assert.ok(url.pathname.startsWith('/course/public/api/v1/'));
        assert.equal(url.searchParams.get('academic_year'), '2026-2027');
        assert.equal(options.headers.Authorization, 'Bearer ' + token);
        assert.equal(options.credentials, 'omit');
        if (!active) return response({message: 'Сесията е невалидна.'}, 401);
        if (url.pathname.endsWith('/fees')) {
            return response({data: [{period: '2026-10', amount_cents: 5000, paid_cents: 500, due_cents: 4500}]});
        }
        if (url.pathname.endsWith('/visits')) return response({data: visits});
        if (childrenUnavailable) {
            childrenUnavailable = false;
            return response({message: 'Справката временно е недостъпна.'}, 503);
        }
        return response({data: [{id: 7, name: 'Дете <пример>'}]});
    };

    const panel = document.querySelector('[data-mcp-demo]');
    const find = name => panel.querySelector(name);
    const status = find('[data-mcp-status]');
    initMcpDemo(panel);
    assert.deepEqual(calls, []);
    assert.equal(find('[data-mcp-queries]').hidden, true);

    find('[data-mcp-start]').click();
    assert.equal(status.dataset.state, 'loading');
    await finish();
    assert.equal(status.dataset.state, 'error');
    assert.equal(find('[data-mcp-start]').hidden, false);
    find('[data-mcp-start]').click();
    await finish();
    assert.match(status.textContent, /Инструменти: 8/);
    assert.equal(find('[data-mcp-child]').value, '7');
    assert.equal(find('[data-mcp-child] option').textContent, 'Дете <пример>');
    assert.equal(dom.serialize().includes(token), false);

    find('[data-mcp-query="monthly_fees"]').click();
    await finish();
    assert.match(find('[data-mcp-items]').textContent, /45,00/);
    assert.match(find('[data-mcp-trace]').textContent, /monthly_fees/);
    find('[data-mcp-child]').dispatchEvent(new dom.window.Event('change'));
    assert.equal(find('[data-mcp-result]').hidden, true);

    find('[data-mcp-query="child_visits"]').click();
    await finish();
    assert.match(find('[data-mcp-items]').textContent, /Двойно посещение/);
    visits = [];
    find('[data-mcp-query="child_visits"]').click();
    await finish();
    assert.equal(find('[data-mcp-empty]').hidden, false);

    find('[data-mcp-stop]').click();
    await finish();
    assert.equal(status.dataset.state, 'success');
    assert.match(status.textContent, /HTTP 401/);
    assert.equal(find('[data-mcp-start]').hidden, false);
    assert.equal(find('[data-mcp-queries]').hidden, true);
    assert.match(find('[data-mcp-trace]').textContent, /"isError": true/);
    assert.equal(dom.serialize().includes(token), false);
    dom.window.close();
});
