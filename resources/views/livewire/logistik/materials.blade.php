<div>
    <div class="materials-page container-fluid p-0">
        <!-- Hero Header -->
        <div class="card border-0 shadow-sm rounded-4 mb-4 bg-body-tertiary">
            <div class="card-body p-4 p-md-5 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-4">
                <div>
                    <h1 class="display-5 fw-black text-body mb-2 font-outfit">
                        Kontrol Stok <span class="text-success">Material</span>
                    </h1>
                    <p class="text-secondary mb-0 max-w-xl">
                        Kelola stok material bangunan, lakukan penambahan stok, dan pantau harga satuan.
                    </p>
                </div>
                <div class="d-flex flex-column gap-2" style="min-width: 260px;">
                    @if(in_array(auth()->user()->role, ['admin', 'logistik', 'keuangan', 'pengawas'], true))
                        <div class="d-flex gap-2">
                            <button type="button" wire:click="openImportModal" class="btn btn-hero-action flex-fill">
                                <svg width="15" height="15" fill="currentColor" viewBox="0 0 16 16"><path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5"/><path d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708z"/></svg>
                                <span>Impor</span>
                            </button>
                            <button type="button" wire:click="exportExcel" class="btn btn-hero-action flex-fill">
                                <svg width="15" height="15" fill="currentColor" viewBox="0 0 16 16"><path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5"/><path d="M7.646 1.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1-.708.708L8.5 2.707V10.5a.5.5 0 0 1-1 0V2.707L5.354 4.854a.5.5 0 1 1-.708-.708z"/></svg>
                                <span>Ekspor</span>
                            </button>
                        </div>
                    @endif
                    <button type="button" wire:click="create" class="btn btn-hero-primary w-100">
                        <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M8 4a.5.5 0 0 1 .5.5v3h3a.5.5 0 0 1 0 1h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3A.5.5 0 0 1 8 4"/></svg>
                        <span>Tambah Material</span>
                    </button>
                </div>
            </div>
        </div>

        @teleport('body')
            <div>
                @if (session('success') || $errors->has('delete'))
                <div wire:key="materials-feedback-{{ $feedbackSequence }}"
                     class="transaction-feedback {{ $errors->has('delete') ? 'transaction-feedback--error' : 'transaction-feedback--success' }}"
                     x-data="{ visible: true }"
                     x-init="visible = true"
                     x-show="visible"
                     role="alert"
                     aria-live="assertive">
                    <div class="transaction-feedback-content">
                        <strong>{{ $errors->has('delete') ? 'Tidak Dapat Dihapus' : 'Berhasil' }}</strong>
                        <p class="mb-0">{{ $errors->first('delete') ?: session('success') }}</p>
                        @if ($errors->has('delete'))
                            <a href="{{ route('logistik.material-log') }}" wire:navigate class="transaction-feedback-action link-danger">Lihat catatan riwayat material</a>
                        @endif
                    </div>
                    <button type="button" class="transaction-feedback-close" @click="visible = false" aria-label="Tutup pemberitahuan">Tutup</button>
                </div>
                @endif
            </div>
        @endteleport

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @error('delete')
            <div class="alert alert-danger" role="alert">{{ $message }}</div>
        @enderror

        <!-- Bento Stats Grid -->
        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <div class="card border-0 border-start border-4 border-warning shadow-sm rounded-4 p-4 bg-body-tertiary h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="small fw-bold text-secondary text-uppercase tracking-wider">Estimasi Nilai Material{{ $selectedWarehouse ? ' · ' . $selectedWarehouse->name : '' }}</span>
                        <div class="p-2 bg-warning-subtle text-warning rounded d-flex align-items-center justify-content-center">
                            <svg width="18" height="18" fill="currentColor" viewBox="0 0 16 16"><path d="M12.136.326A1.5 1.5 0 0 1 14 1.78V3h.5A1.5 1.5 0 0 1 16 4.5v9a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 0 13.5v-9a1.5 1.5 0 0 1 1.432-1.499L12.136.326zM5.562 3H13V1.78a.5.5 0 0 0-.621-.484zM1.5 4a.5.5 0 0 0-.5.5v9a.5.5 0 0 0 .5.5h13a.5.5 0 0 0 .5-.5v-9a.5.5 0 0 0-.5-.5z"/></svg>
                        </div>
                    </div>
                    <div>
                        <h2 class="fw-black text-warning mb-1">Rp {{ number_format($totalValue, 0, ',', '.') }}</h2>
                        <span class="text-secondary small">{{ $selectedWarehouse ? 'Sisa stok batch di ' . $selectedWarehouse->name . ' × harga masuk' : 'Sisa stok setiap batch × harga masuk' }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card border-0 border-start border-4 border-primary shadow-sm rounded-4 p-4 bg-body-tertiary h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="small fw-bold text-secondary text-uppercase tracking-wider">Material Aktif{{ $selectedWarehouse ? ' · ' . $selectedWarehouse->name : '' }}</span>
                        <div class="p-2 bg-primary-subtle text-primary rounded d-flex align-items-center justify-content-center">
                            <svg width="18" height="18" fill="currentColor" viewBox="0 0 16 16"><path d="M8.186 1.113a.5.5 0 0 0-.372 0L1.846 3.5l6.154 2.38 6.154-2.38zM15 4.239l-6.5 2.515v7.182l6.5-2.6v-7.097zM7.5 13.936V6.754L1 4.239v7.097z"/></svg>
                        </div>
                    </div>
                    <div>
                        <h2 class="fw-black text-primary mb-1">{{ $totalItems }} <span class="fs-6 text-secondary font-normal">Material</span></h2>
                        <span class="text-secondary small">{{ $selectedWarehouse ? 'Jumlah material dengan stok tersedia di ' . $selectedWarehouse->name : 'Jumlah material dengan stok tersedia' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border shadow-sm rounded-4 mb-4 p-3 p-md-4 bg-body-tertiary standard-table-panel data-table-card">
            <div class="standard-table-toolbar">
                <h2 class="h5 fw-bold mb-0 font-outfit">Stok material per batch</h2>
                <div class="standard-table-toolbar-controls">
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari material, kode, atau kode masuk..." aria-label="Cari material, kode, atau kode masuk" class="form-control standard-table-toolbar-search" />
                    <x-filter-modal 
                        :activeFiltersCount="$this->getActiveFiltersCount()"
                        title="Filter Material"
                        maxWidth="500px"
                    >
                        <div class="row g-3">
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-medium text-secondary mb-1">Kategori</label>
                                <select wire:model.live="filterCategory" class="form-select font-outfit">
                                    <option value="">Semua Kategori</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-medium text-secondary mb-1">Mitra Supplier</label>
                                <select wire:model.live="filterSupplier" class="form-select font-outfit">
                                    <option value="">Semua Supplier</option>
                                    @foreach($suppliers as $sup)
                                        <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-medium text-secondary mb-1">Status Stok</label>
                                <select wire:model.live="filterStock" class="form-select font-outfit">
                                    <option value="">Semua Status Stok</option>
                                    <option value="safe">Aman (&gt; 10)</option>
                                    <option value="low">Menipis (&le; 10)</option>
                                    <option value="empty">Habis (0)</option>
                                </select>
                            </div>

                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-medium text-secondary mb-1">Foto Material</label>
                                <select wire:model.live="filterPhoto" class="form-select font-outfit">
                                    <option value="">Semua Material</option>
                                    <option value="has_photo">Memiliki Foto</option>
                                    <option value="no_photo">Belum Ada Foto</option>
                                </select>
                            </div>

                            @if (auth()->user()->hasWarehouseChoice())
                            <div class="col-12">
                                <label class="form-label small fw-medium text-secondary mb-1">Gudang</label>
                                <select wire:model.live="filterWarehouse" class="form-select font-outfit">
                                    <option value="">Semua Gudang</option>
                                    @foreach($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @endif
                        </div>
                    </x-filter-modal>
                </div>
            </div>

            <div wire:loading.delay class="data-table-status" role="status">Memuat material...</div>
            <div wire:offline class="data-table-status is-error" role="alert">Koneksi terputus. Data mungkin tidak terbaru.</div>
            <div class="table-responsive data-table-scroll standard-table-frame" tabindex="0" role="region" aria-label="Daftar material per batch harga">
                <table class="table table-hover align-middle mb-0 data-table data-table--inventory data-table--sticky-identity standard-data-table materials-table">
                    <thead class="table-light text-uppercase small font-geist">
                        <tr>
                            <th class="text-center data-mobile-secondary" style="width: 50px;">No.</th>
                            <th class="text-center data-mobile-secondary" style="width: 60px;">Foto</th>
                            <x-sortable-th field="code" :sort="$sort" class="data-key-code">Kode</x-sortable-th>
                            <x-sortable-th field="name" :sort="$sort" class="data-key-name">Nama</x-sortable-th>
                            <x-sortable-th field="stock" :sort="$sort" class="text-end data-number">Stok + Satuan</x-sortable-th>
                            <x-sortable-th field="unit_price" :sort="$sort" class="text-end data-number">Harga Masuk</x-sortable-th>
                            <x-sortable-th field="value" :sort="$sort" class="text-end data-number">Estimasi Nilai</x-sortable-th>
                            <x-sortable-th field="category" :sort="$sort">Kategori</x-sortable-th>
                            <x-sortable-th field="supplier" :sort="$sort">Supplier</x-sortable-th>
                            @if (auth()->user()->hasWarehouseChoice())
                                <x-sortable-th field="warehouse" :sort="$sort">Gudang</x-sortable-th>
                            @endif
                            <x-sortable-th field="date" :sort="$sort" class="data-date">Tanggal Masuk</x-sortable-th>
                            <th class="text-end" style="width: 245px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($materialBatches as $batch)
                        @php($material = $batch->material)
                        <tr wire:key="mat-stock-in-{{ $batch->id }}" style="cursor: pointer;" x-on:click="if (window.innerWidth >= 768 && !$event.target.closest('button') && !$event.target.closest('a') && !$event.target.closest('input')) { $wire.edit({{ $material->id }}) }">
                            <td class="text-center text-secondary small data-mobile-secondary">{{ $materialBatches->firstItem() ? ($materialBatches->firstItem() + $loop->index) : $loop->iteration }}</td>
                            <td class="text-center data-mobile-secondary">
                                @if($material->image)
                                    <button type="button" wire:click.stop="showMaterialImage({{ $material->id }})" class="btn btn-link p-0 border-0" title="Klik untuk memperbesar foto">
                                        <img src="{{ asset('storage/' . $material->image) }}" alt="{{ $material->name }}" class="rounded-2 border shadow-sm" style="width: 36px; height: 36px; object-fit: cover;" />
                                    </button>
                                @else
                                    <span class="material-photo-placeholder" title="Belum ada foto" role="img" aria-label="Belum ada foto">
                                        <svg width="15" height="15" fill="currentColor" opacity="0.4" viewBox="0 0 16 16" aria-hidden="true">
                                            <path d="M6.002 5.5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0z"/>
                                            <path d="M2.002 1a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V3a2 2 0 0 0-2-2h-12zm12 1a1 1 0 0 1 1 1v6.5l-3.777-1.947a.5.5 0 0 0-.577.093l-3.71 3.71-2.66-1.772a.5.5 0 0 0-.63.062L1.002 12V3a1 1 0 0 1 1-1h12z"/>
                                        </svg>
                                    </span>
                                @endif
                            </td>
                            <td class="font-mono text-secondary small data-key-code" title="{{ ($material->code ?? 'Kode tidak tersedia') . ' · ' . $batch->entry_code }}">
                                <div>{{ $material->code ?? '-' }}</div>
                                <small class="d-block text-secondary opacity-75 text-truncate">{{ $batch->entry_code }}</small>
                            </td>
                            <td class="fw-bold text-body data-key-name" title="{{ $material->name }}">{{ $material->name }}</td>
                            <td class="text-end fw-bold data-number">
                                <span class="{{ $batch->remaining_quantity <= 10 ? 'badge bg-danger-subtle text-danger border border-danger-subtle' : '' }}">
                                    {{ rtrim(rtrim(number_format((float) $batch->remaining_quantity, 2, ',', '.'), '0'), ',') }}
                                </span>
                                <span class="text-secondary small font-normal ms-1">{{ $material->unit }}</span>
                            </td>
                            <td class="text-end font-mono text-secondary data-number">Rp {{ number_format($batch->unit_price, 0, ',', '.') }}</td>
                            <td class="text-end font-mono fw-bold text-success data-number">Rp {{ number_format($batch->unit_price * (float) $batch->remaining_quantity, 0, ',', '.') }}</td>
                            <td class="text-secondary small data-cell-truncate" title="{{ $material->category?->name ?? 'Kategori tidak tersedia' }}">{{ $material->category?->name ?? '-' }}</td>
                            <td class="text-secondary small data-cell-truncate" title="{{ $batch->supplier?->name ?? $material->supplier?->name ?? 'Supplier tidak tersedia' }}">{{ $batch->supplier?->name ?? $material->supplier?->name ?? '-' }}</td>
                            @if (auth()->user()->hasWarehouseChoice())
                                <td class="text-secondary small data-cell-truncate" title="{{ $batch->warehouse?->name ?? $material->warehouse?->name ?? 'Belum ditetapkan' }}">{{ $batch->warehouse?->name ?? $material->warehouse?->name ?? 'Belum ditetapkan' }}</td>
                            @endif
                            <td class="font-mono text-secondary small data-date">
                                <div>{{ $batch->received_at?->format('d/m/Y H:i') ?? $batch->date?->format('d/m/Y') ?? $batch->created_at?->format('d/m/Y H:i') ?? '-' }}</div>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm data-row-actions d-none d-md-inline-flex">
                                    @if (in_array(auth()->user()->role, ['admin', 'logistik'], true) && $batch->entry_type !== 'cancelled' && (float) $batch->available_quantity > 0)
                                        <button type="button" wire:click.stop="openLossModal({{ $batch->id }})" class="btn log-row-action log-row-action--quiet text-nowrap">Koreksi / Hilang</button>
                                    @endif
                                    <button type="button" wire:click="edit({{ $material->id }})" class="btn log-row-action log-row-action--quiet">Edit</button>
                                    <button type="button" wire:click.stop="confirm('delete', {{ $material->id }}, 'Hapus Material?', 'Apakah Anda yakin ingin menghapus material ini? Seluruh data stok terkait akan dihapus permanen.')" wire:loading.attr="disabled" class="btn log-row-action log-row-action--danger">Hapus</button>
                                </div>
                                <div class="dropdown d-md-none">
                                    <button type="button" class="btn btn-outline-secondary data-row-menu" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" aria-label="Aksi untuk {{ $material->name }}" title="Buka menu aksi" @click.stop>
                                        <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><circle cx="8" cy="3" r="1.25"/><circle cx="8" cy="8" r="1.25"/><circle cx="8" cy="13" r="1.25"/></svg>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-end data-actions-menu">
                                        @if (in_array(auth()->user()->role, ['admin', 'logistik'], true) && $batch->entry_type !== 'cancelled' && (float) $batch->available_quantity > 0)
                                            <button type="button" wire:click.stop="openLossModal({{ $batch->id }})" class="dropdown-item">Koreksi / Hilang</button>
                                        @endif
                                        @if($material->image)
                                            <button type="button" wire:click.stop="showMaterialImage({{ $material->id }})" class="dropdown-item">Lihat foto</button>
                                        @endif
                                        <button type="button" wire:click.stop="edit({{ $material->id }})" class="dropdown-item">Edit material</button>
                                        <button type="button" wire:click.stop="confirm('delete', {{ $material->id }}, 'Hapus Material?', 'Apakah Anda yakin ingin menghapus material ini? Seluruh data stok terkait akan dihapus permanen.')" class="dropdown-item text-danger">Hapus material</button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ auth()->user()->hasWarehouseChoice() ? 12 : 11 }}" class="text-center py-4 text-secondary">Belum ada batch stok material.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">{{ $materialBatches->links('vendor.livewire.bootstrap') }}</div>
    </div>

    <!-- Modal: Create / Edit Material -->
    @if($showModal)
    @teleport('body')
    <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" aria-modal="true" role="dialog" aria-labelledby="material-form-title"
        x-data="{
            opener: document.activeElement,
            init() { this.$nextTick(() => this.focusables()[0]?.focus()); },
            focusables() { return [...this.$refs.dialog.querySelectorAll('button, input, select, textarea, a[href]')].filter(element => !element.disabled && element.offsetParent !== null); },
            close() {
                const opener = this.opener;
                this.$wire.set('showModal', false);
                window.setTimeout(() => opener?.focus(), 80);
            },
            trap(event) {
                const items = this.focusables();
                if (!items.length) return;
                const first = items[0];
                const last = items[items.length - 1];
                if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
                if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
            }
        }"
        x-ref="dialog"
        @keydown.escape.stop="close()"
        @keydown.tab="trap($event)"
    >
        <style>.material-picker-input:focus { border-color: var(--ui-focus-ring); box-shadow: none; }</style>
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header border-bottom py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success p-2" style="width: 32px; height: 32px;">
                            <svg width="16" height="16" fill="currentColor"><use href="#i-box"/></svg>
                        </span>
                        <h5 id="material-form-title" class="modal-title font-outfit fw-bold text-body mb-0">{{ $editMode ? 'Edit Material' : 'Tambah Material' }}</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-icon" x-on:click="close()" aria-label="Tutup dialog material"><svg width="16" height="16" fill="currentColor" aria-hidden="true"><use href="#i-x"/></svg></button>
                </div>
                @if ($saveSuccess)
                    <div class="alert alert-success py-2 mx-4 mt-3 mb-0 flex-shrink-0" role="status" aria-live="polite">{{ $saveSuccess }}</div>
                @endif
                <div class="modal-body p-4">
                    @unless($editMode)
                        <div class="d-flex gap-2 mb-3" role="group" aria-label="Cara menambah material">
                            <button type="button" wire:click="setCreateMode('new')" class="btn flex-fill {{ $createMode === 'new' ? 'btn-success' : 'btn-outline-secondary' }}" aria-pressed="{{ $createMode === 'new' ? 'true' : 'false' }}">Material baru</button>
                            <button type="button" wire:click="setCreateMode('existing')" class="btn flex-fill {{ $createMode === 'existing' ? 'btn-success' : 'btn-outline-secondary' }}" aria-pressed="{{ $createMode === 'existing' ? 'true' : 'false' }}">Material tersedia</button>
                        </div>
                        @if($createMode === 'existing')
                            <div class="mb-3" wire:ignore x-data="{
                                open: false,
                                query: '',
                                active: 0,
                                selectedId: @js((string) $existingMaterialId),
                                items: @js($materialChoices->map(fn ($choice) => [
                                    'id' => (string) $choice->id,
                                    'code' => $choice->code ?: 'MAT-'.$choice->id,
                                    'name' => $choice->name,
                                    'warehouse' => $choice->warehouse?->name ?? 'Gudang belum ditetapkan',
                                ])->values()),
                                get filtered() {
                                    const term = this.query.toLocaleLowerCase('id').trim();
                                    return term ? this.items.filter(item => `${item.code} ${item.name} ${item.warehouse}`.toLocaleLowerCase('id').includes(term)) : this.items;
                                },
                                selectedLabel() {
                                    const item = this.items.find(item => item.id === this.selectedId);
                                    return item ? `${item.name} · ${item.code}` : '';
                                },
                                openPicker() {
                                    if (this.selectedId) this.query = '';
                                    this.active = 0;
                                    this.open = true;
                                },
                                closePicker() {
                                    this.open = false;
                                    if (this.selectedId) this.query = this.selectedLabel();
                                },
                                choose(item) {
                                    this.selectedId = item.id;
                                    this.query = this.selectedLabel();
                                    this.open = false;
                                    this.$wire.set('existingMaterialId', item.id);
                                },
                                move(step) {
                                    this.open = true;
                                    this.active = Math.max(0, Math.min(this.filtered.length - 1, this.active + step));
                                    this.$nextTick(() => document.getElementById(`material-choice-${this.filtered[this.active]?.id}`)?.scrollIntoView({ block: 'nearest' }));
                                }
                            }" x-init="query = selectedLabel()" @click.outside="closePicker()">
                                <label for="existing-material" class="form-label fw-semibold">Pilih material <span class="text-danger">*</span></label>
                                <div>
                                    <input id="existing-material" type="text" class="form-control material-picker-input" role="combobox" aria-autocomplete="list" aria-controls="existing-material-options" :aria-expanded="open.toString()" :aria-activedescendant="open && filtered[active] ? `material-choice-${filtered[active].id}` : null" x-model="query" placeholder="Cari nama atau kode material..." autocomplete="off"
                                        @focus="openPicker()" @click="if (!open) openPicker()"
                                        @input="active = 0; open = true; if (selectedId) { selectedId = ''; $wire.set('existingMaterialId', '') }"
                                        @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
                                        @keydown.enter.prevent="if (open && filtered.length) choose(filtered[active])"
                                        @keydown.escape.stop="closePicker()" @keydown.tab="closePicker()" />
                                    <div id="existing-material-options" role="listbox" aria-label="Material tersedia" x-show="open" x-cloak class="border rounded-3 mt-2 bg-body overflow-auto" style="max-height: 220px;">
                                        <template x-for="(item, index) in filtered" :key="item.id">
                                            <button type="button" role="option" :id="`material-choice-${item.id}`" :aria-selected="selectedId === item.id" tabindex="-1" class="d-flex align-items-center justify-content-between gap-3 text-start text-body w-100 px-3 py-2 border-0 border-bottom" style="min-height: 46px;" :class="index === active ? 'bg-success-subtle' : 'bg-body'" :style="`border-left: 3px solid ${index === active ? 'var(--bs-success)' : 'transparent'} !important`" @mouseenter="active = index" @mousedown.prevent @click="choose(item)">
                                                <span class="text-truncate fw-semibold" x-text="item.name"></span>
                                                <span class="small font-mono text-body flex-shrink-0" x-text="item.code"></span>
                                            </button>
                                        </template>
                                        <div x-show="filtered.length === 0" class="px-3 py-3 text-secondary small">Material tidak ditemukan.</div>
                                    </div>
                                </div>
                                <div class="small text-secondary mt-1">Stok masuk mendapat kode baru. Kode material tetap.</div>
                            </div>
                            @error('existingMaterialId') <span class="text-danger small">{{ $message }}</span> @enderror
                        @endif
                    @endunless
                    @if($editMode || $createMode === 'new' || $existingMaterialId)
                    <div wire:key="material-fields-{{ $editMode ? 'edit' : $createMode }}-{{ $existingMaterialId ?: 'new' }}">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label font-semibold small text-secondary">Nama Material <span class="text-danger">*</span></label>
                            <input type="text" wire:model="name" class="form-control {{ !$editMode && $createMode === 'existing' ? 'bg-body-secondary' : '' }}" placeholder="Contoh: Semen Portland 50kg" @readonly(!$editMode && $createMode === 'existing') />
                            @error('name') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-semibold small text-secondary">Kode Material</label>
                            <div class="input-group">
                                <input type="text" wire:model="code" class="form-control bg-body-secondary font-mono" readonly placeholder="Pilih kategori..." />
                                <span class="input-group-text small fw-bold text-success font-geist bg-body-secondary">Otomatis</span>
                            </div>
                            @error('code') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    @if (auth()->user()->hasWarehouseChoice())
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label font-semibold small text-secondary">{{ !$editMode && $createMode === 'existing' ? 'Gudang penyimpanan' : 'Gudang' }} <span class="text-danger">*</span></label>
                            <select wire:model="warehouse_id" class="form-select">
                                <option value="">Pilih Gudang</option>
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                            @error('warehouse_id') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    @endif
                    <div class="row g-3 mb-3">
                        <div class="col-md-6" x-data="{ categoryPickerOpen: false, categorySearch: '' }">
                            <label class="form-label font-semibold small text-secondary">Kategori <span class="text-danger">*</span></label>
                            <div class="position-relative" @click.outside="categoryPickerOpen = false">
                                <div class="position-relative d-flex align-items-center">
                                    <input
                                        type="text"
                                        wire:model="category_name"
                                        class="form-control pe-5"
                                        placeholder="Pilih atau ketik nama kategori..."
                                        autocomplete="off"
                                        required
                                        role="combobox"
                                        aria-autocomplete="list"
                                        aria-controls="material-category-options"
                                        :aria-expanded="categoryPickerOpen.toString()"
                                        @disabled(!$editMode && $createMode === 'existing')
                                        @focus="categoryPickerOpen = true; categorySearch = $wire.category_name || ''"
                                        @input="categoryPickerOpen = true; categorySearch = $el.value; $wire.category_id = ''; if (!$wire.editMode) $wire.code = ''"
                                        @keydown.escape="categoryPickerOpen = false"
                                    />
                                    <button
                                        type="button"
                                        class="btn btn-link text-secondary text-decoration-none position-absolute end-0 me-2 p-1 d-flex align-items-center"
                                        @disabled(!$editMode && $createMode === 'existing')
                                        @click="categoryPickerOpen = !categoryPickerOpen; categorySearch = $wire.category_name || ''"
                                        aria-label="Tampilkan pilihan kategori"
                                    >
                                        <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor" class="transition-transform" :class="categoryPickerOpen ? 'rotate-180' : ''" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z"/>
                                        </svg>
                                    </button>
                                </div>

                                <div x-show="categoryPickerOpen" x-cloak class="card shadow-lg border rounded-3 position-absolute w-100 mt-1 bg-body overflow-hidden" style="max-height: 200px; z-index: 1050;">
                                    <div id="material-category-options" role="listbox" class="p-1.5" style="max-height: 190px; overflow-y: auto; -webkit-overflow-scrolling: touch;">
                                        @foreach ($categories as $cat)
                                            <button
                                                type="button"
                                                role="option"
                                                aria-selected="{{ (string) $category_id === (string) $cat->id ? 'true' : 'false' }}"
                                                class="dropdown-item rounded-2 py-2 px-3 text-start w-100 font-semibold"
                                                :class="$wire.category_id == @js($cat->id) ? 'active bg-success text-white' : ''"
                                                x-show="categorySearch === '' || @js(strtolower($cat->name)).includes(categorySearch.toLowerCase())"
                                                @click="$wire.category_id = @js($cat->id); $wire.category_name = @js($cat->name); categoryPickerOpen = false; categorySearch = @js($cat->name)"
                                            >
                                                {{ $cat->name }}
                                            </button>
                                        @endforeach
                                        <div x-show="categorySearch.trim() !== '' && !@js($categories->pluck('name')->map(fn ($name) => strtolower($name))->values()->all()).includes(categorySearch.trim().toLowerCase())" class="p-2 border-top extra-small text-secondary bg-body-tertiary">
                                            Kategori baru otomatis ditambahkan saat material disimpan.
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @error('category_id') <span class="text-danger small">{{ $message }}</span> @enderror
                            @error('category_name') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-6" x-data="{ supPickerOpen: false, supSearch: '' }">
                            <label class="form-label font-semibold small text-secondary">Mitra Supplier <span class="text-danger">*</span></label>
                            <div class="position-relative" @click.outside="supPickerOpen = false">
                                <div class="position-relative d-flex align-items-center">
                                    <input
                                        type="text"
                                        wire:model="supplier_name"
                                        class="form-control pe-5"
                                        placeholder="Pilih atau ketik nama supplier..."
                                        required
                                        @focus="supPickerOpen = true; supSearch = $wire.supplier_name || ''"
                                        @input="supPickerOpen = true; supSearch = $el.value"
                                    />
                                    <button
                                        type="button"
                                        class="btn btn-link text-secondary text-decoration-none position-absolute end-0 me-2 p-1 d-flex align-items-center"
                                        @click="supPickerOpen = !supPickerOpen; supSearch = $wire.supplier_name || ''"
                                        aria-label="Tampilkan pilihan supplier"
                                    >
                                        <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor" class="transition-transform" :class="supPickerOpen ? 'rotate-180' : ''" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z"/>
                                        </svg>
                                    </button>
                                </div>

                                <div
                                    x-show="supPickerOpen"
                                    x-cloak
                                    class="card shadow-lg border rounded-3 position-absolute w-100 mt-1 bg-body overflow-hidden"
                                    style="max-height: 200px; z-index: 1050;"
                                >
                                    <div class="p-1.5" style="max-height: 190px; overflow-y: auto; -webkit-overflow-scrolling: touch;">
                                        @foreach ($suppliers as $sup)
                                            <button
                                                type="button"
                                                class="dropdown-item rounded-2 py-2 px-3 text-start w-100 font-semibold"
                                                :class="$wire.supplier_name === @js($sup->name) ? 'active bg-success text-white' : ''"
                                                x-show="supSearch === '' || @js(strtolower($sup->name)).includes(supSearch.toLowerCase())"
                                                @click="$wire.supplier_name = @js($sup->name); supPickerOpen = false; supSearch = @js($sup->name);"
                                            >
                                                {{ $sup->name }}
                                            </button>
                                        @endforeach
                                        <div x-show="supSearch !== '' && !@js($suppliers->pluck('name')->map(fn($n) => strtolower($n))->all()).includes(supSearch.toLowerCase())" class="p-2 border-top extra-small text-secondary bg-body-tertiary">
                                            <span>Ketik <strong>&quot;<span x-text="supSearch"></span>&quot;</strong> untuk menambahkan supplier baru secara otomatis saat disimpan.</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @error('supplier_name') <span class="text-danger small d-block mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label font-semibold small text-secondary">Satuan Material <span class="text-danger">*</span></label>
                            <select wire:model="unit" class="form-select" @disabled(!$editMode && $createMode === 'existing')>
                                <option value="">-- Pilih Satuan --</option>
                                <option value="sak">Sak / Zak</option>
                                <option value="batang">Batang</option>
                                <option value="buah">Buah / Pcs</option>
                                <option value="lembar">Lembar</option>
                                <option value="kg">Kilogram (kg)</option>
                                <option value="meter">Meter (m)</option>
                                <option value="m²">Meter Persegi (m²)</option>
                                <option value="m³">Meter Kubik (m³)</option>
                                <option value="liter">Liter (L)</option>
                                <option value="kaleng">Kaleng</option>
                                <option value="dus">Dus / Kotak</option>
                                <option value="rol">Rol</option>
                                <option value="set">Set</option>
                                <option value="ton">Ton</option>
                                <option value="rit">Rit / Truk</option>
                            </select>
                            @error('unit') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-6" x-data="{
                            display: '',
                            init() {
                                this.display = this.format($wire.unit_price);
                                this.$watch('display', val => {
                                    let digits = val.replace(/\D/g, '');
                                    if (digits === '') {
                                        $wire.unit_price = null;
                                        this.display = '';
                                        return;
                                    }
                                    let num = parseInt(digits, 10);
                                    let formatted = this.format(num);
                                    if (this.display !== formatted) {
                                        this.display = formatted;
                                    }
                                    $wire.unit_price = num;
                                });
                                $wire.$watch('unit_price', val => {
                                    if (document.activeElement !== this.$refs.input) {
                                        this.display = this.format(val);
                                    }
                                });
                            },
                            format(num) {
                                if (num === null || num === undefined || num === '') return '';
                                return 'Rp ' + Number(num).toLocaleString('id-ID', { maximumFractionDigits: 0 });
                            }
                        }">
                            <label class="form-label font-semibold small text-secondary">{{ !$editMode && $createMode === 'existing' ? 'Harga masuk per satuan' : 'Harga Satuan' }}</label>
                            <input type="text" x-ref="input" x-model="display" class="form-control font-mono" placeholder="Rp 0" />
                            @error('unit_price') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="card bg-body-tertiary border p-3 rounded-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold font-outfit text-body mb-0 small text-uppercase font-geist">
                                {{ $editMode ? 'Koreksi Kuantitas Stok' : ($createMode === 'existing' ? 'Stok Masuk' : 'Penerimaan Awal') }}
                            </h6>
                            @if($editMode)
                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle extra-small">
                                Koreksi Data
                            </span>
                            @endif
                        </div>
                        <div>
                            <label class="form-label font-semibold extra-small text-secondary">
                                {{ $editMode ? 'Jumlah Stok Fisik Riil' : 'Jumlah Diterima' }} <span class="text-danger">*</span>
                            </label>
                            <input type="number" step="0.01" min="{{ $editMode ? '0' : '0.01' }}" wire:model="stock" class="form-control font-mono fw-bold text-success" />
                            @error('stock') <span class="text-danger extra-small">{{ $message }}</span> @enderror
                            @if($editMode)
                            <div class="mt-3">
                                <label class="form-label font-semibold extra-small text-secondary">Alasan koreksi stok <span class="text-secondary fw-normal">(opsional)</span></label>
                                <textarea wire:model="stockAdjustmentReason" class="form-control" rows="2" placeholder="Contoh: hasil stok opname 18-09-2026"></textarea>
                                @error('stockAdjustmentReason') <span class="text-danger extra-small">{{ $message }}</span> @enderror
                            </div>
                            <div class="extra-small text-secondary mt-1">
                                Harga satuan baru berlaku untuk transaksi berikutnya. Riwayat stok masuk dan biaya pemakaian sebelumnya tidak berubah.
                            </div>
                            @endif
                        </div>
                        @unless($editMode)
                        <div class="mt-3">
                            <label class="form-label font-semibold extra-small text-secondary">Waktu barang tiba di gudang <span class="text-danger">*</span></label>
                            <input type="datetime-local" wire:model="receiptReceivedAt" class="form-control font-mono" />
                            @error('receiptReceivedAt') <span class="text-danger extra-small">{{ $message }}</span> @enderror
                        </div>
                    @endunless
                    </div>

                    @if(!$editMode && $createMode === 'existing')
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label font-semibold small text-secondary">Foto bukti / surat jalan <span class="fw-normal">(opsional)</span></label>
                            <input type="file" wire:model="restockProofImage" accept="image/*" class="form-control" />
                            @error('restockProofImage') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-semibold small text-secondary">Catatan <span class="fw-normal">(opsional)</span></label>
                            <input type="text" wire:model="restockNotes" class="form-control" placeholder="Nomor nota atau keterangan" />
                            @error('restockNotes') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    @else
                    <div>
                        <label class="form-label font-semibold small text-secondary d-inline-flex align-items-center gap-1">
                            <svg width="14" height="14" fill="currentColor" aria-hidden="true"><use href="#i-camera"/></svg> Foto / Gambar Material <span class="extra-small text-secondary fw-normal">(Opsional)</span>
                        </label>

                        @if ($existingImage && !$image)
                            <div class="p-3 border rounded-3 bg-body-tertiary mb-2">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                                        Foto Saat Ini
                                    </span>
                                </div>
                                <div class="d-flex align-items-center gap-3">
                                    <img src="{{ asset('storage/' . $existingImage) }}" alt="Foto Material" class="img-thumbnail rounded-3" style="max-height: 90px; object-fit: cover;" />
                                    <p class="text-secondary extra-small mb-0">
                                        Unggah file baru di bawah jika ingin mengganti foto material ini.
                                    </p>
                                </div>
                            </div>
                        @endif

                        <input type="file" wire:model="image" class="form-control" accept="image/*" />
                        <div class="extra-small text-secondary mt-1">Format gambar: JPG, PNG, WEBP (Maksimal 5MB).</div>
                        @error('image') <span class="text-danger small d-block mt-1">{{ $message }}</span> @enderror

                        @if ($image)
                            <div class="mt-2">
                                <img src="{{ $image->temporaryUrl() }}" alt="Preview Foto" class="img-thumbnail rounded-3" style="max-height: 110px; object-fit: cover;" />
                            </div>
                        @endif
                    </div>
                    @endif
                    </div>
                    @endif
                </div>
                <div class="modal-footer border-top bg-body-tertiary rounded-bottom-4 py-3 px-4 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary fw-semibold px-3" x-on:click="close()">Batal</button>
                    <button type="button" class="btn btn-success fw-semibold px-4" wire:click="save" wire:loading.attr="disabled" wire:target="save" @disabled(!$editMode && $createMode === 'existing' && !$existingMaterialId)><span wire:loading.remove wire:target="save">{{ $editMode ? 'Perbarui' : ($createMode === 'existing' ? 'Simpan Stok Masuk' : 'Simpan Material') }}</span><span wire:loading wire:target="save">Menyimpan material…</span></button>
                </div>
            </div>
        </div>
    </div>
    @endteleport
    @endif

    <!-- Confirmation Modal -->
    @if($showConfirmation)
    @teleport('body')
    <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" aria-modal="true" role="dialog">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title font-outfit fw-bold">{{ $confirmTitle ?? 'Konfirmasi' }}</h5>
                    <button type="button" class="btn-close" wire:click="$set('showConfirmation', false)"></button>
                </div>
                <div class="modal-body py-4">
                    <p class="text-secondary mb-0">{{ $confirmMessage ?? 'Apakah Anda yakin ingin melakukan tindakan ini?' }}</p>
                </div>
                <div class="modal-footer border-top bg-body-tertiary rounded-bottom-4">
                    <button type="button" class="btn btn-secondary btn-sm fw-semibold" wire:click="$set('showConfirmation', false)">Batal</button>
                    <button type="button" class="btn btn-danger btn-sm fw-semibold" wire:click="executeConfirmedAction" wire:loading.attr="disabled" wire:target="executeConfirmedAction">Ya, Hapus</button>
                </div>
            </div>
        </div>
    </div>
    @endteleport
    @endif

    <!-- Import Excel Modal -->
    @if($showImportModal)
    @teleport('body')
    <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" aria-modal="true" role="dialog" aria-labelledby="material-import-title"
        x-data="{
            opener: document.activeElement,
            init() { this.$nextTick(() => this.focusables()[0]?.focus()); },
            focusables() { return [...this.$refs.dialog.querySelectorAll('button, input, select, textarea, a[href]')].filter(element => !element.disabled && element.offsetParent !== null); },
            close() {
                const opener = this.opener;
                this.$wire.set('showImportModal', false);
                window.setTimeout(() => opener?.focus(), 80);
            },
            trap(event) {
                const items = this.focusables();
                if (!items.length) return;
                const first = items[0];
                const last = items[items.length - 1];
                if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
                if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
            }
        }"
        x-ref="dialog"
        @keydown.escape.stop="close()"
        @keydown.tab="trap($event)"
    >
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-bottom">
                    <h5 id="material-import-title" class="modal-title font-outfit fw-bold d-flex align-items-center gap-2">
                        <svg width="20" height="20" fill="currentColor" class="text-primary" viewBox="0 0 16 16"><path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5"/><path d="M7.646 1.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1-.708.708L8.5 2.707V10.5a.5.5 0 0 1-1 0V2.707L5.354 4.854a.5.5 0 1 1-.708-.708z"/></svg>
                        Import & Validasi Data Material
                    </h5>
                    <button type="button" class="btn-close" x-on:click="close()" aria-label="Tutup dialog impor material"></button>
                </div>
                <div class="modal-body py-4">
                    @if(!$importResultSummary)
                        <p class="text-body-secondary small mb-3">
                            Unggah berkas Excel (<code>.xlsx</code> / <code>.xls</code>) atau CSV berisi inventaris stok material atau transaksi catatan (restock / alokasi rumah). Sistem akan membaca, memvalidasi integritas baris, dan menambahkan data secara otomatis.
                        </p>

                        <div class="bg-body-tertiary p-3 rounded-3 mb-3 border">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <h6 class="fw-bold extra-small text-uppercase text-body-secondary mb-0">Panduan Kolom Excel</h6>
                                <a href="{{ asset('sample_material_import.xlsx') }}" download class="btn btn-outline-success btn-sm py-1 px-2.5 extra-small fw-semibold d-inline-flex align-items-center gap-1">
                                    <svg width="13" height="13" fill="currentColor" viewBox="0 0 16 16"><path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5"/><path d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708z"/></svg>
                                    <span>Unduh Format Contoh (.xlsx)</span>
                                </a>
                            </div>
                            <ul class="extra-small text-body-secondary mb-0 ps-3">
                                <li><strong>Lembar BARANG MASUK:</strong> Header selaras dengan Ekspor Catatan Material: <code>No</code>, <code>Tanggal</code>, <code>Tipe</code>, <code>Kode Barang</code>, <code>Nama Material</code>, <code>Satuan</code>, <code>Supplier</code>, <code>Jumlah</code>, <code>Harga Satuan</code>, <code>Total Biaya</code>, <code>Pencatat</code>. Otomatis menambah stok material.</li>
                                <li><strong>Lembar BARANG KELUAR:</strong> Header selaras dengan Ekspor Catatan Material: <code>Tanggal</code>, <code>Bulan</code>, <code>Tahun</code>, <code>Pencatat</code>, <code>Pengambil</code>, <code>Blok Rumah</code>, <code>Keterangan Pekerjaan</code>, <code>Kode Barang</code>, <code>Nama Barang</code>, <code>Volume</code>, <code>Satuan</code>, <code>Harga Satuan</code>, <code>Jumlah</code>, <code>Toko/Supplier</code>. Otomatis mengurangi stok ke unit rumah / fasum (<code>-</code>).</li>
                                <li><strong>Otomatisasi Multi-Sheet:</strong> Sistem otomatis memproses <code>BARANG MASUK</code> terlebih dahulu agar stok terisi, lalu memproses <code>BARANG KELUAR</code>.</li>
                                <li><strong>Format inventaris lama:</strong> Format satu sheet dengan <code>Nama Material</code>, <code>Kategori</code>, <code>Satuan</code>, <code>Harga Satuan</code>, <code>Sisa Stok</code>, dan <code>Gudang</code> tetap didukung.</li>
                            </ul>
                        </div>

                        @include('livewire.logistik.partials.import-validation-guide')
                        @include('livewire.logistik.partials.import-file-field')
                    @else
                        <!-- Validation Report Results -->
                        <div class="alert alert-success d-flex align-items-center gap-3 mb-3">
                            <div class="fs-3 text-success" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 16 16" fill="currentColor"><path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16m3.97-9.03-4.5 4.5a.75.75 0 0 1-1.06 0l-2-2a.75.75 0 0 1 1.06-1.06L6.94 9.88l3.97-3.97a.75.75 0 0 1 1.06 1.06"/></svg></div>
                            <div>
                                <h6 class="fw-bold mb-1">Validasi Impor Selesai!</h6>
                                <p class="mb-0 small">Seluruh baris data pada berkas Excel telah diproses dan divalidasi ke database.</p>
                            </div>
                        </div>

                        <!-- Summary Cards -->
                        <div class="row g-2 mb-3 text-center">
                            <div class="col-3">
                                <div class="p-2 border rounded bg-body-tertiary">
                                    <span class="d-block text-secondary extra-small fw-bold text-uppercase">Total Baris</span>
                                    <span class="fs-5 fw-bold text-body">{{ $importResultSummary['totalRows'] }}</span>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="p-2 border rounded bg-success-subtle text-success">
                                    <span class="d-block extra-small fw-bold text-uppercase">Sukses Diproses</span>
                                    <span class="fs-5 fw-bold">{{ $importResultSummary['successfulRows'] }}</span>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="p-2 border rounded bg-warning-subtle text-warning">
                                    <span class="d-block extra-small fw-bold text-uppercase">Material Baru</span>
                                    <span class="fs-5 fw-bold">{{ $importResultSummary['materialsImported'] }}</span>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="p-2 border rounded bg-info-subtle text-info">
                                    <span class="d-block extra-small fw-bold text-uppercase">Log Transaksi</span>
                                    <span class="fs-5 fw-bold">{{ $importResultSummary['transactionsImported'] }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Detailed Row Logs -->
                        <h6 class="fw-bold extra-small text-uppercase text-secondary mb-2">Rincian Status per Baris</h6>
                        <div class="table-responsive border rounded" style="max-height: 250px; overflow-y: auto;">
                            <table class="table table-sm table-striped align-middle mb-0 extra-small table-allow-wrap">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th style="width: 60px;">Baris Data</th>
                                        <th>Material</th>
                                        <th>Status Validasi</th>
                                        <th>Keterangan Sistem</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($importResultSummary['logs'] as $log)
                                        <tr>
                                            <td class="fw-mono text-center">#{{ max(1, (int) $log['row'] - 1) }}</td>
                                            <td class="fw-semibold">{{ $log['item'] }}</td>
                                            <td>
                                                @if($log['status'] === 'success')
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle">VALID & DIPROSES</span>
                                                @else
                                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">DILEWATI</span>
                                                @endif
                                            </td>
                                            <td class="text-secondary">{{ $log['message'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                <div class="modal-footer border-top bg-body-tertiary rounded-bottom-4">
                    @if(!$importResultSummary)
                        <button type="button" class="btn btn-secondary fw-semibold" x-on:click="close()">Batal</button>
                        <button type="button" class="btn btn-primary fw-semibold" wire:click="importExcel" wire:loading.attr="disabled">
                            <svg width="14" height="14" fill="currentColor" class="me-1" viewBox="0 0 16 16"><path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5"/><path d="M7.646 1.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1-.708.708L8.5 2.707V10.5a.5.5 0 0 1-1 0V2.707L5.354 4.854a.5.5 0 1 1-.708-.708z"/></svg>
                            Proses & Validasi Import
                        </button>
                    @else
                        <button type="button" class="btn btn-success fw-semibold px-4" x-on:click="close()">Tutup & Selesai</button>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endteleport
    @endif

    <!-- Loss / Batch Stock Correction Modal -->
    @if($showLossModal && $lossBatch)
    @teleport('body')
    <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" aria-modal="true" role="dialog" aria-labelledby="material-loss-title"
        x-data="{
            opener: document.activeElement,
            init() { this.$nextTick(() => this.focusables()[0]?.focus()); },
            focusables() { return [...this.$refs.dialog.querySelectorAll('button, input, select, textarea, a[href]')].filter(element => !element.disabled && element.offsetParent !== null); },
            close() {
                const opener = this.opener;
                this.$wire.set('showLossModal', false);
                window.setTimeout(() => opener?.focus(), 80);
            },
            trap(event) {
                const items = this.focusables();
                if (!items.length) return;
                const first = items[0];
                const last = items[items.length - 1];
                if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
                if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
            }
        }"
        x-ref="dialog"
        @keydown.escape.stop="close()"
        @keydown.tab="trap($event)"
    >
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header border-bottom py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning p-2" style="width: 32px; height: 32px;">
                            <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5m.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2"/></svg>
                        </span>
                        <h5 id="material-loss-title" class="modal-title font-outfit fw-bold text-body mb-0">Koreksi Stok / Material Hilang</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-icon" x-on:click="close()" aria-label="Tutup dialog koreksi hilang"><svg width="16" height="16" fill="currentColor" aria-hidden="true"><use href="#i-x"/></svg></button>
                </div>
                <form wire:submit="saveMaterialLoss">
                    <div class="modal-body p-4">
                        <div class="card bg-body-tertiary border p-3 rounded-3 mb-3">
                            <div class="row g-3 small">
                                <div class="col-md-5">
                                    <span class="text-secondary d-block extra-small text-uppercase fw-bold mb-1">Material</span>
                                    <div class="d-flex flex-wrap align-items-baseline gap-1">
                                        <span class="fw-bold text-body">{{ $lossBatch->material?->name }}</span>
                                        @if ($lossBatch->material?->code)
                                            <span class="font-mono text-secondary small text-nowrap">{{ $lossBatch->material->code }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-md-7">
                                    <span class="text-secondary d-block extra-small text-uppercase fw-bold mb-1">Kode Batch</span>
                                    <div class="d-flex flex-wrap align-items-baseline gap-1">
                                        <span class="font-mono fw-semibold text-body text-nowrap">{{ $lossBatch->entry_code }}</span>
                                        <span class="text-secondary small text-nowrap">({{ $lossBatch->warehouse?->name ?? $lossBatch->material?->warehouse?->name ?? '-' }})</span>
                                    </div>
                                </div>
                                <div class="col-6 col-md-4">
                                    <span class="text-secondary d-block extra-small text-uppercase fw-bold mb-1 text-nowrap">Harga Satuan Batch</span>
                                    <span class="font-mono fw-semibold text-body text-nowrap">Rp {{ number_format((float) $lossBatch->unit_price, 0, ',', '.') }}</span>
                                </div>
                                <div class="col-6 col-md-4">
                                    <span class="text-secondary d-block extra-small text-uppercase fw-bold mb-1 text-nowrap">Sisa Tersedia</span>
                                    <span class="font-mono fw-bold text-success text-nowrap">{{ rtrim(rtrim(number_format((float) $lossBatch->available_quantity, 2, ',', '.'), '0'), ',') }} {{ $lossBatch->material?->unit }}</span>
                                </div>
                                <div class="col-12 col-md-4">
                                    <span class="text-secondary d-block extra-small text-uppercase fw-bold mb-1 text-nowrap">Estimasi Kerugian</span>
                                    <span class="font-mono fw-bold text-danger text-nowrap">Rp {{ number_format(max(0, (float) (is_numeric($lossQuantity) ? $lossQuantity : 0)) * (float) $lossBatch->unit_price, 0, ',', '.') }}</span>
                                </div>
                            </div>
                            @if ($lossBatchUsed > 0)
                                <div class="mt-3 pt-2 border-top extra-small text-secondary">
                                    Batch ini sudah dialokasikan sebanyak <strong class="text-body font-mono">{{ rtrim(rtrim(number_format($lossBatchUsed, 2, ',', '.'), '0'), ',') }} {{ $lossBatch->material?->unit }}</strong>; sisa stok bebas tetap dapat dikoreksi sebagai material hilang.
                                </div>
                            @endif
                        </div>

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label for="loss-quantity" class="form-label font-semibold small text-secondary">Jumlah Hilang ({{ $lossBatch->material?->unit }}) <span class="text-danger">*</span></label>
                                <input id="loss-quantity" type="number" step="0.01" min="0.01" max="{{ (float) $lossBatch->available_quantity }}" wire:model.live.debounce.200ms="lossQuantity" class="form-control font-mono fw-bold" style="min-height: 44px;" placeholder="0" />
                                @error('lossQuantity') <span class="text-danger extra-small d-block mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-sm-6">
                                <label for="loss-date" class="form-label font-semibold small text-secondary">Tanggal Kejadian <span class="text-danger">*</span></label>
                                <input id="loss-date" type="date" wire:model="lossDate" max="{{ now()->toDateString() }}" class="form-control font-mono" style="min-height: 44px;" />
                                @error('lossDate') <span class="text-danger extra-small d-block mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-12">
                                <label for="loss-cluster" class="form-label font-semibold small text-secondary">Bebankan ke Cluster <span class="text-danger">*</span></label>
                                <select id="loss-cluster" wire:model.live="lossClusterId" class="form-select" style="min-height: 44px;" @disabled((bool) auth()->user()?->soleClusterId())>
                                    <option value="">Pilih Cluster</option>
                                    @foreach ($lossClusters as $clusterOption)
                                        <option value="{{ $clusterOption->id }}">{{ $clusterOption->name }}</option>
                                    @endforeach
                                </select>
                                @error('lossClusterId') <span class="text-danger extra-small d-block mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-12">
                                <label for="loss-reason" class="form-label font-semibold small text-secondary">Alasan / Keterangan <span class="text-danger">*</span></label>
                                <textarea id="loss-reason" wire:model="lossReason" rows="2" class="form-control" placeholder="Contoh: Sisa 2 lembar hilang setelah pemasangan blok A-01"></textarea>
                                @error('lossReason') <span class="text-danger extra-small d-block mt-1">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        @if ($lossPreview)
                            <div class="alert alert-warning mt-3 mb-0 small" role="status">
                                <strong>Aturan Batch Termahal:</strong> Material ini sudah memiliki catatan hilang di cluster tersebut pada batch <span class="font-mono fw-semibold">{{ $lossPreview['other_entry_code'] }}</span> (Rp {{ number_format($lossPreview['other_batch_cost'], 0, ',', '.') }}).
                                @if ($lossPreview['will_be_counted'])
                                    Stok tetap dikurangi, dan karena batch ini lebih mahal (Rp {{ number_format($lossPreview['projected_cost'], 0, ',', '.') }}), kerugian cluster akan dihitung dari batch ini.
                                @else
                                    Stok tetap dikurangi, namun biaya cluster tetap hanya menghitung batch termahal (Rp {{ number_format($lossPreview['other_batch_cost'], 0, ',', '.') }}).
                                @endif
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer border-top bg-body-tertiary rounded-bottom-4 py-3 px-4 d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-secondary fw-semibold px-3" style="min-height: 44px;" x-on:click="close()">Batal</button>
                        <button type="submit" class="btn btn-success fw-semibold px-4" style="min-height: 44px;" wire:loading.attr="disabled" wire:target="saveMaterialLoss">
                            <span wire:loading.remove wire:target="saveMaterialLoss">Simpan Koreksi</span>
                            <span wire:loading wire:target="saveMaterialLoss">Menyimpan…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endteleport
    @endif

    <!-- View Material Image Modal -->
    @if($showImageModal)
    @teleport('body')
    <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" aria-modal="true" role="dialog">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title font-outfit fw-bold d-flex align-items-center gap-2">
                        <svg width="18" height="18" fill="currentColor" class="text-info" viewBox="0 0 16 16"><path d="M10.5 8a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0"/><path d="M0 8s3-5.5 8-5.5S16 8 16 8s-3 5.5-8 5.5S0 8 0 8m8 3.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7"/></svg>
                        Foto Material: {{ $viewingImageMaterialName }}
                    </h5>
                    <button type="button" class="btn-close" wire:click="$set('showImageModal', false)"></button>
                </div>
                <div class="modal-body p-3 text-center bg-dark-subtle">
                    <img src="{{ $viewingImageUrl }}" alt="{{ $viewingImageMaterialName }}" class="img-fluid rounded-3 border shadow" style="max-height: 480px; object-fit: contain;" />
                </div>
                <div class="modal-footer border-top bg-body-tertiary rounded-bottom-4 justify-content-between">
                    <a href="{{ $viewingImageUrl }}" target="_blank" download class="btn btn-outline-primary btn-sm fw-semibold d-inline-flex align-items-center gap-1">
                        <svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16"><path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5"/><path d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708z"/></svg> Unduh Foto
                    </a>
                    <button type="button" class="btn btn-secondary btn-sm fw-semibold" wire:click="$set('showImageModal', false)">Tutup</button>
                </div>
            </div>
        </div>
    </div>
    @endteleport
    @endif
</div>
