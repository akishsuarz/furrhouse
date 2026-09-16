@extends('layouts.client-portal')
@section('content')

<div class="portal-greeting">
    <h1>AI Pre-Consultation</h1>
    <p>Chat with the Furrhouse assistant before your visit.</p>
</div>

<link rel="stylesheet" href="{{ asset('css/ai-chat.css') }}">

<div class="chat-wrap">
    <div class="chat-header">
        <img src="{{ asset('images/furrhouse-logo.jpeg') }}" alt="">
        <div>
            <div class="title">Furrhouse Assistant</div>
            <div class="status">Online</div>
        </div>
    </div>

    <div class="chat-body" id="chatBody"></div>

    <div class="chat-quickbar">
        <button class="chip-btn" data-quick="hours">Clinic Hours</button>
        <button class="chip-btn" data-quick="price">Grooming Price</button>
        <button class="chip-btn" data-quick="location">Location</button>
        <button class="chip-btn" data-quick="book">Book Appointment</button>
    </div>
</div>

<script>
const csrfToken = "{{ csrf_token() }}";
const clientPets = @json($pets->map(fn($p) => ['id' => $p->id, 'name' => $p->pet_name, 'species' => $p->species]));
const commonSpecies = @json($commonSpecies);
const symptomsBySpecies = @json($symptomsBySpecies);
const bookUrl = "{{ route('client.book') }}";

const chatBody = document.getElementById('chatBody');
let context = { petId: null, petName: null, species: null, symptoms: [] };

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
    row.innerHTML = `<div class="msg-avatar">🙂</div><div class="msg-bubble">${text}</div>`;
    chatBody.appendChild(row);
    scrollDown();
}

function makeChip(label, onClick, extraClass = '') {
    const btn = document.createElement('button');
    btn.className = 'chip-btn ' + extraClass;
    btn.textContent = label;
    btn.addEventListener('click', onClick);
    return btn;
}

function disableChipsIn(row) {
    row.querySelectorAll('button').forEach(b => b.disabled = true);
}

// ---------- Quick bar (always available) ----------
document.querySelectorAll('.chat-quickbar [data-quick]').forEach(btn => {
    btn.addEventListener('click', () => {
        const answers = {
            hours: ["What time is the vet open?", "We're open Monday to Saturday, 8:00 AM – 6:00 PM. Closed on Sundays and holidays."],
            price: ["How much does grooming cost?", "Grooming starts at ₱600, depending on your pet's size and coat condition."],
            location: ["Where is the clinic located?", "Furrhouse Veterinary Clinic — ask the front desk for the exact address, or check our contact page."],
            book: ["I'd like to book an appointment.", null],
        };
        const [userText, botText] = answers[btn.dataset.quick];
        userMessage(userText);
        if (botText) {
            setTimeout(() => botMessage(botText), 350);
        } else {
            setTimeout(() => {
                botMessage(`Sure! <a href="${bookUrl}">Click here to book an appointment</a>.`);
            }, 350);
        }
    });
});

// ---------- Conversation flow ----------
function startFlow() {
    const chip = makeChip('My pet is not feeling well', (e) => {
        userMessage('My pet is not feeling well');
        disableChipsIn(e.target.closest('.chip-row'));
        setTimeout(askWhichPet, 350);
    });
    botMessage(
        "Hi! I'm the Furrhouse assistant. I can answer common questions or help with pre-consultation for your pet. What can I help you with today?",
        [chip]
    );
}

function askWhichPet() {
    if (clientPets.length === 0) {
        botMessage(
            "It looks like you don't have any pets registered yet. I'll need a registered pet on file to save this check to their record.",
            [makeChip('Register a pet', () => { window.location.href = "{{ route('client.my_pets') }}"; })]
        );
        return;
    }

    const chips = clientPets.map(pet => makeChip(`${pet.name} (${pet.species || 'unknown'})`, (e) => {
        userMessage(`${pet.name} (${pet.species || 'unknown'})`);
        context.petId = pet.id;
        context.petName = pet.name;
        context.species = pet.species;
        disableChipsIn(e.target.closest('.chip-row'));
        setTimeout(() => checkSpecies(pet.species), 350);
    }));
    botMessage('Oh no, sorry to hear that. Which pet is this about?', chips);
}

