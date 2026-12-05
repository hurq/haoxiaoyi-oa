const { oaTabMixin } = require('../../components/oa-tabbar/oa-tabbar.js');
const { api, getLocation } = require('../../utils/api.js');
const app = getApp();

Page({
  ...oaTabMixin,
  data: {
    user: null, loading: true, today: null, caps: {}, pending: {},
    punching: false, now: '',
  },
  onShow() {
    if (!app.globalData.token) { wx.reLaunch({ url: '/pages/login/login' }); return; }
    this.load();
    this.tick();
    if (!this._timer) this._timer = setInterval(() => this.tick(), 1000);
  },
  onHide() { clearInterval(this._timer); this._timer = null; },
  onUnload() { clearInterval(this._timer); this._timer = null; },
  tick() {
    const d = new Date();
    const p = (n) => (n < 10 ? '0' + n : '' + n);
    this.setData({ now: p(d.getHours()) + ':' + p(d.getMinutes()) + ':' + p(d.getSeconds()) });
  },
  async load() {
    this.setData({ loading: true });
    try {
      const ov = await api.overview();
      app.globalData.caps = ov.caps || {};
      app.globalData.pending = ov.pending || {};
      const today = new Date();
      const wk = ['周日','周一','周二','周三','周四','周五','周六'][today.getDay()];
      const dateStr = (today.getMonth()+1) + '月' + today.getDate() + '日 ' + wk;
      this.setData({
        user: ov.employee ? { name: ov.name, no: ov.employee.no, position: ov.employee.position } : { name: ov.name },
        today: ov.today, caps: ov.caps || {}, pending: ov.pending || {}, dateStr,
        loading: false,
      });
    } catch (e) { this.setData({ loading: false }); }
  },
  nextType() {
    const t = this.data.today || {};
    return t.next_type === 'out' ? 'out' : 'in';
  },
  async doPunch() {
    if (this.data.punching) return;
    this.setData({ punching: true });
    let loc;
    try { loc = await getLocation(); }
    catch (e) {
      this.setData({ punching: false });
      return wx.showModal({ title: '需要定位权限', content: '请在设置中允许获取位置以完成打卡', showCancel: false });
    }
    try {
      const r = await api.punch({ type: this.nextType(), lat: loc.lat, lng: loc.lng, source: 'normal' });
      wx.showToast({ title: '打卡成功', icon: 'success' });
      this.load();
    } catch (e) { this.setData({ punching: false }); }
    this.setData({ punching: false });
  },
  go(e) { wx.navigateTo({ url: e.currentTarget.dataset.url }); },
  onPullDownRefresh() { this.load().then(() => wx.stopPullDownRefresh()).catch(() => wx.stopPullDownRefresh()); },
  goTab(e) { wx.redirectTo({ url: e.currentTarget.dataset.url }); },
  statusText(s) { return ({ normal: '正常', late: '迟到', early: '早退', absent: '缺勤', rest: '休息', leave: '请假' })[s] || s || ''; },
  onShareAppMessage() { return { title: '好小蚁OA · 移动办公', path: '/pages/index/index' }; },
});
