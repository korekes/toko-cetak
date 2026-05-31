<?php
require_once __DIR__ . '/includes/auth_check.php';
$pageTitle = 'Pesan - Arafah Printing';

// Jika admin, redirect ke halaman admin chat
if (isAdmin()) {
    header('Location: admin/pesan.php');
    exit;
}

$myId   = (int)$_SESSION['user_id'];
$myNama = $_SESSION['nama'];

require_once __DIR__ . '/includes/header.php';
?>

<div class="min-h-[calc(100vh-4rem)] flex flex-col bg-slate-50 dark:bg-slate-900 transition-colors duration-300">
    <div class="max-w-2xl mx-auto w-full flex flex-col flex-1 px-0 sm:px-4 py-0 sm:py-6">
        <div class="bg-white dark:bg-slate-800 sm:rounded-2xl sm:border border-gray-100 dark:border-slate-700/80 shadow-md dark:shadow-none flex flex-col overflow-hidden transition-colors duration-300" style="height:calc(100vh - 5rem)">

            <!-- Header -->
            <div class="flex items-center gap-3 px-4 py-3.5 border-b border-gray-100 dark:border-slate-700 bg-white dark:bg-slate-800 transition-colors duration-300 z-10">
                <div class="w-10 h-10 rounded-full bg-primary/10 dark:bg-primary/20 flex items-center justify-center flex-shrink-0 border border-primary/20">
                    <i data-lucide="headset" class="w-5 h-5 text-primary"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-gray-800 dark:text-slate-100 text-sm tracking-wide">Customer Service</p>
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <span class="w-2 h-2 bg-emerald-500 rounded-full animate-pulse"></span>
                        <span class="text-xs font-medium text-emerald-600 dark:text-emerald-400">Respon Cepat</span>
                    </div>
                </div>
            </div>

            <!-- WhatsApp Alternative Card -->
            <div class="px-4 py-3 bg-gradient-to-r from-emerald-50 to-teal-50 dark:from-emerald-950/30 dark:to-teal-950/20 border-b border-emerald-100 dark:border-emerald-900/30 flex items-center justify-between gap-3 animate-fade-in">
    <div class="flex items-center gap-3 min-w-0">
        <div class="w-9 h-9 rounded-xl bg-emerald-500 flex items-center justify-center text-white flex-shrink-0 shadow-sm shadow-emerald-500/20">
            <i data-lucide="message-circle" class="w-5 h-5"></i>
        </div>
        <div class="min-w-0">
            <p class="text-xs font-semibold text-gray-800 dark:text-slate-200">Butuh respon kilat atau kirim file besar?</p>
            <p class="text-[11px] text-gray-500 dark:text-slate-400 truncate">Hubungi kami langsung via WhatsApp Messenger</p>
        </div>
    </div>
    <a href="https://wa.me/6285643826566?text=Halo%20Arafah%20Printing,%20saya%20ingin%20tanya%20mengenai..." target="_blank"
       class="flex-shrink-0 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 dark:bg-emerald-500/20 dark:hover:bg-emerald-500/30 text-white dark:text-emerald-400 text-xs font-bold rounded-lg transition-all shadow-sm flex items-center gap-1">
        Hubungi WA
        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
    </a>
</div>

            <!-- Area Pesan -->
            <div id="chatArea" class="flex-1 overflow-y-auto px-4 py-4 space-y-2 bg-slate-50 dark:bg-slate-900/60 transition-colors duration-300 pattern-bg">
                <div id="chatLoader" class="flex justify-center py-10">
                    <div class="w-7 h-7 border-2 border-primary border-t-transparent rounded-full animate-spin"></div>
                </div>
            </div>

            <!-- Input -->
            <div class="px-4 py-3 bg-white dark:bg-slate-800 border-t border-gray-100 dark:border-slate-700/80 transition-colors duration-300">
                <form id="chatForm" class="flex items-end gap-2.5">
                    <div class="flex-1 bg-gray-50 dark:bg-slate-700 rounded-2xl border border-gray-200/80 dark:border-slate-600 focus-within:ring-2 focus-within:ring-primary/20 dark:focus-within:ring-primary/40 focus-within:border-primary transition-all px-3 py-1.5 flex items-end">
                        <textarea id="msgInput" rows="1" placeholder="Ketik pesan di sini..."
                            class="w-full bg-transparent px-1 py-1 text-sm resize-none focus:outline-none max-h-28 text-gray-800 dark:text-slate-100 placeholder-gray-400 dark:placeholder-slate-500 leading-relaxed"></textarea>
                    </div>
                    <button type="submit"
                        class="flex-shrink-0 w-10 h-10 bg-primary hover:bg-primary-dark text-white rounded-xl flex items-center justify-center transition-all shadow-md shadow-primary/20 active:scale-95">
                        <i data-lucide="send-horizontal" class="w-4 h-4 translate-x-[1px]"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
/* Modifikasi Skema Warna Utama (Jika belum didefinisikan di Tailwind config Anda) */
:root {
    --primary: #4f46e5;      /* Indigo Modern */
    --primary-dark: #4338ca;
}

