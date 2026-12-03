const { api } = require('../../../utils/api.js');
Page({
  data: {
    cats: {}, catKeys: [], catIdx: 0, catNames: [],
    title: '', category: '', reason: '',
    items: [{ date: '', category: '', catIdx: 0, amount: '', remark: '', receipts: '' }],
    submitting: false,
  },
  async onLoad() {
    const d = await api.expenseCats();
    const keys = Object.keys(d.categories);
    const names = keys.map(k => d.categories[k]);
    const today = new Date().toISOString().slice(0, 10);
    this.setData({ cats: d.categories, catKeys: keys, catNames: names, category: keys[0],
      'items[0].date': today, 'items[0].category': keys[0], 'items[0].catIdx': 0 });
  },
  onTitle(e) { this.setData({ title: e.detail.value }); },
  onReason(e) { this.setData({ reason: e.detail.value }); },
  onCat(e) {
    const idx = +e.detail.value;
    this.setData({ catIdx: idx, category: this.data.catKeys[idx] });
  },
  addItem() {
    const today = new Date().toISOString().slice(0, 10);
    const items = this.data.items.slice();
    items.push({ date: today, category: this.data.catKeys[0], catIdx: 0, amount: '', remark: '', receipts: '' });
    this.setData({ items });
  },
  delItem(e) {
    const idx = +e.currentTarget.dataset.idx;
    const items = this.data.items.slice();
    items.splice(idx, 1);
    this.setData({ items });
  },
  onItemField(e) {
    const { idx, key } = e.currentTarget.dataset;
    const val = e.detail.value;
    this.setData({ ['items[' + idx + '].' + key]: val });
  },
  onItemCat(e) {
    const idx = +e.currentTarget.dataset.idx;
    const sub = +e.detail.value;
    this.setData({ ['items[' + idx + '].catIdx']: sub, ['items[' + idx + '].category']: this.data.catKeys[sub] });
  },
  onItemDate(e) {
    const idx = +e.currentTarget.dataset.idx;
    this.setData({ ['items[' + idx + '].date']: e.detail.value });
  },
  async submit() {
    if (this.data.submitting) return;
    const { title, category, reason, items } = this.data;
    if (!title) return wx.showToast({ title: '请填写事由', icon: 'none' });
    const clean = items.filter(it => parseFloat(it.amount) > 0).map(it => ({
      date: it.date, category: it.category, amount: parseFloat(it.amount), remark: it.remark || null, receipts: it.receipts || null,
    }));
    if (!clean.length) return wx.showToast({ title: '至少填写一项金额', icon: 'none' });
    this.setData({ submitting: true });
    try {
      const r = await api.expenseCreate({ title, category, reason, items: clean });
      wx.showToast({ title: '已提交', icon: 'success' });
      setTimeout(() => wx.redirectTo({ url: '/pages/expense/detail/detail?id=' + r.id }), 500);
    } catch (e) { this.setData({ submitting: false }); }
    this.setData({ submitting: false });
  },
});
