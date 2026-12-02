<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>SportBook – Đặt sân thể thao online</title>
    <meta name="description" content="Tìm sân bóng đá mini, cầu lông, pickleball, tennis còn trống theo thời gian thực. Đặt sân và đặt cọc online trong 30 giây.">
    <meta name="theme-color" content="#15803d">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="SportBook">
    <meta property="og:title" content="SportBook – Đặt sân thể thao online">
    <meta property="og:description" content="Xem giờ trống theo thời gian thực, đặt sân và đặt cọc online trong 30 giây.">
    <meta property="og:image" content="{{ url('/images/og-image.png') }}">
    <meta property="og:url" content="{{ url('/') }}">
    <meta name="twitter:card" content="summary_large_image">

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">

    <script>
        window.SPORTBOOK = {
            realtimeUrl: @json(config('services.realtime.public_url')),
            demoPayments: @json((bool) config('booking.demo_payments')),
            policy: {
                holdMinutes: @json(config('booking.hold_minutes')),
                depositRatio: @json(config('booking.deposit_ratio')),
                freeCancelHours: @json(config('booking.free_cancel_hours')),
                maxDaysAhead: @json(config('booking.max_days_ahead')),
            },
            repoUrl: 'https://github.com/hoangthitramy/sportbook',
        };
    </script>
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/alpinejs/3.14.1/cdn.min.js"></script>
</head>
<body x-data="app()" x-init="init()" :class="{ 'menu-open': menuOpen, 'is-home': route === 'home' }">
@include('partials.icons')

{{-- ============================== HEADER ============================== --}}
<header class="topbar nav">
    <div class="container wrap topbar-inner">
        <a class="skip-link" href="#main" @click.prevent="document.getElementById('main').focus()">Bỏ qua, tới nội dung chính</a>
        <a href="#/" class="brand" @click="menuOpen = false" aria-label="SportBook – trang chủ">
            <img src="{{ asset('images/logo-mark.svg') }}" alt="" width="34" height="34">
            <span>Sport<b>Book</b></span>
        </a>

        <nav class="nav-menu" id="site-nav" :class="{ open: menuOpen }" aria-label="Điều hướng chính">
            <a href="#/venues" :class="{ active: ['venues', 'venue'].includes(route) }" @click="menuOpen = false">
                <svg class="i"><use href="#i-search"/></svg>Tìm sân
            </a>
            <template x-if="user">
                <a href="#/bookings" :class="{ active: ['bookings', 'booking'].includes(route) }" @click="menuOpen = false">
                    <svg class="i"><use href="#i-ticket"/></svg>Đơn của tôi
                </a>
            </template>
            <template x-if="isOwner">
                <a href="#/owner" :class="{ active: route === 'owner' }" @click="menuOpen = false">
                    <svg class="i"><use href="#i-dashboard"/></svg>Quản lý sân
                </a>
            </template>
            <template x-if="!user">
                <a href="#/register?role=owner" @click="menuOpen = false">
                    <svg class="i"><use href="#i-store"/></svg>Dành cho chủ sân
                </a>
            </template>
            <template x-if="!user">
                <a href="#/login" class="show-sm" @click="menuOpen = false">
                    <svg class="i"><use href="#i-user"/></svg>Đăng nhập
                </a>
            </template>
        </nav>

        <div class="topbar-actions">
            <template x-if="user">
                <div class="user-menu" @click.outside="userMenu = false">
                    <button class="avatar-btn" @click="userMenu = !userMenu" :aria-expanded="userMenu.toString()" aria-label="Tài khoản">
                        <span class="avatar" x-text="initials(user.name)"></span>
                        <span class="avatar-name" x-text="user.name"></span>
                        <svg class="i sm"><use href="#i-chevron-down"/></svg>
                    </button>
                    <div class="dropdown" x-show="userMenu" x-transition.origin.top.right x-cloak>
                        <div class="dropdown-head">
                            <strong x-text="user.name"></strong>
                            <small x-text="user.email"></small>
                            <span class="badge neutral" x-text="roleLabel(user.role)"></span>
                        </div>
                        <a href="#/account" @click="userMenu = false"><svg class="i"><use href="#i-user"/></svg>Tài khoản</a>
                        <a href="#/bookings" @click="userMenu = false"><svg class="i"><use href="#i-ticket"/></svg>Đơn của tôi</a>
                        <template x-if="isOwner">
                            <a href="#/owner" @click="userMenu = false"><svg class="i"><use href="#i-dashboard"/></svg>Quản lý sân</a>
                        </template>
                        <button @click="logout()"><svg class="i"><use href="#i-logout"/></svg>Đăng xuất</button>
                    </div>
                </div>
            </template>
            <template x-if="!user">
                <div class="auth-links">
                    <a href="#/login" class="btn btn-ghost hide-sm">Đăng nhập</a>
                    <a href="#/register" class="btn btn-primary">Đăng ký</a>
                </div>
            </template>
            <button class="menu-btn" type="button" @click="menuOpen = !menuOpen" :aria-expanded="menuOpen.toString()" aria-controls="site-nav" aria-label="Menu">
                <svg class="i"><use :href="menuOpen ? '#i-x' : '#i-menu'"/></svg>
            </button>
        </div>
    </div>
</header>

<main id="main" tabindex="-1" x-cloak>

{{-- ============================== TRANG CHỦ ==============================
     Bốn màn hình: giới thiệu → sân theo môn → cách đặt sân → (phần kết nằm trong footer) --}}
