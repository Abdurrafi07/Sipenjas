@extends('layouts.admin')

@section('title', 'Manajemen Jabatan Fungsional')
@section('page_title', 'Manajemen Jabatan Fungsional')

@section('style')
    <style>
        .master-panel {
            margin-bottom: 0;
            border: 1px solid rgba(0, 0, 0, 0.05);
            border-radius: 8px;
            box-shadow: none;
            overflow: hidden;
        }

        .master-panel .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.15rem;
            color: #4a3728;
            background: #ffffff;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            border-radius: 0;
        }

        .master-panel .card-header h5 {
            margin: 0;
            font-size: 1rem;
            font-weight: 750;
        }

        .panel-subtitle {
            margin-top: 0.2rem;
            color: #64748b;
            font-size: 0.8rem;
        }

        .table-clean {
            margin: 0;
        }

        .table-clean thead th {
            padding: 0.85rem;
            color: #637181;
            background: #ffffff;
            border-bottom: 2px solid #e7ecf1;
            font-size: 0.8rem;
            text-transform: uppercase;
            white-space: nowrap;
            vertical-align: middle;
        }

        .table-clean tbody td {
            padding: 0.9rem 0.85rem;
            color: #4a3728;
            border-color: rgba(0, 0, 0, 0.05);
            vertical-align: middle;
        }

        .name-strong {
            color: #334155;
            font-weight: 700;
        }

        .meta-text {
            color: #64748b;
            font-size: 0.8rem;
        }

        .score-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 48px;
            padding: 0.32rem 0.55rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 750;
        }

        .tone-amber {
            color: #8c6a28;
            background: #f2e7c9;
        }

        .empty-state {
            padding: 2rem 1rem;
            color: #64748b;
            text-align: center;
        }

        .action-group {
            display: flex;
            gap: 0.4rem;
            justify-content: center;
        }

        .form-surface {
            padding: 1rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            background: #ffffff;
        }

        @media (max-width: 575.98px) {}
    </style>
@endsection

