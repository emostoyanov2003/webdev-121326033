"""Local browser acceptance check with Playwright and axe-core, using only fictional records."""
import os
import json
import subprocess
from pathlib import Path
from urllib.parse import urlsplit
from playwright.sync_api import sync_playwright

ROOT=Path(__file__).resolve().parents[2]
BASE=os.environ.get('UI_TEST_URL','http://127.0.0.1:18081').rstrip('/')
assert urlsplit(BASE).scheme=='http' and urlsplit(BASE).hostname in ('127.0.0.1','localhost','::1'), 'Use a disposable local demo installation only.'
PASSWORD=os.environ['UI_TEST_PASSWORD']
SIZES=(380,768,1280)
output=Path(os.environ.get('UI_TEST_OUTPUT',str(ROOT/'build/ui')))
output.mkdir(parents=True,exist_ok=True)
evidence=[]
violations=[]
contrast_review=[]
overflows=[]
axe_path=ROOT/'node_modules/axe-core/axe.min.js'

def go(page,path):
    response=page.goto(BASE+path,wait_until='domcontentloaded',timeout=20000)
    assert response is not None and response.status==200,(path,response.status if response else None)
    page.wait_for_load_state('networkidle',timeout=20000)
    assert page.locator('h1').count()>0, (path, page.url)
    if page.locator('form[action$="/english/logout"]').count() and path not in ('/english/terms','/english/privacy','/english/cookies'):
        assert response.header_value('X-Data-Transport')=='MCP', path

def audit(page,label,path=None):
    if path:go(page,path)
    assert page.locator('html[data-contrast], #contrast-toggle').count()==0, label
    print("Auditing:",label,flush=True)
    for w in SIZES:
        page.set_viewport_size({'width':w,'height':900})
        page.wait_for_timeout(100)
        widths=page.evaluate("""() => {
            const doc=document.documentElement;
            return {viewport:doc.clientWidth,document:doc.scrollWidth,body:document.body.scrollWidth};
        }""")
        if widths['document']>widths['viewport']+1 or widths['body']>widths['viewport']+1:
            bad=page.evaluate("""() => [...document.querySelectorAll('body *')].filter(e=>e.getClientRects().length&&e.getBoundingClientRect().right>document.documentElement.clientWidth+1).map(e=>[e.tagName,e.className?.toString().slice(0,80),Math.round(e.getBoundingClientRect().right)]).slice(0,12)""")
            overflows.append({'screen':label,'width':w,'dimensions':widths,'elements':bad})
        page.add_script_tag(path=str(axe_path))
        result=page.evaluate("""async()=>await axe.run({runOnly:{type:'rule',values:['color-contrast']}})""")
        for item in result['violations']:
            for node in item['nodes']:
                violations.append({'screen':label,'width':w,'target':node['target'],'detail':node['failureSummary']})
        for item in result['incomplete']:
            for node in item['nodes']:
                contrast_review.append({'screen':label,'width':w,'target':node['target'],'reason':node.get('failureSummary',''),
                    'details':[x.get('data',{}) for x in node.get('any',[])]})
        if w==1280 and label in ('login','parent-home','admin-home','parent-fees'):
            page.screenshot(path=str(output/(label+'-1280.png')),full_page=True)
        evidence.append({'page':label,'width':w,'horizontal_overflow':widths['document']>widths['viewport']+1 or widths['body']>widths['viewport']+1,
                         'contrast_violations':len(result['violations']),'axe_incomplete':len(result['incomplete'])})
    print('Result:', label, 'overflow=', sum(v['screen']==label for v in overflows), 'contrast=', sum(v['screen']==label for v in violations),flush=True)
    if label in ['parent-fees','teacher-attendance','teacher-attendance-cohort','admin-home','login']:
        page.set_viewport_size({'width':380,'height':900})
        page.screenshot(path=str(output/(label+'-380.png')),full_page=True)