<section x-show="route === 'home'" class="home-hero" data-enter>
    <div class="container wrap">
      <div class="hero-text hero-inner grid-12">
        <div class="hero-copy">
            <h1>Đặt sân thể thao ở Hà Nội, <span class="text-brand">xem giờ trống ngay</span></h1>
            <p class="lead">Sân bóng đá mini, cầu lông, pickleball và tennis. Chọn giờ còn trống trên lịch 30 phút, giữ chỗ 10 phút và đặt cọc 30% qua VNPay.</p>

            <form class="hero-search" @submit.prevent="goSearch()">
                <label class="field">
                    <span>Tên sân</span>
                    <span class="field-icon">
                        <svg class="i" aria-hidden="true"><use href="#i-search"/></svg>
                        <input type="search" placeholder="Ví dụ: Mỹ Đình" x-model="filters.q">
                    </span>
                </label>
                <label class="field">
                    <span>Khu vực</span>
                    <span class="field-icon">
                        <svg class="i" aria-hidden="true"><use href="#i-pin"/></svg>
                        <select x-model="filters.district">
                            <option value="">Tất cả quận</option>
                            <template x-for="d in districts" :key="d"><option :value="d" x-text="d"></option></template>
                        </select>
                    </span>
                </label>
                <button class="btn btn-primary btn-lg">Tìm sân</button>
            </form>

            <ul class="hero-stats" aria-label="Số liệu hiện có" x-show="allVenues.length">
                <li><strong x-text="allVenues.length"></strong><span>cụm sân</span></li>
                <li><strong x-text="totalCourts"></strong><span>sân con</span></li>
                <li><strong x-text="districts.length"></strong><span>quận</span></li>
                <li><strong x-text="sportsAvailable.length"></strong><span>môn thể thao</span></li>
            </ul>
        </div>

        <div class="hero-visual" role="img" aria-label="Lịch sân Hoàng Mai Arena: khung 18:00 đến 19:30 được giữ chỗ, tổng 675.000đ">
            <div class="mock-card" data-ui>
                <div class="mock-head">
                    <div class="mock-art" x-html="courtArt('football_5', 1)"></div>
                    <div>
                        <strong>Sân bóng Hoàng Mai Arena</strong>
                        <small>Sân 1 · Bóng đá 5 người</small>
                    </div>
                    <span class="mock-live">Trực tiếp</span>
                </div>
                <div class="mock-days">
                    <span>T2<b>8</b></span><span class="on">T3<b>9</b></span><span>T4<b>10</b></span><span>T5<b>11</b></span><span>T6<b>12</b></span>
                </div>
                <div class="mock-slots">
                    <span class="busy">16:00</span><span>16:30</span><span class="busy">17:00</span><span class="busy">17:30</span>
                    <span class="sel">18:00</span><span class="sel">18:30</span><span class="sel">19:00</span><span>19:30</span>
                    <span>20:00</span><span class="busy">20:30</span><span>21:00</span><span>21:30</span>
                </div>
                <div class="mock-total">
                    <span>18:00 – 19:30 · 1 giờ 30 phút</span>
                    <strong>675.000đ</strong>
                </div>
                <div class="mock-confirm">
                    <svg class="i"><use href="#i-check-circle"/></svg>
                    <div><strong>Đã giữ chỗ</strong><small>Đặt cọc 203.000đ trong 10 phút</small></div>
                </div>
            </div>
        </div>
    </div>
</div>
</section>

<section x-show="route === 'home'" class="home-section" id="san-theo-mon">
    <div class="container wrap">
        <div class="section-head">
            <h2>Sân theo môn thể thao</h2>
            <a href="#/venues" class="btn btn-ghost"><span x-text="'Xem cả ' + allVenues.length + ' cụm sân'"></span> <svg class="i sm" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
        </div>
        <label class="field sport-select">
            <span>Môn thể thao</span>
            <select x-model="homeSport">
                <option value="">Tất cả các môn</option>
                <template x-for="s in sportCards.filter(x => x.count)" :key="s.key"><option :value="s.key" x-text="s.label"></option></template>
            </select>
        </label>
        <div class="chip-row" role="group" aria-label="Lọc theo môn">
            <button class="chip-toggle" :class="{ on: !homeSport }" @click="homeSport = ''">Tất cả</button>
            <template x-for="s in sportCards.filter(x => x.count)" :key="s.key">
                <button class="chip-toggle" :class="{ on: homeSport === s.key }" @click="homeSport = s.key">
                    <svg class="i sm" aria-hidden="true"><use :href="'#i-' + sportIcon(s.key)"/></svg><span x-text="s.label"></span>
                </button>
            </template>
        </div>
        <div class="venue-grid home-venues">
            <template x-for="n in (loading.venues && !allVenues.length ? 3 : 0)" :key="'sk' + n"><div class="venue-card skeleton"></div></template>
            <template x-for="v in homeVenues" :key="v.id">
                @include('partials.venue-card')
            </template>
        </div>
    </div>
</section>

<section x-show="route === 'home'" class="home-section home-steps" id="cach-dat-san">
    <div class="container wrap steps-split grid-12">
        <div>
            <h2>Đặt sân trong ba bước</h2>
            <p class="section-lead">Không gọi điện, không ghi sổ. Lịch cập nhật ngay khi có người đặt.</p>
            <ol class="steps">
                <li class="step">
                    <h3><span class="step-icon"><svg class="i" aria-hidden="true"><use href="#i-calendar"/></svg></span>Chọn sân và khung giờ</h3>
                    <p>Lịch chia ô 30 phút, giờ vàng tô màu riêng, giá hiện trên từng ô.</p>
                </li>
                <li class="step">
                    <h3><span class="step-icon"><svg class="i" aria-hidden="true"><use href="#i-wallet"/></svg></span>Giữ chỗ sân và đặt cọc</h3>
                    <p>Giờ bạn chọn được giữ <span x-text="policy.holdMinutes"></span> phút để đặt cọc <span x-text="Math.round(policy.depositRatio * 100) + '%'"></span> qua VNPay.</p>
                </li>
                <li class="step">
                    <h3><span class="step-icon"><svg class="i" aria-hidden="true"><use href="#i-ticket"/></svg></span>Nhận vé và ra sân</h3>
                    <p>Trả phần còn lại tại sân. Hủy trước <span x-text="policy.freeCancelHours"></span> giờ được hoàn toàn bộ tiền cọc.</p>
                </li>
            </ol>
            <a href="#/venues" class="btn btn-primary btn-lg">Tìm sân</a>
        </div>
        <div class="steps-visual" role="img" aria-label="Vé đặt sân cầu lông: Sân 2, 19:00 đến 21:00, đã trả cọc 72.000đ">
            <div class="ticket mini-ticket" data-ui>
                <div class="ticket-top">
                    <div class="ticket-art" x-html="courtArt('badminton', 7)"></div>
                    <div><small>Mã đặt sân</small><strong class="code">SB261209KXQ4TM</strong></div>
                </div>
                <div class="ticket-body">
                    <strong class="mini-title">Cầu lông Cầu Giấy Club</strong>
                    <div class="ticket-grid">
                        <div><small>Sân</small><strong>Sân 2</strong></div>
                        <div><small>Ngày</small><strong>9/12</strong></div>
                        <div><small>Giờ</small><strong>19:00 – 21:00</strong></div>
                    </div>
                </div>
                <div class="ticket-cut"></div>
                <div class="ticket-foot">
                    <div class="kv-row"><span>Tiền cọc · đã trả</span><span>72.000đ</span></div>
                    <div class="kv-row total"><span>Trả tại sân</span><strong>168.000đ</strong></div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ============================== DANH SÁCH SÂN ============================== --}}
