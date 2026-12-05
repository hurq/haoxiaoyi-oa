const { api } = require('../../utils/api.js');
const drawQrcode = require('../../utils/qrcode.js');
Page({
  data: { loading: true, info: null },
  onLoad() { this.load(); },
  async load() {
    try {
      const d = await api.invite();
      this.setData({ info: d, loading: false });
      setTimeout(() => this.paint(d.url), 100);
    } catch (e) { this.setData({ loading: false }); }
  },
  paint(url) {
    try {
      drawQrcode({ width: 220, height: 220, canvasId: 'inviteqr', text: url });
    } catch (e) { console.warn('qr fail', e); }
  },
  copy() {
    if (!this.data.info) return;
    wx.setClipboardData({ data: this.data.info.url, success() { wx.showToast({ title: '邀请链接已复制' }); } });
  },
  saveQr() {
    wx.canvasToTempFilePath({
      canvasId: 'inviteqr',
      success: (res) => {
        wx.saveImageToPhotosAlbum({
          filePath: res.tempFilePath,
          success: () => wx.showToast({ title: '二维码已存相册' }),
          fail: () => wx.previewImage({ urls: [res.tempFilePath] }),
        });
      },
      fail: () => wx.showToast({ title: '二维码尚未生成', icon: 'none' }),
    }, this);
  },
  goAdd() { wx.navigateTo({ url: '/pages/employees/employees?add=1' }); },
  onShareAppMessage() {
    const i = this.data.info || {};
    return {
      title: '邀请你加入「' + (i.company || '好小蚁OA') + '」，一起用好小蚁OA',
      path: '/pages/join/join?code=' + (i.code || ''),
      imageUrl: '',
    };
  },
});
