@extends('layouts.legal')
@section('title', 'Terms of Service')
@section('content')

@php
    $c = fn ($k) => config('clinic.' . $k);
    $hour = fn ($h) => \Carbon\Carbon::createFromTime($h)->format('g:i A');
    $legal = $c('legal');
    $testMode = in_array($c('payment_mode'), ['maya_sandbox', 'simulated'], true);
@endphp

<h1>Terms of Service</h1>
<p class="lg-meta">{{ $legal['name'] }} · Last updated {{ $legal['updated'] }}</p>

<div class="lg-short">
    <strong class="t">The short version</strong>
    <ul>
        <li>This website lets you book visits, see your pets' records, pay, and chat with an AI assistant.</li>
        <li>Give us true information, keep your password private, and use the system only for your own pets.</li>
        <li>Paid appointments cannot be cancelled and are not refunded, but they can be rescheduled.</li>
        <li>The AI assistant gives general guidance. It is <strong>not</strong> a diagnosis. In an emergency, come in or call the clinic.</li>
        <li>How we handle your information is explained in the <a href="{{ route('legal.privacy') }}">Privacy Policy</a>.</li>
    </ul>
</div>

<div class="lg-toc">
    <a href="#about">1. About these terms</a>
    <a href="#who">2. Who may use the system</a>
    <a href="#account">3. Your account</a>
    <a href="#records">4. Owner and pet information</a>
    <a href="#appointments">5. Appointments</a>
    <a href="#er">6. Emergency (ER) visits</a>
    <a href="#reschedule">7. Rescheduling, cancelling and refunds</a>
    <a href="#fees">8. Fees, invoices and receipts</a>
    <a href="#payments">9. Online payments</a>
    <a href="#ai">10. The AI assistant</a>
    <a href="#medical">11. Veterinary care and records</a>
    <a href="#use">12. Acceptable use</a>
    <a href="#messages">13. Messages and reminders</a>
    <a href="#availability">14. Availability and changes</a>
    <a href="#liability">15. Limits of responsibility</a>
    <a href="#privacy">16. Privacy</a>
    <a href="#changes">17. Changes to these terms</a>
    <a href="#law">18. Governing law</a>
    <a href="#contact">19. Contact us</a>
</div>

<h2 id="about">1. About these terms</h2>
<p>These terms are an agreement between you and {{ $legal['name'] }} ("the clinic", "we", "us"). They cover your use of the clinic's website and system: online accounts, appointments, pet records, invoices and receipts, online payments and the AI assistant. They also apply to pet owners who are registered at the front desk as walk-ins. By creating an account, by ticking the agreement box, or by being registered at the front desk, you accept these terms.</p>

<h2 id="who">2. Who may use the system</h2>
<ul>
    <li>You must be at least 18 years old and be the owner of the pet, or have the owner's permission to act for them.</li>
    <li>Pet owner accounts are created by registering on the website. You must confirm your email address before you can book appointments or view records.</li>
    <li>Staff accounts (administrator, veterinarian, groomer and front desk) are created by the clinic administrator and may only be used by the person they were made for.</li>
</ul>

<h2 id="account">3. Your account</h2>
<ul>
    <li>Keep your password private. You are responsible for what happens under your account.</li>
    <li>Tell the front desk right away if you think someone else has used your account.</li>
    <li>We may suspend or close an account that is used to break these terms, to harm the system, or to give false information.</li>
</ul>

<h2 id="records">4. Owner and pet information</h2>
<p>Please give correct and complete information about yourself and your pets: names, contact details, species, breed, size, weight, vaccination history and past illnesses. The vet relies on it for care, and the size of the pet can change the price of a service. Tell us when something changes. When the front desk registers you as a walk-in, you confirm the same things.</p>

<h2 id="appointments">5. Appointments</h2>
<ul>
    <li>The clinic is open every day, {{ $hour($c('open_hour')) }} to {{ $hour($c('close_hour')) }}, with a lunch break from {{ $hour($c('lunch_start')) }} to {{ $hour($c('lunch_end')) }} when no appointments are booked.</li>
    <li>You can book a time slot at least {{ $c('min_notice_minutes') }} minutes ahead and up to {{ $c('booking_days_ahead') }} days ahead. A visit takes the time listed for the services you choose.</li>
    <li>A booking is confirmed once the online payment for it is received. The clinic may change the assigned veterinarian or groomer, and may move an appointment when it has to (for example, an emergency). We will tell you if that happens.</li>
    <li>Please arrive on time. If you do not come and do not cancel, the visit is marked as a no-show.</li>
</ul>

<h2 id="er">6. Emergency (ER) visits</h2>
<ul>
    <li>ER visits can be booked 24 hours a day, every day, with no time slot.</li>
    <li>An ER visit has an extra fee of ₱{{ number_format($c('er_fee'), 2) }}. Treatment, medicines and confinement are charged separately on the invoice.</li>
    <li>After booking, the pet must arrive within {{ $c('er_arrive_within_minutes') / 60 }} hours. If you cannot make it, call the clinic.</li>
    <li>If your pet is in a life-threatening condition, do not wait for the website: call or come to the clinic right away.</li>
</ul>

<h2 id="reschedule">7. Rescheduling, cancelling and refunds</h2>
<ul>
    <li>You can ask to move an appointment at least {{ $c('reschedule_notice_days') }} days before the visit. Requests are not accepted closer than that, on the day itself, or after the day has passed.</li>
    <li>The front desk approves each request. Your current appointment stays as it is until it is approved. A request can move one appointment up to {{ $c('reschedule_max') }} times.</li>
    <li><strong>No cancelling and no refunds.</strong> Once an appointment is confirmed and its payment is received, the pet owner cannot cancel it and the payment is not refunded. If you cannot come, ask to reschedule (see above).</li>
