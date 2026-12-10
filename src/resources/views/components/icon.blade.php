{{-- Ikona Tabler (Enums\Icon) jako SVG złożone na serwerze (Support\ShopIcons), ozdobna — nazwę czynności niesie etykieta
elementu. Props: $icon (Enums\Icon albo jego wartość), $class (domyślnie `sh-icon`: 1em w kolorze tekstu). --}}
@props(['icon', 'class' => \Simplysmart\Shop\Support\ShopIcons::DEFAULT_CLASS])
{!! \Simplysmart\Shop\Support\ShopIcons::svg($icon instanceof \Simplysmart\Shop\Enums\Icon ? $icon : \Simplysmart\Shop\Enums\Icon::from($icon), $class) !!}