/* Kustomisasi Scrollbar modern untuk Area Chat */
#chatArea::-webkit-scrollbar { width: 5px; }
#chatArea::-webkit-scrollbar-track { background: transparent; }
#chatArea::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 99px; }
.dark #chatArea::-webkit-scrollbar-thumb { background: #475569; }

/* Struktur Utama Bubble */
.msg-wrap { display: flex; gap: 10px; align-items: flex-end; margin-bottom: 4px; max-width: 85%; animation: msgFadeUp 0.25s ease-out forwards; }
.msg-wrap.mine { flex-direction: row-reverse; margin-left: auto; }

/* Gruping Pesan Berturut-turut */
.msg-wrap.grouped { margin-bottom: 2px; }
.msg-wrap.grouped .bubble { border-radius: 16px !important; }
.msg-wrap.grouped .msg-avatar { display: none; }
.msg-wrap.grouped:not(.mine) { margin-left: 40px; } /* Menjaga teks tetap sejajar tanpa avatar */

/* Avatar */
.msg-avatar { 
    width: 30px; height: 30px; border-radius: 50%; flex-shrink: 0; 
    display: flex; align-items: center; justify-content: center; 
    font-size: 11px; font-weight: 700; box-shadow: 0 1px 2px rgba(0,0,0,0.05);
}

/* Bubble Global */
.msg-content { max-width: 100%; position: relative; }
.bubble { 
    padding: 8px 14px 22px 14px; 
    border-radius: 18px; 
    font-size: 13.5px; line-height: 1.5; word-break: break-word; 
    box-shadow: 0 1px 2px rgba(0,0,0,0.04);
}

/* Bubble Sisi Kiri (Lawan Bicara) */
.msg-wrap:not(.mine) .bubble { 
    background: #FFFFFF; color: #1e293b; 
    border-bottom-left-radius: 4px; 
}
/* Bubble Sisi Kanan (Saya) */
.msg-wrap.mine .bubble { 
    background: var(--primary); color: #FFFFFF; 
    border-bottom-right-radius: 4px; 
}

/* Dark Mode Bubble Adaptasi */
.dark .msg-wrap:not(.mine) .bubble { 
    background: #334155; color: #f8fafc; 
}
.dark .msg-wrap.mine .bubble { 
    background: #6366f1; color: #FFFFFF; 
}