function checkSpecies(species) {
    const normalized = (species || '').trim().toLowerCase();
    const matched = commonSpecies.find(sp => sp.toLowerCase() === normalized);

    if (!matched || !context.petId) {
        botMessage(
            `I'm not able to check symptoms for that type of pet through this tool yet — it's best to bring ${context.petName || 'your pet'} in so a vet can take a proper look. Would you like to book an appointment?`,
            [makeChip('Book an appointment', () => { window.location.href = bookUrl; })]
        );
        return;
    }
    context.species = matched; // use the canonical name so it matches symptomsBySpecies keys
    askSymptoms(matched);
}

function askSymptoms(species) {
    context.symptoms = [];
    const options = symptomsBySpecies[species] || [];

    const row = document.createElement('div');
    row.className = 'msg-row bot';
    row.innerHTML = `<div class="msg-avatar">🐾</div><div class="msg-bubble">
        Got it, ${context.petName || 'your pet'}! Can you tell me the symptoms you've noticed? Select any that apply, then tap "That's all" when done.
    </div>`;
    chatBody.appendChild(row);

    const chipWrap = document.createElement('div');
    chipWrap.className = 'chip-row';
    chipWrap.style.marginLeft = '34px';

    options.forEach(symptom => {
        const btn = document.createElement('button');
        btn.className = 'chip-btn';
        btn.textContent = symptom;
        btn.addEventListener('click', () => {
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
            finishBtn.disabled = context.symptoms.length === 0;
        });
        chipWrap.appendChild(btn);
    });

    const finishBtn = makeChip("That's all", () => {
        userMessage(context.symptoms.join(', '));
        disableChipsIn(chipWrap);
        setTimeout(submitSymptoms, 400);
    }, 'finish');
    finishBtn.disabled = true;
    chipWrap.appendChild(finishBtn);

    chatBody.appendChild(chipWrap);
    scrollDown();
}

function typingIndicator() {
    const row = document.createElement('div');
    row.className = 'msg-row bot';
    row.id = 'typingRow';
    row.innerHTML = `<div class="msg-avatar">🐾</div><div class="msg-bubble typing-dots"><span></span><span></span><span></span></div>`;
    chatBody.appendChild(row);
    scrollDown();
}

function submitSymptoms() {
    typingIndicator();
    fetch("{{ route('client.pre_consult.chat') }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json',
        },
        body: JSON.stringify({ pet_id: context.petId, species: context.species, symptoms: context.symptoms }),
    })
    .then(r => r.json())
    .then(result => {
        document.getElementById('typingRow')?.remove();

        if (result.message) {
            // Emergency or no-match case — message only, no ranked condition.
            botMessage(`
                ${result.message}
                <br><em>${result.suggested_action}</em>
            `, [
                makeChip('Book an appointment', () => { window.location.href = bookUrl; }),
                makeChip('Start over', () => { chatBody.innerHTML = ''; startFlow(); }),
            ]);
            return;
        }

        let html = `Based on what you've shared, the most likely possibility is:
            <br><strong>${result.top_condition}</strong>`;

        if (result.other_possible && result.other_possible.length > 0) {
            html += `<br><br>Other possibilities to keep in mind: <ul>${result.other_possible.map(c => `<li>${c}</li>`).join('')}</ul>`;
        }

        html += `<br><em>This isn't a diagnosis — please discuss it with the vet.</em><br><em>${result.suggested_action}</em>`;

        botMessage(html, [
            makeChip('Book an appointment', () => { window.location.href = bookUrl; }),
            makeChip('Start over', () => { chatBody.innerHTML = ''; startFlow(); }),
        ]);
    })
    .catch(() => {
        document.getElementById('typingRow')?.remove();
        botMessage("Sorry, something went wrong saving that. Please try again or contact the clinic directly.");
    });
}

startFlow();
</script>
@endsection
