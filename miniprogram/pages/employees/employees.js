const { api } = require('../../utils/api.js');
const app = getApp();
Page({
  data: { list: [], loading: true, showForm: false, form: { name: '', phone: '', employee_no: '', entry_date: '', position: '', gender: 'male', base_wage: '' }, saving: false },
  onLoad(q) { if (q && q.add === '1') this.setData({ showForm: true }); this.load(); },
  async load() {
    this.setData({ loading: true });
    try { const d = await api.employees(); this.setData({ list: d, loading: false }); } catch (e) { this.setData({ loading: false }); }
  },
  openForm() {
    const today = new Date().toISOString().slice(0, 10);
    this.setData({ showForm: true, form: { name: '', phone: '', employee_no: '', entry_date: today, position: '', gender: 'male', base_wage: '' } });
  },
  closeForm() { this.setData({ showForm: false }); },
  onField(e) { this.setData({ ['form.' + e.currentTarget.dataset.k]: e.detail.value }); },
  onDate(e) { this.setData({ 'form.entry_date': e.detail.value }); },
  onGender(e) { this.setData({ 'form.gender': e.detail.value }); },
  async save() {
    if (this.data.saving) return;
    const f = this.data.form;
    if (!f.name) return wx.showToast({ title: '请填写姓名', icon: 'none' });
    if (!/^1[3-9]\d{9}$/.test(f.phone)) return wx.showToast({ title: '手机号不正确', icon: 'none' });
    if (!f.employee_no) return wx.showToast({ title: '请填写工号', icon: 'none' });
    if (!f.entry_date) return wx.showToast({ title: '请选择入职日期', icon: 'none' });
    this.setData({ saving: true });
    try {
      await api.addEmployee({ name: f.name, phone: f.phone, employee_no: f.employee_no, entry_date: f.entry_date, position: f.position || null, gender: f.gender, base_wage: f.base_wage ? Number(f.base_wage) : null });
      wx.showToast({ title: '已入职', icon: 'success' });
      this.setData({ showForm: false, saving: false }); this.load();
    } catch (e) { this.setData({ saving: false }); }
  },
});