<section x-show="route === 'venues'" class="container page">
    <div class="page-head">
        <h1>Tìm sân thể thao ở Hà Nội</h1>
    </div>

    <form class="filter-bar" @submit.prevent="applyFilters()">
        <label class="field grow">
            <span>Tên sân</span>
            <span class="field-icon">
                <svg class="i" aria-hidden="true"><use href="#i-search"/></svg>
                <input type="search" placeholder="Ví dụ: Mỹ Đình" x-model="filters.q" @input.debounce.400ms="applyFilters()">
            </span>
        </label>
        <label class="field">
            <span>Khu vực</span>
            <span class="field-icon">
                <svg class="i" aria-hidden="true"><use href="#i-pin"/></svg>
                <select x-model="filters.district" @change="applyFilters()">
                    <option value="">Tất cả quận</option>
                    <template x-for="d in districts" :key="d"><option :value="d" x-text="d"></option></template>
                </select>
            </span>
        </label>
        <label class="field">
            <span>Ngày</span>
            <span class="field-icon">
                <svg class="i" aria-hidden="true"><use href="#i-calendar"/></svg>
                <select x-model="filters.date" @change="if (filters.start_time && !searchTimes.includes(filters.start_time)) filters.start_time = ''; applyFilters()">
                    <option value="">Ngày bất kỳ</option>
                    <template x-for="d in days" :key="d.value"><option :value="d.value" x-text="fmtDateLong(d.value)"></option></template>
                </select>
            </span>
        </label>
        <label class="field">
            <span>Giờ bắt đầu</span>
            <span class="field-icon">
                <svg class="i" aria-hidden="true"><use href="#i-clock"/></svg>
                <select x-model="filters.start_time" @change="applyFilters()">
                    <option value="">Giờ bất kỳ</option>
                    <template x-for="t in searchTimes" :key="t"><option :value="t" x-text="t"></option></template>
                </select>
            </span>
        </label>
        <label class="field">
            <span>Thời lượng</span>
            <select x-model.number="filters.duration" @change="applyFilters()">
                <template x-for="d in durations" :key="d.v"><option :value="d.v" x-text="d.l" :selected="d.v === filters.duration"></option></template>
            </select>
        </label>
    </form>
    <p class="search-hint" x-show="filters.date && !filters.start_time"><svg class="i sm" aria-hidden="true"><use href="#i-info"/></svg>Chọn thêm giờ bắt đầu để xem sân nào còn trống.</p>
    <div class="chip-row">
        <button class="chip-toggle" :class="{ on: !filters.sport_type }" @click="filters.sport_type = ''; applyFilters()">Tất cả</button>
        <template x-for="(label, key) in SPORTS" :key="key">
            <button class="chip-toggle" :class="{ on: filters.sport_type === key }" @click="filters.sport_type = key; applyFilters()">
                <svg class="i sm"><use :href="'#i-' + sportIcon(key)"/></svg><span x-text="label"></span>
            </button>
        </template>
    </div>

    <h2 class="results-title" x-text="loading.venues ? 'Đang tải…' : (timeSearch
        ? venues.length + ' cụm sân còn trống ' + filters.start_time + '–' + addMin(filters.start_time, filters.duration) + ', ' + fmtDateLong(filters.date)
        : venues.length + ' cụm sân phù hợp')"></h2>
    <div class="venue-grid">
        <template x-for="n in (loading.venues && !venues.length ? 6 : 0)" :key="'sk' + n"><div class="venue-card skeleton"></div></template>
        <template x-for="v in venues" :key="v.id">
            @include('partials.venue-card')
        </template>
    </div>

    <div class="empty" x-show="!loading.venues && !venues.length">
        <span class="empty-icon"><svg class="i"><use href="#i-search"/></svg></span>
        <h3 x-text="timeSearch ? 'Khung giờ này đã kín sân' : 'Không tìm thấy sân phù hợp'"></h3>
        <p class="muted" x-text="timeSearch ? 'Thử giờ khác, ngày khác hoặc rút ngắn thời lượng.' : 'Thử bỏ bớt bộ lọc hoặc tìm theo tên khác.'"></p>
        <button class="btn btn-ghost" @click="resetFilters()">Xóa bộ lọc</button>
    </div>
</section>