def login(page,role,keyboard=False):
    go(page,'/english/login')
    if keyboard:
        page.locator('#login-email').focus()
        page.keyboard.type(role+'@example.test')
        page.keyboard.press('Tab')
        assert page.locator('#login-password').evaluate('(el)=>document.activeElement===el')
        page.keyboard.type(PASSWORD)
        page.keyboard.press('Tab')
        # Focus is visible on the native "remember me" control.
        assert page.evaluate("getComputedStyle(document.activeElement).outlineStyle!=='none'")
        assert page.evaluate("getComputedStyle(document.activeElement.parentElement.querySelector('.checkmark')).outlineStyle!=='none'")
        for _ in range(5):
            if page.evaluate("document.activeElement.tagName==='BUTTON'&&document.activeElement.type==='submit'"):break
            page.keyboard.press('Tab')
        page.keyboard.press('Enter')
    else:
        page.locator('#login-email').fill(role+'@example.test')
        page.locator('#login-password').fill(PASSWORD)
        page.locator('form[action$="/english/login"] button[type=submit]').click()
    page.wait_for_url('**/english',timeout=15000)
    page.wait_for_load_state('networkidle')
    # Cookie acknowledgement is part of the retained app.
    cookie=page.locator('#cookie-banner button')
    if cookie.count():
        with page.expect_navigation(wait_until='networkidle'):
            cookie.focus();page.keyboard.press('Enter')
    assert page.url.rstrip('/')==BASE+'/english',page.url

def keyboard_click(page,locator):
    assert locator.is_visible()
    locator.focus();page.keyboard.press('Enter')

def keyboard_navigate(page,locator):
    with page.expect_navigation(wait_until='networkidle',timeout=15000):
        keyboard_click(page,locator)

def wait_state(page,selector,state):
    page.wait_for_function("(x)=>document.querySelector(x.selector)?.dataset.state===x.state",arg={'selector':selector,'state':state})

def summary_evidence(page):
    selector='[data-summary-status]'
    button=page.locator('[data-summary-url] button')
    target='**/api/v1/children'
    page.set_viewport_size({'width':380,'height':900})
    held=[]
    page.route(target,lambda route:held.append(route))
    keyboard_click(page,button);wait_state(page,selector,'loading')
    page.screenshot(path=str(output/'summary-loading.png'),full_page=True)
    page.wait_for_timeout(100)
    assert len(held)==1
    held.pop().continue_();wait_state(page,selector,'success')
    page.screenshot(path=str(output/'summary-success.png'),full_page=True)
    page.unroute(target)
    page.route(target,lambda route:route.fulfill(status=200,json={'data':[]}))
    keyboard_click(page,button);wait_state(page,selector,'empty')
    page.screenshot(path=str(output/'summary-empty.png'),full_page=True)
    page.unroute(target)
    page.route(target,lambda route:route.fulfill(status=503,json={'message':'Услугата временно не е достъпна.'}))
    keyboard_click(page,button);wait_state(page,selector,'error')
    page.screenshot(path=str(output/'summary-error.png'),full_page=True)
    page.unroute(target)
    keyboard_click(page,button);wait_state(page,selector,'success')
    print('Four summary states and retry verified.',flush=True)

def ai_evidence(page):
    page.set_viewport_size({'width':380,'height':900})
    target='**/api/v1/fees/*/explanation'
    held=[]
    page.route(target,lambda route:held.append(route))
    # Install request observation before a fresh page load, not just after it.
    page.reload(wait_until='networkidle',timeout=20000)
    button=page.locator('[data-ai-url]').first
    assert button.count()>0 and button.is_visible()
    assert not held, 'Fee explanations must not request the model on initial load.'
    assert page.locator('[data-explanation-result]:visible').count()==0
    result=page.locator('#'+button.get_attribute('aria-controls'))
    label=result.locator('[data-explanation-label]')
    text=result.locator('[data-explanation-text]')
    assert label.get_attribute('data-state')=='idle'
    assert not label.text_content() and not text.text_content()
    assert result.is_hidden() and text.is_hidden() and button.get_attribute('aria-expanded')=='false'
    page.screenshot(path=str(output/'ai-idle.png'),full_page=True)
    keyboard_click(page,button)
    page.wait_for_function("(id)=>document.getElementById(id).querySelector('[data-explanation-label]').dataset.state==='loading'",arg=button.get_attribute('aria-controls'))
    assert result.is_visible() and text.is_hidden() and button.is_disabled()
    assert button.get_attribute('aria-expanded')=='true'
    page.screenshot(path=str(output/'ai-loading.png'),full_page=True)
    page.wait_for_timeout(100)
    assert len(held)==1
    held.pop().continue_()
    page.wait_for_function("(id)=>document.getElementById(id).querySelector('[data-explanation-label]').dataset.state==='fallback'",arg=button.get_attribute('aria-controls'))
    assert text.is_visible() and text.text_content().strip()
    page.screenshot(path=str(output/'ai-fallback.png'),full_page=True)
    page.unroute(target)
    fixture_text=text.get_attribute('data-fallback')
    page.route(target,lambda route:route.fulfill(status=200,json={'source':'ai','explanation':fixture_text}))
    keyboard_click(page,button)
    page.wait_for_function("(id)=>document.getElementById(id).querySelector('[data-explanation-label]').dataset.state==='success'",arg=button.get_attribute('aria-controls'))
    assert text.is_visible() and 'AI обяснение' in label.inner_text()
    page.screenshot(path=str(output/'ai-success-fixture.png'),full_page=True)
    page.unroute(target)
    page.route(target,lambda route:route.fulfill(status=503,json={'message':'Услугата временно не е достъпна.'}))
    keyboard_click(page,button)
    page.wait_for_function("(id)=>document.getElementById(id).querySelector('[data-explanation-label]').dataset.state==='error'",arg=button.get_attribute('aria-controls'))
    assert text.is_visible() and text.inner_text()==text.get_attribute('data-fallback')
    assert button.is_enabled()
    page.screenshot(path=str(output/'ai-error.png'),full_page=True)
    page.unroute(target)
    print('AI idle with no API request, loading, backend fallback, simulated verified success and retry failure verified.',flush=True)

