@extends('layouts.public')

@section('title', 'Katalog Produk | SHINDO')
@section('meta_description', 'Katalog lengkap heavy-duty dump truck dan tractor head SHACMAN X3000, F3000, dan H3000. Konfigurasi 6x4 dan 8x4 untuk tambang dan logistik.')

@push('styles')
    <style>
        /* ================= SCROLL ENTRANCE ANIMATIONS ================= */
        .reveal-on-scroll {
            opacity: 0;
            transform: translateY(22px);
            transition: opacity 0.65s cubic-bezier(0.16, 1, 0.3, 1), transform 0.65s cubic-bezier(0.16, 1, 0.3, 1);
            will-change: opacity, transform;
        }

        .reveal-on-scroll.is-revealed {
            opacity: 1;
            transform: translateY(0);
        }

        .reveal-delay-100 { transition-delay: 100ms; }
        .reveal-delay-150 { transition-delay: 150ms; }
        .reveal-delay-200 { transition-delay: 200ms; }
        .reveal-delay-300 { transition-delay: 300ms; }

        @media (prefers-reduced-motion: reduce) {
            .reveal-on-scroll {
                opacity: 1 !important;
                transform: none !important;
                transition: none !important;
            }
        }
    </style>
@endpush

@section('content')
    <!-- ================= BREADCRUMBS (SERIES PRODUK STYLE) ================= -->
    <div class="w-full bg-white border-b border-slate-200">
        <div class="max-w-7xl 2xl:max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 xl:px-12 py-3.5 sm:py-4">
            <div class="flex items-center space-x-2 text-xs font-sans uppercase tracking-wider text-slate-500">
                <a href="{{ url('/') }}" class="hover:text-[#0067b1] transition-colors">Home</a>
                <span class="text-slate-300">/</span>
                <span class="text-[#00163c] font-bold">Produk & Spesifikasi</span>
            </div>
        </div>
    </div>

    <!-- ================= 1. PAGE HEADER (TERANG & BERSIH) ================= -->
    <section class="w-full bg-white py-10 sm:py-14 border-b border-slate-200">
        <div class="max-w-7xl 2xl:max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 xl:px-12">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 reveal-on-scroll">
                <div class="max-w-3xl">
                    <h1 class="text-3xl sm:text-5xl lg:text-6xl font-bold uppercase font-barlow-condensed not-italic text-[#00163c] leading-none tracking-tight">
                        {{ $site->products_page_title ?: 'KATALOG ARMADA TRUK SHACMAN' }}
                    </h1>
                </div>
                <div class="max-w-xl text-slate-600 text-sm sm:text-base leading-relaxed">
                    <p>
                        {{ $site->products_page_subtitle ?: 'Pilihan dump truck dan tractor head bertenaga tinggi untuk sektor pertambangan nikel, batu bara, quarry, serta logistik angkutan berat di seluruh Indonesia.' }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= 2. CATALOG WITH SIDEBAR ================= -->
    <section class="w-full bg-[#f8fafc] py-8 sm:py-12 border-b border-slate-200">
        <div class="max-w-7xl 2xl:max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 xl:px-12">

            <!-- Mobile Filter Toggle Button -->
            <div class="lg:hidden mb-4">
                <button id="mobile-filter-toggle" type="button"
                    class="w-full flex items-center justify-between px-4 py-3 bg-white border border-slate-300 shadow-xs text-xs font-bold uppercase font-sans text-slate-900">
                    <span class="flex items-center space-x-2">
                        <svg class="w-4 h-4 text-[#0067b1]" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                            stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span>Filter Armada Truk</span>
                    </span>
                    <span id="mobile-filter-badge" class="bg-[#0067b1] text-white px-2 py-0.5 text-[11px] font-sans">Semua Unit</span>
                </button>
            </div>

            <div class="flex flex-col lg:flex-row items-start gap-6 lg:gap-8">

                <!-- ================= LEFT FILTER SIDEBAR ================= -->
                <aside id="filter-sidebar" class="hidden lg:block w-full lg:w-64 xl:w-72 flex-shrink-0 space-y-4">

                    <div class="bg-white border border-slate-300 p-5 xl:p-6 shadow-xs">
                        <div class="flex items-center justify-between pb-3.5 border-b border-slate-200">
                            <h2 class="text-base xl:text-lg font-bold font-barlow-condensed uppercase not-italic text-[#00163c] tracking-wider">
                                FILTER
                            </h2>
                            <button id="reset-filters-btn" type="button"
                                class="text-xs sm:text-sm font-sans text-[#0067b1] hover:underline uppercase font-bold">
                                [Reset]
                            </button>
                        </div>

                        <!-- Model Seri Truk (F3000, X3000, H3000) -->
                        <div class="pt-4">
                            <label class="block text-xs sm:text-sm font-bold uppercase font-sans text-slate-800 mb-3 tracking-wide">
                                Seri Truk
                            </label>
                            <div class="space-y-3">
                                <label class="flex items-center space-x-3 cursor-pointer select-none">
                                    <input type="radio" name="filter-series" value="all" {{ ($activeSeri ?? 'all') === 'all' || empty($activeSeri) ? 'checked' : '' }}
                                        class="filter-series-radio w-4 h-4 sm:w-5 sm:h-5 text-[#0067b1] focus:ring-[#0067b1] cursor-pointer">
                                    <span class="font-bold text-slate-900 text-sm sm:text-base">Semua Seri</span>
                                    <span class="text-xs font-bold text-slate-500 bg-slate-100 px-2 py-0.5 border border-slate-200 ml-auto font-sans">({{ $totalProductsCount ?? $products->total() }})</span>
                                </label>
                                @foreach($truckSeries as $series)
                                    @php
                                        $seriesSlug = strtolower($series->name);
                                        $count = $seriesCounts[$series->id] ?? 0;
                                    @endphp
                                    <label class="flex items-center space-x-3 cursor-pointer select-none">
                                        <input type="radio" name="filter-series" value="{{ $seriesSlug }}" {{ ($activeSeri ?? 'all') === $seriesSlug || ($activeSeri ?? 'all') === strtolower($series->key ?? '') ? 'checked' : '' }}
                                            class="filter-series-radio w-4 h-4 sm:w-5 sm:h-5 text-[#0067b1] focus:ring-[#0067b1] cursor-pointer">
                                        <span class="text-sm sm:text-base font-medium text-slate-800">{{ $series->name }} Series</span>
                                        <span class="text-xs font-bold text-slate-500 bg-slate-100 px-2 py-0.5 border border-slate-200 ml-auto font-sans">({{ $count }})</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        @if(isset($productTypes) && $productTypes->isNotEmpty())
                            <!-- Filter Tipe Unit -->
                            <div class="pt-5 mt-5 border-t border-slate-200">
                                <label for="filter-type-select" class="block text-xs sm:text-sm font-bold uppercase font-sans text-slate-800 mb-2.5 tracking-wide">
                                    Tipe / Aplikasi
                                </label>
                                <select id="filter-type-select"
                                    class="w-full border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-800 focus:border-[#0067b1] focus:ring-1 focus:ring-[#0067b1]">
                                    <option value="">Semua Tipe Unit</option>
                                    @foreach($productTypes as $typeOption)
                                        <option value="{{ $typeOption }}" {{ ($activeTipe ?? '') === $typeOption ? 'selected' : '' }}>
                                            {{ $typeOption }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>
                </aside>

                <!-- ================= RIGHT PRODUCTS LIST ================= -->
                <div class="flex-1 w-full">

                    <!-- Top Header Bar + Quick Search -->
                    <div class="bg-[#0067b1] text-white px-4 sm:px-5 py-3 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
                        <h2 class="text-sm sm:text-base font-bold font-barlow-condensed uppercase not-italic tracking-wider flex items-center space-x-2">
                            <span>KATALOG UNIT ({{ $products->total() }})</span>
                        </h2>
                        <form action="{{ route('produk') }}" method="GET" class="flex items-center w-full sm:w-auto">
                            @if(($activeSeri ?? 'all') !== 'all')
                                <input type="hidden" name="seri" value="{{ $activeSeri }}">
                            @endif
                            @if(!empty($activeTipe))
                                <input type="hidden" name="tipe" value="{{ $activeTipe }}">
                            @endif
                            <input type="text" name="q" value="{{ $searchQuery ?? '' }}" placeholder="Cari unit, HP, atau tonase..."
                                class="w-full sm:w-56 px-3 py-1.5 text-xs sm:text-sm bg-white text-slate-900 placeholder-slate-400 border-0 focus:outline-none">
                            <button type="submit"
                                class="px-3 py-1.5 bg-[#00163c] hover:bg-slate-900 text-white text-xs font-bold uppercase font-barlow-condensed tracking-wider cursor-pointer">
                                Cari
                            </button>
                        </form>
                    </div>

                    <!-- Products Grid -->
                    <div id="products-grid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 sm:gap-7">
                        @forelse($products as $product)
                            @php
                                $seriesKey = strtolower($product->truckSeries?->name ?? 'other');
                                $typeKey = strtolower($product->type ?? '');
                                $driveKey = strtolower($product->drive ?? '');
                                $cleanDrive = $product->drive ? explode(' ', $product->drive)[0] : '6X4';
                                $seriesName = $product->truckSeries?->name ?? 'SHACMAN';
                                $quoteText = 'Halo PT SHINDO, saya tertarik meminta penawaran harga resmi (Quotation) untuk unit: ' . $product->name . ' (' . ($product->drive ?? '6x4') . ').';
                                $waPhone = preg_replace('/[^0-9]/', '', $site->whatsapp ?: '6282128889556');
                                if (str_starts_with($waPhone, '0')) {
                                    $waPhone = '62' . substr($waPhone, 1);
                                }
                            @endphp
                            <div class="product-item relative bg-white border border-slate-200 hover:border-[#0067b1] shadow-xs hover:shadow-xl transition-all duration-300 p-5 sm:p-6 flex flex-col justify-between group overflow-hidden"
                                data-series="{{ $seriesKey }}" data-type="{{ $typeKey }}" data-drive="{{ $driveKey }}">

                                <div>
                                    <!-- Visual Stage -->
                                    <a href="{{ route('produk.detail', $product->slug) }}"
                                        class="w-full aspect-[4/3] flex items-center justify-center p-3 sm:p-4 mb-4 bg-slate-50/70 border border-slate-100 overflow-hidden">
                                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}"
                                            class="w-full h-full object-contain group-hover:scale-108 transition-transform duration-300 drop-shadow-md select-none pointer-events-none">
                                    </a>

                                    <!-- Model Info -->
                                    <div class="text-left min-w-0">
                                        @if(!empty($product->type))
                                            <span class="block text-[11px] font-bold uppercase tracking-wider text-[#0067b1] mb-1">
                                                {{ $product->type }}
                                            </span>
                                        @endif
                                        <h3 class="text-lg sm:text-xl font-bold font-barlow-condensed uppercase not-italic text-slate-900 group-hover:text-[#0067b1] transition-colors leading-tight line-clamp-2">
                                            <a href="{{ route('produk.detail', $product->slug) }}">{{ $product->name }}</a>
                                        </h3>
                                        <p class="text-xs sm:text-sm font-medium text-slate-500 font-sans mt-1.5">
                                            Chassis {{ strtoupper($cleanDrive) }}@if(!empty($product->power_label)) • {{ $product->power_label }}@endif @if(!empty($product->capacity)) • {{ $product->capacity }}@endif
                                        </p>
                                    </div>
                                </div>

                                <!-- Bottom Action Bar -->
                                <div class="grid grid-cols-2 gap-3 mt-6 pt-4 border-t border-slate-100">
                                    <a href="{{ route('produk.detail', $product->slug) }}"
                                        class="flex items-center justify-center py-2.5 sm:py-3 px-3 bg-[#0067b1] hover:bg-[#00528e] text-white font-bold text-xs sm:text-sm uppercase font-barlow-condensed not-italic tracking-wider transition-colors text-center shadow-xs">
                                        Detail Unit
                                    </a>

                                    <a href="https://wa.me/{{ $waPhone }}?text={{ urlencode($quoteText) }}" target="_blank"
                                        rel="noopener noreferrer" title="Chat WhatsApp PT SHINDO"
                                        class="flex items-center justify-center py-2.5 sm:py-3 px-3 bg-white hover:bg-slate-50 text-[#0067b1] hover:text-[#004880] border border-slate-300 hover:border-[#0067b1] font-bold text-xs sm:text-sm uppercase font-barlow-condensed not-italic tracking-wider transition-colors text-center shadow-xs">
                                        Chat WhatsApp
                                    </a>
                                </div>
                            </div>
                        @empty
                            <div class="col-span-full bg-white border border-slate-300 p-10 text-center space-y-3">
                                <p class="text-slate-500 font-sans text-xs">Unit truk belum tersedia untuk filter saat ini.</p>
                                @if(($activeSeri ?? 'all') !== 'all')
                                    <a href="{{ route('produk') }}"
                                        class="inline-block px-5 py-2.5 bg-[#0067b1] text-white font-bold text-xs uppercase font-barlow-condensed not-italic tracking-wider">
                                        Reset Semua Filter
                                    </a>
                                @endif
                            </div>
                        @endforelse
                    </div>

                    <!-- Pagination -->
                    @if(method_exists($products, 'hasPages') && $products->hasPages())
                        <div class="mt-10">
                            {{ $products->links('partials.pagination', ['itemLabel' => 'unit']) }}
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </section>

    <!-- ================= CINEMATIC ARMADA SHOWCASE BANNER ================= -->
    <section class="relative w-full overflow-hidden bg-[#070e1e] border-t border-slate-800">
        <img src="{{ asset('images/series/pro_detail08_1.jpg') }}" alt="Armada Truk SHACMAN PT SHINDO"
            class="w-full h-auto block select-none pointer-events-none">
    </section>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Scroll Entrance Animation
            const revealElements = document.querySelectorAll('.reveal-on-scroll');
            if ('IntersectionObserver' in window) {
                const revealObserver = new IntersectionObserver((entries, observer) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-revealed');
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.1, rootMargin: '0px 0px -30px 0px' });
                revealElements.forEach(el => revealObserver.observe(el));
            } else {
                revealElements.forEach(el => el.classList.add('is-revealed'));
            }

            // Mobile Filter Drawer Toggle
            const mobileFilterToggle = document.getElementById('mobile-filter-toggle');
            const filterSidebar = document.getElementById('filter-sidebar');
            if (mobileFilterToggle && filterSidebar) {
                mobileFilterToggle.addEventListener('click', function () {
                    filterSidebar.classList.toggle('hidden');
                });
            }

            // Server-Synced Filter Logic (Seri + Tipe + Search + Pagination)
            const seriesRadios = document.querySelectorAll('.filter-series-radio');
            const typeSelect = document.getElementById('filter-type-select');
            const resetBtn = document.getElementById('reset-filters-btn');
            const mobileBadge = document.getElementById('mobile-filter-badge');
            const baseProdukUrl = '{{ route('produk') }}';

            if (mobileBadge) {
                const activeSeri = '{{ $activeSeri ?? 'all' }}';
                mobileBadge.textContent = activeSeri === 'all' ? 'Semua Unit' : '{{ $products->total() }} Unit';
            }

            function buildProdukUrl(seriVal, tipeVal) {
                const params = new URLSearchParams(window.location.search);
                params.delete('page');
                if (seriVal && seriVal !== 'all') {
                    params.set('seri', seriVal);
                } else {
                    params.delete('seri');
                }
                if (tipeVal) {
                    params.set('tipe', tipeVal);
                } else {
                    params.delete('tipe');
                }
                const qs = params.toString();
                return qs ? `${baseProdukUrl}?${qs}` : baseProdukUrl;
            }

            seriesRadios.forEach(rb => {
                rb.addEventListener('change', function () {
                    const selected = (this.value || 'all').toLowerCase();
                    const tipeVal = typeSelect ? typeSelect.value : '';
                    window.location.href = buildProdukUrl(selected, tipeVal);
                });
            });

            if (typeSelect) {
                typeSelect.addEventListener('change', function () {
                    const checkedRadio = document.querySelector('.filter-series-radio:checked');
                    const seriVal = checkedRadio ? checkedRadio.value.toLowerCase() : 'all';
                    window.location.href = buildProdukUrl(seriVal, this.value);
                });
            }

            if (resetBtn) {
                resetBtn.addEventListener('click', () => {
                    window.location.href = baseProdukUrl;
                });
            }
        });
    </script>
@endpush
