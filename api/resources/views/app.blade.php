<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SportBook – Đặt sân thể thao</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script>
        window.SPORTBOOK = {
            realtimeUrl: @json(config('services.realtime.public_url')),
            demoPayments: @json((bool) config('booking.demo_payments')),
        };
    </script>
    <script src="{{ asset('js/app.js') }}"></script>
    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/alpinejs/3.14.1/cdn.min.js"></script>
</head>
<body x-data="app()" x-init="init()" x-cloak>

<header class="topbar">
    <div class="wrap topbar-inner">
        <a href="#/" class="logo"><span class="logo-mark">S</span><span class="logo-text">SportBook</span></a>
        <nav class="nav">
            <a href="#/" :class="{ active: route === 'home' || route === 'venue' }">Tìm sân</a>
            <template x-if="user">
                <a href="#/bookings" :class="{ active: route === 'bookings' }">Đơn của tôi</a>
            </template>
            <template x-if="isOwner">
                <a href="#/owner" :class="{ active: route === 'owner' }">Quản lý sân</a>
            </template>
        </nav>
        <div class="account">
            <template x-if="user">
                <div class="account-in">
                    <span class="who"><span x-text="user.name"></span> <small class="role" x-text="roleLabel(user.role)"></small></span>
                    <button class="btn ghost sm" @click="logout()">Đăng xuất</button>
                </div>
            </template>
            <template x-if="!user">
                <a href="#/login" class="btn primary sm">Đăng nhập</a>
            </template>
        </div>
    </div>
</header>

