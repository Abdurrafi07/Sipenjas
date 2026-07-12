@extends('layouts.admin')

@section('title', 'Manajemen Unit Kerja')
@section('page_title', 'Manajemen Unit Kerja')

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
            border-bottom: 1px solid #e8edf2;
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

        .empty-state {
            padding: 2rem 1rem;
            color: #64748b;
            text-align: center;
        }

        .action-group {
            display: flex;
            gap: 0.4rem;
            justify-content: flex-end;
        }

        .form-surface {
            padding: 1rem;
            border-bottom: 1px solid #e7ecf1;
            background: #ffffff;
        }

        @media (max-width: 575.98px) {}
    </style>
@endsection

@section('content')
    <section class="page-hero">
        <div>
            <h3><i class="fas fa-building"></i> Manajemen Unit Kerja</h3>
            <p>Kelola daftar unit kerja yang tersedia dalam sistem.</p>
        </div>
        <button type="button" class="btn btn-sage" data-bs-toggle="modal" data-bs-target="#createModal">
            <i class="fas fa-plus"></i> Tambah Unit Kerja
        </button>
    </section>

    <div class="card master-panel">
        <div class="card-header">
            <div>
                <h5>Daftar Unit Kerja</h5>
                <div class="panel-subtitle">Jumlah pegawai valid yang terdaftar pada setiap unit kerja.</div>
            </div>
        </div>
        <div class="form-surface">
            <form action="{{ route('admin.unit-kerja.index') }}" method="GET">
                <div class="row g-3">
                    <div class="col-lg-4 col-md-12">
                        <label class="form-label">Pencarian</label>
                        <div class="input-group">
                            <span class="input-group-text bg-transparent text-muted border-end-0"><i
                                    class="fas fa-search"></i></span>
                            <input type="text" name="search" class="form-control border-start-0 ps-0 js-auto-search"
                                placeholder="Cari nama unit kerja..." value="{{ request('search') }}">
                        </div>
                    </div>
                </div>
            </form>
        </div>
        <div id="ajax-content">
            <div class="table-responsive">
                <table class="table table-clean">
                    <thead>
                        <tr>
                            <th>Nama Unit Kerja</th>
                            <th class="text-center">Total Pegawai</th>
                            <th class="text-center">Dibuat</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($unitKerja as $item)
                            <tr>
                                <td>
                                    <div class="name-strong">{{ $item->nama_unit }}</div>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-primary">{{ $item->pegawai_count }}</span>
                                </td>
                                <td class="text-center">
                                    <div class="meta-text">{{ $item->created_at->format('d-m-Y') }}</div>
                                </td>
                                <td class="text-center">
                                    <div class="action-group">
                                        <button type="button" class="btn btn-sm btn-outline-warning btn-edit" 
                                            data-bs-toggle="modal" data-bs-target="#editModal"
                                            data-id="{{ $item->id }}" data-nama="{{ $item->nama_unit }}" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form action="{{ route('admin.unit-kerja.destroy', $item) }}" method="POST"
                                            style="display: inline-block;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"
                                                onclick="confirmAction(event, 'Yakin ingin menghapus? Unit kerja yang masih digunakan pegawai tidak dapat dihapus.')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty-state"><i class="fas fa-inbox d-block mb-2 fs-4"></i>Belum ada unit
                                    kerja. <a href="#" data-bs-toggle="modal" data-bs-target="#createModal">Buat yang pertama!</a></td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($unitKerja->hasPages())
                {{ $unitKerja->links() }}
            @endif
        </div>
    </div>

    <!-- Create Modal -->
    <div class="modal fade" id="createModal" tabindex="-1" aria-labelledby="createModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('admin.unit-kerja.store') }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="createModalLabel"><i class="fas fa-plus"></i> Tambah Unit Kerja</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="nama_unit" class="form-label">Nama Unit Kerja <span class="text-danger">*</span></label>
                            <input type="text" id="nama_unit" name="nama_unit"
                                class="form-control @error('nama_unit') is-invalid @enderror"
                                value="{{ old('_method') ? '' : old('nama_unit') }}" required>
                            @if(!$errors->has('_method'))
                                @error('nama_unit')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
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

    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="editForm" method="POST" action="{{ old('edit_id') ? route('admin.unit-kerja.update', old('edit_id')) : '' }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" id="edit_id" name="edit_id" value="{{ old('edit_id') }}">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editModalLabel"><i class="fas fa-edit"></i> Edit Unit Kerja</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_nama_unit" class="form-label">Nama Unit Kerja <span class="text-danger">*</span></label>
                            <input type="text" id="edit_nama_unit" name="nama_unit"
                                class="form-control @if(old('_method') == 'PUT') @error('nama_unit') is-invalid @enderror @endif"
                                value="{{ old('_method') == 'PUT' ? old('nama_unit') : '' }}" required>
                            @if(old('_method') == 'PUT')
                                @error('nama_unit')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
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
                    // Set correct action URL for edit form from old input if possible, 
                    // or just let it fail nicely (ideally we pass the id in old input)
                    // As a workaround, the form will submit to whatever URL it had, we just show the modal.
                    editModal.show();
                @else
                    var createModal = new bootstrap.Modal(document.getElementById('createModal'));
                    createModal.show();
                @endif
            @endif

            // Handle edit button click
            const editButtons = document.querySelectorAll('.btn-edit');
            editButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    const nama = this.getAttribute('data-nama');
                    
                    const form = document.getElementById('editForm');
                    form.action = `/admin/unit-kerja/${id}`;
                    document.getElementById('edit_id').value = id;
                    
                    // Only populate if we don't have old validation errors for PUT
                    @if(old('_method') != 'PUT')
                        document.getElementById('edit_nama_unit').value = nama;
                    @endif
                });
            });

            // AJAX Filter handling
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
                        
                        // Re-attach edit event listeners on new content
                        const newEditButtons = document.querySelectorAll('.btn-edit');
                        newEditButtons.forEach(button => {
                            button.addEventListener('click', function() {
                                const id = this.getAttribute('data-id');
                                const nama = this.getAttribute('data-nama');
                                document.getElementById('editForm').action = `/admin/unit-kerja/${id}`;
                                document.getElementById('edit_nama_unit').value = nama;
                            });
                        });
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