<!-- footer.php -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    const menuToggle = document.getElementById('menuToggle');
    const mainNav    = document.getElementById('mainNav');
    const header     = document.getElementById('header');
    const body       = document.body;

    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            menuToggle.classList.toggle('active');
            mainNav.classList.toggle('active');
            const icon = menuToggle.querySelector('i');
            if (icon.classList.contains('fa-bars')) {
                icon.classList.replace('fa-bars', 'fa-times');
                body.style.overflow = 'hidden';
            } else {
                icon.classList.replace('fa-times', 'fa-bars');
                body.style.overflow = '';
            }
        });
    }

    function getDirectChild(parent, selector) {
        for (var i = 0; i < parent.children.length; i++) {
            if (parent.children[i].matches(selector)) return parent.children[i];
        }
        return null;
    }

    function slideDown(el) {
        el.style.display    = 'block';
        el.style.overflow   = 'hidden';
        el.style.maxHeight  = '0';
        el.style.transition = 'max-height 0.35s cubic-bezier(0.4,0,0.2,1)';
        el.offsetHeight;
        el.style.maxHeight  = el.scrollHeight + 'px';
        el.addEventListener('transitionend', function h() {
            el.style.maxHeight = 'none';
            el.removeEventListener('transitionend', h);
        });
    }

    function slideUp(el) {
        el.style.overflow   = 'hidden';
        el.style.maxHeight  = el.scrollHeight + 'px';
        el.style.transition = 'max-height 0.3s cubic-bezier(0.4,0,0.2,1)';
        el.offsetHeight;
        el.style.maxHeight  = '0';
        el.addEventListener('transitionend', function h() {
            el.style.display = 'none';
            el.removeEventListener('transitionend', h);
        });
    }

    function initMobileAccordion() {
        if (window.innerWidth > 768) return;
        document.querySelectorAll('.nav-list > .nav-item > .dropdown').forEach(function(el) {
            if (el.style.display !== 'block') {
                el.style.display   = 'none';
                el.style.maxHeight = '0';
                el.style.overflow  = 'hidden';
            }
        });
        document.querySelectorAll('.submenu-item > .submenu').forEach(function(el) {
            if (el.style.display !== 'block') {
                el.style.display   = 'none';
                el.style.maxHeight = '0';
                el.style.overflow  = 'hidden';
            }
        });
    }
    initMobileAccordion();

    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            document.querySelectorAll('.dropdown, .submenu').forEach(function(el) {
                el.style.display    = '';
                el.style.maxHeight  = '';
                el.style.overflow   = '';
                el.style.transition = '';
            });
            document.querySelectorAll('.nav-item, .submenu-item').forEach(function(el) {
                el.classList.remove('open');
            });
            document.querySelectorAll('.dropdown-arrow, .submenu-arrow').forEach(function(el) {
                el.style.transform = '';
            });
            mainNav.classList.remove('active');
            if (menuToggle) menuToggle.querySelector('i').className = 'fas fa-bars';
            body.style.overflow = '';
        } else {
            initMobileAccordion();
        }
    });

    var navItems = document.querySelectorAll('.nav-list > .nav-item');

    navItems.forEach(function(item) {
        var link     = getDirectChild(item, '.nav-link');
        var dropdown = getDirectChild(item, '.dropdown');
        if (!link || !dropdown) return;

        link.addEventListener('click', function(e) {
            if (window.innerWidth > 768) return;
            e.preventDefault();
            e.stopPropagation();

            var isOpen = item.classList.contains('open');

            navItems.forEach(function(other) {
                if (other !== item && other.classList.contains('open')) {
                    other.classList.remove('open');
                    var otherArrow    = other.querySelector('.dropdown-arrow');
                    var otherDropdown = getDirectChild(other, '.dropdown');
                    if (otherArrow)    otherArrow.style.transform = '';
                    if (otherDropdown) slideUp(otherDropdown);
                    other.querySelectorAll('.submenu-item.open').forEach(function(si) {
                        si.classList.remove('open');
                        var sub = getDirectChild(si, '.submenu');
                        if (sub) slideUp(sub);
                    });
                }
            });

            var arrow = link.querySelector('.dropdown-arrow');
            if (isOpen) {
                item.classList.remove('open');
                if (arrow) arrow.style.transform = '';
                slideUp(dropdown);
            } else {
                item.classList.add('open');
                if (arrow) arrow.style.transform = 'rotate(180deg)';
                slideDown(dropdown);
                setTimeout(function() {
                    item.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }, 380);
            }
        });
    });

    document.querySelectorAll('.submenu-item').forEach(function(item) {
        var link    = getDirectChild(item, '.dropdown-item');
        var submenu = getDirectChild(item, '.submenu');
        if (!link || !submenu) return;

        link.addEventListener('click', function(e) {
            if (window.innerWidth > 768) return;
            e.preventDefault();
            e.stopPropagation();

            var isOpen = item.classList.contains('open');

            item.parentElement.querySelectorAll('.submenu-item').forEach(function(s) {
                if (s !== item && s.classList.contains('open')) {
                    s.classList.remove('open');
                    var sSub = getDirectChild(s, '.submenu');
                    if (sSub) slideUp(sSub);
                }
            });

            if (isOpen) {
                item.classList.remove('open');
                slideUp(submenu);
            } else {
                item.classList.add('open');
                slideDown(submenu);
                var parentDropdown = item.closest('.dropdown');
                if (parentDropdown && parentDropdown.style.maxHeight !== 'none') {
                    parentDropdown.style.maxHeight =
                        (parentDropdown.scrollHeight + submenu.scrollHeight) + 'px';
                }
                setTimeout(function() {
                    link.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }, 380);
            }
        });
    });

    document.querySelectorAll('.nav-link, .dropdown-item').forEach(function(link) {
        link.addEventListener('click', function() {
            var hasArrow = link.querySelector('.dropdown-arrow, .submenu-arrow');
            if (!hasArrow && window.innerWidth <= 768) {
                if (menuToggle) menuToggle.classList.remove('active');
                mainNav.classList.remove('active');
                const icon = menuToggle ? menuToggle.querySelector('i') : null;
                if (icon) icon.classList.replace('fa-times', 'fa-bars');
                body.style.overflow = '';
            }
        });
    });

    window.addEventListener('scroll', function() {
        if (header) header.classList.toggle('scrolled', window.scrollY > 50);
    });
});

