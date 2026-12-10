{{-- Pola kampanii newslettera: temat, język odbiorców (puste — wszyscy) i treść w Markdown. $campaign
(?Models\NewsletterCampaign), $locales. --}}
@php($label = fn (string $field) => text_data('shop::' . \Simplysmart\Shop\Models\NewsletterCampaign::class, $field))
<div class="pg-panel__fields pg-panel__fields--row">
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $errors->has('name')])>
        <input class="pg-text-field__input" id="campaign-name" name="name" value="{{ old('name', $campaign?->name) }}" required maxlength="200" placeholder=" ">
        <label class="pg-text-field__label" for="campaign-name">{{ $label('name') }}</label>
    </div>
    <div class="pg-text-field">
        <select class="pg-text-field__input" id="campaign-locale" name="locale">
            <option value="">{{ text('shop::admin.newsletter.all_locales') }}</option>
            @foreach ($locales as $locale)
                <option value="{{ $locale }}" @selected(old('locale', $campaign?->locale) === $locale)>{{ $locale }}</option>
            @endforeach
        </select>
        <label class="pg-text-field__label" for="campaign-locale">{{ $label('locale') }}</label>
    </div>
</div>
<div @class(['pg-text-field', 'pg-text-field--invalid' => $errors->has('body')])>
    <textarea class="pg-text-field__input" id="campaign-body" name="body" rows="14" required placeholder=" " aria-describedby="campaign-body-hint">{{ old('body', $campaign?->body) }}</textarea>
    <label class="pg-text-field__label" for="campaign-body">{{ $label('body') }}</label>
    <p class="pg-text-field__supporting" id="campaign-body-hint">{{ text('shop::admin.newsletter.body_hint') }}</p>
</div>
