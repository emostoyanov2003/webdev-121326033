const token = () => document.querySelector('meta[name="csrf-token"]')?.content;

export function show(node, kind, message) {
    node.hidden = false;
    node.dataset.state = kind;
    node.className = 'course-message api-state ' + kind + '-message';
    node.textContent = message;
}

export async function request(url, method = 'GET', payload) {
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token() || ''},
        body: payload === undefined ? undefined : JSON.stringify(payload),
        signal: AbortSignal.timeout(16000),
    });
    let data;
    try { data = await response.json(); } catch { throw new Error('Сървърът не върна разбираем отговор.'); }
    if (!response.ok) {
        const messages = Object.values(data.errors || {}).flat().filter(v => typeof v === 'string');
        throw new Error(messages[0] || data.message || 'Действието не е изпълнено. Опитайте отново.');
    }
    return data;
}

export function initApiUI() {
    document.querySelectorAll('form[data-api-url]').forEach(form => {
        const message = form.querySelector('[data-api-status]') || document.createElement('div');
        if (!message.isConnected) {
            message.dataset.apiStatus = '';message.hidden = true;message.setAttribute('role', 'status');
            message.setAttribute('aria-live', 'polite');form.append(message);
        }
        form.addEventListener('submit', async event => {
            if (event.defaultPrevented) return;
            event.preventDefault();
            const button = form.querySelector('button[type=submit]');
            const data = Object.fromEntries([...new FormData(form)].filter(([k]) => !k.startsWith('_')));
            if (button) button.disabled = true;
            show(message, 'loading', 'Изпращане на заявката…');
            try {
                const result = await request(form.dataset.apiUrl, form.dataset.apiMethod || 'POST', data);
                show(message, 'success', result.message || 'Промяната е запазена.');
                if (form.dataset.removeRow) {
                    form.closest('.row')?.remove();
                } else if (form.dataset.reset) form.reset();
                else if(form.dataset.apiSuccess) window.setTimeout(() => {window.location.assign(form.dataset.apiSuccess);}, 550);
            } catch (error) {
                show(message, 'error', error.name === 'TimeoutError' ? 'Времето за отговор изтече. Проверете връзката.' : (error.message || 'Възникна грешка.'));
                message.tabIndex = -1;message.focus();
            } finally { if (button) button.disabled = false; }
        });
    });
    document.querySelectorAll('[data-summary-url]').forEach(panel => {
        const status = panel.querySelector('[data-summary-status]');
        const update = async () => {
            show(status, 'loading', 'Зареждане на информацията…');
            panel.setAttribute('aria-busy', 'true');
            try {
                const {data} = await request(panel.dataset.summaryUrl);
                const active = data.filter(c => c.status === 0).length;
                const balance = data.reduce((sum, c) => sum + Number(c.money_to_pay), 0);
                show(status, data.length ? 'success' : 'empty', data.length ? 'Записани деца: ' + active + ' · Общо задължение: ' + balance.toFixed(2).replace('.', ',') + ' €' : 'Все още няма записани деца за тази учебна година.');
            } catch (error) { show(status, 'error', 'Информацията не може да се зареди. Опитайте отново.'); }
            finally { panel.setAttribute('aria-busy', 'false'); }
        };
        panel.querySelector('button')?.addEventListener('click', update);
        update();
    });
    document.querySelectorAll('[data-ai-url]').forEach(button => {
        const box = button.closest('.explanation-box');
        const result = box.querySelector('[data-explanation-result]');
        const label = box.querySelector('[data-explanation-label]');
        const text = box.querySelector('[data-explanation-text]');
        // The server supplies the safe fallback without displaying it.
        const standard = text.dataset.fallback ?? text.textContent;
        const original = button.innerHTML;
        button.addEventListener('click', async () => {
            if (button.disabled) return;
            button.disabled = true;
            box.setAttribute('aria-busy', 'true');
            if (result) result.hidden = false;
            button.setAttribute('aria-expanded', 'true');
            // During a new request, an old explanation must not look like a new result.
            text.hidden = true;
            text.textContent = '';
            label.textContent = 'AI обработва данните…';
            label.dataset.state = 'loading';
            button.textContent = 'Подготвяне на обяснение…';
            try {
                const data = await request(button.dataset.aiUrl);
                if (typeof data.explanation !== 'string' || !data.explanation.trim() || !['ai', 'template'].includes(data.source))
                    throw new Error('Невалидно обяснение.');
                text.textContent = data.explanation;
                label.textContent = data.source === 'ai' ? 'AI обяснение · проверено' : 'Стандартно обяснение · резервен режим';
                label.dataset.state = data.source === 'ai' ? 'success' : 'fallback';
            } catch {
                text.textContent = standard;
                label.textContent = 'Стандартно обяснение · връзката е недостъпна';
                label.dataset.state = 'error';
            } finally {
                text.hidden = false;
                box.setAttribute('aria-busy', 'false');
                button.disabled = false;
                button.innerHTML = original;
            }
        });
    });
}

export function initAccessibleUI(){
    const toggle=document.getElementById('nav-menu-button'),nav=document.getElementById('main-navigation');
    toggle?.addEventListener('click',()=>{
        const expanded=toggle.getAttribute('aria-expanded')==='true';
        toggle.setAttribute('aria-expanded',String(!expanded));nav?.classList.toggle('is-open',!expanded);
    });
    nav?.addEventListener('keydown',e=>{
        if(e.key==='Escape' && toggle?.getAttribute('aria-expanded')==='true'){
            toggle.setAttribute('aria-expanded','false');nav.classList.remove('is-open');toggle.focus();
        }
    });
    // Accessible names for retained legacy form controls and search inputs.
    const titles={q:'Търсене по име',date:'Дата',kindergarten:'Детска градина',group:'Група',paid:'Статус на плащане',month:'Месец',visit_type:'Вид посещение',name:'Име',surname:'Презиме',last_name:'Фамилия',email:'Имейл',phone:'Телефон',password:'Парола',password_confirmation:'Потвърди паролата',reason:'Причина',rejection_reason:'Причина за отказ'};
    let count=0;
    document.querySelectorAll('input:not([type=hidden]),select,textarea').forEach(control=>{
        if(control.labels?.length||control.getAttribute('aria-label')||control.getAttribute('aria-labelledby'))return;
        const previous=control.previousElementSibling;
        if(previous?.tagName==='LABEL'){
            if(!control.id)control.id='control-'+(++count);
            previous.htmlFor=control.id;return;
        }
        const name=control.name||'';
        control.setAttribute('aria-label',titles[name]||control.placeholder||control.options?.[0]?.textContent||name.replaceAll('_',' ')||'Поле');
    });
}

if(typeof document!=='undefined') document.addEventListener('DOMContentLoaded',()=>{initApiUI();initAccessibleUI();});
