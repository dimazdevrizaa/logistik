<div>
    <div class="container-fluid p-0 cluster-expenses-page">
        <div class="card border-0 shadow-sm rounded-4 mb-4 bg-body-tertiary">
            <div class="card-body p-4 p-md-5 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-4">
                <div>
                    @if (auth()->user()->canAccessAllClusters() || count(auth()->user()->assignedClusterIds()) > 1)
                    <a href="{{ request('from') === 'costs' || ! auth()->user()->canAccessAllClusters() ? route('logistik.cluster-costs') : route('logistik.clusters') }}" wire:navigate class="back-link mb-3">
                        <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 .708.708L2.707 8.5H14.5A.5.5 0 0 0 15 8"/></svg>
                        {{ request('from') === 'costs' || ! auth()->user()->canAccessAllClusters() ? 'Kembali ke Biaya Cluster' : 'Kembali ke Cluster' }}
                    </a>
                    @endif
                    <h1 class="display-5 fw-black text-body mb-2 font-outfit">{{ $cluster->name }}</h1>
                    <p class="text-secondary mb-0">Ringkasan biaya material rumah, sewa alat, dan jasa vendor dalam cluster.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" wire:click="exportExcel" class="btn btn-success fw-semibold text-nowrap">Ekspor Excel</button>
                </div>
            </div>
        </div>

        @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
        @error('parent_expense_id') <div class="alert alert-warning" role="alert">{{ $message }}</div> @enderror
        @error('loss') <div class="alert alert-danger" role="alert">{{ $message }}</div> @enderror

        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-5 g-3 mb-3">
            <div class="col">
                <div class="card border-0 shadow-sm rounded-4 p-3 p-xxl-4 bg-body-tertiary h-100 d-flex flex-column justify-content-between">
                    <div class="small text-secondary text-uppercase fw-bold mb-2">Total Biaya Rumah</div>
                    <div>
                        <div class="fs-5 fw-black font-mono text-success text-nowrap">Rp {{ number_format($houseSubtotal, 0, ',', '.') }}</div>
                        <div class="small text-secondary mt-2">Material yang sudah dipakai unit</div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card border-0 shadow-sm rounded-4 p-3 p-xxl-4 bg-body-tertiary h-100 d-flex flex-column justify-content-between">
                    <div class="small text-secondary text-uppercase fw-bold mb-2">Total Biaya Pekerjaan Umum</div>
                    <div>
                        <div class="fs-5 fw-black font-mono text-success text-nowrap">Rp {{ number_format($publicWorkSubtotal, 0, ',', '.') }}</div>
                        <div class="small text-secondary mt-2">Material jalan, drainase, &amp; fasilitas</div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card border-0 shadow-sm rounded-4 p-3 p-xxl-4 bg-body-tertiary h-100 d-flex flex-column justify-content-between">
                    <div class="small text-secondary text-uppercase fw-bold mb-2">Total Sewa Jasa Vendor</div>
                    <div>
                        <div class="fs-5 fw-black font-mono text-success text-nowrap">Rp {{ number_format($vendorServiceSubtotal, 0, ',', '.') }}</div>
                        <div class="small text-secondary mt-2">Pekerjaan jasa vendor di cluster</div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card border-0 shadow-sm rounded-4 p-3 p-xxl-4 bg-body-tertiary h-100 d-flex flex-column justify-content-between">
                    <div class="small text-secondary text-uppercase fw-bold mb-2">Total Sewa Alat Vendor</div>
                    <div>
                        <div class="fs-5 fw-black font-mono text-success text-nowrap">Rp {{ number_format($vendorRentalSubtotal, 0, ',', '.') }}</div>
                        <div class="small text-secondary mt-2">Penyewaan alat di cluster</div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card border-0 shadow-sm rounded-4 p-3 p-xxl-4 bg-body-tertiary h-100 d-flex flex-column justify-content-between">
                    <div class="small text-secondary text-uppercase fw-bold mb-2">Kerugian Material</div>
                    <div>
                        <div class="fs-5 fw-black font-mono text-danger text-nowrap">Rp {{ number_format($materialLossSubtotal, 0, ',', '.') }}</div>
                        <div class="small text-secondary mt-2">Material hilang (batch termahal per material)</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="card border-0 border-start border-4 border-success shadow-sm rounded-4 p-4 mb-4 bg-body-tertiary">
            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
                <div>
                    <div class="small text-secondary text-uppercase fw-bold">Total Keseluruhan</div>
                    <div class="small text-secondary mt-1">Biaya rumah + pekerjaan umum + jasa vendor + sewa alat vendor + kerugian material</div>
                </div>
                <div class="fs-3 fw-black font-mono text-success">Rp {{ number_format($clusterTotal, 0, ',', '.') }}</div>
            </div>
        </div>

        <fieldset class="cluster-expense-table-switch card border-0 shadow-sm rounded-4 p-4 bg-body-tertiary mb-4">
            <legend class="visually-hidden">Pilih jenis biaya cluster</legend>
            <span class="small text-secondary">Tampilkan</span>
            <input type="radio" class="btn-check" name="cluster-expense-table" id="cluster-expense-show-houses" autocomplete="off" @checked($activeSection === 'houses') x-on:change="$wire.set('activeSection', 'houses', false)">
            <label class="house-log-filter-button" for="cluster-expense-show-houses">
                <svg width="16" height="16" fill="currentColor" aria-hidden="true"><use href="#i-houses"/></svg>
                <span>Rumah dalam cluster</span>
                <span class="house-log-filter-count">{{ $houses->total() }}</span>
            </label>
            <input type="radio" class="btn-check" name="cluster-expense-table" id="cluster-expense-show-public-works" autocomplete="off" @checked($activeSection === 'public_works') x-on:change="$wire.set('activeSection', 'public_works', false)">
            <label class="house-log-filter-button" for="cluster-expense-show-public-works">
                <svg width="16" height="16" fill="currentColor" aria-hidden="true"><use href="#i-wrench"/></svg>
                <span>Pekerjaan umum</span>
                <span class="house-log-filter-count">{{ $publicWorks->count() }}</span>
            </label>
            <input type="radio" class="btn-check" name="cluster-expense-table" id="cluster-expense-show-rentals" autocomplete="off" @checked($activeSection === 'rentals') x-on:change="$wire.set('activeSection', 'rentals', false)">
            <label class="house-log-filter-button" for="cluster-expense-show-rentals">
                <svg width="16" height="16" fill="currentColor" aria-hidden="true"><use href="#i-truck"/></svg>
                <span>Sewa alat vendor</span>
                <span class="house-log-filter-count">{{ $rentalRows->count() }}</span>
            </label>
            <input type="radio" class="btn-check" name="cluster-expense-table" id="cluster-expense-show-vendor-services" autocomplete="off" @checked($activeSection === 'vendor_services') x-on:change="$wire.set('activeSection', 'vendor_services', false)">
            <label class="house-log-filter-button" for="cluster-expense-show-vendor-services">
                <svg width="16" height="16" fill="currentColor" aria-hidden="true"><use href="#i-journal-text"/></svg>
                <span>Jasa vendor</span>
                <span class="house-log-filter-count">{{ $vendorServiceRows->count() }}</span>
            </label>
            <input type="radio" class="btn-check" name="cluster-expense-table" id="cluster-expense-show-losses" autocomplete="off" @checked($activeSection === 'losses') x-on:change="$wire.set('activeSection', 'losses', false)">
            <label class="house-log-filter-button" for="cluster-expense-show-losses">
                <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5m.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2"/></svg>
                <span>Kerugian material</span>
                <span class="house-log-filter-count">{{ $materialLossRows->count() }}</span>
            </label>

            <div class="cluster-expense-table-panels">
                <div class="cluster-house-table-panel">
                    <div class="cluster-house-panel-heading">
                        <h2 class="h4 fw-bold mb-0 font-outfit">Rincian biaya rumah</h2>
                        <div class="cluster-house-search">
                            <input type="search" wire:model.live.debounce.300ms="search" aria-label="Cari rumah, kode, atau tipe" placeholder="Cari rumah, kode, atau tipe..." class="form-control" autocomplete="off" />
                        </div>
                    </div>
                    <div class="cluster-house-filter-panel">
                        <div class="cluster-house-filter-controls">
                                    <select id="cluster-house-filter-status" aria-label="Filter status rumah" wire:model.live="filterStatus" class="form-select">
                                        <option value="">Semua Status</option>
                                        <option value="perencanaan">Perencanaan</option>
                                        <option value="pembangunan">Pembangunan</option>
                                        <option value="selesai">Selesai</option>
                                    </select>
                                    <select id="cluster-house-filter-year" aria-label="Filter tahun biaya" wire:model.live="filterYear" class="form-select font-mono fw-bold">
                                        @foreach ($years as $year)
                                            <option value="{{ $year }}">Tahun {{ $year }}</option>
                                        @endforeach
                                    </select>
                                    @if ($search || $filterStatus || (int) $filterYear !== now()->year)
                                        <button type="button" wire:click="resetFilters" class="btn btn-link text-secondary text-decoration-none btn-sm text-nowrap">Reset Filter</button>
                                    @endif
                        </div>
                            <div class="text-secondary small font-mono">
                                Menampilkan rincian biaya: <span class="badge bg-success-subtle text-success border border-success-subtle fw-bold">Tahun {{ $selectedYear }}</span>
                            </div>
                    </div>

                    <div class="cluster-house-table-surface data-table-card mb-3">
                        <div wire:loading.delay class="data-table-status" role="status">Memuat biaya rumah...</div>
                        <div wire:offline class="data-table-status is-error" role="alert">Koneksi terputus. Data mungkin tidak terbaru.</div>
                        <div class="table-responsive data-table-scroll house-cost-table-scroll" tabindex="0" role="region" aria-label="Rincian biaya rumah dalam cluster">
                            <table class="table table-bordered table-hover table-sm align-middle mb-0 text-nowrap data-table data-table--sticky-identity house-cost-table matrix-report-table">
                                <thead class="text-uppercase small font-geist border-bottom">
                                    <tr class="bg-body-tertiary">
                                        <th class="text-center text-secondary py-3" style="width: 45px;">No.</th>
                                        <x-sortable-th field="code" :sort="$sort" class="text-secondary py-3 data-key-code">Kode</x-sortable-th>
                                        <x-sortable-th field="name" :sort="$sort" class="text-secondary py-3 data-key-name">Rumah</x-sortable-th>
                                        <th class="text-secondary py-3">Cluster</th>
                                        <x-sortable-th field="type" :sort="$sort" class="text-secondary py-3">Tipe</x-sortable-th>
                                        <x-sortable-th field="mandor" :sort="$sort" class="text-secondary py-3">Mandor</x-sortable-th>
                                        <x-sortable-th field="status" :sort="$sort" class="text-secondary py-3 text-center">Status</x-sortable-th>
                                        <x-sortable-th field="progress" :sort="$sort" class="text-success py-3 text-center matrix-head-progress" style="min-width: 105px;">Bobot Fisik</x-sortable-th>
                                        <x-sortable-th field="material_progress" :sort="$sort" class="text-success py-3 text-center matrix-head-progress" style="min-width: 105px;">Bobot Bahan</x-sortable-th>
                                        @php
                                            $monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                                        @endphp
                                        @foreach ($monthNames as $monthIndex => $monthName)
                                            <x-sortable-th :field="'month_' . ($monthIndex + 1)" :sort="$sort" class="text-end text-warning font-mono py-3 data-number matrix-head-period" style="min-width: 95px;">{{ $monthName }}</x-sortable-th>
                                        @endforeach
                                        <x-sortable-th field="year_total" :sort="$sort" class="text-end text-success font-mono fw-bold py-3 data-number matrix-head-total" style="min-width: 125px;">Total {{ $selectedYear }}</x-sortable-th>
                                        <x-sortable-th field="all_time" :sort="$sort" class="text-end text-warning font-mono fw-bold py-3 data-number" style="min-width: 130px;">Total Keseluruhan</x-sortable-th>
                                        <th class="text-end text-secondary py-3" style="width: 80px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if ($houses->isEmpty())
                                        <tr><td colspan="24" class="house-cost-empty text-center py-5 text-secondary">{{ $search || $filterStatus ? 'Tidak ada rumah yang cocok dengan filter.' : 'Belum ada rumah di cluster ini.' }}</td></tr>
                                    @else
                                    @foreach ($houses as $house)
                                        @php
                                            $totalAllTime = (float) ($house->material_usages_sum_total_cost ?? 0);
                                            $statusClasses = ['perencanaan' => 'bg-warning-subtle text-warning', 'pembangunan' => 'bg-primary-subtle text-primary', 'selesai' => 'bg-success-subtle text-success'];
                                            $yearTotal = 0;
                                            for ($month = 1; $month <= 12; $month++) {
                                                $yearTotal += (float) ($house->{'month_' . $month . '_cost'} ?? 0);
                                            }
                                            $bobotRumah = $house->bobot_rumah;
                                            $bobotBahan = $house->bobot_bahan;
                                            $isOverBudget = $bobotBahan !== null && $bobotBahan > 100;
                                        @endphp
                                        <tr wire:key="cluster-house-cost-{{ $house->id }}">
                                            <td data-label="No." class="text-center text-secondary small">{{ $houses->firstItem() + $loop->index }}</td>
                                            <td data-label="Kode" class="font-mono text-secondary small data-key-code" title="{{ $house->house_code ?? 'Kode tidak tersedia' }}"><span class="house-cost-cell-value">{{ $house->house_code ?? '-' }}</span></td>
                                            <td data-label="Rumah" class="fw-bold text-body data-key-name" title="{{ $house->name }}"><span class="house-cost-cell-value">{{ $house->name }}</span></td>
                                            <td data-label="Cluster" class="text-secondary small"><span class="house-cost-cell-value">{{ $house->cluster?->name ?? 'Tanpa Cluster' }}</span></td>
                                            <td data-label="Tipe" class="text-secondary small"><span class="house-cost-cell-value">{{ $house->type ?: '-' }}</span></td>
                                            <td data-label="Mandor" class="text-secondary small data-cell-truncate" title="{{ $house->mandor_name ?? '-' }}"><span class="house-cost-cell-value">{{ $house->mandor_name ?: '-' }}</span></td>
                                            <td data-label="Status" class="text-center"><span class="badge {{ $statusClasses[$house->status] ?? 'bg-secondary-subtle text-secondary' }}">{{ ucfirst($house->status) }}</span></td>
                                            <td data-label="Bobot Fisik" class="text-center font-mono fw-bold {{ $bobotRumah >= 100 ? 'text-success' : ($bobotRumah > 0 ? 'text-info' : 'text-secondary') }}">
                                                {{ number_format($bobotRumah, 1, ',', '.') }}%
                                            </td>
                                            <td data-label="Bobot Bahan" class="text-center font-mono fw-bold {{ $bobotBahan === null ? 'text-secondary opacity-50' : ($isOverBudget ? 'text-danger' : 'text-success') }}">
                                                {{ $bobotBahan !== null ? number_format($bobotBahan, 1, ',', '.').'%' : '-' }}
                                            </td>
                                            @for ($month = 1; $month <= 12; $month++)
                                                @php
                                                    $monthCost = (float) ($house->{'month_' . $month . '_cost'} ?? 0);
                                                @endphp
                                                <td data-label="{{ $monthNames[$month - 1] }}" class="house-cost-month text-end font-mono data-number {{ $monthCost > 0 ? 'text-body fw-semibold' : 'text-secondary opacity-50 is-zero-month' }}">{{ $monthCost > 0 ? 'Rp '.number_format($monthCost, 0, ',', '.') : '-' }}</td>
                                            @endfor
                                            <td data-label="Total {{ $selectedYear }}" class="text-end font-mono fw-bold text-success matrix-cell-total data-number">{{ $yearTotal > 0 ? 'Rp '.number_format($yearTotal, 0, ',', '.') : '-' }}</td>
                                            <td data-label="Total keseluruhan" class="text-end font-mono fw-bold text-warning data-number">{{ $totalAllTime > 0 ? 'Rp '.number_format($totalAllTime, 0, ',', '.') : '-' }}</td>
                                            <td data-label="Aksi" class="text-end"><a href="{{ route(auth()->user()->canAccessAllClusters() ? 'admin.house-costs.detail' : 'logistik.house-costs.detail', $house) }}" wire:navigate class="btn log-row-action log-row-action--edit">Detail</a></td>
                                        </tr>
                                    @endforeach
                                    @endif
                                </tbody>
                                @if ($houses->total() > 0)
                                    <tfoot class="border-top border-2 matrix-report-foot">
                                        <tr class="align-middle fw-black">
                                            <td></td>
                                            <td class="data-key-code"></td>
                                            <td class="data-key-name text-uppercase font-outfit text-success">Total Biaya Rumah ({{ $selectedYear }}):</td>
                                            <td colspan="6"></td>
                                            @php
                                                $yearClusterTotal = 0;
                                            @endphp
                                            @for ($month = 1; $month <= 12; $month++)
                                                @php
                                                    $monthTotal = $monthlyTotals[$month] ?? 0;
                                                    $yearClusterTotal += $monthTotal;
                                                @endphp
                                                <td class="text-end font-mono py-3 data-number {{ $monthTotal > 0 ? 'text-success' : 'text-secondary opacity-50' }}">{{ $monthTotal > 0 ? 'Rp '.number_format($monthTotal, 0, ',', '.') : '-' }}</td>
                                            @endfor
                                            <td class="text-end font-mono text-success fw-black py-3 matrix-cell-grand data-number">Rp {{ number_format($yearClusterTotal, 0, ',', '.') }}</td>
                                            <td class="text-end font-mono text-warning fw-black py-3 data-number">Rp {{ number_format($houseSubtotal, 0, ',', '.') }}</td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                        @php
                            $mobileYearTotal = array_sum($monthlyTotals);
                        @endphp
                        <div class="house-cost-mobile-total d-none" aria-label="Ringkasan biaya cluster">
                            <span>Total {{ $selectedYear }}</span>
                            <strong class="font-mono text-success">Rp {{ number_format($mobileYearTotal, 0, ',', '.') }}</strong>
                            <span>Total keseluruhan</span>
                            <strong class="font-mono text-warning">Rp {{ number_format($houseSubtotal, 0, ',', '.') }}</strong>
                        </div>
                    </div>
                    <div class="mt-3">{{ $houses->links('vendor.livewire.bootstrap') }}</div>
                </div>

                <div class="cluster-public-work-table-panel">
                    <div class="cluster-expense-panel-heading mb-3">
                        <h2 class="h4 fw-bold mb-2 font-outfit">Pekerjaan umum dalam cluster</h2>
                        <p class="small text-secondary mb-0">Rincian biaya pemakaian material untuk fasilitas umum (jalan, drainase, gerbang, dan lainnya) yang dibebankan ke cluster ini.</p>
                    </div>
                    <div class="table-responsive cluster-expense-table-scroll" tabindex="0" role="region" aria-label="Daftar pekerjaan umum dalam cluster">
                        <table class="table table-hover align-middle mb-0 cluster-expense-table">
                            <thead class="table-light text-uppercase small font-geist">
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama pekerjaan</th>
                                    <th>Status</th>
                                    <th>Mulai</th>
                                    <th class="text-end">Total biaya material</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($publicWorks as $pw)
                                    @php
                                        $pwStatusClasses = ['perencanaan' => 'bg-warning-subtle text-warning', 'pembangunan' => 'bg-primary-subtle text-primary', 'selesai' => 'bg-success-subtle text-success'];
                                    @endphp
                                    <tr wire:key="cluster-public-work-{{ $pw->id }}">
                                        <td data-label="Kode"><span class="cluster-expense-cell-value font-mono small text-secondary">{{ $pw->house_code ?? '-' }}</span></td>
                                        <td data-label="Nama pekerjaan"><span class="cluster-expense-cell-value fw-semibold">{{ $pw->name }}</span></td>
                                        <td data-label="Status"><span class="cluster-expense-cell-value"><span class="badge {{ $pwStatusClasses[$pw->status] ?? 'bg-secondary-subtle text-secondary' }}">{{ ucfirst($pw->status) }}</span></span></td>
                                        <td data-label="Mulai"><span class="cluster-expense-cell-value small text-secondary">{{ $pw->start_date?->format('d/m/Y') ?? '-' }}</span></td>
                                        <td data-label="Total biaya material" class="text-end"><span class="cluster-expense-cell-value font-mono fw-bold text-success">Rp {{ number_format((float) ($pw->material_usages_sum_total_cost ?? 0), 0, ',', '.') }}</span></td>
                                        <td data-label="Aksi" class="text-end"><a href="{{ route(auth()->user()->canAccessAllClusters() ? 'admin.house-costs.detail' : 'logistik.house-costs.detail', $pw) }}" wire:navigate class="btn log-row-action log-row-action--edit">Detail</a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="cluster-expense-empty text-center py-5 text-secondary">Belum ada pekerjaan umum untuk cluster ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="cluster-rental-table-panel">
                    <div class="cluster-expense-panel-heading mb-3">
                        <h2 class="h4 fw-bold mb-2 font-outfit">Sewa alat vendor</h2>
                        <p class="small text-secondary mb-0">Nilai dan jumlah unit yang tercantum adalah total transaksi sewa. Jika satu transaksi mencakup beberapa rumah, transaksi tampil di setiap rumah tetapi hanya dihitung sekali pada total cluster.</p>
                    </div>
                    <div class="table-responsive cluster-expense-table-scroll" tabindex="0" role="region" aria-label="Daftar sewa alat vendor per rumah">
                            <table class="table table-hover align-middle mb-0 cluster-expense-table">
                                <thead class="table-light text-uppercase small font-geist"><tr><th>Rumah</th><th>Penyewaan alat</th><th>Vendor</th><th>Periode</th><th>Unit (transaksi)</th><th class="text-end">Nilai sewa (transaksi)</th><th>Status &amp; aksi</th></tr></thead>
                                <tbody>
                                @forelse($rentalRows as $row)
                                    @php
                                        $expense = $row['expense'];
                                    @endphp
                                    <tr wire:key="{{ $row['key'] }}">
                                        <td data-label="Rumah"><span class="cluster-expense-cell-value fw-semibold">{{ $row['house'] }}</span></td>
                                        <td data-label="Penyewaan alat"><span class="cluster-expense-cell-value fw-semibold">{{ $expense->description }} @if($expense->type === 'rental_extension') <span class="d-block small text-secondary">Perpanjangan sewa</span> @endif @if($expense->houses->count() > 1) <span class="d-block small text-secondary">Satu transaksi untuk {{ $expense->houses->count() }} rumah</span> @endif @if($expense->bill_image) <a class="d-block small text-success" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($expense->bill_image) }}" target="_blank" rel="noopener">Lihat bukti</a> @endif</span></td>
                                        <td data-label="Vendor"><span class="cluster-expense-cell-value text-secondary">{{ $expense->vendor ?: '-' }}</span></td>
                                        <td data-label="Periode"><span class="cluster-expense-cell-value small text-secondary">{{ $expense->start_date?->format('d/m/Y') ?: '-' }} @if($expense->due_date) sampai {{ $expense->due_date->format('d/m/Y') }} @endif</span></td>
                                        <td data-label="Unit (transaksi)"><span class="cluster-expense-cell-value">{{ rtrim(rtrim(number_format((float) $expense->quantity, 2, ',', '.'), '0'), ',') }}</span></td>
                                        <td data-label="Nilai sewa (transaksi)" class="text-end"><span class="cluster-expense-cell-value font-mono fw-bold">Rp {{ number_format($expense->amount, 0, ',', '.') }}</span></td>
                                        <td data-label="Status & aksi"><span class="cluster-expense-cell-value d-inline-flex align-items-center gap-2 flex-nowrap"><span class="badge bg-secondary-subtle text-secondary">{{ ucfirst($expense->status) }}</span>@if($expense->type === 'rental' && $expense->status === 'active') <button type="button" wire:click="startExtension({{ $expense->id }})" class="btn btn-outline-secondary btn-sm">Perpanjang</button>@endif</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="cluster-expense-empty text-center py-5 text-secondary">Belum ada penyewaan alat vendor untuk cluster ini.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                    </div>
                </div>

                <div class="cluster-vendor-service-table-panel">
                    <div class="cluster-expense-panel-heading mb-3">
                        <h2 class="h4 fw-bold mb-2 font-outfit">Jasa vendor</h2>
                        <p class="small text-secondary mb-0">Biaya jasa adalah total transaksi. Jika satu transaksi mencakup beberapa rumah, tampilannya dicantumkan per rumah tetapi hanya dihitung sekali pada total cluster.</p>
                    </div>
                    <div class="table-responsive cluster-expense-table-scroll" tabindex="0" role="region" aria-label="Daftar jasa vendor per rumah">
                            <table class="table table-hover align-middle mb-0 cluster-expense-table">
                                <thead class="table-light text-uppercase small font-geist"><tr><th>Target pekerjaan</th><th>Jasa</th><th>Vendor</th><th>Tanggal layanan</th><th class="text-end">Nilai transaksi</th><th>Catatan</th></tr></thead>
                                <tbody>
                                @forelse($vendorServiceRows as $row)
                                    @php
                                        $expense = $row['expense'];
                                    @endphp
                                    <tr wire:key="{{ $row['key'] }}">
                                        <td data-label="Target pekerjaan"><span class="cluster-expense-cell-value fw-semibold">{{ $row['target'] }}</span></td>
                                        <td data-label="Jasa"><span class="cluster-expense-cell-value fw-semibold">{{ $expense->description }} @if($expense->houses->count() > 1) <span class="d-block small text-secondary">Satu transaksi untuk {{ $expense->houses->count() }} rumah</span> @endif @if($expense->bill_image) <a class="d-block small text-success" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($expense->bill_image) }}" target="_blank" rel="noopener">Lihat bukti</a> @endif</span></td>
                                        <td data-label="Vendor"><span class="cluster-expense-cell-value text-secondary">{{ $expense->vendor ?: '-' }}</span></td>
                                        <td data-label="Tanggal layanan"><span class="cluster-expense-cell-value small text-secondary">{{ $expense->start_date?->format('d/m/Y') ?: '-' }}</span></td>
                                        <td data-label="Nilai transaksi" class="text-end"><span class="cluster-expense-cell-value font-mono fw-bold">Rp {{ number_format($expense->amount, 0, ',', '.') }}</span></td>
                                        <td data-label="Catatan"><span class="cluster-expense-cell-value text-secondary">{{ $expense->notes ?: '-' }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="cluster-expense-empty text-center py-5 text-secondary">Belum ada jasa vendor untuk cluster ini.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                    </div>
                </div>

                <div class="cluster-loss-table-panel">
                    <div class="cluster-expense-panel-heading mb-3">
                        <h2 class="h4 fw-bold mb-2 font-outfit">Kerugian material</h2>
                        <p class="small text-secondary mb-0">Catatan koreksi stok material hilang yang dibebankan ke cluster ini. Jika satu material memiliki beberapa batch hilang, sistem tetap memotong stok semua batch dan hanya menghitung 1 batch dengan total kerugian terbesar.</p>
                    </div>
                    <div class="table-responsive cluster-expense-table-scroll" tabindex="0" role="region" aria-label="Daftar kerugian material cluster">
                        <table class="table table-hover align-middle mb-0 cluster-expense-table table-allow-wrap">
                            <thead class="table-light text-uppercase small font-geist">
                                <tr>
                                    <th class="text-nowrap">Tanggal</th>
                                    <th class="text-nowrap">Material &amp; Batch</th>
                                    <th class="text-end text-nowrap">Jumlah</th>
                                    <th class="text-end text-nowrap">Kerugian</th>
                                    <th class="text-nowrap">Status</th>
                                    <th class="text-nowrap">Keterangan</th>
                                    @if (in_array(auth()->user()->role, ['admin', 'logistik'], true))
                                        <th class="text-end text-nowrap">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($materialLossRows as $loss)
                                    @php
                                        $lossWarehouseId = (int) ($loss->warehouse_id ?: $loss->stockIn?->warehouse_id);
                                        $canVoidLoss = in_array(auth()->user()->role, ['admin', 'logistik'], true)
                                            && auth()->user()->canAccessWarehouse($lossWarehouseId);
                                    @endphp
                                    <tr wire:key="cluster-material-loss-{{ $loss->id }}">
                                        <td data-label="Tanggal" class="font-mono small text-secondary text-nowrap"><span class="cluster-expense-cell-value">{{ $loss->loss_date?->format('d/m/Y') ?? '-' }}</span></td>
                                        <td data-label="Material & Batch" class="text-wrap">
                                            <span class="cluster-expense-cell-value">
                                                <span class="fw-semibold d-block text-body">{{ $loss->material?->name ?? 'Material dihapus' }}</span>
                                                <span class="extra-small text-secondary d-block">{{ $loss->material?->code ? $loss->material->code.' · ' : '' }}{{ $loss->warehouse?->name ?? '-' }}</span>
                                                <span class="extra-small font-mono text-secondary d-block">{{ $loss->stockIn?->entry_code ?? '-' }}</span>
                                            </span>
                                        </td>
                                        <td data-label="Jumlah" class="text-end text-nowrap">
                                            <span class="cluster-expense-cell-value">
                                                <span class="font-mono fw-semibold d-block">{{ rtrim(rtrim(number_format((float) $loss->quantity, 2, ',', '.'), '0'), ',') }} {{ $loss->material?->unit }}</span>
                                                <span class="extra-small font-mono text-secondary d-block">@ Rp {{ number_format((float) $loss->unit_price, 0, ',', '.') }}</span>
                                            </span>
                                        </td>
                                        <td data-label="Kerugian" class="text-end font-mono fw-bold text-nowrap {{ $loss->is_counted ? 'text-danger' : 'text-secondary text-decoration-line-through' }}"><span class="cluster-expense-cell-value">Rp {{ number_format((float) $loss->total_cost, 0, ',', '.') }}</span></td>
                                        <td data-label="Status" class="text-wrap">
                                            <span class="cluster-expense-cell-value">
                                                @if ($loss->is_counted)
                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Dihitung</span>
                                                @else
                                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle text-wrap">Tidak dihitung (batch lebih murah)</span>
                                                    @if ($loss->winning_entry_code)
                                                        <span class="d-block extra-small text-secondary mt-1 text-break">Batch dihitung: {{ $loss->winning_entry_code }}</span>
                                                    @endif
                                                @endif
                                            </span>
                                        </td>
                                        <td data-label="Keterangan" class="small text-wrap">
                                            <span class="cluster-expense-cell-value">
                                                <span class="fw-semibold text-body d-block">{{ $loss->user?->name ?? 'Pengguna dihapus' }}</span>
                                                <span class="text-secondary d-block text-break">{{ $loss->reason }}</span>
                                            </span>
                                        </td>
                                        @if (in_array(auth()->user()->role, ['admin', 'logistik'], true))
                                            <td data-label="Aksi" class="text-end text-nowrap">
                                                <span class="cluster-expense-cell-value">
                                                    @if ($canVoidLoss)
                                                        <button type="button" wire:click="confirmVoidLoss({{ $loss->id }})" class="btn log-row-action log-row-action--danger">Batalkan</button>
                                                    @else
                                                        <span class="extra-small text-secondary">-</span>
                                                    @endif
                                                </span>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ in_array(auth()->user()->role, ['admin', 'logistik'], true) ? 7 : 6 }}" class="cluster-expense-empty text-center py-5 text-secondary">Belum ada catatan kerugian material untuk cluster ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if ($materialLossRows->isNotEmpty())
                                <tfoot class="table-light border-top">
                                    <tr>
                                        <td colspan="3" class="text-end fw-bold small font-geist">Total Kerugian Material Dihitung:</td>
                                        <td class="text-end font-mono fw-black text-danger text-nowrap">Rp {{ number_format($materialLossSubtotal, 0, ',', '.') }}</td>
                                        <td colspan="{{ in_array(auth()->user()->role, ['admin', 'logistik'], true) ? 3 : 2 }}"></td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </fieldset>
    </div>

    @if($showVoidLossModal)
        @teleport('body')
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,.5)" aria-modal="true" role="dialog" wire:keydown.escape.window="$set('showVoidLossModal', false)">
            <div class="modal-dialog modal-dialog-centered modal-sm">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title font-outfit fw-bold">Batalkan Catatan Kerugian?</h5>
                        <button type="button" class="btn-close btn-close-icon" wire:click="$set('showVoidLossModal', false)" aria-label="Tutup"><svg width="16" height="16" fill="currentColor" aria-hidden="true"><use href="#i-x"/></svg></button>
                    </div>
                    <div class="modal-body py-3">
                        <p class="text-secondary small mb-0">Stok batch akan dikembalikan sesuai jumlah hilang dan total kerugian cluster akan dihitung ulang.</p>
                    </div>
                    <div class="modal-footer border-top bg-body-tertiary rounded-bottom-4">
                        <button type="button" class="btn btn-secondary btn-sm fw-semibold" style="min-height: 44px;" wire:click="$set('showVoidLossModal', false)">Tutup</button>
                        <button type="button" class="btn btn-danger btn-sm fw-semibold" style="min-height: 44px;" wire:click="executeVoidLoss" wire:loading.attr="disabled" wire:target="executeVoidLoss">Ya, Batalkan</button>
                    </div>
                </div>
            </div>
        </div>
        @endteleport
    @endif

    @if($showModal)
        @teleport('body')
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,.5)" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-bottom"><h5 class="modal-title font-outfit fw-bold">{{ $type === 'rental_extension' ? 'Tambah Biaya Perpanjangan Rental' : 'Tambah Biaya Cluster' }}</h5><button type="button" class="btn-close" wire:click="$set('showModal', false)" aria-label="Tutup"></button></div>
                <div class="modal-body p-4">
                    @error('parent_expense_id') <div class="alert alert-warning" role="alert">{{ $message }}</div> @enderror
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label fw-semibold">Jenis</label><select wire:model.live="type" class="form-select"><option value="drainage">Drainase</option><option value="electrical">Pekerjaan listrik</option><option value="streetlight">Lampu jalan</option><option value="other">Lainnya</option>@if($parent_expense_id)<option value="rental_extension">Perpanjangan rental</option>@endif</select>@error('type')<div class="text-danger small">{{ $message }}</div>@enderror</div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Nilai biaya</label><input type="number" min="0" wire:model="amount" class="form-control font-mono" placeholder="0" />@error('amount')<div class="text-danger small">{{ $message }}</div>@enderror</div>
                        <div class="col-12"><label class="form-label fw-semibold">Deskripsi</label><input type="text" wire:model="description" class="form-control" placeholder="Contoh: Sewa excavator untuk pekerjaan drainase" />@error('description')<div class="text-danger small">{{ $message }}</div>@enderror</div>
                        @if(in_array($type, ['rental', 'rental_extension'], true))
                            <div class="col-md-6"><label class="form-label fw-semibold">Vendor pihak ketiga</label><input type="text" wire:model="vendor" class="form-control" />@error('vendor')<div class="text-danger small mt-1">{{ $message }}</div>@enderror</div>
                            <div class="col-md-6"><label class="form-label fw-semibold">Jumlah unit</label><input type="number" min="0.01" step="0.01" wire:model="quantity" class="form-control font-mono" />@error('quantity')<div class="text-danger small mt-1">{{ $message }}</div>@enderror</div>
                            <div class="col-md-6"><label class="form-label fw-semibold">Mulai rental</label><input type="date" wire:model="start_date" class="form-control" />@error('start_date')<div class="text-danger small mt-1">{{ $message }}</div>@enderror</div>
                            <div class="col-md-6"><label class="form-label fw-semibold">Jatuh tempo manual</label><input type="date" wire:model="due_date" class="form-control" />@error('due_date')<div class="text-danger small mt-1">{{ $message }}</div>@enderror</div>
                            <div class="col-12"><label class="form-label fw-semibold">Foto tagihan <span class="text-danger">*</span></label><input type="file" wire:model="bill_image" accept="image/*" class="form-control" />@error('bill_image')<div class="text-danger small mt-1">{{ $message }}</div>@enderror<div class="small text-secondary mt-1">Wajib untuk rental dan setiap perpanjangan.</div></div>
                        @endif
                        <div class="col-12"><label class="form-label fw-semibold">Catatan</label><textarea wire:model="notes" class="form-control" rows="2"></textarea>@error('notes')<div class="text-danger small mt-1">{{ $message }}</div>@enderror</div>
                    </div>
                </div>
                <div class="modal-footer border-top bg-body-tertiary rounded-bottom-4"><button type="button" class="btn btn-secondary fw-semibold" wire:click="$set('showModal', false)">Batal</button><button type="button" class="btn btn-success fw-semibold" wire:click="save" wire:loading.attr="disabled" wire:target="save"><span wire:loading.remove wire:target="save">Simpan biaya</span><span wire:loading wire:target="save">Menyimpan biaya…</span></button></div>
            </div></div>
        </div>
        @endteleport
    @endif


</div>
