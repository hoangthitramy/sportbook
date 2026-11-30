# SportBook: Hệ thống đặt sân thể thao

Nền tảng đặt sân bóng đá mini, cầu lông, pickleball, tennis. Khách tìm sân trống, đặt chỗ, đặt cọc qua VNPay. Chủ sân quản lý sân, bảng giá theo khung giờ và xem thống kê doanh thu.

**Công nghệ:** PHP 8.4 · Laravel 13 · MySQL · Sanctum · Node.js · Express · Socket.IO · Alpine.js · Docker · GitHub Actions

## Giao diện web

Laravel phục vụ luôn một giao diện web một trang (`resources/views/app.blade.php` + `public/js/app.js`, dùng Alpine.js), gọi REST API cùng domain:

- **Khách:** tìm sân theo môn/quận → chọn sân con và ngày → bấm ô bắt đầu và ô kết thúc trên lịch 30 phút → xem tổng tiền, tiền cọc → giữ chỗ → đặt cọc (VNPay hoặc nút *thanh toán thử* ở bản demo) → theo dõi đơn, đếm ngược thời gian giữ chỗ, hủy đơn (báo trước số tiền được hoàn).
- **Chủ sân:** thống kê doanh thu, tiền cọc, tỷ lệ lấp đầy, top sân; lịch đặt theo ngày; thêm cụm sân, sân con, khung giá.
- **Realtime:** khi người khác đặt hoặc hủy, các ô trên lịch tự đổi màu, không cần tải lại trang. Nếu khung giờ bạn đang chọn vừa bị người khác đặt, giao diện báo ngay.
- Responsive cho điện thoại, hỗ trợ dark mode.

> `BOOKING_DEMO_PAYMENTS=true` bật nút *thanh toán thử* (endpoint `POST /api/bookings/{id}/demo-pay`) để demo khi chưa có tài khoản VNPay. Mặc định tắt.

## Kiến trúc

```
                    ┌──────────────────────────┐
  Client (web/app) ─┤  Laravel REST API :8000  ├── MySQL
        │           │  auth, đặt sân, VNPay    │
        │           └──────┬───────────┬───────┘
        │                  │ queue job │ scheduler (mỗi phút)
        │                  ▼           ▼
        │           POST /internal   bookings:sweep
        │           slot-updated     (hủy giữ chỗ quá hạn)
        │                  │
        └── WebSocket ─────┤  Node.js realtime :3001
                           │  Socket.IO, room theo (sân, ngày)
                           └───────────────────────────
```

- **`api/`**: Laravel. Chứa toàn bộ nghiệp vụ.
- **`realtime/`**: Node.js. Khi lịch một sân thay đổi, Laravel gọi sang service này qua HTTP nội bộ (có shared secret). Service đẩy sự kiện tới đúng những client đang xem sân đó trong ngày đó.

## Điểm kỹ thuật nổi bật

| Vấn đề | Cách giải quyết |
|---|---|
| **Hai người đặt cùng một slot cùng lúc** | Transaction + `SELECT … FOR UPDATE` khóa dòng sân, nên các request vào cùng sân phải xếp hàng rồi mới kiểm tra trùng lịch (`app/Services/BookingService.php`) |
| **Giữ chỗ khi chờ thanh toán** | Booking `pending` giữ slot 10 phút. Scheduler chạy `bookings:sweep` mỗi phút để chuyển các booking quá hạn sang `expired` và trả slot |
| **Giá thay đổi theo giờ / cuối tuần** | Tính tiền theo từng bước 30 phút, mỗi bước áp price rule khớp. Một lần đặt có thể vắt qua giờ thường và giờ vàng (`PricingService`) |
| **Thanh toán VNPay an toàn** | Ký HMAC-SHA512. Chỉ tin **IPN** (server-to-server), không tin return URL. Kiểm tra chữ ký và số tiền. Xử lý **idempotent** khi VNPay gọi lại nhiều lần |
| **Tiền về sau khi đã hết hạn giữ chỗ** | Đánh dấu `refund_required`, không xác nhận đè lên slot có thể đã thuộc người khác |
| **Realtime không làm chậm hay hỏng việc đặt sân** | Gửi sự kiện qua queue job (retry 3 lần, `afterCommit`). Service realtime lỗi thì đặt sân vẫn thành công |
| **Phân quyền** | 3 vai trò `customer` / `owner` / `admin`. Middleware `role:` kết hợp Policy (chủ sân chỉ sửa được sân của mình). Không cho tự đăng ký làm admin |
| **Chính sách hủy** | Hủy trước giờ đá ≥ 24h thì hoàn 100% cọc, sát giờ thì không hoàn |

