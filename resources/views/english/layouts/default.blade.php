<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="referrer" content="no-referrer">
    <title>{{ $pageTitle ?? 'Електронен дневник' }} | Допълнителни занимания по английски език</title>
    
    <link rel="icon" type="image/png" sizes="256x256" href="{{ asset('images/english_small_logo.png') }}">
    @vite(['resources/css/english_app.css','resources/js/app.js'])
</head>
<body>
<a class="skip-link" href="#main-content">Към съдържанието</a>
<header>@include('english.layouts.menu')</header>
<div id="page-loader" class="hidden" aria-hidden="true"><div class="loader-spinner" aria-hidden="true"></div><span class="visually-hidden" role="status" aria-live="polite">Зареждане…</span></div>
<main id="main-content" tabindex="-1">
    <br><br>
    @if(session('success')||session('status'))
        <div class="course-message success-message" role="status">{{ session('success') ?? session('status') }}</div>
    @endif
    @if(session('error'))<div class="course-message error-message" role="alert">{{ session('error') }}</div>@endif
    @if($errors->any())
        <div class="course-message error-message" role="alert">
        @foreach($errors->all() as $message)<div>{{ $message }}</div>@endforeach
        </div>
    @endif
    @yield('main')
</main>
@if(!request()->cookie('cookies_accepted_english'))
    <div id="cookie-banner" class="cookie-banner">
        <p>🍪 Този сайт използва бисквитки, за да подобри Вашето изживяване. <a href="{{ route('english.cookies') }}" target="_blank" rel="noopener">Научи повече</a></p>
        <form method="POST" action="{{ route('english.cookies.accept') }}">@csrf
            <button type="submit" class="universal_button">Съгласен съм</button>
        </form>
    </div>
@endif
<footer>@include('english.layouts.footer')</footer>
<script>
(() => {
    // Preserve the original fixed cookie banner without obscuring the page.
    const banner=document.getElementById('cookie-banner');
    if(banner){
        const syncBanner=()=>document.documentElement.style.setProperty('--cookie-inset',Math.ceil(banner.getBoundingClientRect().height)+'px');
        syncBanner();
        window.addEventListener('resize',syncBanner);
        if(typeof ResizeObserver!=='undefined')new ResizeObserver(syncBanner).observe(banner);
    }
    const loader=document.getElementById('page-loader');
    const hide=()=>loader?.classList.add('hidden');
    const show=()=>{loader?.classList.remove('hidden');window.setTimeout(hide,18000);};
    window.addEventListener('pageshow',hide);
    window.addEventListener('load',hide);
    document.addEventListener('submit',e=>{if(!e.defaultPrevented&&!e.target.hasAttribute('data-no-loader'))show();});
    document.addEventListener('click',e=>{
        const a=e.target.closest('a[href]');
        if(!a||e.defaultPrevented||e.ctrlKey||e.metaKey||e.shiftKey||e.altKey||a.target==='_blank'||a.hasAttribute('download')||a.hasAttribute('data-no-loader'))return;
        const href=a.getAttribute('href');
        if(!href||href.startsWith('#'))return;
        try{const u=new URL(href,window.location.href);if(u.origin===window.location.origin&&['http:','https:'].includes(u.protocol))show();}catch{}
    });
})();
</script>
</body>
</html>