{{-- ============================== CHI TIẾT SÂN ============================== --}}
<section x-show="route === 'venue'" class="container page">
    <template x-if="!venue">
        <div class="skeleton venue-hero-skel"></div>
    </template>
    <template x-if="venue">
        <div>
            <nav class="breadcrumb">
                <a href="#/">Trang chủ</a><svg class="i sm"><use href="#i-chevron-right"/></svg>
                <a href="#/venues">Tìm sân</a><svg class="i sm"><use href="#i-chevron-right"/></svg>
                <span x-text="venue.name"></span>
            </nav>

            <div class="venue-hero">
                <div class="venue-hero-art" x-html="courtArt(venue.courts[0]?.sport_type, venue.id)"></div>
                <div class="venue-hero-info">
                    <div class="chips">
                        <template x-for="s in uniqueSports(venue.courts)" :key="s">
                            <span class="chip"><svg class="i sm"><use :href="'#i-' + sportIcon(s)"/></svg><span x-text="SPORTS[s]"></span></span>
                        </template>
                    </div>
                    <h1 x-text="venue.name"></h1>
                    <ul class="meta-list">
                        <li><svg class="i"><use href="#i-pin"/></svg><span x-text="venue.address + ', ' + venue.district + ', ' + venue.city"></span></li>
                        <li><svg class="i"><use href="#i-clock"/></svg><span x-text="'Mở cửa ' + venue.open_time + ' – ' + venue.close_time + ' hằng ngày'"></span></li>
                        <li x-show="venue.phone"><svg class="i"><use href="#i-phone"/></svg><a :href="'tel:' + (venue.phone || '').replace(/\s/g, '')" x-text="venue.phone"></a></li>
                    </ul>
                </div>
            </div>

            <div class="venue-layout">
                <div class="venue-main">
                    <div class="card">
                        <div class="card-head">
                            <h2>Lịch sân</h2>
                            <span class="live" :class="{ on: realtimeOn }" :title="realtimeOn ? 'Lịch tự cập nhật khi có người đặt' : 'Không kết nối được máy chủ realtime'">
                                <span class="live-dot"></span><span x-text="realtimeOn ? 'Trực tiếp' : 'Ngoại tuyến'"></span>
                            </span>
                        </div>

                        <div class="court-tabs" role="tablist">
                            <template x-for="c in venue.courts" :key="c.id">
                                <button role="tab" class="court-tab" :class="{ active: courtId === c.id }" @click="selectCourt(c.id)">
                                    <strong x-text="c.name"></strong>
                                    <small x-text="SPORTS[c.sport_type] + ' · từ ' + k(c.base_price_per_hour)"></small>
                                </button>
                            </template>
                        </div>

                        <div class="day-strip">
                            <button class="day-nav" @click="scrollDays(-1)" aria-label="Ngày trước"><svg class="i"><use href="#i-chevron-left"/></svg></button>
                            <div class="days" x-ref="days">
                                <template x-for="d in days" :key="d.value">
                                    <button class="day" :class="{ active: date === d.value, weekend: d.weekend }" @click="selectDate(d.value)">
                                        <small x-text="d.dow"></small>
                                        <strong x-text="d.day"></strong>
                                        <small x-text="d.month"></small>
                                    </button>
                                </template>
                            </div>
                            <button class="day-nav" @click="scrollDays(1)" aria-label="Ngày sau"><svg class="i"><use href="#i-chevron-right"/></svg></button>
                        </div>

                        <div class="legend">
                            <span><i class="sw sw-free"></i>Còn trống</span>
                            <span><i class="sw sw-peak"></i>Giờ vàng</span>
                            <span><i class="sw sw-sel"></i>Bạn chọn</span>
                            <span><i class="sw sw-busy"></i>Đã đặt</span>
                        </div>

                        <div class="slots" :class="{ loading: loading.slots }">
                            <template x-for="(s, i) in slots" :key="s.start">
                                <button class="slot"
                                        :class="{ busy: s.booked, past: s.past && !s.booked, sel: inSelection(i), peak: s.available && s.price_per_hour > basePrice, flash: flashed.includes(s.start) }"
                                        :disabled="!s.available"
                                        :title="s.available ? s.start + '–' + s.end + ' · ' + money(s.price_per_hour) + '/giờ' : (s.booked ? 'Đã có người đặt' : 'Đã qua giờ')"
                                        @click="pick(i)">
                                    <strong x-text="s.start"></strong>
                                    <small x-text="s.available ? k(s.price_per_hour) : (s.booked ? 'Đã đặt' : '—')"></small>
                                </button>
                            </template>
                        </div>
                        <p class="hint-line"><svg class="i sm"><use href="#i-info"/></svg>Bấm ô <b>bắt đầu</b> rồi ô <b>kết thúc</b>. Mỗi lần đặt từ 1 đến 4 giờ.</p>
                    </div>

                    <div class="card" x-show="venue.description || venue.amenities.length">
                        <h2>Giới thiệu</h2>
                        <p class="prose" x-text="venue.description"></p>
                        <div class="amenities" x-show="venue.amenities.length">
                            <template x-for="a in venue.amenities" :key="a">
                                <span class="amenity"><svg class="i"><use :href="'#i-' + (AMENITIES[a]?.icon || 'check')"/></svg><span x-text="AMENITIES[a]?.label || a"></span></span>
                            </template>
                        </div>
                    </div>

                    <div class="card">
                        <h2>Bảng giá</h2>
                        <div class="table-wrap">
                            <table class="table price-table">
                                <thead><tr><th>Sân</th><th>Giá thường</th><th>Ngày thường</th><th>Cuối tuần</th></tr></thead>
                                <tbody>
                                <template x-for="c in venue.courts" :key="c.id">
                                    <tr>
                                        <td><strong x-text="c.name"></strong><br><small class="muted" x-text="SPORTS[c.sport_type]"></small></td>
                                        <td data-label="Giá thường" x-text="money(c.base_price_per_hour) + '/h'"></td>
                                        <td data-label="Ngày thường" x-html="ruleText(c, 'weekday')"></td>
                                        <td data-label="Cuối tuần" x-html="ruleText(c, 'weekend')"></td>
                                    </tr>
                                </template>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card">
                        <h2>Chính sách đặt sân</h2>
                        <ul class="policy-list">
                            <li><span class="policy-icon"><svg class="i"><use href="#i-clock"/></svg></span><div><strong x-text="'Giữ chỗ ' + policy.holdMinutes + ' phút'"></strong><p>Sau khi bấm đặt, giờ bạn chọn được giữ riêng cho bạn trong lúc thanh toán cọc.</p></div></li>
                            <li><span class="policy-icon"><svg class="i"><use href="#i-wallet"/></svg></span><div><strong x-text="'Đặt cọc ' + Math.round(policy.depositRatio * 100) + '%'"></strong><p>Thanh toán qua VNPay. Phần còn lại trả trực tiếp tại sân.</p></div></li>
                            <li><span class="policy-icon"><svg class="i"><use href="#i-shield"/></svg></span><div><strong x-text="'Hủy trước ' + policy.freeCancelHours + ' giờ: hoàn 100% cọc'"></strong><p>Hủy sát giờ hơn sẽ không được hoàn cọc để đảm bảo quyền lợi cho chủ sân.</p></div></li>
                        </ul>
                    </div>
                </div>

                <aside class="venue-aside">
                    <div class="card summary">
                        <h3>Thông tin đặt sân</h3>
                        <template x-if="!selection">
                            <div class="summary-empty">
                                <svg class="i"><use href="#i-calendar"/></svg>
                                <p>Chọn khung giờ trên lịch để xem giá.</p>
                            </div>
                        </template>
                        <template x-if="selection">
                            <div>
                                <dl class="kv">
                                    <dt>Sân</dt><dd x-text="currentCourt?.name + ' · ' + SPORTS[currentCourt?.sport_type]"></dd>
                                    <dt>Ngày</dt><dd x-text="fmtDateLong(date)"></dd>
                                    <dt>Giờ</dt><dd><strong x-text="selection.start + ' – ' + selection.end"></strong></dd>
                                    <dt>Thời lượng</dt><dd x-text="duration(selection.minutes)"></dd>
                                </dl>
                                <div class="price-box">
                                    <div><span>Tổng tiền</span><strong x-text="money(selection.price)"></strong></div>
                                    <div class="deposit"><span x-text="'Đặt cọc ' + Math.round(policy.depositRatio * 100) + '%'"></span><strong x-text="money(depositOf(selection.price))"></strong></div>
                                </div>
                                <p class="warn-line" x-show="selection?.minutes < 60"><svg class="i sm"><use href="#i-alert"/></svg>Chọn thêm ô kết thúc (tối thiểu 1 giờ).</p>
                                <textarea x-show="user" rows="2" placeholder="Ghi chú cho chủ sân (không bắt buộc)" x-model="note" maxlength="500"></textarea>
                                <button class="btn btn-primary btn-block btn-lg" :disabled="!selection || selection.minutes < 60 || busy" @click="book()">
                                    <span x-show="!busy" x-text="user ? 'Giữ chỗ ngay' : 'Đăng nhập để đặt sân'"></span>
                                    <span x-show="busy" class="spinner"></span>
                                </button>
                                <button class="btn btn-link btn-block" @click="clearSelection()">Chọn lại</button>
                            </div>
                        </template>
                    </div>
                </aside>
            </div>

            {{-- Thanh đặt sân cố định ở đáy màn hình điện thoại --}}
            <div class="mobile-bar" x-show="selection" x-transition.opacity>
                <div>
                    <strong x-text="selection ? selection.start + ' – ' + selection.end : ''"></strong>
                    <small x-text="selection ? money(selection.price) : ''"></small>
                </div>
                <button class="btn btn-primary" :disabled="!selection || selection.minutes < 60 || busy" @click="book()" x-text="user ? 'Giữ chỗ ngay' : 'Đăng nhập'"></button>
            </div>
        </div>
    </template>
