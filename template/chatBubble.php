<?php
require_once __DIR__ . '/../helper/chatbot_settings.php';
$chatbotSettings = chatbot_load_settings();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$chatbotHistoryCsrf = '';
if (!empty($_SESSION['user_id'])) {
    if (empty($_SESSION['chatbot_history_csrf'])) {
        $_SESSION['chatbot_history_csrf'] = bin2hex(random_bytes(32));
    }
    $chatbotHistoryCsrf = $_SESSION['chatbot_history_csrf'];
}
?>
<?php /* Chat bubble UI using Tailwind CSS */ ?>
<style>
    #chatWindow {
        width: min(390px, calc(100vw - 32px));
        height: min(640px, calc(100vh - 112px));
        height: min(640px, calc(100dvh - 112px));
        max-height: none;
        right: 16px;
        bottom: 84px;
        border: 1px solid rgb(71 85 105 / 0.7);
    }
    #chatWindow.chat-expanded {
        width: calc(100vw - 32px);
        height: calc(100vh - 32px);
        height: calc(100dvh - 32px);
        max-height: none;
        right: 16px;
        bottom: 16px;
        border-radius: 16px;
    }
    #chatMessages {
        scrollbar-width: thin;
        scrollbar-color: #475569 transparent;
    }
    #chatMessages::-webkit-scrollbar {
        width: 6px;
    }
    #chatMessages::-webkit-scrollbar-thumb {
        background: #475569;
        border-radius: 999px;
    }
    @media (max-width: 480px) {
        #chatWindow {
            right: 12px;
            bottom: 76px;
            width: calc(100vw - 24px);
            height: min(620px, calc(100vh - 96px));
            height: min(620px, calc(100dvh - 96px));
        }
        #chatWindow.chat-expanded {
            right: 8px;
            bottom: 8px;
            width: calc(100vw - 16px);
            height: calc(100vh - 16px);
            height: calc(100dvh - 16px);
        }
    }
</style>

<div id="chatLauncher" class="fixed right-4 bottom-4 z-50 flex items-end gap-3 touch-none cursor-grab" style="touch-action:none;">
    <button id="openChatBtn" type="button" class="flex h-12 w-12 items-center justify-center rounded-full bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-lg shadow-indigo-950/30 transition hover:scale-105 focus:outline-none focus:ring-2 focus:ring-indigo-300 focus:ring-offset-2 focus:ring-offset-slate-950" title="Chat tư vấn" aria-label="Mở chat" aria-controls="chatWindow" aria-expanded="false">
        <i class="fas fa-robot text-lg" aria-hidden="true"></i>
    </button>
    <a id="openZaloBtn" class="flex h-12 w-12 items-center justify-center overflow-hidden rounded-xl bg-white shadow-lg transition hover:scale-105 focus:outline-none focus:ring-2 focus:ring-blue-400" href="https://zalo.me/0917337576" target="_blank" rel="noopener noreferrer" title="Chat qua Zalo" aria-label="Chat qua Zalo">
        <img src="https://upload.wikimedia.org/wikipedia/commons/9/91/Icon_of_Zalo.svg" alt="" class="h-full w-full">
    </a>
</div>