@section('content')
    <section class="page-hero">
        <div>
            <h3><i class="fas fa-briefcase"></i> Manajemen Jabatan Fungsional</h3>
            <p>Kelola jabatan fungsional keahlian beserta jenjangnya.</p>
        </div>
        <button type="button" class="btn btn-sage" data-bs-toggle="modal" data-bs-target="#createModal">
            <i class="fas fa-plus"></i> Tambah Jabatan
        </button>
    </section>

    <div class="card master-panel">
        <div class="card-header">
            <div>
                <h5>Daftar Jabatan Fungsional</h5>
                <div class="panel-subtitle">Dikelompokkan berdasarkan nama jabatan. Klik Edit untuk mengelola jenjang.</div>
            </div>
        </div>
        <div class="form-surface">
            <form action="{{ route('admin.jabatan.index') }}" method="GET">
                <div class="row g-3">
                    <div class="col-lg-4 col-md-12">
                        <label class="form-label">Pencarian</label>
                        <div class="input-group">
                            <span class="input-group-text bg-transparent text-muted border-end-0"><i
                                    class="fas fa-search"></i></span>
                            <input type="text" name="search" class="form-control border-start-0 ps-0 js-auto-search"
                                placeholder="Cari nama jabatan/unit kerja..." value="{{ request('search') }}">
                        </div>
                    </div>
                </div>
            </form>
        </div>
        <div id="ajax-content">
            <div class="table-responsive-md">
                <table class="table table-clean">
                    <thead>
                        <tr>
                            <th>Nama Jabatan</th>
                            <th>Unit Kerja</th>
                            <th class="text-center">Total Pegawai</th>
                            <th class="text-center">Dibuat</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($jabatan as $item)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.jabatan.detail', $item->nama_jabatan) }}"
                                        class="text-decoration-none">
                                        <div class="name-strong">{{ $item->nama_jabatan }}</div>
                                    </a>
                                </td>
                                <td>
                                    <div class="meta-text">{{ $item->nama_unit ?? '-' }}</div>
                                </td>
                                <td class="text-center">
                                    <span class="score-pill tone-amber">{{ $item->pegawai_count }}</span>
                                </td>
                                <td class="text-center">
                                    <div class="meta-text">{{ \Carbon\Carbon::parse($item->created_at)->format('d-m-Y') }}</div>
                                </td>
                                <td class="text-center">
                                    <div class="action-group">
                                        <button type="button" class="btn btn-sm btn-outline-warning btn-edit"
                                            data-bs-toggle="modal" data-bs-target="#editModal"
                                            data-id="{{ $item->id }}" 
                                            data-nama="{{ $item->nama_jabatan }}"
                                            data-unit="{{ $item->unit_kerja_id }}"
                                            data-jenjang="{{ $item->jenjang_ids }}" title="Edit Grup">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="{{ route('admin.jabatan.detail', $item->nama_jabatan) }}"
                                            class="btn btn-sm btn-outline-secondary" title="Lihat Jenjang">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="empty-state"><i class="fas fa-inbox d-block mb-2 fs-4"></i>Belum ada
                                    jabatan fungsional. <a href="#" data-bs-toggle="modal" data-bs-target="#createModal">Buat yang pertama!</a></td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($jabatan->hasPages())
                {{ $jabatan->links() }}
            @endif
        </div>
    </div>

    <!-- Create Modal -->
    <div class="modal fade" id="createModal" tabindex="-1" aria-labelledby="createModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('admin.jabatan.store') }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="createModalLabel"><i class="fas fa-plus"></i> Tambah Jabatan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="unit_kerja_id" class="form-label">Unit Kerja <span class="text-danger">*</span></label>
                            <select id="unit_kerja_id" name="unit_kerja_id"
                                class="form-select @error('unit_kerja_id') is-invalid @enderror" required>
                                <option value="">-- Pilih Unit Kerja --</option>
                                @foreach ($unitKerjaList as $unitKerja)
                                    <option value="{{ $unitKerja->id }}" @selected((string) old('unit_kerja_id') === (string) $unitKerja->id)>
                                        {{ $unitKerja->nama_unit }}
                                    </option>
                                @endforeach
                            </select>
                            @if(!old('_method'))
                                @error('unit_kerja_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="mb-3">
                            <label for="nama_jabatan" class="form-label">Nama Jabatan <span class="text-danger">*</span></label>
                            <input type="text" id="nama_jabatan" name="nama_jabatan"
                                class="form-control @error('nama_jabatan') is-invalid @enderror"
                                list="nama_jabatan_list"
                                placeholder="Contoh: Analis Kebijakan"
                                value="{{ old('_method') ? '' : old('nama_jabatan') }}" required>
                            <datalist id="nama_jabatan_list">
                                @foreach ($namaJabatanList as $nj)
                                    <option value="{{ $nj }}">
                                @endforeach
                            </datalist>
                            @if(!old('_method'))
                                @error('nama_jabatan')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="mb-3">
                            <label class="form-label d-block">Jenjang (Pilih minimal satu) <span class="text-danger">*</span></label>
                            <div class="card p-3 shadow-none @if(!old('_method')) @error('jenjang_jabatan_id') border-danger @enderror @endif" style="max-height: 200px; overflow-y: auto;">
                                @foreach ($jenjangList as $jenjang)
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" name="jenjang_jabatan_id[]" 
                                            value="{{ $jenjang->id }}" id="jenjang_{{ $jenjang->id }}"
                                            @checked(!old('_method') && is_array(old('jenjang_jabatan_id')) && in_array($jenjang->id, old('jenjang_jabatan_id')))>
                                        <label class="form-check-label" style="cursor: pointer;" for="jenjang_{{ $jenjang->id }}">
                                            {{ $jenjang->nama_jenjang }}
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                            @if(!old('_method'))
                                @error('jenjang_jabatan_id')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="mb-3">
                            <label for="kategori" class="form-label">Kategori</label>
                            <input type="text" id="kategori" class="form-control" value="Keahlian" readonly>
                            <input type="hidden" name="kategori" value="Keahlian">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Modal (Group) -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="editForm" method="POST" action="{{ old('edit_id') ? route('admin.jabatan.update', old('edit_id')) : '' }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" id="edit_id" name="edit_id" value="{{ old('edit_id') }}">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="editModalLabel"><i class="fas fa-edit"></i> Edit Jabatan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @if(old('_method') == 'PUT' && $errors->has('jenjang_jabatan_id'))
                            <div class="alert alert-danger py-2 px-3 mb-3" style="font-size: 0.85rem;">
                                <i class="fas fa-exclamation-triangle me-1"></i> {{ $errors->first('jenjang_jabatan_id') }}
                            </div>
                        @else
                            <div class="alert alert-info py-2 px-3 mb-3" style="font-size: 0.85rem;">
                                <i class="fas fa-info-circle me-1"></i> Perubahan pada <strong>Nama Jabatan</strong> dan <strong>Unit Kerja</strong> akan otomatis diterapkan ke seluruh jenjang di bawah jabatan ini.
                            </div>
                        @endif

                        <div class="mb-3">
                            <label for="edit_unit_kerja_id" class="form-label">Unit Kerja <span class="text-danger">*</span></label>
                            <select id="edit_unit_kerja_id" name="unit_kerja_id"
                                class="form-select @if(old('_method') == 'PUT') @error('unit_kerja_id') is-invalid @enderror @endif" required>
                                <option value="">-- Pilih Unit Kerja --</option>
                                @foreach ($unitKerjaList as $unitKerja)
                                    <option value="{{ $unitKerja->id }}" @selected(old('_method') == 'PUT' && (string) old('unit_kerja_id') === (string) $unitKerja->id)>
                                        {{ $unitKerja->nama_unit }}
                                    </option>
                                @endforeach
                            </select>
                            @if(old('_method') == 'PUT')
                                @error('unit_kerja_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="mb-3">
                            <label for="edit_nama_jabatan" class="form-label">Nama Jabatan <span class="text-danger">*</span></label>
                            <input type="text" id="edit_nama_jabatan" name="nama_jabatan"
                                class="form-control @if(old('_method') == 'PUT') @error('nama_jabatan') is-invalid @enderror @endif"
                                list="nama_jabatan_list"
                                value="{{ old('_method') == 'PUT' ? old('nama_jabatan') : '' }}" required>
                            @if(old('_method') == 'PUT')
                                @error('nama_jabatan')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="mb-3">
                            <label class="form-label d-block">Jenjang (Pilih minimal satu) <span class="text-danger">*</span></label>
                            <div class="card p-3 shadow-none @if(old('_method') == 'PUT') @error('jenjang_jabatan_id') border-danger @enderror @endif" style="max-height: 200px; overflow-y: auto;">
                                @foreach ($jenjangList as $jenjang)
                                    <div class="form-check mb-2">
                                        <input class="form-check-input edit-jenjang-check" type="checkbox" name="jenjang_jabatan_id[]" 
                                            value="{{ $jenjang->id }}" id="edit_jenjang_{{ $jenjang->id }}"
                                            @checked(old('_method') == 'PUT' && is_array(old('jenjang_jabatan_id')) && in_array($jenjang->id, old('jenjang_jabatan_id')))>
                                        <label class="form-check-label" style="cursor: pointer;" for="edit_jenjang_{{ $jenjang->id }}">
                                            {{ $jenjang->nama_jenjang }}
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Re-open modal if validation fails
            @if($errors->any())
                @if(old('_method') == 'PUT')
                    var editModal = new bootstrap.Modal(document.getElementById('editModal'));
                    editModal.show();
                @else
                    var createModal = new bootstrap.Modal(document.getElementById('createModal'));
                    createModal.show();
                @endif
            @endif

            // Handle edit button click
            const initEditButtons = () => {
                const editButtons = document.querySelectorAll('.btn-edit');
                editButtons.forEach(button => {
                    button.addEventListener('click', function() {
                        const id = this.getAttribute('data-id');
                        const nama = this.getAttribute('data-nama');
                        const unit = this.getAttribute('data-unit');
                        const jenjangString = this.getAttribute('data-jenjang') || '';
                        
                        const form = document.getElementById('editForm');
                        form.action = `/admin/jabatan/${id}`;
                        document.getElementById('edit_id').value = id;
                        
                        // Only populate if we don't have old validation errors for PUT
                        @if(old('_method') != 'PUT')
                            document.getElementById('edit_nama_jabatan').value = nama;
                            document.getElementById('edit_unit_kerja_id').value = unit;
                            
                            // Check the appropriate checkboxes
                            const jenjangIds = jenjangString.split(',').map(s => s.trim());
                            const checkboxes = document.querySelectorAll('.edit-jenjang-check');
                            checkboxes.forEach(cb => {
                                if (jenjangIds.includes(cb.value)) {
                                    cb.checked = true;
                                } else {
                                    cb.checked = false;
                                }
                            });
                        @endif
                    });
                });
            };
            initEditButtons();

            const form = document.querySelector('form[method="GET"], .filter-card form');
            if (!form) return;

            const contentContainer = document.getElementById('ajax-content');

            const submitFilter = function () {
                const url = new URL(form.action || window.location.href);
                const formData = new FormData(form);
                const params = new URLSearchParams(formData);
                url.search = params.toString();

                if (contentContainer) contentContainer.style.opacity = '0.5';

                fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(response => response.text())
                    .then(html => {
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');

                        const newContent = doc.getElementById('ajax-content');
                        if (newContent && contentContainer) {
                            contentContainer.innerHTML = newContent.innerHTML;
                            contentContainer.style.opacity = '1';
                        }

                        window.history.replaceState({}, '', url);
                        initEditButtons();
                    })
                    .catch(() => { if (contentContainer) contentContainer.style.opacity = '1'; });
            };

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                submitFilter();
            });

            form.querySelectorAll('select, .js-auto-filter').forEach(function (input) {
                input.addEventListener('change', submitFilter);
            });

            let searchTimer;
            form.querySelectorAll('.js-auto-search').forEach(function (input) {
                input.addEventListener('input', function () {
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(submitFilter, 500);
                });
            });
        });
    </script>
@endsection