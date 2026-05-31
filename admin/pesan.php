<?php
require_once __DIR__ . '/../includes/auth_check.php';
if (!isAdmin()) { header('Location: ../index.php'); exit; }

$pageTitle = 'Pesan Masuk - Admin';

// Ambil semua user yang punya percakapan, urutkan dari yang terbaru
$stmt = $pdo->query("
    SELECT u.id, u.nama, u.email,
           (SELECT cm.message FROM direct_messages cm WHERE cm.user_id = u.id ORDER BY cm.id DESC LIMIT 1) AS last_msg,
           (SELECT cm.created_at FROM direct_messages cm WHERE cm.user_id = u.id ORDER BY cm.id DESC LIMIT 1) AS last_time,
           (SELECT COUNT(*) FROM direct_messages cm WHERE cm.user_id = u.id AND cm.sender_role = 'customer' AND cm.is_read = 0) AS unread
    FROM users u
    WHERE u.role = 'customer'
    AND EXISTS (SELECT 1 FROM direct_messages dm WHERE dm.user_id = u.id)
    ORDER BY last_time DESC
");
$users = $stmt->fetchAll();

// User yang dipilih admin untuk dichat
$selectedUserId = (int)($_GET['user_id'] ?? 0);
$selectedUser   = null;
if ($selectedUserId) {
    $stmtU = $pdo->prepare("SELECT id, nama, email FROM users WHERE id = ? AND role = 'customer'");
    $stmtU->execute([$selectedUserId]);
    $selectedUser = $stmtU->fetch();

    // Opsional: Tandai pesan langsung sebagai terbaca ketika admin membuka chat ini
    $stmtMark = $pdo->prepare("UPDATE direct_messages SET is_read = 1 WHERE user_id = ? AND sender_role = 'customer' AND is_read = 0");
    $stmtMark->execute([$selectedUserId]);
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="min-h-[calc(100vh-4rem)] flex bg-gray-50 dark:bg-gray-900 transition-colors duration-200">
    <div class="max-w-6xl mx-auto w-full flex gap-0 sm:gap-4 px-0 sm:px-4 py-0 sm:py-6 flex-1">

        <div class="w-80 flex-shrink-0 bg-white dark:bg-gray-800 sm:rounded-2xl border-r sm:border border-gray-200 dark:border-gray-700 shadow-sm flex flex-col <?= $selectedUser ? 'hidden sm:flex' : 'flex' ?>">
            <div class="px-4 py-4 border-b border-gray-100 dark:border-gray-700">
                <h1 class="font-black text-gray-900 dark:text-white text-lg tracking-tight">Pesan Masuk</h1>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5"><?= count($users) ?> percakapan aktif</p>
            </div>
            
            <div class="flex-1 overflow-y-auto divide-y divide-gray-50 dark:divide-gray-700/50">
                <?php if (empty($users)): ?>
                <div class="flex flex-col items-center justify-center py-16 text-center px-4">
                    <div class="w-14 h-14 bg-red-50 dark:bg-red-950/30 rounded-full flex items-center justify-center mb-3">
                        <i data-lucide="inbox" class="w-7 h-7 text-red-500 dark:text-red-400"></i>
                    </div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Belum ada pesan masuk</p>
                </div>
                <?php endif; ?>

                <?php foreach ($users as $u): 
                    $isActive = ($selectedUserId == $u['id']);
                ?>
                <a href="?user_id=<?= $u['id'] ?>"
                   class="flex items-center gap-3 px-4 py-3.5 transition-all duration-150 <?= $isActive ? 'bg-red-50/70 dark:bg-red-950/20 border-r-4 border-red-600' : 'hover:bg-gray-50 dark:hover:bg-gray-700/40' ?>">
                    
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/40 flex items-center justify-center flex-shrink-0 border border-red-200/50 dark:border-red-800/30">
                        <span class="text-red-600 dark:text-red-400 font-bold text-sm"><?= strtoupper(mb_substr($u['nama'], 0, 1)) ?></span>
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-1">
                            <p class="text-sm font-semibold <?= $u['unread'] > 0 ? 'text-gray-900 dark:text-white font-bold' : 'text-gray-700 dark:text-gray-300' ?> truncate">
                                <?= htmlspecialchars($u['nama']) ?>
                            </p>
                            <?php if ($u['unread'] > 0): ?>
                            <span class="flex-shrink-0 min-w-5 h-5 px-1 bg-red-600 text-white text-[10px] font-black rounded-full flex items-center justify-center shadow-sm animate-pulse">
                                <?= $u['unread'] > 9 ? '9+' : $u['unread'] ?>
                            </span>
                            <?php endif; ?>
                        </div>
                        <p class="text-xs <?= $u['unread'] > 0 ? 'text-gray-900 dark:text-gray-200 font-medium' : 'text-gray-400 dark:text-gray-500' ?> truncate mt-1">
                            <?= $u['last_msg'] ? htmlspecialchars(mb_substr($u['last_msg'], 0, 40)) : 'Belum ada pesan' ?>
                        </p>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($selectedUser): ?>
        <div class="flex-1 bg-white dark:bg-gray-800 sm:rounded-2xl sm:border border-gray-200 dark:border-gray-700 shadow-sm flex flex-col overflow-hidden" style="height:calc(100vh - 5rem)">
            
            <div class="flex items-center gap-3 px-4 py-3.5 border-b border-gray-100 dark:border-gray-700 bg-white/50 dark:bg-gray-800/50 backdrop-blur-md">
                <a href="pesan.php" class="sm:hidden p-1.5 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors mr-1">
                    <i data-lucide="arrow-left" class="w-5 h-5 text-gray-600 dark:text-gray-400"></i>
                </a>
                <div class="w-9 h-9 rounded-full bg-red-100 dark:bg-red-900/40 flex items-center justify-center flex-shrink-0">
                    <span class="text-red-600 dark:text-red-400 font-bold text-sm"><?= strtoupper(mb_substr($selectedUser['nama'], 0, 1)) ?></span>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-gray-900 dark:text-white text-sm truncate"><?= htmlspecialchars($selectedUser['nama']) ?></p>
                    <p class="text-xs text-gray-400 dark:text-gray-500 truncate"><?= htmlspecialchars($selectedUser['email']) ?></p>
                </div>
            </div>

            <div id="chatArea" class="flex-1 overflow-y-auto px-4 py-4 space-y-1 bg-gray-50 dark:bg-gray-900/40">
                <div id="chatLoader" class="flex justify-center py-10">
                    <div class="w-7 h-7 border-2 border-red-600 border-t-transparent rounded-full animate-spin"></div>
                </div>
            </div>

            <div class="px-4 py-3 bg-white dark:bg-gray-800 border-t border-gray-100 dark:border-gray-700">
                <form id="chatForm" class="flex items-end gap-2">
                    <textarea id="msgInput" rows="1" placeholder="Balas pesan <?= htmlspecialchars($selectedUser['nama']) ?>..."
                        class="flex-1 px-4 py-2.5 border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-2xl text-sm resize-none focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-600 transition-all max-h-28 bg-gray-50"></textarea>
                    
                    <button type="submit"
                        class="flex-shrink-0 w-10 h-10 bg-red-600 hover:bg-red-700 dark:bg-red-600 dark:hover:bg-red-700 text-white rounded-2xl flex items-center justify-center transition-all shadow-md shadow-red-600/20 active:scale-95">
                        <i data-lucide="send" class="w-4 h-4"></i>
                    </button>
                </form>
            </div>
        </div>

        <script>
        (function(){
            const chatArea  = document.getElementById('chatArea');
            const chatForm  = document.getElementById('chatForm');
            const msgInput  = document.getElementById('msgInput');
            const loader    = document.getElementById('chatLoader');
            const targetId  = <?= $selectedUser['id'] ?>;
            let lastId      = 0, polling = false, firstLoad = true;

            function esc(t){const d=document.createElement('div');d.textContent=t;return d.innerHTML;}
            function timeStr(s){return new Date(s).toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit'});}
            
            // Perbaikan logika teks pemisah tanggal agar tidak terbalik
            function dateStr(s){
                const d=new Date(s), t=new Date();
                if(d.toDateString()===t.toDateString()) return 'Hari Ini';
                const y=new Date(t); y.setDate(y.getDate()-1);
                if(d.toDateString()===y.toDateString()) return 'Kemarin';
                return d.toLocaleDateString('id-ID',{day:'numeric',month:'long',year:'numeric'});
            }

            function renderMsg(m, isGrouped) {
                const isAdmin = m.sender_role === 'admin';
                const div = document.createElement('div');
                div.className = 'msg-wrap' + (isAdmin ? ' mine' : '') + (isGrouped ? ' grouped' : '');
                div.dataset.id = m.id;
                div.dataset.sender = m.sender_id;
                
                const initial = (m.sender_name||'?')[0].toUpperCase();
                
                div.innerHTML = `
                    <div class="msg-avatar">${initial}</div>
                    <div class="msg-content">
                        <div class="bubble">
                            <span class="msg-text">${esc(m.message)}</span>
                            <span class="msg-time">${timeStr(m.created_at)}</span>
                        </div>
                    </div>`;
                return div;
            }

            function isAtBottom(){return chatArea.scrollHeight-chatArea.scrollTop-chatArea.clientHeight<120;}
            function scrollBottom(smooth=true){chatArea.scrollTo({top:chatArea.scrollHeight,behavior:smooth?'smooth':'auto'});}

            async function fetchMsgs(){
                if(polling) return; polling=true;
                try {
                    const res = await fetch(`../pesan_api.php?action=messages&target_user_id=${targetId}&after=${lastId}&admin=1&_t=${Date.now()}`);
                    const data = await res.json();
                    if(data.messages && data.messages.length){
                        const wasBottom=isAtBottom();
                        let lastDate='';
                        
                        data.messages.forEach(m=>{
                            const ds=dateStr(m.created_at);
                            if(ds!==lastDate){
                                const sep=document.createElement('div');
                                sep.className='date-sep';
                                sep.innerHTML=`<span>${ds}</span>`;
                                chatArea.appendChild(sep);
                                lastDate=ds;
                            }
                            
                            if(!chatArea.querySelector(`[data-id="${m.id}"]`)) {
                                const lastMsgWrap = chatArea.querySelector('.msg-wrap:last-of-type');
                                const isGrouped = lastMsgWrap && lastMsgWrap.dataset.sender == m.sender_id;
                                chatArea.appendChild(renderMsg(m, isGrouped));
                            }
                            lastId=Math.max(lastId,m.id);
                        });
                        if(wasBottom || firstLoad) scrollBottom(firstLoad ? false : true);
                    }
                    if(firstLoad){
                        if(loader) loader.remove();
                        if(lastId===0){chatArea.innerHTML='<div class="flex justify-center py-16"><p class="text-sm text-gray-400 dark:text-gray-500">Belum ada percakapan</p></div>';}
                        firstLoad=false; scrollBottom(false);
                    }
                }catch(e){console.error(e);}finally{polling=false;}
            }

            async function sendMsg(e){
                e.preventDefault();
                const msg=msgInput.value.trim();
                if(!msg) return;
                msgInput.disabled=true;
                try{
                    const fd=new FormData();
                    fd.append('message',msg);
                    fd.append('target_user_id',targetId);
                    fd.append('admin',1);
                    const res=await fetch('../pesan_api.php',{method:'POST',body:fd});
                    const data=await res.json();
                    if(data.success && data.message){
                        msgInput.value=''; msgInput.style.height='auto';
                        const ph=chatArea.querySelector('.py-16'); if(ph) ph.remove();
                        
                        const lastMsgWrap = chatArea.querySelector('.msg-wrap:last-of-type');
                        const isGrouped = lastMsgWrap && lastMsgWrap.dataset.sender == data.message.sender_id;
                        
                        chatArea.appendChild(renderMsg(data.message, isGrouped));
                        lastId=Math.max(lastId,data.message.id);
                        scrollBottom();
                        
                        const sidebarLink = document.querySelector(`a[href="?user_id=${targetId}"]`);
                        if(sidebarLink) {
                            const textEl = sidebarLink.querySelector('.truncate.mt-1');
                            if(textEl) textEl.textContent = msg.substring(0, 40);
                        }
                    }
                }catch(e){console.error(e);}finally{msgInput.disabled=false;msgInput.focus();}
            }

            chatForm.addEventListener('submit',sendMsg);
            msgInput.addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();chatForm.dispatchEvent(new Event('submit'));}});
            msgInput.addEventListener('input',()=>{msgInput.style.height='auto';msgInput.style.height=Math.min(msgInput.scrollHeight,112)+'px';});

            fetchMsgs();
            setInterval(fetchMsgs, 10000); // Aman & stabil untuk server InfinityFree
        })();
        </script>

        <?php else: ?>
        <div class="flex-1 hidden sm:flex items-center justify-center bg-white dark:bg-gray-800 sm:rounded-2xl sm:border border-gray-200 dark:border-gray-700 shadow-sm">
            <div class="text-center">
                <div class="w-20 h-20 bg-red-50 dark:bg-red-950/20 rounded-full flex items-center justify-center mx-auto mb-4 border border-red-100 dark:border-red-900/30">
                    <i data-lucide="message-circle" class="w-10 h-10 text-red-500/60 dark:text-red-400/60"></i>
                </div>
                <p class="text-gray-700 dark:text-gray-300 font-semibold">Pilih Percakapan</p>
                <p class="text-gray-400 dark:text-gray-500 text-sm mt-1">Klik salah satu customer di bilah kiri untuk membalas</p>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
