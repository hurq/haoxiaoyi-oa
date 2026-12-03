const { api } = require('../../utils/api.js');
Page({
  data: { date: '', items: [], loading: true },
  onLoad() { this.setData({ date: new Date().toISOString().slice(0,10) }, () => this.load()); },
  onDate(e) { this.setData({ date: e.detail.value }, () => this.load()); },
  async load() {
    this.setData({ loading: true });
    try { const d = await api.team(this.data.date); this.setData({ items: d.items, loading: false }); }
    catch (e) { this.setData({ loading: false }); }
  },
});
