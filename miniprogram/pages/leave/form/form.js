const { api } = require('../../../utils/api.js');
Page({
  data: { start: '', end: '', reason: '', half: false, submitting: false },
  onLoad() { const t = new Date().toISOString().slice(0,10); this.setData({ start: t, end: t }); },
  onStart(e){this.setData({start:e.detail.value}); if(!this.data.end || this.data.end<e.detail.value) this.setData({end:e.detail.value});},
  onEnd(e){this.setData({end:e.detail.value});},
  onReason(e){this.setData({reason:e.detail.value});},
  onHalf(e){this.setData({half:e.detail.value});},
  async submit(){
    if(this.data.submitting) return;
    if(!this.data.reason) return wx.showToast({title:'请填写事由',icon:'none'});
    this.setData({submitting:true});
    try { await api.applyLeave({start_date:this.data.start,end_date:this.data.end,reason:this.data.reason,half_day:this.data.half?1:0});
      wx.showToast({title:'已提交',icon:'success'}); setTimeout(()=>wx.navigateBack(),500);
    } catch(e){ this.setData({submitting:false}); }
    this.setData({submitting:false});
  },
});
