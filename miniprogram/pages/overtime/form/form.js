const { api } = require('../../../utils/api.js');
Page({
  data: { date: '', start: '19:00', end: '21:00', reason: '', submitting: false },
  onLoad() { this.setData({ date: new Date().toISOString().slice(0,10) }); },
  onD(e){this.setData({date:e.detail.value});},
  onS(e){this.setData({start:e.detail.value});},
  onE(e){this.setData({end:e.detail.value});},
  onR(e){this.setData({reason:e.detail.value});},
  async submit(){
    if(this.data.submitting) return;
    if(!this.data.reason) return wx.showToast({title:'请填写事由',icon:'none'});
    this.setData({submitting:true});
    try { await api.applyOvertime({ work_date:this.data.date, start_time:this.data.start, end_time:this.data.end, reason:this.data.reason });
      wx.showToast({title:'已提交',icon:'success'}); setTimeout(()=>wx.navigateBack(),500);
    } catch(e){ this.setData({submitting:false}); }
    this.setData({submitting:false});
  },
});
