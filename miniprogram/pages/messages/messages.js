const { api } = require('../../utils/api.js');
Page({
  data: { list: [], loading: true },
  onShow() { this.load(); },
  onPullDownRefresh() { this.load().then(() => wx.stopPullDownRefresh()); },
  async load() {
    this.setData({ loading: true });
    try { const d = await api.messages(); this.setData({ list: d, loading: false }); }
    catch (e) { this.setData({ loading: false }); }
  },
  open(e) {
    const it = this.data.list.find(x => x.id === +e.currentTarget.dataset.id);
    if (!it || !it.link) return;
    if (it.link.startsWith('/expense')) return wx.navigateTo({ url: '/pages/expense/detail/detail?id=' + (it.link.match(/\/expense\/(\d+)/)||[])[1] });
    if (it.link.startsWith('/leave')) return wx.navigateTo({ url: '/pages/leave/leave' });
    if (it.link.startsWith('/overtime')) return wx.navigateTo({ url: '/pages/overtime/overtime' });
    if (it.link.startsWith('/patch')) return wx.navigateTo({ url: '/pages/patch/patch' });
    wx.switchTab({ url: '/pages/approvals/approvals' });
  },
});
