<?php

/*
|--------------------------------------------------------------------------
| Cutting optimiser settings
|--------------------------------------------------------------------------
| All lengths are in millimetres.
|
| IMPORTANT: the window deduction rules below are ILLUSTRATIVE demo values chosen to make
| the example realistic-looking. They are not taken from any manufacturer or profile system.
| Replace them with the figures from your profile supplier's documentation.
*/

return [

    // Used when a request does not send its own value.
    'defaults' => [
        'stock_length' => (int) env('CUTTING_STOCK_LENGTH', 6000),
        'kerf' => (int) env('CUTTING_KERF', 4),
        'end_trim' => (int) env('CUTTING_END_TRIM', 10), // per end of a new bar
        'min_offcut' => (int) env('CUTTING_MIN_OFFCUT', 500),
    ],

    // The bar lengths your suppliers sell, in mm. "Which length is cheaper?" compares them (LengthComparison).
    'lengths_on_offer' => [4000, 4800, 5000, 5800, 6000, 6500, 7000],

    // Guard rails for public endpoints, so one request cannot ask for an enormous job.
    'limits' => [
        'max_stock_length' => 12000,
        'max_pieces' => 2000,
    ],

    /*
    | Materials the UI offers. Each one is only a starting point: typical shop settings plus a sample
    | job that fills the cut list. The optimiser itself knows nothing about materials.
    | Profile and piece names are written in English here; lang/ar.json holds their Arabic names.
    | The UI shows its own text for a preset's label and description (resources/js/messages), by key.
    | "window_helper" shows the window cut-list generator, which only makes sense for window profiles.
    */
    'presets' => [

        'pvc' => [
            'label' => 'PVC window profiles',
            'description' => '6 m bars, two sliding windows and their mullions',
            'window_helper' => true,
            'settings' => ['stock_length' => 6000, 'kerf' => 4, 'end_trim' => 10, 'min_offcut' => 500],
            'items' => [
                ['profile' => 'Frame', 'label' => 'W1 Frame horizontal', 'length' => 1500, 'quantity' => 2],
                ['profile' => 'Frame', 'label' => 'W1 Frame vertical', 'length' => 1200, 'quantity' => 2],
                ['profile' => 'Frame', 'label' => 'W2 Frame horizontal', 'length' => 2100, 'quantity' => 2],
                ['profile' => 'Frame', 'label' => 'W2 Frame vertical', 'length' => 1400, 'quantity' => 2],
                ['profile' => 'Sash', 'label' => 'W1 Sash horizontal', 'length' => 725, 'quantity' => 4],
                ['profile' => 'Sash', 'label' => 'W1 Sash vertical', 'length' => 1110, 'quantity' => 4],
                ['profile' => 'Sash', 'label' => 'W2 Sash horizontal', 'length' => 1025, 'quantity' => 4],
                ['profile' => 'Sash', 'label' => 'W2 Sash vertical', 'length' => 1310, 'quantity' => 4],
                ['profile' => 'Mullion', 'label' => 'Mullion', 'length' => 1380, 'quantity' => 3],
            ],
            'offcuts' => [
                ['profile' => 'Mullion', 'length' => 1450, 'quantity' => 1],
            ],
        ],

        'aluminium' => [
            'label' => 'Aluminium profiles',
            'description' => '6.5 m bars, a glazed partition',
            'window_helper' => true,
            'settings' => ['stock_length' => 6500, 'kerf' => 4, 'end_trim' => 15, 'min_offcut' => 600],
            'items' => [
                ['profile' => 'Post 50x50', 'label' => 'Post', 'length' => 2750, 'quantity' => 5],
                ['profile' => 'Rail 50x25', 'label' => 'Top rail', 'length' => 1180, 'quantity' => 4],
                ['profile' => 'Rail 50x25', 'label' => 'Middle rail', 'length' => 1180, 'quantity' => 4],
                ['profile' => 'Rail 50x25', 'label' => 'Door rail', 'length' => 890, 'quantity' => 3],
                ['profile' => 'Glazing bead', 'label' => 'Bead vertical', 'length' => 1290, 'quantity' => 16],
                ['profile' => 'Glazing bead', 'label' => 'Bead horizontal', 'length' => 1175, 'quantity' => 16],
            ],
            'offcuts' => [],
        ],

        'timber' => [
            'label' => 'Timber',
            'description' => '4.8 m lengths, a stud wall with a door opening',
            'window_helper' => false,
            'settings' => ['stock_length' => 4800, 'kerf' => 3, 'end_trim' => 20, 'min_offcut' => 400],
            'items' => [
                ['profile' => 'Stud 45x95', 'label' => 'Full stud', 'length' => 2310, 'quantity' => 9],
                ['profile' => 'Stud 45x95', 'label' => 'Door jack stud', 'length' => 2055, 'quantity' => 2],
                ['profile' => 'Stud 45x95', 'label' => 'Nogging', 'length' => 555, 'quantity' => 8],
                ['profile' => 'Plate 45x95', 'label' => 'Top plate', 'length' => 3600, 'quantity' => 2],
                ['profile' => 'Plate 45x95', 'label' => 'Bottom plate', 'length' => 1350, 'quantity' => 2],
            ],
            'offcuts' => [
                ['profile' => 'Stud 45x95', 'length' => 1750, 'quantity' => 2],
            ],
        ],

        'steel' => [
            'label' => 'Steel tube',
            'description' => '6 m tubes, two workbench frames',
            'window_helper' => false,
            'settings' => ['stock_length' => 6000, 'kerf' => 2, 'end_trim' => 5, 'min_offcut' => 300],
            'items' => [
                ['profile' => 'SHS 40x40', 'label' => 'Leg', 'length' => 860, 'quantity' => 8],
                ['profile' => 'SHS 40x40', 'label' => 'Long rail', 'length' => 1720, 'quantity' => 8],
                ['profile' => 'SHS 40x40', 'label' => 'Short rail', 'length' => 620, 'quantity' => 8],
                ['profile' => 'Tube 25x25', 'label' => 'Shelf bar', 'length' => 1715, 'quantity' => 10],
            ],
            'offcuts' => [],
        ],

    ],

    /*
    | Window types for the cut-list helper.
    | length = (width or height - deduct) / divide + add, rounded to the nearest mm.
    | quantity is per window.
    */
    'window_types' => [

        'fixed' => [
            'label' => 'Fixed window',
            'pieces' => [
                ['profile' => 'Frame', 'name' => 'Frame horizontal', 'dimension' => 'width', 'quantity' => 2],
                ['profile' => 'Frame', 'name' => 'Frame vertical', 'dimension' => 'height', 'quantity' => 2],
                ['profile' => 'Glazing bead', 'name' => 'Bead horizontal', 'dimension' => 'width', 'deduct' => 120, 'quantity' => 2],
                ['profile' => 'Glazing bead', 'name' => 'Bead vertical', 'dimension' => 'height', 'deduct' => 120, 'quantity' => 2],
            ],
        ],

        'sliding_2_sash' => [
            'label' => 'Sliding window, 2 sashes',
            'pieces' => [
                ['profile' => 'Frame', 'name' => 'Frame horizontal', 'dimension' => 'width', 'quantity' => 2],
                ['profile' => 'Frame', 'name' => 'Frame vertical', 'dimension' => 'height', 'quantity' => 2],
                // Each sash is half the opening plus an overlap where the two sashes meet.
                ['profile' => 'Sash', 'name' => 'Sash horizontal', 'dimension' => 'width', 'deduct' => 100, 'divide' => 2, 'add' => 25, 'quantity' => 4],
                ['profile' => 'Sash', 'name' => 'Sash vertical', 'dimension' => 'height', 'deduct' => 90, 'quantity' => 4],
                ['profile' => 'Glazing bead', 'name' => 'Bead horizontal', 'dimension' => 'width', 'deduct' => 320, 'divide' => 2, 'add' => 25, 'quantity' => 4],
                ['profile' => 'Glazing bead', 'name' => 'Bead vertical', 'dimension' => 'height', 'deduct' => 200, 'quantity' => 4],
            ],
        ],

        'casement' => [
            'label' => 'Casement window, 1 sash',
            'pieces' => [
                ['profile' => 'Frame', 'name' => 'Frame horizontal', 'dimension' => 'width', 'quantity' => 2],
                ['profile' => 'Frame', 'name' => 'Frame vertical', 'dimension' => 'height', 'quantity' => 2],
                ['profile' => 'Sash', 'name' => 'Sash horizontal', 'dimension' => 'width', 'deduct' => 90, 'quantity' => 2],
                ['profile' => 'Sash', 'name' => 'Sash vertical', 'dimension' => 'height', 'deduct' => 90, 'quantity' => 2],
                ['profile' => 'Glazing bead', 'name' => 'Bead horizontal', 'dimension' => 'width', 'deduct' => 220, 'quantity' => 2],
                ['profile' => 'Glazing bead', 'name' => 'Bead vertical', 'dimension' => 'height', 'deduct' => 220, 'quantity' => 2],
            ],
        ],

    ],

];
