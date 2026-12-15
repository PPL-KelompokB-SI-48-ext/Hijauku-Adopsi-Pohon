<x-filament-panels::page>
    @php
        $citizen = auth()->user();
    @endphp

    <style>
    .m11-page {
        position: relative;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .m11-summary {
        position: absolute;
        top: -57px;
        right: 170px;
        z-index: 5;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .m10-summary {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }

    .m11-tabs {
        display: flex;
        min-height: 42px;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 5px 10px;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        background: white;
    }

    .m11-tab-list {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .m11-tab {
        display: inline-flex;
        min-height: 32px;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 7px 12px;
        border-radius: 7px;
        color: #64748b;
        font-size: 13px;
        font-weight: 500;
        white-space: nowrap;
        transition: background .15s ease;
    }

    .m11-tab svg {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
    }

    .m11-tab:hover {
        background: #f1f5f9;
    }

    .m11-tab-active,
    .m11-tab-active:hover {
        background: #15803d;
        color: white;
    }

    .m11-tab-count {
        display: inline-flex;
        min-width: 18px;
        height: 18px;
        align-items: center;
        justify-content: center;
        padding: 0 5px;
        border-radius: 999px;
        background: #e2e8f0;
        color: #475569;
        font-size: 11px;
        font-weight: 600;
    }

    .m11-tab-active .m11-tab-count {
        background: rgb(255 255 255 / 22%);
        color: white;
    }

    .m11-verification {
        display: flex;
        align-items: center;
        gap: 7px;
        color: #64748b;
        font-size: 12px;
        line-height: 1.4;
        white-space: nowrap;
    }

    .m11-verification svg {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
    }

    .m11-table-card {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .m11-account {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 7px;
        padding: 0 12px;
        color: #64748b;
        font-size: 12px;
        line-height: 1.5;
    }

    .m11-table-content {
        min-width: 0;
        padding: 0;
    }

    .m11-table-content .fi-ta-header-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px !important;
        padding: 8px 10px !important;
    }

    .m11-table-content .fi-ta-header-cell {
        padding: 11px 12px !important;
        font-size: 10px !important;
        font-weight: 600;
        letter-spacing: .035em;
    }

    .m11-table-content .fi-ta-cell {
        padding: 12px 14px !important;
        font-size: 13px !important;
        line-height: 1.5;
    }

    .m11-table-content .fi-ta-cell span,
    .m11-table-content .fi-ta-cell a,
    .m11-table-content .fi-ta-cell p {
        font-size: 13px !important;
    }

    .m11-table-content .fi-ta-cell .fi-badge {
        font-size: 12px !important;
    }

    .m11-table-content .fi-input-wrp,
    .m11-table-content input,
    .m11-table-content select {
        min-height: 40px !important;
        font-size: 12px !important;
    }

    .m11-table-content .fi-ta-content {
        overflow-x: auto;
    }

    .m11-table-content table {
        min-width: 860px;
    }

    .m11-information {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }

    .m11-information-card {
        display: flex;
        min-height: 84px;
        align-items: flex-start;
        gap: 12px;
        padding: 14px 16px;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        background: white;
    }

    .m11-information-icon {
        display: flex;
        width: 32px;
        height: 32px;
        flex: 0 0 32px;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
    }

    .m11-information-icon svg {
        width: 20px;
        height: 20px;
    }

    .m11-information-card h3 {
        margin: 1px 0 5px;
        color: #1f2937;
        font-size: 16px;
        font-weight: 600;
        line-height: 1.35;
    }

    .m11-information-card p {
        margin: 0;
        color: #64748b;
        font-size: 13px;
        line-height: 1.5;
    }

    .dark .m11-tabs,
    .dark .m11-information-card {
        border-color: #374151;
        background: #111827;
    }

    .dark .m11-summary-card strong,
    .dark .m11-information-card h3 {
        color: #f9fafb;
    }

    .dark .m11-information-card p {
        color: #9ca3af;
    }

    @media (max-width: 1023px) {
        .m11-summary {
            position: static;
            justify-content: flex-start;
            flex-wrap: wrap;
        }
    }

    @media (max-width: 767px) {
        .m11-page {
            gap: 14px;
        }

        .m11-summary {
            display: grid;
            grid-template-columns: 1fr;
            width: 100%;
            gap: 8px;
        }

        .m10-summary {
            grid-template-columns: 1fr;
        }

        .m11-tabs {
            align-items: stretch;
            flex-direction: column;
            gap: 10px;
            padding: 10px;
        }

        .m11-tab-list {
            display: grid;
            width: 100%;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }

        .m11-tab {
            min-height: 42px;
            padding: 8px 10px;
            font-size: 12px;
            white-space: normal;
            text-align: center;
        }

        .m11-verification {
            align-items: flex-start;
            white-space: normal;
            font-size: 11px;
        }

        .m11-account {
            justify-content: flex-start;
            padding: 0 8px;
            font-size: 11px;
        }

        .m11-table-content {
            padding: 0;
        }

        .m11-table-content .fi-ta-header-toolbar {
            align-items: stretch;
        }

        .m11-table-content .fi-ta-header-toolbar > * {
            max-width: 100%;
        }

        .m11-information {
            grid-template-columns: 1fr;
            gap: 10px;
        }

        .m11-information-card {
            min-height: 0;
            padding: 14px;
        }
    }

    @media (max-width: 420px) {
        .m11-tab-list {
            grid-template-columns: 1fr;
        }
    }
</style>

    <div class="m11-page">

        @if ($this->activeTab === 'requests')
            <div class="m10-summary" data-testid="m10-summary">
                <x-hijauku.adoption-summary-card
                    label="Total Permohonan"
                    :value="$requestCount.' permohonan'"
                    description="Semua permohonan adopsi yang tercatat."
                    tone="blue"
                >
                    <x-heroicon-o-clipboard-document-check aria-hidden="true" class="h-5 w-5" />
                </x-hijauku.adoption-summary-card>

                <x-hijauku.adoption-summary-card
                    label="Disetujui & Aktif"
                    :value="$activeAgreementCount.' adopsi'"
                    description="Kesepakatan yang sudah diterima dan aktif."
                    tone="green"
                >
                    <x-heroicon-o-check-circle aria-hidden="true" class="h-5 w-5" />
                </x-hijauku.adoption-summary-card>

                <x-hijauku.adoption-summary-card
                    label="Dalam Proses"
                    :value="$submittedRequestCount.' pengajuan'"
                    description="Menunggu keputusan pengelola."
                    tone="amber"
                >
                    <x-heroicon-o-clock aria-hidden="true" class="h-5 w-5" />
                </x-hijauku.adoption-summary-card>
            </div>
        @else
            <div class="m11-summary" data-testid="m11-summary">
                <x-hijauku.adoption-summary-card
                    compact
                    label="Perlu Keputusan"
                    :value="$pendingAgreementCount.' berkas tertunda'"
                    tone="amber"
                >
                    <span class="h-2 w-2 rounded-full bg-orange-600"></span>
                </x-hijauku.adoption-summary-card>

                <x-hijauku.adoption-summary-card
                    compact
                    label="Total Kesepakatan"
                    :value="$agreementCount.' kesepakatan'"
                    tone="blue"
                >
                    <span class="h-2 w-2 rounded-full bg-sky-600"></span>
                </x-hijauku.adoption-summary-card>
            </div>
        @endif

        {{-- Tab horizontal --}}
        <div class="m11-tabs">
            <div class="m11-tab-list">
                <button
                    type="button"
                    wire:click="switchTab('requests')"
                    @class([
                        'm11-tab',
                        'm11-tab-active' => $this->activeTab === 'requests',
                    ])
                >
                    <x-heroicon-o-clipboard-document-check class="h-3.5 w-3.5" />
                    <span>Permohonan Adopsi</span>
                    <span class="m11-tab-count">{{ $requestCount }}</span>
                </button>

                <button
                    type="button"
                    wire:click="switchTab('agreements')"
                    @class([
                        'm11-tab',
                        'm11-tab-active' => $this->activeTab === 'agreements',
                    ])
                >
                    <x-heroicon-o-hand-raised class="h-3.5 w-3.5" />
                    <span>Kesepakatan Adopsi</span>
                    <span class="m11-tab-count">{{ $agreementCount }}</span>
                </button>
            </div>

            @if ($this->activeTab === 'agreements')
                <div class="m11-verification">
                    <x-heroicon-o-information-circle aria-hidden="true" class="h-3.5 w-3.5 text-green-600" />
                    <span>Status kesepakatan mengikuti data yang tercatat di Hijauku.</span>
                </div>
            @endif
        </div>

        @if ($this->acceptanceError)
            <div
                role="alert"
                aria-live="assertive"
                class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-200"
            >
                <strong>Kesepakatan tidak dapat diterima</strong>
                <p class="mt-1">{{ $this->acceptanceError }}</p>
            </div>
        @endif

        {{-- Panel tabel --}}
        <div class="m11-table-card">
            <div class="m11-account">
                <span class="h-1.5 w-1.5 rounded-full {{ filled($citizen?->email_verified_at) ? 'bg-green-600' : 'bg-gray-400' }}"></span>
                <span>{{ $accountLabel }}</span>
            </div>

            <div class="m11-table-content">
                {{ $this->table }}
            </div>
        </div>

        @if ($this->activeTab === 'agreements')
            <div class="m11-information" data-testid="m11-information">

                <div class="m11-information-card">
                    <span class="m11-information-icon bg-green-50 text-green-700 dark:bg-green-950 dark:text-green-400">
                        <x-heroicon-o-hand-raised class="h-4 w-4" />
                    </span>
                    <div>
                        <h3>Bukan Kepemilikan Fisik</h3>
                        <p>
                            Adopsi merupakan komitmen kepedulian lingkungan dan gotong royong warga, bukan kepemilikan aset tanah atau pohon.
                        </p>
                    </div>
                </div>

                <div class="m11-information-card">
                    <span class="m11-information-icon bg-sky-50 text-sky-700 dark:bg-sky-950 dark:text-sky-400">
                        <x-heroicon-o-map-pin class="h-4 w-4" />
                    </span>
                    <div>
                        <h3>Pemantauan & Kunjungan</h3>
                        <p>
                            Untuk kunjungan ke lokasi, ikuti prosedur yang ditetapkan pengelola program.
                        </p>
                    </div>
                </div>

                <div class="m11-information-card">
                    <span class="m11-information-icon bg-indigo-50 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-400">
                        <x-heroicon-o-clipboard-document-check class="h-4 w-4" />
                    </span>
                    <div>
                        <h3>Tanggung Jawab Bersama</h3>
                        <p>
                            Pengadopsi dan pengelola dapat meninjau komitmen perawatan yang tercantum pada kesepakatan.
                        </p>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>