@extends('layouts.client-portal')
@section('content')

<div class="portal-greeting">
    <h1>AI Chat Pre-Consultation</h1>
    <p>Chat with the Furrhouse assistant before your visit.</p>
</div>

<link rel="stylesheet" href="{{ asset('css/ai-chat.css') }}?v={{ @filemtime(public_path('css/ai-chat.css')) }}">

<div class="chat-wrap">
    <div class="chat-header">
        <img src="{{ asset('images/furrhouse-logo.jpeg') }}" alt="">
        <div>
            <div class="title">Furrhouse Assistant</div>
            <div class="status">Online</div>
        </div>
        <button type="button" id="newChat" class="chip-btn" style="margin-left:auto;" title="Clear this conversation and start a new one">New chat</button>
    </div>

    <div class="chat-body" id="chatBody"></div>

    <div class="chat-quickbar">
        <button class="chip-btn" data-quick="hours">Clinic Hours</button>
        <button class="chip-btn" data-quick="price">Grooming Price</button>
        <button class="chip-btn" data-quick="location">Location</button>
        <button class="chip-btn" data-quick="book">Book Appointment</button>
    </div>

    <form class="chat-input-row" id="chatForm" autocomplete="off">
        <input type="text" id="chatInput" maxlength="500" placeholder="Ask about pet health, prices, booking...">
        <button type="submit" id="chatSend" aria-label="Send">&#10148;</button>
    </form>
</div>

<p style="font-size:0.78rem; color:#8a877c; margin-top:10px;">
    Please don't include personal details such as names or phone numbers. This chat gives general pet-care guidance and screening only. It is not a diagnosis, so please see the vet for any concern.
</p>

<div class="chat-confirm" id="newChatConfirm" role="dialog" aria-modal="true" aria-labelledby="newChatTitle">
    <div class="chat-confirm-box">
        <h3 id="newChatTitle">Start a new chat?</h3>
        <p>Are you sure you want to start a new chat? The current conversation will be cleared.</p>
        <div class="chat-confirm-actions">
            <button type="button" class="cancel" id="newChatCancel">Cancel</button>
            <button type="button" class="ok" id="newChatOk">Yes, start new chat</button>
        </div>
    </div>
</div>

<script>
const csrfToken = "{{ csrf_token() }}";
const chatUrl = "{{ route('client.pre_consult.chat') }}";
const clientPets = @json($pets->map(fn($p) => ['id' => $p->id, 'name' => $p->pet_name, 'species' => $p->species]));
const commonSpecies = @json($commonSpecies);
const symptomsBySpecies = @json($symptomsBySpecies);
const bookUrl = "{{ route('client.book') }}";

// The conversation is kept in this browser so it is still here after opening another page or tab.
const STORE_KEY = 'furrhouse-chat-{{ auth()->id() }}';
const STORE_DAYS = 7;

const chatBody = document.getElementById('chatBody');
const chatForm = document.getElementById('chatForm');
const chatInput = document.getElementById('chatInput');
const chatSend = document.getElementById('chatSend');
const defaultPlaceholder = 'Ask about pet health, prices, booking...';

// mode 'faq'      = typed text is a question for the assistant
// mode 'describe' = typed text is the pet's symptoms
function newContext() { return { petId: null, petName: null, species: null, symptoms: [], mode: 'faq' }; }
let context = newContext();

// The last few question/answer turns, so follow-up questions make sense.
let faqHistory = [];

// Everything that comes from the AI or the user goes through esc() before
// it is placed inside HTML.
function esc(s) {
    const d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
}

function scrollDown() { chatBody.scrollTop = chatBody.scrollHeight; }

function botMessage(html, chips = null) {
    const row = document.createElement('div');
    row.className = 'msg-row bot';
    row.innerHTML = `<div class="msg-avatar">🐾</div><div class="msg-bubble">${html}</div>`;
    chatBody.appendChild(row);
    if (chips) {
        const chipWrap = document.createElement('div');
        chipWrap.className = 'chip-row';
        chipWrap.style.marginLeft = '34px';
        chips.forEach(chip => chipWrap.appendChild(chip));
        chatBody.appendChild(chipWrap);
    }
    scrollDown();
}

function userMessage(text) {
    const row = document.createElement('div');
    row.className = 'msg-row user';
    row.innerHTML = `<div class="msg-avatar"></div><div class="msg-bubble">${esc(text)}</div>`;
    chatBody.appendChild(row);
    scrollDown();
}