/* Timestamp di dalam Bubble */
.msg-time { 
    font-size: 10px; 
    position: absolute;
    bottom: 5px;
    right: 12px;
    font-weight: 500;
}
.msg-wrap.mine .msg-time { color: rgba(255,255,255,0.7); }
.msg-wrap:not(.mine) .msg-time { color: #94a3b8; }
.dark .msg-wrap:not(.mine) .msg-time { color: #64748b; }

/* Pembatas Tanggal Harian */
.date-sep { display: flex; align-items: center; gap: 12px; margin: 20px 0 12px; width: 100%; }
.date-sep::before, .date-sep::after { content: ''; flex: 1; height: 1px; background: #e2e8f0; }
.date-sep span { font-size: 10.5px; color: #64748b; font-weight: 600; white-space: nowrap; background: #f1f5f9; padding: 4px 12px; border-radius: 20px; box-shadow: 0 1px 1px rgba(0,0,0,0.02); }

.dark .date-sep::before, .dark .date-sep::after { background: #334155; }
.dark .date-sep span { background: #1e293b; color: #94a3b8; }

/* Animasi Masuk Pesan */
@keyframes msgFadeUp {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>

<script>
(function(){
    const chatArea = document.getElementById('chatArea');
    const chatForm = document.getElementById('chatForm');
    const msgInput = document.getElementById('msgInput');
    const loader   = document.getElementById('chatLoader');
    const myId     = <?= $myId ?>;
    const myNama   = <?= json_encode($myNama) ?>;
    let lastId     = 0;
    let polling    = false;
    let firstLoad  = true;

    function esc(t) { const d=document.createElement('div'); d.textContent=t; return d.innerHTML; }

    function timeStr(s) {
        const d = new Date(s);
        const now = new Date();
        const diffSec = Math.floor((now - d) / 1000);
        if (diffSec < 60) return 'Baru saja';
        return d.toLocaleTimeString('id-ID', {hour:'2-digit', minute:'2-digit'});
    }
    
    function dateStr(s) {
        const d = new Date(s);
        const t = new Date();

        const dDay = new Date(d.getFullYear(), d.getMonth(), d.getDate());
        const tDay = new Date(t.getFullYear(), t.getMonth(), t.getDate());

        const diffTime = tDay - dDay;
        const diffDays = Math.round(diffTime / (1000 * 60 * 60 * 24));

        // PEMBETULAN LOGIKA: 0 hari selisih berarti Hari Ini, 1 hari selisih berarti Kemarin
        if (diffDays === 0) return 'Hari ini';
        if (diffDays === 1) return 'Kemarin'; 

        return d.toLocaleDateString('id-ID', {day:'numeric', month:'long', year:'numeric'});
    }

    function renderMsg(m, isGrouped) {
        const mine = m.sender_id == myId;
        const div  = document.createElement('div');
        div.className = 'msg-wrap' + (mine ? ' mine' : '') + (isGrouped ? ' grouped' : '');
        div.dataset.id = m.id;
        div.dataset.sender = m.sender_id; 
        
        const initial = (m.sender_name||'?')[0].toUpperCase();
        // Pewarnaan avatar acak/konsisten untuk admin pihak ketiga
        const avatarBg = mine ? 'var(--primary)' : '#0ea5e9';
        
        div.innerHTML = `
            <div class="msg-avatar" style="background:${avatarBg};color:#fff">${initial}</div>
            <div class="msg-content">
                <div class="bubble">
                    <span class="msg-text">${esc(m.message)}</span>
                    <span class="msg-time">${timeStr(m.created_at)}</span>
                </div>
            </div>`;
        return div;
    }

    function isAtBottom() {
        return chatArea.scrollHeight - chatArea.scrollTop - chatArea.clientHeight < 120;
    }
    function scrollBottom(smooth=true) {
        chatArea.scrollTo({top:chatArea.scrollHeight, behavior:smooth?'smooth':'auto'});
    }

    async function fetchMsgs() {
        if(polling) return;
        polling = true;
        try {
            const res  = await fetch(`pesan_api.php?action=messages&after=${lastId}&_t=${Date.now()}`);
            const data = await res.json();
            if(data.messages && data.messages.length) {
                const wasBottom = isAtBottom();
                let lastDate = '';
                
                // Mendapatkan format tanggal terakhir yang ada di chatArea saat ini (bila ada)
                const existingSeps = chatArea.querySelectorAll('.date-sep span');
                if(existingSeps.length) {
                    lastDate = existingSeps[existingSeps.length - 1].textContent;
                }

                data.messages.forEach(m => {
                    const ds = dateStr(m.created_at);
                    if(ds !== lastDate) {
                        const sep = document.createElement('div');
                        sep.className = 'date-sep';
                        sep.innerHTML = `<span>${ds}</span>`;
                        chatArea.appendChild(sep);
                        lastDate = ds;
                    }
                    if(!chatArea.querySelector(`[data-id="${m.id}"]`)) {
                        const lastMsgWrap = chatArea.querySelector('.msg-wrap:last-of-type');
                        const isGrouped = lastMsgWrap && lastMsgWrap.dataset.sender == m.sender_id;
                        
                        chatArea.appendChild(renderMsg(m, isGrouped));
                    }
                    lastId = Math.max(lastId, m.id);
                });
                if(wasBottom || data.messages.some(m=>m.sender_id==myId)) scrollBottom();
            }
            if(firstLoad) {
                loader.remove();
                if(lastId===0) {
                    chatArea.innerHTML = `
                        <div class="flex flex-col items-center justify-center py-20 text-center">
                            <div class="w-16 h-16 bg-primary/10 dark:bg-primary/20 rounded-2xl flex items-center justify-center mb-4 text-primary">
                                <i data-lucide="message-square-plus" class="w-8 h-8"></i>
                            </div>
                            <p class="text-sm font-bold text-gray-700 dark:text-slate-200">Ada yang bisa kami bantu hari ini?</p>
                            <p class="text-xs text-gray-400 dark:text-slate-500 mt-1 max-w-xs px-4">Ketik pesan di bawah untuk memulai obrolan langsung dengan tim kami.</p>
                        </div>`;
                    if(typeof lucide !== 'undefined') lucide.createIcons();
                }
                firstLoad = false;
                scrollBottom(false);
            }
        } catch(e){ console.error(e); }
        finally { polling = false; }
    }

    async function sendMsg(e) {
        e.preventDefault();
        const msg = msgInput.value.trim();
        if(!msg) return;
        msgInput.disabled = true;
        try {
            const fd = new FormData();
            fd.append('message', msg);
            const res  = await fetch('pesan_api.php', {method:'POST', body:fd});
            const data = await res.json();
            if(data.success && data.message) {
                msgInput.value = '';
                msgInput.style.height = 'auto';
                const ph = chatArea.querySelector('.py-20');
                if(ph) ph.remove();
                
                const lastMsgWrap = chatArea.querySelector('.msg-wrap:last-of-type');
                const isGrouped = lastMsgWrap && lastMsgWrap.dataset.sender == data.message.sender_id;
                
                chatArea.appendChild(renderMsg(data.message, isGrouped));
                lastId = Math.max(lastId, data.message.id);
                scrollBottom();
            }
        } catch(e){ console.error(e); }
        finally { msgInput.disabled=false; msgInput.focus(); }
    }

    chatForm.addEventListener('submit', sendMsg);
    msgInput.addEventListener('keydown', e=>{
        if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();chatForm.dispatchEvent(new Event('submit'));}
    });
    msgInput.addEventListener('input', ()=>{
        msgInput.style.height='auto';
        msgInput.style.height=Math.min(msgInput.scrollHeight,112)+'px';
    });

    fetchMsgs();
    setInterval(fetchMsgs, 10000); 
})();
</script>

<script>lucide.createIcons();</script>