<?php

// Every message this application writes itself. Rules of the cutting service carry one of these keys
// (see CuttingException) and are translated in bootstrap/app.php.

return [
    'credentials' => 'The provided credentials are incorrect.',
    'logged_out' => 'Logged out.',

    'too_many_pieces' => 'A job may contain at most :max pieces (:pieces requested).',

    'plan_already_cut' => 'This plan was already cut, so it cannot be changed. Save your changes as a new plan.',

    'empty_cut_list' => 'The cut list is empty.',
    'item_not_positive' => 'Item ":label" must have a positive length and quantity.',
    'offcut_not_positive' => 'Offcuts must have a positive length and quantity.',
    'settings_negative' => 'Stock length must be positive; kerf, end trim and minimum offcut cannot be negative.',
    'no_usable_length' => 'End trim (:trim mm per end) leaves no usable length on a :stock mm bar.',
    'piece_too_long' => 'Piece ":label" (:profile, :length mm) is longer than the usable bar length of :usable mm.',
    'unknown_window_type' => 'Unknown window type [:type].',
    'window_too_small' => 'Window :width x :height mm is too small: ":name" would be :length mm.',
];
