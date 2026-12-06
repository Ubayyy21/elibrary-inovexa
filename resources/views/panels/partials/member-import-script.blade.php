{{--
    Perilaku modal impor anggota (dropzone, pilih-semua, buka otomatis).
    Dipakai bersama oleh panel mem & circ — jangan duplikasi di view pemanggil.
--}}
<script>
    (function () {
        const importModal = document.getElementById('member-import-modal');
        const shouldOpenImport = @json((bool) session('members_import') || (bool) session('import_error') || $errors->has('file') || $errors->has('rows'));
        if (shouldOpenImport && importModal) {
            window.addEventListener('DOMContentLoaded', () => openModal('member-import-modal'), { once: true });
        }

        const resultModal = document.getElementById('member-import-result-modal');
        if (resultModal) {
            window.addEventListener('DOMContentLoaded', () => openModal('member-import-result-modal'), { once: true });
        }

        const input = document.getElementById('member-import-file');
        const fileName = document.getElementById('member-import-file-name');
        const dropzone = document.getElementById('member-import-dropzone');
        if (input && fileName && dropzone) {
            input.addEventListener('change', () => { fileName.textContent = input.files[0] ? input.files[0].name : 'Belum ada berkas dipilih'; });
            ['dragenter', 'dragover'].forEach(eventName => dropzone.addEventListener(eventName, event => { event.preventDefault(); dropzone.classList.add('is-dragging'); }));
            ['dragleave', 'drop'].forEach(eventName => dropzone.addEventListener(eventName, event => { event.preventDefault(); dropzone.classList.remove('is-dragging'); }));
            dropzone.addEventListener('drop', event => { if (event.dataTransfer.files.length) { input.files = event.dataTransfer.files; input.dispatchEvent(new Event('change')); } });
        }

        const selectAll = document.getElementById('member-import-select-all');
        const rowChecks = document.querySelectorAll('.member-import-row-check');
        const count = document.getElementById('member-import-selected-count');
        const updateCount = () => {
            const selected = [...rowChecks].filter(check => check.checked).length;
            if (count) count.textContent = selected;
            if (selectAll) selectAll.checked = selected === rowChecks.length && selected > 0;
        };
        if (selectAll) selectAll.addEventListener('change', () => { rowChecks.forEach(check => { check.checked = selectAll.checked; }); updateCount(); });
        rowChecks.forEach(check => check.addEventListener('change', updateCount));
    }());
</script>
