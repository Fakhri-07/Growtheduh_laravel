@if ($settings->emergency_info)
    <aside data-reveal aria-labelledby="info-darurat" class="flex gap-4 rounded-2xl border border-[#f3d9b1] bg-[#fff8ec] p-5 sm:p-6">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-bud"><x-ui-icon name="life-buoy" class="h-5 w-5" /></div>
        <div>
            <h2 id="info-darurat" class="text-sm font-semibold text-ink">Informasi Darurat</h2>
            <p class="mt-1 text-sm leading-relaxed text-ink/75">{{ $settings->emergency_info }}</p>
        </div>
    </aside>
@endif
