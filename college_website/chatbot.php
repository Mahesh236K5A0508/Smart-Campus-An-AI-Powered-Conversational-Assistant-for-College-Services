<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Ideal Institute Assistant</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',Roboto,sans-serif; }
  html, body {
    height:100%; overflow:hidden;
    background:#f0f4f8;
  }
  body {
    display:flex; justify-content:center; align-items:center;
    height:100dvh; min-height:100dvh;
  }

  .chat-container {
    width:420px;
    height:100dvh; max-height:700px; min-height:520px;
    background:linear-gradient(135deg,#FFDAB9,#87CEFA);
    border-radius:28px; display:flex; flex-direction:column;
    overflow:hidden; box-shadow:0 12px 40px rgba(0,0,0,0.22);
    position:relative; animation:fadeIn 0.4s ease-out;
  }
  @media (max-width:460px) {
    .chat-container {
      width:100vw; height:100dvh; max-height:100dvh;
      border-radius:0;
    }
    body { align-items:flex-start; }
  }
  @keyframes fadeIn {
    0%  { opacity:0; transform:translateY(16px) scale(0.97); }
    100%{ opacity:1; transform:translateY(0) scale(1); }
  }

  /* ── HEADER ── */
  .chat-header {
    background:rgba(255,255,255,0.35);
    backdrop-filter:blur(8px);
    color:#1a1a2e; padding:12px 16px;
    display:flex; justify-content:space-between; align-items:center;
    border-bottom:1px solid rgba(255,255,255,0.5);
    flex-shrink:0;
  }
  .header-left { display:flex; align-items:center; gap:10px; }
  .bot-avatar {
    width:36px; height:36px; border-radius:50%;
    background:linear-gradient(135deg,#FF8C00,#1e90ff);
    display:flex; align-items:center; justify-content:center;
    font-size:18px; flex-shrink:0;
    box-shadow:0 2px 8px rgba(0,0,0,0.15);
  }
  .header-text h3 { font-size:14px; font-weight:700; color:#1a1a2e; line-height:1.2; }
  .header-text .status {
    font-size:11px; color:#2ecc71; font-weight:500;
    display:flex; align-items:center; gap:4px;
  }
  .status-dot {
    width:6px; height:6px; background:#2ecc71;
    border-radius:50%; animation:pulse 2s infinite;
  }
  @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:0.4} }

  .header-controls { display:flex; align-items:center; gap:6px; }
  .header-controls select {
    padding:4px 7px; border-radius:12px; border:1px solid rgba(0,0,0,0.1);
    font-size:12px; font-weight:600; cursor:pointer;
    background:white; color:#1a1a2e; outline:none;
  }
  .icon-btn {
    width:30px; height:30px; border-radius:50%; border:none;
    background:rgba(255,255,255,0.6); cursor:pointer;
    font-size:15px; display:flex; align-items:center; justify-content:center;
    transition:background 0.2s, transform 0.15s;
  }
  .icon-btn:hover { background:rgba(255,255,255,0.9); transform:scale(1.08); }

  /* ── MESSAGES ── */
  .chat-messages {
    flex:1 1 0; min-height:0;
    padding:14px 14px 8px; overflow-y:auto;
    display:flex; flex-direction:column; gap:8px;
    scroll-behavior:smooth;
  }
  .chat-messages::-webkit-scrollbar { width:4px; }
  .chat-messages::-webkit-scrollbar-thumb { background:rgba(0,0,0,0.15); border-radius:4px; }

  .message {
    max-width:80%; padding:10px 14px;
    border-radius:18px; line-height:1.6;
    word-break:break-word; overflow-wrap:anywhere;
    font-size:13.5px; position:relative;
  }
  .message.bot {
    background:white; align-self:flex-start;
    color:#1a1a2e; border-bottom-left-radius:4px;
    box-shadow:0 1px 4px rgba(0,0,0,0.08);
    animation:slideLeft 0.25s ease-out;
  }
  .message.user {
    background:linear-gradient(135deg,#1e90ff,#0066cc);
    color:white; align-self:flex-end;
    border-bottom-right-radius:4px;
    box-shadow:0 1px 4px rgba(0,0,0,0.15);
    animation:slideRight 0.25s ease-out;
  }
  .message.error-msg {
    background:#fff0f0; color:#c0392b;
    border:1px solid #f5c6cb; align-self:flex-start;
    border-bottom-left-radius:4px; font-size:13px;
  }

  @keyframes slideLeft  { from{opacity:0;transform:translateX(-18px)} to{opacity:1;transform:translateX(0)} }
  @keyframes slideRight { from{opacity:0;transform:translateX(18px)}  to{opacity:1;transform:translateX(0)} }

  /* Timestamp under messages */
  .msg-time {
    font-size:10px; opacity:0.5; margin-top:3px;
    text-align:right;
  }
  .message.user .msg-time { color:rgba(255,255,255,0.8); }
  .message.bot  .msg-time { color:#888; }

  /* ── QUICK CHIPS ── */
  .chips-wrap {
    padding:0 14px 8px; display:flex; flex-wrap:wrap; gap:6px; flex-shrink:0;
  }
  .chip {
    background:rgba(255,255,255,0.75); border:1px solid rgba(0,0,0,0.1);
    border-radius:20px; padding:5px 12px; font-size:12px; cursor:pointer;
    color:#1a1a2e; font-weight:500; transition:background 0.2s, transform 0.15s;
    white-space:nowrap;
  }
  .chip:hover { background:white; transform:scale(1.04); }

  /* ── INPUT AREA ── */
  .chat-input-area {
    padding:10px 12px; display:flex; gap:7px; align-items:center;
    border-top:1px solid rgba(255,255,255,0.5);
    background:rgba(255,255,255,0.3);
    backdrop-filter:blur(6px);
    flex-shrink:0;
  }
  .chat-input {
    flex:1; padding:10px 14px; border-radius:22px;
    border:1.5px solid rgba(0,0,0,0.12); outline:none;
    font-size:13.5px; background:white;
    transition:border-color 0.2s;
  }
  .chat-input:focus { border-color:#1e90ff; }
  .chat-input:disabled { background:#f5f5f5; cursor:not-allowed; }

  .voice-btn {
    width:36px; height:36px; border-radius:50%; border:none;
    background:rgba(255,255,255,0.7); cursor:pointer; font-size:16px;
    display:flex; align-items:center; justify-content:center;
    transition:background 0.2s, transform 0.15s;
    flex-shrink:0;
  }
  .voice-btn:hover { background:white; transform:scale(1.08); }
  .voice-btn.recording {
    background:#ff4444 !important; animation:micPulse 0.7s infinite;
  }
  @keyframes micPulse {
    0%,100%{transform:scale(1)} 50%{transform:scale(1.2)}
  }

  .send-btn {
    width:38px; height:38px; border-radius:50%; border:none;
    background:linear-gradient(135deg,#FF8C00,#FFB347);
    color:white; cursor:pointer; font-size:17px;
    display:flex; align-items:center; justify-content:center;
    transition:transform 0.18s, opacity 0.2s;
    box-shadow:0 2px 8px rgba(255,140,0,0.35);
    flex-shrink:0;
  }
  .send-btn:hover:not(:disabled) { transform:scale(1.1); }
  .send-btn:disabled { opacity:0.45; cursor:not-allowed; transform:none; }

  /* ── TYPING INDICATOR ── */
  .typing-dots { display:flex; gap:4px; padding:2px 0; align-items:center; }
  .typing-dots span {
    width:7px; height:7px; background:#bbb;
    border-radius:50%; animation:bounce 1.2s infinite;
  }
  .typing-dots span:nth-child(2){ animation-delay:0.2s; }
  .typing-dots span:nth-child(3){ animation-delay:0.4s; }
  @keyframes bounce {
    0%,60%,100%{transform:translateY(0)} 30%{transform:translateY(-7px)}
  }

  /* ── CLEAR CHAT CONFIRM ── */
  .clear-confirm {
    position:absolute; top:58px; right:10px; z-index:99;
    background:white; border-radius:12px; padding:12px 16px;
    box-shadow:0 4px 20px rgba(0,0,0,0.18);
    font-size:13px; color:#333; display:none;
    border:1px solid #eee; min-width:180px;
  }
  .clear-confirm p { margin-bottom:10px; font-weight:600; }
  .clear-confirm .btn-row { display:flex; gap:8px; }
  .clear-confirm button {
    flex:1; padding:6px; border-radius:8px; border:none;
    cursor:pointer; font-size:12px; font-weight:600;
  }
  .btn-yes { background:#e74c3c; color:white; }
  .btn-no  { background:#ecf0f1; color:#333; }
</style>
</head>
<body>

<div class="chat-container">

  <!-- HEADER -->
  <div class="chat-header">
    <div class="header-left">
      <div class="bot-avatar">🎓</div>
      <div class="header-text">
        <h3>Ideal Institute Assistant</h3>
        <div class="status"><span class="status-dot"></span>Online</div>
      </div>
    </div>
    <div class="header-controls">
      <select id="languageSelector" title="Select language">
        <option value="en" selected>English</option>
        <option value="hi">हिंदी</option>
        <option value="te">తెలుగు</option>
      </select>
      <button id="muteBtn"  class="icon-btn" title="Toggle voice">🔇</button>
      <button id="clearBtn" class="icon-btn" title="Clear chat">🗑️</button>
    </div>
  </div>

  <!-- CLEAR CONFIRM POPUP -->
  <div class="clear-confirm" id="clearConfirm">
    <p>Clear all messages?</p>
    <div class="btn-row">
      <button class="btn-yes" id="clearYes">Yes, clear</button>
      <button class="btn-no"  id="clearNo">Cancel</button>
    </div>
  </div>

  <!-- MESSAGES -->
  <div class="chat-messages" id="chatMessages"></div>

  <!-- QUICK SUGGESTION CHIPS -->
  <div class="chips-wrap" id="chipsWrap">
    <span class="chip" data-msg="What courses are offered?">📚 Courses</span>
    <span class="chip" data-msg="Tell me about placements">💼 Placements</span>
    <span class="chip" data-msg="Who is the Principal?">👤 Principal</span>
    <span class="chip" data-msg="Tell me about CSE department">🖥️ CSE</span>
    <span class="chip" data-msg="What is the NAAC grade?">🏆 NAAC</span>
  </div>

  <!-- INPUT -->
  <div class="chat-input-area">
    <input type="text" id="chatInput" class="chat-input" placeholder="Ask me anything about IIT…" autocomplete="off" />
    <button id="voiceBtn" class="voice-btn" title="Voice Input">🎤</button>
    <button id="sendBtn"  class="send-btn"  title="Send">➤</button>
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
<script>
// ── ELEMENTS ──────────────────────────────────────
const chatMessages     = document.getElementById('chatMessages');
const chatInput        = document.getElementById('chatInput');
const sendBtn          = document.getElementById('sendBtn');
const voiceBtn         = document.getElementById('voiceBtn');
const muteBtn          = document.getElementById('muteBtn');
const clearBtn         = document.getElementById('clearBtn');
const clearConfirm     = document.getElementById('clearConfirm');
const chipsWrap        = document.getElementById('chipsWrap');
const languageSelector = document.getElementById('languageSelector');
const synthesis        = window.speechSynthesis;

let isMuted   = true;
let isSending = false;   // prevent double-send

// ── CONVERSATION HISTORY (English, sent to API) ───
// FIX: this is the authoritative source of truth.
// The current user message is added BEFORE the API call,
// so the API always receives the full up-to-date history.
let conversationHistory = [];
const MAX_HISTORY_TURNS = 15;

function addToHistory(role, content) {
  conversationHistory.push({ role, content });
  if (conversationHistory.length > MAX_HISTORY_TURNS * 2) {
    conversationHistory = conversationHistory.slice(-MAX_HISTORY_TURNS * 2);
  }
}

// ── SESSION STORAGE ───────────────────────────────
function saveChatHistory() {
  const msgs = [];
  chatMessages.querySelectorAll('.message').forEach(el => {
    const originalText = el.getAttribute('data-original') || el.textContent;
    msgs.push({ text: originalText, sender: el.classList.contains('user') ? 'user' : 'bot' });
  });
  try {
    sessionStorage.setItem('chatHistory', JSON.stringify(msgs));
    sessionStorage.setItem('convHistory', JSON.stringify(conversationHistory));
  } catch(e) {}
}

function loadChatHistory() {
  const history  = sessionStorage.getItem('chatHistory');
  const convHist = sessionStorage.getItem('convHistory');
  if (convHist) {
    try { conversationHistory = JSON.parse(convHist); } catch(e) {}
  }
  if (history) {
    try {
      const parsed = JSON.parse(history);
      if (parsed.length > 0) {
        parsed.forEach(({ text, sender }) => addMessage(text, sender, false));
        hideChips(); // hide chips if there's prior history
        setTimeout(() => chatInput.focus(), 100);
        return;
      }
    } catch(e) {}
  }
  // Fresh start
  addMessage("Hello! 👋 I'm the Ideal Institute of Technology assistant. How can I help you? 😊", "bot", false);

  // Auto-focus the input box so user can type immediately
  setTimeout(() => chatInput.focus(), 100);
}

// ── TRANSLATION ───────────────────────────────────
async function translateText(text, targetLang) {
  if (targetLang === 'en') return text;
  const url = `https://translate.googleapis.com/translate_a/single?client=gtx&sl=auto&tl=${targetLang}&dt=t&q=${encodeURIComponent(text)}`;
  try {
    const res  = await fetch(url);
    const data = await res.json();
    return data[0].map(item => item[0]).join('');
  } catch(e) { return text; }
}

// ── TTS ───────────────────────────────────────────
function speakText(text) {
  synthesis.cancel();
  if (isMuted) return;
  const utter = new SpeechSynthesisUtterance(text);
  const lang  = languageSelector.value;
  utter.lang  = lang === 'en' ? 'en-US' : lang === 'hi' ? 'hi-IN' : 'te-IN';
  utter.rate  = 0.95;
  synthesis.speak(utter);
}
window.addEventListener("beforeunload", () => synthesis.cancel());
document.addEventListener("visibilitychange", () => { if (document.hidden) synthesis.cancel(); });

// ── CHIPS ─────────────────────────────────────────
function hideChips() { chipsWrap.style.display = 'none'; }

chipsWrap.querySelectorAll('.chip').forEach(chip => {
  chip.addEventListener('click', () => {
    const msg = chip.getAttribute('data-msg');
    if (!msg || isSending) return;
    chatInput.value = msg;
    hideChips();
    sendMessage();
  });
});

// ── FORMAT BOT TEXT ───────────────────────────────
// FIX: sanitize text before inserting as HTML to prevent XSS
function escapeHtml(str) {
  return str
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function formatBotText(text) {
  // Strip any leftover markdown bold/italic/heading chars
  text = text.replace(/\*\*(.+?)\*\*/g, '$1');
  text = text.replace(/\*(.+?)\*/g,     '$1');
  text = text.replace(/__(.+?)__/g,     '$1');
  text = text.replace(/^#{1,3}\s+/gm,  '');

  // Ensure numbered list items each start on their own line
  text = text.replace(/(\d+\.\s+[^\n]+?)(?=\s*\d+\.\s)/g, '$1\n');
  // Ensure dash list items each start on their own line
  text = text.replace(/([^\n])([ \t]*[-•]\s)/g, '$1\n$2');

  const lines = text.split('\n');
  let html = '';

  for (const rawLine of lines) {
    const line = rawLine.trim();
    if (!line) {
      if (html) html += '<div style="height:4px"></div>';
      continue;
    }
    const safe = escapeHtml(line);
    if (/^\d+\./.test(line)) {
      const numMatch = line.match(/^(\d+\.)\s*(.*)/s);
      const num  = escapeHtml(numMatch[1]);
      const rest = escapeHtml(numMatch[2] || '');
      html += `<div style="padding:2px 0 2px 4px"><span style="font-weight:700;color:#1a1a2e;margin-right:5px">${num}</span>${rest}</div>`;
    } else if (/^[-•]/.test(line)) {
      const item = escapeHtml(line.replace(/^[-•]\s*/, ''));
      html += `<div style="padding:2px 0 2px 10px;display:flex;gap:6px"><span style="color:#FF8C00;flex-shrink:0">•</span><span>${item}</span></div>`;
    } else {
      html += `<div style="padding:1px 0">${safe}</div>`;
    }
  }
  return html || `<div>${escapeHtml(text)}</div>`;
}

// ── TIME LABEL ────────────────────────────────────
function timeLabel() {
  const d = new Date();
  return d.getHours().toString().padStart(2,'0') + ':' + d.getMinutes().toString().padStart(2,'0');
}

// ── ADD MESSAGE ───────────────────────────────────
function addMessage(text, sender = 'bot', save = true, isError = false) {
  const msgDiv     = document.createElement('div');
  msgDiv.className = 'message ' + sender + (isError ? ' error-msg' : '');
  msgDiv.setAttribute('data-original', text);

  const content = document.createElement('div');
  if (sender === 'bot') {
    content.innerHTML = isError
      ? `<div>⚠️ ${escapeHtml(text)}</div>`
      : formatBotText(text);
  } else {
    content.textContent = text;
  }

  // Add timestamp
  const ts = document.createElement('div');
  ts.className = 'msg-time';
  ts.textContent = timeLabel();

  msgDiv.appendChild(content);
  msgDiv.appendChild(ts);
  chatMessages.appendChild(msgDiv);
  chatMessages.scrollTop = chatMessages.scrollHeight;
  if (save) saveChatHistory();
  if (sender === 'bot' && !isError) speakText(text);
}

// ── TYPING INDICATOR ──────────────────────────────
function showTyping() {
  if (document.getElementById('typingIndicator')) return;
  const div = document.createElement('div');
  div.className = 'message bot';
  div.id = 'typingIndicator';
  div.innerHTML = '<div class="typing-dots"><span></span><span></span><span></span></div>';
  chatMessages.appendChild(div);
  chatMessages.scrollTop = chatMessages.scrollHeight;
}
function hideTyping() {
  const t = document.getElementById('typingIndicator');
  if (t) t.remove();
}

// ── SET LOADING STATE ─────────────────────────────
function setLoading(on) {
  isSending = on;
  sendBtn.disabled  = on;
  chatInput.disabled = on;
  if (on) chatInput.placeholder = 'Please wait…';
  else {
    chatInput.placeholder = 'Ask me anything about IIT…';
    setTimeout(() => chatInput.focus(), 50);
  }
}

// ── SEND MESSAGE ──────────────────────────────────
async function sendMessage() {
  const msg = chatInput.value.trim();
  if (!msg || isSending) return;

  synthesis.cancel();
  hideChips();
  addMessage(msg, 'user');
  chatInput.value = '';
  setLoading(true);
  showTyping();

  try {
    const userLang = languageSelector.value;

    // Translate user message to English for the API
    const msgEn = userLang !== 'en' ? await translateText(msg, 'en') : msg;

    // FIX: Add the user's message to history BEFORE building apiHistory snapshot,
    // so the API always receives the current message in context too.
    addToHistory("user", msgEn);
    const apiHistory = conversationHistory.slice(0, -1); // history EXCLUDING current msg
    // (current msg is sent as req.message, not as part of history array)

    const isLocal = window.location.hostname === "localhost" || window.location.hostname === "127.0.0.1";
    const backendUrl = isLocal
      ? "http://127.0.0.1:8000/chat"
      : window.location.origin + "/chatbot_backend/chat";

    const res = await axios.post(backendUrl, {
      message: msgEn,
      history: apiHistory
    });

    hideTyping();
    setLoading(false);

    let botText = (res.data && res.data.answer) ? res.data.answer.trim() : "";
    if (!botText) botText = "Sorry, I couldn't get a response. Please try again.";

    // Add assistant reply to history (English)
    addToHistory("assistant", botText);

    // Translate to user language if needed
    if (userLang !== 'en') {
      botText = await translateText(botText, userLang);
    }

    addMessage(botText, 'bot');

  } catch(err) {
    hideTyping();
    setLoading(false);
    const errMsg = err.response
      ? `Server error (${err.response.status}). Please try again.`
      : "Connection error. Please check your network and try again.";
    addMessage(errMsg, 'bot', true, true);
    // Remove the user message we added to history since the call failed
    if (conversationHistory.length && conversationHistory[conversationHistory.length-1].role === 'user') {
      conversationHistory.pop();
    }
    console.error('Chat error:', err);
  }
}

// ── MUTE TOGGLE ───────────────────────────────────
muteBtn.addEventListener('click', () => {
  isMuted = !isMuted;
  muteBtn.textContent = isMuted ? '🔇' : '🔊';
  if (isMuted) synthesis.cancel();
});

// ── CLEAR CHAT ────────────────────────────────────
clearBtn.addEventListener('click', () => {
  clearConfirm.style.display = clearConfirm.style.display === 'block' ? 'none' : 'block';
});
document.getElementById('clearNo').addEventListener('click', () => {
  clearConfirm.style.display = 'none';
});
document.getElementById('clearYes').addEventListener('click', () => {
  clearConfirm.style.display = 'none';
  chatMessages.innerHTML = '';
  conversationHistory = [];
  try { sessionStorage.removeItem('chatHistory'); sessionStorage.removeItem('convHistory'); } catch(e) {}
  chipsWrap.style.display = 'flex';
  addMessage("Chat cleared! 👋 How can I help you today?", 'bot', false);
});
// Close confirm if clicked outside
document.addEventListener('click', (e) => {
  if (!clearConfirm.contains(e.target) && e.target !== clearBtn) {
    clearConfirm.style.display = 'none';
  }
});

// ── SEND BUTTON & ENTER KEY ───────────────────────
sendBtn.addEventListener('click', sendMessage);
chatInput.addEventListener('keydown', e => {
  if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
});

// ── VOICE INPUT ───────────────────────────────────
const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
if (SpeechRecognition) {
  voiceBtn.addEventListener('click', () => {
    if (isSending) return;
    const recognition = new SpeechRecognition();
    const lang = languageSelector.value;
    recognition.lang = lang === 'en' ? 'en-US' : lang === 'hi' ? 'hi-IN' : 'te-IN';
    recognition.continuous     = false;
    recognition.interimResults = false;

    voiceBtn.textContent = '🔴';
    voiceBtn.classList.add('recording');
    recognition.start();

    recognition.onresult = (e) => {
      chatInput.value = e.results[0][0].transcript;
      voiceBtn.textContent = '🎤';
      voiceBtn.classList.remove('recording');
      sendMessage();
    };
    recognition.onend = () => {
      voiceBtn.textContent = '🎤';
      voiceBtn.classList.remove('recording');
    };
    recognition.onerror = (e) => {
      voiceBtn.textContent = '🎤';
      voiceBtn.classList.remove('recording');
      if (e.error === 'not-allowed') {
        alert("Microphone access denied.\nClick 🔒 in the address bar → Allow Microphone → Reload.");
      } else if (e.error !== 'no-speech') {
        console.warn("Voice error:", e.error);
      }
    };
  });
} else {
  voiceBtn.style.display = 'none';
}

// ── INIT ──────────────────────────────────────────
window.onload = loadChatHistory;
</script>
</body>
</html>