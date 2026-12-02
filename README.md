<p align="center"><img src="docs/screenshots/cover.png" alt="SportBook" width="100%"></p>

# SportBook: Đặt sân thể thao online

Nền tảng đặt sân bóng đá mini, cầu lông, pickleball, tennis. Người chơi xem giờ trống **theo thời gian thực**, giữ chỗ và đặt cọc qua **VNPay**. Chủ sân quản lý sân, bảng giá theo khung giờ và theo dõi doanh thu, tỷ lệ lấp đầy.

![CI](https://github.com/hoangthitramy/sportbook/actions/workflows/ci.yml/badge.svg)

### 🔗 Demo: [sportbook-s9m2.onrender.com](https://sportbook-s9m2.onrender.com)

Đăng nhập bằng nút **Người chơi** hoặc **Chủ sân** ở trang đăng nhập (tài khoản demo, mật khẩu `password`). Tài liệu API: [/docs/api](https://sportbook-s9m2.onrender.com/docs/api).

> Máy chủ miễn phí tạm ngủ khi không có truy cập; lần mở đầu tiên có thể mất khoảng 1 phút.

**Công nghệ:** PHP 8.4 · Laravel 13 · MySQL · Sanctum · Node.js · Express · Socket.IO · Alpine.js · Docker · GitHub Actions

## Ảnh chụp màn hình

| Trang chủ | Lịch sân, chọn giờ |
|---|---|
| ![Trang chủ](docs/screenshots/home.png) | ![Lịch sân](docs/screenshots/venue.png) |
| **Vé đặt sân sau khi đặt cọc** | **Bảng điều khiển chủ sân** |
| ![Chi tiết đơn](docs/screenshots/booking.png) | ![Quản lý sân](docs/screenshots/owner.png) |

<p align="center"><img src="docs/screenshots/mobile.png" alt="Giao diện điện thoại" width="300"></p>

## Tính năng

**Người chơi**
- Tìm sân theo môn, khu vực, tên; xem tiện ích, bảng giá, chính sách của từng sân
- **Tìm sân còn trống theo ngày, giờ, thời lượng** ("19:00 thứ Bảy, 1 giờ 30"): chỉ hiện cụm sân có sân trống trọn khung giờ, kèm giá đúng khung đó; bấm vào là trang sân đã chọn sẵn sân, ngày, giờ
- Lịch 14 ngày chia ô 30 phút, giờ vàng tô màu riêng; bấm ô bắt đầu và ô kết thúc để chọn giờ
- Lịch **tự cập nhật** khi người khác đặt hoặc hủy (Socket.IO); báo ngay nếu giờ đang chọn vừa bị đặt
- Giữ chỗ 10 phút có đồng hồ đếm ngược, đặt cọc 30% qua VNPay, xem vé điện tử và tiến trình đơn
- Hủy đơn: hệ thống báo trước số tiền được hoàn (hủy trước 24 giờ hoàn 100% cọc)
- **Email** xác nhận khi đặt cọc xong và khi đơn bị hủy (gửi qua queue, sau khi transaction commit)
- Quản lý tài khoản: sửa hồ sơ, đổi mật khẩu (tự đăng xuất các thiết bị khác)

**Chủ sân**
- Tổng quan: doanh thu, tiền cọc, tỷ lệ lấp đầy, biểu đồ doanh thu theo ngày, top sân
- Lịch đặt theo ngày, lọc theo cụm sân; bấm vào đơn để xem chi tiết
- **Đặt hộ khách** gọi điện hoặc đến tại quầy: xác nhận ngay, trả tại sân, đi qua cùng cơ chế khóa với đặt online nên không bao giờ trùng giờ
- **Hủy đơn** kèm lý do (khách được hoàn 100% cọc và nhận email); đánh dấu **khách không đến** sau giờ bắt đầu (cọc không hoàn, có trong thống kê)
- Thêm/sửa/xóa cụm sân (giờ mở cửa, tiện ích), thêm/sửa sân con, tạm đóng sân, cài khung giá giờ vàng và cuối tuần

**Giao diện**
- Logo, favicon, bộ icon SVG và hình minh họa mặt sân vẽ bằng code, không phụ thuộc ảnh ngoài
- Responsive cho điện thoại (menu thu gọn, thanh đặt sân cố định ở đáy màn hình), tự đổi theo dark mode
- Ảnh xem trước khi chia sẻ link (Open Graph), trang 404, trang kết quả thanh toán VNPay

> `BOOKING_DEMO_PAYMENTS=true` bật lựa chọn *thanh toán thử* (`POST /api/bookings/{id}/demo-pay`) để demo khi chưa có tài khoản VNPay. Mặc định tắt.

## Vòng đời một đơn đặt sân

```
            khách đặt online                         chủ sân đặt hộ (tại quầy)
                  │                                             │
                  ▼                                             │
            ┌──────────┐  quá 10 phút chưa cọc   ┌─────────┐    │
            │ PENDING  ├────────────────────────▶│ EXPIRED │    │
            │ giữ chỗ  │                         └─────────┘    │
            └────┬─────┘                                        │
     đặt cọc     │ (VNPay IPN / demo)                           │
                 ▼                                              ▼
            ┌───────────┐  hết giờ đá (scheduler)  ┌───────────┐
            │ CONFIRMED ├─────────────────────────▶│ COMPLETED │
            └──┬─────┬──┘                          └─────┬─────┘
   khách hủy / │     │ chủ sân đánh dấu sau giờ bắt đầu  │
   chủ sân hủy │     └──────────────┬────────────────────┘
               ▼                    ▼
        ┌───────────┐         ┌─────────┐
        │ CANCELLED │         │ NO_SHOW │   cọc không hoàn
        └───────────┘         └─────────┘
   khách hủy ≥24h trước: hoàn 100% cọc · sát giờ: không hoàn · chủ sân hủy: luôn hoàn 100%
```

Chỉ `PENDING` (còn hạn) và `CONFIRMED` chiếm chỗ trên lịch. Hủy đơn, đánh dấu không đến và xác nhận thanh toán qua IPN đều khóa dòng của đơn (`lockForUpdate`), nên hai thao tác không thể xử lý cùng một đơn cùng lúc.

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
| **Chính sách hủy** | Khách hủy trước giờ đá ≥ 24h thì hoàn 100% cọc, sát giờ thì không hoàn; chủ sân hủy thì khách luôn được hoàn 100% |
| **Đặt online và đặt tại quầy cùng lúc** | Cả hai đi qua một hàm `reserve()` duy nhất có khóa dòng sân, nên đơn đặt hộ và đơn online không thể chồng giờ |
| **Tìm sân trống nhanh** | Một truy vấn lấy mọi đơn đang chiếm chỗ giao với khung giờ cho tất cả sân ứng viên, phần còn lại tính trong bộ nhớ (không N+1) |
| **Email không làm chậm hay hỏng giao dịch** | Notification `ShouldQueue` + `afterCommit()`: chỉ gửi khi transaction đã commit thành công |

## Deploy (bản demo trên Render)

Repo có sẵn `Dockerfile` gộp mọi thứ trong **một container** và `render.yaml` cho Render:

```
Internet ──HTTPS──▶ nginx :$PORT ─┬─ /socket.io/* ──▶ Node.js Socket.IO :3001
                                  └─ còn lại ───────▶ php-fpm (Laravel)
                     supervisord quản lý nginx, php-fpm, Node.js, scheduler
```

1. Đăng nhập [render.com](https://render.com) bằng GitHub.
2. **New → Blueprint** → chọn repo này → **Apply**. Render đọc `render.yaml`, build `Dockerfile` và cấp địa chỉ `https://<tên>.onrender.com`.
3. Mỗi lần push lên `main`, Render tự deploy lại.

Bản demo dùng SQLite và **nạp lại dữ liệu mẫu mỗi lần khởi động**, nên lịch luôn bắt đầu từ ngày hiện tại. Gói miễn phí của Render tạm ngủ sau 15 phút không có truy cập; lần mở đầu tiên sau đó mất khoảng 1 phút để khởi động. Muốn dữ liệu bền vững, dùng `docker-compose.yml` với MySQL.

Chạy thử đúng image production trên máy:

```bash
docker build -t sportbook . && docker run --rm -p 18080:10000 -e REALTIME_PUBLIC_URL=/ -e BOOKING_DEMO_PAYMENTS=true -e DB_CONNECTION=sqlite -e DB_DATABASE=/app/api/database/database.sqlite sportbook
```

## Chạy bằng Docker Compose (MySQL)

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

Dữ liệu mẫu (`--seed`) gồm 5 cụm sân ở Hà Nội và khoảng 1.400 đơn đặt trong 30 ngày qua và tuần tới, để trang thống kê có số liệu.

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
| GET | `/api/venues?date=&start_time=&duration=` | Chỉ cụm sân còn sân trống trọn khung giờ, kèm `available_courts` và giá |
| GET | `/api/courts/{id}/availability?date=` | Lịch trống theo slot 30 phút, kèm giá |
| POST | `/api/bookings` | Đặt sân (giữ chỗ 10 phút) |
| POST | `/api/bookings/{id}/pay` | Lấy link thanh toán cọc VNPay |
| POST | `/api/bookings/{id}/cancel` | Hủy, tự tính tiền hoàn |
| GET | `/api/payments/vnpay/ipn` | Webhook VNPay |
| CRUD | `/api/owner/venues`, `/courts`, `/price-rules` | Chủ sân quản lý sân và bảng giá |
| GET | `/api/owner/stats?from=&to=` | Doanh thu (cả theo ngày), tỷ lệ lấp đầy, top sân |
| POST | `/api/owner/bookings` | Chủ sân đặt hộ khách (xác nhận ngay, trả tại sân) |
| POST | `/api/owner/bookings/{id}/cancel` · `/no-show` | Chủ sân hủy đơn (hoàn 100% cọc) · đánh dấu khách không đến |
| PATCH · PUT | `/api/auth/me` · `/api/auth/password` | Sửa hồ sơ, đổi mật khẩu |

Ví dụ đặt sân:

```bash
curl -X POST localhost:8000/api/bookings \
  -H "Authorization: Bearer <token>" -H "Content-Type: application/json" \
  -d '{"court_id":1,"date":"2026-12-08","start_time":"18:00","end_time":"19:30"}'
```

## Test

```bash
cd api && php artisan test        # 35 test: đặt trùng, tính giá, hủy/hoàn cọc, chữ ký + IPN VNPay, đặt hộ, khách không đến, tìm sân trống, email, phân quyền, thống kê
cd realtime && npm test           # 3 test: xác thực secret, phân room
```

CI (`.github/workflows/ci.yml`) chạy Pint (code style) và cả hai bộ test mỗi lần push.

## Hướng phát triển

- Dùng Redis cho cache, queue và giữ chỗ (`SET NX EX`)
- Nhắc lịch qua email/Zalo trước giờ đá; gửi email thật qua SMTP (bản demo ghi email vào log)
- Hoàn tiền tự động qua API refund của VNPay
- Đánh giá sân, đặt lịch định kỳ (mỗi tuần)
