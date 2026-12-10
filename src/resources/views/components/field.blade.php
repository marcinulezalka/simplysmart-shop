{{-- Pole formularza (`.sh-field`, demo2: .fld): etykieta, pole i błąd walidacji tego pola pod nim (`aria-invalid`,
`aria-describedby`, WCAG 3.3.1). Props: $id, $name, $label; atrybuty przechodzą na <input> (type, autocomplete,
inputmode…), `class` dokłada klasy pola. $errors — worek błędów (domyślnie wspólny widoku; formularz z kilku na stronie
podaje pusty, gdy błąd dotyczy innego formularza). $errorKey — klucz błędu, gdy różni się od nazwy pola (pole tablicowe
`shipping[name]` ma błąd `shipping.name`). --}}
@props(['id', 'name', 'label', 'errors' => null, 'errorKey' => null])
@php($fieldError = ($errors ?? new \Illuminate\Support\ViewErrorBag())->first($errorKey ?? $name))
<div class="flex flex-col gap-1.5">
    <label class="text-sm font-semibold text-ink-700" for="{{ $id }}">{{ $label }}</label>
    <input {{ $attributes->class(['sh-field'])->merge(['type' => 'text']) }} id="{{ $id }}" name="{{ $name }}" @if ($fieldError !== '') aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
    @if ($fieldError !== '')
        <p class="m-0 flex items-center gap-1.5 text-[13px] font-semibold text-danger-600" id="{{ $id }}-error"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Error" />{{ $fieldError }}</p>
    @endif
</div>
