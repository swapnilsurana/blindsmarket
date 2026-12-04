const initCkEditors = () => {
    document.querySelectorAll('textarea[data-ck-editor]').forEach(el => {
        if (el.classList.contains('ck-ready')) return;

        el.classList.add('ck-ready');

        const statePath = el.dataset.statePath;
        const componentId = el.closest('[wire\\:id]')?.getAttribute('wire:id');

        ClassicEditor.create(el, {
            toolbar: [
                'heading',
                '|',
                'bold', 'italic', 'underline',
                '|',
                'link',
                'bulletedList', 'numberedList',
                '|',
                'blockQuote',
                '|',
                'undo', 'redo',
            ],
        }).then(editor => {
            editor.model.document.on('change:data', () => {
                Livewire.find(componentId)?.set(statePath, editor.getData());
            });
        });
    });
};

document.addEventListener('livewire:navigated', initCkEditors);
document.addEventListener('DOMContentLoaded', initCkEditors);
