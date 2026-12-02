{{-- Hộp thoại thêm / sửa cụm sân --}}
<div class="modal-backdrop" x-show="venueModal" x-transition.opacity x-cloak @keydown.escape.window="venueModal = false">
    <form class="modal modal-lg form" @submit.prevent="saveVenue()" @click.outside="venueModal = false">
        <div class="modal-head">
            <h3 x-text="venueForm.id ? 'Sửa cụm sân' : 'Thêm cụm sân'"></h3>
            <button type="button" class="icon-btn" @click="venueModal = false" aria-label="Đóng"><svg class="i"><use href="#i-x"/></svg></button>
        </div>
        <label>Tên cụm sân<input required x-model="venueForm.name" placeholder="Ví dụ: Sân bóng Hoàng Mai Arena"></label>
        <label>Địa chỉ<input required x-model="venueForm.address" placeholder="Số nhà, tên đường"></label>
        <div class="two">
            <label>Quận / huyện<input required x-model="venueForm.district"></label>
            <label>Tỉnh / thành phố<input required x-model="venueForm.city"></label>
        </div>
        <div class="three">
            <label>Mở cửa<input type="time" required x-model="venueForm.open_time"></label>
            <label>Đóng cửa<input type="time" required x-model="venueForm.close_time"></label>
            <label>Số điện thoại<input x-model="venueForm.phone" inputmode="tel"></label>
        </div>
        <label>Giới thiệu<textarea rows="3" x-model="venueForm.description" maxlength="2000" placeholder="Mặt sân, chỗ gửi xe, dịch vụ đi kèm…"></textarea></label>
        <div>
            <span class="label">Tiện ích</span>
            <div class="amenity-pick">
                <template x-for="(a, key) in AMENITIES" :key="key">
                    <label class="amenity-opt" :class="{ on: venueForm.amenities.includes(key) }">
                        <input type="checkbox" :value="key" x-model="venueForm.amenities">
                        <svg class="i sm"><use :href="'#i-' + a.icon"/></svg><span x-text="a.label"></span>
                    </label>
                </template>
            </div>
        </div>
        <label class="switch" x-show="venueForm.id">
            <input type="checkbox" x-model="venueForm.is_active"><span class="switch-ui"></span>Đang hoạt động (hiển thị cho khách)
        </label>
        <div class="modal-actions">
            <button type="button" class="btn btn-danger-ghost push-left" x-show="venueForm.id" @click="deleteVenue()"><svg class="i sm" aria-hidden="true"><use href="#i-trash"/></svg>Xóa cụm sân</button>
            <button type="button" class="btn btn-ghost" @click="venueModal = false">Hủy</button>
            <button class="btn btn-primary" :disabled="busy" x-text="venueForm.id ? 'Lưu thay đổi' : 'Thêm cụm sân'"></button>
        </div>
    </form>
</div>

{{-- Hộp thoại thêm khung giá --}}
<div class="modal-backdrop" x-show="ruleModal" x-transition.opacity x-cloak @keydown.escape.window="ruleModal = false">
    <form class="modal form" @submit.prevent="saveRule()" @click.outside="ruleModal = false">
        <div class="modal-head">
            <h3>Thêm khung giá</h3>
            <button type="button" class="icon-btn" @click="ruleModal = false" aria-label="Đóng"><svg class="i"><use href="#i-x"/></svg></button>
        </div>
        <p class="muted small" x-text="ruleForm.courtName"></p>
        <div class="seg block">
            <button type="button" :class="{ on: ruleForm.day_type === 'weekday' }" @click="ruleForm.day_type = 'weekday'">Ngày thường (T2–T6)</button>
            <button type="button" :class="{ on: ruleForm.day_type === 'weekend' }" @click="ruleForm.day_type = 'weekend'">Cuối tuần (T7–CN)</button>
        </div>
        <div class="two">
            <label>Từ giờ<input type="time" step="1800" required x-model="ruleForm.start_time"></label>
            <label>Đến giờ<input type="time" step="1800" required x-model="ruleForm.end_time"></label>
        </div>
        <label>Giá mỗi giờ<span class="field-suffix"><input type="number" min="10000" step="10000" required x-model.number="ruleForm.price_per_hour"><span>đ</span></span></label>
        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" @click="ruleModal = false">Hủy</button>
            <button class="btn btn-primary" :disabled="busy">Thêm khung giá</button>
        </div>
    </form>
