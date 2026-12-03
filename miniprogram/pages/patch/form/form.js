const { api } = require('../../../utils/api.js');
Page({
  data: { date: '', type: 'in', time: '09:00', reason: '', submitting: false },
  onLoad() { this.setData({ date: new Date().toISOString().slice(0,10) }); },
  onD(e){this.setData({date:e.detail.value});},
  onT(e){this.setData({type:e.detail.value === '0' ? 'in' : 'out'});},
  onTime(e){this.setData({time:e.detail.value});},
  onR(e){this.setData({reason:e.detail.value});},
  async submit(){
    if(this.data.submitting) return;
    if(!this.data.reason) return wx.showToast({title:'请填写事由',icon:'none'});
    this.setData({submitting:true});
    try { await api.applyPatch({ work_date:this.data.date, type:this.data.type, time:this.data.time, reason:this.data.reason });
      wx.showToast({title:'已提交',icon:'success'}); setTimeout(()=>wx.navigateBack(),500);
    } catch(e){ this.setData({submitting:false}); }
    this.setData({submitting:false});
  },
});
