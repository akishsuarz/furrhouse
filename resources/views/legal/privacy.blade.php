@extends('layouts.legal')
@section('title', 'Privacy Policy')
@section('content')

@php $legal = config('clinic.legal'); @endphp

<h1>Privacy Policy</h1>
<p class="lg-meta">{{ $legal['name'] }} · Last updated {{ $legal['updated'] }}</p>

<div class="lg-short">
    <strong class="t">The short version</strong>
    <ul>
        <li>We collect what we need to care for your pets, book visits, take payments and send you records and receipts.</li>
        <li>Your information is seen by the clinic's veterinarians and staff, and by a few services that run the system (payments, AI screening, email and hosting). <strong>We do not sell it.</strong></li>
        <li>You can ask to see it, correct it, or have it removed, and you can take back your consent. Your rights under the Data Privacy Act are listed below.</li>
    </ul>
</div>

<div class="lg-toc">
    <a href="#who">1. Who we are</a>
    <a href="#collect">2. What we collect</a>
    <a href="#why">3. Why we use it</a>
    <a href="#share">4. Who we share it with</a>
    <a href="#consent">5. Your consent to sharing</a>
    <a href="#ai">6. The AI assistant</a>
    <a href="#keep">7. How long we keep it</a>
    <a href="#security">8. How we protect it</a>
    <a href="#rights">9. Your rights</a>
    <a href="#walkin">10. Walk-in registration</a>
    <a href="#children">11. Children</a>
    <a href="#cookies">12. Cookies and browser storage</a>
    <a href="#transfer">13. Providers outside the Philippines</a>
    <a href="#changes">14. Changes to this policy</a>
    <a href="#contact">15. Contact us</a>
</div>

<h2 id="who">1. Who we are</h2>
<p>{{ $legal['name'] }} ("the clinic", "we") runs this website and system. We decide why and how your personal information is used, so we are the <em>personal information controller</em> under the Data Privacy Act of 2012 (Republic Act No. 10173). This policy applies to pet owners with an online account, to walk-in owners registered at the front desk, and to people who use the website.</p>

<h2 id="collect">2. What we collect</h2>
<table class="lg-table">
    <tr><th style="width:26%;">Kind of information</th><th>Examples</th></tr>
    <tr><td>About you (the owner)</td><td>Last, first and middle name, email address, contact number, home address, and your password (stored in a scrambled form, never as plain text).</td></tr>
    <tr><td>About your pets</td><td>Name, species, breed, size, weight, sex, colour or markings, date of birth, photo, past illnesses, and the number of the RFID tag or QR code linked to the pet.</td></tr>
    <tr><td>Health and visit records</td><td>Appointments and the services done, consultation notes, diagnoses and treatments, prescriptions, vaccinations and due dates, procedures and surgery, confinement dates, and the medicines and supplies used.</td></tr>
    <tr><td>Invoices and payments</td><td>Invoices and receipts, amounts, how you paid (cash, GCash or Maya), payment reference numbers, and any screenshot of a payment you choose to upload. We do <strong>not</strong> store card numbers, e-wallet numbers, PINs or wallet passwords.</td></tr>
    <tr><td>AI assistant</td><td>The questions you type, the symptoms you choose, and the result (urgency and suggested action). The result is saved on your pet's record so the vet can see it.</td></tr>
    <tr><td>Use of the system</td><td>When you log in, QR and RFID check-ins, a log of actions by staff (who changed what and when), and technical details such as IP address and browser, kept in system logs.</td></tr>
    <tr><td>Messages</td><td>Emails and notifications we send you, such as email confirmation, appointment updates, invoices, receipts and vaccination reminders.</td></tr>
</table>

<h2 id="why">3. Why we use it</h2>
<ul>
    <li>To give veterinary care and keep a complete, correct medical record for each pet.</li>
    <li>To book, change and remind you of appointments, and to run the ER and check-in process.</li>
    <li>To make invoices, take payments, issue receipts and keep accounting records.</li>
    <li>To run your account, confirm your email, and contact you about your pet's care.</li>
    <li>To keep the system safe, find mistakes and misuse, and keep an audit trail of staff actions.</li>
    <li>To make clinic reports and statistics (for example, visits and revenue per month) that do not name you.</li>
    <li>To follow the law and protect the clinic's legal rights.</li>
</ul>
<p>We rely on your <strong>consent</strong> (the box you tick when you register), on the need to <strong>provide the services you asked for</strong>, and on the clinic's <strong>legitimate interests</strong> and <strong>legal duties</strong>, as allowed by the Data Privacy Act.</p>

<h2 id="share">4. Who we share it with</h2>
<h3>Inside the clinic</h3>
<p>Only the people who need it for their work, and only what they need: veterinarians and groomers see the pets they treat, the front desk handles bookings, invoices and payments, and the administrator manages the system and reports. As a pet owner you can see only your own pets and your own invoices and receipts.</p>
<h3>Services that help us run the system</h3>
<table class="lg-table">
    <tr><th style="width:26%;">Service</th><th>What it does and what it receives</th></tr>
    <tr><td>Maya and GCash</td><td>Handle your online payments. Maya receives the amount and a reference for the payment. The payment details you type are entered on Maya's or GCash's own page or app, not ours.</td></tr>
    <tr><td>Google (Gemini AI)</td><td>Writes the AI assistant's replies. It receives the text you type in the chat and some general details such as the pet's species. Please do not type names or phone numbers.</td></tr>
    <tr><td>Email provider (Gmail)</td><td>Delivers our emails to you, including receipts as attachments.</td></tr>
    <tr><td>Hosting provider (Hostinger)</td><td>Stores the website and its database on its servers.</td></tr>