// ===== TABLE ENHANCEMENT =====
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('table:not(.no-wrapper)').forEach(function(table) {
        if (!table.parentElement.classList.contains('table-wrapper')) {
            const wrapper = document.createElement('div');
            wrapper.className = 'table-wrapper';
            table.parentNode.insertBefore(wrapper, table);
            wrapper.appendChild(table);
        }
    });

    document.querySelectorAll('table th').forEach(function(header) {
        if (!header.classList.contains('no-sort')) {
            header.classList.add('sortable');
            header.addEventListener('click', function() { sortTable(header); });
        }
    });

    document.querySelectorAll('table td').forEach(function(cell) {
        const text = cell.textContent.trim().toLowerCase();
        if (['active','inactive','pending','success','error'].includes(text)) {
            const badge = document.createElement('span');
            badge.className = 'table-badge ' + text;
            badge.textContent = cell.textContent;
            cell.textContent = '';
            cell.appendChild(badge);
        }
        if (cell.querySelector('a')) {
            cell.querySelectorAll('a').forEach(function(link) {
                const lt = link.textContent.toLowerCase();
                if      (lt.includes('edit'))   link.className = 'table-action-btn edit';
                else if (lt.includes('delete')) link.className = 'table-action-btn delete';
                else if (lt.includes('view'))   link.className = 'table-action-btn view';
            });
        }
    });

    document.querySelectorAll('a[href*="delete"]').forEach(function(link) {
        link.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to delete this item?')) e.preventDefault();
        });
    });

    document.querySelectorAll('table[data-search="true"]').forEach(addTableSearch);
});

