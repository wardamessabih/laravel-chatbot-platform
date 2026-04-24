@extends('layouts.master')

@section('title', 'المحادثات')

@section('content')
<div class="container-fluid py-4">
    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-comments"></i> المحادثات</h5>
                    <button class="btn btn-sm btn-primary" onclick="startNewChat()">
                        <i class="fas fa-plus"></i> جديد
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush" id="chatsList"></div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card chat-card">
                <div class="card-header" id="chatHeader">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0" id="chatTitle">اختر محادثة</h5>
                            <small class="text-muted" id="chatStatus"></small>
                        </div>
                        <div id="chatActions"></div>
                    </div>
                </div>
                
                <div class="card-body chat-messages" id="chatMessages">
                    <div class="text-center text-muted p-5">
                        <i class="fas fa-comments fa-3x mb-3"></i>
                        <p>اختر محادثة للبدء بالمراسلة</p>
                    </div>
                </div>

                <div class="card-footer">
                    <form id="messageForm" class="d-flex gap-2">
                        <input type="text" class="form-control" id="messageInput" placeholder="اكتب رسالتك..." disabled>
                        <button type="submit" class="btn btn-primary" id="sendBtn" disabled>
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="newChatModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">محادثة جديدة</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">اختر البوت</label>
                    <select class="form-select" id="botSelect"></select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-primary" onclick="createNewChat()">بدء المحادثة</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.chat-card {
    height: calc(100vh - 180px);
    display: flex;
    flex-direction: column;
}

.chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 20px;
}

.message {
    margin-bottom: 15px;
    max-width: 80%;
}

.message.user {
    margin-left: auto;
    text-align: right;
}

.message.bot, .message.agent {
    margin-right: auto;
}

.message .message-content {
    padding: 12px 16px;
    border-radius: 18px;
    display: inline-block;
}

.message.user .message-content {
    background: #667eea;
    color: white;
    border-bottom-right-radius: 4px;
}

.message.bot .message-content {
    background: #f0f0f0;
    color: #333;
    border-bottom-left-radius: 4px;
}

.message .message-time {
    font-size: 11px;
    color: #999;
    margin-top: 4px;
}

.message.user .message-time {
    text-align: left;
}

.message.agent .message-time {
    text-align: right;
}
</style>
@endpush

@push('scripts')
<script>
let currentChat = null;

async function loadChats() {
    try {
        const response = await apiCall('/chats?page=1');
        const chats = response.data || [];
        
        document.getElementById('chatsList').innerHTML = chats.map(chat => `
            <a href="#" class="list-group-item list-group-item-action chat-item ${currentChat?.id === chat.id ? 'active' : ''}" 
               onclick="selectChat(${chat.id})" data-id="${chat.id}">
                <div class="d-flex w-100 justify-content-between align-items-center">
                    <strong>${chat.bot?.name || 'بوت'}</strong>
                    <small>${formatTime(chat.last_message_at)}</small>
                </div>
                <small class="text-muted">${chat.channel} • ${chat.status}</small>
            </a>
        `).join('') || '<p class="p-3 text-muted">لا توجد محادثات</p>';

    } catch (error) {
        console.error(error);
    }
}

async function loadBotsForSelect() {
    try {
        const response = await apiCall('/bots');
        const bots = response.data || [];
        
        document.getElementById('botSelect').innerHTML = bots.map(bot => 
            `<option value="${bot.id}">${bot.name}</option>`
        ).join('');
    } catch (error) {
        console.error(error);
    }
}

function startNewChat() {
    loadBotsForSelect();
    new bootstrap.Modal(document.getElementById('newChatModal')).show();
}

async function createNewChat() {
    const botId = document.getElementById('botSelect').value;
    if (!botId) return;

    try {
        const response = await apiCall('/chats', 'POST', {
            bot_id: botId,
            channel: 'web'
        });

        if (response.chat?.id) {
            bootstrap.Modal.getInstance(document.getElementById('newChatModal')).hide();
            await selectChat(response.chat.id);
            loadChats();
        }
    } catch (error) {
        Swal.fire('خطأ', 'فشل بدء المحادثة', 'error');
    }
}

