const { api } = require('../../utils/api.js');
Page({
  data: { multi: false, list: [], loading: true, showForm: false, form: { name: '', lat: '', lng: '', radius_m: 160 }, radiusOptions: [100, 120, 150, 160, 200, 300, 500], radiusIdx: 3, saving: false },
  onLoad() { this.load(); },
  async load() {
    this.setData({ loading: true });
    try {
      const d = await api.locations();
      this.setData({ multi: d.multi_enabled, list: d.locations, loading: false });
    } catch (e) { this.setData({ loading: false }); }
  },
  async toggle() {
    try {
      const r = await api.toggleLocations();
      this.setData({ multi: r.multi_enabled });
      wx.showToast({ title: r.msg });
    } catch (e) {}
  },
  openForm() { this.setData({ showForm: true, form: { name: '', lat: '', lng: '', radius_m: this.data.radiusOptions[this.data.radiusIdx] } }); },
  closeForm() { this.setData({ showForm: false }); },
  noop() {},
  onName(e) { this.setData({ 'form.name': e.detail.value }); },
  onRadius(e) { const i = +e.detail.value; this.setData({ radiusIdx: i, 'form.radius_m': this.data.radiusOptions[i] }); },
  async useMyLocation() {
    try {
      const loc = await getLocation();
      this.setData({ 'form.lat': +loc.lat.toFixed(7), 'form.lng': +loc.lng.toFixed(7) });
    } catch (e) { wx.showModal({ title: '需要定位权限', content: '请在设置中允许获取位置', showCancel: false }); }
  },
  chooseOnMap() {
    wx.chooseLocation({
      success: (r) => {
        this.setData({ 'form.lat': +r.latitude.toFixed(7), 'form.lng': +r.longitude.toFixed(7) });
        if (!this.data.form.name) this.setData({ 'form.name': r.name || r.address || '' });
      },
      fail: (e) => {
        const m = (e && e.errMsg) || '';
        let tip = '地图选点不可用';
        if (m.indexOf('auth') >= 0 || m.indexOf('deny') >= 0) tip = '未授权定位，请在设置中开启';
        else if (m.indexOf('privacy') >= 0 || m.indexOf('permission') >= 0 || m.indexOf('api scope') >= 0) tip = '小程序后台尚未开通 chooseLocation 接口，可用「用我当前位置」或手动填坐标';
        wx.showModal({ title: '无法打开地图选点', content: tip + (m ? ('（' + m + '）') : ''), showCancel: false });
      },
    });
  },
  onCoord(e) { this.setData({ ['form.' + e.currentTarget.dataset.k]: e.detail.value }); },
  async save() {
    if (this.data.saving) return;
    const f = this.data.form;
    if (!f.name) return wx.showToast({ title: '请填写点位名称', icon: 'none' });
    if (!f.lat || !f.lng) return wx.showToast({ title: '请先选取坐标（地图或当前位置）', icon: 'none' });
    this.setData({ saving: true });
    try {
      await api.addLocation({ name: f.name, lat: Number(f.lat), lng: Number(f.lng), radius_m: Number(f.radius_m) });
      wx.showToast({ title: '已添加', icon: 'success' });
      this.setData({ showForm: false, saving: false }); this.load();
    } catch (e) { this.setData({ saving: false }); }
  },
  async del(e) {
    const id = e.currentTarget.dataset.id;
    const r = await new Promise(res => wx.showModal({ title: '删除打卡点', content: '已绑定员工将回退默认坐标，确认删除？', success: res, fail: () => res({ confirm: false }) }));
    if (!r.confirm) return;
    try { await api.delLocation(id); wx.showToast({ title: '已删除' }); this.load(); } catch (e2) {}
  },
});