/* Struktur Utama Bubble */
.msg-wrap { display:flex; gap:10px; align-items:flex-end; margin-bottom:8px; }
.msg-wrap.mine { flex-direction:row-reverse; }

/* Gruping (Pesan beruntun dari sender yang sama) */
.msg-wrap.grouped { margin-bottom:3px; }
.msg-wrap.grouped .bubble { border-radius: 16px; }
.msg-wrap.grouped.mine .bubble { border-top-right-radius: 4px; }
.msg-wrap.grouped:not(.mine) .bubble { border-top-left-radius: 4px; }

/* Avatar di dalam Chat */
.msg-avatar { 
    width:32px; height:32px; border-radius:50%; flex-shrink:0; 
    display:flex; align-items:center; justify-content:center; 
    font-size:12px; font-weight:800; margin-bottom:2px;
    background: #6366F1; color: #ffffff; /* Customer: Indigo default */
}
.msg-wrap.mine .msg-avatar { background: #DC2626; color: #ffffff; } /* Admin: Red Brand */
.msg-wrap.grouped .msg-avatar { visibility: hidden; height: 0; width: 32px; }

/* Bubble Chat */
.msg-content { max-width:70%; }
.bubble { 
    padding:10px 14px; 
    border-radius:20px; 
    font-size:14px; line-height:1.5; word-break:break-word; 
    box-shadow: 0 1px 2px rgba(0,0,0,0.05);
    position: relative;
    transition: background 0.2s;
}

/* Bubble Sisi Customer (Kiri) */
.msg-wrap:not(.mine) .bubble { 
    background:#FFFFFF; color:#1F2937; 
    border-bottom-left-radius:4px; 
    border: 1px solid #E5E7EB;
}
/* Sisi Customer - Dark Mode */
.dark .msg-wrap:not(.mine) .bubble {
    background:#374151; color:#F9FAFB;
    border-color:#4B5563;
}

/* Bubble Sisi Admin (Kanan - Menggunakan Identitas Merah Brand) */
.msg-wrap.mine .bubble { 
    background:#DC2626; color:#FFFFFF; 
    border-bottom-right-radius:4px; 
}
/* Sisi Admin - Dark Mode tetap cerah namun nyaman di mata */
.dark .msg-wrap.mine .bubble {
    background:#B91C1C; color:#FFFFFF;
}

/* Teks & Waktu di dalam Bubble */
.msg-text { display: block; margin-bottom: 4px; padding-right: 32px; }
.msg-time { 
    font-size:10px; 
    font-weight: 500;
    position: absolute;
    bottom: 6px;
    right: 12px;
}
.msg-wrap.mine .msg-time { color: rgba(255,255,255,0.75); }
.msg-wrap:not(.mine) .msg-time { color: #9CA3AF; }

/* Separator Tanggal Chat */
.date-sep { display:flex; align-items:center; gap:12px; margin:20px 0 10px; }
.date-sep::before, .date-sep::after { content:''; flex:1; height:1px; background:#E5E7EB; }
.dark .date-sep::before, .dark .date-sep::after { background:#4B5563; }

.date-sep span { 
    font-size:10px; color:#4B5563; font-weight:700; white-space:nowrap; 
    background:#E5E7EB; padding: 4px 12px; border-radius: 9999px; 
}
.dark .date-sep span { color:#D1D5DB; background:#374151; }
</style>

<script>lucide.createIcons();</script>