function sortTable(header) {
    const table  = header.closest('table');
    const tbody  = table.querySelector('tbody');
    const rows   = Array.from(tbody.querySelectorAll('tr'));
    const colIdx = Array.from(header.parentNode.children).indexOf(header);
    const asc    = !header.classList.contains('sorted-asc');
    table.querySelectorAll('th').forEach(th => th.classList.remove('sorted-asc','sorted-desc'));
    header.classList.add(asc ? 'sorted-asc' : 'sorted-desc');
    rows.sort((a, b) => {
        const av = a.children[colIdx].textContent.trim();
        const bv = b.children[colIdx].textContent.trim();
        return asc ? av.localeCompare(bv) : bv.localeCompare(av);
    });
    rows.forEach(row => tbody.appendChild(row));
}

function addTableSearch(table) {
    const wrapper   = table.closest('.table-wrapper');
    const searchDiv = document.createElement('div');
    searchDiv.className = 'table-search';
    searchDiv.innerHTML = `<i class="fas fa-search"></i><input type="text" placeholder="Search table...">`;
    wrapper.insertBefore(searchDiv, table);
    searchDiv.querySelector('input').addEventListener('input', function() {
        const term = this.value.toLowerCase();
        table.querySelectorAll('tbody tr').forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
        });
    });
}
</script>

<script src="assets/js/animations.js"></script>

<style>

/* ── SCROLL TOGGLE BUTTON ── */
#scrollToggleBtn {
    position: fixed;
    bottom: 20px;
    left: 20px;
    width: 50px;
    height: 50px;
    background: transparent !important;
    color: #1a3b5d;
    border: 2px solid rgba(26, 59, 93, 0.35);
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 20px;
    cursor: pointer;
    box-shadow: none !important;
    z-index: 99998;
    user-select: none;
    transition: border-color 0.3s ease, color 0.3s ease, transform 0.3s ease;
}
#scrollToggleBtn:hover {
    background: transparent !important;
    border-color: rgba(26, 59, 93, 0.65);
    color: #ff7b25;
    transform: translateY(-3px);
    box-shadow: none !important;
}

/* ── CHAT LAUNCHER WRAPPER ── */
#chatLauncher {
    position: fixed;
    bottom: 20px;
    right: 20px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 5px;
    z-index: 99999;
    user-select: none;
}

/* ── "AI Assistant" label — sits BELOW the button ── */
#chatLabel {
    color: #1a3b5d;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.3px;
    white-space: nowrap;
    pointer-events: none;
}

/* ── CHATBOT TOGGLE BUTTON ── */
#chatToggle {
    background: #1e90ff;
    color: white;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 28px;
    cursor: pointer;
    box-shadow: 0 5px 15px rgba(0,0,0,0.3);
    animation: chatFloat 2.8s ease-in-out infinite;
    position: relative;
}
#chatToggle::before {
    content: '';
    position: absolute;
    inset: -5px;
    border-radius: 50%;
    border: 3px solid rgba(30,144,255,0.5);
    animation: chatGlow 2.5s ease-in-out infinite;
    pointer-events: none;
}
@keyframes chatFloat {
    0%,100% { transform: translateY(0);    box-shadow: 0 5px 15px rgba(0,0,0,0.3); }
    50%      { transform: translateY(-8px); box-shadow: 0 14px 26px rgba(30,144,255,0.45); }
}
@keyframes chatGlow {
    0%,100% { transform: scale(1);     opacity: .65; }
    50%      { transform: scale(1.28); opacity: .08; }
}
#chatToggle .chat-dot {
    position: absolute;
    bottom: 3px; right: 3px;
    width: 13px; height: 13px;
    background: #22c55e;
    border-radius: 50%;
    border: 2px solid white;
    animation: dotBlink 2s infinite;
    pointer-events: none;
}
@keyframes dotBlink {
    0%,100% { transform: scale(1);     opacity: 1; }
    50%      { transform: scale(1.45); opacity: .55; }
}

