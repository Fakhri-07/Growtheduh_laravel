{{-- Shown wherever a payment is involved: nothing here moves real money. --}}
<div role="note" {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-xl border border-dashed border-bud/60 bg-[#fff8ec] px-4 py-3 text-sm text-[#6b4f12]']) }}>
    <x-ui-icon name="flask-conical" class="mt-0.5 h-[18px] w-[18px] shrink-0 text-bud" />
    <p><strong class="tracking-wide">SIMULASI PEMBAYARAN — Mode Development.</strong> Tidak ada uang yang ditransfer dan tidak ada data kartu, rekening, atau OTP yang diminta. {{ $slot }}</p>
</div>
