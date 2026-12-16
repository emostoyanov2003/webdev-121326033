import {test} from 'node:test';
import assert from 'node:assert/strict';
import {JSDOM} from 'jsdom';
import {initApiUI,initAccessibleUI,request} from '../../resources/js/course-api.js';

const sleep=()=>new Promise(resolve=>setTimeout(resolve,15));
function canvas(html) {
    const dom=new JSDOM('<!doctype html><html><head><meta name="csrf-token" content="fixture-csrf"></head><body>'+html+'</body></html>',{url:'http://localhost/'});
    globalThis.window=dom.window;globalThis.document=dom.window.document;globalThis.FormData=dom.window.FormData;
    return dom;
}
const response=(body,ok=true)=>({ok,json:async()=>body});

test('[AC-21] four summary states and a retry use the REST API',async()=>{
    const dom=canvas('<section data-summary-url="/api/v1/children"><div data-summary-status></div><button>Обнови</button></section>');
    let complete;
    globalThis.fetch=()=>new Promise(resolve=>{complete=resolve;});
    initApiUI();
    const status=document.querySelector('[data-summary-status]'),button=document.querySelector('button');
    assert.equal(status.dataset.state,'loading');
    complete(response({data:[{status:0,money_to_pay:'45.00'}]}));await sleep();
    assert.equal(status.dataset.state,'success');assert.match(status.textContent,/45,00/);
    button.click();complete(response({data:[]}));await sleep();assert.equal(status.dataset.state,'empty');
    globalThis.fetch=async()=>response({message:'Временно недостъпно.'},false);
    button.click();await sleep();assert.equal(status.dataset.state,'error');assert.equal(document.querySelector('section').getAttribute('aria-busy'),'false');
    dom.window.close();
});

test('[AC-21] REST form progress, success, validation and readable error',async()=>{
    const dom=canvas('<form data-api-url="/api/v1/applications" data-api-method="POST" data-reset><input name="name" value="Demo"><button type="submit">Изпрати</button></form>');
    let complete;let options;
    globalThis.fetch=(_url,opts)=>{options=opts;return new Promise(resolve=>{complete=resolve;});};
    initApiUI();
    const form=document.querySelector('form'),button=form.querySelector('button');
    form.dispatchEvent(new dom.window.Event('submit',{cancelable:true}));
    const status=form.querySelector('[data-api-status]');
    assert.equal(status.dataset.state,'loading');assert.equal(button.disabled,true);
    assert.equal(JSON.parse(options.body).name,'Demo');assert.equal(options.headers['X-CSRF-TOKEN'],'fixture-csrf');assert.equal(options.headers['X-Requested-With'],'XMLHttpRequest');
    complete(response({message:'Заявката е изпратена.'}));await sleep();
    assert.equal(status.dataset.state,'success');assert.equal(button.disabled,false);
    form.dispatchEvent(new dom.window.Event('submit',{cancelable:true}));complete(response({errors:{name:['Вече има запис.']}},false));await sleep();
    assert.equal(status.dataset.state,'error');assert.equal(status.textContent,'Вече има запис.');assert.equal(document.activeElement,status);
    globalThis.fetch=async()=>({ok:false,json:async()=>{throw new Error();}});
    await assert.rejects(()=>request('/api/x'),/разбираем отговор/);
    dom.window.close();
});

test('[AC-21] keyboard-accessible menu and form control names',()=>{
    const dom=canvas('<button id="nav-menu-button" aria-expanded="false">Меню</button><nav id="main-navigation"><a href="#">Начало</a></nav><label>Име</label><input name="name"><input name="q"><select name="unknown"><option>Група</option></select>');
    initAccessibleUI();
    const button=document.querySelector('#nav-menu-button'),nav=document.querySelector('nav');
    button.click();assert.equal(button.getAttribute('aria-expanded'),'true');assert.ok(nav.classList.contains('is-open'));
    nav.dispatchEvent(new dom.window.KeyboardEvent('keydown',{key:'Escape',bubbles:true}));
    assert.equal(button.getAttribute('aria-expanded'),'false');assert.equal(document.activeElement,button);
    assert.equal(document.querySelector('input[name=name]').labels.length,1);
    assert.equal(document.querySelector('input[name=q]').getAttribute('aria-label'),'Търсене по име');
    assert.equal(document.querySelector('select').getAttribute('aria-label'),'Група');
    dom.window.close();
});