/* ── CHAT POPUP ──
   bottom: clears button(60px) + bottom(20px) + label(18px) + gap(16px) = 114px
   height: calc so it never overflows the top of the screen.
*/
#chatPopup {
    position: fixed;
    bottom: 114px;
    right: 20px;
    width: 420px;
    height: calc(100vh - 114px - 16px); /* fills available space above launcher */
    max-height: 580px;  /* cap on tall screens                                  */
    min-height: 300px;  /* floor on very short screens                          */
    background: white;
    border-radius: 20px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
    overflow: hidden;
    z-index: 99998;
    opacity: 0;
    transform: scale(0.88) translateY(16px);
    transform-origin: bottom right;
    pointer-events: none;
    transition: opacity 0.28s ease, transform 0.32s cubic-bezier(.34,1.56,.64,1);
}
#chatPopup.open {
    opacity: 1;
    transform: scale(1) translateY(0);
    pointer-events: all;
}

/* ── RESPONSIVE ── */
@media (max-width: 460px) {
    #chatPopup {
        width: calc(100vw - 16px);
        right: 8px;
        bottom: 102px;
        height: calc(100vh - 102px - 12px);
        max-height: none;
    }
    #chatLauncher {
        right: 12px;
        bottom: 16px;
    }
    #chatToggle {
        width: 54px;
        height: 54px;
        font-size: 24px;
    }
}

</style>

<!-- FLOATING CHAT LAUNCHER -->
<div id="chatLauncher">
    <div id="chatToggle">
        🎓
        <span class="chat-dot"></span>
    </div>
    <span id="chatLabel">AI Assistant</span>
</div>

<!-- CHAT POPUP -->
<div id="chatPopup">
    <iframe src="chatbot.php" style="width:100%;height:100%;border:none;"></iframe>
</div>

<!-- SCROLL TOGGLE BUTTON -->
<div id="scrollToggleBtn" title="Scroll to Bottom">
    <i class="fas fa-chevron-down"></i>
</div>

<script>
// SCROLL BUTTON
const scrollBtn  = document.getElementById('scrollToggleBtn');
const scrollIcon = scrollBtn.querySelector('i');

function updateScrollButton() {
    if (window.scrollY < 100) {
        scrollIcon.className = 'fas fa-chevron-down';
        scrollBtn.title = 'Scroll to Bottom';
    } else {
        scrollIcon.className = 'fas fa-chevron-up';
        scrollBtn.title = 'Scroll to Top';
    }
}
window.addEventListener('scroll', updateScrollButton);
updateScrollButton();

scrollBtn.addEventListener('click', function() {
    window.scrollTo({
        top: window.scrollY < 100 ? document.body.scrollHeight : 0,
        behavior: 'smooth'
    });
});

// CHATBOT TOGGLE
const chatToggle   = document.getElementById('chatToggle');
const chatLauncher = document.getElementById('chatLauncher');
const chatPopup    = document.getElementById('chatPopup');
let chatOpen = false;

chatToggle.addEventListener('click', function(e) {
    e.stopPropagation();
    chatOpen = !chatOpen;
    chatPopup.classList.toggle('open', chatOpen);
});
document.addEventListener('click', function(e) {
    if (chatOpen && !chatPopup.contains(e.target) && !chatLauncher.contains(e.target)) {
        chatOpen = false;
        chatPopup.classList.remove('open');
    }
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && chatOpen) {
        chatOpen = false;
        chatPopup.classList.remove('open');
    }
});
</script>

</body>
</html>