@extends('english.layouts.default')
@php $pageTitle = 'MCP демонстрация'; @endphp

@section('main')
<div class="universal_form">
    <div class="title_container">
        <h1>MCP демонстрация</h1>
    </div>

    <section class="mcp-panel" data-mcp-demo aria-busy="false"
             data-session-url="{{ route('english.mcp.demo.issue') }}"
             data-api-base="{{ url('api/v1') }}"
             data-academic-year="{{ $academicYear }}">
        <div class="mcp-actions">
            <button type="button" class="universal_button" data-mcp-start disabled>Стартирай демонстрацията</button>
            <button type="button" class="universal_button delete" data-mcp-stop hidden>Прекрати демонстрацията</button>
        </div>
        <noscript><p>За демонстрацията в браузъра е необходим JavaScript.</p></noscript>
        <div role="status" aria-live="polite" tabindex="-1" data-mcp-status hidden></div>

        <fieldset data-mcp-queries hidden class="mcp-queries">
            <legend>Справки</legend>
            <label for="mcp-child">Дете</label>
            <select id="mcp-child" data-mcp-child></select>
            <div class="mcp-actions">
                <button type="button" class="universal_button" data-mcp-query="monthly_fees">Месечни такси</button>
                <button type="button" class="universal_button" data-mcp-query="child_visits">Посещения</button>
            </div>
        </fieldset>

        <section data-mcp-result hidden class="mcp-result">
            <h2 data-mcp-result-title></h2>
            <ul data-mcp-items></ul>
            <p data-mcp-empty hidden>Няма записи за тази справка.</p>
        </section>

        <details data-mcp-inspect hidden>
            <summary>Последна JSON-RPC заявка и отговор</summary>
            <pre data-mcp-trace></pre>
        </details>
    </section>

    <details class="mcp-panel">
        <summary>Външен MCP клиент</summary>
        <p>Издайте временен токен за четене с правата на профила. Токенът е валиден 120 минути.</p>
        <div class="mcp-actions">
            <form method="POST" action="{{ route('english.mcp.issue') }}">
                @csrf
                <button class="universal_button" type="submit">Създай MCP сесия</button>
            </form>
            <form method="POST" action="{{ route('english.mcp.revoke') }}">
                @csrf
                @method('DELETE')
                <button class="universal_button delete" type="submit">Прекрати MCP сесията</button>
            </form>
        </div>
    </details>
</div>
@endsection
