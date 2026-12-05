const { oaTabMixin } = require('../../components/oa-tabbar/oa-tabbar.js');
const { api } = require('../../utils/api.js');
const app = getApp();
Page({
  ...oaTabMixin,
  data: { tabs: [{k:'mine',v:'我的'}], tab: 'mine', list: [], loading: true, stats: null },
  onShow() {
    const caps = app.globalData.caps || {};
    const tabs = [{k:'mine',v:'我的'}];
    if (caps.expense_approve) tabs.push({k:'pending',v:'待审批'});
    if (caps.expense_pay) tabs.push({k:'payable',v:'待付款'});
    if (caps.expense_approve || caps.expense_pay) tabs.push({k:'all',v:'全部'});
    this.setData({ tabs });
    if (!tabs.some(t => t.k === this.data.tab)) this.setData({ tab: 'mine' });
    this.load();
  },
  onPullDownRefresh() { this.load().then(() => wx.stopPullDownRefresh()); },
  setTab(e) { this.setData({ tab: e.currentTarget.dataset.k }, () => this.load()); },
  async load() {
    this.setData({ loading: true });
    try {
      const [list, stats] = await Promise.all([
        api.expenseList(this.data.tab),
        this.data.tab === 'mine' ? api.expenseStats(new Date().toISOString().slice(0,7)).catch(() => null) : Promise.resolve(null),
      ]);
      this.setData({ list, stats, loading: false });
    } catch (e) { this.setData({ loading: false }); }
  },
  goDetail(e) { wx.navigateTo({ url: '/pages/expense/detail/detail?id=' + e.currentTarget.dataset.id }); },
  goCreate() { wx.navigateTo({ url: '/pages/expense/form/form' }); },
});