function makeChip(label, action, data = {}, extraClass = '') {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'chip-btn ' + extraClass;
    btn.textContent = label;
    btn.dataset.action = action;
    Object.entries(data).forEach(([k, v]) => { btn.dataset[k] = v; });
    return btn;
}

function disableChipsIn(row) {
    row.querySelectorAll('button').forEach(b => b.disabled = true);
}

function typingIndicator() {
    const row = document.createElement('div');
    row.className = 'msg-row bot';
    row.id = 'typingRow';
    row.innerHTML = `<div class="msg-avatar"></div><div class="msg-bubble typing-dots"><span></span><span></span><span></span></div>`;
    chatBody.appendChild(row);
    scrollDown();
}

function removeTyping() { document.getElementById('typingRow')?.remove(); }

function setBusy(busy) {
    chatInput.disabled = busy;
    chatSend.disabled = busy;
    if (!busy) chatInput.focus();
}

function setMode(mode) {
    context.mode = mode;
    chatInput.placeholder = mode === 'describe'
        ? `Describe ${context.petName || 'your pet'}'s symptoms...`
        : defaultPlaceholder;
}

function postChat(payload) {
    return fetch(chatUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json',
        },
        body: JSON.stringify(payload),
    }).then(async r => ({ ok: r.ok, status: r.status, data: await r.json().catch(() => ({})) }));
}

// ---------- Quick bar (always available) ----------
document.querySelectorAll('.chat-quickbar [data-quick]').forEach(btn => {
    btn.addEventListener('click', () => {
        const answers = {
            hours: ["What time is the vet open?", "We're open Monday to Saturday, 7:00 AM – 6:00 PM, with a lunch break from 12:00 to 1:00 PM. Closed on Sundays and holidays."],
            price: ["How much does grooming cost?", "Grooming starts at ₱600, depending on your pet's size and coat condition."],
            location: ["Where is the clinic located?", "Furrhouse Veterinary Clinic — ask the front desk for the exact address, or check our contact page."],
            book: ["I'd like to book an appointment.", null],
        };
        const [userText, botText] = answers[btn.dataset.quick];
        userMessage(userText);
        if (botText) {
            setTimeout(() => botMessage(esc(botText)), 350);
        } else {
            setTimeout(() => {
                botMessage(`Sure! <a href="${bookUrl}">Click here to book an appointment</a>.`);
            }, 350);
        }
    });
});

// ---------- Typed messages ----------
chatForm.addEventListener('submit', (e) => {
    e.preventDefault();
    const text = chatInput.value.trim();
    if (!text) return;
    chatInput.value = '';

    if (context.mode === 'describe') {
        submitDescription(text);
    } else {
        askQuestion(text);
    }
});

// A pet-health or clinic question, answered by the AI.
function askQuestion(text) {
    userMessage(text);
    setBusy(true);
    typingIndicator();
    postChat({ message: text, history: faqHistory.slice(-6) })
        .then(res => {
            removeTyping();
            setBusy(false);
            if (res.status === 429) { botMessage(esc(res.data.error)); return; }
            const reply = res.data.reply;
            if (!reply) {
                botMessage("Sorry, I can't answer that right now. Please use the quick buttons or ask the front desk.");
                return;
            }
            faqHistory.push({ role: 'user', text: text }, { role: 'model', text: reply });
            botMessage(esc(reply).replace(/\n/g, '<br>'));
        })
        .catch(() => {
            removeTyping();
            setBusy(false);
            botMessage("Sorry, I couldn't reach the assistant. Please use the quick buttons or ask the front desk.");
        });
}

// ---------- Conversation flow ----------
function startFlow() {
    setMode('faq');
    const chip = makeChip('My pet is not feeling well', 'sick');
    botMessage(
        "Hi! I'm the Furrhouse assistant. You can ask me about pet health and care or about the clinic, or I can help with a pre-consultation for your pet. What can I help you with today?",
        [chip]
    );
}

function askWhichPet() {
    if (clientPets.length === 0) {
        botMessage(
            "It looks like you don't have any pets registered yet. I'll need a registered pet on file to save this check to their record.",
            [makeChip('Register a pet', 'go', { href: "{{ route('client.my_pets') }}" })]
        );
        return;
    }

    const chips = clientPets.map(pet => makeChip(`${pet.name} (${pet.species || 'unknown'})`, 'pet', { petId: pet.id }));
    botMessage('Oh no, sorry to hear that. Which pet is this about?', chips);
}

