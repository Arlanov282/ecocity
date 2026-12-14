@php($messages = ['success' => session('success'), 'error' => session('error'), 'warning' => session('warning')])
@if (array_filter($messages) || session('warnings') || session('notes') || (isset($errors) && $errors->any()))
    <div class="container flash-area">
        @foreach ($messages as $type => $text)
            @if ($text)
                <div class="alert alert--{{ $type }}" role="{{ $type === 'success' ? 'status' : 'alert' }}">{{ $text }}</div>
            @endif
        @endforeach
        @foreach ((array) session('notes', []) as $note)
            <div class="alert alert--success" role="status">{{ $note }}</div>
        @endforeach
        @foreach ((array) session('warnings', []) as $warning)
            <div class="alert alert--warning" role="alert">{{ $warning }}</div>
        @endforeach
        @if (isset($errors) && $errors->any() && ! session('error'))
            <div class="alert alert--error" role="alert">Проверьте правильность заполнения формы: {{ $errors->count() }} {{ trans_choice('ошибка|ошибки|ошибок', $errors->count()) }}.</div>
        @endif
    </div>
@endif