<main class="wrap">

    {{-- ============ TRANG CHỦ: TÌM SÂN ============ --}}
    <section x-show="route === 'home'">
        <div class="hero">
            <h1>Đặt sân trong 30 giây</h1>
            <p>Xem giờ trống theo thời gian thực, đặt cọc online, không cần gọi điện hỏi từng sân.</p>
        </div>

        <form class="filters card" @submit.prevent="loadVenues()">
            <input type="search" placeholder="Tên sân…" x-model="filters.q">
            <select x-model="filters.sport_type" @change="loadVenues()">
                <option value="">Tất cả môn</option>
                <template x-for="(label, key) in SPORTS" :key="key">
                    <option :value="key" x-text="label"></option>
                </template>
            </select>
            <select x-model="filters.district" @change="loadVenues()">
                <option value="">Tất cả quận</option>
                <template x-for="d in districts" :key="d">
                    <option :value="d" x-text="d"></option>
                </template>
            </select>
            <button class="btn primary">Tìm</button>
        </form>

        <p class="muted" x-show="!loading.venues && venues.length === 0">Không tìm thấy sân phù hợp.</p>

        <div class="venue-grid">
            <template x-for="v in venues" :key="v.id">
                <a class="venue-card card" :href="'#/venue/' + v.id">
                    <div class="venue-banner" :style="bannerStyle(v)">
                        <span x-text="sportIcon(v.courts?.[0]?.sport_type)"></span>
                    </div>
                    <div class="venue-body">
                        <h3 x-text="v.name"></h3>
                        <p class="muted small" x-text="v.address + ', ' + v.district"></p>
                        <div class="chips">
                            <template x-for="s in uniqueSports(v.courts)" :key="s">
                                <span class="chip" x-text="SPORTS[s]"></span>
                            </template>
                        </div>
                        <div class="venue-foot">
                            <span class="small muted" x-text="(v.courts?.length || 0) + ' sân · ' + v.open_time + '–' + v.close_time"></span>
                            <strong x-show="v.min_price_per_hour" x-text="'từ ' + k(v.min_price_per_hour) + '/h'"></strong>
                        </div>
                    </div>
                </a>
            </template>
        </div>
    </section>

    {{-- ============ CHI TIẾT SÂN + LỊCH ============ --}}
    <section x-show="route === 'venue'">
        <template x-if="venue">
            <div>
                <a href="#/" class="back">← Danh sách sân</a>
                <div class="venue-head">
                    <div>
                        <h1 x-text="venue.name"></h1>
                        <p class="muted" x-text="venue.address + ', ' + venue.district + ', ' + venue.city"></p>
                    </div>
                    <div class="live" :class="{ on: realtimeOn }">
                        <span class="dot"></span><span x-text="realtimeOn ? 'Cập nhật trực tiếp' : 'Ngoại tuyến'"></span>
                    </div>
                </div>

                <div class="tabs">
                    <template x-for="c in venue.courts" :key="c.id">
                        <button class="tab" :class="{ active: courtId === c.id }" @click="selectCourt(c.id)">
                            <span x-text="c.name"></span>
                            <small x-text="SPORTS[c.sport_type]"></small>
                        </button>
                    </template>
                </div>

                <div class="days">
                    <template x-for="d in days" :key="d.value">
                        <button class="day" :class="{ active: date === d.value, weekend: d.weekend }" @click="selectDate(d.value)">
                            <small x-text="d.dow"></small>
                            <strong x-text="d.day"></strong>
                        </button>
                    </template>
                </div>

                <div class="booking-layout">
                    <div>
                        <div class="legend small muted">
                            <span><i class="sw free"></i>Còn trống</span>
                            <span><i class="sw sel"></i>Đang chọn</span>
                            <span><i class="sw busy"></i>Đã đặt / đã qua</span>
                        </div>
                        <p class="small muted">Bấm ô <b>bắt đầu</b>, rồi bấm ô <b>kết thúc</b>. Tối thiểu 1 giờ, tối đa 4 giờ.</p>
                        <div class="slots">
                            <template x-for="(s, i) in slots" :key="s.start">
                                <button class="slot"
                                        :class="{ busy: !s.available, sel: inSelection(i), peak: s.available && s.price_per_hour > basePrice, flash: flashed.includes(s.start) }"
                                        :disabled="!s.available"
                                        @click="pick(i)">
                                    <strong x-text="s.start"></strong>
                                    <small x-text="s.available ? k(s.price_per_hour) : (s.booked ? 'Đã đặt' : 'Đã qua')"></small>
                                </button>
                            </template>
                        </div>
                    </div>

                    <aside class="summary card">
                        <h3>Đặt sân</h3>
                        <template x-if="!selection">
                            <p class="muted">Chọn khung giờ trên lịch.</p>
                        </template>
                        <template x-if="selection">
                            <div>
                                <dl class="kv">
                                    <dt>Sân</dt><dd x-text="currentCourt?.name"></dd>
                                    <dt>Ngày</dt><dd x-text="fmtDate(date)"></dd>
                                    <dt>Giờ</dt><dd x-text="selection.start + ' – ' + selection.end"></dd>
                                    <dt>Thời lượng</dt><dd x-text="duration(selection.minutes)"></dd>
                                    <dt>Tổng tiền</dt><dd><strong x-text="money(selection.price)"></strong></dd>
                                    <dt>Đặt cọc 30%</dt><dd x-text="money(depositOf(selection.price))"></dd>
                                </dl>
                                <p class="hint" x-show="selection.minutes < 60">Chọn thêm ô kết thúc (tối thiểu 1 giờ).</p>
                                <button class="btn primary block" :disabled="selection.minutes < 60 || busy" @click="book()">
                                    <span x-text="user ? 'Giữ chỗ & đặt cọc' : 'Đăng nhập để đặt'"></span>
                                </button>
                                <textarea x-show="user" rows="2" placeholder="Ghi chú cho chủ sân (không bắt buộc)" x-model="note"></textarea>
                            </div>
                        </template>
                    </aside>
                </div>
            </div>
        </template>
    </section>

    {{-- ============ ĐƠN CỦA TÔI ============ --}}
    <section x-show="route === 'bookings'">
        <h1>Đơn đặt sân của tôi</h1>
        <p class="muted" x-show="!loading.bookings && myBookings.length === 0">Bạn chưa có đơn nào. <a href="#/">Tìm sân ngay →</a></p>
        <div class="booking-list">
            <template x-for="b in myBookings" :key="b.id">
                <div class="booking card" :id="'b' + b.id">
                    <div class="booking-main">
                        <div class="booking-title">
                            <strong x-text="b.venue?.name"></strong>
                            <span class="badge" :class="STATUS[b.status][1]" x-text="STATUS[b.status][0]"></span>
                        </div>
                        <p class="small muted" x-text="b.court?.name + ' · ' + SPORTS[b.court?.sport_type] + ' · Mã ' + b.code"></p>
                        <p x-text="fmtRange(b.starts_at, b.ends_at)"></p>
                        <p class="small">
                            Tổng <b x-text="money(b.total_price)"></b> · Cọc <b x-text="money(b.deposit_amount)"></b>
                            <template x-if="b.status === 'cancelled'">
                                <span> · Hoàn <b x-text="money(b.refund_amount)"></b></span>
                            </template>
                        </p>
                        <template x-if="b.status === 'pending'">
                            <p class="countdown">Giữ chỗ còn <b x-text="countdown(b.expires_at)"></b> — hết giờ chưa đặt cọc sẽ tự hủy.</p>
                        </template>
                    </div>
                    <div class="booking-actions">
                        <template x-if="b.status === 'pending' && remaining(b.expires_at) > 0">
                            <div class="stack">
                                <button class="btn primary sm" @click="payVnpay(b)" :disabled="busy">Đặt cọc qua VNPay</button>
                                <button class="btn ghost sm" x-show="SPORTBOOK.demoPayments" @click="demoPay(b)" :disabled="busy">Thanh toán thử (demo)</button>
                            </div>
                        </template>
                        <template x-if="canCancel(b)">
                            <button class="btn danger-ghost sm" @click="cancel(b)" :disabled="busy">Hủy đơn</button>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </section>

    {{-- ============ QUẢN LÝ (CHỦ SÂN) ============ --}}
    <section x-show="route === 'owner'">
        <h1>Quản lý sân</h1>

        <div class="card pad">
            <div class="row-between">
                <h3>Thống kê</h3>
                <form class="inline" @submit.prevent="loadStats()">
                    <input type="date" x-model="statsRange.from">
                    <span>→</span>
                    <input type="date" x-model="statsRange.to">
                    <button class="btn ghost sm">Xem</button>
                </form>
            </div>
            <template x-if="stats">
                <div>
                    <div class="stat-grid">
                        <div class="stat"><small>Doanh thu</small><strong x-text="money(stats.revenue)"></strong></div>
                        <div class="stat"><small>Tiền cọc đã thu</small><strong x-text="money(stats.deposits_collected)"></strong></div>
                        <div class="stat"><small>Tỷ lệ lấp đầy</small><strong x-text="(stats.occupancy_rate * 100).toFixed(1) + '%'"></strong></div>
                        <div class="stat"><small>Đơn xác nhận / hoàn thành</small><strong x-text="stats.bookings_by_status.confirmed + stats.bookings_by_status.completed"></strong></div>
                    </div>
                    <div class="status-row small">
                        <template x-for="(n, s) in stats.bookings_by_status" :key="s">
                            <span><span class="badge" :class="STATUS[s][1]" x-text="STATUS[s][0]"></span> <b x-text="n"></b></span>
                        </template>
                    </div>
                    <template x-if="stats.top_courts.length">
                        <table class="table">
                            <thead><tr><th>Sân đông khách</th><th>Số đơn</th><th>Doanh thu</th></tr></thead>
                            <tbody>
                            <template x-for="c in stats.top_courts" :key="c.court_id">
                                <tr><td x-text="courtLabel(c.court_id)"></td><td x-text="c.bookings"></td><td x-text="money(c.revenue)"></td></tr>
                            </template>
                            </tbody>
                        </table>
                    </template>
                </div>
            </template>
        </div>

        <div class="card pad">
            <div class="row-between">
                <h3>Lịch đặt trong ngày</h3>
                <input type="date" x-model="ownerDate" @change="loadOwnerBookings()">
            </div>
            <p class="muted" x-show="ownerBookings.length === 0">Không có đơn nào trong ngày này.</p>
            <table class="table" x-show="ownerBookings.length">
                <thead><tr><th>Giờ</th><th>Sân</th><th>Khách</th><th>Trạng thái</th><th>Tổng</th></tr></thead>
                <tbody>
                <template x-for="b in ownerBookings" :key="b.id">
                    <tr>
                        <td x-text="fmtTime(b.starts_at) + '–' + fmtTime(b.ends_at)"></td>
                        <td x-text="b.venue?.name + ' · ' + b.court?.name"></td>
                        <td x-text="(b.customer?.name || '') + (b.customer?.phone ? ' · ' + b.customer.phone : '')"></td>
                        <td><span class="badge" :class="STATUS[b.status][1]" x-text="STATUS[b.status][0]"></span></td>
                        <td x-text="money(b.total_price)"></td>
                    </tr>
                </template>
                </tbody>
            </table>
        </div>

        <div class="card pad">
            <h3>Cụm sân của tôi</h3>
            <template x-for="v in ownerVenues" :key="v.id">
                <div class="owner-venue">
                    <div class="row-between">
                        <div>
                            <strong x-text="v.name"></strong>
                            <p class="small muted" x-text="v.address + ', ' + v.district + ' · ' + v.open_time + '–' + v.close_time"></p>
                        </div>
                        <a class="btn ghost sm" :href="'#/venue/' + v.id">Xem lịch</a>
                    </div>
                    <table class="table">
                        <thead><tr><th>Sân</th><th>Môn</th><th>Giá gốc</th><th>Khung giá</th></tr></thead>
                        <tbody>
                        <template x-for="c in v.courts" :key="c.id">
                            <tr>
                                <td x-text="c.name"></td>
                                <td x-text="SPORTS[c.sport_type]"></td>
                                <td x-text="k(c.base_price_per_hour) + '/h'"></td>
                                <td class="small">
                                    <template x-for="r in c.price_rules" :key="r.id">
                                        <div>
                                            <span x-text="(r.day_type === 'weekend' ? 'Cuối tuần ' : 'Ngày thường ') + r.start_time.slice(0,5) + '–' + r.end_time.slice(0,5) + ': ' + k(r.price_per_hour) + '/h'"></span>
                                            <button class="link-danger" @click="deleteRule(r)">xóa</button>
                                        </div>
                                    </template>
                                </td>
                            </tr>
                        </template>
                        </tbody>
                    </table>
                </div>
            </template>

            <div class="forms">
                <form class="mini-form" @submit.prevent="createVenue()">
                    <h4>Thêm cụm sân</h4>
                    <input required placeholder="Tên cụm sân" x-model="forms.venue.name">
                    <input required placeholder="Địa chỉ" x-model="forms.venue.address">
                    <div class="two">
                        <input required placeholder="Quận" x-model="forms.venue.district">
                        <input required placeholder="Thành phố" x-model="forms.venue.city">
                    </div>
                    <div class="two">
                        <label class="small">Mở cửa <input type="time" x-model="forms.venue.open_time"></label>
                        <label class="small">Đóng cửa <input type="time" x-model="forms.venue.close_time"></label>
                    </div>
                    <button class="btn primary sm">Thêm</button>
                </form>

                <form class="mini-form" @submit.prevent="createCourt()">
                    <h4>Thêm sân con</h4>
                    <select required x-model="forms.court.venue_id">
                        <option value="">— Chọn cụm sân —</option>
                        <template x-for="v in ownerVenues" :key="v.id"><option :value="v.id" x-text="v.name"></option></template>
                    </select>
                    <input required placeholder="Tên sân (VD: Sân 4)" x-model="forms.court.name">
                    <select x-model="forms.court.sport_type">
                        <template x-for="(label, key) in SPORTS" :key="key"><option :value="key" x-text="label"></option></template>
                    </select>
                    <label class="small">Giá gốc / giờ (đ) <input type="number" min="10000" step="10000" x-model.number="forms.court.base_price_per_hour"></label>
                    <button class="btn primary sm">Thêm</button>
                </form>

                <form class="mini-form" @submit.prevent="createRule()">
                    <h4>Thêm khung giá</h4>
                    <select required x-model="forms.rule.court_id">
                        <option value="">— Chọn sân —</option>
                        <template x-for="v in ownerVenues" :key="v.id">
                            <optgroup :label="v.name">
                                <template x-for="c in v.courts" :key="c.id"><option :value="c.id" x-text="c.name"></option></template>
                            </optgroup>
                        </template>
                    </select>
                    <select x-model="forms.rule.day_type">
                        <option value="weekday">Ngày thường (T2–T6)</option>
                        <option value="weekend">Cuối tuần (T7–CN)</option>
                    </select>
                    <div class="two">
                        <label class="small">Từ <input type="time" step="1800" x-model="forms.rule.start_time"></label>
                        <label class="small">Đến <input type="time" step="1800" x-model="forms.rule.end_time"></label>
                    </div>
                    <label class="small">Giá / giờ (đ) <input type="number" min="10000" step="10000" x-model.number="forms.rule.price_per_hour"></label>
                    <button class="btn primary sm">Thêm</button>
                </form>
            </div>
        </div>
    </section>

    {{-- ============ ĐĂNG NHẬP / ĐĂNG KÝ ============ --}}
    <section x-show="route === 'login'">
        <div class="auth card pad">
            <div class="tabs two-tabs">
                <button class="tab" :class="{ active: authMode === 'login' }" @click="authMode = 'login'; authError = ''">Đăng nhập</button>
                <button class="tab" :class="{ active: authMode === 'register' }" @click="authMode = 'register'; authError = ''">Đăng ký</button>
            </div>
            <form @submit.prevent="submitAuth()">
                <template x-if="authMode === 'register'">
                    <div class="stack">
                        <input required placeholder="Họ tên" x-model="authForm.name">
                        <input placeholder="Số điện thoại" x-model="authForm.phone">
                        <div class="role-pick">
                            <label><input type="radio" value="customer" x-model="authForm.role"> Tôi muốn đặt sân</label>
                            <label><input type="radio" value="owner" x-model="authForm.role"> Tôi là chủ sân</label>
                        </div>
                    </div>
                </template>
                <div class="stack">
                    <input required type="email" placeholder="Email" x-model="authForm.email">
                    <input required type="password" placeholder="Mật khẩu (ít nhất 8 ký tự)" x-model="authForm.password">
                    <input x-show="authMode === 'register'" :required="authMode === 'register'" type="password" placeholder="Nhập lại mật khẩu" x-model="authForm.password_confirmation">
                </div>
                <p class="error" x-show="authError" x-text="authError"></p>
                <button class="btn primary block" :disabled="busy" x-text="authMode === 'login' ? 'Đăng nhập' : 'Tạo tài khoản'"></button>
            </form>
            <div class="demo-accounts small">
                <p class="muted">Tài khoản dùng thử (mật khẩu <code>password</code>):</p>
                <button class="btn ghost sm" @click="demoLogin('customer@sportbook.test')">Khách hàng</button>
                <button class="btn ghost sm" @click="demoLogin('owner@sportbook.test')">Chủ sân</button>
            </div>
        </div>
    </section>
</main>

<div class="toast" x-show="toast" x-transition :class="toast?.type" x-text="toast?.text"></div>

</body>
</html>
