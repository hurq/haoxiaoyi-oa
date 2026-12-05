const { api, getLocation } = require('../../utils/api.js');
Page({
  data: {
    s: null, loading: true, saving: false, radiusOptions: [100, 120, 150, 160, 200, 300, 500, 800, 1000], radiusIdx: 3,
  },
  onLoad() { this.load(); },
  async load() {
    this.setData({ loading: true });
    try {
      const d = await api.settings();
      const idx = this.data.radiusOptions.indexOf(d.geo_radius_m);
      this.setData({ s: d, radiusIdx: idx >= 0 ? idx : 3, loading: false });
    } catch (e) { this.setData({ loading: false }); }
  },
  onField(e) { this.setData({ ['s.' + e.currentTarget.dataset.k]: e.detail.value }); },
  onRadius(e) { const i = +e.detail.value; this.setData({ radiusIdx: i, 's.geo_radius_m': this.data.radiusOptions[i] }); },
  onTime(e) { this.setData({ ['s.' + e.currentTarget.dataset.k]: e.detail.value }); },
  onOutdoor(e) { this.setData({ 's.allow_outdoor_punch': e.detail.value }); },
  async useMyLocation() {
    try {
      const loc = await getLocation();
      this.setData({ 's.geo_lat': +loc.lat.toFixed(7), 's.geo_lng': +loc.lng.toFixed(7) });
      wx.showToast({ title: '已取当前位置' });
    } catch (e) { wx.showModal({ title: '需要定位权限', content: '请在设置中允许获取位置', showCancel: false }); }
  },
  chooseOnMap() {
    wx.chooseLocation({
      success: (r) => { this.setData({ 's.geo_lat': +r.latitude.toFixed(7), 's.geo_lng': +r.longitude.toFixed(7) }); wx.showToast({ title: '已选点位' }); },
      fail: (e) => {
        const m = (e && e.errMsg) || '';
        let tip = '地图选点不可用';
        if (m.indexOf('auth') >= 0 || m.indexOf('deny') >= 0) tip = '未授权定位，请在设置中开启';
        else if (m.indexOf('privacy') >= 0 || m.indexOf('permission') >= 0 || m.indexOf('api scope') >= 0) tip = '小程序后台尚未开通 chooseLocation 接口，可用「用我当前位置」';
        wx.showModal({ title: '无法打开地图选点', content: tip + (m ? ('（' + m + '）') : ''), showCancel: false });
      },
    });
  },
  async save() {
    if (this.data.saving || !this.data.s) return;
    const s = this.data.s;
    this.setData({ saving: true });
    try {
      await api.saveSettings({
        geo_lat: s.geo_lat, geo_lng: s.geo_lng, geo_radius_m: Number(s.geo_radius_m),
        allow_outdoor_punch: !!s.allow_outdoor_punch, max_late_minutes: s.max_late_minutes ? Number(s.max_late_minutes) : null,
        day_work_hours: Number(s.day_work_hours), lunch_break_minutes: Number(s.lunch_break_minutes), week_work_hours: Number(s.week_work_hours),
        flex_earliest_start: s.flex_earliest_start, flex_latest_start: s.flex_latest_start,
        flex_earliest_leave: s.flex_earliest_leave, flex_latest_leave: s.flex_latest_leave,
      });
      wx.showToast({ title: '已保存', icon: 'success' });
    } catch (e) {}
    this.setData({ saving: false });
  },
});
