<a class="venue-card" :href="venueLink(v)">
    <div class="venue-art" x-html="courtArt(v.courts?.[0]?.sport_type, v.id)"></div>
    <div class="venue-body">
        <div class="chips">
            <template x-for="s in uniqueSports(v.courts)" :key="s">
                <span class="chip"><svg class="i sm"><use :href="'#i-' + sportIcon(s)"/></svg><span x-text="SPORTS[s]"></span></span>
            </template>
        </div>
        <h3 x-text="v.name"></h3>
        <p class="venue-addr"><svg class="i sm"><use href="#i-pin"/></svg><span x-text="v.address + ', ' + v.district"></span></p>
        <template x-if="v.available_courts">
            <div class="free-courts">
                <span class="free-label"><svg class="i sm" aria-hidden="true"><use href="#i-check-circle"/></svg><span x-text="'Còn trống ' + v.available_courts.length + ' sân'"></span></span>
                <span class="free-names" x-text="v.available_courts.map(c => c.name).join(', ')"></span>
            </div>
        </template>
        <div class="venue-foot">
            <span class="muted small"><svg class="i sm"><use href="#i-clock"/></svg><span x-text="v.open_time + '–' + v.close_time"></span> · <span x-text="(v.courts?.length || 0) + ' sân'"></span></span>
            <template x-if="v.available_courts">
                <span class="price"><strong x-text="k(Math.min(...v.available_courts.map(c => c.price)))"></strong><small x-text="' / ' + duration(filters.duration)"></small></span>
            </template>
            <template x-if="!v.available_courts">
                <span class="price" x-show="v.min_price_per_hour"><small>từ</small> <strong x-text="k(v.min_price_per_hour)"></strong><small>/giờ</small></span>
            </template>
        </div>
    </div>
</a>
