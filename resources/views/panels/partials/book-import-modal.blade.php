{{--
    Modal impor katalog buku (CSV/XLSX). Membaca session(App\Support\BookImport::SESSION_KEY).
--}}
@php
    $bookImport = session(\App\Support\BookImport::SESSION_KEY);
    $bookImportResult = session(\App\Support\BookImport::SESSION_KEY.'_result');
@endphp

<div class="super-modal-overlay member-import-modal" id="book-import-modal" role="dialog" aria-modal="true" aria-labelledby="book-import-title" onclick="if(event.target===this)closeModal('book-import-modal')">
    <div class="super-modal-content super-modal-lg">
        <div class="super-modal-header">
            <div>
                <h3 class="super-modal-title" id="book-import-title"><x-icon name="upload"/> Import Katalog Buku</h3>
                <p class="super-modal-sub">Unggah CSV atau Excel (.xlsx), periksa hasil validasi, lalu simpan judul yang valid.</p>
            </div>
            <button type="button" class="super-modal-close" aria-label="Tutup" onclick="closeModal('book-import-modal')">&times;</button>
        </div>

        @if(session('import_error'))
            <div class="member-import-alert member-import-alert-error" role="alert"><x-icon name="triangle-alert"/> {{ session('import_error') }}</div>
        @endif

        @if(! $bookImport)
            <form method="POST" action="{{ route('books.import.preview') }}" enctype="multipart/form-data" id="book-import-upload-form">
                @csrf
                <label for="book-import-file" class="member-import-dropzone" id="book-import-dropzone">
                    <x-icon name="upload" size="28"/>
                    <strong>Pilih atau tarik berkas ke sini</strong>
                    <span>Format didukung: CSV dan Excel (.xlsx) · Maksimal 5 MB · Maksimal 500 baris data</span>
                    <span class="member-import-file-name" id="book-import-file-name">Belum ada berkas dipilih</span>
                    <input id="book-import-file" name="file" type="file" accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                </label>
                <div class="member-import-template-note">
                    <x-icon name="file-text"/>
                    <span>Kolom wajib: <b>judul</b> dan <b>pengarang</b>. Opsional: kategori, isbn, ddc, penerbit, tahun, rak, eksemplar.</span>
                    <a href="{{ route('books.import.template') }}">Unduh templat CSV</a>
                </div>
                <div class="super-modal-footer">
                    <button type="button" class="btn-member-outline" onclick="closeModal('book-import-modal')">Batal</button>
                    <button type="submit" class="btn-member-primary"><x-icon name="search"/> Validasi &amp; Pratinjau</button>
                </div>
            </form>
        @else
            @php($summary = $bookImport['summary'])
            <div class="member-import-file-header">
                <div><x-icon name="file-text"/><span><b>{{ $bookImport['filename'] }}</b><small>{{ $summary['total'] }} baris data dibaca</small></span></div>
                <form method="POST" action="{{ route('books.import.cancel') }}">@csrf<button class="member-import-link-button" type="submit">Ganti berkas</button></form>
            </div>

            @if(! empty($bookImport['truncated']))
                <div class="member-import-alert member-import-alert-warning"><x-icon name="triangle-alert"/> Berkas berisi lebih dari 500 baris. Hanya 500 baris pertama yang ditampilkan dan dapat diimpor.</div>
            @endif

            <div class="member-import-summary" aria-label="Ringkasan validasi impor">
                <div><strong>{{ $summary['total'] }}</strong><span>Total Dibaca</span></div>
                <div class="is-valid"><strong>{{ $summary['valid'] }}</strong><span>Siap Diimpor</span></div>
                <div class="is-duplicate"><strong>{{ $summary['duplicate'] }}</strong><span>Duplikat</span></div>
                <div class="is-invalid"><strong>{{ $summary['invalid'] }}</strong><span>Perlu Diperbaiki</span></div>
            </div>

            <form method="POST" action="{{ route('books.import.store') }}" id="book-import-confirm-form">
                @csrf
                <div class="member-import-preview-header">
                    <span>Centang judul yang ingin disimpan</span>
                    <label><input type="checkbox" id="book-import-select-all" checked> Pilih semua yang valid</label>
                </div>
                <div class="member-import-preview-table-wrap">
                    <table class="member-import-preview-table">
                        <thead><tr><th>Pilih</th><th>Baris</th><th>Judul</th><th>Pengarang</th><th>Kategori &amp; Rak</th><th>Eksemplar</th><th>Status Validasi</th></tr></thead>
                        <tbody>
                            @foreach($bookImport['rows'] as $index => $row)
                                @php($isValid = $row['status'] === 'valid')
                                <tr class="member-import-row-{{ $row['status'] }}">
                                    <td>
                                        @if($isValid)
                                            <input class="book-import-row-check" type="checkbox" name="rows[]" value="{{ $index }}" checked aria-label="Pilih baris {{ $row['line'] }}">
                                        @else
                                            <span class="member-import-unavailable">—</span>
                                        @endif
                                    </td>
                                    <td>{{ $row['line'] }}</td>
                                    <td><b>{{ $row['data']['title'] ?: '—' }}</b></td>
                                    <td>{{ $row['data']['author'] ?: '—' }}</td>
                                    <td><span>{{ $row['data']['category'] ?: '—' }}</span><small>{{ $row['data']['shelf'] ?: 'Rak belum diisi' }}</small></td>
                                    <td>{{ $row['data']['copies'] ?: 1 }}</td>
                                    <td>
                                        <span class="member-import-status member-import-status-{{ $row['status'] }}">
                                            @if($row['status'] === 'valid') <x-icon name="circle-check"/> Siap diimpor
                                            @elseif($row['status'] === 'duplicate') <x-icon name="refresh"/> Duplikat
                                            @else <x-icon name="triangle-alert"/> Tidak valid
                                            @endif
                                        </span>
                                        <small>{{ implode(' · ', $row['notes']) }}</small>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="super-modal-footer member-import-confirm-footer">
                    <a href="{{ route('books.import.errors') }}" class="btn-member-outline"><x-icon name="download"/> Unduh Laporan Galat</a>
                    <div>
                        <button type="button" class="btn-member-outline" onclick="closeModal('book-import-modal')">Simpan Nanti</button>
                        <button type="submit" class="btn-member-primary" {{ $summary['valid'] === 0 ? 'disabled' : '' }}><x-icon name="check"/> Simpan <span id="book-import-selected-count">{{ $summary['valid'] }}</span> Judul</button>
                    </div>
                </div>
            </form>
        @endif
    </div>