</section>

{{-- ============================== CHI TIẾT ĐƠN / THANH TOÁN ============================== --}}
<section x-show="route === 'booking'" class="container page narrow">
    <template x-if="!booking">
        <div class="skeleton ticket-skel"></div>
    </template>
    <template x-if="booking">
        <div>
            <a href="#/bookings" class="back-link"><svg class="i sm"><use href="#i-chevron-left"/></svg>Đơn của tôi</a>

            <div class="status-banner" :class="'st-' + booking.status">
                <svg class="i"><use :href="'#i-' + statusIcon(booking.status)"/></svg>
                <div>
                    <strong x-text="statusTitle(booking)"></strong>
                    <p x-text="statusText(booking)"></p>
                </div>
                <template x-if="booking.status === 'pending' && remaining(booking.expires_at) > 0">
                    <div class="big-countdown" x-text="countdown(booking.expires_at)"></div>
                </template>
            </div>

            <div class="booking-detail">
                <div class="ticket">
                    <div class="ticket-top">
                        <div class="ticket-art" x-html="courtArt(booking.court?.sport_type, booking.venue?.id)"></div>
                        <div>
                            <small>Mã đặt sân</small>
                            <div class="code-line">
                                <strong class="code" x-text="booking.code"></strong>
                                <button class="icon-btn" @click="copy(booking.code)" title="Sao chép mã"><svg class="i sm"><use href="#i-copy"/></svg></button>
                            </div>
                        </div>
                    </div>
                    <div class="ticket-body">
                        <h2 x-text="booking.venue?.name"></h2>
                        <p class="muted" x-text="booking.venue?.address"></p>
                        <div class="ticket-grid">
                            <div><small>Sân</small><strong x-text="booking.court?.name"></strong><span x-text="SPORTS[booking.court?.sport_type]"></span></div>
                            <div><small>Ngày</small><strong x-text="fmtDay(booking.starts_at)"></strong><span x-text="fmtWeekday(booking.starts_at)"></span></div>
                            <div><small>Giờ</small><strong x-text="fmtTime(booking.starts_at) + ' – ' + fmtTime(booking.ends_at)"></strong><span x-text="duration(minutesBetween(booking.starts_at, booking.ends_at))"></span></div>
                        </div>
                        <template x-if="booking.note">
                            <p class="note"><svg class="i sm"><use href="#i-edit"/></svg><span x-text="booking.note"></span></p>
                        </template>
                    </div>
                    <div class="ticket-cut"></div>
                    <div class="ticket-foot">
                        <div class="kv-row"><span>Tổng tiền sân</span><span x-text="money(booking.total_price)"></span></div>
                        <div class="kv-row"><span>Tiền cọc</span><span x-text="money(booking.deposit_amount) + (booking.paid_at ? ' · đã trả' : '')"></span></div>
                        <div class="kv-row total" x-show="['confirmed', 'completed'].includes(booking.status)"><span>Trả tại sân</span><strong x-text="money(booking.total_price - booking.deposit_amount)"></strong></div>
                        <div class="kv-row total" x-show="booking.status === 'cancelled'"><span>Hoàn lại</span><strong x-text="money(booking.refund_amount)"></strong></div>
                    </div>
                </div>

                <div class="booking-side">
                    <template x-if="booking.status === 'pending' && remaining(booking.expires_at) > 0">
                        <div class="card pay-card">
                            <h3>Thanh toán tiền cọc</h3>
                            <div class="pay-amount"><span>Số tiền</span><strong x-text="money(booking.deposit_amount)"></strong></div>
                            <div class="pay-methods">
                                <label class="pay-method" :class="{ on: payMethod === 'vnpay' }">
                                    <input type="radio" value="vnpay" x-model="payMethod">
                                    <span class="vnpay-logo">VN<b>PAY</b></span>
                                    <span><strong>VNPay</strong><small>Thẻ ATM, QR ngân hàng, Visa/Master</small></span>
                                </label>
                                <template x-if="SPORTBOOK.demoPayments">
                                    <label class="pay-method" :class="{ on: payMethod === 'demo' }">
                                        <input type="radio" value="demo" x-model="payMethod">
                                        <span class="demo-logo"><svg class="i"><use href="#i-zap"/></svg></span>
                                        <span><strong>Thanh toán thử</strong><small>Chế độ demo, không trừ tiền thật</small></span>
                                    </label>
                                </template>
                            </div>
                            <button class="btn btn-primary btn-block btn-lg" @click="pay()" :disabled="busy">
                                <svg class="i" x-show="!busy"><use href="#i-lock"/></svg>
                                <span x-show="!busy" x-text="'Thanh toán ' + money(booking.deposit_amount)"></span>
                                <span x-show="busy" class="spinner"></span>
                            </button>
                            <p class="secure-note"><svg class="i sm"><use href="#i-shield"/></svg>Giao dịch được mã hóa và xác thực chữ ký</p>
                        </div>
                    </template>

                    <div class="card">
                        <h3>Tiến trình</h3>
                        <ol class="timeline">
                            <template x-for="step in timeline(booking)" :key="step.label">
                                <li :class="step.state">
                                    <span class="tl-dot"><svg class="i sm" x-show="step.state === 'done'"><use href="#i-check"/></svg></span>
                                    <div><strong x-text="step.label"></strong><small x-text="step.time"></small></div>
                                </li>
                            </template>
                        </ol>
                    </div>

                    <div class="side-actions">
                        <a class="btn btn-ghost btn-block" :href="'#/venue/' + booking.venue?.id"><svg class="i"><use href="#i-calendar"/></svg>Đặt thêm tại sân này</a>
                        <template x-if="canCancel(booking)">
                            <button class="btn btn-danger-ghost btn-block" @click="cancel(booking)" :disabled="busy"><svg class="i"><use href="#i-x-circle"/></svg>Hủy đơn</button>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </template>