<section id="chatWindow" class="hidden fixed z-50 flex flex-col overflow-hidden rounded-2xl bg-slate-950 font-sans text-slate-100 shadow-2xl shadow-slate-950/50" role="dialog" aria-labelledby="chatTitle" aria-hidden="true">
    <header id="chatHeader" class="shrink-0 space-y-3 bg-gradient-to-br from-indigo-700 via-indigo-700 to-violet-700 px-4 py-3 text-white" style="touch-action:none; cursor:grab;">
        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-white/10 text-indigo-100 ring-1 ring-white/15" aria-hidden="true"><i class="fas fa-robot"></i></span>
            <div class="min-w-0 flex-1">
                <h2 id="chatTitle" class="truncate text-sm font-semibold leading-5">Trợ lý mua hàng</h2>
                <p class="truncate text-xs text-indigo-100/90">Gợi ý & hỗ trợ chọn sản phẩm</p>
            </div>
            <button id="toggleSizeBtn" type="button" class="flex h-9 w-9 items-center justify-center rounded-lg text-white/90 transition hover:bg-white/10 hover:text-white focus:outline-none focus:ring-2 focus:ring-white/60" title="Phóng to khung chat" aria-pressed="false" aria-label="Phóng to khung chat">
                <i class="fas fa-expand-alt" aria-hidden="true"></i>
            </button>
            <button id="closeChatBtn" type="button" class="flex h-9 w-9 items-center justify-center rounded-lg text-white/90 transition hover:bg-white/10 hover:text-white focus:outline-none focus:ring-2 focus:ring-white/60" aria-label="Đóng cửa sổ chat">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
        </div>
        <div class="flex items-center justify-between gap-3">
            <div id="chatTabs" class="flex rounded-lg bg-black/15 p-1" role="tablist" aria-label="Nội dung trò chuyện">
                <button id="tabChat" type="button" role="tab" aria-controls="chatMessages" aria-selected="true" class="rounded-md bg-white/15 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-white/20">Trò chuyện</button>
                <button id="tabHistory" type="button" role="tab" aria-controls="chatHistory" aria-selected="false" class="rounded-md px-3 py-1.5 text-xs font-medium text-indigo-100 transition hover:bg-white/10 hover:text-white">Lịch sử</button>
            </div>
            <button id="newChatBtn" type="button" class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-indigo-50 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/60" title="Cuộc trò chuyện mới" aria-label="Cuộc trò chuyện mới">
                <i class="fas fa-plus" aria-hidden="true"></i>
                <span>Chat mới</span>
            </button>
        </div>
    </header>
    <div id="chatMessages" class="min-h-0 flex-1 overflow-y-auto bg-slate-950 p-4" role="log" aria-live="polite" aria-relevant="additions text" tabindex="0">
        <div data-chat-welcome class="flex h-full flex-col items-center justify-center px-3 py-6 text-center">
            <span class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-500/15 text-2xl text-indigo-300 ring-1 ring-indigo-400/20" aria-hidden="true"><i class="fas fa-wand-magic-sparkles"></i></span>
            <p class="text-sm font-semibold text-slate-100">Xin chào! Mình có thể giúp gì?</p>
            <p class="mt-2 max-w-xs text-xs leading-5 text-slate-400">Hãy hỏi mình để được tư vấn và tìm sản phẩm phù hợp.</p>
        </div>
    </div>
    <div id="chatHistory" class="hidden min-h-0 flex-1 overflow-y-auto bg-slate-950 p-4" role="tabpanel" aria-labelledby="tabHistory"></div>
    <div class="composer shrink-0 border-t border-slate-800 bg-slate-900 p-3">
        <div class="flex items-center gap-2 rounded-xl border border-slate-700 bg-slate-800 p-1.5 transition focus-within:border-indigo-400 focus-within:ring-2 focus-within:ring-indigo-500/20">
            <input id="chatInput" type="text" class="min-w-0 flex-1 bg-transparent px-2 py-2 text-sm text-slate-100 outline-none placeholder:text-slate-500" placeholder="Nhập câu hỏi của bạn..." aria-label="Nhập câu hỏi" autocomplete="off">
            <button id="chatSendBtn" type="button" class="inline-flex h-10 flex-shrink-0 items-center gap-2 rounded-lg bg-indigo-500 px-3 text-sm font-medium text-white transition hover:bg-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-300 disabled:cursor-not-allowed disabled:opacity-50" aria-label="Gửi tin nhắn">
                <span>Gửi</span>
                <i class="fas fa-paper-plane text-xs" aria-hidden="true"></i>
            </button>
        </div>
        <p class="mt-2 text-center text-[11px] text-slate-500"><i class="fas fa-shield-alt mr-1" aria-hidden="true"></i>Thông tin chỉ mang tính gợi ý.</p>
    </div>
</section>

