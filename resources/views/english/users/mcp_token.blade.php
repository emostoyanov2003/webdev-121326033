@extends('english.layouts.default')
@php $pageTitle='MCP сесия'; @endphp
@section('main')
<div class="universal_form">
    <h1>Временна MCP сесия</h1>
    <div class="course-message success-message">Токенът е създаден. Той се показва само сега.</div>
    <label for="mcp-token">Сесиен токен (120 минути)</label>
    <textarea id="mcp-token" rows="3" readonly spellcheck="false">{{ $token }}</textarea>
    <p>Задайте стойността в променливата <code>MCP_SESSION_TOKEN</code> на MCP клиента. Не публикувайте токена и не го записвайте в хранилището.</p>
    <a href="{{ route('english.mcp.demo') }}" class="universal_button">Назад към MCP демонстрацията</a>
</div>
@endsection
