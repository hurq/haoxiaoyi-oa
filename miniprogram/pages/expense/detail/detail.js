const { api } = require('../../../utils/api.js');
Page({
  data: { claim: null, loading: true, id: 0 },
  onLoad(q) { this.setData({ id: +q.id }); this.load(); },
  async load() {
    this.setData({ loading: true });
    try { const d = await api.expenseDetail(this.data.id); this.setData({ claim: d, loading: false }); }
    catch (e) { this.setData({ loading: false }); }
  },
  async approve() {
    const r = await new Promise(res => wx.showModal({ title: '通过', content: '确认通过该报销？', success: res, fail: () => res({ confirm: false }) }));
    if (!r.confirm) return;
    await api.expenseApprove(this.data.id); wx.showToast({ title: '已通过' }); this.load();
  },
  async reject() {
    const r = await new Promise(res => wx.showModal({ title: '驳回', editable: true, placeholderText: '驳回原因', success: res, fail: () => res({ confirm: false }) }));
    if (!r.confirm) return;
    await api.expenseReject(this.data.id, { remark: r.content || '' }); wx.showToast({ title: '已驳回' }); this.load();
  },
  pay() {
    const methods = ['bank', 'alipay', 'wechat', 'cash'];
    const names = ['银行转账', '支付宝', '微信', '现金'];
    wx.showActionSheet({ itemList: names, success: async (r) => {
      await api.expensePay(this.data.id, { payment_method: methods[r.tapIndex] });
      wx.showToast({ title: '已付款' }); this.load();
    }});
  },
  async cancel() {
    const r = await new Promise(res => wx.showModal({ title: '撤销', content: '确认撤销？', success: res, fail: () => res({ confirm: false }) }));
    if (!r.confirm) return;
    await api.expenseCancel(this.data.id); wx.showToast({ title: '已撤销' }); this.load();
  },
});