</table>
<h3>Other cases</h3>
<ul>
    <li>Another veterinarian or clinic, when you ask us to send your pet's records.</li>
    <li>Government agencies, courts or other authorities, when the law requires it.</li>
    <li>Anyone, when it is needed to protect a person's life or safety.</li>
</ul>
<p><strong>We do not sell your personal information</strong> and we do not use it for advertising by other companies.</p>

<h2 id="consent">5. Your consent to sharing</h2>
<p>When you tick the box on the registration page (or the front desk records it for you as a walk-in), you consent to the clinic collecting and storing your information and your pets' health records, and to sharing them with the clinic's veterinarians and staff and with the services listed in section 4, only for the purposes in section 3. You can take back this consent at any time (see section 9). If you do, we may not be able to keep giving you online services, and we may still have to keep some records that the law or good veterinary practice requires.</p>

<h2 id="ai">6. The AI assistant</h2>
<p>The assistant is a computer program, not a person. To answer, your message and some general context are sent to Google's Gemini AI service, which sends back a reply. The assistant is for general guidance only and is not a diagnosis. We ask you not to type personal details into the chat. The screening result (symptoms chosen, urgency and suggested action) is saved on your pet's record. The chat itself is also kept in your own browser for up to 7 days so you can return to it. The <strong>New chat</strong> button clears it.</p>

<h2 id="keep">7. How long we keep it</h2>
<ul>
    <li><strong>Pet medical records, invoices and receipts:</strong> for as long as your pet is our patient, and afterwards for as long as needed for continued care, accounting and legal reasons. After that they are deleted or made anonymous.</li>
    <li><strong>Your account:</strong> until you ask us to close it. Closing it does not erase records we must keep.</li>
    <li><strong>Chat saved in your browser:</strong> up to 7 days, or until you press New chat or clear your browser data.</li>
    <li><strong>System logs and the staff action log:</strong> for a limited time needed for security and troubleshooting.</li>
</ul>

<h2 id="security">8. How we protect it</h2>
<ul>
    <li>The website uses an encrypted connection (HTTPS).</li>
    <li>Passwords are stored in a scrambled form. Accounts need a confirmed email address.</li>
    <li>Access is limited by role, and staff actions are written to a log.</li>
    <li>Some documents, such as prescriptions, need a one-time code to open.</li>
</ul>
<p>No system is completely safe. If a data breach happens that puts you at risk, we will act on it and tell you and the National Privacy Commission as the law requires.</p>

<h2 id="rights">9. Your rights</h2>
<p>Under the Data Privacy Act you have the right to:</p>
<ul>
    <li><strong>be informed</strong> about how your information is used (this page);</li>
    <li><strong>access</strong> your information and ask for a copy;</li>
    <li><strong>object</strong> to certain uses, and <strong>withdraw your consent</strong>;</li>
    <li><strong>correct</strong> information that is wrong or out of date;</li>
    <li><strong>erase or block</strong> information that is unlawfully held or no longer needed, subject to records we must keep;</li>
    <li><strong>data portability</strong>: receive your information in a common format;</li>
    <li><strong>claim damages</strong> if your information was misused; and</li>
    <li><strong>complain</strong> to the National Privacy Commission (privacy.gov.ph).</li>
</ul>
<p>To use a right, contact the clinic (see section 15). We may ask you to prove who you are first, so we do not give your information to the wrong person.</p>

<h2 id="walkin">10. Walk-in registration</h2>
<p>If you are registered by the front desk without an online account, the front desk records your name and contact number and your pets' details. You or the front desk confirm that you have been given these documents and agree to them. You can create an online account later; your pets' records will then be linked to it.</p>

<h2 id="children">11. Children</h2>
<p>The system is for adults who own pets. It is not meant for people under 18, and we do not knowingly register them.</p>

<h2 id="cookies">12. Cookies and browser storage</h2>
<p>We use a session cookie to keep you logged in and a security token to protect forms. These are needed for the website to work. We also keep your AI chat in your browser's local storage (see section 6). We do not use advertising or tracking cookies.</p>

<h2 id="transfer">13. Providers outside the Philippines</h2>
<p>Some providers, such as Google and the hosting company, may handle information on servers outside the Philippines. We use them only for the purposes in this policy and expect them to protect your information.</p>

<h2 id="changes">14. Changes to this policy</h2>
<p>We may update this policy. The date at the top shows the latest version, and we will tell you about important changes on the website or by email.</p>

@php $legal = config('clinic.legal'); @endphp
<h2 id="contact">15. Contact us</h2>
<p>Questions about this page, or a request about your information? Ask the front desk of {{ $legal['name'] }}@if($legal['address']) at {{ $legal['address'] }}@endif.</p>
<ul>
    @if($legal['phone'])<li>Phone: {{ $legal['phone'] }}</li>@endif
    @if($legal['email'])<li>Email: <a href="mailto:{{ $legal['email'] }}">{{ $legal['email'] }}</a></li>@endif
    <li>In person: tell the front desk, and they will pass it to the person in charge of data privacy.</li>
</ul>

<p class="lg-note" style="margin-top:22px;">You may also read our <a href="{{ route('legal.terms') }}">Terms of Service</a>.</p>
@endsection
