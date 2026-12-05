// 统一请求封装：自动带 Bearer Token，401 回登录，业务 code!=0 抛错
const app = () => getApp();

function baseUrl() {
  return app().globalData.apiBase;
}

function request(path, method, data, silent) {
  return new Promise((resolve, reject) => {
    const token = app().globalData.token;
    wx.request({
      url: baseUrl() + path,
      method: method || 'GET',
      data: data || {},
      header: {
        'content-type': 'application/json',
        'Authorization': token ? ('Bearer ' + token) : '',
      },
      success(res) {
        if (res.statusCode === 401) {
          app().clearAuth();
          wx.reLaunch({ url: '/pages/login/login' });
          reject(new Error('未登录或登录已过期'));
          return;
        }
        const body = res.data || {};
        if (body.code === 0) {
          resolve(body.data);
        } else if (body.code === 4031 || body.code === 4032 || res.statusCode === 403) {
          reject({ noPerm: true, msg: body.msg || '无权限' });
        } else {
          if (!silent) wx.showToast({ title: body.msg || '操作失败', icon: 'none' });
          reject(body);
        }
      },
      fail(err) {
        if (!silent) wx.showToast({ title: '网络异常，请重试', icon: 'none' });
        reject(err);
      },
    });
  });
}

const api = {
  get: (p, d, s) => request(p, 'GET', d, s),
  post: (p, d, s) => request(p, 'POST', d, s),
  // 登录 / 注册
  login: (phone, password) => request('/login', 'POST', { phone, password, client: 'mp' }),
  register: (d) => request('/register', 'POST', Object.assign({ client: 'mp' }, d)),
  logout: () => request('/logout', 'POST', {}),
  // 员工 / 邀请
  invite: () => request('/invite'),
  employees: () => request('/employees'),
  addEmployee: (d) => request('/employees', 'POST', d),
  // 管理端：设置 / 点位 / 备用金
  settings: () => request('/settings'),
  saveSettings: (d) => request('/settings', 'POST', d),
  locations: () => request('/punch-locations'),
  addLocation: (d) => request('/punch-locations', 'POST', d),
  delLocation: (id) => request('/punch-locations/' + id, 'DELETE'),
  toggleLocations: () => request('/punch-locations/toggle', 'POST', {}),
  reserve: (scope) => request('/reserve', 'GET', scope && scope !== 'mine' ? { scope } : {}),
  applyReserve: (d) => request('/reserve', 'POST', d),
  approveReserve: (id, d) => request('/reserve/' + id + '/approve', 'POST', d || {}),
  rejectReserve: (id, d) => request('/reserve/' + id + '/reject', 'POST', d || {}),
  overview: () => request('/me/overview'),
  today: () => request('/attendance/today'),
  punch: (payload) => request('/attendance/punch', 'POST', payload),
  month: (m) => request('/attendance/month', 'GET', { month: m }),
  team: (d) => request('/attendance/team', 'GET', d ? { date: d } : {}),
  leaves: () => request('/leaves'),
  applyLeave: (d) => request('/leaves', 'POST', d),
  approveLeave: (id, d) => request('/leaves/' + id + '/approve', 'POST', d || {}),
  rejectLeave: (id, d) => request('/leaves/' + id + '/reject', 'POST', d || {}),
  overtime: () => request('/overtime'),
  applyOvertime: (d) => request('/overtime', 'POST', d),
  approveOvertime: (id, d) => request('/overtime/' + id + '/approve', 'POST', d || {}),
  rejectOvertime: (id, d) => request('/overtime/' + id + '/reject', 'POST', d || {}),
  patches: () => request('/patches'),
  applyPatch: (d) => request('/patches', 'POST', d),
  approvePatch: (id, d) => request('/patches/' + id + '/approve', 'POST', d || {}),
  rejectPatch: (id, d) => request('/patches/' + id + '/reject', 'POST', d || {}),
  approvals: () => request('/approvals/pending'),
  payslips: () => request('/payslips'),
  messages: () => request('/messages'),
  messageDetail: (id) => request('/messages/' + id),
  expenseCats: () => request('/expense/categories'),
  expenseList: (scope) => request('/expense', 'GET', scope && scope !== 'mine' ? { scope } : {}),
  expenseCreate: (d) => request('/expense', 'POST', d),
  expenseDetail: (id) => request('/expense/' + id),
  expenseApprove: (id, d) => request('/expense/' + id + '/approve', 'POST', d || {}),
  expenseReject: (id, d) => request('/expense/' + id + '/reject', 'POST', d || {}),
  expensePay: (id, d) => request('/expense/' + id + '/pay', 'POST', d),
  expenseCancel: (id) => request('/expense/' + id + '/cancel', 'POST', {}),
  expenseStats: (m) => request('/expense/stats/month', 'GET', { month: m }),
};

// 取 GPS 坐标（WGS84，与后端围栏同系）
function getLocation() {
  return new Promise((resolve, reject) => {
    wx.getLocation({
      type: 'wgs84',
      isHighAccuracy: true,
      success: (r) => resolve({ lat: r.latitude, lng: r.longitude }),
      fail: (e) => reject(e),
    });
  });
}

module.exports = { api, request, getLocation };