</div>

{{-- Hộp thoại sửa sân con --}}
<div class="modal-backdrop" x-show="courtModal" x-transition.opacity x-cloak @keydown.escape.window="courtModal = false">
    <form class="modal form" @submit.prevent="saveCourt()" @click.outside="courtModal = false">
        <div class="modal-head">
            <h3>Sửa sân</h3>
            <button type="button" class="icon-btn" @click="courtModal = false" aria-label="Đóng"><svg class="i"><use href="#i-x"/></svg></button>
        </div>
        <label>Tên sân<input required maxlength="100" x-model="courtForm.name"></label>
        <label>Môn
            <select x-model="courtForm.sport_type">
                <template x-for="(label, key) in SPORTS" :key="key"><option :value="key" x-text="label" :selected="key === courtForm.sport_type"></option></template>
            </select>
        </label>
        <label>Giá thường mỗi giờ<span class="field-suffix"><input type="number" min="10000" step="10000" required x-model.number="courtForm.base_price_per_hour"><span>đ</span></span></label>
        <p class="muted small">Đổi giá chỉ áp dụng cho các đơn đặt mới. Đơn đã đặt giữ nguyên giá cũ.</p>
        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" @click="courtModal = false">Hủy</button>
            <button class="btn btn-primary" :disabled="busy">Lưu</button>
        </div>
    </form>
</div>

{{-- Hộp thoại đặt hộ khách (gọi điện, đến tại quầy) --}}
<div class="modal-backdrop" x-show="walkInModal" x-transition.opacity x-cloak @keydown.escape.window="walkInModal = false">
    <form class="modal modal-lg form" @submit.prevent="saveWalkIn()" @click.outside="walkInModal = false">
        <div class="modal-head">
            <h3>Đặt hộ khách</h3>
            <button type="button" class="icon-btn" @click="walkInModal = false" aria-label="Đóng"><svg class="i"><use href="#i-x"/></svg></button>
        </div>
        <p class="muted small">Dùng khi khách gọi điện hoặc đến tại quầy. Đơn được xác nhận ngay, khách trả tiền tại sân. Hệ thống chặn trùng giờ với cả đơn đặt online.</p>
        <div class="two">
            <label>Cụm sân
                <select required x-model="walkIn.venue_id" @change="walkIn.court_id = walkInCourts[0]?.id || ''">
                    <template x-for="v in ownerVenues" :key="v.id"><option :value="v.id" x-text="v.name" :selected="String(v.id) === String(walkIn.venue_id)"></option></template>
                </select>
            </label>
            <label>Sân
                <select required x-model="walkIn.court_id">
                    <template x-for="c in walkInCourts" :key="c.id"><option :value="c.id" x-text="c.name + ' · ' + SPORTS[c.sport_type]" :selected="String(c.id) === String(walkIn.court_id)"></option></template>
                </select>
            </label>
        </div>
        <div class="three">
            <label>Ngày<input type="date" required :min="today()" x-model="walkIn.date"></label>
            <label>Từ
                <select required x-model="walkIn.start_time">
                    <template x-for="t in TIMES" :key="t"><option :value="t" x-text="t" :selected="t === walkIn.start_time"></option></template>
                </select>
            </label>
            <label>Đến
                <select required x-model="walkIn.end_time">
                    <template x-for="t in TIMES.map(x => addMin(x, 30))" :key="t"><option :value="t" x-text="t" :selected="t === walkIn.end_time"></option></template>
                </select>
            </label>
        </div>
        <div class="two">
            <label>Tên khách<input required maxlength="100" x-model="walkIn.guest_name" autocomplete="off"></label>
            <label>Số điện thoại<input x-model="walkIn.guest_phone" inputmode="tel" placeholder="Không bắt buộc" autocomplete="off"></label>
        </div>
        <label>Ghi chú<textarea rows="2" maxlength="500" x-model="walkIn.note" placeholder="Ví dụ: đội 10 người, cần thuê áo"></textarea></label>
        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" @click="walkInModal = false">Hủy</button>
            <button class="btn btn-primary" :disabled="busy">Đặt sân</button>
        </div>
    </form>
