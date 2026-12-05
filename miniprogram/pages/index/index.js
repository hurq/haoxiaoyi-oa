const { oaTabMixin } = require('../../components/oa-tabbar/oa-tabbar.js');
const { api, getLocation } = require('../../utils/api.js');
const app = getApp();

const DEFAULT_MOODS = [
  { label: '元气满满', color: '#F5B301' },
  { label: '开心', color: '#5fbf7a' },
  { label: '平静', color: '#4f9bd6' },
  { label: '一般', color: '#9aa28f' },
  { label: '有点累', color: '#a884d6' },
  { label: '需要专注', color: '#e8834f' },
  { label: '有点低落', color: '#e06c6c' },
];

Page({
  ...oaTabMixin,
  data: {
    user: null, loading: true, today: null, caps: {}, pending: {},
    punching: false, now: '',
    moods: DEFAULT_MOODS, moodSel: null, week: [],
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
        moods: (ov.moods && ov.moods.length) ? ov.moods : DEFAULT_MOODS,
        week: ov.week || [],
        moodSel: (ov.today && ov.today.mood != null) ? ov.today.mood : this.data.moodSel,
        loading: false,
      });
    } catch (e) { this.setData({ loading: false }); }
  },
  nextType() {
    const t = this.data.today || {};
    return t.next_type === 'out' ? 'out' : 'in';
  },
  pickMood(e) {
    const i = +e.currentTarget.dataset.i;
    const cur = this.data.moodSel === i ? null : i;
    this.setData({ moodSel: cur });
    const t = this.data.today ? Object.assign({}, this.data.today, { mood: cur }) : null;
    this.setData({ today: t });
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
      const payload = { type: this.nextType(), lat: loc.lat, lng: loc.lng, source: 'normal' };
      if (this.data.moodSel != null) payload.mood = this.data.moodSel;
      const r = await api.punch(payload);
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
