# Chatbot System Architecture

## 🏗️ النظام المقترح (Proposed Architecture)

```
┌─────────────────────────────────────────────────────────────────────┐
│                         CLIENTS                                     │
│  (Web, WhatsApp, Telegram, Facebook, Mobile App, API)              │
└──────────────────────────────┬──────────────────────────────────────┘
                               │
                               ▼
┌─────────────────────────────────────────────────────────────────────┐
│                        LOAD BALANCER                                │
│                         (Nginx)                                     │
└──────────────────────────────┬──────────────────────────────────────┘
                               │
                               ▼
┌─────────────────────────────────────────────────────────────────────┐
│                       API GATEWAY / REST API                        │
│                   (Node.js + Express / Laravel)                     │
│  ┌─────────────┐  ┌──────────────┐  ┌──────────────┐               │
│  │ Auth (JWT)  │  │ Rate Limiter │  │ Webhooks     │               │
│  └─────────────┘  └──────────────┘  └──────────────┘               │
└──────────────────────────────┬──────────────────────────────────────┘
                               │
        ┌──────────────────────┼──────────────────────┐
        ▼                      ▼                      ▼
┌───────────────┐    ┌─────────────────┐    ┌─────────────────┐
│ Chatbot Logic │    │  Admin Panel    │    │  Analytics      │
│ (Core Engine) │    │  (Management)   │    │  Service        │
├───────────────┤    ├─────────────────┤    ├─────────────────┤
│ Intent Parser │    │ - Bot Builder   │    │ - Metrics       │
│ NLP Engine    │    │ - Intent Editor │    │ - Reports       │
│ Response Gen  │    │ - User Mgmt     │    │ - Export        │
│ Context Mgmt  │    │ - Analytics     │    └─────────────────┘
└───────┬───────┘    └─────────────────┘
        │
        ▼
┌─────────────────────────────────────────────────────────────────────┐
│                      MESSAGE QUEUE (Redis)                          │
│         (Async processing, webhooks, notifications)                │
└──────────────────────────────┬──────────────────────────────────────┘
                               │
                               ▼
┌─────────────────────────────────────────────────────────────────────┐
│                         DATABASE (MySQL)                            │
│   users, bots, chats, messages, intents, entities, analytics...    │
└─────────────────────────────────────────────────────────────────────┘
```

---

## 📦 الهيكل التقني

### Backend Options:

#### Option A: Node.js (Recommended for real-time)
```
Stack:
├── Express.js / Fastify
├── Socket.io (real-time)
├── MySQL2 / Sequelize / Prisma
├── Redis (cache + queue)
└── JWT + Bcrypt
```

#### Option B: Laravel
```
Stack:
├── Laravel 10+
├── Laravel WebSockets / Pusher
├── MySQL + Eloquent
├── Redis
└── Laravel Sanctum
```

### Server Requirements:
- **Web Server:** Nginx
- **Database:** MySQL 8.0+
- **Cache:** Redis
- **Queue:** BullMQ / Laravel Queue

---

## 🔌 API Endpoints المقترحة

### Authentication
| Method | Endpoint | الوصف |
|--------|----------|-------|
| POST | /api/auth/register | تسجيل مستخدم جديد |
| POST | /api/auth/login | تسجيل دخول |
| POST | /api/auth/refresh | تجديد التوكن |
| POST | /api/auth/logout | تسجيل خروج |

### Chat (المحادثة)
| Method | Endpoint | الوصف |
|--------|----------|-------|
| POST | /api/chats/start | بدء محادثة جديدة |
| GET | /api/chats | قائمة المحادثات |
| GET | /api/chats/{id} | تفاصيل محادثة |
| POST | /api/chats/{id}/message | إرسال رسالة |
| GET | /api/chats/{id}/messages | سجل الرسائل |
| POST | /api/chats/{id}/close | إغلاق المحادثة |
| POST | /api/chats/{id}/rate | تقييم المحادثة |

### Bot Management
| Method | Endpoint | الوصف |
|--------|----------|-------|
| GET | /api/bots | قائمة الـ bots |
| POST | /api/bots | إنشاء bot جديد |
| GET | /api/bots/{id} | تفاصيل الـ bot |
| PUT | /api/bots/{id} | تحديث الـ bot |
| DELETE | /api/bots/{id} | حذف الـ bot |

### Intents & Responses
| Method | Endpoint | الوصف |
|--------|----------|-------|
| GET | /api/bots/{id}/intents | قائمة الـ intents |
| POST | /api/bots/{id}/intents | إضافة intent |
| GET | /api/intents/{id} | تفاصيل intent |
| PUT | /api/intents/{id} | تحديث intent |
| DELETE | /api/intents/{id} | حذف intent |
| POST | /api/intents/{id}/train | تدريب الـ intent |

