<?php

// Same keys as lang/en/messages.php (checked by tests/Feature/LocalizationTest.php).

return [
    'credentials' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.',
    'logged_out' => 'تم تسجيل الخروج.',

    'too_many_pieces' => 'الحد الأقصى في الطلب الواحد هو :max قطعة، والعدد المطلوب :pieces.',

    'plan_already_cut' => 'قُصّت هذه الخطة، لذلك لا يمكن تعديلها. احفظ تعديلاتك كخطة جديدة.',

    'empty_cut_list' => 'قائمة القطع فارغة.',
    'item_not_positive' => 'يجب أن يكون طول القطعة «:label» وعددها أكبر من صفر.',
    'offcut_not_positive' => 'يجب أن يكون طول الباقي وعدده أكبر من صفر.',
    'settings_negative' => 'يجب أن يكون طول العود أكبر من صفر، ولا يمكن أن تكون سماكة المنشار أو تشذيب الطرف أو أقصر باقٍ صالح قيماً سالبة.',
    'no_usable_length' => 'تشذيب الطرفين (:trim مم من كل طرف) لا يترك طولاً صالحاً للقص في عود طوله :stock مم.',
    'piece_too_long' => 'القطعة «:label» (:profile، :length مم) أطول من الطول الصالح للقص في العود، وهو :usable مم.',
    'unknown_window_type' => 'نوع النافذة [:type] غير معروف.',
    'window_too_small' => 'النافذة :width × :height مم أصغر من اللازم: طول «:name» سيصبح :length مم.',
];
