<?php

// Konten landing page. Nanti dipindah ke DB/admin (fase tiket); sementara satu tempat edit.
return [
    'title' => 'OPEN EYES, OPEN MINDS, OPEN HEARTS',
    'tagline' => 'Their imagination comes to life.',
    'date' => 'Tuesday, 8 December 2026',
    'venue' => 'Pakuwon Mall XXI Surabaya',
    'studios' => 'Both studios open at 18:00',

    'school_url' => 'https://www.surabayaeuropeanschool.com/',

    'highlights' => [
        ['10', 'Films'], ['11', 'Classes'], ['65', 'Days of Production'], ['234', 'Filmmakers'],
    ],

    'tickets' => [
        ['name' => 'Student', 'price' => 'Rp100.000', 'feat' => false, 'perks' => ['Price includes popcorn, drink and stixx', 'For SES students','Pick your name from the student list', 'One ticket per student', 'Choose your studio and seat']],
        ['name' => 'Parents', 'price' => 'Rp200.000', 'feat' => true, 'perks' => ['Price includes popcorn, drink and stixx', 'For parents of SES students',"Pick your child's name from the list", 'Book more than one seat', 'Choose your studio and seat']],
    ],

    // Sponsor, urutan tampil: logo null = tampil kotak "Logo"; url null = tidak bisa diklik.
    'sponsors' => [
        ['name' => 'Pure Kids', 'logo' => '/img/sponsors/purekids.webp', 'url' => null],
        ['name' => 'Ladang Lima', 'logo' => '/img/sponsors/ladanglima.webp', 'url' => null],
        ['name' => 'Clariskin', 'logo' => '/img/sponsors/clariskin.webp', 'url' => null],
        ['name' => 'Nuhayasha Souvenir Custom', 'logo' => '/img/sponsors/nuhayasha.webp', 'url' => null],
        ['name' => 'Jungle Padel Surabaya', 'logo' => '/img/sponsors/junglepadel.webp', 'url' => null],
        ['name' => 'Bless Art', 'logo' => '/img/sponsors/blessart.webp', 'url' => null],
        ['name' => 'Kudo Toys', 'logo' => '/img/sponsors/kudotoys.webp', 'url' => null],
        ['name' => 'Shifoo Eatery & Pastry', 'logo' => '/img/sponsors/shifoo.webp', 'url' => null],
    ],

    // Placeholder sampai data 10 film dari SES masuk.

    'faqs' => [
        ['Who can attend the festival?', 'The festival is exclusively for the SES community: SES students and their parents. Booking requires the SES community passkey.'],
        ['When and where is it held?', 'Tuesday, 8 December 2026 at Pakuwon Mall XXI Surabaya. Both studios open at 18:00.'],
        ['How much are tickets?', 'Student tickets are Rp100.000 and Parents tickets are Rp200.000 per seat. Prices include popcorn, drink and stixx.'],
        ['How do I book?', 'Click BUY TICKET, enter the SES community passkey, choose your ticket type, studio and seats, fill in your details, then pay by bank transfer and upload your receipt.'],
        ['Does a student need their own ticket?', 'Yes. Each student needs a Student ticket under their own name, chosen from the SES student list, and there is one ticket per student. Parents may book as many Parents tickets as they need.'],
        ['Do I choose which film to watch?', 'No. One ticket is valid for the whole festival evening. You choose your studio and seat, and all films are screened.'],
        ['How do I get my ticket?', 'Once the admin verifies your payment, your QR ticket appears on your order status page and we notify you via WhatsApp. You can always find it again with your booking code and email under Find my order.'],
        ['How long is my seat held?', 'Your seats are held for 6 hours after you place an order. If payment is not received in that time, the order expires and the seats are released.'],
        ['Can I leave and come back in?', 'Yes. Show your QR ticket at the door. Scanning it again later will show a warning, not a rejection, so you can step out and return.'],
        ['Can I get a refund?', 'Tickets are non-refundable except when the festival is cancelled.'],
        ['Is this a competition?', 'No. The festival is a community celebration and premiere screening. There are no judges, scores or winners; every film is showcased.'],
    ],

    'contact' => [
        'email' => 'info@surabayaeuropeanschool.com',
        'whatsapp' => '+62 813 5985 6691',
        'address' => 'Pakuwon Golf & Family Club, Villa Bukit Regensi, Pakuwon Indah, Surabaya 60123',
    ],
];