</section>

{{-- ============================== ĐƠN CỦA TÔI ============================== --}}
<section x-show="route === 'bookings'" class="container page narrow">
    <div class="page-head">
        <h1>Đơn của tôi</h1>
    </div>
    <div class="seg">
        <template x-for="t in bookingTabs" :key="t.key">
            <button :class="{ on: bookingTab === t.key }" @click="bookingTab = t.key">
                <span x-text="t.label"></span><span class="count" x-text="bookingsByTab(t.key).length"></span>
            </button>
        </template>
    </div>

    <div class="booking-list">
        <template x-for="n in (loading.bookings && !myBookings.length ? 3 : 0)" :key="'sk' + n"><div class="booking-row skeleton"></div></template>
        <template x-for="b in bookingsByTab(bookingTab)" :key="b.id">
            <a class="booking-row" :href="'#/booking/' + b.id">
                <div class="date-tile" :class="{ dim: !['pending', 'confirmed'].includes(b.status) }">
                    <small x-text="fmtWeekday(b.starts_at, true)"></small>
                    <strong x-text="new Date(b.starts_at).getDate()"></strong>
                    <small x-text="'Th ' + (new Date(b.starts_at).getMonth() + 1)"></small>
                </div>
                <div class="booking-row-main">
                    <div class="row-title">
                        <strong x-text="b.venue?.name"></strong>
                        <span class="badge" :class="STATUS[b.status].tone" x-text="STATUS[b.status].label"></span>
                    </div>
                    <p class="muted">
                        <span x-text="fmtTime(b.starts_at) + ' – ' + fmtTime(b.ends_at)"></span> ·
                        <span x-text="b.court?.name + ' · ' + SPORTS[b.court?.sport_type]"></span>
                    </p>
                    <template x-if="b.status === 'pending' && remaining(b.expires_at) > 0">
                        <p class="countdown-inline"><svg class="i sm"><use href="#i-clock"/></svg>Còn <b x-text="countdown(b.expires_at)"></b> để đặt cọc</p>
                    </template>
                </div>
                <div class="booking-row-price">
                    <strong x-text="money(b.total_price)"></strong>
                    <small class="muted" x-text="b.code"></small>
                </div>
                <svg class="i chevron"><use href="#i-chevron-right"/></svg>
            </a>
        </template>
    </div>

    <div class="empty" x-show="!loading.bookings && !bookingsByTab(bookingTab).length">
        <span class="empty-icon"><svg class="i"><use href="#i-ticket"/></svg></span>
        <h3 x-text="bookingTab === 'upcoming' ? 'Bạn chưa có lịch đá nào sắp tới' : 'Chưa có đơn nào'"></h3>
        <p class="muted">Tìm một sân gần bạn và đặt ngay.</p>
        <a href="#/venues" class="btn btn-primary">Tìm sân</a>
    </div>
</section>

