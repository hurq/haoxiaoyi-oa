const { oaTabMixin } = require('../../components/oa-tabbar/oa-tabbar.js');
const { api } = require('../../utils/api.js');
Page({
  ...oaTabMixin,
  data: { list: [], loading: true },
  onShow() { this.load(); },
  onPullDownRefresh() { this.load().then(() => wx.stopPullDownRefresh()); },
  async load() {
    this.setData({ loading: true });
    try { const d = await api.messages(); this.setData({ list: d, loading: false }); }
    catch (e) { this.setData({ loading: false }); }
  },
  open(e) {
    const app = getApp();
    const caps = app.globalData.caps || {};
    const it = this.data.list.find(x => x.id === +e.currentTarget.dataset.id);
    if (!it) return;
    const link = it.link || '';
    let m;
    // 报销详情
    if ((m = link.match(/^\/expense\/(\d+)/))) return wx.navigateTo({ url: '/pages/expense/detail/detail?id=' + m[1] });
    // 待办类通知：管理员→审批中心/付款队列；本人→对应记录页
    const isPendingType = it.type && (it.type.indexOf('pending') >= 0 || it.type.indexOf('payable') >= 0 || it.type === 'member_join');
    if (link.indexOf('/reserve') === 0) return wx.navigateTo({ url: '/pages/reserve/reserve' + (caps.reserve_approve ? '?scope=pending' : '') });
    if (link.indexOf('/expense') === 0) return wx.redirectTo({ url: '/pages/expense/expense' });
    if (isPendingType && (caps.approve || caps.expense_approve || caps.reserve_approve)) return wx.redirectTo({ url: '/pages/approvals/approvals' });
    if (link.indexOf('/leave') === 0) return wx.navigateTo({ url: '/pages/leave/leave' });
    if (link.indexOf('/overtime') === 0) return wx.navigateTo({ url: '/pages/overtime/overtime' });
    if (link.indexOf('/patch') === 0) return wx.navigateTo({ url: '/pages/patch/patch' });
    if (link.indexOf('/employees') === 0) return wx.navigateTo({ url: '/pages/employees/employees' });
    wx.redirectTo({ url: '/pages/index/index' });
  },
});
