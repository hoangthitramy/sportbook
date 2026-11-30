/* SportBook – giao diện web (Alpine.js), gọi REST API cùng domain tại /api */

const SPORTS = {
    football_5: 'Bóng đá 5',
    football_7: 'Bóng đá 7',
    badminton: 'Cầu lông',
    pickleball: 'Pickleball',
    tennis: 'Tennis',
};

const SPORT_ICONS = { football_5: '⚽', football_7: '⚽', badminton: '🏸', pickleball: '🏓', tennis: '🎾' };

const STATUS = {
    pending: ['Chờ đặt cọc', 'warn'],
    confirmed: ['Đã xác nhận', 'ok'],
    cancelled: ['Đã hủy', 'muted'],
    expired: ['Hết hạn', 'muted'],
    completed: ['Hoàn thành', 'info'],
};

const DOW = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];

const ymd = (d) =>
    `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

function app() {
    return {
        SPORTS,
        STATUS,
        SPORTBOOK: window.SPORTBOOK || {},

        route: 'home',
        user: null,
        token: null,
        busy: false,
        toast: null,
        loading: { venues: false, bookings: false },

        // Tìm sân
        filters: { q: '', sport_type: '', district: '' },
        venues: [],
        districts: [],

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

        // Đơn của tôi
        myBookings: [],
        now: Date.now(),

        // Chủ sân
        stats: null,
        statsRange: { from: '', to: '' },
        ownerDate: ymd(new Date()),
        ownerBookings: [],
        ownerVenues: [],
        forms: {
            venue: { name: '', address: '', district: '', city: 'Hà Nội', open_time: '06:00', close_time: '23:00' },
            court: { venue_id: '', name: '', sport_type: 'football_5', base_price_per_hour: 300000 },
            rule: { court_id: '', day_type: 'weekday', start_time: '17:00', end_time: '22:00', price_per_hour: 450000 },
        },

        // Đăng nhập
        authMode: 'login',
        authForm: { name: '', phone: '', email: '', password: '', password_confirmation: '', role: 'customer' },
        authError: '',

        // Realtime
        socket: null,
        realtimeOn: false,
        subscribed: null,

        async init() {
            this.buildDays();
            const now = new Date();
            this.statsRange.from = ymd(new Date(now.getFullYear(), now.getMonth(), now.getDate() - 30));
            this.statsRange.to = ymd(new Date(now.getFullYear(), now.getMonth(), now.getDate() + 14));

            try { this.token = localStorage.getItem('sb_token'); } catch (e) { this.token = null; }
            if (this.token) {
                try { this.user = (await this.api('GET', '/auth/me')).user; } catch (e) { this.clearSession(); }
            }

            setInterval(() => { this.now = Date.now(); }, 1000);
            window.addEventListener('hashchange', () => this.navigate());
            this.connectRealtime();
            this.loadDistricts();
            this.navigate();
        },

        get isOwner() {
            return this.user && ['owner', 'admin'].includes(this.user.role);
        },

        // ---------- Hạ tầng ----------

        async api(method, path, body) {
            const headers = { Accept: 'application/json' };
            if (body) headers['Content-Type'] = 'application/json';
            if (this.token) headers.Authorization = `Bearer ${this.token}`;

            const res = await fetch(`/api${path}`, { method, headers, body: body ? JSON.stringify(body) : undefined });
            if (res.status === 204) return null;
            const data = await res.json().catch(() => ({}));

            if (res.status === 401 && this.token) {
                this.clearSession();
                location.hash = '#/login';
            }
            if (!res.ok) {
                const first = data.errors && Object.values(data.errors)[0];
                throw new Error((first && first[0]) || data.message || 'Có lỗi xảy ra, vui lòng thử lại.');
            }
            return data;
        },

        notify(text, type = 'ok') {
            this.toast = { text, type };
            clearTimeout(this._toastTimer);
            this._toastTimer = setTimeout(() => { this.toast = null; }, 3500);
        },

        async run(fn) {
            this.busy = true;
            try { return await fn(); } catch (e) { this.notify(e.message, 'error'); } finally { this.busy = false; }
        },

        navigate() {
            const parts = (location.hash.replace(/^#\/?/, '') || '').split('/');
            const page = parts[0] || 'home';

            if (['bookings', 'owner'].includes(page) && !this.user) {
                this.afterLogin = location.hash;
                location.hash = '#/login';
                return;
            }
            if (page === 'owner' && !this.isOwner) {
                location.hash = '#/';
                return;
            }

            this.route = page;
            window.scrollTo(0, 0);
            if (page !== 'venue') this.unsubscribe();

            if (page === 'home') this.loadVenues();
            if (page === 'venue') this.openVenue(Number(parts[1]));
            if (page === 'bookings') this.loadMyBookings();
            if (page === 'owner') this.loadOwner();
        },

        // ---------- Đăng nhập ----------

        async submitAuth() {
            this.authError = '';
            this.busy = true;
            try {
                const path = this.authMode === 'login' ? '/auth/login' : '/auth/register';
                const body = this.authMode === 'login'
                    ? { email: this.authForm.email, password: this.authForm.password }
                    : this.authForm;
                const data = await this.api('POST', path, body);
                this.setSession(data);
            } catch (e) {
                this.authError = e.message;
            } finally {
                this.busy = false;
            }
        },

        demoLogin(email) {
            this.authMode = 'login';
            this.authForm.email = email;
            this.authForm.password = 'password';
            this.submitAuth();
        },

        setSession({ user, token }) {
            this.user = user;
            this.token = token;
            try { localStorage.setItem('sb_token', token); } catch (e) { /* trình duyệt chặn lưu trữ */ }
            this.notify(`Xin chào, ${user.name}!`);
            location.hash = this.afterLogin || (this.isOwner ? '#/owner' : '#/');
            this.afterLogin = null;
        },

        clearSession() {
            this.user = null;
            this.token = null;
            try { localStorage.removeItem('sb_token'); } catch (e) { /* bỏ qua */ }
        },

        async logout() {
            try { await this.api('POST', '/auth/logout'); } catch (e) { /* token có thể đã hết hạn */ }
            this.clearSession();
            location.hash = '#/';
        },

        // ---------- Tìm sân ----------

        async loadVenues() {
            this.loading.venues = true;
            const qs = new URLSearchParams(Object.entries(this.filters).filter(([, v]) => v)).toString();
            try {
                this.venues = (await this.api('GET', `/venues?per_page=50&${qs}`)).data;
            } catch (e) {
                this.notify(e.message, 'error');
            } finally {
                this.loading.venues = false;
            }
        },

        async loadDistricts() {
            try {
                const all = (await this.api('GET', '/venues?per_page=50')).data;
                this.districts = [...new Set(all.map((v) => v.district))].sort();
            } catch (e) { /* không quan trọng */ }
        },

        uniqueSports(courts) {
            return [...new Set((courts || []).map((c) => c.sport_type))];
        },

        sportIcon(type) {
            return SPORT_ICONS[type] || '🏟️';
        },

        bannerStyle(v) {
            const hue = (v.id * 47) % 360;
            return `background: linear-gradient(135deg, hsl(${hue} 55% 42%), hsl(${(hue + 40) % 360} 60% 32%))`;
        },

        // ---------- Lịch sân ----------

        buildDays() {
            const today = new Date();
            this.days = Array.from({ length: 14 }, (_, i) => {
                const d = new Date(today.getFullYear(), today.getMonth(), today.getDate() + i);
                return {
                    value: ymd(d),
                    dow: i === 0 ? 'Hôm nay' : DOW[d.getDay()],
                    day: `${d.getDate()}/${d.getMonth() + 1}`,
                    weekend: d.getDay() === 0 || d.getDay() === 6,
                };
            });
        },

        async openVenue(id) {
            if (this.venue?.id !== id) {
                this.venue = null;
                try {
                    this.venue = (await this.api('GET', `/venues/${id}`)).data;
                } catch (e) {
                    this.notify(e.message, 'error');
                    location.hash = '#/';
                    return;
                }
                this.courtId = this.venue.courts[0]?.id ?? null;
            }
            this.clearSelection();
            await this.loadSlots();
        },

        get currentCourt() {
            return this.venue?.courts.find((c) => c.id === this.courtId);
        },

        get basePrice() {
            return this.currentCourt?.base_price_per_hour ?? 0;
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
            try {
                const data = await this.api('GET', `/courts/${this.courtId}/availability?date=${this.date}`);
                if (data.court_id !== this.courtId || data.date !== this.date) return;
                this.slots = data.slots;
            } catch (e) {
                this.notify(e.message, 'error');
                return;
            }
            this.subscribe();

            if (highlightChanges) {
                this.flashed = this.slots.filter((s) => before.has(s.start) && before.get(s.start) !== s.available).map((s) => s.start);
                setTimeout(() => { this.flashed = []; }, 1600);
                if (this.selection && this.slots.slice(this.selStart, (this.selEnd ?? this.selStart) + 1).some((s) => !s.available)) {
                    this.clearSelection();
                    this.notify('Khung giờ bạn đang chọn vừa có người đặt.', 'error');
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
            return Math.ceil((total * 0.3) / 1000) * 1000;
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
                this.notify(`Đã giữ chỗ ${data.code}. Vui lòng đặt cọc trong 10 phút.`);
                location.hash = '#/bookings';
            });
            if (this.route === 'venue') this.loadSlots(true);
        },

        // ---------- Realtime (Socket.IO tới service Node.js) ----------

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
            if (this.subscribed && this.subscribed.court_id === target.court_id && this.subscribed.date === target.date) return;
            this.unsubscribe();
            this.subscribed = target;
            this.socket?.emit('subscribe', target);
        },

        unsubscribe() {
            if (this.subscribed) this.socket?.emit('unsubscribe', this.subscribed);
            this.subscribed = null;
        },

        // ---------- Đơn của tôi ----------

        async loadMyBookings() {
            this.loading.bookings = true;
            try {
                this.myBookings = (await this.api('GET', '/bookings')).data;
            } catch (e) {
                this.notify(e.message, 'error');
            } finally {
                this.loading.bookings = false;
            }
        },

        remaining(iso) {
            return Math.max(0, Math.floor((new Date(iso).getTime() - this.now) / 1000));
        },

        countdown(iso) {
            const s = this.remaining(iso);
            if (s === 0) {
                if (!this._expiredReload) {
                    this._expiredReload = setTimeout(() => { this._expiredReload = null; this.loadMyBookings(); }, 1500);
                }
                return 'hết hạn';
            }
            return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
        },

        canCancel(b) {
            return ['pending', 'confirmed'].includes(b.status) && new Date(b.starts_at).getTime() > this.now;
        },

        async cancel(b) {
            const hours = (new Date(b.starts_at).getTime() - Date.now()) / 36e5;
            const msg = b.status === 'confirmed'
                ? (hours >= 24
                    ? `Hủy trước giờ đá trên 24 tiếng: bạn được hoàn ${this.money(b.deposit_amount)} tiền cọc.`
                    : 'Hủy sát giờ (dưới 24 tiếng): bạn sẽ KHÔNG được hoàn tiền cọc.')
                : 'Đơn chưa đặt cọc, hủy để nhả giờ cho người khác.';
            if (!confirm(`${msg}\n\nBạn chắc chắn muốn hủy đơn ${b.code}?`)) return;

            await this.run(async () => {
                await this.api('POST', `/bookings/${b.id}/cancel`);
                this.notify('Đã hủy đơn.');
                await this.loadMyBookings();
            });
        },

        async payVnpay(b) {
            await this.run(async () => {
                const { payment_url } = await this.api('POST', `/bookings/${b.id}/pay`);
                window.location.href = payment_url;
            });
        },

        async demoPay(b) {
            await this.run(async () => {
                await this.api('POST', `/bookings/${b.id}/demo-pay`);
                this.notify('Đặt cọc thành công! Đơn đã được xác nhận.');
                await this.loadMyBookings();
            });
        },

        // ---------- Chủ sân ----------

        loadOwner() {
            this.loadStats();
            this.loadOwnerBookings();
            this.loadOwnerVenues();
        },

        async loadStats() {
            try {
                this.stats = await this.api('GET', `/owner/stats?from=${this.statsRange.from}&to=${this.statsRange.to}`);
            } catch (e) {
                this.notify(e.message, 'error');
            }
        },

        async loadOwnerBookings() {
            try {
                this.ownerBookings = (await this.api('GET', `/owner/bookings?date=${this.ownerDate}`)).data;
            } catch (e) {
                this.notify(e.message, 'error');
            }
        },

        async loadOwnerVenues() {
            try {
                this.ownerVenues = (await this.api('GET', '/owner/venues')).data;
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

        async createVenue() {
            await this.run(async () => {
                await this.api('POST', '/owner/venues', this.forms.venue);
                this.forms.venue = { name: '', address: '', district: '', city: 'Hà Nội', open_time: '06:00', close_time: '23:00' };
                this.notify('Đã thêm cụm sân.');
                await this.loadOwnerVenues();
                this.loadDistricts();
            });
        },

        async createCourt() {
            await this.run(async () => {
                const { venue_id, ...body } = this.forms.court;
                await this.api('POST', `/owner/venues/${venue_id}/courts`, body);
                this.forms.court.name = '';
                this.notify('Đã thêm sân.');
                await this.loadOwnerVenues();
            });
        },

        async createRule() {
            await this.run(async () => {
                const { court_id, ...body } = this.forms.rule;
                await this.api('POST', `/owner/courts/${court_id}/price-rules`, body);
                this.notify('Đã thêm khung giá.');
                await this.loadOwnerVenues();
            });
        },

        async deleteRule(rule) {
            if (!confirm('Xóa khung giá này?')) return;
            await this.run(async () => {
                await this.api('DELETE', `/owner/price-rules/${rule.id}`);
                await this.loadOwnerVenues();
            });
        },

        // ---------- Định dạng ----------

        money(n) {
            return `${Number(n || 0).toLocaleString('vi-VN')}đ`;
        },

        k(n) {
            return n >= 1000 ? `${Math.round(n / 1000)}k` : `${n}đ`;
        },

        duration(min) {
            const h = Math.floor(min / 60);
            const m = min % 60;
            return [h ? `${h} giờ` : '', m ? `${m} phút` : ''].filter(Boolean).join(' ');
        },

        fmtDate(value) {
            const [y, m, d] = value.split('-').map(Number);
            const date = new Date(y, m - 1, d);
            return `${DOW[date.getDay()]}, ${d}/${m}/${y}`;
        },

        fmtTime(iso) {
            return new Date(iso).toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit', hour12: false });
        },

        fmtRange(a, b) {
            const d = new Date(a);
            return `${DOW[d.getDay()]}, ${d.getDate()}/${d.getMonth() + 1}/${d.getFullYear()} · ${this.fmtTime(a)} – ${this.fmtTime(b)}`;
        },

        roleLabel(role) {
            return { customer: 'Khách', owner: 'Chủ sân', admin: 'Admin' }[role] || role;
        },
    };
}