test('[AC-7] AI starts only on click; progress, verified explanation, safe fallback and network error',async()=>{
    const box=(id,standard)=>'<div class="explanation-box"><button data-ai-url="/api/v1/fees/'+id+'/explanation" aria-controls="fee-explanation-'+id+'" aria-expanded="false"><i></i>Обясни</button><div id="fee-explanation-'+id+'" data-explanation-result hidden><strong data-explanation-label data-state="idle"></strong><p data-explanation-text data-fallback="'+standard+'" hidden></p></div></div>';
    const dom=canvas(box(1,'Проверен стандартен текст.')+box(2,'Текст за друга такса.'));
    const panels=document.querySelectorAll('.explanation-box');
    const button=panels[0].querySelector('button'),label=panels[0].querySelector('[data-explanation-label]'),text=panels[0].querySelector('[data-explanation-text]'),result=panels[0].querySelector('[data-explanation-result]');
    const second=panels[1].querySelector('[data-explanation-result]');
    let complete;const calls=[];
    globalThis.fetch=url=>{calls.push(url);return new Promise(resolve=>{complete=resolve;});};
    initApiUI();
    assert.equal(calls.length,0);assert.equal(result.hidden,true);assert.equal(second.hidden,true);
    assert.equal(label.textContent,'');assert.equal(label.dataset.state,'idle');assert.equal(text.hidden,true);assert.equal(text.textContent,'');
    assert.equal(button.getAttribute('aria-expanded'),'false');
    button.click();
    assert.deepEqual(calls,['/api/v1/fees/1/explanation']);
    assert.equal(result.hidden,false);assert.equal(label.dataset.state,'loading');assert.equal(button.disabled,true);
    assert.equal(button.getAttribute('aria-expanded'),'true');assert.equal(text.hidden,true);assert.equal(text.textContent,'');
    assert.equal(second.hidden,true);
    button.click();assert.equal(calls.length,1);
    complete(response({source:'ai',explanation:'Проверено обяснение.'}));await sleep();
    assert.equal(label.dataset.state,'success');assert.equal(text.hidden,false);assert.equal(text.textContent,'Проверено обяснение.');assert.equal(button.disabled,false);assert.ok(button.querySelector('i'));
    button.click();assert.equal(text.hidden,true);assert.equal(text.textContent,'');
    complete(response({source:'template',explanation:'Резервен текст.'}));await sleep();
    assert.equal(label.dataset.state,'fallback');assert.equal(text.hidden,false);assert.equal(text.textContent,'Резервен текст.');
    button.click();complete(response({source:'ai',explanation:''}));await sleep();
    assert.equal(label.dataset.state,'error');assert.equal(text.hidden,false);assert.equal(text.textContent,'Проверен стандартен текст.');
    globalThis.fetch=async()=>{throw new Error('offline');};
    button.click();await sleep();assert.equal(label.dataset.state,'error');assert.equal(button.disabled,false);
    assert.equal(text.hidden,false);assert.equal(text.textContent,'Проверен стандартен текст.');
    assert.equal(panels[0].getAttribute('aria-busy'),'false');assert.equal(second.hidden,true);
    panels[1].querySelector('button').click();await sleep();
    assert.equal(second.hidden,false);assert.equal(second.querySelector('[data-explanation-text]').textContent,'Текст за друга такса.');
    assert.equal(text.textContent,'Проверен стандартен текст.');
    dom.window.close();
});
