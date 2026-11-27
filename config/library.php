<?php

return [
    'max_borrow_books' => 3, // Giới hạn mượn tối đa 3 cuốn
    'max_bookshelf_items' => 3,
    'borrow_duration_days' => 14, // Hạn mượn 14 ngày
    'loan_extension_days' => 7,
    'max_loan_extensions' => 1,
    'late_fee_per_day' => 5000, // Phạt 5.000 VNĐ / ngày trễ

    // Tỉ lệ phạt đền bù dựa trên base_price của sách
    'damage_rates' => [
        'intact' => 0,
        'slightly_damaged' => 0.20, // 20% giá gốc
        'severely_damaged' => 0.50, // 50% giá gốc
        'lost' => 1.00,             // 100% giá gốc
    ],
];
