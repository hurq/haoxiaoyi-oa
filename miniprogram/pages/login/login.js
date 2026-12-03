const { api } = require('../../utils/api.js');
const app = getApp();

Page({
  data: { phone: '', password: '', loading: false },
  onLoad() {
    // 已登录直接进工作台
    if (app.globalData.token) {
      wx.switchTab({ url: '/pages/index/index' });
    }
  },
  onPhone(e) { this.setData({ phone: e.detail.value }); },
  onPwd(e) { this.setData({ password: e.detail.value }); },
  async doLogin() {
    if (this.data.loading) return;
    const { phone, password } = this.data;
    if (!/^1[3-9]\d{9}$/.test(phone)) return wx.showToast({ title: '请输入正确手机号', icon: 'none' });
    if (!password) return wx.showToast({ title: '请输入密码', icon: 'none' });
    this.setData({ loading: true });
    try {
      const d = await api.login(phone, password);
      app.setAuth(d.token, d.user);
      wx.switchTab({ url: '/pages/index/index' });
    } catch (e) {
      this.setData({ loading: false });
    }
  },
  goRegister() {
    wx.showToast({ title: '请用手机浏览器/电脑访问 oa.fzant.com 注册开户', icon: 'none', duration: 2600 });
  },
});