<script>
window.CHATBOT_API_URL = <?= json_encode($chatbotSettings['chat_api_url'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
if (window.location.hostname.endsWith('.trycloudflare.com')) {
    window.CHATBOT_API_URL = new URL('/api/chat', window.location.origin).href;
}
window.CHATBOT_HISTORY_URL = '/sell-shop-SPU/chatbot/get_history.php';
window.CHATBOT_HISTORY_SAVE_URL = '/sell-shop-SPU/chatbot/save_history.php';
window.CHATBOT_HISTORY_CSRF = <?= json_encode($chatbotHistoryCsrf, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
window.CURRENT_USER_ID = <?php echo isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0; ?>;

const openBtn = document.getElementById('openChatBtn');
const closeBtn = document.getElementById('closeChatBtn');
const chatWindow = document.getElementById('chatWindow');
const chatMessages = document.getElementById('chatMessages');
const chatHistory = document.getElementById('chatHistory');
const chatWelcomeMarkup = chatMessages.innerHTML;
const chatInput = document.getElementById('chatInput');
const chatSendBtn = document.getElementById('chatSendBtn');
const tabChat = document.getElementById('tabChat');
const tabHistory = document.getElementById('tabHistory');
const newChatBtn = document.getElementById('newChatBtn');
const toggleSizeBtn = document.getElementById('toggleSizeBtn');
const composerEl = document.querySelector('.composer');

function createChatSessionId(){
    const bytes = new Uint8Array(12);
    window.crypto.getRandomValues(bytes);
    return Array.from(bytes).map(value => value.toString(16).padStart(2, '0')).join('');
}

openBtn.addEventListener('click', ()=>{
    chatWindow.classList.remove('hidden');
    chatWindow.setAttribute('aria-hidden','false');
    openBtn.setAttribute('aria-expanded','true');
    chatInput.focus();
});
closeBtn.addEventListener('click', ()=>{
    chatWindow.classList.add('hidden');
    chatWindow.setAttribute('aria-hidden','true');
    openBtn.setAttribute('aria-expanded','false');
    openBtn.focus();
});

if (toggleSizeBtn){
    toggleSizeBtn.addEventListener('click', ()=>{
        const expanded = chatWindow.classList.toggle('chat-expanded');
        toggleSizeBtn.setAttribute('aria-pressed', expanded ? 'true' : 'false');
        toggleSizeBtn.setAttribute('aria-label', expanded ? 'Thu nhỏ khung chat' : 'Phóng to khung chat');
        toggleSizeBtn.setAttribute('title', expanded ? 'Thu nhỏ khung chat' : 'Phóng to khung chat');
        const icon = toggleSizeBtn.querySelector('i');
        if (icon){
            icon.classList.toggle('fa-expand-alt', !expanded);
            icon.classList.toggle('fa-compress-alt', expanded);
        }
    });
}

// Draggable behavior for launcher and chat window (pointer events)
function makeDraggable(containerEl, handleEl, opts){
    opts = opts || {};
    let dragging = false;
    let potential = false;
    let interactive = false;
    let startX=0, startY=0, startLeft=0, startTop=0;
    let pointerId = null;

    function startDragging(e){
        dragging = true;
        try{ handleEl.setPointerCapture(pointerId || e.pointerId); }catch(_){}
        const rect = containerEl.getBoundingClientRect();
        containerEl.style.right = 'auto';
        containerEl.style.bottom = 'auto';
        containerEl.style.left = rect.left + 'px';
        containerEl.style.top = rect.top + 'px';
        startLeft = rect.left; startTop = rect.top;
        containerEl.style.cursor = 'grabbing';
        handleEl.style.cursor = 'grabbing';
    }

    function onPointerDown(e){
        if (e.pointerType === 'mouse' && e.button !== 0) return;
        pointerId = e.pointerId;
        potential = true;
        interactive = false;
        try{ if (e.target && e.target.closest && e.target.closest('button, a, input, textarea, select, label')) interactive = true; }catch(err){}
        startX = e.clientX; startY = e.clientY;
        const rect = containerEl.getBoundingClientRect();
        startLeft = rect.left; startTop = rect.top;
    }

    function onPointerMove(e){
        if (!potential && !dragging) return;
        const dx = e.clientX - startX;
        const dy = e.clientY - startY;
        if (!dragging){
            if (interactive){
                if (Math.hypot(dx,dy) > 6){
                    startDragging(e);
                } else return;
            } else {
                startDragging(e);
            }
        }
        // now dragging
        e.preventDefault();
        let nx = startLeft + dx;
        let ny = startTop + dy;
        const vw = Math.max(document.documentElement.clientWidth, window.innerWidth || 0);
        const vh = Math.max(document.documentElement.clientHeight, window.innerHeight || 0);
        const w = containerEl.offsetWidth; const h = containerEl.offsetHeight;
        nx = Math.min(Math.max(6, nx), vw - w - 6);
        ny = Math.min(Math.max(6, ny), vh - h - 6);
        containerEl.style.left = nx + 'px';
        containerEl.style.top = ny + 'px';
    }

    function onPointerUp(e){
        potential = false;
        if (!dragging) return;
        dragging = false;
        try{ handleEl.releasePointerCapture(pointerId || e.pointerId); }catch(_){}
        containerEl.style.cursor = '';
        handleEl.style.cursor = '';
        if (opts.persistKey){
            localStorage.setItem(opts.persistKey, JSON.stringify({ left: containerEl.style.left, top: containerEl.style.top }));
        }
    }

    handleEl.addEventListener('pointerdown', onPointerDown);
    window.addEventListener('pointermove', onPointerMove);
    window.addEventListener('pointerup', onPointerUp);

    // restore persisted position
    if (opts.persistKey){
        try{
            const raw = localStorage.getItem(opts.persistKey);
            if (raw){
                const pos = JSON.parse(raw);
                if (pos.left) containerEl.style.left = pos.left;
                if (pos.top) containerEl.style.top = pos.top;
                containerEl.style.right = 'auto'; containerEl.style.bottom = 'auto';
            }
        }catch(e){/* ignore */}
    }
}

// attach draggable: launcher (drag whole launcher) and chatWindow (drag by header)
const chatLauncher = document.getElementById('chatLauncher');
if (chatLauncher){
    makeDraggable(chatLauncher, chatLauncher, { persistKey: 'chat.launcher.pos' });
}
if (chatWindow){
    const chatHeader = document.getElementById('chatHeader');
    if (chatHeader) makeDraggable(chatWindow, chatHeader, { persistKey: 'chat.window.pos' });
}

function setActiveTab(t){
    const showHistory = t === 'history';
    tabHistory.setAttribute('aria-selected', showHistory ? 'true' : 'false');
    tabChat.setAttribute('aria-selected', showHistory ? 'false' : 'true');
    tabHistory.classList.toggle('bg-white/15', showHistory);
    tabHistory.classList.toggle('text-white', showHistory);
    tabHistory.classList.toggle('text-indigo-100', !showHistory);
    tabChat.classList.toggle('bg-white/15', !showHistory);
    tabChat.classList.toggle('text-white', !showHistory);
    tabChat.classList.toggle('text-indigo-100', showHistory);
    chatMessages.classList.toggle('hidden', showHistory);
    chatHistory.classList.toggle('hidden', !showHistory);
    if (showHistory){
        composerEl.classList.add('hidden');
        loadHistory(true);
    } else {
        composerEl.classList.remove('hidden');
    }
}

tabHistory.addEventListener('click', ()=> setActiveTab('history'));
tabChat.addEventListener('click', ()=> setActiveTab('chat'));

newChatBtn.addEventListener('click', ()=>{
    window.CHAT_SESSION_ID = createChatSessionId();
    chatMessages.innerHTML = chatWelcomeMarkup;
    setActiveTab('chat');
    chatInput.focus();
});

function escapeHtml(s){
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

function linkify(text){
    return text.replace(/(https?:\/\/[^\s]+)/g, (m)=>`<a href="${m}" target="_blank" rel="noopener noreferrer" class="underline text-sky-300 hover:text-sky-200">${m}</a>`);
}

function renderInlineMarkup(text){
    let out = text
        .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
        .replace(/(^|[^*])\*([^*\n]+)\*(?!\*)/g, '$1<em>$2</em>')
        .replace(/\s*(?:\|\s*)+/g, ' <span class="mx-1 text-slate-500" aria-hidden="true">&middot;</span> ');
    return linkify(out);
}

function renderReplyAsHTML(text){
    if (!text) return '';
    const lines = escapeHtml(text).split(/\r?\n/);
    const blocks = [];
    let listItems = [];

    function flushList(){
        if (!listItems.length) return;
        blocks.push(`<ul class="my-2 list-disc space-y-1 pl-5">${listItems.map(item => `<li>${renderInlineMarkup(item)}</li>`).join('')}</ul>`);
        listItems = [];
    }

    for (const line of lines){
        const item = line.match(/^\s*[-*]\s+(.+)$/);
        if (item){
            listItems.push(item[1]);
        } else {
            flushList();
            if (line.trim()) blocks.push(`<p class="my-1">${renderInlineMarkup(line)}</p>`);
        }
    }
    flushList();
    return blocks.join('');
}

function appendMessage(who, text, target = chatMessages){
    const div = document.createElement('div');
    div.className = 'flex gap-2 mb-3 ' + (who==='user' ? 'justify-end items-end' : 'justify-start items-start');
    const avatar = document.createElement('div');
    avatar.className = 'flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full text-xs';
    avatar.setAttribute('aria-hidden', 'true');
    const bubble = document.createElement('div'); bubble.className = 'px-3 py-2 rounded-xl max-w-[78%] text-sm';

    if (who === 'user'){
        avatar.style.background = 'linear-gradient(90deg,#4f46e5,#6366f1)';
        avatar.innerHTML = '<i class="fas fa-user text-white"></i>';
        bubble.classList.add('bg-gradient-to-r','from-indigo-600','to-indigo-500','text-white','rounded-br-sm');
        bubble.textContent = text;
    } else {
        avatar.classList.add('bg-indigo-500/15', 'text-indigo-300', 'ring-1', 'ring-indigo-400/20');
        avatar.innerHTML = '<i class="fas fa-robot"></i>';
        bubble.classList.add('bg-slate-800','text-slate-100','ring','ring-slate-700');
        bubble.innerHTML = renderReplyAsHTML(text);
    }

    div.appendChild(avatar);
    div.appendChild(bubble);
    target.appendChild(div);
    target.scrollTop = target.scrollHeight;
    return div;
}

let _loadingHistory = false;

function showHistoryMessage(message){
    const notice = document.createElement('p');
    notice.className = 'rounded-xl border border-slate-800 bg-slate-900 p-4 text-sm text-slate-400';
    notice.textContent = message;
    chatHistory.replaceChildren(notice);
}

function renderHistorySessions(sessions){
    chatHistory.replaceChildren();
    if (!sessions.length){
        showHistoryMessage('Chưa có phiên chat nào được lưu.');
        return;
    }

    const list = document.createElement('div');
    list.className = 'space-y-2';
    for (const session of sessions){
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'flex w-full items-center justify-between gap-3 rounded-xl border border-slate-800 bg-slate-900 p-4 text-left transition hover:border-indigo-500/60 hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-400';

        const details = document.createElement('span');
        details.className = 'min-w-0 flex-1';
        const title = document.createElement('span');
        title.className = 'block truncate text-sm font-medium text-slate-100';
        title.textContent = session.title || 'Cuộc trò chuyện';
        const metadata = document.createElement('span');
        metadata.className = 'mt-1 block text-xs text-slate-400';
        const rawDate = String(session.updated_at || '');
        const parsedDate = new Date(rawDate.replace(' ', 'T') + 'Z');
        const dateLabel = Number.isNaN(parsedDate.getTime())
            ? rawDate
            : parsedDate.toLocaleString('vi-VN');
        metadata.textContent = `${Number(session.message_count) || 0} tin nhắn · ${dateLabel}`;
        details.append(title, metadata);

        const icon = document.createElement('i');
        icon.className = 'fas fa-chevron-right flex-shrink-0 text-xs text-slate-500';
        icon.setAttribute('aria-hidden', 'true');
        button.append(details, icon);
        button.addEventListener('click', () => loadHistorySession(session.session_id));
        list.appendChild(button);
    }
    chatHistory.appendChild(list);
}

async function loadHistorySession(sessionId){
    if (_loadingHistory) return;
    _loadingHistory = true;
    tabHistory.disabled = true;

    const backButton = document.createElement('button');
    backButton.type = 'button';
    backButton.className = 'mb-4 inline-flex items-center gap-2 rounded-lg px-2 py-1 text-sm text-indigo-300 transition hover:bg-slate-800 hover:text-indigo-200 focus:outline-none focus:ring-2 focus:ring-indigo-400';
    backButton.innerHTML = '<i class="fas fa-arrow-left" aria-hidden="true"></i><span>Danh sách phiên chat</span>';
    backButton.addEventListener('click', loadHistory);

    const messageList = document.createElement('div');
    chatHistory.replaceChildren(backButton, messageList);
    try{
        const url = `${window.CHATBOT_HISTORY_URL}?session_id=${encodeURIComponent(sessionId)}`;
        const response = await fetch(url, { credentials: 'same-origin' });
        if (response.status === 401){
            showHistoryMessage('Vui lòng đăng nhập để xem lịch sử chat.');
            return;
        }
        if (!response.ok) throw new Error(`History API returned HTTP ${response.status}`);

        const data = await response.json();
        const messages = Array.isArray(data.messages) ? data.messages : [];
        if (!messages.length){
            const empty = document.createElement('p');
            empty.className = 'text-sm text-slate-400';
            empty.textContent = 'Phiên chat này chưa có tin nhắn.';
            messageList.appendChild(empty);
        }
        for (const message of messages){
            appendMessage(message.role === 'user' ? 'user' : 'bot', message.message || '', messageList);
        }
    } catch (error){
        console.warn('Could not load chat session.', error);
        showHistoryMessage('Không thể tải phiên chat. Vui lòng thử lại.');
    } finally {
        _loadingHistory = false;
        tabHistory.disabled = false;
    }
}

async function loadHistory(){
    if (_loadingHistory) return;
    _loadingHistory = true;
    tabHistory.disabled = true;
    try{
        const r = await fetch(window.CHATBOT_HISTORY_URL, { credentials: 'same-origin' });
        if (r.status === 401) {
            showHistoryMessage('Vui lòng đăng nhập để xem lịch sử chat.');
            return;
        }
        if (!r.ok) {
            throw new Error(`History API returned HTTP ${r.status}`);
        }
        const data = await r.json();
        renderHistorySessions(Array.isArray(data.sessions) ? data.sessions : []);
    } catch(error){
        console.warn('Could not load chat history.', error);
        showHistoryMessage('Không thể tải lịch sử chat. Vui lòng thử lại.');
    } finally {
        _loadingHistory = false;
        tabHistory.disabled = false;
    }
}

openBtn.addEventListener('click', ()=>{ 
    if (!window.CHAT_SESSION_ID) {
        window.CHAT_SESSION_ID = createChatSessionId();
    }
    setActiveTab('chat');
});

function makeTypingElement(){
    const div = document.createElement('div'); div.className='flex gap-2 mb-3 justify-start items-start';
    const avatar = document.createElement('div'); avatar.className='flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-indigo-500/15 text-xs text-indigo-300 ring-1 ring-indigo-400/20'; avatar.setAttribute('aria-hidden', 'true');
    avatar.innerHTML = '<i class="fas fa-robot"></i>';
    const bubble = document.createElement('div'); bubble.className='px-3 py-2 rounded-xl max-w-[78%] text-sm bg-slate-800 ring-1 ring-slate-700';
    const typing = document.createElement('span'); typing.className='inline-flex gap-1';
    typing.innerHTML = '<span class="w-2 h-2 bg-slate-500 rounded-full animate-bounce"></span><span class="w-2 h-2 bg-slate-500 rounded-full animate-bounce" style="animation-delay:.12s"></span><span class="w-2 h-2 bg-slate-500 rounded-full animate-bounce" style="animation-delay:.24s"></span>';
    bubble.appendChild(typing);
    div.appendChild(avatar); div.appendChild(bubble);
    return div;
}

async function saveChatExchange(sessionId, userMessage, botMessage){
    if (!window.CURRENT_USER_ID) return true;

    try {
        const response = await fetch(window.CHATBOT_HISTORY_SAVE_URL, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': window.CHATBOT_HISTORY_CSRF
            },
            body: JSON.stringify({
                session_id: sessionId,
                messages: [
                    { role: 'user', message: userMessage },
                    { role: 'bot', message: botMessage }
                ]
            })
        });
        if (!response.ok) {
            throw new Error(`History API returned HTTP ${response.status}`);
        }
        return true;
    } catch (error) {
        console.warn('Could not save chat history.', error);
        return false;
    }
}

async function sendMessage(){
    const v = chatInput.value.trim(); if(!v) return;
    if (!window.CHAT_SESSION_ID) {
        window.CHAT_SESSION_ID = createChatSessionId();
    }
    const welcome = chatMessages.querySelector('[data-chat-welcome]');
    if (welcome) welcome.remove();
    appendMessage('user', v);
    chatInput.value='';

    const typingEl = makeTypingElement();
    chatMessages.appendChild(typingEl);
    chatMessages.scrollTop = chatMessages.scrollHeight;

    try{
        const r = await fetch(window.CHATBOT_API_URL, { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ message: v }) });
        const j = await r.json();
        typingEl.remove();
        if (j.reply) {
            appendMessage('bot', j.reply);
            const historySaved = await saveChatExchange(window.CHAT_SESSION_ID, v, j.reply);
            if (!historySaved) {
                appendMessage('bot', 'Mình đã trả lời nhưng chưa lưu được lịch sử chat. Tin nhắn này sẽ không xuất hiện trong lịch sử.');
            }
        } else if (j.error) {
            appendMessage('bot', 'Lỗi: ' + (j.message || j.error));
        } else {
            appendMessage('bot', 'Không nhận được phản hồi.');
        }
    } catch(e){
        typingEl.remove();
        appendMessage('bot', 'Lỗi kết nối tới chatbot');
    }
}

chatSendBtn.addEventListener('click', sendMessage);
chatInput.addEventListener('keydown', (e)=>{ if (e.key === 'Enter') sendMessage(); });
</script>