def mcp_check(page,child_id):
    go(page,'/english/mcp')
    status='[data-mcp-status]'
    keyboard_click(page,page.get_by_role('button',name='Стартирай демонстрацията'))
    wait_state(page,status,'success')
    assert 'Инструменти: 8' in page.locator(status).inner_text()
    options=page.locator('#mcp-child option')
    assert options.count()==2 and all('Ники' not in name for name in options.all_text_contents())
    page.locator('#mcp-child').select_option(str(child_id))
    keyboard_click(page,page.get_by_role('button',name='Месечни такси',exact=True))
    wait_state(page,status,'success')
    assert '45,00' in page.locator('[data-mcp-items]').inner_text()
    audit(page,'mcp-demo')
    keyboard_click(page,page.get_by_role('button',name='Прекрати демонстрацията'))
    wait_state(page,status,'success')
    assert 'HTTP 401' in page.locator(status).inner_text()
    assert page.get_by_role('button',name='Стартирай демонстрацията').is_visible()

    keyboard_click(page,page.get_by_text('Външен MCP клиент',exact=True))
    keyboard_navigate(page,page.get_by_role('button',name='Създай MCP сесия'))
    audit(page,'mcp-token')
    token=page.locator('#mcp-token').input_value()
    assert len(token)==64
    env=dict(os.environ,MCP_BASE_URL=BASE,MCP_SESSION_TOKEN=token)
    messages=[
        {'jsonrpc':'2.0','id':1,'method':'initialize','params':{'protocolVersion':'2025-11-25'}},
        {'jsonrpc':'2.0','method':'notifications/initialized'},
        {'jsonrpc':'2.0','id':2,'method':'tools/list'},
        {'jsonrpc':'2.0','id':3,'method':'tools/call','params':{'name':'my_children','arguments':{}}},
        {'jsonrpc':'2.0','id':4,'method':'tools/call','params':{'name':'monthly_fees','arguments':{'child_id':child_id}}}
    ]
    def call(msgs):
        result=subprocess.run(['node','mcp-server/server.js'],input=''.join(json.dumps(m)+'\n' for m in msgs),text=True,capture_output=True,cwd=ROOT,env=env,timeout=30,check=True)
        return [json.loads(line) for line in result.stdout.splitlines()]
    responses=call(messages)
    assert len(responses)==4 and len(responses[1]['result']['tools'])==8
    assert all(len(t['description'])>=20 for t in responses[1]['result']['tools'])
    assert not responses[2]['result']['isError'] and not responses[3]['result']['isError']
    children=json.loads(responses[2]['result']['content'][0]['text'])['data']
    fees=json.loads(responses[3]['result']['content'][0]['text'])['data']
    assert len(children)==2 and child_id in [c['id'] for c in children] and fees
    assert all('Ники' not in c['name'] for c in children)
    go(page,'/english/mcp')
    keyboard_click(page,page.get_by_text('Външен MCP клиент',exact=True))
    keyboard_navigate(page,page.get_by_role('button',name='Прекрати MCP сесията'))
    assert call([messages[3]])[0]['result']['isError']
    print('Browser demo and live stdio MCP: 8 tools, two own children, monthly fees, revocation verified.',flush=True)

