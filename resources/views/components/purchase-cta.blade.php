{{-- Floating WhatsApp + delayed purchase popup — dynamic from admin settings --}}
@php
    $brandName = \App\Models\SystemSetting::getAppName();
    $waNumber = \App\Models\SystemSetting::getValue('whatsapp_number', '6281296052010');
    $posPrice = \App\Models\SystemSetting::getValue('pos_price', 'Rp 4.999.000');
    $posFeaturesRaw = \App\Models\SystemSetting::getValue('pos_features', "Full source code — Laravel + Tillora UI + TailwindCSS\n100+ halaman admin Tillora + laporan lengkap\nPOS Kasir, Inventori, Pembelian, Loyalitas lengkap\nPayment gateway dinamis berbasis format API\nCustomer portal, API v1, PSEO directory built-in\nMulti-outlet + Blog + IndexNow SEO\n140+ tabel DB, approval workflow\nLifetime update + 6 bulan support");
    $posFeatures = array_filter(array_map('trim', explode("\n", $posFeaturesRaw)));
    $waMessage = urlencode("Halo, saya tertarik beli source code {$brandName}");
    $waLink = "https://wa.me/{$waNumber}?text={$waMessage}";
@endphp

<div x-data="{
    showPopup: false,
    init() {
        const dismissed = sessionStorage.getItem('posresto_popup_dismissed');
        if (! dismissed) {
            setTimeout(() => this.showPopup = true, 25000);
        }
    },
    dismiss() {
        this.showPopup = false;
        sessionStorage.setItem('posresto_popup_dismissed', '1');
    }
}">

    {{-- Floating WhatsApp button --}}
    <a href="{{ $waLink }}" target="_blank" rel="noopener" aria-label="Chat WhatsApp"
       class="fixed bottom-5 right-5 z-40 inline-flex items-center gap-2 px-4 py-3 bg-[#128C4A] hover:bg-[#0f7640] text-white rounded-full font-semibold text-sm shadow-[0_18px_40px_-18px_rgba(18,140,74,0.9)] transition">
        <x-ti name="brand-whatsapp" class="w-5 h-5" />
        <span class="hidden md:inline">WhatsApp</span>
    </a>

    {{-- Backdrop --}}
    <div x-show="showPopup" x-cloak x-transition.opacity
         @click="dismiss"
         class="fixed inset-0 z-50 bg-ink-900/60 backdrop-blur-sm"></div>

    {{-- Modal --}}
    <div x-show="showPopup" x-cloak
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 pointer-events-none">

        <div class="relative pointer-events-auto w-full max-w-md bg-white rounded-[22px] shadow-[0_32px_80px_-30px_rgba(11,18,32,0.6)] overflow-hidden border border-ink-100">

            <button @click="dismiss" aria-label="Tutup" class="absolute top-3 right-3 z-10 w-9 h-9 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition">&times;</button>

            {{-- Hero --}}
            <div class="relative bg-ink-900 text-white p-7 sm:p-8 overflow-hidden">
                <div class="absolute inset-0 pointer-events-none" style="background: radial-gradient(70% 70% at 100% 0%, rgba(29,78,216,.6), transparent 62%), radial-gradient(45% 60% at 0% 100%, rgba(245,158,11,.15), transparent 60%);"></div>
                <div class="relative">
                    <div class="inline-flex items-center gap-2 px-3 py-1 bg-white/10 border border-white/10 rounded-full text-[11px] font-semibold text-white/80 mb-4">
                        <span class="w-1.5 h-1.5 bg-amber-400 rounded-full"></span>
                        Penawaran 2026
                    </div>
                    <h2 class="pf-title text-white text-2xl sm:text-3xl leading-tight">Butuh {{ $brandName }}?</h2>
                    <p class="text-white/60 text-sm mt-2">Beli source code lengkap. 1&times; bayar, lifetime + 6 bulan support.</p>
                </div>
            </div>

            {{-- Content --}}
            <div class="p-6 space-y-4">
                <ul class="space-y-2 text-sm text-ink-600">
                    @foreach($posFeatures as $feature)
                        <li class="flex items-start gap-2"><span class="text-brand-600 font-bold mt-0.5">&check;</span><span>{{ $feature }}</span></li>
                    @endforeach
                </ul>

                <div class="bg-ink-50 border border-ink-100 rounded-[14px] p-4">
                    <div class="text-[11px] text-ink-400 uppercase tracking-[0.1em] font-bold mb-1">Hubungi langsung</div>
                    <div class="font-mono font-bold text-ink-900">+62 {{ substr($waNumber, 2) }}</div>
                    <div class="text-xs text-ink-400 mt-1">Respon cepat &middot; Demo lengkap &middot; Pricing fleksibel</div>
                </div>

                <a href="{{ $waLink }}" target="_blank" rel="noopener"
                   class="pf-btn pf-btn-primary pf-btn-block min-h-[48px]">
                    Chat WhatsApp sekarang &mdash; {{ $posPrice }}
                </a>

                <a href="/docs" class="block w-full py-2 text-center text-sm text-ink-500 hover:text-brand-600 font-semibold transition">
                    Baca dokumentasi dulu &rarr;
                </a>
            </div>
        </div>
    </div>
</div>
