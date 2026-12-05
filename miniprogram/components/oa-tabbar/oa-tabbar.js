// 模板式底部导航：页面 Page({ ...oaTabMixin, ... }) 即可，
// 不需要 usingComponents 注册（宿主 uni-app 编译产物会丢页面 json 的注册信息）
const tabList = [
  { key: 'index', label: '工作台', icon: 'workbench', url: '/pages/index/index' },
  { key: 'approvals', label: '审批', icon: 'approvals', url: '/pages/approvals/approvals' },
  { key: 'expense', label: '报销', icon: 'expense', url: '/pages/expense/expense' },
  { key: 'messages', label: '消息', icon: 'messages', url: '/pages/messages/messages' },
  { key: 'mine', label: '我的', icon: 'mine', url: '/pages/mine/mine' },
];

module.exports = {
  oaTabMixin: {
    data: { tabList },
    oaTab(e) {
      const it = tabList[e.currentTarget.dataset.i];
      if (!it) return;
      // 兼容独立版与宿主分包两种 route
      const route = (this.route || '').replace(/^packages\/oa\//, '');
      const want = it.url.replace(/^\//, '').split('?')[0];
      if (route === want) return;
      wx.redirectTo({ url: it.url });
    },
  },
};
