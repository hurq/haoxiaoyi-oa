const { api } = require('../../utils/api.js');
Page({
  data: { list: [], loading: true },
  onLoad() { this.load(); },
  onPullDownRefresh() { this.load().then(() => wx.stopPullDownRefresh()); },
  async load() { this.setData({ loading: true }); try { const d = await api.payslips(); this.setData({ list: d, loading: false }); } catch (e) { this.setData({ loading: false }); } },
});