function checkSpecies(species) {
    const normalized = (species || '').trim().toLowerCase();
    const matched = commonSpecies.find(sp => sp.toLowerCase() === normalized);

    if (!matched || !context.petId) {
        botMessage(
            `I'm not able to check symptoms for that type of pet through this tool yet — it's best to bring ${esc(context.petName || 'your pet')} in so a vet can take a proper look. Would you like to book an appointment?`,
            [makeChip('Book an appointment', 'go', { href: bookUrl })]
        );
        return;
    }
    context.species = matched; // canonical name, matches symptomsBySpecies keys
    askDescribe();
}

// Main path: the owner types what they noticed.
function askDescribe() {
    setMode('describe');
    chatInput.focus();
    botMessage(
        `Got it, ${esc(context.petName || 'your pet')}. Please type the symptoms you've noticed: what is happening, since when, and anything else that seems unusual. You can write in English or Filipino.`,
        [makeChip('Pick from a checklist instead', 'checklist')]
    );
}

function submitDescription(text) {
    userMessage(text);
    setBusy(true);
    typingIndicator();
    postChat({ pet_id: context.petId, species: context.species, description: text })
        .then(res => {
            removeTyping();
            setBusy(false);
            if (res.status === 429) { botMessage(esc(res.data.error)); return; }
            if (!res.ok) { botMessage('Sorry, something went wrong. Please try again or contact the clinic directly.'); return; }
            if (res.data.ai_unavailable) { useChecklistFallback(); return; }
            showResult(res.data);
        })
        .catch(() => {
            removeTyping();
            setBusy(false);
            botMessage('Sorry, something went wrong. Please try again or contact the clinic directly.');
        });
}

// AI is down: fall back to the clickable symptom checklist.
function useChecklistFallback() {
    setMode('faq');
    botMessage("Our AI assistant isn't available right now, so let's use the symptom checklist instead.");
    setTimeout(() => askChecklist(context.species), 400);
}

// ---------- Checklist (fallback) ----------
function askChecklist(species) {
    context.symptoms = [];
    const options = symptomsBySpecies[species] || [];

    const row = document.createElement('div');
    row.className = 'msg-row bot';
    row.innerHTML = `<div class="msg-avatar"></div><div class="msg-bubble">
        Select the symptoms you've noticed for ${esc(context.petName || 'your pet')}, then tap "That's all" when done.
    </div>`;
    chatBody.appendChild(row);

    const chipWrap = document.createElement('div');
    chipWrap.className = 'chip-row';
    chipWrap.style.marginLeft = '34px';

    options.forEach(symptom => {
        chipWrap.appendChild(makeChip(symptom, 'symptom', { symptom }));
    });

    const finishBtn = makeChip("That's all", 'finish', {}, 'finish');
    finishBtn.disabled = true;
    chipWrap.appendChild(finishBtn);

    chatBody.appendChild(chipWrap);
    scrollDown();
}

function submitSymptoms() {
    typingIndicator();
    postChat({ pet_id: context.petId, species: context.species, symptoms: context.symptoms })
        .then(res => {
            removeTyping();
            if (res.status === 429) { botMessage(esc(res.data.error)); return; }
            if (!res.ok) { botMessage('Sorry, something went wrong saving that. Please try again or contact the clinic directly.'); return; }
            showResult(res.data);
        })
        .catch(() => {
            removeTyping();
            botMessage('Sorry, something went wrong saving that. Please try again or contact the clinic directly.');
        });
}

// ---------- Result (same card for typed and checklist) ----------
function showResult(result) {
    setMode('faq');

    const chips = [
        makeChip('Book an appointment', 'go', { href: bookUrl }),
        makeChip('Start over', 'startover'),
    ];
    // A red (High urgency) result: offer the emergency booking, with this pet already chosen.
    if (result.urgency === 'High' && context.petId) {
        chips.unshift(makeChip('Book an ER visit', 'go', { href: bookUrl + '?er=1&pet=' + context.petId }));
    }
    if (result.message) {
        // Emergency, or no clear match: message only, no ranked condition.
        botMessage(`${esc(result.message)}<br><em>${esc(result.suggested_action)}</em>`, chips);
        return;
    }

    let html = `Based on what you've shared, the most likely possibility is:
        <br><strong>${esc(result.top_condition)}</strong>`;

    if (result.summary) {
        html += `<br><br>${esc(result.summary)}`;
    }

    if (result.other_possible && result.other_possible.length > 0) {
        html += `<br><br>Other possibilities to keep in mind: <ul>${result.other_possible.map(c => `<li>${esc(c)}</li>`).join('')}</ul>`;
    }

    html += `<br><em>This isn't a diagnosis — please discuss it with the vet.</em><br><em>${esc(result.suggested_action)}</em>`;

    if (result.source === 'ai') {
        html += `<br><small style="color:#8a877c;">AI-assisted screening</small>`;
    }

    botMessage(html, chips);
}

