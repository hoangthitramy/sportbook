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
