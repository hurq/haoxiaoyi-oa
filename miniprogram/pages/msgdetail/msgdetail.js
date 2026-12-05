const { api } = require('../../utils/api.js');
Page({
  data: { msg: null, loading: true },
  onLoad(q) {
    this.id = +q.id;
    this.load();
  },
  async load() {
    try {
      const d = await api.messageDetail(this.id);
      this.setData({ msg: d, loading: false });
    } catch (e) {
      this.setData({ loading: false });
      const pages = getCurrentPages();
      if (pages.length > 1) wx.navigateBack();
    }
  },
  gotoRel() {
    const m = this.data.msg;
    if (!m) return;
    const app = getApp();
    const caps = (app.globalData && app.globalData.caps) || {};
    const link = m.link || '';
    let r;
    if ((r = link.match(/^\/expense\/(\d+)/))) return wx.navigateTo({ url: '/pages/expense/detail/detail?id=' + r[1] });
    if (link.indexOf('/reserve') === 0) return wx.navigateTo({ url: '/pages/reserve/reserve' + (caps.reserve_approve ? '?scope=pending' : '') });
    if (link.indexOf('/expense') === 0 && caps.expense_approve) return wx.redirectTo({ url: '/pages/expense/expense?scope=pending' });
    if (link.indexOf('/leave') === 0) return wx.navigateTo({ url: '/pages/leave/leave' });
    if (link.indexOf('/overtime') === 0) return wx.navigateTo({ url: '/pages/overtime/overtime' });
    if (link.indexOf('/patch') === 0) return wx.navigateTo({ url: '/pages/patch/patch' });
    if (link.indexOf('/employees') === 0) return wx.navigateTo({ url: '/pages/employees/employees' });
    if (caps.approve) return wx.redirectTo({ url: '/pages/approvals/approvals' });
    wx.redirectTo({ url: '/pages/index/index' });
  },
});
