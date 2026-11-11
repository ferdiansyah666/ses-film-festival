@extends('layouts.site')
@section('title', 'About SFF | SES Short Film Festival')
@section('content')
<section class="pagehead">
  <div class="wrap"><div class="eyebrow">SES Short Film Festival</div><h1>About SFF</h1><p>{{ config('festival.tagline') }}</p></div>
</section>
<section data-name="03-content">
  <span class="sq p" style="top:120px;right:50px"></span>
  <img class="deco" src="/img/prop-clapperboard.webp" alt="" style="width:110px;bottom:40px;left:24px;transform:rotate(-8deg)">
  <div class="wrap">
    <div class="about">
      <div>
        <h2>Empowering Global Citizens, Inspiring New Voices</h2>
        <p>We believe that education extends far beyond traditional classroom walls. Spanning our complete academic pathway&mdash;from the hands-on exploration of our Montessori years, through the rigorous inquiry-based Primary framework, up to the comprehensive Cambridge International Secondary programmes&mdash;we foster an environment where curiosity thrives and individuality is celebrated.</p>
        <p>We nurture well-rounded individuals by blending high academic standards with vibrant co-curricular enrichment, including the arts, music, drama, and collaborative projects. Our core ethos encourages students to open their eyes, minds, and hearts to the world around them&mdash;turning every challenge into an opportunity for discovery and growth.</p>
      </div>
      <div class="stage"><img src="/img/kursi-sutradara-v2.webp" alt="Director's chair"></div>
    </div>
    <div class="about2">
      <h3>Bringing Learning to Life: The SES Short Film Festival</h3>
      <p>Our commitment to holistic education and creative expression finds its newest celebration in the inaugural SES Short Film Festival (SFF).</p>
      <p>Building upon our proud tradition of creative stage productions&mdash;such as our annual musical theatre showcases&mdash;this festival marks an exciting evolution in how our students share their stories. Guided by our school's values of collaboration, resilience, and imagination, students from Montessori to Secondary level have worked in groups to direct, produce, and star in their own original short films.</p>
      <p>The festival&rsquo;s theme, &ldquo;Big Ideas. Big Screen.&rdquo;, mirrors the very heart of an SES education:</p>
    </div>
    <div class="grid g3">
      <div class="card val"><h3>Empowering Independence</h3><p>Just as our Montessori and Cambridge frameworks cultivate independent thinkers, the filmmaking process empowers young creators to take ownership of their narratives, from conceptualisation to the silver screen.</p></div>
      <div class="card val"><h3>Valuing Every Perspective</h3><p>True to our diverse community philosophy, the festival provides a platform for students of all ages to express their unique worldview, observations, and dreams.</p></div>
      <div class="card val"><h3>Celebrating Together</h3><p>Moving from collaborative theatre scripts to cinematic teamwork teaches our students vital life skills&mdash;communication, mutual appreciation, and shared joy.</p></div>
    </div>
    <div class="note">Rather than a competition, the SES Short Film Festival is designed as a joyful community celebration and premiere screening. There are no judges, scores, or winners; instead, every single film created by our students is honoured and showcased on the big screen.</div>
    <p class="redcarpet">When our students step onto the red carpet, they are celebrating months of dedication, peer collaboration, and creative courage together with their families, teachers, and friends.</p>
    <p class="closing">Welcome to the SES Short Film Festival&mdash;where every student's story shines on the big screen!</p>
    <div class="center"><a class="btn" href="{{ route('home') }}#tickets">BUY TICKET</a> &nbsp; <a class="btn ghost" href="{{ route('catalogue') }}">CATALOGUE</a></div>
  </div>
</section>

@endsection
