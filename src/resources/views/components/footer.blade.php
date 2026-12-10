{{-- Stopka witryny (demo2: components/footer): znak sklepu z opisem i kolumna konta, pod nimi prawa autorskie. Kolumny
sklepu i pomocy (regulamin, dostawa, zwroty) dochodzą ze stronami witryny (etap 4) i formularzami (etap 10). Atrybuty
(`class`) przechodzą na <footer>. --}}
<footer {{ $attributes->class(['bg-ink-900 pb-8 pt-14 text-white']) }}>
    <div class="sh-wrap grid gap-10 sm:grid-cols-[1.4fr_1fr]">
        <div>
            <x-shop::brand :inverse="true" />
            <p class="mt-3.5 max-w-[32ch] text-sm leading-relaxed text-ink-300">{{ text('shop::layout.footer.tagline') }}</p>
        </div>
        <div>
            <h2 class="mb-3.5 text-[13px] font-extrabold uppercase tracking-wider">{{ text('shop::layout.footer.account') }}</h2>
            @if (Auth::guard('shop')->check())
                <a class="block py-1.5 text-sm text-ink-300 hover:text-white" href="{{ route('shop.dashboard') }}">{{ text('shop::layout.header.account') }}</a>
            @else
                <a class="block py-1.5 text-sm text-ink-300 hover:text-white" href="{{ route('shop.auth.login') }}">{{ text('shop::layout.header.sign_in') }}</a>
            @endif
        </div>
    </div>
    <div class="sh-wrap mt-10 border-t border-white/10 pt-6 text-[13px] text-ink-400">
        © {{ now()->year }} {{ text('shop::layout.name') }}. {{ text('shop::layout.footer.rights') }}
    </div>
</footer>
