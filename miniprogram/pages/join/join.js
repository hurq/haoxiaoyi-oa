const { api } = require('../../utils/api.js');
const app = getApp();
Page({
  data: { code: '', company: '', invalid: false, loading: true, name: '', phone: '', position: '', password: '', password2: '', agree: false, submitting: false },
  onLoad(q) {
    const code = (q.code || q.scene || '').trim();
    this.setData({ code });
    if (!code) { this.setData({ invalid: true, loading: false }); return; }
    api.get('/join/' + code, null, true).then((d) => {
      this.setData({ company: d.company, loading: false });
    }).catch(() => { this.setData({ invalid: true, loading: false }); });
  },
  onInput(e) { this.setData({ [e.currentTarget.dataset.k]: e.detail.value }); },
  onAgree(e) { this.setData({ agree: e.detail.value }); },
  async submit() {
    if (this.data.submitting) return;
    const d = this.data;
    if (!d.name) return wx.showToast({ title: '请填写姓名', icon: 'none' });
    if (!/^1[3-9]\d{9}$/.test(d.phone)) return wx.showToast({ title: '手机号格式不正确', icon: 'none' });
    if (d.password.length < 6) return wx.showToast({ title: '密码至少6位', icon: 'none' });
    if (d.password !== d.password2) return wx.showToast({ title: '两次密码不一致', icon: 'none' });
    if (!d.agree) return wx.showToast({ title: '请先同意服务条款', icon: 'none' });
    this.setData({ submitting: true });
    try {
      const r = await api.post('/join/' + d.code, { name: d.name, phone: d.phone, position: d.position || null, password: d.password, password2: d.password2, agree: 1, client: 'mp' });
      app.setAuth(r.token, r.user);
      wx.showToast({ title: '加入成功', icon: 'success' });
      setTimeout(() => wx.reLaunch({ url: '/pages/index/index' }), 600);
    } catch (e) { this.setData({ submitting: false }); }
    this.setData({ submitting: false });
  },
  goLogin() { wx.reLaunch({ url: '/pages/login/login' }); },
  onShareAppMessage() {
    const d = this.data;
    return {
      title: d.company ? ('邀请你加入「' + d.company + '」，一起用好小蚁OA') : '好小蚁OA · 免费一体化办公',
      path: '/pages/join/join?code=' + (d.code || ''),
    };
  },
});
