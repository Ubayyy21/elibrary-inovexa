{{--
    Perilaku modal impor katalog (dropzone, pilih-semua, buka otomatis).
--}}
<script>
    (function () {
        const shouldOpen = @json((bool) session(\App\Support\BookImport::SESSION_KEY) || (bool) session('import_error') || $errors->has('file') || $errors->has('rows'));
        if (shouldOpen) {
            window.addEventListener('DOMContentLoaded', () => openModal('book-import-modal'), { once: true });
        }

        const resultModal = document.getElementById('book-import-result-modal');
        if (resultModal) {
            window.addEventListener('DOMContentLoaded', () => openModal('book-import-result-modal'), { once: true });
        }

        const input = document.getElementById('book-import-file');
        const fileName = document.getElementById('book-import-file-name');
        const dropzone = document.getElementById('book-import-dropzone');
        if (input && fileName && dropzone) {
            input.addEventListener('change', () => { fileName.textContent = input.files[0] ? input.files[0].name : 'Belum ada berkas dipilih'; });
            ['dragenter', 'dragover'].forEach(ev => dropzone.addEventListener(ev, e => { e.preventDefault(); dropzone.classList.add('is-dragging'); }));
            ['dragleave', 'drop'].forEach(ev => dropzone.addEventListener(ev, e => { e.preventDefault(); dropzone.classList.remove('is-dragging'); }));
            dropzone.addEventListener('drop', e => { if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; input.dispatchEvent(new Event('change')); } });
        }

        const selectAll = document.getElementById('book-import-select-all');
        const rowChecks = document.querySelectorAll('.book-import-row-check');
        const counter = document.getElementById('book-import-selected-count');
        const updateCount = () => {
            const selected = [...rowChecks].filter(c => c.checked).length;
            if (counter) counter.textContent = selected;
            if (selectAll) selectAll.checked = selected === rowChecks.length && selected > 0;
        };
        if (selectAll) selectAll.addEventListener('change', () => { rowChecks.forEach(c => { c.checked = selectAll.checked; }); updateCount(); });
        rowChecks.forEach(c => c.addEventListener('change', updateCount));
    }());
</script>