{{-- ============================== TÀI KHOẢN ============================== --}}
<section x-show="route === 'account'" class="container page narrow">
    <div class="page-head"><h1>Tài khoản</h1></div>
    <template x-if="user">
        <div class="account-grid">
            <div class="card profile-card">
                <span class="avatar xl" x-text="initials(user.name)"></span>
                <strong x-text="user.name"></strong>
                <small class="muted" x-text="user.email"></small>
                <span class="badge neutral" x-text="roleLabel(user.role)"></span>
            </div>
            <div class="stack-lg">
                <form class="card form" @submit.prevent="saveProfile()">
                    <h3>Thông tin cá nhân</h3>
                    <label>Họ và tên<input required x-model="profileForm.name" maxlength="255"></label>
                    <label>Số điện thoại<input x-model="profileForm.phone" placeholder="0912 345 678" inputmode="tel"></label>
                    <label>Email<input :value="user.email" disabled></label>
                    <div class="form-actions"><button class="btn btn-primary" :disabled="busy">Lưu thay đổi</button></div>
                </form>
                <form class="card form" @submit.prevent="savePassword()">
                    <h3>Đổi mật khẩu</h3>
                    <label>Mật khẩu hiện tại<input type="password" required x-model="passwordForm.current_password" autocomplete="current-password"></label>
                    <label>Mật khẩu mới<input type="password" required minlength="8" x-model="passwordForm.password" autocomplete="new-password"></label>
                    <label>Nhập lại mật khẩu mới<input type="password" required minlength="8" x-model="passwordForm.password_confirmation" autocomplete="new-password"></label>
                    <p class="muted small">Đổi mật khẩu sẽ đăng xuất bạn khỏi các thiết bị khác.</p>
                    <div class="form-actions"><button class="btn btn-primary" :disabled="busy">Đổi mật khẩu</button></div>
                </form>
            </div>
        </div>
    </template>
</section>

{{-- ============================== QUẢN LÝ SÂN ============================== --}}
@include('partials.owner')

{{-- ============================== ĐĂNG NHẬP / ĐĂNG KÝ ============================== --}}
<section x-show="route === 'login' || route === 'register'" class="auth-page">
    <div class="auth-panel" aria-hidden="true">
        <div class="auth-panel-inner">
            <img src="{{ asset('images/logo-mark.svg') }}" alt="" width="52" height="52">
            <h2>Sân đẹp, giờ đẹp,<br>đặt ngay trong 30 giây.</h2>
            <ul class="check-list">
                <li><svg class="i"><use href="#i-check"/></svg>Lịch trống cập nhật theo thời gian thực</li>
                <li><svg class="i"><use href="#i-check"/></svg>Đặt cọc an toàn qua VNPay</li>
                <li><svg class="i"><use href="#i-check"/></svg>Hủy trước 24 giờ hoàn 100% cọc</li>
            </ul>
            <div class="auth-art" x-html="courtArt('football_5', 3)"></div>
        </div>
    </div>
    <div class="auth-form-wrap">
        <div class="auth-box">
            <h1 x-text="route === 'login' ? 'Đăng nhập để đặt sân' : 'Tạo tài khoản đặt sân'"></h1>
            <p class="muted" x-show="route === 'login'">Đăng nhập để đặt sân và quản lý đơn của bạn.</p>
            <p class="muted" x-show="route === 'register'">Miễn phí, chỉ mất chưa đến một phút.</p>

            <form class="form" @submit.prevent="submitAuth()">
                <template x-if="route === 'register'">
                    <div class="form">
                        <div class="role-cards">
                            <label class="role-card" :class="{ on: authForm.role === 'customer' }">
                                <input type="radio" value="customer" x-model="authForm.role">
                                <svg class="i"><use href="#i-user"/></svg>
                                <strong>Người chơi</strong><small>Tìm và đặt sân</small>
                            </label>
                            <label class="role-card" :class="{ on: authForm.role === 'owner' }">
                                <input type="radio" value="owner" x-model="authForm.role">
                                <svg class="i"><use href="#i-store"/></svg>
                                <strong>Chủ sân</strong><small>Đăng sân, nhận đặt lịch</small>
                            </label>
                        </div>
                        <label>Họ và tên<input required x-model="authForm.name" autocomplete="name"></label>
                        <label>Số điện thoại<input x-model="authForm.phone" inputmode="tel" autocomplete="tel" placeholder="Không bắt buộc"></label>
                    </div>
                </template>
                <label>Email<input required type="email" x-model="authForm.email" autocomplete="email"></label>
                <label>Mật khẩu
                    <input required type="password" x-model="authForm.password" :autocomplete="route === 'login' ? 'current-password' : 'new-password'" :minlength="route === 'register' ? 8 : null">
                </label>
                <template x-if="route === 'register'">
                    <label>Nhập lại mật khẩu<input required type="password" minlength="8" x-model="authForm.password_confirmation" autocomplete="new-password"></label>
                </template>
                <p class="form-error" x-show="authError"><svg class="i sm"><use href="#i-alert"/></svg><span x-text="authError"></span></p>
                <button class="btn btn-primary btn-block btn-lg" :disabled="busy">
                    <span x-show="!busy" x-text="route === 'login' ? 'Đăng nhập' : 'Tạo tài khoản'"></span>
                    <span x-show="busy" class="spinner"></span>
                </button>
            </form>

            <p class="switch-auth" x-show="route === 'login'">Chưa có tài khoản? <a href="#/register">Đăng ký</a></p>
            <p class="switch-auth" x-show="route === 'register'">Đã có tài khoản? <a href="#/login">Đăng nhập</a></p>

            <div class="demo-box" x-show="route === 'login'">
                <p><svg class="i sm"><use href="#i-zap"/></svg>Dùng thử nhanh với tài khoản demo</p>
                <div>
                    <button class="btn btn-ghost btn-sm" @click="demoLogin('customer@sportbook.test')"><svg class="i sm"><use href="#i-user"/></svg>Người chơi</button>
                    <button class="btn btn-ghost btn-sm" @click="demoLogin('owner@sportbook.test')"><svg class="i sm"><use href="#i-store"/></svg>Chủ sân</button>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ============================== KẾT QUẢ THANH TOÁN ============================== --}}
<section x-show="route === 'payment-result'" class="container page narrow">
    <div class="result-card card" x-show="paymentResult">
        <span class="result-icon" :class="paymentResult?.success ? 'ok' : 'fail'">
            <svg class="i"><use :href="paymentResult?.success ? '#i-check-circle' : '#i-x-circle'"/></svg>
        </span>
        <h1 x-text="paymentResult?.success ? 'Thanh toán thành công' : 'Thanh toán chưa thành công'"></h1>
        <p class="muted" x-text="paymentMessage()"></p>
        <div class="result-actions">
            <a class="btn btn-primary" x-show="paymentResult?.booking_id" :href="paymentResult?.booking_id ? '#/booking/' + paymentResult.booking_id : '#/bookings'">Xem đơn đặt sân</a>
            <a class="btn btn-ghost" href="#/">Về trang chủ</a>
        </div>
    </div>
