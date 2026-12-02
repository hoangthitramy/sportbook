<section x-show="route === 'owner'" class="container page">
    <div class="page-head row">
        <div>
            <h1>Quản lý sân</h1>
            <p class="muted" x-text="ownerVenues.length + ' cụm sân · ' + ownerCourtCount + ' sân con'"></p>
        </div>
        <button class="btn btn-primary" @click="openVenueForm()"><svg class="i"><use href="#i-plus"/></svg>Thêm cụm sân</button>
    </div>

    <div class="seg">
        <button :class="{ on: ownerTab === 'overview' }" @click="setOwnerTab('overview')"><svg class="i sm"><use href="#i-chart"/></svg>Tổng quan</button>
        <button :class="{ on: ownerTab === 'schedule' }" @click="setOwnerTab('schedule')"><svg class="i sm"><use href="#i-calendar"/></svg>Lịch đặt</button>
        <button :class="{ on: ownerTab === 'venues' }" @click="setOwnerTab('venues')"><svg class="i sm"><use href="#i-store"/></svg>Sân & bảng giá</button>
    </div>

    {{-- ---------- Tổng quan ---------- --}}
    <div x-show="ownerTab === 'overview'">
        <div class="range-bar">
            <div class="seg small">
                <template x-for="p in rangePresets" :key="p.key">
                    <button :class="{ on: statsPreset === p.key }" @click="applyPreset(p.key)" x-text="p.label"></button>
                </template>
            </div>
            <form class="range-inputs" @submit.prevent="statsPreset = 'custom'; loadStats()">
                <input type="date" x-model="statsRange.from" aria-label="Từ ngày">
                <span>→</span>
                <input type="date" x-model="statsRange.to" aria-label="Đến ngày">
                <button class="btn btn-ghost btn-sm">Áp dụng</button>
            </form>
        </div>

        <template x-if="stats">
            <div>
                <div class="kpi-grid">
                    <div class="kpi"><span class="kpi-icon green"><svg class="i"><use href="#i-trending"/></svg></span><div><small>Doanh thu</small><strong x-text="money(stats.revenue)"></strong></div></div>
                    <div class="kpi"><span class="kpi-icon blue"><svg class="i"><use href="#i-wallet"/></svg></span><div><small>Tiền cọc đã thu</small><strong x-text="money(stats.deposits_collected)"></strong></div></div>
                    <div class="kpi"><span class="kpi-icon amber"><svg class="i"><use href="#i-percent"/></svg></span><div><small>Tỷ lệ lấp đầy</small><strong x-text="(stats.occupancy_rate * 100).toFixed(1) + '%'"></strong></div></div>
                    <div class="kpi"><span class="kpi-icon teal"><svg class="i"><use href="#i-ticket"/></svg></span><div><small>Lượt đặt thành công</small><strong x-text="stats.bookings_by_status.confirmed + stats.bookings_by_status.completed"></strong></div></div>
                </div>

                <div class="owner-grid">
                    <div class="card">
                        <div class="card-head"><h3>Doanh thu theo ngày</h3><small class="muted" x-text="fmtShort(stats.from) + ' – ' + fmtShort(stats.to)"></small></div>
                        <div class="chart" x-html="revenueChart()"></div>
                    </div>
                    <div class="card">
                        <h3>Trạng thái đơn</h3>
                        <div class="status-bars">
                            <template x-for="(n, s) in stats.bookings_by_status" :key="s">
                                <div class="status-bar">
                                    <div class="status-bar-label"><span class="badge" :class="STATUS[s].tone" x-text="STATUS[s].label"></span><strong x-text="n"></strong></div>
                                    <div class="bar-track"><i :class="STATUS[s].tone" :style="'width:' + pct(n, statusTotal) + '%'"></i></div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <h3>Sân đông khách nhất</h3>
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>#</th><th>Sân</th><th class="num">Lượt đặt</th><th class="num">Doanh thu</th><th>Tỷ trọng</th></tr></thead>
                            <tbody>
                            <template x-for="(c, i) in stats.top_courts" :key="c.court_id">
                                <tr>
                                    <td class="muted" x-text="i + 1"></td>
                                    <td x-text="courtLabel(c.court_id)"></td>
                                    <td class="num" x-text="c.bookings"></td>
                                    <td class="num"><strong x-text="money(c.revenue)"></strong></td>
                                    <td class="share"><div class="bar-track"><i class="ok" :style="'width:' + pct(c.revenue, stats.revenue) + '%'"></i></div></td>
                                </tr>
                            </template>
                            </tbody>
                        </table>
                    </div>
                    <p class="muted" x-show="!stats.top_courts.length">Chưa có lượt đặt nào trong khoảng thời gian này.</p>
                </div>
            </div>
        </template>
    </div>

    {{-- ---------- Lịch đặt ---------- --}}
    <div x-show="ownerTab === 'schedule'">
        <div class="range-bar">
            <div class="date-stepper">
                <button class="icon-btn" @click="shiftOwnerDate(-1)" aria-label="Ngày trước"><svg class="i"><use href="#i-chevron-left"/></svg></button>
                <input type="date" x-model="ownerDate" @change="loadOwnerBookings()">
                <button class="icon-btn" @click="shiftOwnerDate(1)" aria-label="Ngày sau"><svg class="i"><use href="#i-chevron-right"/></svg></button>
                <button class="btn btn-ghost btn-sm" @click="ownerDate = today(); loadOwnerBookings()">Hôm nay</button>
            </div>
            <div class="btn-row">
                <select x-model="ownerVenueFilter" @change="loadOwnerBookings()" class="w-auto" aria-label="Lọc theo cụm sân">
                    <option value="">Tất cả cụm sân</option>
                    <template x-for="v in ownerVenues" :key="v.id"><option :value="v.id" x-text="v.name"></option></template>
                </select>
                <button class="btn btn-primary" @click="openWalkIn()" :disabled="!ownerVenues.length"><svg class="i" aria-hidden="true"><use href="#i-plus"/></svg>Đặt hộ khách</button>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <h3 x-text="fmtDateLong(ownerDate)"></h3>
                <span class="muted small" x-text="ownerBookings.length + ' lượt đặt · ' + money(ownerBookings.filter(b => ['confirmed', 'completed'].includes(b.status)).reduce((s, b) => s + b.total_price, 0))"></span>
            </div>
            <div class="table-wrap" x-show="ownerBookings.length">
                <table class="table">
                    <thead><tr><th>Giờ</th><th>Sân</th><th>Khách hàng</th><th>Mã</th><th>Trạng thái</th><th class="num">Tổng tiền</th><th></th></tr></thead>
                    <tbody>
                    <template x-for="b in ownerBookings" :key="b.id">
                        <tr class="clickable" @click="openOwnerBooking(b)">
                            <td><strong x-text="fmtTime(b.starts_at) + '–' + fmtTime(b.ends_at)"></strong></td>
                            <td><span x-text="b.court?.name"></span><br><small class="muted" x-text="b.venue?.name"></small></td>
                            <td><span x-text="b.customer?.name"></span> <span class="badge info" x-show="b.channel === 'walk_in'">Tại quầy</span><br><small class="muted" x-text="b.customer?.phone || ''"></small></td>
                            <td class="mono small" x-text="b.code"></td>
                            <td><span class="badge" :class="STATUS[b.status].tone" x-text="STATUS[b.status].label"></span></td>
                            <td class="num" x-text="money(b.total_price)"></td>
                            <td class="actions"><button class="btn btn-ghost btn-sm" @click.stop="openOwnerBooking(b)">Chi tiết</button></td>
                        </tr>
                    </template>
                    </tbody>
                </table>
            </div>
            <div class="empty compact" x-show="!ownerBookings.length">
                <span class="empty-icon"><svg class="i"><use href="#i-calendar"/></svg></span>
                <p class="muted">Không có lượt đặt nào trong ngày này.</p>
            </div>
        </div>
    </div>

    {{-- ---------- Sân & bảng giá ---------- --}}
    <div x-show="ownerTab === 'venues'">
        <div class="empty" x-show="!ownerVenues.length">
            <span class="empty-icon"><svg class="i"><use href="#i-store"/></svg></span>
            <h3>Bạn chưa có cụm sân nào</h3>
            <p class="muted">Thêm cụm sân đầu tiên để bắt đầu nhận đặt lịch.</p>
            <button class="btn btn-primary" @click="openVenueForm()"><svg class="i"><use href="#i-plus"/></svg>Thêm cụm sân</button>
        </div>

        <template x-for="v in ownerVenues" :key="v.id">
            <div class="card owner-venue">
                <div class="owner-venue-head">
                    <div class="owner-venue-art" x-html="courtArt(v.courts[0]?.sport_type, v.id)"></div>
                    <div class="grow">
                        <div class="row-title"><h3 x-text="v.name"></h3><span class="badge" :class="v.is_active ? 'ok' : 'muted'" x-text="v.is_active ? 'Đang hoạt động' : 'Tạm ngưng'"></span></div>
                        <p class="muted small" x-text="v.address + ', ' + v.district + ' · ' + v.open_time + '–' + v.close_time"></p>
                    </div>
                    <div class="btn-row">
                        <a class="btn btn-ghost btn-sm" :href="'#/venue/' + v.id">Xem trang sân</a>
                        <button class="btn btn-ghost btn-sm" @click="openVenueForm(v)"><svg class="i sm"><use href="#i-edit"/></svg>Sửa</button>
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Sân</th><th>Môn</th><th class="num">Giá thường</th><th>Khung giá đặc biệt</th><th>Trạng thái</th><th></th></tr></thead>
                        <tbody>
                        <template x-for="c in v.courts" :key="c.id">
                            <tr :class="{ dim: !c.is_active }">
                                <td><strong x-text="c.name"></strong></td>
                                <td x-text="SPORTS[c.sport_type]"></td>
                                <td class="num" x-text="money(c.base_price_per_hour)"></td>
                                <td>
                                    <div class="rule-chips">
                                        <template x-for="r in c.price_rules" :key="r.id">
                                            <span class="rule-chip">
                                                <span x-text="(r.day_type === 'weekend' ? 'T7–CN ' : 'T2–T6 ') + r.start_time.slice(0, 5) + '–' + r.end_time.slice(0, 5) + ' · ' + k(r.price_per_hour)"></span>
                                                <button @click="deleteRule(r)" title="Xóa khung giá"><svg class="i xs"><use href="#i-x"/></svg></button>
                                            </span>
                                        </template>
                                        <button class="rule-add" @click="openRuleForm(c)"><svg class="i xs"><use href="#i-plus"/></svg>Thêm</button>
                                    </div>
                                </td>
                                <td><span class="badge" :class="c.is_active ? 'ok' : 'muted'" x-text="c.is_active ? 'Mở' : 'Tạm đóng'"></span></td>
                                <td class="actions">
                                    <button class="icon-btn" @click="openCourtForm(c)" title="Sửa sân"><svg class="i sm"><use href="#i-edit"/></svg></button>
                                    <button class="icon-btn" @click="toggleCourt(c)" :title="c.is_active ? 'Tạm đóng sân' : 'Mở lại sân'"><svg class="i sm"><use :href="c.is_active ? '#i-pause' : '#i-play'"/></svg></button>
                                    <button class="icon-btn danger" @click="deleteCourt(c)" title="Xóa sân"><svg class="i sm"><use href="#i-trash"/></svg></button>
                                </td>
                            </tr>
                        </template>
                        </tbody>
                    </table>
                </div>

                <form class="inline-form" @submit.prevent="createCourt(v)">
                    <input required placeholder="Tên sân mới, ví dụ: Sân 4" x-model="courtDrafts[v.id].name">
                    <select x-model="courtDrafts[v.id].sport_type">
                        <template x-for="(label, key) in SPORTS" :key="key"><option :value="key" x-text="label"></option></template>
                    </select>
                    <label class="field-suffix"><input type="number" min="10000" step="10000" required x-model.number="courtDrafts[v.id].base_price_per_hour"><span>đ/giờ</span></label>
                    <button class="btn btn-ghost btn-sm"><svg class="i sm"><use href="#i-plus"/></svg>Thêm sân</button>
                </form>
            </div>
        </template>
    </div>
</section>
