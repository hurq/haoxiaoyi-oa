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
    const id = e.currentTarget.dataset.id;
    if (!id) return;
    wx.navigateTo({ url: '/pages/msgdetail/msgdetail?id=' + id });
  },
});