</section>

{{-- ============================== 404 ============================== --}}
<section x-show="route === 'notfound'" class="container page narrow">
    <div class="result-card card">
        <span class="result-icon fail"><svg class="i"><use href="#i-alert"/></svg></span>
        <h1>Không tìm thấy trang</h1>
        <p class="muted">Đường dẫn có thể đã thay đổi hoặc không tồn tại.</p>
        <div class="result-actions"><a class="btn btn-primary" href="/#/">Về trang chủ</a><a class="btn btn-ghost" href="/#/venues">Tìm sân</a></div>
    </div>
</section>

</main>

{{-- ============================== FOOTER (trang chủ: kèm phần kết cho chủ sân) ============================== --}}
<footer class="footer" :class="{ closing: route === 'home' }" x-show="!['login', 'register'].includes(route)" x-cloak>
    <div class="container wrap footer-wrap">
        <div class="closing-cta grid-12" x-show="route === 'home'">
            <div>
                <h2>Phần mềm quản lý cho chủ sân</h2>
                <p class="section-lead">Đăng sân, cài giá giờ vàng và theo dõi doanh thu mỗi ngày. Khách tự đặt và đặt cọc, không còn trùng lịch.</p>
                <ul class="closing-points">
                    <li><svg class="i" aria-hidden="true"><use href="#i-calendar"/></svg><span>Lịch đặt theo ngày, kèm số điện thoại của khách</span></li>
                    <li><svg class="i" aria-hidden="true"><use href="#i-percent"/></svg><span>Giá riêng cho giờ vàng và cuối tuần</span></li>
                    <li><svg class="i" aria-hidden="true"><use href="#i-chart"/></svg><span>Doanh thu, tiền cọc và tỷ lệ lấp đầy theo ngày</span></li>
                </ul>
                <a href="#/register?role=owner" class="btn btn-primary btn-lg">Đăng ký chủ sân</a>
            </div>
            <div class="dash-mock" data-ui role="img" aria-label="Trang quản lý của chủ sân: doanh thu, lượt đặt và tỷ lệ lấp đầy trong tuần">
                <div class="dash-mock-head"><strong>Tổng quan tuần này</strong><span>Sân bóng Hoàng Mai Arena</span></div>
                <div class="dash-kpis">
                    <div><small>Doanh thu</small><strong>21,6tr</strong></div>
                    <div><small>Lượt đặt</small><strong>48</strong></div>
                    <div><small>Lấp đầy</small><strong>31%</strong></div>
                </div>
                <div class="dash-bars"><i style="height:52%"></i><i style="height:61%"></i><i style="height:48%"></i><i style="height:70%"></i><i style="height:83%"></i><i style="height:100%"></i><i style="height:92%"></i></div>
                <div class="dash-days"><span>T2</span><span>T3</span><span>T4</span><span>T5</span><span>T6</span><span>T7</span><span>CN</span></div>
                <div class="dash-rows">
                    <div><span>18:00 – 19:30 · Sân 1</span><strong>Đã xác nhận</strong></div>
                    <div><span>19:30 – 21:00 · Sân 3</span><strong>Chờ đặt cọc</strong></div>
                </div>
            </div>
        </div>
        <div class="footer-base">
        <div class="footer-inner grid-12">
            <div class="footer-brand">
                <a href="#/" class="brand"><img src="{{ asset('images/logo-mark.svg') }}" alt="" width="30" height="30"><span>Sport<b>Book</b></span></a>
                <p>Đặt sân thể thao ở Hà Nội: giờ trống theo thời gian thực, đặt cọc qua VNPay.</p>
            </div>
            <nav class="footer-links" aria-label="Liên kết cuối trang">
                <div><h3>Người chơi</h3><a href="#/venues">Tìm sân</a><a href="#/bookings">Đơn của tôi</a></div>
                <div><h3>Chủ sân</h3><a href="#/register?role=owner">Đăng ký chủ sân</a><a href="#/owner">Trang quản lý</a></div>
                <div><h3>Lập trình viên</h3><a href="/docs/api" target="_blank" rel="noopener">Tài liệu API</a><a :href="SPORTBOOK.repoUrl" target="_blank" rel="noopener">Mã nguồn</a></div>
            </nav>
        </div>
        <div class="footer-bottom">
            <span>© 2026 SportBook</span>
            <span>Laravel · Node.js · Socket.IO · VNPay</span>
        </div>
        </div>
    </div>
</footer>

{{-- ============================== HỘP THOẠI & THÔNG BÁO ============================== --}}
<div class="modal-backdrop" x-show="dialog" x-transition.opacity x-cloak @keydown.escape.window="closeDialog(false)">
    <div class="modal" role="dialog" aria-modal="true" @click.outside="closeDialog(false)">
        <span class="modal-icon" :class="dialog?.danger ? 'danger' : ''"><svg class="i"><use :href="dialog?.danger ? '#i-alert' : '#i-info'"/></svg></span>
        <h3 x-text="dialog?.title"></h3>
        <p x-text="dialog?.message"></p>
        <div class="modal-actions">
            <button class="btn btn-ghost" @click="closeDialog(false)" x-text="dialog?.cancelText || 'Quay lại'"></button>
            <button class="btn" :class="dialog?.danger ? 'btn-danger' : 'btn-primary'" @click="closeDialog(true)" x-text="dialog?.confirmText || 'Đồng ý'"></button>
        </div>
    </div>
</div>

@include('partials.venue-form')

<div class="toasts" aria-live="polite">
    <template x-for="t in toasts" :key="t.id">
        <div class="toast" :class="t.type">
            <svg class="i"><use :href="t.type === 'error' ? '#i-alert' : '#i-check-circle'"/></svg>
            <span x-text="t.text"></span>
        </div>
    </template>
</div>

</body>
</html>