async function selectChat(chatId) {
    try {
        const response = await apiCall(`/chats/${chatId}`);
        currentChat = response;

        document.getElementById('chatTitle').textContent = response.bot?.name || 'بوت';
        document.getElementById('chatStatus').textContent = `الحالة: ${response.status} | القناة: ${response.channel}`;
        
        document.getElementById('chatActions').innerHTML = `
            ${response.status === 'active' ? 
                `<button class="btn btn-sm btn-warning" onclick="escalateChat(${response.id})">
                    <i class="fas fa-arrow-up"></i> تحويل
                </button>
                <button class="btn btn-sm btn-danger" onclick="closeChat(${response.id})">
                    <i class="fas fa-times"></i> إغلاق
                </button>` : ''}
            ${response.rating ? `<span class="badge bg-warning">⭐ ${response.rating}/5</span>` : ''}
        `;

        document.getElementById('messageInput').disabled = false;
        document.getElementById('sendBtn').disabled = false;

        await loadMessages(chatId);
        loadChats();

    } catch (error) {
        console.error(error);
    }
}

async function loadMessages(chatId) {
    try {
        const response = await apiCall(`/chats/${chatId}/messages`);
        const messages = response || [];
        
        document.getElementById('chatMessages').innerHTML = messages.map(msg => `
            <div class="message ${msg.sender_type}">
                <div class="message-content">${msg.content}</div>
                <div class="message-time">${new Date(msg.created_at).toLocaleTimeString('ar')}</div>
            </div>
        `).join('');

        document.getElementById('chatMessages').scrollTop = document.getElementById('chatMessages').scrollHeight;
    } catch (error) {
        console.error(error);
    }
}

document.getElementById('messageForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    if (!currentChat) return;

    const input = document.getElementById('messageInput');
    const content = input.value.trim();
    if (!content) return;

    input.value = '';

    try {
        await apiCall(`/chats/${currentChat.id}/message`, 'POST', {
            content: content,
            message_type: 'text'
        });

        await loadMessages(currentChat.id);
    } catch (error) {
        console.error(error);
    }
});

async function closeChat(chatId) {
    const result = await Swal.fire({
        title: 'إغلاق المحادثة',
        text: 'هل تريد إغلاق هذه المحادثة؟',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'نعم',
        cancelButtonText: 'لا'
    });

    if (result.isConfirmed) {
        try {
            await apiCall(`/chats/${chatId}/close`, 'POST');
            Swal.fire('تم', 'تم إغلاق المحادثة', 'success');
            currentChat = null;
            document.getElementById('chatMessages').innerHTML = `
                <div class="text-center text-muted p-5">
                    <i class="fas fa-comments fa-3x mb-3"></i>
                    <p>تم إغلاق المحادثة</p>
                </div>
            `;
            loadChats();
        } catch (error) {
            Swal.fire('خطأ', 'فشل إغلاق المحادثة', 'error');
        }
    }
}

async function escalateChat(chatId) {
    try {
        await apiCall(`/chats/${chatId}/escalate`, 'POST');
        Swal.fire('تم', 'تم تحويل المحادثة', 'success');
        selectChat(chatId);
    } catch (error) {
        Swal.fire('خطأ', 'فشل تحويل المحادثة', 'error');
    }
}

function formatTime(dateStr) {
    const date = new Date(dateStr);
    const now = new Date();
    const diff = now - date;
    
    if (diff < 60000) return 'الآن';
    if (diff < 3600000) return Math.floor(diff / 60000) + 'د';
    if (diff < 86400000) return Math.floor(diff / 3600000) + 'س';
    return date.toLocaleDateString('ar');
}

loadChats();
</script>
@endpush