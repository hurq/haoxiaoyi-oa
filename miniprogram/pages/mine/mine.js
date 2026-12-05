const { oaTabMixin } = require('../../components/oa-tabbar/oa-tabbar.js');
const { api } = require('../../utils/api.js');
const app = getApp();
Page({
  ...oaTabMixin,
  data: { user: null, caps: {}, company: '', role: '' },
  onShow() {
    const u = app.globalData.user || {};
    const caps = app.globalData.caps || {};
    let role = '员工';
    if (u.roles && u.roles.indexOf('owner') >= 0) role = '管理员';
    else if (u.roles && (u.roles.indexOf('finance') >= 0 || u.roles.indexOf('hr') >= 0)) role = u.roles.indexOf('finance') >= 0 ? '财务' : '人事';
    this.setData({ user: u, caps, company: u.company_id ? ('企业 #' + u.company_id) : '', role });
    // 刷新 caps
    api.overview().then((ov) => { app.globalData.caps = ov.caps || {}; this.setData({ caps: ov.caps || {} }); }).catch(() => {});
  },
  go(e) { wx.navigateTo({ url: e.currentTarget.dataset.url }); },
  goTab(e) { wx.redirectTo({ url: e.currentTarget.dataset.url }); },
  openUrl() {
    wx.setClipboardData({ data: 'https://oa.fzant.com', success() { wx.showToast({ title: '已复制网址' }); } });
  },
  async logout() {
    const r = await new Promise(res => wx.showModal({ title: '退出登录', content: '确认退出？', success: res, fail: () => res({ confirm: false }) }));
    if (!r.confirm) return;
    try { await api.logout(); } catch (e) {}
    app.clearAuth();
    wx.reLaunch({ url: '/pages/login/login' });
  },
});