</div>

{{-- Chi tiết một đơn: chủ sân hủy hoặc đánh dấu khách không đến --}}
<div class="modal-backdrop" x-show="ownerBooking" x-transition.opacity x-cloak @keydown.escape.window="ownerBooking = null">
    <div class="modal modal-lg" role="dialog" aria-modal="true" @click.outside="ownerBooking = null">
        <template x-if="ownerBooking">
            <div class="form">
                <div class="modal-head">
                    <div>
                        <h3 x-text="'Đơn ' + ownerBooking.code"></h3>
                        <span class="badge" :class="STATUS[ownerBooking.status].tone" x-text="STATUS[ownerBooking.status].label"></span>
                        <span class="badge info" x-show="ownerBooking.channel === 'walk_in'">Đặt tại quầy</span>
                    </div>
                    <button type="button" class="icon-btn" @click="ownerBooking = null" aria-label="Đóng"><svg class="i"><use href="#i-x"/></svg></button>
                </div>
                <dl class="kv detail-kv">
                    <dt>Khách</dt><dd x-text="(ownerBooking.customer?.name || '') + (ownerBooking.customer?.phone ? ' · ' + ownerBooking.customer.phone : '')"></dd>
                    <dt>Sân</dt><dd x-text="ownerBooking.venue?.name + ' · ' + ownerBooking.court?.name"></dd>
                    <dt>Giờ</dt><dd x-text="fmtRangeShort(ownerBooking)"></dd>
                    <dt>Tổng tiền</dt><dd x-text="money(ownerBooking.total_price)"></dd>
                    <dt>Tiền cọc</dt><dd x-text="ownerBooking.paid_at ? money(ownerBooking.deposit_amount) + ' · đã trả' : (ownerBooking.channel === 'walk_in' ? 'Không cọc, trả tại sân' : 'Chưa đặt cọc')"></dd>
                    <template x-if="ownerBooking.note"><dt>Ghi chú</dt></template>
                    <template x-if="ownerBooking.note"><dd x-text="ownerBooking.note"></dd></template>
                    <template x-if="ownerBooking.status === 'cancelled'"><dt>Đã hủy</dt></template>
                    <template x-if="ownerBooking.status === 'cancelled'"><dd x-text="(ownerBooking.cancelled_by === 'owner' ? 'Chủ sân hủy' : 'Khách hủy') + (ownerBooking.cancel_reason ? ': ' + ownerBooking.cancel_reason : '') + ' · hoàn ' + money(ownerBooking.refund_amount)"></dd></template>
                </dl>

                <template x-if="canOwnerCancel(ownerBooking)">
                    <div class="owner-cancel">
                        <label>Lý do hủy (gửi cho khách)<input maxlength="255" x-model="cancelReason" placeholder="Ví dụ: sân đang sửa đèn"></label>
                        <p class="muted small" x-text="ownerBooking.paid_at ? 'Khách được hoàn toàn bộ ' + money(ownerBooking.deposit_amount) + ' tiền cọc và nhận email thông báo.' : 'Giờ này sẽ được mở lại cho người khác đặt.'"></p>
                    </div>
                </template>

                <div class="modal-actions">
                    <button type="button" class="btn btn-danger-ghost" x-show="canMarkNoShow(ownerBooking)" @click="ownerNoShow()" :disabled="busy">Khách không đến</button>
                    <button type="button" class="btn btn-danger" x-show="canOwnerCancel(ownerBooking)" @click="ownerCancel()" :disabled="busy">Hủy đơn</button>
                    <button type="button" class="btn btn-ghost" @click="ownerBooking = null">Đóng</button>
                </div>
            </div>
        </template>
    </div>
</div>
