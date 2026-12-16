<h3 class="site_title">
    <img src="{{ asset('images/english_icon.png') }}" alt="Английски език"> Английски език
</h3>

<div class="mobile_nav">
    <button type="button" class="nav-toggle-button nav_toggle_label" id="nav-menu-button" aria-expanded="false" aria-controls="main-navigation">
        <span class="burger_menu_container" aria-hidden="true"><span class="bar1"></span><span class="bar2"></span><span class="bar3"></span></span>
        <span class="nav_text"><b>Меню</b></span>
    </button>
    <nav class="sub_menu" id="main-navigation" aria-label="Основно меню">
        @if(Auth::check())
            <a href="{{ route('english.home')}}" class="sub_menu_button"><i class="fa fa-home"></i>&nbsp;Начало</a>
            @if(Auth::user()->role === 'admin')
                <a href="{{ route('english.users.index')}}" class="sub_menu_button"><i class="fa fa-group"></i>&nbsp;Потребители</a>
            @endif
            @if(Auth::user()->role === 'admin' || Auth::user()->role === 'user')
                <a href="{{ route('english.payments.index')}}" class="sub_menu_button"><i class="fa fa-wallet"></i>&nbsp;Плащания</a>
            @endif
            @if(Auth::user()->role === 'teacher')
                <a href="{{ route('english.attendance.index') }}" class="sub_menu_button"><i class="far fa-bell"></i>&nbsp;Запиши учебен час</a>
            @endif
            <a href="{{ route('english.settings.index')}}" class="sub_menu_button"><i class="fa fa-gear"></i>&nbsp;Настройки</a>
            @if(in_array(Auth::user()->role, ['user', 'teacher'], true))
                <a href="{{ route('english.mcp.demo') }}" class="sub_menu_button"><i class="fa fa-plug" aria-hidden="true"></i>&nbsp;MCP демо</a>
            @endif
            
            <form method="POST" action="{{ route('english.logout') }}">
                @csrf
                <button type="submit" class="sub_menu_button">
                    <i class="material-icons" aria-hidden="true">exit_to_app</i>&nbsp;Изход
                </button>
            </form>
        @else
            <a href="{{ route('english.login') }}" class="sub_menu_button">Вход</a>
            <span class="menu_separator">/</span>
            <a href="{{ route('english.register' )}}" class="sub_menu_button">Регистрация</a>
        @endif
    </nav>
</div>

@if(Auth::check())
    @php
        $selectedAcademicYear = \App\Support\AcademicYear::selected('english');
        $academicYearOptions = \App\Support\AcademicYear::options($selectedAcademicYear);
    @endphp
    <div class="academic_year_selector">
        <form method="POST" action="{{ route('english.academic-year.update') }}">
            @csrf
            <label for="academic-year-english"><i class="fa fa-calendar"></i>&nbsp;Учебна година:</label>
            <select id="academic-year-english" name="academic_year" onchange="this.form.submit()">
                @foreach($academicYearOptions as $academicYearOption)
                    <option value="{{ $academicYearOption }}" @selected($selectedAcademicYear === $academicYearOption)>
                        {{ \App\Support\AcademicYear::displayLabel($academicYearOption) }}
                    </option>
                @endforeach
            </select>
            <noscript><button class="universal_button" type="submit">Избери</button></noscript>
            <span class="academic_year_period">
                {{ \App\Support\AcademicYear::periodText($selectedAcademicYear) }}
            </span>
        </form>
    </div>
@endif
