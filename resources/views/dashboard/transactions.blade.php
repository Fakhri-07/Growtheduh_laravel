<x-layouts.site title="Transaksi saya" :noindex="true">
    <x-dashboard-header eyebrow="Dashboard Pasien" title="Transaksi saya" description="Riwayat pembelian membership dan sesi konseling Anda." />

    <section class="py-10 sm:py-14">
        <div class="container-page space-y-6">
            <a href="{{ route('patient.dashboard') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand hover:text-brand-dark">
                <x-ui-icon name="arrow-left" class="h-4 w-4" /> Kembali ke dashboard
            </a>
            <x-simulation-banner>Semua transaksi pada tahap ini adalah simulasi.</x-simulation-banner>

            <form method="get" class="card flex flex-wrap items-end gap-3 p-4">
                <div>
                    <label for="jenis" class="label">Jenis</label>
                    <select id="jenis" name="jenis" class="input">
                        <option value="">Semua</option>
                        @foreach (\App\Enums\Payments\TransactionType::cases() as $t)
                            <option value="{{ $t->value }}" @selected(($filters['jenis'] ?? null) === $t->value)>{{ $t->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="label">Status</label>
                    <select id="status" name="status" class="input">
                        <option value="">Semua</option>
                        @foreach (\App\Enums\Payments\TransactionStatus::cases() as $s)
                            <option value="{{ $s->value }}" @selected(($filters['status'] ?? null) === $s->value)>{{ $s->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn-outline">Terapkan</button>
            </form>

            @if ($transactions->isEmpty())
                <x-empty-state icon="receipt" title="Belum ada transaksi" description="Pembelian membership dan booking konseling akan tercatat di sini." />
            @else
                <div class="card overflow-x-auto">
                    <table class="w-full min-w-[42rem] text-left text-sm">
                        <thead class="border-b border-line bg-canvas text-xs tracking-wide text-muted uppercase">
                            <tr><th class="px-4 py-3">Transaksi</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Item</th><th class="px-4 py-3 text-right">Jumlah</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($transactions as $tx)
                                <tr>
                                    <td class="px-4 py-3"><span class="font-medium text-ink">{{ $tx->reference }}</span><span class="block text-xs text-muted">{{ $tx->created_at->translatedFormat('j M Y H:i') }}</span></td>
                                    <td class="px-4 py-3 text-ink/80">{{ $tx->type->label() }}</td>
                                    <td class="px-4 py-3 text-ink/80">{{ $tx->description }}<span class="block text-xs text-muted">{{ $tx->paymentMethodLabel() }}</span></td>
                                    <td class="px-4 py-3 text-right font-semibold text-ink">{{ $tx->money('total') }}</td>
                                    <td class="px-4 py-3"><x-status-pill :color="$tx->status->color()" :label="$tx->status->label()" /></td>
                                    <td class="px-4 py-3 text-right"><a href="{{ route('patient.payments.show', $tx) }}" class="font-medium text-brand hover:underline">Detail</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @include('partials.pagination', ['paginator' => $transactions])
            @endif
        </div>
    </section>
</x-layouts.site>
