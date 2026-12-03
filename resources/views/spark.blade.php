<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="data:,">
<title>FunLynk Spark: Discovering Purpose, Building Character</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Lora:ital,wght@0,400;0,500;1,400;1,500&display=swap" rel="stylesheet">
<style>
  :root{
    color-scheme: dark;
    --space:#060503;
    --space-2:#0d0b06;
    --panel:#100d07;
    --panel-2:#171307;
    --line:rgba(242,181,68,.22);
    --ink:#fdf6e3;
    --ink-soft:#ddd3b8;
    --ink-dim:#a89c78;
    --gold:#f2b544;
    --gold-soft:#ffd98a;
    --cyan:#38d6e8;
    --cyan-soft:#9beef7;
    --amber:#ff9d5c;
    --radius:18px;
  }
  *{margin:0;padding:0;box-sizing:border-box}
  html{scroll-behavior:smooth}
  body{
    background:var(--space);
    color:var(--ink);
    font-family:"Outfit",system-ui,sans-serif;
    font-weight:300;
    line-height:1.6;
    overflow-x:hidden;
  }
  .stars{position:fixed;inset:0;z-index:0;pointer-events:none;
    background:
      radial-gradient(1.5px 1.5px at 12% 22%, rgba(255,255,255,.9) 50%, transparent 51%),
      radial-gradient(1px 1px at 28% 68%, rgba(255,255,255,.6) 50%, transparent 51%),
      radial-gradient(2px 2px at 44% 12%, rgba(155,238,247,.8) 50%, transparent 51%),
      radial-gradient(1px 1px at 57% 84%, rgba(255,255,255,.7) 50%, transparent 51%),
      radial-gradient(1.5px 1.5px at 71% 34%, rgba(255,217,138,.85) 50%, transparent 51%),
      radial-gradient(1px 1px at 83% 58%, rgba(255,255,255,.55) 50%, transparent 51%),
      radial-gradient(2px 2px at 91% 15%, rgba(255,255,255,.8) 50%, transparent 51%),
      radial-gradient(1px 1px at 6% 78%, rgba(155,238,247,.6) 50%, transparent 51%),
      radial-gradient(1px 1px at 36% 45%, rgba(255,255,255,.5) 50%, transparent 51%),
      radial-gradient(1.5px 1.5px at 64% 55%, rgba(255,255,255,.65) 50%, transparent 51%),
      radial-gradient(1px 1px at 78% 90%, rgba(255,217,138,.6) 50%, transparent 51%),
      radial-gradient(1px 1px at 95% 42%, rgba(255,255,255,.5) 50%, transparent 51%);
  }
  .nebula{position:fixed;inset:0;z-index:0;pointer-events:none;
    background:
      radial-gradient(900px 500px at 85% -5%, rgba(242,181,68,.13), transparent 60%),
      radial-gradient(1000px 600px at -10% 30%, rgba(255,157,92,.08), transparent 60%),
      radial-gradient(800px 500px at 110% 75%, rgba(242,181,68,.09), transparent 60%),
      radial-gradient(700px 700px at 20% 105%, rgba(56,214,232,.06), transparent 60%);
  }
  main{position:relative;z-index:1;max-width:1120px;margin:0 auto;padding:0 20px 90px}

  /* ---------- hero ---------- */
  .hero{text-align:center;padding:64px 10px 30px}
  .hero .logo{width:min(380px,80vw);height:auto;filter:drop-shadow(0 12px 44px rgba(242,181,68,.30))}
  .hero h1{font-size:clamp(2.4rem,6.5vw,4.2rem);font-weight:800;letter-spacing:.01em;line-height:1.05;margin-top:10px}
  .hero h1 .spark-word{background:linear-gradient(92deg,var(--gold-soft),var(--gold) 45%,var(--cyan-soft));-webkit-background-clip:text;background-clip:text;color:transparent}
  .hero .tagline{font-family:"Lora",serif;font-style:italic;font-size:clamp(1.05rem,2.6vw,1.35rem);color:var(--ink-soft);max-width:640px;margin:16px auto 0}
  .one-line{
    max-width:820px;margin:38px auto 0;text-align:left;
    background:linear-gradient(160deg,var(--panel-2),var(--panel));
    border:1px solid var(--line);border-radius:var(--radius);
    padding:28px 30px;position:relative;
  }
  .one-line::before{content:"";position:absolute;left:0;top:22px;bottom:22px;width:3px;border-radius:3px;background:linear-gradient(var(--gold),var(--cyan))}
  .one-line .kicker{font-size:.78rem;font-weight:600;letter-spacing:.22em;text-transform:uppercase;color:var(--gold)}
  .one-line p{font-size:clamp(1.12rem,2.6vw,1.42rem);font-weight:400;line-height:1.55;margin-top:10px;color:var(--ink)}
  .one-line p strong{color:var(--gold-soft);font-weight:600}
  .one-line p em{color:var(--cyan-soft)}
  .one-line .oneliner{font-size:clamp(1.35rem,3.4vw,1.85rem);font-weight:700;line-height:1.3;margin-top:12px;color:var(--ink)}
  .one-line .oneliner .hl{color:var(--gold-soft)}
  .one-line .follow{font-size:1.04rem;color:var(--ink-soft);margin-top:12px;line-height:1.6}

  .strip{display:flex;justify-content:center;gap:10px;flex-wrap:wrap;margin:34px auto 0}
  .strip a{
    display:flex;flex-direction:column;align-items:center;gap:2px;
    min-width:86px;padding:12px 10px 10px;border-radius:14px;text-decoration:none;
    background:rgba(16,13,7,.75);border:1px solid var(--line);color:var(--ink);
    transition:border-color .2s, transform .2s;
  }
  .strip a:hover{border-color:var(--gold);transform:translateY(-2px)}
  .strip .L{font-size:1.7rem;font-weight:800;line-height:1;color:var(--gold)}
  .strip a:nth-child(even) .L{color:var(--cyan)}
  .strip .W{font-size:.72rem;font-weight:500;letter-spacing:.14em;text-transform:uppercase;color:var(--ink-soft)}

  /* ---------- sections ---------- */
  section{margin-top:84px}
  .sec-head{max-width:760px}
  .sec-head .kicker{font-size:.78rem;font-weight:600;letter-spacing:.22em;text-transform:uppercase;color:var(--gold);margin-bottom:10px}
  .sec-head h2{font-size:clamp(1.7rem,4.4vw,2.5rem);font-weight:700;line-height:1.15}
  .sec-head h2 .accent{color:var(--gold)}
  .sec-head h2 .accent-c{color:var(--cyan)}
  .sec-head p{color:var(--ink-soft);font-size:1.06rem;margin-top:10px}

  /* ---------- SPARK cards ---------- */
  .spark-grid{display:grid;grid-template-columns:repeat(6,1fr);gap:16px;margin-top:34px}
  .card{
    background:linear-gradient(165deg,var(--panel-2),var(--panel));
    border:1px solid var(--line);border-radius:var(--radius);
    padding:26px 24px 24px;position:relative;overflow:hidden;
  }
  .card::after{content:"";position:absolute;inset:0 0 auto 0;height:1px;background:linear-gradient(90deg,transparent,rgba(255,217,138,.5),transparent)}
  .card.wide{grid-column:span 3}
  .card.third{grid-column:span 2}
  .card .letter{
    font-size:4.6rem;font-weight:800;line-height:.95;
    background:linear-gradient(150deg,var(--gold-soft),var(--gold) 60%,#c07f1d);
    -webkit-background-clip:text;background-clip:text;color:transparent;
  }
  .card.cyan .letter{background:linear-gradient(150deg,var(--cyan-soft),var(--cyan) 60%,#1d8fa3);-webkit-background-clip:text;background-clip:text}
  .card .icon{position:absolute;top:24px;right:22px;width:30px;height:30px;color:var(--cyan);opacity:.85}
  .card.cyan .icon{color:var(--gold)}
  .card h3{font-size:1.45rem;font-weight:700;margin-top:8px;letter-spacing:.01em}
  .card .def{color:var(--ink-soft);margin-top:10px;font-size:1rem}
  .card .def strong{color:var(--ink);font-weight:500}
  .card .punch{
    margin-top:16px;padding-top:14px;border-top:1px dashed rgba(242,181,68,.30);
    font-family:"Lora",serif;font-style:italic;font-size:1.05rem;color:var(--gold-soft);
  }
  .card.cyan .punch{color:var(--cyan-soft)}
  .card .program{margin-top:16px;font-size:.97rem;color:var(--ink-soft)}
  .card .program .plabel{display:block;font-size:.7rem;font-weight:700;letter-spacing:.18em;text-transform:uppercase;color:var(--gold);margin-bottom:4px}
  .card.cyan .program .plabel{color:var(--cyan)}
  /* headline band */
  .band{
    margin-top:84px;text-align:center;padding:56px 24px;
    border-radius:var(--radius);border:1px solid var(--line);
    background:
      radial-gradient(600px 260px at 50% 0%, rgba(242,181,68,.12), transparent 65%),
      linear-gradient(170deg,var(--panel-2),var(--panel));
  }
  .band .big{font-size:clamp(1.9rem,5.4vw,3.2rem);font-weight:800;line-height:1.2}
  .band .big .g{color:var(--gold)}
  .band .big .c{color:var(--cyan)}
  .band p{max-width:640px;margin:16px auto 0;color:var(--ink-soft);font-size:1.05rem}

  /* ---------- examples ---------- */
  .ex-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-top:34px}
  .ex{background:var(--panel);border:1px solid var(--line);border-radius:var(--radius);overflow:hidden}
  .ex img{width:100%;height:230px;object-fit:cover;display:block}
  .ex .body{padding:20px 22px 22px}
  .ex h3{font-size:1.25rem;font-weight:700}
  .ex .role{font-size:.8rem;font-weight:600;letter-spacing:.16em;text-transform:uppercase;color:var(--cyan);margin-top:2px}
  .ex p{color:var(--ink-soft);margin-top:9px;font-size:.99rem}
  .ex.text-only{display:flex;flex-direction:column;justify-content:center;background:linear-gradient(160deg,var(--panel-2),var(--panel))}
  .ex.text-only .mark{font-size:2rem;font-weight:800;color:var(--gold);line-height:1}
  .ex .logo-chip{background:#fdfbf4;border-radius:12px;padding:14px 18px;display:flex;align-items:center;justify-content:center;min-height:86px}
  .ex .logo-chip img{width:auto;height:auto;max-width:100%;max-height:62px;object-fit:contain;display:block}
  .ex .logo-row{display:flex;gap:10px}
  .ex .logo-row .logo-chip{flex:1;min-width:0;padding:12px 10px}
  .quote-line{
    margin-top:26px;text-align:center;font-family:"Lora",serif;font-style:italic;
    font-size:clamp(1.15rem,3vw,1.5rem);color:var(--ink);max-width:780px;margin-left:auto;margin-right:auto;
  }
  .quote-line span{color:var(--gold-soft)}

  /* ---------- path ---------- */
  .path{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-top:36px;position:relative}
  .path::before{content:"";position:absolute;top:27px;left:6%;right:6%;height:2px;
    background:linear-gradient(90deg,var(--gold),var(--cyan));opacity:.45;border-radius:2px}
  .step{position:relative}
  .step .dot{
    width:54px;height:54px;border-radius:50%;margin:0 auto;
    display:flex;align-items:center;justify-content:center;
    background:var(--space-2);border:2px solid var(--gold);
    font-weight:800;font-size:1.15rem;color:var(--gold-soft);position:relative;z-index:1;
  }
  .step:nth-child(even) .dot{border-color:var(--cyan);color:var(--cyan-soft)}
  .step h3{text-align:center;font-size:1.12rem;font-weight:700;margin-top:14px}
  .step p{text-align:center;color:var(--ink-soft);font-size:.94rem;margin-top:7px;padding:0 2px}
  .path-photos{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:30px}
  .path-photos figure{border-radius:var(--radius);overflow:hidden;border:1px solid var(--line);background:var(--panel)}
  .path-photos img{width:100%;height:270px;object-fit:cover;display:block}
  .path-photos figcaption{padding:14px 18px;color:var(--ink-soft);font-size:.95rem}
  .path-photos figcaption b{color:var(--ink);font-weight:600}

  /* ---------- beyond the kid ---------- */
  .beyond{display:grid;grid-template-columns:1.15fr .85fr;gap:16px;margin-top:34px}
  .beyond .lead-card{
    background:linear-gradient(160deg,var(--panel-2),var(--panel));
    border:1px solid var(--line);border-radius:var(--radius);padding:28px;
  }
  .beyond .lead-card p{font-size:1.13rem;color:var(--ink);line-height:1.65}
  .beyond .lead-card p + p{margin-top:14px;color:var(--ink-soft);font-size:1.02rem}
  .beyond .lead-card strong{color:var(--gold-soft);font-weight:600}
  .misplace{display:flex;flex-direction:column;gap:16px}
  .misplace .tile{
    flex:1;background:var(--panel);border:1px solid var(--line);border-radius:var(--radius);
    padding:22px 24px;display:flex;gap:16px;align-items:flex-start;
  }
  .misplace .tile .glyph{flex:none;width:34px;height:34px;color:var(--cyan)}
  .misplace .tile h3{font-size:1.08rem;font-weight:700}
  .misplace .tile p{color:var(--ink-soft);font-size:.96rem;margin-top:4px}
  .misplace .tile.good{border-color:rgba(242,181,68,.45)}
  .misplace .tile.good .glyph{color:var(--gold)}

  /* ---------- intelligence types ---------- */
  .types{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-top:34px}
  .type{
    background:linear-gradient(165deg,var(--panel-2),var(--panel));
    border:1px solid var(--line);border-radius:var(--radius);padding:24px 22px;
  }
  .type .glyph{width:32px;height:32px;color:var(--gold)}
  .type.alt .glyph{color:var(--cyan)}
  .type h3{font-size:1.18rem;font-weight:700;margin-top:12px}
  .type p{color:var(--ink-soft);font-size:.96rem;margin-top:7px}
  .agenda{
    margin-top:16px;border:1px dashed rgba(242,181,68,.5);border-radius:var(--radius);
    padding:20px 24px;display:flex;gap:16px;align-items:flex-start;
    background:rgba(242,181,68,.05);
  }
  .agenda .glyph{flex:none;width:30px;height:30px;color:var(--gold)}
  .agenda h3{font-size:1.08rem;font-weight:700}
  .agenda p{color:var(--ink-soft);font-size:.98rem;margin-top:4px}
  .agenda p strong{color:var(--ink);font-weight:500}

  /* ---------- stations ---------- */
  .station-grid{display:grid;grid-template-columns:repeat(6,1fr);gap:16px;margin-top:34px}
  .station{
    background:linear-gradient(165deg,var(--panel-2),var(--panel));
    border:1px solid var(--line);border-radius:var(--radius);padding:24px 22px;
  }
  .station.third{grid-column:span 2}
  .station.wide{grid-column:span 3}
  .station .glyph{width:30px;height:30px;color:var(--gold)}
  .station.alt .glyph{color:var(--cyan)}
  .station h3{font-size:1.16rem;font-weight:700;margin-top:10px}
  .station .where{font-size:.76rem;font-weight:600;letter-spacing:.15em;text-transform:uppercase;color:var(--cyan);margin-top:2px}
  .station.alt .where{color:var(--gold)}
  .station p{color:var(--ink-soft);font-size:.96rem;margin-top:8px}
  .station-rules{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:16px}
  .rule-card{background:var(--panel);border:1px solid var(--line);border-radius:var(--radius);padding:24px 26px}
  .rule-card h3{font-size:1.2rem;font-weight:700}
  .rule-card h3 .accent{color:var(--gold)}
  .rule-card h3 .accent-c{color:var(--cyan)}
  .rule-card p{color:var(--ink-soft);margin-top:9px;font-size:1rem}
  .rule-card p strong{color:var(--ink);font-weight:500}
  .signal{
    margin-top:16px;border:1px solid rgba(255,157,92,.45);border-radius:var(--radius);
    background:linear-gradient(165deg,rgba(255,157,92,.08),rgba(16,13,7,.5));
    padding:24px 26px;
  }
  .signal h3{font-size:1.25rem;font-weight:700}
  .signal p{color:var(--ink-soft);margin-top:7px;max-width:820px}
  .signal p strong{color:var(--ink);font-weight:500}

  /* ---------- partner ---------- */
  .partner{
    margin-top:34px;border-radius:var(--radius);padding:30px 28px;
    background:linear-gradient(160deg,var(--panel-2),var(--panel));
    border:1px solid var(--line);
  }
  .partner p{font-size:1.13rem;color:var(--ink);line-height:1.65;max-width:820px}
  .partner p + p{margin-top:14px;color:var(--ink-soft);font-size:1.05rem}
  .partner strong{color:var(--gold-soft);font-weight:600}

  footer{margin-top:80px;text-align:center;color:var(--ink-dim);font-size:.9rem}
  footer .fl{display:flex;align-items:center;justify-content:center;gap:10px;font-weight:600;letter-spacing:.14em;text-transform:uppercase;font-size:.78rem;color:var(--ink-soft)}
  footer img{width:34px;height:auto}
  footer p{margin-top:10px}

  @media (prefers-reduced-motion: reduce){
    html{scroll-behavior:auto}
  }

  @media (max-width:900px){
    .spark-grid{grid-template-columns:1fr 1fr}
    .card.wide,.card.third{grid-column:span 2}
    .ex-grid{grid-template-columns:1fr 1fr}
    .path{grid-template-columns:1fr;gap:26px}
    .path::before{left:26px;right:auto;top:4%;bottom:4%;width:2px;height:auto;background:linear-gradient(var(--gold),var(--cyan))}
    .step{display:grid;grid-template-columns:54px 1fr;column-gap:16px;text-align:left;align-items:start}
    .step .dot{margin:0}
    .step h3{text-align:left;margin-top:2px}
    .step p{text-align:left}
    .beyond{grid-template-columns:1fr}
    .types{grid-template-columns:1fr 1fr}
    .station-grid{grid-template-columns:1fr 1fr}
    .station.third,.station.wide{grid-column:span 2}
    .station-rules{grid-template-columns:1fr}
  }
  @media (max-width:560px){
    .spark-grid{grid-template-columns:1fr}
    .card.wide,.card.third{grid-column:span 1}
    .ex-grid{grid-template-columns:1fr}
    .path-photos{grid-template-columns:1fr}
    .hero{padding-top:44px}
    .one-line{padding:22px 20px 22px 24px}
    section{margin-top:64px}
    .types{grid-template-columns:1fr}
    .station-grid{grid-template-columns:1fr}
    .station.third,.station.wide{grid-column:span 1}
    .agenda{flex-direction:column;gap:10px}
  }
</style>
</head>
<body>
<div class="stars"></div>
<div class="nebula"></div>
<main>

  <header class="hero">
    <img class="logo" src="{{ asset('spark/spark-logo.png') }}" alt="FunLynk Spark logo — a kid with a backpack standing on a glowing globe, reaching up to a starburst spark, orbited by icons for science, code, art, music, sport, reading, and making">
    <h1>FunLynk <span class="spark-word">Spark</span></h1>
    <p class="tagline">Purpose &rarr; Character &rarr; Excellence</p>

    <div class="one-line rv">
      <div class="kicker">What we do</div>
      <p class="oneliner">We help kids discover <span class="hl">purpose</span> and build character through exposure to excellence.</p>
      <p class="follow">FunLynk Spark is a <strong>stewardship and character-building program</strong>. We expose young people to people who are excellent at what they do: artists, athletes, tradespeople, engineers, musicians, builders. Not everything resonates with every kid, and we expect many exposures to miss. But when something sparks in a kid, we facilitate that kid in the direction the spark calls them, with a living plan built around what they need next. Their own hunger does the rest, and on that road they build the character that excellence requires.</p>
    </div>

    <nav class="strip" aria-label="The five principles of SPARK">
      <a href="#s"><span class="L">S</span><span class="W">Stewardship</span></a>
      <a href="#p"><span class="L">P</span><span class="W">Pride</span></a>
      <a href="#a"><span class="L">A</span><span class="W">Attention</span></a>
      <a href="#r"><span class="L">R</span><span class="W">Reciprocity</span></a>
      <a href="#k"><span class="L">K</span><span class="W">Knowledge</span></a>
    </nav>
  </header>

  <section aria-label="The five principles">
    <div class="sec-head rv">
      <div class="kicker">Our philosophy</div>
      <h2>Five principles, <span class="accent">learned by hunger</span>, not by lecture</h2>
      <p>Spark does not teach these principles from a podium. Kids learn them the way every excellent person learned them: by wanting something badly enough to do what it takes.</p>
    </div>

    <div class="spark-grid">
      <article class="card wide rv" id="s">
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4.2 5.5 1.8z"/><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"/></svg>
        <div class="letter">S</div>
        <h3>Stewardship</h3>
        <p class="def"><strong>The key to a successful life.</strong> Stewardship is taking responsibility for what is under your control, and only that. A good steward takes inventory of their assets and resources, notices what each one needs to be maintained, and feeds it what it requires to live. Everything that lasts is being cared for by somebody.</p>
        <p class="program"><span class="plabel">In the program</span>Every kid takes inventory of what is theirs to care for, their station, their tools, their practice time, their commitments, and learns to feed each one what it needs to stay alive.</p>
        <p class="punch">The opposite of stewardship is neglect, and whatever you neglect will go away or die.</p>
      </article>

      <article class="card wide cyan rv" id="p">
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="6"/><path d="M15.5 13 17 22l-5-3-5 3 1.5-9"/></svg>
        <div class="letter">P</div>
        <h3>Pride</h3>
        <p class="def">A good steward takes pride in their work and aims above and beyond the standard. Pride here means <strong>pride in workmanship</strong>: the refusal to ship sloppy work, the insistence that what carries your name is done right. When you take pride in what you do, you become a person people recognize as valuable, and people pay attention to, gravitate towards, and take care of those they believe are valuable.</p>
        <p class="program"><span class="plabel">In the program</span>Kids put real work in front of real audiences, a performance, a build, a dish, a game, and learn to refuse the sloppy version before anyone else ever sees it.</p>
      </article>

      <article class="card third rv" id="a">
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
        <div class="letter">A</div>
        <h3>Attention</h3>
        <p class="def">A good steward pays attention. Attention to detail is what separates somebody who is good at something from somebody who is great. It is the difference between an art piece that is okay and a masterpiece, between something that feels good and something that changes people's lives.</p>
        <p class="program"><span class="plabel">In the program</span>Mentors teach kids to check the details that decide outcomes, the recipe step, the blueprint measurement, the rule of the game, before the moment costs them.</p>
        <p class="punch">One missed rule, one missing ingredient, one skipped step can be the difference between success and failure.</p>
      </article>

      <article class="card third cyan rv" id="r">
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 2.5 21 6.5l-4 4"/><path d="M3 12.5v-1a5 5 0 0 1 5-5h13"/><path d="M7 21.5 3 17.5l4-4"/><path d="M21 11.5v1a5 5 0 0 1-5 5H3"/></svg>
        <div class="letter">R</div>
        <h3>Reciprocity</h3>
        <p class="def">The world is built on <strong>exchange of value</strong>: something goes in, something comes out, and the circle keeps turning. Our kids learn that whatever they want in life will cost something, in effort, in practice, in money, in patience. They learn to assess that cost honestly, in effort, practice, money, and patience, and to count it worth paying before they chase what they want. The honest way to get it is to <strong>lead with value</strong>: give something real first, and what you want becomes possible. Disrupt the circle and things die; parasites, who take and give nothing back, are its antithesis. Even excellence charges admission. The glory of the best basketball player is bought with diligence, persistence, hours in the gym, film study, and respect for the rules. The magic of a musician is bought with practice and intimate knowledge of an instrument, a process that is boring long before it is beautiful.</p>
        <p class="program"><span class="plabel">In the program</span>Kids earn their way to the good stuff. Practice hours, helping at the station, and showing up for others are the currency that buys the field trip, the mentor's time, and the next level.</p>
        <p class="punch">You don't get anything for nothing, and getting something for nothing, unless it is a gift, is stealing.</p>
      </article>

      <article class="card third rv" id="k">
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="7.5" cy="15.5" r="4.5"/><path d="m10.8 12.2 9.7-9.7"/><path d="M15.5 7.5l3 3"/><path d="M18.5 4.5l2.5 2.5"/></svg>
        <div class="letter">K</div>
        <h3>Knowledge</h3>
        <p class="def">Knowledge is access; ignorance is exclusion. The prerequisite to every solution in this life is knowledge of how things work. A lack of knowledge will cause you to perish.</p>
        <p class="program"><span class="plabel">In the program</span>Every station and field trip teaches how something actually works, the blueprint behind the building, the process behind the product, so kids leave knowing how the world is put together.</p>
        <p class="punch">It can be the difference between life and death, and often is.</p>
      </article>
    </div>
  </section>

  <div class="band rv">
    <div class="big"><span class="g">Knowledge is access.</span><br><span class="c">Ignorance is exclusion.</span></div>
    <p>Every solution starts with knowing how things work, including knowing yourself: what you are good at, and what you were made to tend.</p>
  </div>

  <section aria-label="Stewardship examples">
    <div class="sec-head rv">
      <h2>Stewardship you can <span class="accent-c">point at</span></h2>
      <p>Pick any person or company that has lasted at the top, and underneath the talent you will find stewardship. Sometimes what they were given is obvious: a body, a voice, a business. Sometimes it is quieter: a talent they were born with, a perspective nobody else had, a position they were placed in. The ones who lasted took responsibility for what was theirs to care for, and fed it what it required, every day.</p>
    </div>

    <div class="ex-grid">
      <article class="ex rv">
        <img src="{{ asset('spark/jordan.jpg') }}" alt="Michael Jordan mid-air in a red Chicago Bulls uniform, going up to score at the rim">
        <div class="body">
          <h3>Michael Jordan</h3>
          <div class="role">Steward of body and talent</div>
          <p>Michael Jordan treated his body and his talent like assets under management. Talent got him drafted; stewardship made him the standard. The workouts before the workouts, the shots after practice, the refusal to take a night off from being the best. Nobody associates the word lazy with Michael Jordan, because he fed the gift every single day it was his to feed.</p>
        </div>
      </article>

      <article class="ex rv">
        <img src="{{ asset('spark/jackson.jpg') }}" alt="Michael Jackson performing on stage, singing into a microphone with one arm extended">
        <div class="body">
          <h3>Michael Jackson</h3>
          <div class="role">Steward of the craft</div>
          <p>Michael Jackson rehearsed a single dance move until it stopped being a move and became a signature. Every step, every vocal run, every frame of the visuals had to be right, because the work carried his name. The King of Pop was not crowned by talent. He was crowned by an unwillingness to ship anything unfinished.</p>
        </div>
      </article>

      <article class="ex rv">
        <img src="{{ asset('spark/beyonce.jpg') }}" alt="Beyoncé commanding a concert stage in a white embellished outfit, flames rising behind her">
        <div class="body">
          <h3>Beyoncé</h3>
          <div class="role">Steward of the performance</div>
          <p>Beyoncé rehearses until the performance is second nature, until she does not have to think about it on stage. That is what the audience actually sees: not effort, but freedom bought with thousands of hours nobody watched. Excellence looks effortless only after stewardship has done its work in private.</p>
        </div>
      </article>

      <article class="ex text-only rv">
        <div class="body">
          <div class="logo-chip"><img src="{{ asset('spark/tesla.png') }}" alt="Tesla logo"></div>
          <h3 style="margin-top:14px">Stewards of intelligence</h3>
          <p>Elon Musk is a steward of intelligence: whatever he decides can be done, he figures out how to do it. Electric cars people actually want, rockets that come back and land, factories run like products. Intelligence is the asset; he feeds it problems until they yield.</p>
        </div>
      </article>

      <article class="ex text-only rv">
        <div class="body">
          <div class="logo-chip"><img src="{{ asset('spark/amazon.png') }}" alt="Amazon logo"></div>
          <h3 style="margin-top:14px">Stewards of process</h3>
          <p>Amazon runs on stewardship of process. Every box, every route, every click is measured, maintained, and improved, because a system nobody tends quietly rots. The company that ships to the world got there by treating its own operations the way a good steward treats anything under their care: inventory it, feed it, fix it before it breaks.</p>
        </div>
      </article>

      <article class="ex text-only rv">
        <div class="body">
          <div class="logo-row">
            <div class="logo-chip"><img src="{{ asset('spark/chick-fil-a.png') }}" alt="Chick-fil-A logo"></div>
            <div class="logo-chip"><img src="{{ asset('spark/in-n-out.png') }}" alt="In-N-Out Burger logo"></div>
          </div>
          <h3 style="margin-top:14px">Stewards of a few things, done well</h3>
          <p>Chick-fil-A and In-N-Out do a few things and refuse to do them halfway. The lines are long and nobody minds, because the service is fast, the food is consistent, and the standard never slips. Focus is a form of stewardship too: care deeply about a short list, and tend it every day.</p>
        </div>
      </article>
    </div>

  </section>

  <!-- HOW IT WORKS -->
  <section aria-label="How the program works">
    <div class="sec-head rv">
      <h2>How the program <span class="accent">works</span></h2>
      <p>Five moves, in order. The program's job is the first three. The kid's hunger does the fourth. The fifth is what the city gets back. Exposure runs two ways: kids go out on field trips, and experts come to the kids.</p>
    </div>

    <div class="path">
      <div class="step rv">
        <div class="dot">1</div>
        <div class="txt">
          <h3>Exposure</h3>
          <p>Regular field trips out: a concert, R&amp;B or symphony, a movie, a class, a military base, a police station, an engineering or architecture firm where kids see the blueprints and how buildings get built. And experts brought in to where the kids already are.</p>
        </div>
      </div>
      <div class="step rv">
        <div class="dot">2</div>
        <div class="txt">
          <h3>The Spark</h3>
          <p>Everything will not resonate with every kid. Many exposures will miss. The hope is that something hits a particular kid.</p>
        </div>
      </div>
      <div class="step rv">
        <div class="dot">3</div>
        <div class="txt">
          <h3>Facilitation: A Living Plan</h3>
          <p>When a kid finds their spark, Spark builds a plan for that kid and keeps adjusting it, the way a case manager or social worker figures out what a person needs: the next class, the mentor, the practice space, the ride.</p>
        </div>
      </div>
      <div class="step rv">
        <div class="dot">4</div>
        <div class="txt">
          <h3>The Road of Excellence</h3>
          <p>The kid's own desire and curiosity drive them. On that road they learn stewardship, pride, attention to detail, reciprocity, and knowledge, because their hunger is driving them, not somebody telling them what to do.</p>
        </div>
      </div>
      <div class="step rv">
        <div class="dot">5</div>
        <div class="txt">
          <h3>Competent People, Right Places</h3>
          <p>People are more competent in positions when they love what they do. Spark helps kids find their first love; through careful facilitation they become competent at it, and society benefits.</p>
        </div>
      </div>
    </div>

    <div class="path-photos">
      <figure class="rv">
        <img src="{{ asset('spark/station-cooking.jpg') }}" alt="Two chefs demonstrating cooking at a stove while a circle of children in hairnets watches closely">
        <figcaption><b>Exposure looks like this.</b> Kids standing close enough to smell the pan, watching people who are excellent at the work do the work.</figcaption>
      </figure>
      <figure class="rv">
        <img src="{{ asset('spark/station-music.jpg') }}" alt="A mentor kneeling with an acoustic guitar, leading a small circle of children in a music lesson">
        <figcaption><b>Facilitation looks like this.</b> A mentor, a regular time, a real instrument, and a living plan that follows the kid as the spark grows.</figcaption>
      </figure>
    </div>
  </section>

  <!-- KNOW THE KID -->
  <section aria-label="Know the kid: intelligence types">
    <div class="sec-head rv">
      <h2>We assess each kid's <span class="accent">types of intelligence</span>.</h2>
      <p>Every child carries a different mix of intelligence. Spark's intention is to assess each kid for their types of intelligence, so we know what kind of kid we are working with. That knowledge shapes everything after it: which exposures we offer first, which experts we introduce, and how we facilitate once a spark appears. We do not guess at a kid. We learn the kid.</p>
    </div>

    <div class="types">
      <div class="type rv">
        <svg class="glyph" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
        <h3>Visual and Aesthetic</h3>
        <p>The kid who thinks in images, color, and design. They notice how things look and how a space feels before anyone says a word.</p>
      </div>
      <div class="type alt rv">
        <svg class="glyph" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
        <h3>Kinetic</h3>
        <p>The kid who learns through the body: movement, sport, building, doing. Sitting still is the hard part; motion is where they think.</p>
      </div>
      <div class="type rv">
        <svg class="glyph" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 4H6l6 8-6 8h12"/></svg>
        <h3>Numbers and Math</h3>
        <p>The kid who sees patterns, quantities, and systems. They want to know how many, how fast, and what the rule underneath is.</p>
      </div>
      <div class="type alt rv">
        <svg class="glyph" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
        <h3>Words and Expression</h3>
        <p>The kid who thinks out loud and on paper: stories, arguments, lyrics, jokes. Language is how they process the world.</p>
      </div>
    </div>

    <div class="agenda rv">
      <svg class="glyph" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/></svg>
      <div>
        <h3>The assessment comes first</h3>
        <p>Before the first field trip, Spark assesses each kid's types of intelligence. The result guides <strong>which exposures come first and how we help each kid best</strong>, so finding a spark never depends on luck.</p>
      </div>
    </div>
  </section>

  <!-- STATIONS -->
  <section aria-label="Stations at the Boys and Girls Club">
    <div class="sec-head rv">
      <h2>Stations at the Club: <span class="accent-c">choice inside structure</span></h2>
      <p>A concept we propose to implement at the Boys and Girls Club. Kids arrive with energy and freedom, and they go where they want. That freedom is worth keeping. Stations give it structure without killing it: a balance between chaos and order. Kids choose where to spend their time, and each station is a real craft with a host, a start time, and something to practice.</p>
    </div>

    <div class="station-grid">
      <article class="station third rv">
        <svg class="glyph" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m16 18 6-6-6-6"/><path d="m8 6-6 6 6 6"/></svg>
        <h3>Coding, AI, and Game Development</h3>
        <div class="where">The room upstairs</div>
        <p>Kids who want to build with computers get a real room, real tools, and a craft to practice.</p>
      </article>
      <article class="station third alt rv">
        <svg class="glyph" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
        <h3>Music</h3>
        <div class="where">The studio</div>
        <p>The studio becomes a station with a host and a session, not just a room kids wander through.</p>
      </article>
      <article class="station third rv">
        <svg class="glyph" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></svg>
        <h3>Cooking</h3>
        <div class="where">The kitchen</div>
        <p>A station where attention to detail is edible: one missing ingredient and the whole dish teaches the lesson.</p>
      </article>
      <article class="station wide alt rv">
        <svg class="glyph" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22a10 10 0 1 1 10-10c0 2.2-1.8 3-3 3h-2.2a2.3 2.3 0 0 0-1.8 3.3c.4.6.6 1.1.6 1.7 0 1.1-1 2-3.6 2z"/><circle cx="7.5" cy="10.5" r="1.1"/><circle cx="12" cy="7.5" r="1.1"/><circle cx="16.5" cy="10.5" r="1.1"/></svg>
        <h3>Art</h3>
        <div class="where">Its own time and table</div>
        <p>For the visual and aesthetic minds: materials out, a host who practices the craft, and work that gets kept and shown.</p>
      </article>
      <article class="station wide rv">
        <svg class="glyph" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1.5" y="9" width="3" height="6" rx="1"/><rect x="19.5" y="9" width="3" height="6" rx="1"/><rect x="4.5" y="6.5" width="3" height="11" rx="1"/><rect x="16.5" y="6.5" width="3" height="11" rx="1"/><path d="M7.5 12h9"/></svg>
        <h3>Sports and Jiu-Jitsu</h3>
        <div class="where">The gym and the mat</div>
        <p>For the kinetic minds: the body as the classroom, with discipline and repetition built into the practice itself.</p>
      </article>
    </div>

    <div class="station-rules">
      <div class="rule-card rv">
        <h3>How a station <span class="accent">works</span></h3>
        <p>The kid picks the station. <strong>The station has a start time, a host, and a craft to practice.</strong> Freedom lives in the choosing; structure lives in what happens after the choice. That is the balance between chaos and order.</p>
      </div>
      <div class="rule-card rv">
        <h3>Partners plug in <span class="accent-c">here</span></h3>
        <p>Terence, the Club's regional director, is building partnerships with the people who come to the program, and stations give that idea a shape: <strong>a partner organization hosts a station or leads a field trip</strong>, bringing its people and its craft directly to the kids. The Club provides the space, the young people, and the follow-through after the spark. We would like to build this with the Club, station by station.</p>
      </div>
    </div>

    <div class="signal rv">
      <h3>The station a kid returns to is the spark becoming visible</h3>
      <p>Choice inside structure does double duty. The kid picks the station; the station asks something of the kid. And the pattern tells the story: <strong>where a kid keeps coming back is where facilitation begins.</strong></p>
    </div>
  </section>

  <!-- BEYOND THE KID -->
  <section aria-label="Why it matters beyond the kid">
    <div class="sec-head rv">
      <h2>Why it matters <span class="accent-c">beyond the kid</span></h2>
      <p>Spark is not only a gift to the child. It is a repair for every system that child will one day hold a position in.</p>
    </div>

    <div class="beyond">
      <div class="lead-card rv">
        <p>A lot of the issues in our organizations and systems come from people who are <strong>not competent in their positions</strong>, and often they are not competent because they are <strong>misplaced</strong>: in a place they do not care about, misaligned with who they are and their talents.</p>
        <p>That is not to say people should not learn other skills, or that skills do not cross over. It is to say placement matters, and placement starts with a kid finding the thing that sparks them.</p>
        <p>And competence is not only about fit. <strong>People are more competent when they love what they do.</strong> Jordan is one of the most competent basketball players there is, and the most persistent, because he loves the game. Spark's job is to help a kid find their first love, then facilitate them toward it.</p>
      </div>
      <div class="misplace">
        <div class="tile rv">
          <svg class="glyph" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/><path d="m10 8 5 3-5 3z"/></svg>
          <div>
            <h3>Misplaced</h3>
            <p>Somebody good with computers, set down in a medical position that does not align with who they are. They probably will not thrive, and neither will the people depending on them.</p>
          </div>
        </div>
        <div class="tile good rv">
          <svg class="glyph" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5.5"/></svg>
          <div>
            <h3>Placed</h3>
            <p>The same person, found early and facilitated toward the work that sparks them. Competence stops being an accident and starts being the design.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- PARTNER WITH US -->
  <section aria-label="Partner with us">
    <div class="sec-head rv">
      <div class="kicker">Get involved</div>
      <h2>Partner <span class="accent">with us</span></h2>
      <p>Spark runs on exposure, and exposure runs on partners: the firm that opens its doors for an afternoon, the musician who lets kids sit in on a rehearsal, the tradesperson who hosts a station for a season.</p>
    </div>

    <div class="partner rv">
      <p>If your organization can show a young person what excellence looks like up close, we will bring the kids, learn who they are, and do the facilitation after the spark. That is the whole program: <strong>exposure, spark, facilitation, competence.</strong></p>
      <p>We are building it now, and we are looking for the partners who want to be part of it.</p>
    </div>
  </section>


  <footer>
    <div class="fl"><img src="{{ asset('spark/fl-logo.png') }}" alt=""> FunLynk Spark</div>
    <p>Discovering purpose and building character through exposure to excellence.</p>
  </footer>

</main>
</body>
</html>
