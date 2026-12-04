<div
    wire:ignore
    x-data="{
        value: @entangle($attributes->wire('model')).defer,
        editor: null
    }"
    x-init="
        ClassicEditor.create($refs.editor, {
            toolbar: [
                'heading',
                '|',
                'bold',
                'italic',
                'link',
                '|',
                'bulletedList',
                'numberedList',
                '|',
                'blockQuote',
                'insertTable',
                '|',
                'undo',
                'redo'
            ],
            table: {
                contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells']
            }
        })
        .then(editor => {
            this.editor = editor;
            editor.setData(this.value || '');
            editor.model.document.on('change:data', () => {
                this.value = editor.getData();
            });
        })
        .catch(error => console.error(error));
    "
>
    <textarea x-ref="editor"></textarea>
</div>
