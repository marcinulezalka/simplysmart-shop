{{-- Formularz zwrotu (panel klienta i gość): pozycje zamówienia ze sztukami do zwrotu (do $returnable), powód, uwagi
i konto do zwrotu przy pobraniu, termin zwrotu. $order (Models\Order z `items`), $returnable (id pozycji → sztuki),
$reasons, $deadline, $action. --}}
<form class="flex flex-col gap-5" method="POST" action="{{ $action }}">
    @csrf
    <x-shop::messages :fields="['reason', 'note', 'bank_account']" />
    <p class="m-0 text-sm text-ink-500">{{ text('shop::returns.deadline', ['date' => local_date($deadline)]) }}</p>
    <fieldset class="m-0 flex flex-col gap-3 rounded-2xl border border-line-200 p-6">
        <legend class="px-1 text-base font-extrabold">{{ text('shop::returns.items') }}</legend>
        @foreach ($order->items as $item)
            @php($left = $returnable[$item->id] ?? 0)
            <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line-100 pb-3 last:border-0">
                <span class="text-sm">
                    <span class="block font-bold text-ink-900">{{ $item->product_name }}@if ($item->variant_name !== null) ({{ $item->variant_name }})@endif</span>
                    <span class="block text-ink-500">{{ text('shop::returns.ordered', ['ordered' => $item->quantity, 'left' => $left]) }}</span>
                </span>
                @if ($left > 0)
                    <div class="w-24">
                        <x-shop::field :id="'return-' . $item->id" :name="'quantities[' . $item->id . ']'" :errorKey="'quantities.' . $item->id" type="number" :label="text('shop::cart.quantity')" :value="old('quantities.' . $item->id, 0)" min="0" :max="$left" inputmode="numeric" />
                    </div>
                @endif
            </div>
        @endforeach
    </fieldset>
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="flex flex-col gap-1.5">
            <label class="text-sm font-semibold text-ink-700" for="return-reason">{{ text('shop::returns.reason') }}</label>
            <select class="sh-field" id="return-reason" name="reason" required>
                @foreach ($reasons as $reason)
                    <option value="{{ $reason->value }}" @selected(old('reason') === $reason->value)>{{ $reason->label() }}</option>
                @endforeach
            </select>
        </div>
        @if ($order->cash_on_delivery)
            <x-shop::field id="return-account" name="bank_account" :label="text('shop::returns.bank_account')" :value="old('bank_account')" maxlength="40" autocomplete="off" required />
        @endif
    </div>
    <div class="flex flex-col gap-1.5">
        <label class="text-sm font-semibold text-ink-700" for="return-note">{{ text('shop::returns.note') }}</label>
        <textarea class="sh-field min-h-24" id="return-note" name="note" maxlength="{{ \Simplysmart\Shop\Models\OrderReturn::NOTE_MAX_LENGTH }}">{{ old('note') }}</textarea>
    </div>
    <p class="m-0 text-[13px] text-ink-400">{{ text('shop::returns.how') }}</p>
    <div><x-shop::button>{{ text('shop::returns.submit') }}</x-shop::button></div>
</form>