// ---------- Chip clicks (one handler, so restored chips work too) ----------
function startOver() {
    try { localStorage.removeItem(STORE_KEY); } catch (e) {}
    chatBody.innerHTML = '';
    context = newContext();
    faqHistory = [];
    setBusy(false);
    startFlow();
}

chatBody.addEventListener('click', (e) => {
    const btn = e.target.closest('button.chip-btn[data-action]');
    if (!btn || btn.disabled) return;
    const row = btn.closest('.chip-row');

    switch (btn.dataset.action) {
        case 'go':
            window.location.href = btn.dataset.href;
            break;
        case 'sick':
            userMessage('My pet is not feeling well');
            disableChipsIn(row);
            setTimeout(askWhichPet, 350);
            break;
        case 'pet': {
            const pet = clientPets.find(p => String(p.id) === btn.dataset.petId);
            if (!pet) break;
            userMessage(`${pet.name} (${pet.species || 'unknown'})`);
            context.petId = pet.id;
            context.petName = pet.name;
            context.species = pet.species;
            disableChipsIn(row);
            setTimeout(() => checkSpecies(pet.species), 350);
            break;
        }
        case 'checklist':
            userMessage('Pick from a checklist instead');
            disableChipsIn(row);
            setMode('faq');
            setTimeout(() => askChecklist(context.species), 350);
            break;
        case 'symptom': {
            const symptom = btn.dataset.symptom;
            const idx = context.symptoms.indexOf(symptom);
            if (idx === -1) {
                context.symptoms.push(symptom);
                btn.classList.add('selected');
                btn.textContent = '✓ ' + symptom;
            } else {
                context.symptoms.splice(idx, 1);
                btn.classList.remove('selected');
                btn.textContent = symptom;
            }
            const finish = row.querySelector('[data-action="finish"]');
            if (finish) finish.disabled = context.symptoms.length === 0;
            break;
        }
        case 'finish':
            userMessage(context.symptoms.join(', '));
            disableChipsIn(row);
            setTimeout(submitSymptoms, 400);
            break;
        case 'startover':
            startOver();
            break;
    }
});

// "New chat" asks first, so a conversation is never cleared by accident.
const confirmBox = document.getElementById('newChatConfirm');
const closeConfirm = () => confirmBox.classList.remove('open');
document.getElementById('newChat').addEventListener('click', () => {
    confirmBox.classList.add('open');
    document.getElementById('newChatCancel').focus();
});
document.getElementById('newChatCancel').addEventListener('click', closeConfirm);
document.getElementById('newChatOk').addEventListener('click', () => { closeConfirm(); startOver(); });
confirmBox.addEventListener('click', (e) => { if (e.target === confirmBox) closeConfirm(); });
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeConfirm(); });

// ---------- Keep the conversation ----------
function saveChat() {
    try {
        const copy = chatBody.cloneNode(true);
        copy.querySelector('#typingRow')?.remove();
        if (!copy.children.length) return;
        localStorage.setItem(STORE_KEY, JSON.stringify({ t: Date.now(), html: copy.innerHTML, context, faqHistory }));
    } catch (e) { /* storage full or blocked: the chat simply is not kept */ }
}

function restoreChat() {
    try {
        const raw = localStorage.getItem(STORE_KEY);
        if (!raw) return false;
        const saved = JSON.parse(raw);
        if (!saved.html || Date.now() - saved.t > STORE_DAYS * 86400000) {
            localStorage.removeItem(STORE_KEY);
            return false;
        }
        chatBody.innerHTML = saved.html;
        chatBody.querySelector('#typingRow')?.remove();
        context = Object.assign(newContext(), saved.context || {});
        faqHistory = Array.isArray(saved.faqHistory) ? saved.faqHistory : [];
        setMode(context.mode);

        // If the person left before an answer arrived, say so instead of leaving the question hanging.
        const last = chatBody.lastElementChild;
        if (last && last.classList.contains('msg-row') && last.classList.contains('user')) {
            botMessage("Sorry, that answer didn't finish loading. Please send it again.");
        }
        scrollDown();
        return true;
    } catch (e) {
        return false;
    }
}

let saveTimer = null;
new MutationObserver(() => { clearTimeout(saveTimer); saveTimer = setTimeout(saveChat, 150); })
    .observe(chatBody, { childList: true, subtree: true, attributes: true });
window.addEventListener('pagehide', saveChat);

if (!restoreChat()) startFlow();
</script>
@endsection