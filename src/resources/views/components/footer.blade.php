{{-- Stopka witryny (demo2: components/footer): znak sklepu z opisem, kolumny odnośników z panelu (`/admiro` → „Stopka”;
$columns z View\Composers\StorefrontFooterComposer — tylko na witrynie z organizacją), kolumna konta i prawa autorskie.
Atrybuty (`class`) przechodzą na <footer>. --}}
@props(['columns' => []])
<footer {{ $attributes->class(['bg-ink-900 pb-8 pt-14 text-white']) }}>
    <div class="sh-wrap grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <x-shop::brand :inverse="true" />
            <p class="mt-3.5 max-w-[32ch] text-sm leading-relaxed text-ink-300">{{ text('shop::layout.footer.tagline') }}</p>
        </div>
        @foreach ($columns as $column)
            <nav aria-label="{{ $column['title'] }}">
                <h2 class="mb-3.5 text-[13px] font-extrabold uppercase tracking-wider">{{ $column['title'] }}</h2>
                @foreach ($column['links'] as $link)
                    <a class="block py-1.5 text-sm text-ink-300 hover:text-white" href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                @endforeach
            </nav>
        @endforeach
        <div>
            <h2 class="mb-3.5 text-[13px] font-extrabold uppercase tracking-wider">{{ text('shop::layout.footer.account') }}</h2>
            @if (Auth::guard('shop')->check())
                <a class="block py-1.5 text-sm text-ink-300 hover:text-white" href="{{ route('shop.dashboard') }}">{{ text('shop::layout.header.account') }}</a>
            @else
                <a class="block py-1.5 text-sm text-ink-300 hover:text-white" href="{{ route('shop.auth.login') }}">{{ text('shop::layout.header.sign_in') }}</a>
            @endif
        </div>
    </div>
    <div class="sh-wrap mt-10 flex flex-wrap justify-between gap-3 border-t border-white/10 pt-6 text-[13px] text-ink-400">
        <span>© {{ now()->year }} {{ text('shop::layout.name') }}. {{ text('shop::layout.footer.rights') }}</span>
        @if (($whistleblowingUrl ?? null) !== null)
            <a class="text-ink-300 hover:text-white" href="{{ $whistleblowingUrl }}">{{ text('shop::layout.footer.whistleblowing') }}</a>
        @endif
    </div>
</footer>
