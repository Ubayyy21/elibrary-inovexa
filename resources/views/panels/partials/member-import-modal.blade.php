{{--
    Modal impor anggota (CSV/Excel). Dipakai bersama oleh panel mem & circ.
    Membaca session('members_import') sebagai hasil pratinjau yang tertunda.
--}}
@php
    $pendingImport = session('members_import');
    $importResult = session('members_import_result');
@endphp

<div class="super-modal-overlay member-import-modal" id="member-import-modal" role="dialog" aria-modal="true" aria-labelledby="member-import-title" onclick="if(event.target === this) closeModal('member-import-modal')">
    <div class="super-modal-content super-modal-lg">
        <div class="super-modal-header">
            <div>
                <h3 class="super-modal-title" id="member-import-title"><x-icon name="upload"/> Import Data Anggota</h3>
                <p class="super-modal-sub">Unggah CSV atau Excel (.xlsx), periksa hasil validasi, lalu simpan anggota yang valid.</p>
            </div>
            <button type="button" class="super-modal-close" aria-label="Tutup" onclick="closeModal('member-import-modal')">&times;</button>
        </div>

        @if(session('import_error'))
            <div class="member-import-alert member-import-alert-error" role="alert"><x-icon name="triangle-alert"/> {{ session('import_error') }}</div>
        @endif

        @if(! $pendingImport)
            <form method="POST" action="{{ route('members.import.preview') }}" enctype="multipart/form-data" id="member-import-upload-form">
                @csrf
                <label for="member-import-file" class="member-import-dropzone" id="member-import-dropzone">
                    <x-icon name="upload" size="28"/>
                    <strong>Pilih atau tarik berkas ke sini</strong>
                    <span>Format didukung: CSV dan Excel (.xlsx) · Maksimal 5 MB · Maksimal 500 baris data</span>
                    <span class="member-import-file-name" id="member-import-file-name">Belum ada berkas dipilih</span>
                    <input id="member-import-file" name="file" type="file" accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                </label>
                @error('file')
                    <p class="member-import-field-error">{{ $message }}</p>
                @enderror

                <div class="member-import-template-note">
                    <x-icon name="file-text"/>
                    <span>Kolom wajib: <b>nama</b> dan <b>nik</b>. Kolom opsional: email, telepon, kategori, alamat.</span>
                    <a href="{{ route('members.import.template') }}">Unduh templat CSV</a>
                </div>

                <div class="super-modal-footer">
                    <button type="button" class="btn-member-outline" onclick="closeModal('member-import-modal')">Batal</button>
                    <button type="submit" class="btn-member-primary"><x-icon name="search"/> Validasi &amp; Pratinjau</button>
                </div>
            </form>
        @else
            @php($summary = $pendingImport['summary'])
            <div class="member-import-file-header">
                <div><x-icon name="file-text"/><span><b>{{ $pendingImport['filename'] }}</b><small>{{ $summary['total'] }} baris data dibaca</small></span></div>
                <form method="POST" action="{{ route('members.import.cancel') }}">@csrf<button class="member-import-link-button" type="submit">Ganti berkas</button></form>
            </div>

            @if(! empty($pendingImport['truncated']))
                <div class="member-import-alert member-import-alert-warning"><x-icon name="triangle-alert"/> Berkas berisi lebih dari 500 baris. Hanya 500 baris pertama yang ditampilkan dan dapat diimpor.</div>
            @endif

            <div class="member-import-summary" aria-label="Ringkasan validasi impor">
                <div><strong>{{ $summary['total'] }}</strong><span>Total Dibaca</span></div>
                <div class="is-valid"><strong>{{ $summary['valid'] }}</strong><span>Siap Diimpor</span></div>
                <div class="is-duplicate"><strong>{{ $summary['duplicate'] }}</strong><span>Duplikat</span></div>
                <div class="is-invalid"><strong>{{ $summary['invalid'] }}</strong><span>Perlu Diperbaiki</span></div>
            </div>

            <form method="POST" action="{{ route('members.import.store') }}" id="member-import-confirm-form">
                @csrf
                <div class="member-import-preview-header">
                    <span>Centang anggota yang ingin disimpan</span>
                    <label><input type="checkbox" id="member-import-select-all" checked> Pilih semua yang valid</label>
                </div>
                <div class="member-import-preview-table-wrap">
                    <table class="member-import-preview-table">
                        <thead><tr><th>Pilih</th><th>Baris</th><th>Nama</th><th>NIK</th><th>Kontak &amp; Kategori</th><th>Status Validasi</th></tr></thead>
                        <tbody>
                            @foreach($pendingImport['rows'] as $index => $row)
                                @php($isValid = $row['status'] === 'valid')
                                <tr class="member-import-row-{{ $row['status'] }}">
                                    <td>
                                        @if($isValid)
                                            <input class="member-import-row-check" type="checkbox" name="rows[]" value="{{ $index }}" checked aria-label="Pilih baris {{ $row['line'] }}">
                                        @else
                                            <span class="member-import-unavailable">—</span>
                                        @endif
                                    </td>
                                    <td>{{ $row['line'] }}</td>
                                    <td><b>{{ $row['data']['name'] ?: '—' }}</b></td>
                                    <td>{{ $row['data']['nik'] ?: '—' }}</td>
                                    <td><span>{{ $row['data']['email'] ?: 'Tanpa email' }}</span><small>{{ $row['data']['phone'] ?: 'Tanpa telepon' }} · {{ $row['data']['category'] }}</small></td>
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
                @error('rows')
                    <p class="member-import-field-error">{{ $message }}</p>
                @enderror

                <div class="super-modal-footer member-import-confirm-footer">
                    <a href="{{ route('members.import.errors') }}" class="btn-member-outline"><x-icon name="download"/> Unduh Laporan Galat</a>
                    <div>
                        <button type="button" class="btn-member-outline" onclick="closeModal('member-import-modal')">Simpan Nanti</button>
                        <button type="submit" class="btn-member-primary" {{ $summary['valid'] === 0 ? 'disabled' : '' }}><x-icon name="check"/> Simpan <span id="member-import-selected-count">{{ $summary['valid'] }}</span> Anggota</button>
                    </div>
                </div>
            </form>
        @endif
    </div>
