# 好小蚁OA 微信小程序

原生微信小程序，复用后端 `https://oa.fzant.com/api/v1` 开放接口，覆盖员工高频与管理员功能：

- **工作台**：今日打卡（调用 `wx.getLocation` 取 WGS84 坐标，与后端围栏同坐标系）、待办角标、功能入口
- **假勤**：请假（盲提交，类型由审批人归类）、加班、补卡的申请与记录
- **审批中心**：待我审批的请假 / 补卡 / 加班，一键通过或驳回（可填意见）
- **费用报销**：多明细提交、我的报销、待审批、待付款、通过 / 驳回 / 付款 / 撤销
- **考勤**：我的月度考勤、团队出勤（数据范围内）
- **工资条**：本人历月实发（隐藏单位缴纳部分）
- **消息**：站内通知

界面遵循"仿钉钉蓝、零 emoji"风格，账号权限与数据范围完全由后端 RBAC 控制，前端按 `/me/overview` 返回的 `caps` 动态显示入口。

## 目录结构

```
miniprogram/
  app.js / app.json / app.wxss      全局配置与样式（tabBar 5 个：工作台/审批/报销/消息/我的）
  project.config.json               项目配置（appid 占位 touristappid，需替换）
  sitemap.json
  utils/api.js                       统一请求封装：自动带 Bearer Token、401 回登录、业务码判定、定位
  pages/
    login  index  approvals  expense  messages  mine
    attendance  leave(/form)  overtime(/form)  patch(/form)  expense(/form,/detail)  payslip  team
```

## 一、本地开发

1. 安装 **微信开发者工具**（稳定版）。
2. 「导入项目」→ 选择本 `miniprogram` 目录 → **AppID** 填你自己的小程序 AppID（没有可先用"测试号"体验，但测试号**不能**请求自定义域名）。
3. 打开后先改 `app.js` 里 `globalData.apiBase`（默认已是 `https://oa.fzant.com/api/v1`，生产可不改）。
4. 首次建议在工具「详情 → 本地设置」勾选 **不校验合法域名**，即可直接连线上 API 调试登录/打卡。

## 二、真机 / 上线前必做（关键）

微信对正式小程序强制校验请求域名。**必须在小程序后台配置**：

1. 登录 **微信公众平台**（小程序）→ 「开发管理 → 开发设置 → 服务器域名」。
2. 在 **request 合法域名** 中加入：`https://oa.fzant.com`
   - 前提：该域名已 **HTTPS** 且 **ICP 备案**（均已满足）。
3. 若用到 `wx.getLocation`：在「开发管理 → 接口设置」申请开通 **地理位置接口**（需说明用途，考勤打卡为合规场景）。
4. 「小程序信息」完善名称、图标、类目（建议"商业服务-企业管理/办公"）。

## 三、上传与提审

1. 开发者工具右上角 **上传** → 填版本号（如 1.0.0）与备注。
2. 公众平台「版本管理」→ 将上传版本 **提交审核**。
   - 审核前先用"体验版"真机自测：登录、打卡（授权定位）、提交报销、审批。
   - 审核注意：需能**正常登录体验**——请在提审备注里提供测试账号（或说明注册方式），否则可能因"无法体验功能"被拒。
3. 审核通过后「发布」，即正式上线。

> 说明：注册小程序主体、微信认证（企业，¥300/年）、点"提交审核/发布"这些动作**必须在你的小程序账号内操作**，我无法代办。代码、域名清单、提审要点已备齐。

## 四、账号与登录

小程序用与网页端相同的 **手机号 + 密码** 登录，token 存本地缓存（`oa_token`），有效期 30 天，过期自动回登录页。企业注册/开通仍在网页端 `https://oa.fzant.com/register` 完成（涉及企业主体信息，不适合放小程序内首次注册）。

## 五、后端接口一览（`/api/v1`）

| 能力 | 方法 |
|---|---|
| 登录/登出/我 | POST /login · POST /logout · GET /me |
| 首屏聚合 | GET /me/overview |
| 打卡 | POST /attendance/punch · GET /attendance/today · GET /attendance/month · GET /attendance/team |
| 请假 | GET/POST /leaves · POST /leaves/{id}/approve · /reject |
| 加班 | GET/POST /overtime · POST /overtime/{id}/approve · /reject |
| 补卡 | GET/POST /patches · POST /patches/{id}/approve · /reject |
| 审批 | GET /approvals/pending |
| 报销 | GET /expense/categories · GET /expense?scope= · POST /expense · GET /expense/{id} · /approve · /reject · /pay · /cancel · GET /expense/stats/month |
| 工资/消息 | GET /payslips · GET /messages |

统一返回 `{code,msg,data}`，`code=0` 成功；鉴权 `Authorization: Bearer <token>`。
