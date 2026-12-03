const { api } = require('../../utils/api.js');
Page({
  data: { list: [], loading: true },
  onShow() { this.load(); },
  onPullDownRefresh() { this.load().then(() => wx.stopPullDownRefresh()); },
  async load() { this.setData({ loading: true }); try { const d = await api.overtime(); this.setData({ list: d, loading: false }); } catch (e) { this.setData({ loading: false }); } },
  goForm() { wx.navigateTo({ url: '/pages/overtime/form/form' }); },
});
