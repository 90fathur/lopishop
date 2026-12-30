<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<style>
    .inbox-grid {
        display: grid;
        grid-template-columns: 320px 1fr;
        gap: 14px;
        min-height: 540px;
    }
    @media (max-width: 820px) { .inbox-grid { grid-template-columns: 1fr; } }
    .inbox-list {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 16px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }
    .inbox-item {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        transition: background .12s;
    }
    .inbox-item:hover, .inbox-item.active { background: #f0fdfa; }
    .inbox-chat {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 16px;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        height: 540px;
    }
    .msg-area {
        flex: 1;
        overflow-y: auto;
        background: #f8fafc;
        padding: 16px;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .m-bubble {
        max-width: 72%;
        padding: 9px 13px;
        border-radius: 14px;
        font-size: 0.84rem;
        line-height: 1.45;
    }
    .m-bubble.seller { align-self: flex-end; background: var(--teal); color: #fff; border-bottom-right-radius: 4px; }
    .m-bubble.customer { align-self: flex-start; background: #fff; border: 1px solid var(--border); color: var(--navy); border-bottom-left-radius: 4px; }
    .m-time { font-size: 0.66rem; opacity: .72; margin-top: 3px; text-align: right; }
</style>

<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
    <div>
        <h1 style="margin:0;font-size:1.3rem;"><i class="fa-solid fa-inbox" style="color:var(--teal);"></i> Inbox Chat Pembeli</h1>
        <div style="font-size:0.8rem;color:var(--muted);">Balas pertanyaan pembeli secara langsung dari dashboard</div>
    </div>
    <a href="<?= base_url('admin') ?>" class="nav-btn"><i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard</a>
</div>

<div class="inbox-grid">
    <div class="inbox-list">
        <div style="padding:12px 14px;font-weight:800;font-size:0.85rem;border-bottom:1px solid var(--border);background:#f8fafc;">
            Daftar Obrolan (<?= count($conversations) ?>)
        </div>
        <div style="overflow-y:auto;flex:1;">
            <?php if (empty($conversations)): ?>
                <div style="padding:24px;text-align:center;font-size:0.82rem;color:var(--muted);">Belum ada pesan masuk dari pembeli.</div>
            <?php else: ?>
                <?php foreach ($conversations as $c): ?>
                    <div class="inbox-item" id="conv-<?= (int)$c['id'] ?>" onclick="openAdminChat(<?= (int)$c['id'] ?>)">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                            <strong style="font-size:0.86rem;"><?= esc($c['customer_name'] ?: 'Pembeli') ?></strong>
                            <?php if ((int)$c['unread_count'] > 0): ?>
                                <span class="badge-count"><?= (int)$c['unread_count'] ?></span>
                            <?php endif; ?>
                        </div>
                        <div style="font-size:0.72rem;color:var(--teal-dark);font-weight:600;"><?= esc($c['store_name'] ?: 'Toko') ?></div>
                        <div style="font-size:0.76rem;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px;"><?= esc($c['last_message']) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="inbox-chat">
        <div id="adminChatHead" style="padding:13px 16px;border-bottom:1px solid var(--border);background:#fff;font-weight:800;font-size:0.9rem;">
            Pilih obrolan di sebelah kiri
        </div>
        <div id="adminChatMsgs" class="msg-area">
            <div style="margin:auto;color:var(--muted);font-size:0.84rem;text-align:center;">
                <i class="fa-regular fa-comments" style="font-size:2rem;color:#cbd5e1;display:block;margin-bottom:8px;"></i>
                Klik salah satu obrolan untuk mulai membalas pembeli.
            </div>
        </div>
        <form id="adminChatForm" onsubmit="return sendAdminReply(event)" style="display:none;padding:12px;border-top:1px solid var(--border);gap:8px;background:#fff;">
            <input type="text" id="adminChatInput" placeholder="Tulis balasan untuk pembeli..." autocomplete="off" style="flex:1;padding:10px 12px;border:1px solid #cbd5e1;border-radius:10px;font-family:inherit;font-size:0.86rem;">
            <button type="submit" class="btn btn-primary" style="padding:10px 16px;border-radius:10px;"><i class="fa-solid fa-paper-plane"></i> Kirim</button>
        </form>
    </div>
</div>

<script>
const ADMIN_BASE = '<?= rtrim(base_url(), '/') ?>';
let activeAdminConv = null;
let adminPoll = null;

function aEsc(s) {
    return String(s || '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

async function openAdminChat(convId, silent = false) {
    activeAdminConv = convId;
    document.querySelectorAll('.inbox-item').forEach(el => el.classList.remove('active'));
    const cur = document.getElementById('conv-' + convId);
    if (cur) cur.classList.add('active');

    document.getElementById('adminChatForm').style.display = 'flex';
    const res = await fetch(`${ADMIN_BASE}/admin/chat/messages/${convId}`);
    const data = await res.json();
    if (!data.ok) return;

    const c = data.conversation;
    document.getElementById('adminChatHead').innerHTML = `${aEsc(c.customer_name || 'Pembeli')} <span style="font-weight:500;font-size:0.76rem;color:#64748b;">• ${aEsc(c.store_name || '')}${c.product_name ? ' • Tanya: ' + aEsc(c.product_name) : ''}</span>`;

    const box = document.getElementById('adminChatMsgs');
    let html = '';
    data.messages.forEach(m => {
        const cls = m.sender_role === 'customer' ? 'customer' : 'seller';
        const time = (m.created_at || '').slice(11, 16);
        html += `<div class="m-bubble ${cls}">${aEsc(m.body)}<div class="m-time">${aEsc(time)}</div></div>`;
    });
    box.innerHTML = html || '<div style="margin:auto;color:#64748b;font-size:0.82rem;">Belum ada pesan.</div>';
    box.scrollTop = box.scrollHeight;

    if (adminPoll) clearInterval(adminPoll);
    adminPoll = setInterval(() => { if (activeAdminConv) openAdminChat(activeAdminConv, true); }, 5000);
}

async function sendAdminReply(e) {
    e.preventDefault();
    const inp = document.getElementById('adminChatInput');
    const body = inp.value.trim();
    if (!body || !activeAdminConv) return false;
    inp.value = '';
    const fd = new FormData();
    fd.append('conversation_id', activeAdminConv);
    fd.append('body', body);
    await fetch(`${ADMIN_BASE}/admin/chat/send`, { method: 'POST', body: fd });
    await openAdminChat(activeAdminConv, true);
    return false;
}
</script>
<?= $this->endSection() ?>
