@extends('english.layouts.default')
@php $pageTitle = 'Редактиране на детска градина'; @endphp

@section('main')
    <style>
        .universal_form.kg-form {
            max-width:1050px;
            padding:34px 42px;
        }
        .kg-form .title_container { width:100%; justify-content:center; }
        .kg-form form { width:100%; display:flex; flex-direction:column; gap:16px; }
        .kg-section {
            width:100%;
            padding:16px 18px;
            border:1px solid #d8d8d8;
            border-radius:14px;
            background:#fafafa;
        }
        .kg-section h4 { margin:0 0 10px 0 !important; font-size:23px !important; }
        .kg-help { font-size:18px; line-height:1.4; margin:0 0 12px 0; color:#555; }
        .kg-field-label { display:block !important; font-size:18px !important; margin:0 0 5px 0 !important; }
        .groups-container { width:100%; display:flex; flex-direction:column; gap:8px; }
        .group-row {
            display:grid;
            grid-template-columns:minmax(180px, 1fr) 190px 42px;
            gap:10px;
            align-items:end;
            width:100%;
            padding:9px 10px;
            background:#fff;
            border:1px solid #e0e0e0;
            border-radius:11px;
        }
        .group-field { min-width:0; }
        .group-field label { display:block !important; font-size:18px !important; margin:0 0 4px 0 !important; color:#555; }
        .group-field input { margin:0; }
        .remove-group {
            width:42px !important;
            min-width:42px !important;
            max-width:42px !important;
            height:40px !important;
            padding:0 !important;
            margin:0 !important;
            border-radius:10px !important;
            font-size:18px !important;
            flex:none !important;
        }
        .add-group-button {
            width:auto !important;
            min-width:180px !important;
            align-self:flex-start;
            margin:10px 0 0 0 !important;
        }
        .teachers-grid {
            display:grid;
            grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));
            gap:8px;
            width:100%;
            max-height:260px;
            overflow-y:auto;
        }
        .teacher-option {
            display:flex !important;
            align-items:center;
            gap:9px;
            width:100% !important;
            margin:0 !important;
            padding:9px 11px;
            background:#fff;
            border:1px solid #ddd;
            border-radius:10px;
            cursor:pointer;
            font-size:18px !important;
            line-height:1.25;
        }
        .teacher-option:hover { border-color:#0577d9; }
        .teacher-option input {
            width:18px !important;
            height:18px !important;
            flex:0 0 18px;
            margin:0;
        }
        .kg-submit-row { display:flex; justify-content:center; width:100%; }
        .kg-submit-row .universal_button {
            width:min(100%, 430px) !important;
            margin:4px 0 0 0 !important;
            height:44px;
        }
        @media only screen and (max-width:800px) {
            .universal_form.kg-form { padding:20px; }
            .group-row { grid-template-columns:minmax(120px, 1fr) 150px 42px; gap:7px; padding:8px; }
            .teachers-grid { grid-template-columns:1fr; }
        }
        @media only screen and (max-width:540px) {
            .universal_form.kg-form { padding:8px 0; }
            .kg-section { padding:13px 11px; }
            .group-row { grid-template-columns:1fr 110px 40px; }
            .group-field label { font-size:18px !important; }
            .remove-group { width:40px !important; min-width:40px !important; max-width:40px !important; }
            .add-group-button { width:100% !important; }
        }
    
        @media (max-width:540px) { .group-row {grid-template-columns:minmax(0,1fr) minmax(0,100px) 40px;} .group-field {min-width:0;} }
    </style>
<div class="universal_form kg-form">
    <div class="title_container">
        <h1><i class="fa fa-pencil"></i>&nbsp;Редактиране на детска градина</h1>
    </div>
    <br>

    <form method="POST" action="{{ route('english.kindergartens.update', $kindergartens->id) }}">
        @csrf
        @method('PUT')

        <div class="kg-section">
            <h4>Основна информация</h4>
            <label class="kg-field-label">Име на детската градина:</label>
            <input type="text" name="name" value="{{ old('name', $kindergartens->name) }}" placeholder="Въведете име" required>
            @error('name') <p class="error_text">{{ $message }}</p> @enderror
        </div>

        @php
            $savedGroups = $kindergartens->groups->map(fn($group) => [
                'id' => $group->id,
                'name' => $group->name,
                'tax' => $group->tax,
            ])->toArray();
            $groupRows = old('groups', $savedGroups ?: [['name' => '', 'tax' => '']]);
        @endphp

        <div class="kg-section">
            <h4>Групи и цени</h4>
            <p class="kg-help">Редактирайте имената и цените или добавете нови групи. Ако преименувате група, промяната се отразява и на записаните деца.</p>

            <div id="groups-container" class="groups-container">
                @foreach($groupRows as $index => $groupRow)
                    <div class="group-row">
                        @if(!empty($groupRow['id']))
                            <input type="hidden" name="groups[{{ $index }}][id]" value="{{ $groupRow['id'] }}">
                        @endif
                        <div class="group-field">
                            <label>Име на групата</label>
                            <input type="text" name="groups[{{ $index }}][name]" value="{{ $groupRow['name'] ?? '' }}" placeholder="напр. 1А" required>
                        </div>
                        <div class="group-field">
                            <label>Цена (€)</label>
                            <input type="number" name="groups[{{ $index }}][tax]" value="{{ $groupRow['tax'] ?? '' }}" step="0.01" min="0" placeholder="0.00" required>
                        </div>
                        <button type="button" class="universal_button delete remove-group" title="Премахни групата"><i class="fa fa-times"></i></button>
                    </div>
                @endforeach
            </div>

            <button type="button" id="add-group" class="universal_button add-group-button"><i class="fa fa-plus"></i>&nbsp;Добави група</button>
            @error('groups') <p class="error_text">{{ $message }}</p> @enderror
            @error('groups.*.name') <p class="error_text">{{ $message }}</p> @enderror
            @error('groups.*.tax') <p class="error_text">{{ $message }}</p> @enderror
        </div>

        <div class="kg-section">
            <h4>Учители</h4>
            <p class="kg-help">Маркирайте всички учители, които трябва да имат достъп до тази детска градина.</p>
            <div class="teachers-grid">
                @forelse($teachers as $teacher)
                    <label class="teacher-option">
                        <input type="checkbox"
                               name="teacher_ids[]"
                               value="{{ $teacher->id }}"
                               @checked(in_array($teacher->id, array_map('intval', old('teacher_ids', $selectedTeacherIds))))>
                        <span>{{ $teacher->name }} {{ $teacher->surname }} {{ $teacher->last_name }}</span>
                    </label>
                @empty
                    <div style="font-size:18px;">Няма потребители с роля „Учител“.</div>
                @endforelse
            </div>
            @error('teacher_ids') <p class="error_text">{{ $message }}</p> @enderror
            @error('teacher_ids.*') <p class="error_text">{{ $message }}</p> @enderror
        </div>

        <div class="kg-submit-row">
            <button type="submit" class="universal_button"><i class="fa fa-save"></i>&nbsp;Запази промените</button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('groups-container');
    const addButton = document.getElementById('add-group');
    let nextIndex = container.querySelectorAll('.group-row').length;

    function bindRemoveButtons() {
        container.querySelectorAll('.remove-group').forEach(button => {
            button.onclick = function () {
                if (container.querySelectorAll('.group-row').length <= 1) {
                    alert('Детската градина трябва да има поне една група.');
                    return;
                }
                button.closest('.group-row').remove();
            };
        });
    }

    addButton.addEventListener('click', function () {
        const row = document.createElement('div');
        row.className = 'group-row';
        row.innerHTML = `
            <div class="group-field">
                <label>Име на групата</label>
                <input type="text" name="groups[${nextIndex}][name]" placeholder="напр. 1Б" required>
            </div>
            <div class="group-field">
                <label>Цена (€)</label>
                <input type="number" name="groups[${nextIndex}][tax]" step="0.01" min="0" placeholder="0.00" required>
            </div>
            <button type="button" class="universal_button delete remove-group" title="Премахни групата"><i class="fa fa-times"></i></button>`;
        container.appendChild(row);
        nextIndex++;
        bindRemoveButtons();
    });

    bindRemoveButtons();
});
</script>
@endsection