</div>

@if($importResult)
<div class="super-modal-overlay member-import-modal" id="member-import-result-modal" role="dialog" aria-modal="true" aria-labelledby="member-import-result-title" onclick="if(event.target === this) closeModal('member-import-result-modal')">
    <div class="super-modal-content">
        <div class="member-import-result-icon"><x-icon name="circle-check" size="34"/></div>
        <h3 class="super-modal-title" id="member-import-result-title">Impor Berhasil Diselesaikan</h3>
        <p class="super-modal-sub">{{ $importResult['imported'] }} anggota dari <b>{{ $importResult['filename'] }}</b> telah ditambahkan ke direktori dan bisa langsung digunakan untuk login.</p>
        @if($importResult['skipped'] > 0)
            <div class="member-import-alert member-import-alert-warning"><x-icon name="triangle-alert"/> {{ $importResult['skipped'] }} data dilewati karena NIK sudah terdaftar saat proses penyimpanan.</div>
        @endif
        <div class="member-import-created-list">
            @foreach(array_slice($importResult['members'], 0, 5) as $member)
                <div><span>{{ $member['name'] }}</span><b>{{ $member['id'] }}</b></div>
            @endforeach
            @if(count($importResult['members']) > 5)
                <small>dan {{ count($importResult['members']) - 5 }} anggota lainnya.</small>
            @endif
        </div>
        <div class="super-modal-footer"><button type="button" class="btn-member-primary" onclick="closeModal('member-import-result-modal')">Selesai</button></div>
    </div>
</div>
@endif
