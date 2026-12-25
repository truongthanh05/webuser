<?php

// Totals are relative to different baselines. Keep each condition with its displayed value.
return [
    'trai-dat' => [
        'name' => 'Trái Đất',
        'intro' => 'Chọn Kaioken để áp sát, Kame để dồn sát thương hoặc Kênh Khí để đánh nhiều mục tiêu.',
        'skills' => [
            [
                'path' => 'Thiên Sứ', 'master' => 'Whis', 'icon' => 'kaioken',
                'name' => 'Kaioken', 'total' => '+534,92%', 'basis' => 'khi đủ 16 điểm né',
                'tip' => 'Giữ HP trên 10% để ra chiêu. Kiếm thêm 4 điểm né từ nguồn khác để đạt mức tối đa.',
                'level' => 'Tăng 48% sát thương, 12 điểm né và 3 điểm chí mạng. Mỗi điểm né tăng 7,5% sát thương, tính tối đa 16 điểm.',
                'passive' => 'Nội tại Kaioken tăng 5–50% sát thương mỗi đòn. Tổng bên trên tính ở mức 50%.',
                'set' => 'Kaio tăng 30% sát thương Kaioken và 10 điểm chí mạng. Mỗi đòn tiêu hao 3% HP tối đa.',
            ],
            [
                'path' => 'Hủy Diệt', 'master' => 'Bill', 'icon' => 'chuong',
                'name' => 'Dịch chuyển → Kame', 'total' => '+700%', 'basis' => 'cho một đòn Kame',
                'tip' => 'Dùng Kame ngay sau Dịch chuyển tức thời để chắc chắn chí mạng. Đánh xen một chiêu khác sẽ mất combo.',
                'level' => 'Kame kế tiếp tăng 100% sát thương nếu tung trong vòng 3 giây sau dịch chuyển. Dịch chuyển hồi sau 12 giây.',
                'passive' => 'Dịch chuyển tức thời tăng 50–200% sát thương đòn kế. Ở mức tối đa, nội tại và hướng cộng lại tăng 300% trước khi tính set.',
                'set' => 'Sôngôku tăng 100% sát thương Kame, kể cả khi không dùng combo.',
            ],
            [
                'path' => 'Cực Hạn', 'master' => 'Goku Vô Cực', 'icon' => 'kenh-khi',
                'name' => 'Quả cầu Kênh Khí', 'total' => '+620%', 'basis' => 'lên mục tiêu chính',
                'tip' => 'Đánh trúng 5 đòn Dragon hoặc Kame rồi gồng 4 giây. Mục tiêu càng nhiều HP, quả cầu càng mạnh.',
                'level' => 'Tăng 260% sát thương, tiêu hao 40% KI. Hiệu ứng kết liễu chỉ áp dụng với quái thường.',
                'passive' => 'Giảm 5–25% thời gian hồi Kênh Khí. Ở mức 25%, thời gian hồi giảm từ 14 xuống 10,5 giây.',
                'set' => 'Kirin tăng 100% sát thương quả cầu. Hai mục tiêu phụ lần lượt nhận 45% và 30% sát thương của mục tiêu chính.',
            ],
        ],
    ],
    'namek' => [
        'name' => 'Namek',
        'intro' => 'Giữ chuỗi Liên Hoàn, bắn từng loạt Masenko hoặc phối hợp với đệ trứng.',
        'skills' => [
            [
                'path' => 'Thiên Sứ', 'master' => 'Whis', 'icon' => 'lien-hoan',
                'name' => 'Liên Hoàn', 'total' => '+441,2%', 'basis' => 'đòn thưởng đủ 8 tầng',
                'tip' => 'Đánh liên tục vào cùng một mục tiêu. Đổi mục tiêu hoặc ngừng đánh 7 giây sẽ mất chuỗi.',
                'level' => 'Thêm 14 điểm né. Mỗi tầng tăng 8% sát thương đòn thưởng, tối đa 64%. Hai lần thưởng cách nhau ít nhất 0,85 giây.',
                'passive' => 'Liên Hoàn tăng 65% sát thương mỗi đòn.',
                'set' => 'Ốc Tiêu tăng 100% sát thương Liên Hoàn. Khi kết hợp nội tại, đòn không có thưởng vẫn tăng 230%.',
            ],
            [
                'path' => 'Hủy Diệt', 'master' => 'Bill', 'icon' => 'chuong',
                'name' => 'Masenko', 'total' => '+1.134,85%', 'basis' => 'tổng cả loạt 6 quả',
                'tip' => 'Cả loạt bằng 1.975,76% sức đánh. Chọn mục tiêu đứng riêng để hạn chế chưởng bay sang đối thủ khác.',
                'level' => 'Tăng 185% sát thương, chia đều cho 6 quả. Mỗi loạt tốn ít nhất 9% KI. Các quả có thể bay sang mục tiêu khác ở gần.',
                'passive' => 'Masenko tăng 55% sát thương. Khi kết hợp với Nail, phần thưởng tác động lên cả sức mạnh chiêu và sát thương đầu ra.',
                'set' => 'Nail tăng 80% sát thương Masenko, giảm 50% thời gian hồi và tăng 10% sát thương chí mạng. Hồi thực tế 0,55 giây.',
            ],
            [
                'path' => 'Cực Hạn', 'master' => 'Goku Vô Cực', 'icon' => 'de-trung',
                'name' => 'Đẻ trứng', 'total' => '549%', 'basis' => 'sức đánh của chủ',
                'tip' => 'Cho đệ đánh theo Liên Hoàn để đạt 1.152,9% sức đánh của chủ, chưa tính phần sát thương chuyển thêm.',
                'level' => 'Đệ tăng 360% sát thương, đánh mỗi 0,9 giây. Chuyển 40% sát thương Liên Hoàn hoặc Masenko sang đòn kế của đệ.',
                'passive' => 'Đệ tồn tại 280 giây khi chưa giảm hồi chiêu. Nội tại giảm hồi 5–25%. Ở mức 25%, hồi từ 380 xuống 285 giây, đệ tồn tại 255 giây và chờ thêm 30 giây để gọi lại.',
                'set' => 'Pikkoro Daimao nâng sát thương đệ từ 414% lên 549% sức đánh của chủ. Đòn theo Liên Hoàn được tăng thêm 110%.',
            ],
        ],
    ],
    'xayda' => [
        'name' => 'Xayda',
        'intro' => 'Chọn Tự phát nổ (Tự Sát) nếu có nhiều HP, Antomic để đánh xa hoặc Hóa khỉ để cận chiến.',
        'skills' => [
            [
                'path' => 'Thiên Sứ', 'master' => 'Whis', 'icon' => 'tu-phat-no',
                'name' => 'Tự phát nổ', 'total' => '942%', 'basis' => 'HP tối đa khi đủ 22 điểm né',
                'tip' => 'Bổ sung 6 điểm né. Khi đánh boss, sát thương bị chia 2 hoặc chia 3 nếu đang hóa khỉ, sau đó mới áp giới hạn.',
                'level' => 'Tăng 110% HP và 16 điểm né. Mỗi điểm né tăng 24% sát thương nổ, tính tối đa 22 điểm.',
                'passive' => 'Giảm 10–50% thời gian hồi Tự phát nổ. Ở mức 50%, thời gian hồi giảm từ 140 xuống 70 giây.',
                'set' => 'Cađic M tăng 20% HP, thêm 200 phạm vi và tăng 50% sát thương nổ. Khi kết hợp với hướng, tổng HP tăng 152%.',
            ],
            [
                'path' => 'Hủy Diệt', 'master' => 'Bill', 'icon' => 'chuong',
                'name' => 'Antomic', 'total' => '+802,14%', 'basis' => 'mỗi lần bắn',
                'tip' => 'Muốn dồn sát thương vào một đòn? Đổi sang nội tại Trói +150% thì riêng đòn Antomic sau Trói tăng 1.266,88%.',
                'level' => 'Tăng 305% sát thương Antomic. Hồi sau 1,9 giây, tốn ít nhất 12% KI.',
                'passive' => 'Nội tại Antomic tăng 65% sát thương cho mọi lần bắn, phù hợp khi đánh đều từ xa.',
                'set' => 'Antomic tăng 35% sát thương chiêu cùng tên.',
            ],
            [
                'path' => 'Cực Hạn', 'master' => 'Goku Vô Cực', 'icon' => 'hoa-khi',
                'name' => 'Hóa khỉ → Galick', 'total' => '+428%', 'basis' => 'ở cùng sức đánh',
                'tip' => 'Nếu tính cả 10% sức đánh khi hóa khỉ, Galick tăng 480,8% so với đòn gốc trước biến hình.',
                'level' => 'Galick tăng 60% sát thương khi hóa khỉ. Biến hình kéo dài 150 giây, hồi sau 300 giây.',
                'passive' => 'Biến hình tăng 65% sát thương trong thời gian hóa khỉ.',
                'set' => 'Kakarot tăng 100% sát thương Galick. Hóa khỉ cấp 7 còn tăng riêng 100% HP và 10% sức đánh.',
            ],
        ],
    ],
];