def application_check(page):
    go(page,'/english/children/create')
    fields=[('name','Клавиатурен'),('surname','Демо'),('last_name','Тестов'),('kindergarten','Демо градина'),('group','III-та група')]
    page.locator('input[name=name]').focus()
    for field,value in fields:
        assert page.evaluate('document.activeElement.name')==field
        page.keyboard.type(value)
        page.keyboard.press('Tab')
    assert page.evaluate("document.activeElement.tagName==='BUTTON'&&document.activeElement.type==='submit'")
    with page.expect_navigation(url='**/english',wait_until='networkidle',timeout=15000):
        with page.expect_response(lambda r:r.url.endswith('/api/v1/applications') and r.request.method=='POST') as sent:
            page.keyboard.press('Enter')
        assert sent.value.status==201,sent.value.status
    row=page.locator('.row').filter(has_text='Клавиатурен Демо Тестов')
    assert row.count()==1
    page.once('dialog',lambda dialog:dialog.accept())
    # The UI deliberately navigates back to the same URL after success.
    # Wait for that navigation, not just the already-matching URL or a timer.
    with page.expect_navigation(url='**/english',wait_until='networkidle',timeout=15000):
        with page.expect_response(lambda r:'/api/v1/applications/' in r.url and r.request.method=='DELETE') as sent:
            keyboard_click(page,row.get_by_role('button',name='Отмени заявката'))
        assert sent.value.status==200,sent.value.status
    assert page.locator('.row').filter(has_text='Клавиатурен Демо Тестов').count()==0
    print('Real REST application creation and cancellation by keyboard verified.',flush=True)


