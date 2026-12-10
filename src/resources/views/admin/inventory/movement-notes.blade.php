{{-- Numer dokumentu i notatka ruchu albo przesunięcia. $id (prefiks pól), $own (formularz wysłał błąd). --}}
<div class="pg-panel__fields pg-panel__fields--row">
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('reference')])>
        <input class="pg-text-field__input" id="{{ $id }}-reference" name="reference" value="{{ $own ? old('reference') : '' }}" maxlength="{{ \Simplysmart\Shop\Models\StockMovement::REFERENCE_MAX_LENGTH }}" autocomplete="off" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-reference">{{ text_data('shop::' . \Simplysmart\Shop\Models\StockMovement::class, 'reference') }}</label>
    </div>
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('note')])>
        <input class="pg-text-field__input" id="{{ $id }}-note" name="note" value="{{ $own ? old('note') : '' }}" maxlength="{{ \Simplysmart\Shop\Models\StockMovement::NOTE_MAX_LENGTH }}" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-note">{{ text_data('shop::' . \Simplysmart\Shop\Models\StockMovement::class, 'note') }}</label>
    </div>
</div>
