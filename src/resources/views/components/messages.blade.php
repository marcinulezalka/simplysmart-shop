{{-- Komunikat wyniku akcji (Http\StatusMessage polygonu) i błędy walidacji pól spoza $fields (błędy pól z listy stoją
przy polach, components/field). Props: $fields — lista nazw pól wyświetlanych przy sobie. --}}
@props(['fields' => []])
@php($statusMessage = session(\Simplysmart\Polygon\Http\StatusMessage::KEY))
@php($otherErrors = \Illuminate\Support\Arr::flatten(\Illuminate\Support\Arr::except(($errors ?? new \Illuminate\Support\ViewErrorBag())->getBag('default')->getMessages(), $fields)))
@if (is_string($statusMessage))
    <p class="m-0 flex items-center gap-2 rounded-xl bg-success-100 px-4 py-3 text-sm font-semibold text-success-600" role="status"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Success" class="sh-icon text-lg" />{{ $statusMessage }}</p>
@endif
@foreach ($otherErrors as $otherError)
    <p class="m-0 flex items-center gap-2 rounded-xl bg-danger-100 px-4 py-3 text-sm font-semibold text-danger-600" role="alert"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Error" class="sh-icon text-lg" />{{ $otherError }}</p>
@endforeach