</div>

@if($bookImportResult)
<div class="super-modal-overlay member-import-modal" id="book-import-result-modal" role="dialog" aria-modal="true" aria-labelledby="book-import-result-title" onclick="if(event.target===this)closeModal('book-import-result-modal')">
    <div class="super-modal-content">
        <div class="member-import-result-icon"><x-icon name="circle-check" size="34"/></div>
        <h3 class="super-modal-title" id="book-import-result-title">Impor Katalog Selesai</h3>
        <p class="super-modal-sub">{{ $bookImportResult['imported'] }} judul dari <b>{{ $bookImportResult['filename'] }}</b> telah ditambahkan ke katalog dan siap dipinjam.</p>
        @if($bookImportResult['skipped'] > 0)
            <div class="member-import-alert member-import-alert-warning"><x-icon name="triangle-alert"/> {{ $bookImportResult['skipped'] }} judul dilewati karena sudah ada di katalog.</div>
        @endif
        <div class="member-import-created-list">
            @foreach(array_slice($bookImportResult['members'], 0, 5) as $b)
                <div><span>{{ $b['name'] }}</span></div>
            @endforeach
            @if(count($bookImportResult['members']) > 5)
                <small>dan {{ count($bookImportResult['members']) - 5 }} judul lainnya.</small>
            @endif
        </div>
        <div class="super-modal-footer"><button type="button" class="btn-member-primary" onclick="closeModal('book-import-result-modal')">Selesai</button></div>
    </div>
</div>
@endif
