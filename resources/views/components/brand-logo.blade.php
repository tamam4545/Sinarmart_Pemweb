@props([
    'subtitle' => 'Minimarket & POS Terintegrasi',
    'href' => route('home'),
    'compact' => false,
])

<a href="{{ $href }}" {{ $attributes->merge(['class' => 'inline-flex items-center gap-3 group focus:outline-none']) }}>
    <div class="{{ $compact ? 'h-10 w-10' : 'h-12 w-12' }} overflow-hidden rounded-xl bg-white p-0.5 shadow-sm ring-1 ring-emerald-900/10 flex items-center justify-center shrink-0">
        <img
            src="{{ asset('images/logo-sinarmart.png') }}"
            alt="Logo Toko Sinar Mart"
            class="h-full w-full object-contain scale-125 transition-transform group-hover:scale-135"
        >
    </div>
    <div class="leading-tight">
        <span class="block text-base font-extrabold tracking-tight text-slate-900">
            TOKO SINAR MART
        </span>
        @if ($subtitle)
            <span class="block text-[11px] font-medium text-emerald-700">
                {{ $subtitle }}
            </span>
        @endif
    </div>
</a>
