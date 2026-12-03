/* SportBook – giao diện web (Alpine.js). Gọi REST API cùng domain tại /api. */

const SPORTS = {
    football_5: 'Bóng đá 5',
    football_7: 'Bóng đá 7',
    badminton: 'Cầu lông',
    pickleball: 'Pickleball',
    tennis: 'Tennis',
};

const AMENITIES = {
    parking: { label: 'Bãi gửi xe', icon: 'parking' },
    water: { label: 'Nước uống', icon: 'water' },
    locker_room: { label: 'Phòng thay đồ', icon: 'shirt' },
    lighting: { label: 'Đèn đá tối', icon: 'light' },
    wifi: { label: 'Wifi miễn phí', icon: 'wifi' },
    equipment_rental: { label: 'Cho thuê dụng cụ', icon: 'racket' },
    referee: { label: 'Trọng tài', icon: 'whistle' },
    canteen: { label: 'Căng tin', icon: 'cup' },
};

const STATUS = {
    pending: { label: 'Chờ đặt cọc', tone: 'warn' },
    confirmed: { label: 'Đã xác nhận', tone: 'ok' },
    completed: { label: 'Hoàn thành', tone: 'info' },
    cancelled: { label: 'Đã hủy', tone: 'muted' },
    expired: { label: 'Hết hạn', tone: 'muted' },
    no_show: { label: 'Không đến', tone: 'muted' },
};

/* Các mốc 30 phút từ 06:00 đến 22:30 cho ô chọn giờ */
const TIMES = Array.from({ length: 34 }, (_, i) => `${String(6 + Math.floor(i / 2)).padStart(2, '0')}:${i % 2 ? '30' : '00'}`);
const addMinutes = (hhmm, min) => {
    const [h, m] = hhmm.split(':').map(Number);
    const t = h * 60 + m + min;
    return `${String(Math.floor(t / 60)).padStart(2, '0')}:${String(t % 60).padStart(2, '0')}`;
};

const DOW = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];
const DOW_LONG = ['Chủ nhật', 'Thứ hai', 'Thứ ba', 'Thứ tư', 'Thứ năm', 'Thứ sáu', 'Thứ bảy'];