</ul>

<h2 id="fees">8. Fees, invoices and receipts</h2>
<p>These words have a fixed meaning in the system:</p>
<ul>
    <li><strong>Billing</strong> is the process of charging for a visit.</li>
    <li><strong>An invoice</strong> lists everything charged for a visit (services, surgery, medicines, supplies, confinement, other charges and any discount) and the amount to pay. It is made by the front desk.</li>
    <li><strong>A receipt</strong> is your proof of payment. It is issued once a payment is received, and it is sent to you by email and shown in Payments &amp; Receipts.</li>
</ul>
<p>Prices depend on the service and, for many services, on your pet's size. Prices can change over time. An amount you paid online when booking (such as the ER fee or a booked service) is taken off the final invoice.</p>

<h2 id="payments">9. Online payments</h2>
<ul>
    <li>You can pay in cash at the front desk, or online with <strong>Maya</strong> or the clinic's <strong>GCash</strong> QR code.</li>
    <li>For GCash, you send the payment in your own app and enter the reference number. The front desk checks it against the clinic's GCash account before it counts. Maya payments are confirmed automatically.</li>
    <li>We do not see or store your card number, e-wallet number, PIN or password. These are handled by Maya and GCash, and their own terms apply to those transactions.</li>
    <li>If a payment fails or is cancelled, you are not charged by us. You can try again or pay another way. Payments that went through are <strong>not refundable</strong>.</li>
    @if($testMode)
    <li><strong>Test mode.</strong> While the system is being tested, online payments may run in a practice (sandbox) mode. No real money moves in practice mode, and a practice payment is not a real payment to the clinic.</li>
    @endif
</ul>

<h2 id="ai">10. The AI assistant</h2>
<ul>
    <li>The assistant gives <strong>general</strong> pet-care guidance and screening. It is not a veterinarian, it does not diagnose, and it does not replace an examination.</li>
    <li>It can make mistakes. Never delay care because of what it says. If you are worried, book a visit or call the clinic.</li>
    <li>Please do not type personal details such as names, phone numbers or addresses into the chat. What you type is sent to an AI service (Google Gemini) to write the reply. See the <a href="{{ route('legal.privacy') }}#ai">Privacy Policy</a>.</li>
    <li>Your chat is also kept in your own browser for a few days so it does not disappear when you open another page. Use <strong>New chat</strong> to clear it.</li>
</ul>

<h2 id="medical">11. Veterinary care and records</h2>
<p>Examinations, diagnoses, prescriptions, vaccinations and procedures are decided by the clinic's veterinarians using their professional judgement. Records you see online (consultations, vaccinations, prescriptions, procedures) are kept to help care for your pet. Some documents, such as prescriptions, may need a one-time code to open. We cannot promise a particular result of any treatment.</p>

<h2 id="use">12. Acceptable use</h2>
<ul>
    <li>Do not try to get into accounts or records that are not yours, or to disturb or overload the system.</li>
    <li>Do not make false bookings or payments, or use the system for anything unlawful.</li>
    <li>Do not copy, resell or misuse the clinic's name, logo or the system's content.</li>
</ul>

<h2 id="messages">13. Messages and reminders</h2>
<p>We send emails and in-app notifications about your account and care: email confirmation, appointments and reschedule answers, payments, invoices and receipts, and vaccination reminders. Some of these are needed to run your account, so they cannot be switched off while you use the system.</p>

<h2 id="availability">14. Availability and changes</h2>
<p>We try to keep the system running, but it may be unavailable for maintenance or because of problems we do not control. We may improve, change or remove features. For anything urgent, call or visit the clinic.</p>

<h2 id="liability">15. Limits of responsibility</h2>
<p>The system is provided "as is". To the extent the law allows, the clinic is not responsible for losses caused by things outside its control (such as internet or power failures, or problems at Maya, GCash, Google or your email provider) or for indirect losses. Nothing in these terms limits any responsibility the clinic has under Philippine law for its veterinary services.</p>

<h2 id="privacy">16. Privacy</h2>
<p>How we collect, use, share and protect your information is explained in the <a href="{{ route('legal.privacy') }}">Privacy Policy</a>. By agreeing to these terms you also consent, as stated there, to your information and your pets' health records being shared with the clinic's veterinarians and staff and with the services that make the system work.</p>

<h2 id="changes">17. Changes to these terms</h2>
<p>We may update these terms. The date at the top shows the latest version. If a change is important, we will tell you on the website or by email. Using the system after a change means you accept it.</p>

<h2 id="law">18. Governing law</h2>
<p>These terms follow the laws of the Republic of the Philippines.</p>

@php $legal = config('clinic.legal'); @endphp
<h2 id="contact">19. Contact us</h2>
<p>Questions about this page, or a request about your information? Ask the front desk of {{ $legal['name'] }}@if($legal['address']) at {{ $legal['address'] }}@endif.</p>
<ul>
    @if($legal['phone'])<li>Phone: {{ $legal['phone'] }}</li>@endif
    @if($legal['email'])<li>Email: <a href="mailto:{{ $legal['email'] }}">{{ $legal['email'] }}</a></li>@endif
    <li>In person: tell the front desk, and they will pass it to the person in charge of data privacy.</li>
</ul>

<p class="lg-note" style="margin-top:22px;">Please also read our <a href="{{ route('legal.privacy') }}">Privacy Policy</a>.</p>
@endsection
