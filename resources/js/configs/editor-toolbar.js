export const editToolbar = [
    [
    {
        label: 'Align',
        icon: 'align',
        fixedLabel: true,
        list: 'only-icons',
        options: ['left', 'center', 'right', 'justify']
    },
    ],
    ['bold', 'italic', 'strike', 'underline', 'subscript', 'superscript'],
    ['token', 'hr', 'link', 'custom_btn'],
    ['fullscreen'],
    [
    {
        label: 'Formating',
        icon: 'format',
        list: 'no-icons',
        options: [
        'p',
        'h1',
        'h2',
        'h3',
        'h4',
        'h5',
        'h6',
        'code'
        ]
    },
    {
        label: 'Font Size',
        icon: 'font_size',
        fixedLabel: true,
        fixedIcon: true,
        list: 'no-icons',
        options: [
        'size-1',
        'size-2',
        'size-3',
        'size-4',
        'size-5',
        'size-6',
        'size-7'
        ]
    },
    'removeFormat'
    ],
    ['quote', 'unordered', 'ordered', 'outdent', 'indent'],

    ['undo', 'redo'],
    ['viewsource']
]