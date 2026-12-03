// 好小蚁OA 微信小程序入口
App({
  globalData: {
    // 生产 API 基址（须在小程序后台「request 合法域名」白名单内，且已 HTTPS+备案）
    apiBase: 'https://oa.fzant.com/api/v1',
    token: '',
    user: null,
    caps: {},
    pending: {},
  },
  onLaunch() {
    const token = wx.getStorageSync('oa_token');
    const user = wx.getStorageSync('oa_user');
    if (token) {
      this.globalData.token = token;
      this.globalData.user = user;
    }
  },
  setAuth(token, user) {
    this.globalData.token = token;
    this.globalData.user = user;
    wx.setStorageSync('oa_token', token);
    wx.setStorageSync('oa_user', user);
  },
  clearAuth() {
    this.globalData.token = '';
    this.globalData.user = null;
    wx.removeStorageSync('oa_token');
    wx.removeStorageSync('oa_user');
  },
});
