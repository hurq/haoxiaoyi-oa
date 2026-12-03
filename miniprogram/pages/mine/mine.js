const { api } = require('../../utils/api.js');
const app = getApp();
Page({
  data: { user: null, company: '' },
  onShow() {
    const u = app.globalData.user || {};
    this.setData({ user: u, company: u.company_id ? ('企业 #' + u.company_id) : '' });
  },
  go(e) { wx.navigateTo({ url: e.currentTarget.dataset.url }); },
  goTab(e) { wx.switchTab({ url: e.currentTarget.dataset.url }); },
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