with sync_playwright() as p:
    kwargs={'headless':True,'args':['--no-sandbox','--disable-dev-shm-usage']}
    if os.environ.get('CHROMIUM_EXECUTABLE'):kwargs['executable_path']=os.environ['CHROMIUM_EXECUTABLE']
    browser=p.chromium.launch(**kwargs)
    page=browser.new_page(viewport={'width':1280,'height':900})
    page.add_init_script("localStorage.setItem('english-contrast', 'high')")
    go(page,'/english/login')
    assert page.locator('html[data-contrast], #contrast-toggle').count()==0
    assert page.locator('header h3').evaluate("""async heading => {
        const style = getComputedStyle(heading);
        const font = `${style.fontWeight} ${style.fontSize} "Comfortaa"`;
        const subsets = await Promise.all(['Английски език', 'English'].map(text => document.fonts.load(font, text)));
        return style.fontFamily.startsWith('Comfortaa') &&
            subsets.every(faces => faces.length > 0 && faces.every(face => face.status === 'loaded'));
    }"""), 'Comfortaa did not load for both Cyrillic and Latin.'
    cookie=page.locator('#cookie-banner button')
    if cookie.count():keyboard_navigate(page,cookie)
    original_design=page.evaluate("""()=>({
        headerText:getComputedStyle(document.querySelector('header h3')).color,
        headerGradient:getComputedStyle(document.querySelector('header')).backgroundImage,
        headerFont:getComputedStyle(document.querySelector('header h3')).fontSize,
        logoHeight:getComputedStyle(document.querySelector('header h3 img')).height,
        formMaxWidth:getComputedStyle(document.querySelector('.universal_form')).maxWidth,
        formPadding:getComputedStyle(document.querySelector('.universal_form')).padding,
        inputBorder:getComputedStyle(document.querySelector('#login-email')).borderColor,
        inputHeight:getComputedStyle(document.querySelector('#login-email')).height,
        loginButtonHeight:getComputedStyle(document.querySelector('form[action$="/english/login"] button[type=submit]')).height,
        menuItemHeight:getComputedStyle(document.querySelector('.sub_menu_button')).height,
        mainPadding:getComputedStyle(document.querySelector('main')).padding,
        buttonText:getComputedStyle(document.querySelector('form[action$="/english/login"] button[type=submit]')).color
    })""")
    assert original_design['headerText']=='rgb(255, 255, 255)' and original_design['buttonText']=='rgb(255, 255, 255)'
    assert original_design['headerFont']=='37px' and original_design['logoHeight']=='90px'
    assert original_design['formMaxWidth']=='900px' and original_design['formPadding']=='70px'
    assert original_design['inputHeight']=='40px' and original_design['loginButtonHeight']=='50px'
    assert original_design['menuItemHeight']=='35px' and original_design['mainPadding']=='50px 100px'
    assert all(c in original_design['headerGradient'] for c in ['rgb(5, 119, 217)','rgb(8, 200, 240)','rgb(17, 242, 245)'])
    audit(page,'login','/english/login')
    audit(page,'register','/english/register')
    audit(page,'forgot-password','/english/forgot-password')
    audit(page,'reset-password','/english/reset-password/fixture-token?email=parent%40example.test')
    audit(page,'terms','/english/terms')
    audit(page,'privacy','/english/privacy')
    audit(page,'cookies','/english/cookies')
    login(page,'parent',True)
    audit(page,'parent-home')
    wait_state(page,'[data-summary-status]','success')
    summary_evidence(page)
    # Mobile menu: keyboard operation and Escape.
    page.set_viewport_size({'width':380,'height':900});menu=page.locator('#nav-menu-button')
    menu.focus();page.keyboard.press('Enter');assert menu.get_attribute('aria-expanded')=='true'
    assert page.locator('#main-navigation a').first.evaluate('(el)=>el.getBoundingClientRect().height')==35
    page.locator('#main-navigation a').first.focus();page.keyboard.press('Escape');assert menu.get_attribute('aria-expanded')=='false'
    fee_link=page.locator('a[href$="/fees"]').first.get_attribute('href')
    child_id=int(fee_link.split('/')[-2])
    audit(page,'parent-fees',f'/english/children/{child_id}/fees')
    ai_evidence(page)
    audit(page,'parent-visits',f'/english/children/{child_id}/visits')
    audit(page,'parent-payments','/english/payments')
    audit(page,'parent-application','/english/children/create')
    application_check(page)
    audit(page,'parent-edit',f'/english/children/{child_id}/edit')
    audit(page,'parent-settings','/english/settings')
    mcp_check(page,child_id)
    audit(page,'stripe-checkout',f'/english/children/{child_id}/pay')
    # The isolated local demo cannot move real money.
    keyboard_navigate(page,page.get_by_role('button',name='Създай демонстрационна поръчка'))
    page.wait_for_url('**/payments/orders/*');page.wait_for_load_state('networkidle')
    audit(page,'stripe-order')
    keyboard_navigate(page,page.get_by_role('button',name='Симулирай отказ'))
    assert 'Плащането не е завършено' in page.locator('main').inner_text()
    audit(page,'stripe-declined')
    keyboard_navigate(page,page.get_by_role('link',name='Нов опит'))
    keyboard_navigate(page,page.get_by_role('button',name='Създай демонстрационна поръчка'))
    page.wait_for_url('**/payments/orders/*')
    keyboard_navigate(page,page.get_by_role('button',name='Симулирай успешно плащане'))
    assert 'Успешно плащане' in page.locator('main').inner_text()
    receipt_url=page.get_by_role('link',name='Електронна квитанция (PDF)').get_attribute('href')
    pdf=page.request.get(receipt_url)
    assert pdf.status==200 and pdf.body().startswith(b'%PDF')
    audit(page,'stripe-paid')
    print('Local demo Stripe decline, success and PDF verified by keyboard.',flush=True)
    page.close()
    page=browser.new_page()
    login(page,'teacher')
    audit(page,'teacher-home')
    audit(page,'teacher-attendance','/english/attendance')
    # Use an actual cohort in the teacher's assigned kindergarten.
    go(page,'/english/attendance')
    kg=page.locator('#attendance-kindergarten');kg.select_option(index=1)
    page.locator('#attendance-group').select_option(index=1)
    keyboard_navigate(page,page.locator('form.search_form button[type=submit]'))
    audit(page,'teacher-attendance-cohort')
    # A real attendance write in the isolated academic database using keyboard controls.
    select=page.locator('select.attendance-visit-type').first
    select.focus();page.keyboard.press('End');assert select.input_value()=='double'
    checkbox=page.locator('input.attendance-checkbox').first
    checkbox.focus();page.keyboard.press('Space');assert checkbox.is_checked()
    keyboard_navigate(page,page.get_by_role('button',name='Запази присъствия'))
    assert page.locator('.success-message').count()>0
    print('Teacher double attendance saved through native keyboard controls.',flush=True)
    audit(page,'teacher-child-visits',f'/english/children/{child_id}/visits')
    visit_edit=page.locator('a[href$="/edit"][href*="/visits/"]').first
    assert visit_edit.count()>0
    edit_path=visit_edit.get_attribute('href').replace(BASE,'',1)
    audit(page,'teacher-visit-edit',edit_path)
    audit(page,'teacher-visit-deletion-create',edit_path.replace('/edit','/delete-request'))
    audit(page,'teacher-visit-create',f'/english/children/{child_id}/visits/create')
    audit(page,'teacher-payment-report','/english/payments-report')
    audit(page,'teacher-visit-report','/english/visits-report?searched=1&month=2026-10')
    page.close()
    page=browser.new_page()
    login(page,'admin')
    audit(page,'admin-home')
    audit(page,'admin-users','/english/users')
    role_path=page.locator('a[href$="/role"]').first.get_attribute('href').replace(BASE,'',1)
    audit(page,'admin-user-role',role_path)
    audit(page,'admin-user-create','/english/users/create')
    audit(page,'admin-kindergartens','/english/kindergartens')
    kg_path=page.locator('a[href$="/edit"]').first.get_attribute('href').replace(BASE,'',1)
    audit(page,'admin-kindergarten-edit',kg_path)
    audit(page,'admin-kindergarten-create','/english/kindergartens/create')
    audit(page,'admin-applications','/english/enrollment-requests')
    # The seed includes one fully fictitious pending application.
    page.once('dialog',lambda dialog:dialog.accept())
    keyboard_navigate(page,page.get_by_role('button',name='Одобри и запиши').first)
    assert page.locator('.success-message').count()>0
    audit(page,'admin-applications-approved','/english/enrollment-requests?status=approved')
    assert 'Дете за записване' in page.locator('main').inner_text()
    print('Admin approval of a demo application verified by keyboard.',flush=True)
    audit(page,'admin-visit-deletion','/english/visit-deletion-requests')
    audit(page,'admin-child-discount',f'/english/children/{child_id}/discount')
    audit(page,'admin-kindergarten-payment-history','/english/payments/kindergarten-history')
    audit(page,'admin-payment-report','/english/payments-report')
    audit(page,'admin-visits-report','/english/visits-report?searched=1&month=2026-10')
    audit(page,'admin-pending','/english/payments/pending')
    # Gradient contrast is checked independently of axe's solid-background analysis.
    pairs=page.evaluate("""()=>{
        const s=getComputedStyle(document.documentElement),v=n=>s.getPropertyValue(n).trim();
        const lum=c=>{const [r,g,b]=c.match(/[0-9a-f]{2}/gi).map(x=>parseInt(x,16)/255).map(x=>x<=.04045?x/12.92:Math.pow((x+.055)/1.055,2.4));return .2126*r+.7152*g+.0722*b;};
        const gradientStops = [
            '--brand', '--brand-middle', '--brand-teal',
            '--pay-start', '--pay-end', '--pay-hover',
            '--edit-start', '--edit-end', '--edit-hover',
            '--delete-start', '--delete-end', '--delete-hover',
            '--secondary-start', '--secondary-end'
        ];
        return [...gradientStops.map(stop => ['--on-brand', stop]),
            ['--ink', '--surface'], ['--muted', '--canvas'], ['--link', '--surface'],
            ['--warning', '--warning-bg'], ['--positive', '--positive-bg'],
            ['--negative', '--negative-bg'], ['--info', '--info-bg']
        ].map(([text, background]) => {
            const [hi, lo] = [lum(v(text)), lum(v(background))].sort((a,b) => b-a);
            return {text, background, ratio:Number(((hi+.05)/(lo+.05)).toFixed(2))};
        });
    }""")
    browser.close()

report={'original_style':original_design, 'comfortaa_cyrillic_and_latin':'loaded', 'viewport_checks':len(evidence),'checks':evidence,'overflows':overflows,'contrast_violations':violations,'token_contrast':pairs,'axe_manual_review':contrast_review,'keyboard_login_menu_application_admin_approval_teacher_attendance_ai_and_demo_payment':'passed','live_local_mcp':'passed','summary_four_states':'passed','ai_progress_fallback_failure':'passed','ai_initial_hidden_no_request':'passed','ai_verified_ui_with_fixture':'passed'}
(output/'report.json').write_text(json.dumps(report,ensure_ascii=False,indent=2))
print(json.dumps({k:v for k,v in report.items() if k not in ['checks','axe_manual_review','contrast_violations']},ensure_ascii=False,indent=2))
print('Automatically detected contrast failures:',len(violations))
assert not overflows,'Horizontal overflow detected.'
assert not violations and all(x['ratio']>=4.5 for x in pairs), 'Text contrast below 4.5:1. See report.json.'
