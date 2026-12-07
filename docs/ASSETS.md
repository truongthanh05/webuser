# Nguồn tài nguyên giao diện

Banner tạo mới bằng công cụ image_gen tích hợp; không lấy ảnh hoặc mã của dragoncharming.com. Website tham khảo được dùng cho ý tưởng bố cục cổng thông tin, tài liệu người chơi là nguồn nội dung. Công cụ mở URL tham khảo bị timeout; bố cục tham chiếu được đọc từ hai ảnh người dùng cung cấp.

- Ảnh gốc: `resources/artwork/hero-source.png`.
- Ảnh phục vụ web: `public/images/hero.webp` (~263 KB).
- Chỉ chuyển định dạng/nén bằng PHP GD; không đổi bố cục hoặc vẽ lại bằng script.
- Tái nén: `php scripts/optimize-hero.php` (cần GD).
- Biểu tượng SVG, favicon, dấu hiệu thương hiệu: mã nội bộ.
- Font hệ thống Segoe UI/system-ui; không phụ thuộc Google Fonts/CDN.

Prompt cuối dùng với công cụ tích hợp:

```text
Create an original panoramic anime fantasy illustration for an adventure game community website banner, landscape 1792 by 1024 composition. On the right third, a friendly young adult martial artist wearing orange robes over a dark blue undershirt, messy dark hair, holding a small glowing amber orb in an open palm. A beautiful long emerald serpentine dragon coils through soft clouds behind him. Distant mountain islands, a tiny tropical house with palms at the coast, blue turquoise mist and gold sunrise. The left half is mostly quiet deep teal sky and layered misty mountains with very sparse detail so a website heading can overlay. Hand drawn crisp ink lines and painterly anime cel shading, cinematic beautiful lighting, premium warm adventurous mood. Dark navy, jade teal, turquoise, amber palette. Original character design. No text, no logos, no watermark, no UI, no frame. Finished high quality illustration.
```

## Icon game sao chép cho bản diễn đàn

Copy nguyên file từ SRC_NRO/data/icon/x4 sang public/images/game: 419 (Ngọc Rồng), 4028 (Thỏi vàng), 2164 (Trứng), 5005/5004 (Capsule), 6467 (Đá ngũ sắc), 7993 (Bông tai), 8618 (Mảnh bông tai), 32505 (Trứng Gohan), 32512 (Đan). Chân dung boss từ SRC_NRO/data/res/than-long/approved/portrait_128.png → public/images/game/boss.png. Không chỉnh/xóa file nguồn và không tạo phụ thuộc HTTP tới thư mục SRC_NRO.