### Users (Admin)
| Method | Endpoint | الوصف |
|--------|----------|-------|
| GET | /api/users | قائمة المستخدمين |
| POST | /api/users | إضافة مستخدم |
| PUT | /api/users/{id} | تحديث مستخدم |
| DELETE | /api/users/{id} | حذف مستخدم |

### Webhooks & API Keys
| Method | Endpoint | الوصف |
|--------|----------|-------|
| GET | /api/bots/{id}/webhooks | قائمة الـ webhooks |
| POST | /api/bots/{id}/webhooks | إضافة webhook |
| GET | /api/bots/{id}/keys | قائمة مفاتيح API |
| POST | /api/bots/{id}/keys | إنشاء مفتاح API |

### Analytics
| Method | Endpoint | الوصف |
|--------|----------|-------|
| GET | /api/analytics/overview | نظرة عامة |
| GET | /api/analytics/messages | إحصائيات الرسائل |
| GET | /api/analytics/users | إحصائيات المستخدمين |
| GET | /api/analytics/export | تصدير البيانات |

---

## 🤖 Chatbot Logic (Flow)

```
┌──────────────┐     ┌──────────────┐     ┌──────────────┐
│ User Message │────►│  Preprocess  │────►│  NLP Engine  │
└──────────────┘     └──────────────┘     └──────┬───────┘
                                                  │
                    ┌─────────────────────────────┼─────────────────────────────┐
                    ▼                             ▼                             ▼
           ┌──────────────┐              ┌──────────────┐              ┌──────────────┐
           │ Intent Match │              │ Entity Extract│             │ Context Check│
           └──────┬───────┘              └──────┬───────┘              └──────┬───────┘
                  │                             │                             │
                  ▼                             ▼                             ▼
           ┌──────────────┐              ┌──────────────┐              ┌──────────────┐
           │ Found Intent │              │ Extract Data │              │ Load Context │
           └──────┬───────┘              └──────────────┘              └──────┬───────┘
                  │                                                              │
                  └────────────────────────────┬───────────────────────────────┘
                                               ▼
                                      ┌──────────────┐
                                      │ Generate Resp│
                                      └──────┬───────┘
                                             │
                          ┌──────────────────┼──────────────────┐
                          ▼                  ▼                  ▼
                   ┌────────────┐     ┌────────────┐     ┌────────────┐
                   │ Text Reply │     │  Buttons   │     │  Custom    │
                   └────────────┘     └────────────┘     └────────────┘
                          │                  │                  │
                          └──────────────────┼──────────────────┘
                                             ▼
                                      ┌──────────────┐
                                      │ Save Message │
                                      │ + Update Chat│
                                      └──────────────┘
                                             │
                                             ▼
                                      ┌──────────────┐
                                      │  Send to API │
                                      │ + Webhooks   │
                                      └──────────────┘
```

---

## 🚀 خطوات التطوير (Development Steps)

### Phase 1: قاعدة البيانات + API الأساسي
1. إنشاء قاعدة البيانات والجداول
2. نظام المستخدمين + المصادقة
3. إدارة الـ Bots
4. الـ Intents والـ Responses

### Phase 2: محرك المحادثة
1. نظام المحادثات والرسائل
2. مطابقة الـ Intents (simple matching)
3. حفظ سياق المحادثة
4. دعم Channels متعددة

### Phase 3: ميزات متقدمة
1. تكامل مع OpenAI API
2. استخراج الكيانات (NER)
3. Webhooks + API Keys
4. Analytics Dashboard

### Phase 4: Production
1. تحسين الأداء (caching)
2. Rate limiting
3. Logs & Monitoring
4. Dockerize

---

## 📝 ملاحظات مهمة

1. **Soft Delete:** استخدم Scope في Eloquent/Prisma للـ soft delete
2. **Pagination:** دائماً paginate النتائج
3. **Rate Limiting:** مهم للـ API public
4. **Webhooks:** استخدم queue للـ async processing
5. **Analytics:** aggregation شهري/يومي لتقليل الـ queries

---

## ✅ جاهز للإنتاج؟

- [x] 3NF Database Schema
- [x] Multi-user support
- [x] Multi-bot support  
- [x] Soft delete
- [x] Timestamps
- [x] Scalable (multi-bot, multi-channel)
- [x] Ready for AI integration

هل تريد أن أكمل بكتابة API كامل (Node.js/Laravel) أو تكامل OpenAI؟