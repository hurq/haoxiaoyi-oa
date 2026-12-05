const { api } = require('../../utils/api.js');
const app = getApp();
Page({
  data: { company_name: '', owner_name: '', phone: '', password: '', password2: '', agree: false, submitting: false },
  onInput(e) { this.setData({ [e.currentTarget.dataset.k]: e.detail.value }); },
  onAgree(e) { this.setData({ agree: e.detail.value }); },
  async submit() {
    if (this.data.submitting) return;
    const { company_name, owner_name, phone, password, password2, agree } = this.data;
    if (!company_name) return wx.showToast({ title: '请填写企业/团队名称', icon: 'none' });
    if (!owner_name) return wx.showToast({ title: '请填写你的姓名', icon: 'none' });
    if (!/^1[3-9]\d{9}$/.test(phone)) return wx.showToast({ title: '手机号格式不正确', icon: 'none' });
    if (password.length < 6) return wx.showToast({ title: '密码至少6位', icon: 'none' });
    if (password !== password2) return wx.showToast({ title: '两次密码不一致', icon: 'none' });
    if (!agree) return wx.showToast({ title: '请先同意服务条款', icon: 'none' });
    this.setData({ submitting: true });
    try {
      const d = await api.register({ company_name, owner_name, phone, password, password2, agree: 1 });
      app.setAuth(d.token, d.user);
      wx.showToast({ title: '注册成功', icon: 'success' });
      setTimeout(() => wx.reLaunch({ url: '/pages/index/index' }), 600);
    } catch (e) {
      if (e && e.code === 422 && e.data && e.data.errors) {
        const first = Object.keys(e.data.errors)[0];
        wx.showToast({ title: (e.data.errors[first] || [])[0] || '请检查填写', icon: 'none' });
      }
      this.setData({ submitting: false });
    }
  },
  goLogin() { wx.navigateBack ? wx.navigateBack() : wx.redirectTo({ url: '/pages/login/login' }); },
});
