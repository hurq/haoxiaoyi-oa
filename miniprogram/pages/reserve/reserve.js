const { api } = require('../../utils/api.js');
const app = getApp();
Page({
  data: {
    tab: 'mine', accounts: [], items: [], loading: true,
    caps: {},
    typeNames: { replenish: '补充', spend: '花费', refund: '退回' },
    showForm: false, form: { account_id: 0, accountIdx: 0, type: 'spend', amount: '', category: '', description: '', occurred_at: '' },
    typeKeys: ['spend', 'replenish', 'refund'], typeIdx: 0,
    saving: false,
  },
  onLoad(q) { if (q && q.scope === 'pending') this.setData({ tab: 'pending' }); },
  onShow() {
    this.setData({ caps: app.globalData.caps || {} });
    if (!(app.globalData.caps || {}).reserve_approve) this.setData({ tab: 'mine' });
    this.load();
  },
  setTab(e) { this.setData({ tab: e.currentTarget.dataset.k }, () => this.load()); },
  async load() {
    this.setData({ loading: true });
    try {
      const d = await api.reserve(this.data.tab);
      const acc = d.accounts || [];
      this.setData({ accounts: acc, items: d.items || [], loading: false,
        form: Object.assign({}, this.data.form, { account_id: acc.length ? acc[0].id : 0, occurred_at: new Date().toISOString().slice(0, 10) }) });
    } catch (e) { this.setData({ loading: false }); }
  },
  openForm() {
    const f = this.data.form;
    if (!this.data.accounts.length) return wx.showToast({ title: '暂无备用金账户', icon: 'none' });
    this.setData({ showForm: true, form: Object.assign({}, f, { account_id: this.data.accounts[0].id, accountIdx: 0, occurred_at: new Date().toISOString().slice(0, 10) }) });
  },
  closeForm() { this.setData({ showForm: false }); },
  noop() {},
  onAcc(e) { const i = +e.detail.value; this.setData({ 'form.accountIdx': i, 'form.account_id': this.data.accounts[i].id }); },
  onType(e) { const i = +e.detail.value; this.setData({ typeIdx: i, 'form.type': this.data.typeKeys[i] }); },
  onField(e) { this.setData({ ['form.' + e.currentTarget.dataset.k]: e.detail.value }); },
  onDate(e) { this.setData({ 'form.occurred_at': e.detail.value }); },
  async save() {
    if (this.data.saving) return;
    const f = this.data.form;
    if (!(parseFloat(f.amount) > 0)) return wx.showToast({ title: '请填写金额', icon: 'none' });
    if (!f.description) return wx.showToast({ title: '请填写用途说明', icon: 'none' });
    this.setData({ saving: true });
    try {
      await api.applyReserve({ account_id: f.account_id, type: f.type, amount: parseFloat(f.amount), category: f.category || null, description: f.description, occurred_at: f.occurred_at });
      wx.showToast({ title: '已提交', icon: 'success' });
      this.setData({ showForm: false, saving: false }); this.load();
    } catch (e) { this.setData({ saving: false }); }
  },
  async act(e) {
    const { id, op } = e.currentTarget.dataset;
    let remark = '';
    if (op === 'reject') {
      const r = await new Promise(res => wx.showModal({ title: '驳回', editable: true, placeholderText: '驳回原因', success: res, fail: () => res({ confirm: false }) }));
      if (!r.confirm) return;
      remark = r.content || '';
    }
    const fn = op === 'approve' ? api.approveReserve : api.rejectReserve;
    try { await fn(id, { remark }); wx.showToast({ title: op === 'approve' ? '已通过' : '已驳回', icon: 'success' }); this.load(); } catch (e) {}
  },
});
