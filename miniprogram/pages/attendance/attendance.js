const { api } = require('../../utils/api.js');
Page({
  data: { month: '', days: [], loading: true, today: null, stat: null },
  onLoad() {
    const d = new Date();
    this.setData({ month: d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') });
    this.load();
  },
  prev() { this.shift(-1); }, next() { this.shift(1); },
  shift(n) {
    const [y, m] = this.data.month.split('-').map(Number);
    const d = new Date(y, m - 1 + n, 1);
    this.setData({ month: d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') }, () => this.load());
  },
  async load() {
    this.setData({ loading: true });
    try {
      const [month, today] = await Promise.all([api.month(this.data.month), api.today().catch(() => null)]);
      let work = 0, late = 0, early = 0, absent = 0, leave = 0;
      month.items.forEach(d => {
        if (d.status === 'normal' || d.status === 'late' || d.status === 'early') work++;
        if (d.late_minutes > 0) late++;
        if (d.early_minutes > 0) early++;
        if (d.status === 'absent') absent++;
        if (d.status === 'leave') leave++;
      });
      this.setData({ days: month.items, today, stat: { work, late, early, absent, leave, total: month.items.length }, loading: false });
    } catch (e) { this.setData({ loading: false }); }
  },
});