## Chạy bằng Docker

```bash
cd api && php artisan key:generate --show   # copy giá trị in ra
cd .. && echo "APP_KEY=<giá trị vừa copy>" > .env
docker compose up -d --build
docker compose exec api php artisan db:seed --force
```

Docker Compose dựng 5 service: `mysql`, `api`, `queue` (worker), `scheduler` và `realtime`.

## Chạy trên máy (không Docker)

```bash
cd api
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan serve            # http://127.0.0.1:8000 (web + API)
php artisan schedule:work    # terminal khác: dọn booking quá hạn
```

```bash
cd realtime
npm install
REALTIME_SECRET=dev-secret npm run dev   # http://localhost:3001
```

Để bật realtime, đặt trong `api/.env`: `REALTIME_URL=http://localhost:3001`, `REALTIME_PUBLIC_URL=http://127.0.0.1:3001`, `REALTIME_SECRET=dev-secret`.

Dữ liệu mẫu (`--seed`) gồm 5 cụm sân ở Hà Nội và khoảng 700 đơn đặt trong 2 tuần qua và tuần tới, để trang thống kê có số liệu.

**Tài khoản demo** (mật khẩu đều là `password`):

| Email | Vai trò |
|---|---|
| `customer@sportbook.test` | Khách |
| `owner@sportbook.test` | Chủ sân |
| `admin@sportbook.test` | Admin |

## Tài liệu API

- **Swagger UI:** http://localhost:8000/docs/api (tự sinh từ code bằng Scramble)
- **Web:** http://127.0.0.1:8000. Mở 2 tab cùng sân, cùng ngày rồi đặt ở một tab; tab còn lại tự đổi màu ô.

| Method | Endpoint | Mô tả |
|---|---|---|
| POST | `/api/auth/register` · `/login` · `/logout` | Đăng ký / đăng nhập (Bearer token) |
| GET | `/api/venues?city=&district=&sport_type=&q=` | Tìm cụm sân, có phân trang |
| GET | `/api/courts/{id}/availability?date=` | Lịch trống theo slot 30 phút, kèm giá |
| POST | `/api/bookings` | Đặt sân (giữ chỗ 10 phút) |
| POST | `/api/bookings/{id}/pay` | Lấy link thanh toán cọc VNPay |
| POST | `/api/bookings/{id}/cancel` | Hủy, tự tính tiền hoàn |
| GET | `/api/payments/vnpay/ipn` | Webhook VNPay |
| CRUD | `/api/owner/venues`, `/courts`, `/price-rules` | Chủ sân quản lý sân và bảng giá |
| GET | `/api/owner/stats?from=&to=` | Doanh thu, tỷ lệ lấp đầy, top sân |

Ví dụ đặt sân:

```bash
curl -X POST localhost:8000/api/bookings \
  -H "Authorization: Bearer <token>" -H "Content-Type: application/json" \
  -d '{"court_id":1,"date":"2026-12-08","start_time":"18:00","end_time":"19:30"}'
```

## Test

```bash
cd api && php artisan test        # 25 test: đặt trùng, tính giá, hủy/hoàn cọc, chữ ký + IPN VNPay, phân quyền, thống kê
cd realtime && npm test           # 3 test: xác thực secret, phân room
```

CI (`.github/workflows/ci.yml`) chạy Pint (code style) và cả hai bộ test mỗi lần push.

## Hướng phát triển

- Dùng Redis cho cache, queue và giữ chỗ (`SET NX EX`)
- Thông báo email/Zalo nhắc lịch trước giờ đá
- Hoàn tiền tự động qua API refund của VNPay
- Đánh giá sân, đặt lịch định kỳ (mỗi tuần)
