<?php
session_start();
include("config/db.php");

// require login
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$currentUserId = (int)$_SESSION['user_id'];

// Fetch current user safely
$stmtUser = $conn->prepare("SELECT id, username, email, profile_pic, about FROM users WHERE id = ?");
if ($stmtUser) {
    $stmtUser->bind_param("i", $currentUserId);
    $stmtUser->execute();
    $resUser = $stmtUser->get_result();
    $currentUser = $resUser ? $resUser->fetch_assoc() : null;
    $stmtUser->close();
} else {
    $currentUser = null;
}

// Fetch other users safely
$stmtUsers = $conn->prepare("SELECT id, username, profile_pic, about FROM users WHERE id != ? ORDER BY username ASC");
if ($stmtUsers) {
    $stmtUsers->bind_param("i", $currentUserId);
    $stmtUsers->execute();
    $resUsers = $stmtUsers->get_result();
    $users = $resUsers ? $resUsers : [];
    $stmtUsers->close();
} else {
    $users = [];
}

// helper for profile picture fallback
function profile_pic_path($path) {
    if (!empty($path) && file_exists($path)) return $path;
    // default path — please ensure this file exists in your project
    return 'uploads/default.png';
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Chat</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<!-- Bootstrap CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
/* Theme-preserving styles (kept close to your design) */
body{margin:0;font-family:Arial, sans-serif;background:#f0f2f5;}
.container-fluid { height:100vh; overflow:hidden; }
.sidebar { width:250px; background:#2c3e50; color:#fff; padding:15px; display:flex; flex-direction:column; transition:transform .25s ease; }
.sidebar h4 { color:#ecf0f1; margin-bottom:12px; }
.user { display:flex; align-items:center; gap:10px; padding:8px; border-radius:6px; cursor:pointer; margin-bottom:6px; }
.user:hover { background: rgba(255,255,255,0.05); }
.profile-thumb { width:44px; height:44px; border-radius:50%; object-fit:cover; border:2px solid #fff; }
.status-dot { width:10px; height:10px; border-radius:50%; margin-left:auto; }
.status-dot.online { background:#2ecc71; }
.status-dot.offline { background:#e74c3c; }

.chat-area { flex:1; display:flex; flex-direction:column; background:#ecf0f1; height:100vh; }
.chat-header { padding:12px 16px; background:#2980b9; color:#fff; display:flex; align-items:center; justify-content:space-between; border-bottom:2px solid #1f5d89; }
.chat-user-info { display:flex; align-items:center; gap:10px; }
.header-pic { width:40px; height:40px; border-radius:50%; object-fit:cover; border:2px solid #fff; }

.messages { flex:1; padding:18px; overflow:auto; background:#e5ddd5; display:flex; flex-direction:column; gap:8px; }
.message { max-width:66%; padding:10px 12px; border-radius:10px; position:relative; word-wrap:break-word; font-size:14px; line-height:1.4;}
.sent { background:#3498db; color:#fff; align-self:flex-end; border-bottom-right-radius:3px; }
.received { background:#fff; color:#222; align-self:flex-start; border-bottom-left-radius:3px; box-shadow:0 1px 2px rgba(0,0,0,0.05); }
.ticks { font-size:12px; position:absolute; bottom:6px; right:8px; opacity:0.8; }
.chat-input { display:flex; padding:10px; align-items:center; gap:8px; border-top:1px solid #ddd; background:#fff; }
.chat-input input[type="text"] { flex:1; padding:10px 14px; border-radius:20px; border:1px solid #dcdcdc; outline:none; }
.chat-input button { padding:8px 12px; border-radius:50%; border:none; background:#2980b9; color:#fff; cursor:pointer; }

.chat-image { max-width:220px; border-radius:6px; cursor:pointer; display:block; margin-top:6px; }
.file-link { display:block; margin-top:6px; color:#2980b9; text-decoration:underline; }

.sidebar-footer { margin-top:auto; padding-top:12px; border-top:1px solid rgba(255,255,255,0.08); text-align:center; }
.sidebar-footer img { width:60px; height:60px; border-radius:50%; object-fit:cover; margin-bottom:8px; border:2px solid #fff; }

@media (max-width:768px) {
  .sidebar { position:fixed; left:-100%; top:0; height:100%; z-index:1050; }
  .sidebar.active { left:0; }
}
</style>
</head>
<body>

<div class="container-fluid d-flex p-0">
  <!-- Sidebar -->
  <div id="sidebar" class="sidebar">
    <div>
      <h4>Users</h4>
      <div id="user-list">
        <?php
        if ($users && $users->num_rows) {
            while ($row = $users->fetch_assoc()) {
                $pic = profile_pic_path($row['profile_pic'] ?? null);
                ?>
                <div class="user" data-id="<?php echo (int)$row['id']; ?>">
                    <img src="<?php echo htmlspecialchars($pic); ?>" class="profile-thumb" alt="pic">
                    <div style="flex:1;">
                        <strong><?php echo htmlspecialchars($row['username']); ?></strong><br>
                        <small style="color:#cbd5db;"><?php echo htmlspecialchars($row['about'] ?? ''); ?></small>
                    </div>
                    <span class="status-dot offline" aria-hidden="true"></span>
                </div>
            <?php
            }
        } else {
            echo '<div class="text-muted small">No other users found.</div>';
        }
        ?>
      </div>
    </div>

    <!-- logged-in user + logout -->
    <div class="sidebar-footer">
      <?php
      $curPic = $currentUser ? profile_pic_path($currentUser['profile_pic'] ?? null) : 'uploads/default.png';
      $curName = $currentUser ? htmlspecialchars($currentUser['username']) : 'You';
      $curEmail = $currentUser ? htmlspecialchars($currentUser['email'] ?? '') : '';
      ?>
      <img src="<?php echo htmlspecialchars($curPic); ?>" alt="me">
      <div><strong><?php echo $curName; ?></strong></div>
      <div class="small text-muted"><?php echo $curEmail; ?></div>
      <div class="mt-2 d-flex justify-content-center gap-2">
        <button class="btn btn-sm btn-light" id="openEditProfileBtn" data-bs-toggle="modal" data-bs-target="#editProfileModal">Edit</button>
        <a href="logout.php" class="btn btn-sm btn-danger">Logout</a>
      </div>
    </div>
  </div>

  <!-- Chat area -->
  <div class="chat-area flex-grow-1 d-flex flex-column">
    <div class="chat-header">
      <div class="d-flex align-items-center gap-2">
        <button class="btn btn-link text-white d-md-none" id="menuToggle" aria-label="Toggle menu">☰</button>
        <div class="chat-user-info">
          <img id="chat-with-pic" src="<?php echo profile_pic_path(null); ?>" class="header-pic" alt="">
          <div><strong id="chat-with-name">Select a user</strong></div>
        </div>
      </div>
      <div style="min-width:200px;">
        <input id="searchInput" type="text" class="form-control form-control-sm" placeholder="Search messages..." />
      </div>
    </div>

    <div id="messages" class="messages"></div>
    <div id="typing-indicator" style="display:none; padding:8px 16px; color:#666; font-style:italic;">User is typing...</div>

    <div class="chat-input">
      <input id="msgInput" type="text" placeholder="Type a message..." autocomplete="off">
      <input id="fileInput" type="file" style="display:none;">
      <button id="fileBtn" title="Attach file">📎</button>
      <button id="emojiBtn" title="Emoji">😊</button>
      <button id="recordBtn" title="Record">🎤</button>
      <button id="sendBtn" title="Send">➤</button>
    </div>
  </div>
</div>

<!-- Modals -->
<!-- Edit Profile Modal -->
<div class="modal fade" id="editProfileModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form id="editProfileForm" class="modal-content" enctype="multipart/form-data" method="post" action="update_profile.php">
      <div class="modal-header">
        <h5 class="modal-title">Edit Profile</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Profile picture</label>
          <input type="file" name="profile_pic" class="form-control">
        </div>
        <div class="mb-3">
          <label class="form-label">About</label>
          <textarea name="about" class="form-control" rows="3"></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label">Username</label>
          <input type="text" name="username" value="<?php echo $curName; ?>" class="form-control">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>

<!-- Delete confirmation -->
<div class="modal fade" id="deleteMessageModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Delete message</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">Are you sure?</div>
      <div class="modal-footer">
        <button type="button" id="cancelDeleteBtn" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" id="confirmDeleteBtn" class="btn btn-danger">Delete</button>
      </div>
    </div>
  </div>
</div>

<!-- View image modal -->
<div class="modal fade" id="viewImageModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content bg-dark">
      <div class="modal-body text-center p-0">
        <img id="modalImage" src="" class="img-fluid w-100" alt="preview">
      </div>
    </div>
  </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
  // Elements
  const sidebar = document.getElementById('sidebar');
  const menuToggle = document.getElementById('menuToggle');
  const userNodes = document.querySelectorAll('.user');
  const messagesDiv = document.getElementById('messages');
  const msgInput = document.getElementById('msgInput');
  const sendBtn = document.getElementById('sendBtn');
  const fileBtn = document.getElementById('fileBtn');
  const fileInput = document.getElementById('fileInput');
  const emojiBtn = document.getElementById('emojiBtn');
  const recordBtn = document.getElementById('recordBtn');
  const searchInput = document.getElementById('searchInput');
  const typingIndicator = document.getElementById('typing-indicator');

  let activeUser = null;
  let deleteMessageId = null;

  // Toggle sidebar (mobile)
  if (menuToggle) {
    menuToggle.addEventListener('click', () => sidebar.classList.toggle('active'));
  }

  // Attach user click events
  userNodes.forEach(u => {
    u.addEventListener('click', () => {
      // set active
      userNodes.forEach(x => x.classList.remove('active-user'));
      u.classList.add('active-user');
      activeUser = u.dataset.id;

      // update header pic/name
      const pic = u.querySelector('img').src;
      const name = u.querySelector('strong') ? u.querySelector('strong').innerText : u.innerText;
      document.getElementById('chat-with-pic').src = pic;
      document.getElementById('chat-with-name').innerText = name;

      loadMessages(activeUser);
      // mark as seen (best-effort)
      fetch('update_seen.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'from_user='+activeUser}).catch(()=>{});
      // hide sidebar on mobile
      sidebar.classList.remove('active');
    });
  });

  // Load messages function
  function loadMessages(userId) {
    if (!userId) return;
    fetch('fetch_messages.php?user_id=' + encodeURIComponent(userId))
      .then(r => r.json())
      .then(data => {
        messagesDiv.innerHTML = '';
        data.forEach(msg => {
          let el = document.createElement('div');
          el.className = 'message ' + (parseInt(msg.sender_id) === <?php echo $currentUserId; ?> ? 'sent' : 'received');
          // message content
          if (msg.is_deleted == 1) {
            el.innerHTML = '<em>This message was deleted</em>';
          } else if (msg.type === 'file' && msg.file_url) {
            if (/\.(jpg|jpeg|png|gif)$/i.test(msg.file_url)) {
              el.innerHTML = `<img src="${msg.file_url}" class="chat-image" alt="img">`;
            } else if (/\.(mp3|wav|ogg|webm)$/i.test(msg.file_url)) {
              el.innerHTML = `<audio controls src="${msg.file_url}"></audio>`;
            } else {
              el.innerHTML = `<a href="${msg.file_url}" target="_blank" class="file-link">📎 Download File</a>`;
            }
          } else {
            // text
            const safe = String(msg.message || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
            el.innerHTML = safe;
          }

          // ticks for sender
          if (parseInt(msg.sender_id) === <?php echo $currentUserId; ?>) {
            const tick = document.createElement('span');
            tick.className = 'ticks';
            if (msg.status === 'seen') tick.innerText = '✓✓';
            else if (msg.status === 'delivered') tick.innerText = '✓✓';
            else tick.innerText = '✓';
            el.appendChild(tick);

            // add edit/delete controls
            
          }
          messagesDiv.appendChild(el);
        });
        messagesDiv.scrollTop = messagesDiv.scrollHeight;
      })
      .catch(err => console.error('loadMessages', err));
  }

  // Send message
  sendBtn.addEventListener('click', () => {
    const text = msgInput.value.trim();
    if (!activeUser) { alert('Select a user first'); return; }
    if (!text) return;
    fetch('send_message.php', {
      method: 'POST',
      headers: {'Content-Type':'application/x-www-form-urlencoded'},
      body: 'receiver_id=' + encodeURIComponent(activeUser) + '&message=' + encodeURIComponent(text)
    }).then(r => r.json()).then(d => {
      if (d.status === 'success') {
        msgInput.value = '';
        loadMessages(activeUser);
      } else alert(d.msg || 'Send failed');
    }).catch(err => console.error('send', err));
  });

  // Enter sends
  msgInput.addEventListener('keypress', e => { if (e.key === 'Enter') sendBtn.click(); });

  // File attach
  fileBtn.addEventListener('click', () => fileInput.click());
  fileInput.addEventListener('change', () => {
    if (!activeUser) { alert('Select a user first'); return; }
    if (fileInput.files.length === 0) return;
    const fd = new FormData();
    fd.append('receiver_id', activeUser);
    fd.append('file', fileInput.files[0]);
    fetch('send_file.php', { method:'POST', body: fd })
      .then(r => r.json()).then(d => { if (d.status === 'success') loadMessages(activeUser); else alert(d.msg || 'Upload failed'); })
      .catch(err => console.error('file', err));
  });

  // Image click opens modal
  document.body.addEventListener('click', e => {
    if (e.target.classList.contains('chat-image')) {
      const modal = new bootstrap.Modal(document.getElementById('viewImageModal'));
      document.getElementById('modalImage').src = e.target.src;
      modal.show();
    }
    // edit
    if (e.target.classList.contains('btn-edit')) {
      const id = e.target.dataset.id;
      const contentNode = e.target.closest('.message');
      const oldText = contentNode ? contentNode.innerText.replace(/✏️|🗑️/g,'').trim() : '';
      const newText = prompt('Edit message', oldText);
      if (newText !== null) {
        fetch('edit_message.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: 'id='+encodeURIComponent(id)+'&message='+encodeURIComponent(newText) })
          .then(r => r.text()).then(resp => { if (resp === 'success') loadMessages(activeUser); else console.log(resp); })
          .catch(err => console.error('edit', err));
      }
    }
    // delete
    if (e.target.classList.contains('btn-delete')) {
      deleteMessageId = e.target.dataset.id;
      const delModal = new bootstrap.Modal(document.getElementById('deleteMessageModal'));
      delModal.show();
    }
  });

  // confirm delete
  document.getElementById('confirmDeleteBtn').addEventListener('click', () => {
    if (!deleteMessageId) return;
    fetch('delete_message.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: 'id='+encodeURIComponent(deleteMessageId) })
      .then(r => r.text()).then(resp => {
        if (resp === 'success') {
          loadMessages(activeUser);
          deleteMessageId = null;
          bootstrap.Modal.getInstance(document.getElementById('deleteMessageModal')).hide();
        } else console.log(resp);
      }).catch(err => console.error('delete', err));
  });

  // typing indicator (simple)
  let typingTimeout;
  msgInput.addEventListener('input', () => {
    if (!activeUser) return;
    fetch('update_typing.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'is_typing=1' }).catch(()=>{});
    clearTimeout(typingTimeout);
    typingTimeout = setTimeout(()=> {
      fetch('update_typing.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'is_typing=0' }).catch(()=>{});
    }, 1200);
  });

  // auto refresh messages + typing + user status
  setInterval(() => {
    if (activeUser) loadMessages(activeUser);
    // check typing for active user
    if (activeUser) {
      fetch('check_typing.php?user_id=' + encodeURIComponent(activeUser))
        .then(r => r.json()).then(d => { typingIndicator.style.display = (d.is_typing == 1) ? 'block' : 'none'; })
        .catch(()=>{});
    }
    // user status
    fetch('user_status.php').then(r=>r.json()).then(data=>{
      document.querySelectorAll('.user').forEach(u => {
        const id = u.dataset.id;
        const dot = u.querySelector('.status-dot');
        if (!dot) return;
        if (data && data[id] === 'online') { dot.classList.add('online'); dot.classList.remove('offline'); }
        else { dot.classList.add('offline'); dot.classList.remove('online'); }
      });
    }).catch(()=>{});
  }, 2000);

  // search within displayed messages
  if (searchInput) {
    searchInput.addEventListener('keyup', () => {
      const q = searchInput.value.trim().toLowerCase();
      document.querySelectorAll('.message').forEach(m => {
        const text = m.textContent.toLowerCase();
        if (!q) { m.style.display = ''; m.style.backgroundColor = ''; }
        else if (text.includes(q)) { m.style.display = ''; m.style.backgroundColor = '#fff8c6'; }
        else m.style.display = 'none';
      });
    });
  }

  // open profile modal prefill (optional)
  const openEditBtn = document.getElementById('openEditProfileBtn');
  if (openEditBtn) {
    openEditBtn.addEventListener('click', () => {
      // optional: fetch get_profile.php to prefill form fields
      fetch('get_profile.php').then(r=>r.json()).then(data=>{
        const frm = document.getElementById('editProfileForm');
        if (frm) {
          if (frm.username) frm.username.value = data.username || '';
          if (frm.about) frm.about.value = data.about || '';
        }
      }).catch(()=>{});
    });
  }

}); // DOMContentLoaded
</script>
</body>
</html>
