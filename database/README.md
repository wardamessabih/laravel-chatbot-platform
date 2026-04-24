# Chatbot System - Database Documentation

## 📋 ملخص الجداول (Tables Summary)

| # | Table Name | الوصف |
|---|------------|-------|
| 1 | users | المستخدمين (أدمن، مستخدمين، وكلاء دعم) |
| 2 | bots | الـ Chatbots (دعم multiple bots) |
| 3 | chats | المحادثات/الحوارات |
| 4 | messages | الرسائل داخل كل محادثة |
| 5 | intents | الردود الجاهزة والـ FAQ |
| 6 | entities | الكيانات المستخرجة من الرسائل |
| 7 | entity_extractions | القيم المستخرجة الفعلية |
| 8 | conversation_contexts | سياق المحادثة (للـ AI) |
| 9 | chatbot_logs | سجلات النظام |
| 10 | api_keys | مفاتيح API للتكامل |
| 11 | webhooks | الـ Webhooks للاستدعاءات |
| 12 | analytics | التحليلات والإحصائيات |

---

## 📊 تفاصيل الجداول

### 1. users
جدول المستخدمين الأساسي يدعم نظام الأدوار (Admin, User, Agent).
- **العلاقات:** One-to-Many مع chats, messages, bots, api_keys
- **الملاحظات:** يدعم soft delete, timestamps

### 2. bots
يدعم نظام multi-bot - كل bot يمكن أن يكون有不同的 شخصية.
- **العلاقات:** Many-to-One مع users, One-to-Many مع chats, intents, entities
- **الملاحظات:** إعدادات JSON مرنة

### 3. chats
يمثل محادثة واحدة بين مستخدم وبوت.
- **العلاقات:** Many-to-One مع bots, users; One-to-Many مع messages
- **الملاحظات:** يدعم session_id, status, channel

### 4. messages
كل رسالة في المحادثة.
- **العلاقات:** Many-to-One مع chats, users, intents
- **الملاحظات:** يدعم多种 message types, confidence score

### 5. intents
الردود الجاهزة والـ FAQ مع training phrases.
- **العلاقات:** Many-to-One مع bots, self-referential (parent_id, fallback)
- **الملاحظات:** JSON للتدريب, دعم buttons/carousel

### 6. entities
تعريف الكيانات (مثل: تاريخ، وقت، اسم منتج).
- **العلاقات:** Many-to-One مع bots
- **الملاحظات:** يدعم regex و enum values

### 7. entity_extractions
القيم الفعلية المستخرجة من الرسائل.
- **العلاقات:** Many-to-One مع messages, entities

### 8. conversation_contexts
تخزين سياق المحادثة للـ AI (slot filling).
- **العلاقات:** Many-to-One مع chats
- **الملاحظات:** TTL/expires_at للدعم

### 9. chatbot_logs
سجلات النظام للمراقبة والتصحيح.
- **الملاحظات:** JSON metadata, index على level + created_at

### 10. api_keys
مفاتيح API للتكامل مع أنظمة خارجية.
- **العلاقات:** Many-to-One مع bots, users

### 11. webhooks
استدعاءات HTTP عند أحداث معينة.
- **العلاقات:** Many-to-One مع bots, users

### 12. analytics
تخزين الإحصائيات المجمعة.
- **الملاحظات:** Unique key على date/hour/metric

---

## 🔗 ERD (العلاقات)

```
┌─────────────┐       ┌─────────────┐       ┌─────────────┐
│    users    │       │    bots     │       │    chats    │
├─────────────┤       ├─────────────┤       ├─────────────┤
│ PK id       │       │ PK id       │       │ PK id       │
│ username    │       │ name        │◄──────│ FK bot_id   │
│ email       │       │ slug        │       │ FK user_id  │
│ password    │       │ FK created_ │       │ session_id  │
│ role        │       │   by        │       │ status      │
└──────┬──────┘       └──────┬──────┘       └──────┬──────┘
       │                    │                    │
       │                    │                    │
       ▼                    ▼                    ▼
┌─────────────────────────────────────────────────────────┐
│                      messages                           │
├─────────────────────────────────────────────────────────┤
│ PK id                                                   │
│ FK chat_id                                              │
│ FK sender_id (users.id)                                 │
│ FK intent_id                                            │
│ sender_type (user|bot|agent|system)                     │
│ message_type, content, metadata, confidence_score      │
└─────────────────────────────────────────────────────────┘
       │
       ▼
┌─────────────────────────────────────────────────────────┐
│              entity_extractions                         │
├─────────────────────────────────────────────────────────┤
│ PK id                                                   │
│ FK message_id                                           │
│ FK entity_id                                            │
│ value, confidence_score                                 │
└─────────────────────────────────────────────────────────┘
       │
       ▼
┌─────────────┐
│  entities   │
├─────────────┤
│ PK id       │
│ FK bot_id   │
│ name, slug  │
│ type, regex │
└─────────────┘

┌─────────────┐       ┌──────────────────────┐
│ intents     │       │ conversation_contexts│
├─────────────┤       ├──────────────────────┤
│ PK id       │       │ PK id                │
│ FK bot_id   │       │ FK chat_id           │
│ name, slug  │       │ context_key          │
│ training_   │       │ context_value (JSON) │
│   phrases   │       │ expires_at           │
│ response    │       └──────────────────────┘
│ fallback_   │
│   intent_id │
└─────────────┘
```

---

## 🔑 المفاتيح والتصميم

### المفاتيح الأساسية:
- **Primary Keys:** كل جدول له `id` بـ INT/BIGINT UNSIGNED AUTO_INCREMENT
- **Foreign Keys:** جميع العلاقات proper constraints مع ON DELETE
- **Unique Keys:** usernames, emails, bot slugs, API key hashes

### الفهارس (Indexes):
- مفاتيح خارجية تلقائياً
- soft delete (`deleted_at`) مع index
- timestamps للـ queries الشائعة

### التصميم:
- **3NF:** لا transitive dependencies
- **Soft Delete:** عمود `deleted_at` مع WHERE clause
- **JSON:** للتبيانات المرنة (settings, metadata, training_phrases)
- **Timestamps:** created_at, updated_at (with ON UPDATE)