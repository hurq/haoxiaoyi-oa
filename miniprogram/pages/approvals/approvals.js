const { oaTabMixin } = require('../../components/oa-tabbar/oa-tabbar.js');
const { api } = require('../../utils/api.js');
Page({
  ...oaTabMixin,
  data: { tab: 'leave', loading: true, leave: [], overtime: [], patch: [] },
  onShow() { this.load(); },
  onPullDownRefresh() { this.load().then(() => wx.stopPullDownRefresh()); },
  async load() {
    this.setData({ loading: true });
    try {
      const d = await api.approvals();
      this.setData({ leave: d.leave || [], overtime: d.overtime || [], patch: d.patch || [], loading: false });
    } catch (e) { this.setData({ loading: false }); }
  },
  setTab(e) { this.setData({ tab: e.currentTarget.dataset.t }); },
  async act(e) {
    const { kind, id, op } = e.currentTarget.dataset;
    let remark = '';
    if (op === 'reject') {
      const r = await new Promise(res => wx.showModal({ title: '驳回', editable: true, placeholderText: '驳回原因', success: res, fail: () => res({ confirm: false }) }));
      if (!r.confirm) return;
      remark = r.content || '';
    }
    const map = { leave: [api.approveLeave, api.rejectLeave], overtime: [api.approveOvertime, api.rejectOvertime], patch: [api.approvePatch, api.rejectPatch] };
    const fn = map[kind][op === 'approve' ? 0 : 1];
    try { await fn(id, op === 'reject' ? { remark } : {}); wx.showToast({ title: op === 'approve' ? '已通过' : '已驳回', icon: 'success' }); this.load(); } catch (e) {}
  },
});
