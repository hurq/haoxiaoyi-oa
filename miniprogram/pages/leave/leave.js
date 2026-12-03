const { api } = require('../../utils/api.js');
Page({
  data: { list: [], loading: true },
  onShow() { this.load(); },
  onPullDownRefresh() { this.load().then(() => wx.stopPullDownRefresh()); },
  async load() {
    this.setData({ loading: true });
    try { const d = await api.leaves(); this.setData({ list: d, loading: false }); } catch (e) { this.setData({ loading: false }); }
  },
  goForm() { wx.navigateTo({ url: '/pages/leave/form/form' }); },
});