const ymd = (d) =>
    `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

const parseYmd = (s) => {
    const [y, m, d] = s.split('-').map(Number);
    return new Date(y, m - 1, d);
};

const addDays = (date, n) => new Date(date.getFullYear(), date.getMonth(), date.getDate() + n);

/* ---------- Hình minh họa mặt sân (SVG nhìn từ trên xuống) ---------- */

const COURT_THEMES = {
    football: ['#15803d', '#166534'],
    badminton: ['#0f766e', '#115e59'],
    pickleball: ['#1d4ed8', '#1e40af'],
    tennis: ['#c2410c', '#9a3412'],
};

let artCounter = 0;

function courtArt(sport, seed = 1) {
    const kind = sport?.startsWith('football') ? 'football' : sport || 'football';
    const [a, b] = COURT_THEMES[kind] || COURT_THEMES.football;
    const id = `court-grad-${kind}-${seed}-${++artCounter}`;
    const L = 'fill="none" stroke="#fff" stroke-opacity=".85" stroke-width="2.5"';
    let lines = '';
    let bg = '';

    if (kind === 'football') {
        bg = Array.from({ length: 8 }, (_, i) =>
            `<rect x="${i * 50}" y="0" width="25" height="200" fill="#fff" fill-opacity=".05"/>`).join('');
        lines = `<rect x="30" y="20" width="340" height="160" rx="2" ${L}/>
            <path d="M200 20v160" ${L}/><circle cx="200" cy="100" r="28" ${L}/>
            <circle cx="200" cy="100" r="3" fill="#fff"/>
            <rect x="30" y="55" width="50" height="90" ${L}/><rect x="320" y="55" width="50" height="90" ${L}/>
            <rect x="30" y="78" width="18" height="44" ${L}/><rect x="352" y="78" width="18" height="44" ${L}/>
            <path d="M80 82a22 22 0 0 1 0 36M320 82a22 22 0 0 0 0 36" ${L}/>`;
    } else if (kind === 'badminton') {
        lines = `<rect x="60" y="30" width="280" height="140" ${L}/>
            <path d="M60 46h280M60 154h280M80 30v140M320 30v140" ${L}/>
            <path d="M160 30v140M240 30v140M60 100h100M240 100h100" ${L}/>
            <path d="M200 22v156" stroke="#fff" stroke-width="5" stroke-dasharray="3 3"/>`;
    } else if (kind === 'pickleball') {
        bg = `<rect x="40" y="18" width="320" height="164" rx="4" fill="#16a34a" fill-opacity=".55"/>`;
        lines = `<rect x="70" y="40" width="260" height="120" fill="${a}" ${L}/>
            <path d="M168 40v120M232 40v120M70 100h98M232 100h98" ${L}/>
            <path d="M200 32v136" stroke="#fff" stroke-width="5" stroke-dasharray="3 3"/>`;
    } else {
        lines = `<rect x="40" y="25" width="320" height="150" ${L}/>
            <path d="M40 44h320M40 156h320M120 44v112M280 44v112M120 100h160" ${L}/>
            <path d="M200 17v166" stroke="#fff" stroke-width="5" stroke-dasharray="3 3"/>`;
    }

    return `<svg viewBox="0 0 400 200" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="${SPORTS[sport] || 'Sân'}">
        <defs><linearGradient id="${id}" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="${a}"/><stop offset="1" stop-color="${b}"/></linearGradient></defs>
        <rect width="400" height="200" fill="url(#${id})"/>${bg}${lines}
        <rect width="400" height="200" fill="url(#${id})" fill-opacity=".12"/>
    </svg>`;
}

function app() {
    return {
        SPORTS,
        STATUS,
        AMENITIES,
        SPORTBOOK: window.SPORTBOOK || {},
        policy: (window.SPORTBOOK || {}).policy || { holdMinutes: 10, depositRatio: 0.3, freeCancelHours: 24, maxDaysAhead: 30 },
        courtArt,

        route: 'home',
        query: {},
        user: null,
        token: null,
        busy: false,
        menuOpen: false,
        userMenu: false,
        toasts: [],
        dialog: null,
        loading: { venues: false, slots: false, bookings: false },

        // Tìm sân
        filters: { q: '', sport_type: '', district: '', date: '', start_time: '', duration: 90 },
        TIMES,
        durations: [{ v: 60, l: '1 giờ' }, { v: 90, l: '1 giờ 30' }, { v: 120, l: '2 giờ' }, { v: 180, l: '3 giờ' }],
        preselect: null,
        homeSport: '',
        allVenues: [],
        venues: [],

        // Chi tiết sân
        venue: null,
        courtId: null,
        date: ymd(new Date()),
        days: [],
        slots: [],
        selStart: null,
        selEnd: null,
        note: '',
        flashed: [],

        // Đơn
        booking: null,
        payMethod: 'vnpay',
        myBookings: [],
        bookingTab: 'upcoming',
        bookingTabs: [
            { key: 'upcoming', label: 'Sắp tới' },
            { key: 'past', label: 'Đã qua' },
            { key: 'cancelled', label: 'Đã hủy' },
        ],
        paymentResult: null,
        now: Date.now(),

        // Tài khoản
        profileForm: { name: '', phone: '' },
        passwordForm: { current_password: '', password: '', password_confirmation: '' },

        // Chủ sân
        ownerTab: 'overview',
        stats: null,
        statsPreset: '30d',
        statsRange: { from: '', to: '' },
        rangePresets: [
            { key: '7d', label: '7 ngày' },
            { key: '30d', label: '30 ngày' },
            { key: 'month', label: 'Tháng này' },
            { key: 'next14', label: '14 ngày tới' },
        ],
        ownerDate: ymd(new Date()),
        ownerVenueFilter: '',
        ownerBookings: [],
        ownerVenues: [],
        courtDrafts: {},
        venueModal: false,
        ownerBooking: null,
        cancelReason: '',
        walkInModal: false,
        walkIn: {},
        courtModal: false,
        courtForm: {},
        venueForm: { amenities: [] },
        ruleModal: false,
        ruleForm: { day_type: 'weekday' },

        // Đăng nhập
        authForm: { name: '', phone: '', email: '', password: '', password_confirmation: '', role: 'customer' },
        authError: '',

        // Realtime
        socket: null,
        realtimeOn: false,
        subscribed: null,

        /* ====================== Khởi động & điều hướng ====================== */

        async init() {
            this.buildDays();
            this.applyPreset('30d', false);

            try { this.token = localStorage.getItem('sb_token'); } catch (e) { this.token = null; }
            if (this.token) {
                try { this.user = (await this.api('GET', '/auth/me')).user; } catch (e) { this.clearSession(); }
            }

            setInterval(() => { this.now = Date.now(); }, 1000);
            window.addEventListener('hashchange', () => this.navigate());
            this.connectRealtime();
            this.loadAllVenues();

            if (location.pathname === '/payment/vnpay-return') {
                await this.handlePaymentReturn();
                return;
            }
            if (location.pathname !== '/') {
                this.route = 'notfound';
                return;
            }
            this.navigate();
        },

        navigate() {
            const raw = location.hash.replace(/^#\/?/, '');
            const [path, qs] = raw.split('?');
            const parts = path.split('/').filter(Boolean);
            const page = parts[0] || 'home';
            this.query = Object.fromEntries(new URLSearchParams(qs || ''));
            this.menuOpen = false;
            this.userMenu = false;

            const known = ['home', 'venues', 'venue', 'booking', 'bookings', 'account', 'owner', 'login', 'register', 'payment-result'];
            if (!known.includes(page)) {
                this.route = 'notfound';
                return;
            }
            if (['booking', 'bookings', 'account', 'owner'].includes(page) && !this.user) {
                this.afterLogin = location.hash;
                location.hash = '#/login';
                return;
            }
            if (page === 'owner' && !this.isOwner) {
                location.hash = '#/';
                return;
            }
            if (['login', 'register'].includes(page) && this.user) {
                location.hash = '#/';
                return;
            }

            if (this.route !== page || page !== 'venue') window.scrollTo(0, 0);
            this.route = page;
            if (page !== 'venue') this.unsubscribe();
            this.setTitle();

            if (page === 'venues') {
                this.filters.sport_type = this.query.sport || this.filters.sport_type || '';
                this.loadVenues();
            }
            if (page === 'venue') this.openVenue(Number(parts[1]));
            if (page === 'booking') this.openBooking(Number(parts[1]));
            if (page === 'bookings') this.loadMyBookings();
            if (page === 'account') this.profileForm = { name: this.user.name, phone: this.user.phone || '' };
            if (page === 'owner') this.loadOwner();
            if (page === 'register') {
                this.authError = '';
                this.authForm.role = this.query.role === 'owner' ? 'owner' : 'customer';
            }
            if (page === 'login') this.authError = '';
        },

        setTitle(extra) {
            const titles = {
                home: 'Đặt sân thể thao online',
                venues: 'Tìm sân',
                bookings: 'Đơn của tôi',
                account: 'Tài khoản',
                owner: 'Quản lý sân',
                login: 'Đăng nhập',
                register: 'Đăng ký',
                'payment-result': 'Kết quả thanh toán',
                notfound: 'Không tìm thấy trang',
            };
            document.title = `${extra || titles[this.route] || 'SportBook'} – SportBook`;
        },

        get isOwner() {
            return !!this.user && ['owner', 'admin'].includes(this.user.role);
        },

        /* ====================== Hạ tầng ====================== */

        async api(method, path, body) {
            const headers = { Accept: 'application/json' };
            if (body) headers['Content-Type'] = 'application/json';
            if (this.token) headers.Authorization = `Bearer ${this.token}`;

            let res;
            try {
                res = await fetch(`/api${path}`, { method, headers, body: body ? JSON.stringify(body) : undefined });
            } catch (e) {
                throw new Error('Không kết nối được máy chủ. Kiểm tra mạng và thử lại.');
            }
            if (res.status === 204) return null;
            const data = await res.json().catch(() => ({}));

            if (res.status === 401 && this.token && path !== '/auth/password') {
                this.clearSession();
                this.notify('Phiên đăng nhập đã hết hạn, vui lòng đăng nhập lại.', 'error');
                location.hash = '#/login';
            }
            if (res.status === 429) throw new Error('Bạn thao tác quá nhanh, vui lòng thử lại sau ít phút.');
            if (!res.ok) {
                const first = data.errors && Object.values(data.errors)[0];
                throw new Error((first && first[0]) || data.message || 'Có lỗi xảy ra, vui lòng thử lại.');
            }
            return data;
        },

        notify(text, type = 'ok') {
            const id = Date.now() + Math.random();
            this.toasts.push({ id, text, type });
            setTimeout(() => { this.toasts = this.toasts.filter((t) => t.id !== id); }, 4000);
        },

        async run(fn) {
            this.busy = true;
            try { return await fn(); } catch (e) { this.notify(e.message, 'error'); } finally { this.busy = false; }
        },

        confirm(opts) {
            return new Promise((resolve) => { this.dialog = { ...opts, resolve }; });
        },

        closeDialog(result) {
            if (!this.dialog) return;
            this.dialog.resolve(result);
            this.dialog = null;
        },

        async copy(text) {
            try {
                await navigator.clipboard.writeText(text);
                this.notify('Đã sao chép mã đặt sân.');
            } catch (e) { /* trình duyệt chặn clipboard */ }
        },

        /* ====================== Đăng nhập ====================== */

        async submitAuth() {
            this.authError = '';
            this.busy = true;
            try {
                const isLogin = this.route === 'login';
                const body = isLogin
                    ? { email: this.authForm.email, password: this.authForm.password }
                    : this.authForm;
                const data = await this.api('POST', isLogin ? '/auth/login' : '/auth/register', body);
                this.setSession(data, !isLogin);
            } catch (e) {
                this.authError = e.message;
            } finally {
                this.busy = false;
            }
        },

        demoLogin(email) {
            this.authForm.email = email;
            this.authForm.password = 'password';
            this.submitAuth();
        },

        setSession({ user, token }, isNew = false) {
            this.user = user;
            this.token = token;
            try { localStorage.setItem('sb_token', token); } catch (e) { /* bỏ qua */ }
            this.authForm.password = '';
            this.authForm.password_confirmation = '';
            this.notify(isNew ? `Chào mừng ${user.name} đến với SportBook!` : `Xin chào, ${user.name}!`);
            location.hash = this.afterLogin || (this.isOwner ? '#/owner' : '#/venues');
            this.afterLogin = null;
        },

        clearSession() {
            this.user = null;
            this.token = null;
            try { localStorage.removeItem('sb_token'); } catch (e) { /* bỏ qua */ }
        },

        async logout() {
            this.userMenu = false;
            try { await this.api('POST', '/auth/logout'); } catch (e) { /* token có thể đã hết hạn */ }
            this.clearSession();
            this.notify('Đã đăng xuất.');
            location.hash = '#/';
        },

        /* ====================== Tài khoản ====================== */

        async saveProfile() {
            await this.run(async () => {
                this.user = (await this.api('PATCH', '/auth/me', this.profileForm)).user;
                this.notify('Đã lưu thông tin cá nhân.');
            });
        },

        async savePassword() {
            await this.run(async () => {
                await this.api('PUT', '/auth/password', this.passwordForm);
                this.passwordForm = { current_password: '', password: '', password_confirmation: '' };
                this.notify('Đã đổi mật khẩu.');
            });
        },

        /* ====================== Tìm sân ====================== */

        async loadAllVenues() {
            this.loading.venues = true;
            try {
                this.allVenues = (await this.api('GET', '/venues?per_page=50')).data;
            } catch (e) {
                this.notify(e.message, 'error');
            } finally {
                this.loading.venues = false;
            }
        },

        get districts() {
            return [...new Set(this.allVenues.map((v) => v.district))].sort((a, b) => a.localeCompare(b, 'vi'));
        },

        get totalCourts() {
            return this.allVenues.reduce((n, v) => n + (v.courts?.length || 0), 0);
        },

        get sportsAvailable() {
            return [...new Set(this.allVenues.flatMap((v) => (v.courts || []).map((c) => c.sport_type)))];
        },

        get sportCards() {
            return Object.entries(SPORTS).map(([key, label]) => ({
                key,
                label,
                count: this.allVenues.filter((v) => (v.courts || []).some((c) => c.sport_type === key)).length,
            }));
        },

        get homeVenues() {
            const list = this.homeSport
                ? this.allVenues.filter((v) => (v.courts || []).some((c) => c.sport_type === this.homeSport))
                : this.allVenues;
            return list.slice(0, 4);
        },

        goSearch() {
            location.hash = '#/venues';
        },

        async loadVenues() {
            this.loading.venues = true;
            const params = new URLSearchParams({ per_page: 50 });
            const { date, start_time: start, duration, ...rest } = this.filters;
            Object.entries(rest).forEach(([k, v]) => v && params.set(k, v));
            if (this.timeSearch) {
                params.set('date', date);
                params.set('start_time', start);
                params.set('duration', duration);
            }
            try {
                this.venues = (await this.api('GET', `/venues?${params}`)).data;
            } catch (e) {
                this.notify(e.message, 'error');
            } finally {
                this.loading.venues = false;
            }
        },

        applyFilters() {
            const target = this.filters.sport_type ? `#/venues?sport=${this.filters.sport_type}` : '#/venues';
            if (location.hash !== target) location.hash = target;
            else this.loadVenues();
        },

        resetFilters() {
            this.filters = { q: '', sport_type: '', district: '', date: '', start_time: '', duration: 90 };
            this.applyFilters();
        },

        addMin(t, m) {
            return t ? addMinutes(t, Number(m)) : '';
        },

        /** Tìm theo giờ chỉ khi đã chọn cả ngày và giờ bắt đầu. */
        get timeSearch() {
            return !!(this.filters.date && this.filters.start_time);
        },

        get searchTimes() {
            const isToday = this.filters.date === this.today();
            const now = new Date();
            const cur = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
            return TIMES.filter((t) => t <= '22:00' && (!isToday || t > cur));
        },

        /** Link tới trang sân; khi đang tìm theo giờ thì chọn sẵn sân, ngày và khung giờ. */
        venueLink(v) {
            if (!this.timeSearch || !v.available_courts?.length) return `#/venue/${v.id}`;
            const { date, start_time: start, duration } = this.filters;
            const qs = new URLSearchParams({ date, court: v.available_courts[0].id, start, end: addMinutes(start, Number(duration)) });
            return `#/venue/${v.id}?${qs}`;
        },

        uniqueSports(courts) {
            return [...new Set((courts || []).map((c) => c.sport_type))];
        },

        sportIcon(type) {
            return type?.startsWith('football') ? 'football' : type || 'football';
        },

        /* ====================== Lịch sân ====================== */

        buildDays() {
            const today = new Date();
            this.days = Array.from({ length: 14 }, (_, i) => {
                const d = addDays(today, i);
                return {
                    value: ymd(d),
                    dow: i === 0 ? 'Hôm nay' : i === 1 ? 'Ngày mai' : DOW[d.getDay()],
                    day: d.getDate(),
                    month: `Th ${d.getMonth() + 1}`,
                    weekend: d.getDay() === 0 || d.getDay() === 6,
                };
            });
        },

        scrollDays(dir) {
            this.$refs.days?.scrollBy({ left: dir * 240, behavior: 'smooth' });
        },

        async openVenue(id) {
            if (this.venue?.id !== id) {
                this.venue = null;
                this.slots = [];
                try {
                    this.venue = (await this.api('GET', `/venues/${id}`)).data;
                } catch (e) {
                    this.route = 'notfound';
                    return;
                }
                this.courtId = this.venue.courts[0]?.id ?? null;
            }
            this.setTitle(this.venue.name);
            this.clearSelection();

            // Đến từ kết quả tìm theo giờ: chọn sẵn sân, ngày và khung giờ
            const q = this.query;
            if (q.court && this.venue.courts.some((c) => c.id === Number(q.court))) this.courtId = Number(q.court);
            if (q.date && this.days.some((d) => d.value === q.date)) this.date = q.date;
            await this.loadSlots();
            if (q.start && q.end) {
                const i = this.slots.findIndex((x) => x.start === q.start);
                const j = this.slots.findIndex((x) => x.end === q.end);
                if (i >= 0 && j >= i && this.slots.slice(i, j + 1).every((x) => x.available)) {
                    this.selStart = i;
                    this.selEnd = j;
                }
            }
        },

        get currentCourt() {
            return this.venue?.courts.find((c) => c.id === this.courtId);
        },

        get basePrice() {
            return this.currentCourt?.base_price_per_hour ?? 0;
        },

        ruleText(court, dayType) {
            const rules = (court.price_rules || []).filter((r) => r.day_type === dayType);
            if (!rules.length) return `<span class="muted">${this.money(court.base_price_per_hour)}/h</span>`;
            return rules.map((r) => `<span class="nowrap">${r.start_time.slice(0, 5)}–${r.end_time.slice(0, 5)}: <b>${this.money(r.price_per_hour)}/h</b></span>`).join('<br>');
        },

        selectCourt(id) {
            this.courtId = id;
            this.clearSelection();
            this.loadSlots();
        },

        selectDate(d) {
            this.date = d;
            this.clearSelection();
            this.loadSlots();
        },

        async loadSlots(highlightChanges = false) {
            if (!this.courtId) { this.slots = []; return; }
            const before = new Map(this.slots.map((s) => [s.start, s.available]));
            this.loading.slots = !highlightChanges;
            try {
                const data = await this.api('GET', `/courts/${this.courtId}/availability?date=${this.date}`);
                if (data.court_id !== this.courtId || data.date !== this.date) return;
                this.slots = data.slots;
            } catch (e) {
                this.notify(e.message, 'error');
                return;
            } finally {
                this.loading.slots = false;
            }
            this.subscribe();

            if (highlightChanges) {
                this.flashed = this.slots.filter((s) => before.has(s.start) && before.get(s.start) !== s.available).map((s) => s.start);
                setTimeout(() => { this.flashed = []; }, 1800);
                const end = this.selEnd ?? this.selStart;
                if (this.selStart !== null && this.slots.slice(this.selStart, end + 1).some((s) => !s.available)) {
                    this.clearSelection();
                    this.notify('Khung giờ bạn đang chọn vừa có người đặt, vui lòng chọn giờ khác.', 'error');
                }
            }
        },

        clearSelection() {
            this.selStart = null;
            this.selEnd = null;
        },

        pick(i) {
            if (!this.slots[i]?.available) return;

            if (this.selStart === null || this.selEnd !== null || i < this.selStart) {
                this.selStart = i;
                this.selEnd = null;
                return;
            }
            if (i === this.selStart) {
                this.clearSelection();
                return;
            }
            if (this.slots.slice(this.selStart, i + 1).some((s) => !s.available)) {
                this.notify('Trong khoảng này có giờ đã được đặt.', 'error');
                this.selStart = i;
                return;
            }
            if ((i - this.selStart + 1) * 30 > 240) {
                this.notify('Mỗi lần đặt tối đa 4 giờ.', 'error');
                return;
            }
            this.selEnd = i;
        },

        inSelection(i) {
            if (this.selStart === null) return false;
            return i >= this.selStart && i <= (this.selEnd ?? this.selStart);
        },

        get selection() {
            if (this.selStart === null || !this.slots.length) return null;
            const items = this.slots.slice(this.selStart, (this.selEnd ?? this.selStart) + 1);
            return {
                start: items[0].start,
                end: items[items.length - 1].end,
                minutes: items.length * 30,
                price: items.reduce((sum, s) => sum + s.price_per_hour / 2, 0),
            };
        },

        depositOf(total) {
            return Math.ceil((total * this.policy.depositRatio) / 1000) * 1000;
        },

        async book() {
            if (!this.user) {
                this.afterLogin = location.hash;
                location.hash = '#/login';
                return;
            }
            const sel = this.selection;
            await this.run(async () => {
                const { data } = await this.api('POST', '/bookings', {
                    court_id: this.courtId,
                    date: this.date,
                    start_time: sel.start,
                    end_time: sel.end,
                    note: this.note || null,
                });
                this.note = '';
                this.clearSelection();
                this.booking = data;
                location.hash = `#/booking/${data.id}`;
            });
            if (this.route === 'venue') this.loadSlots(true);
        },

        /* ====================== Realtime (Socket.IO tới service Node.js) ====================== */

        connectRealtime() {
            const url = this.SPORTBOOK.realtimeUrl;
            if (!url) return;
            const script = document.createElement('script');
            script.src = `${url.replace(/\/$/, '')}/socket.io/socket.io.js`;
            script.onload = () => {
                this.socket = window.io(url, { transports: ['websocket', 'polling'] });
                this.socket.on('connect', () => {
                    this.realtimeOn = true;
                    if (this.subscribed) this.socket.emit('subscribe', this.subscribed);
                });
                this.socket.on('disconnect', () => { this.realtimeOn = false; });
                this.socket.on('slot:updated', (e) => {
                    if (this.route === 'venue' && e.court_id === this.courtId && e.date === this.date) this.loadSlots(true);
                });
            };
            document.head.appendChild(script);
        },

        subscribe() {
            const target = { court_id: this.courtId, date: this.date };
            if (this.subscribed?.court_id === target.court_id && this.subscribed?.date === target.date) return;
            this.unsubscribe();
            this.subscribed = target;
            this.socket?.emit('subscribe', target);
        },

        unsubscribe() {
            if (this.subscribed) this.socket?.emit('unsubscribe', this.subscribed);
            this.subscribed = null;
        },

        /* ====================== Đơn đặt sân ====================== */

        async openBooking(id) {
            if (this.booking?.id !== id) this.booking = null;
            this.payMethod = this.SPORTBOOK.demoPayments ? 'demo' : 'vnpay';
            try {
                this.booking = (await this.api('GET', `/bookings/${id}`)).data;
                this.setTitle(`Đơn ${this.booking.code}`);
            } catch (e) {
                this.route = 'notfound';
            }
        },

        async loadMyBookings() {
            this.loading.bookings = true;
            try {
                this.myBookings = (await this.api('GET', '/bookings?per_page=100')).data;
            } catch (e) {
                this.notify(e.message, 'error');
            } finally {
                this.loading.bookings = false;
            }
        },

        bookingsByTab(tab) {
            const now = this.now;
            const list = this.myBookings.filter((b) => {
                const upcoming = ['pending', 'confirmed'].includes(b.status) && new Date(b.ends_at).getTime() > now;
                if (tab === 'upcoming') return upcoming;
                if (tab === 'cancelled') return ['cancelled', 'expired'].includes(b.status);
                return !upcoming && !['cancelled', 'expired'].includes(b.status);
            });
            return tab === 'upcoming'
                ? list.sort((a, b) => new Date(a.starts_at) - new Date(b.starts_at))
                : list;
        },

        remaining(iso) {
            return iso ? Math.max(0, Math.floor((new Date(iso).getTime() - this.now) / 1000)) : 0;
        },

        countdown(iso) {
            const s = this.remaining(iso);
            if (s === 0 && !this._expiredReload) {
                this._expiredReload = setTimeout(() => {
                    this._expiredReload = null;
                    if (this.route === 'booking' && this.booking) this.openBooking(this.booking.id);
                    if (this.route === 'bookings') this.loadMyBookings();
                }, 1500);
            }
            return `${String(Math.floor(s / 60)).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}`;
        },

        canCancel(b) {
            return ['pending', 'confirmed'].includes(b.status) && new Date(b.starts_at).getTime() > this.now;
        },

        statusIcon(status) {
            return { pending: 'clock', confirmed: 'check-circle', completed: 'check-circle', cancelled: 'x-circle', expired: 'alert', no_show: 'alert' }[status];
        },

        statusTitle(b) {
            if (b.status === 'pending') return this.remaining(b.expires_at) > 0 ? 'Đang giữ chỗ cho bạn' : 'Hết thời gian giữ chỗ';
            return {
                confirmed: 'Đặt sân thành công',
                completed: 'Đã hoàn thành',
                cancelled: b.cancelled_by === 'owner' ? 'Chủ sân đã hủy đơn này' : 'Đơn đã được hủy',
                expired: 'Đơn đã hết hạn',
                no_show: 'Bạn đã không đến sân',
            }[b.status];
        },

        statusText(b) {
            return {
                pending: 'Thanh toán tiền cọc trước khi hết giờ để giữ sân. Quá hạn, giờ này sẽ được nhả cho người khác.',
                confirmed: `Hẹn gặp bạn lúc ${this.fmtTime(b.starts_at)}, ${this.fmtDateLong(ymd(new Date(b.starts_at)))}. Vui lòng đến trước 10 phút.`,
                completed: 'Cảm ơn bạn đã chơi tại sân. Hẹn gặp lại!',
                cancelled: [
                    b.cancelled_by === 'owner' && b.cancel_reason ? `Lý do: ${b.cancel_reason}.` : '',
                    b.refund_amount > 0 ? `Tiền cọc ${this.money(b.refund_amount)} sẽ được hoàn về tài khoản của bạn.` : (b.paid_at ? 'Đơn hủy sát giờ nên không được hoàn cọc.' : 'Đơn chưa đặt cọc nên không có tiền hoàn.'),
                ].filter(Boolean).join(' '),
                no_show: 'Chủ sân đã ghi nhận bạn không đến theo lịch. Tiền cọc không được hoàn.',
                expired: 'Bạn chưa đặt cọc trong thời gian giữ chỗ. Hãy đặt lại nếu giờ này vẫn còn trống.',
            }[b.status];
        },

        timeline(b) {
            const t = (iso) => (iso ? this.fmtDateTime(iso) : '');
            const steps = [{ label: 'Giữ chỗ', time: t(b.created_at), state: 'done' }];
            if (b.status === 'expired') {
                steps.push({ label: 'Hết hạn giữ chỗ', time: '', state: 'fail' });
                return steps;
            }
            steps.push({ label: 'Đặt cọc', time: t(b.paid_at), state: b.paid_at ? 'done' : (b.status === 'pending' ? 'current' : 'todo') });
            if (b.status === 'cancelled') {
                steps.push({ label: b.cancelled_by === 'owner' ? 'Chủ sân hủy' : 'Đã hủy', time: t(b.cancelled_at), state: 'fail' });
                return steps;
            }
            if (b.status === 'no_show') {
                steps.push({ label: 'Không đến sân', time: `${this.fmtTime(b.starts_at)} · ${this.fmtDay(b.starts_at)}`, state: 'fail' });
                return steps;
            }
            steps.push({ label: 'Ra sân', time: `${this.fmtTime(b.starts_at)} · ${this.fmtDay(b.starts_at)}`, state: b.status === 'completed' ? 'done' : (b.status === 'confirmed' ? 'current' : 'todo') });
            return steps;
        },

        async cancel(b) {
            const hours = (new Date(b.starts_at).getTime() - Date.now()) / 36e5;
            const message = b.status === 'confirmed'
                ? (hours >= this.policy.freeCancelHours
                    ? `Bạn hủy trước giờ đá hơn ${this.policy.freeCancelHours} tiếng nên được hoàn ${this.money(b.deposit_amount)} tiền cọc.`
                    : `Còn chưa đến ${this.policy.freeCancelHours} tiếng là đến giờ đá. Hủy lúc này bạn sẽ KHÔNG được hoàn ${this.money(b.deposit_amount)} tiền cọc.`)
                : 'Đơn chưa đặt cọc. Hủy để nhả giờ này cho người khác.';
            const ok = await this.confirm({
                title: `Hủy đơn ${b.code}?`,
                message,
                confirmText: 'Hủy đơn',
                cancelText: 'Giữ lại',
                danger: true,
            });
            if (!ok) return;

            await this.run(async () => {
                this.booking = (await this.api('POST', `/bookings/${b.id}/cancel`)).data;
                this.notify('Đã hủy đơn.');
                this.loadMyBookings();
            });
        },

        async pay() {
            const b = this.booking;
            await this.run(async () => {
                if (this.payMethod === 'demo') {
                    this.booking = (await this.api('POST', `/bookings/${b.id}/demo-pay`)).data;
                    this.notify('Đặt cọc thành công! Sân đã là của bạn.');
                    return;
                }
                const { payment_url } = await this.api('POST', `/bookings/${b.id}/pay`);
                window.location.href = payment_url;
            });
        },

        async handlePaymentReturn() {
            this.route = 'payment-result';
            this.setTitle();
            try {
                this.paymentResult = await this.api('GET', `/payments/vnpay/return${location.search}`);
            } catch (e) {
                this.paymentResult = { success: false };
            }
            history.replaceState(null, '', '/#/payment-result');
        },

        paymentMessage() {
            const r = this.paymentResult;
            if (!r) return '';
            if (!r.success) return 'Giao dịch bị hủy hoặc không hợp lệ. Bạn vẫn có thể thanh toán lại khi đơn còn trong thời gian giữ chỗ.';
            return r.booking_status === 'confirmed'
                ? `Đơn ${r.booking_code} đã được xác nhận. Hẹn gặp bạn ở sân!`
                : 'Chúng tôi đang chờ VNPay xác nhận giao dịch, đơn sẽ tự cập nhật trong giây lát.';
        },

        /* ====================== Chủ sân ====================== */

        setOwnerTab(tab) {
            this.ownerTab = tab;
        },

        loadOwner() {
            this.loadOwnerVenues();
            this.loadStats();
            this.loadOwnerBookings();
        },

        get ownerCourtCount() {
            return this.ownerVenues.reduce((n, v) => n + v.courts.length, 0);
        },

        today() {
            return ymd(new Date());
        },

        applyPreset(key, reload = true) {
            const t = new Date();
            const ranges = {
                '7d': [addDays(t, -6), t],
                '30d': [addDays(t, -29), t],
                month: [new Date(t.getFullYear(), t.getMonth(), 1), new Date(t.getFullYear(), t.getMonth() + 1, 0)],
                next14: [t, addDays(t, 13)],
            };
            const [from, to] = ranges[key];
            this.statsPreset = key;
            this.statsRange = { from: ymd(from), to: ymd(to) };
            if (reload) this.loadStats();
        },

        async loadStats() {
            try {
                this.stats = await this.api('GET', `/owner/stats?from=${this.statsRange.from}&to=${this.statsRange.to}`);
            } catch (e) {
                this.notify(e.message, 'error');
            }
        },

        get statusTotal() {
            return this.stats ? Object.values(this.stats.bookings_by_status).reduce((a, b) => a + b, 0) : 0;
        },

        pct(n, total) {
            return total && n ? Math.max(2, Math.round((n / total) * 100)) : 0;
        },

        revenueChart() {
            const rows = this.stats?.revenue_by_day || [];
            if (!rows.length) return '';
            const max = Math.max(...rows.map((r) => r.revenue), 1);
            const w = 100 / rows.length;
            const todayStr = this.today();
            const bars = rows.map((r, i) => {
                const h = (r.revenue / max) * 100;
                const d = parseYmd(r.date);
                const label = `${DOW[d.getDay()]} ${d.getDate()}/${d.getMonth() + 1}: ${this.money(r.revenue)} · ${r.bookings} lượt`;
                const future = r.date > todayStr;
                return `<div class="bar${future ? ' future' : ''}" style="left:${i * w}%;width:${w}%" title="${label}"><i style="height:${h}%"></i></div>`;
            }).join('');
            const step = Math.ceil(rows.length / 7);
            const ticks = rows.map((r, i) => {
                if (i % step !== 0) return '';
                const d = parseYmd(r.date);
                return `<span style="left:${(i + 0.5) * w}%">${d.getDate()}/${d.getMonth() + 1}</span>`;
            }).join('');
            return `<div class="chart-plot"><div class="chart-max">${this.k(max)}</div>${bars}</div><div class="chart-axis">${ticks}</div>`;
        },

        async loadOwnerBookings() {
            // Một ngày có thể vượt 30 đơn: lấy đủ cả ngày trong một lần
            const params = new URLSearchParams({ date: this.ownerDate, per_page: 200 });
            if (this.ownerVenueFilter) params.set('venue_id', this.ownerVenueFilter);
            try {
                this.ownerBookings = (await this.api('GET', `/owner/bookings?${params}`)).data;
            } catch (e) {
                this.notify(e.message, 'error');
            }
        },

        shiftOwnerDate(n) {
            this.ownerDate = ymd(addDays(parseYmd(this.ownerDate), n));
            this.loadOwnerBookings();
        },

        async loadOwnerVenues() {
            try {
                const venues = (await this.api('GET', '/owner/venues')).data;
                venues.forEach((v) => {
                    if (!this.courtDrafts[v.id]) {
                        this.courtDrafts[v.id] = { name: '', sport_type: v.courts[0]?.sport_type || 'football_5', base_price_per_hour: v.courts[0]?.base_price_per_hour || 300000 };
                    }
                });
                this.ownerVenues = venues;
            } catch (e) {
                this.notify(e.message, 'error');
            }
        },

        courtLabel(id) {
            for (const v of this.ownerVenues) {
                const c = v.courts.find((x) => x.id === id);
                if (c) return `${v.name} · ${c.name}`;
            }
            return `Sân #${id}`;
        },

        openVenueForm(v = null) {
            this.venueForm = v
                ? { id: v.id, name: v.name, address: v.address, district: v.district, city: v.city, phone: v.phone || '', description: v.description || '', open_time: v.open_time, close_time: v.close_time, amenities: [...(v.amenities || [])], is_active: v.is_active }
                : { id: null, name: '', address: '', district: '', city: 'Hà Nội', phone: '', description: '', open_time: '06:00', close_time: '23:00', amenities: ['parking', 'water'], is_active: true };
            this.venueModal = true;
        },

        async saveVenue() {
            await this.run(async () => {
                const { id, ...body } = this.venueForm;
                if (id) await this.api('PATCH', `/owner/venues/${id}`, body);
                else await this.api('POST', '/owner/venues', body);
                this.venueModal = false;
                this.notify(id ? 'Đã lưu cụm sân.' : 'Đã thêm cụm sân. Hãy thêm sân con để bắt đầu nhận đặt lịch.');
                if (!id) this.ownerTab = 'venues';
                await this.loadOwnerVenues();
                this.loadAllVenues();
            });
        },

        async createCourt(v) {
            await this.run(async () => {
                await this.api('POST', `/owner/venues/${v.id}/courts`, this.courtDrafts[v.id]);
                this.courtDrafts[v.id].name = '';
                this.notify('Đã thêm sân.');
                await this.loadOwnerVenues();
            });
        },

        async toggleCourt(c) {
            await this.run(async () => {
                await this.api('PATCH', `/owner/courts/${c.id}`, { is_active: !c.is_active });
                this.notify(c.is_active ? `Đã tạm đóng ${c.name}.` : `Đã mở lại ${c.name}.`);
                await this.loadOwnerVenues();
            });
        },

        async deleteCourt(c) {
            const ok = await this.confirm({
                title: `Xóa ${c.name}?`,
                message: 'Toàn bộ lịch sử đặt sân của sân này cũng sẽ bị xóa. Nếu chỉ muốn ngừng nhận khách, hãy dùng nút tạm đóng.',
                confirmText: 'Xóa sân',
                danger: true,
            });
            if (!ok) return;
            await this.run(async () => {
                await this.api('DELETE', `/owner/courts/${c.id}`);
                this.notify('Đã xóa sân.');
                await this.loadOwnerVenues();
            });
        },

        /* ----- Xử lý đơn của chủ sân ----- */

        openOwnerBooking(b) {
            this.ownerBooking = b;
            this.cancelReason = '';
        },

        canOwnerCancel(b) {
            return ['pending', 'confirmed'].includes(b.status) && new Date(b.starts_at).getTime() > this.now;
        },

        canMarkNoShow(b) {
            return ['confirmed', 'completed'].includes(b.status) && b.channel === 'online' && new Date(b.starts_at).getTime() <= this.now;
        },

        async ownerCancel() {
            const b = this.ownerBooking;
            if (!this.cancelReason.trim()) {
                this.notify('Nhập lý do hủy để báo cho khách.', 'error');
                return;
            }
            await this.run(async () => {
                this.ownerBooking = (await this.api('POST', `/owner/bookings/${b.id}/cancel`, { reason: this.cancelReason.trim() })).data;
                this.notify(b.paid_at ? `Đã hủy đơn ${b.code}. Khách được hoàn ${this.money(b.deposit_amount)}.` : `Đã hủy đơn ${b.code}.`);
                this.loadOwnerBookings();
                this.loadStats();
            });
        },

        async ownerNoShow() {
            const b = this.ownerBooking;
            const ok = await this.confirm({
                title: `Đánh dấu khách không đến?`,
                message: `Đơn ${b.code} sẽ chuyển sang "Không đến". Tiền cọc ${this.money(b.deposit_amount)} không hoàn cho khách.`,
                confirmText: 'Đánh dấu không đến',
                danger: true,
            });
            if (!ok) return;
            await this.run(async () => {
                this.ownerBooking = (await this.api('POST', `/owner/bookings/${b.id}/no-show`)).data;
                this.notify('Đã ghi nhận khách không đến.');
                this.loadOwnerBookings();
                this.loadStats();
            });
        },

        openWalkIn() {
            const v = this.ownerVenues.find((x) => String(x.id) === String(this.ownerVenueFilter)) || this.ownerVenues[0];
            this.walkIn = {
                venue_id: v?.id || '',
                court_id: v?.courts.find((c) => c.is_active)?.id || '',
                date: this.ownerDate < this.today() ? this.today() : this.ownerDate,
                start_time: '18:00',
                end_time: '19:30',
                guest_name: '',
                guest_phone: '',
                note: '',
            };
            this.walkInModal = true;
        },

        get walkInCourts() {
            return this.ownerVenues.find((v) => String(v.id) === String(this.walkIn.venue_id))?.courts.filter((c) => c.is_active) || [];
        },

        async saveWalkIn() {
            const { venue_id, ...body } = this.walkIn;
            body.court_id = Number(body.court_id);
            await this.run(async () => {
                const { data } = await this.api('POST', '/owner/bookings', body);
                this.walkInModal = false;
                this.notify(`Đã đặt ${data.court.name} cho ${data.customer.name}: ${this.fmtTime(data.starts_at)}–${this.fmtTime(data.ends_at)}, ${this.money(data.total_price)} trả tại sân.`);
                this.ownerDate = this.walkIn.date;
                await this.loadOwnerBookings();
                this.loadStats();
            });
        },

        openCourtForm(c) {
            this.courtForm = { id: c.id, name: c.name, sport_type: c.sport_type, base_price_per_hour: c.base_price_per_hour };
            this.courtModal = true;
        },

        async saveCourt() {
            const { id, ...body } = this.courtForm;
            await this.run(async () => {
                await this.api('PATCH', `/owner/courts/${id}`, body);
                this.courtModal = false;
                this.notify(`Đã lưu ${body.name}.`);
                await this.loadOwnerVenues();
            });
        },

        async deleteVenue() {
            const v = this.venueForm;
            const ok = await this.confirm({
                title: `Xóa ${v.name}?`,
                message: 'Toàn bộ sân con, bảng giá và lịch sử đặt sân của cụm này sẽ bị xóa. Nếu chỉ muốn tạm ngưng nhận khách, hãy tắt "Đang hoạt động".',
                confirmText: 'Xóa cụm sân',
                danger: true,
            });
            if (!ok) return;
            await this.run(async () => {
                await this.api('DELETE', `/owner/venues/${v.id}`);
                this.venueModal = false;
                this.notify('Đã xóa cụm sân.');
                await this.loadOwnerVenues();
                this.loadAllVenues();
                this.loadStats();
            });
        },

        openRuleForm(c) {
            const v = this.ownerVenues.find((x) => x.courts.some((y) => y.id === c.id));
            this.ruleForm = { court_id: c.id, courtName: `${v?.name} · ${c.name}`, day_type: 'weekday', start_time: '17:00', end_time: '22:00', price_per_hour: Math.round(c.base_price_per_hour * 1.5 / 10000) * 10000 };
            this.ruleModal = true;
        },

        async saveRule() {
            await this.run(async () => {
                const { court_id, courtName, ...body } = this.ruleForm;
                await this.api('POST', `/owner/courts/${court_id}/price-rules`, body);
                this.ruleModal = false;
                this.notify('Đã thêm khung giá.');
                await this.loadOwnerVenues();
            });
        },

        async deleteRule(rule) {
            const ok = await this.confirm({ title: 'Xóa khung giá này?', message: 'Các đơn đặt mới sẽ tính theo giá thường.', confirmText: 'Xóa', danger: true });
            if (!ok) return;
            await this.run(async () => {
                await this.api('DELETE', `/owner/price-rules/${rule.id}`);
                await this.loadOwnerVenues();
            });
        },

        /* ====================== Định dạng ====================== */

        money(n) {
            return `${Number(n || 0).toLocaleString('vi-VN')}đ`;
        },

        k(n) {
            if (n >= 1e6) return `${(n / 1e6).toLocaleString('vi-VN', { maximumFractionDigits: 1 })}tr`;
            return n >= 1000 ? `${Math.round(n / 1000)}k` : `${n}đ`;
        },

        duration(min) {
            const h = Math.floor(min / 60);
            const m = min % 60;
            return [h ? `${h} giờ` : '', m ? `${m} phút` : ''].filter(Boolean).join(' ');
        },

        minutesBetween(a, b) {
            return Math.round((new Date(b) - new Date(a)) / 60000);
        },

        fmtDateLong(value) {
            const d = parseYmd(value);
            return `${DOW_LONG[d.getDay()]}, ${d.getDate()}/${d.getMonth() + 1}/${d.getFullYear()}`;
        },

        fmtShort(value) {
            const d = parseYmd(value);
            return `${d.getDate()}/${d.getMonth() + 1}`;
        },

        fmtDay(iso) {
            const d = new Date(iso);
            return `${d.getDate()}/${d.getMonth() + 1}/${d.getFullYear()}`;
        },

        fmtWeekday(iso, short = false) {
            const d = new Date(iso);
            return short ? DOW[d.getDay()] : DOW_LONG[d.getDay()];
        },

        fmtTime(iso) {
            const d = new Date(iso);
            return `${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`;
        },

        fmtRangeShort(b) {
            return `${this.fmtTime(b.starts_at)} – ${this.fmtTime(b.ends_at)}, ${this.fmtWeekday(b.starts_at)} ${this.fmtDay(b.starts_at)}`;
        },

        fmtDateTime(iso) {
            const d = new Date(iso);
            return `${this.fmtTime(iso)} · ${d.getDate()}/${d.getMonth() + 1}`;
        },

        initials(name) {
            const parts = (name || '?').trim().split(/\s+/);
            return (parts.length > 1 ? parts[parts.length - 2][0] + parts[parts.length - 1][0] : parts[0].slice(0, 2)).toUpperCase();
        },

        roleLabel(role) {
            return { customer: 'Người chơi', owner: 'Chủ sân', admin: 'Quản trị viên' }[role] || role;
        },
    };
}
