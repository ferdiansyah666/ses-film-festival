<?php

// Konten landing page. Nanti dipindah ke DB/admin (fase tiket); sementara satu tempat edit.
return [
    'title' => 'BIG IDEAS. BIG SCREEN.',
    'tagline' => 'Their imagination comes to life.',
    'date' => 'Tuesday, 8 December 2026',
    'venue' => 'Pakuwon Mall XXI Surabaya',
    'studios' => 'Studio 2: 18:30 | Studio 3: 18:45',

    'highlights' => [
        ['10', 'Films'], ['11', 'Classes'], ['65', 'Days of Production'], ['234', 'Filmmakers'],
    ],

    // Link YouTube (embed): kosong = tampil placeholder "coming soon"
    'video_url' => 'https://www.youtube.com/embed/ViUtjirIFpM?rel=0',

    'tickets' => [
        ['name' => 'Student', 'price' => 'Rp100.000', 'feat' => false, 'perks' => ['For SES students', 'Your own ID Number required', 'One ticket per ID Number', 'Choose your studio and seat']],
        ['name' => 'Parents', 'price' => 'Rp200.000', 'feat' => true, 'perks' => ['For parents of SES students', "Just your child's name and class", 'Book more than one seat', 'Choose your studio and seat']],
    ],

    // Isi logo: ['name' => ..., 'logo' => '/img/xxx.webp', 'url' => ...]. Grup kosong tidak ditampilkan.
    'organisers' => ['Organised by' => [], 'Partners' => [], 'Sponsors' => []],

    // Placeholder sampai data 10 film dari SES masuk.
    'films' => collect(range(1, 10))->map(fn ($i) => [
        'slug' => "film-title-$i",
        'title' => "Film Title $i",
        'poster' => "/img/posters/film-$i.webp", // dummy; ganti file asli dengan nama yang sama
        'duration' => '[..] min',
        'class' => '[Class]',
        'summary' => 'Synopsis coming soon. Each film is an original story written, directed, produced and performed by SES students.',
        'filmmakers' => ['[Filmmaker name]', '[Filmmaker name]'],
    ])->all(),

    'faqs' => [
        ['Who can attend the festival?', 'The festival is exclusively for the SES community: SES students and their parents. Booking requires the SES community passkey.'],
        ['When and where is it held?', 'Tuesday, 8 December 2026 at Pakuwon Mall XXI Surabaya. Studio 2 starts at 18:30 and Studio 3 starts at 18:45.'],
        ['How much are tickets?', 'Student tickets are Rp100.000 and Parents tickets are Rp200.000 per seat.'],
        ['How do I book?', 'Click BUY TICKET, enter the SES community passkey, choose your ticket type, studio and seats, fill in your details, then pay by bank transfer and upload your receipt.'],
        ['Does a student need their own ticket?', 'Yes. Each student needs a Student ticket registered with their own ID Number, and there is one ticket per ID Number. Parents may book as many Parents tickets as they need.'],
        ['Do I choose which film to watch?', 'No. One ticket is valid for the whole festival evening. You choose your studio and seat, and all films are screened.'],
        ['How do I get my ticket?', 'Once the admin verifies your payment, your QR ticket is emailed to you and is also available on your order status page.'],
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
