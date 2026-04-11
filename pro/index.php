<?php
declare(strict_types=1);

$config = require __DIR__ . '/config.php';
require __DIR__ . '/lib/security.php';

$site = $config['site'];
$year = (int)date('Y');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($site['name']) ?> — <?= h($site['tagline']) ?></title>
  <meta name="description" content="A premium boutique stay with an intimate restaurant experience. Reservations, private dining, and curated tasting menus.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body{ font-family: "DM Sans", ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial; }
  </style>
  <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
  <div class="topbar">
    <div class="container">
      <div class="nav">
        <a class="brand" href="/pro/">
          <div class="logo" aria-hidden="true"></div>
          <div>
            <strong><?= h($site['name']) ?></strong>
            <span><?= h($site['tagline']) ?></span>
          </div>
        </a>
        <div class="links">
          <a href="#stay">Stay</a>
          <a href="#menu">Menu</a>
          <a href="#reserve">Reserve</a>
          <a href="#contact">Contact</a>
          <a href="admin.php" class="btn ghost" style="height:auto;padding:8px 12px;">Admin</a>
        </div>
        <a class="btn primary" href="#reserve">Book a table</a>
      </div>
    </div>
  </div>

  <main>
    <section class="hero">
      <div class="container">
        <div class="grid">
          <div class="heroCard">
            <div class="heroInner">
              <div>
                <div class="kicker"><span class="dot"></span> Boutique stay • Chef-led kitchen • Private dining</div>
                <h1>Quiet luxury, bold flavors — all in one address.</h1>
                <p>
                  <?= h($site['name']) ?> blends a modern boutique hotel with an intimate restaurant.
                  Come for the seasonal tasting menu, stay for the calm rooms, and leave with a story.
                </p>
                <div class="heroActions">
                  <a class="btn primary" href="#reserve">Reserve now</a>
                  <a class="btn" href="#menu">Explore menu</a>
                </div>
                <div class="heroMeta">
                  <div class="pill"><strong>4.8</strong> avg rating</div>
                  <div class="pill"><strong>Seasonal</strong> chef’s menu</div>
                  <div class="pill"><strong><?= h($site['city']) ?></strong> city-center</div>
                </div>
              </div>
              <aside class="heroAside">
                <h3>Tonight’s availability</h3>
                <div class="stat"><span>Tables</span><b>Limited</b></div>
                <div class="stat"><span>Private dining</span><b>2 slots</b></div>
                <div class="stat"><span>Rooms</span><b>3 left</b></div>
                <div class="stat"><span>Check‑in</span><b>2:00 PM</b></div>
                <div class="stat"><span>Kitchen</span><b>6:30–11:00</b></div>
                <div style="margin-top:12px; display:flex; gap:10px; flex-wrap:wrap;">
                  <a class="btn" href="#stay">View rooms</a>
                  <a class="btn ghost" href="#contact">Ask a question</a>
                </div>
              </aside>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section id="stay" class="section">
      <div class="container">
        <div class="sectionHeader">
          <div>
            <h2>Stay</h2>
            <p>Soundproof rooms, premium bedding, fast Wi‑Fi, and thoughtful details — built for rest.</p>
          </div>
        </div>
        <div class="cards">
          <div class="card feature">
            <h3>Signature King</h3>
            <p>Sunset view, rainfall shower, work desk, and a mini bar curated by our sommelier.</p>
            <div class="tag">From ₹6,999/night</div>
          </div>
          <div class="card feature">
            <h3>Courtyard Twin</h3>
            <p>Calm, airy, and perfect for business travel with 24/7 coffee on request.</p>
            <div class="tag">From ₹5,499/night</div>
          </div>
          <div class="card feature">
            <h3>Garden Suite</h3>
            <p>Separate lounge, soaking tub, and private breakfast service delivered hot.</p>
            <div class="tag">From ₹9,999/night</div>
          </div>
        </div>
      </div>
    </section>

    <section id="menu" class="section">
      <div class="container">
        <div class="sectionHeader">
          <div>
            <h2>Kitchen</h2>
            <p>Seasonal ingredients, clean plating, and flavors that feel familiar and new at the same time.</p>
          </div>
        </div>
        <div class="cards">
          <div class="card wide">
            <h3>Chef’s picks</h3>
            <div class="menuList">
              <div class="menuItem">
                <div>
                  <strong>Smoked Tomato & Burrata</strong>
                  <small>Basil oil, toasted seeds, warm sourdough.</small>
                </div>
                <div class="price">₹490</div>
              </div>
              <div class="menuItem">
                <div>
                  <strong>Charred Corn Ribs</strong>
                  <small>Chili-lime glaze, herb yogurt, crunchy crumbs.</small>
                </div>
                <div class="price">₹390</div>
              </div>
              <div class="menuItem">
                <div>
                  <strong>Slow-cooked Butter Chicken</strong>
                  <small>Silky makhani, fenugreek aroma, naan or rice.</small>
                </div>
                <div class="price">₹640</div>
              </div>
              <div class="menuItem">
                <div>
                  <strong>Chocolate + Sea Salt Tart</strong>
                  <small>Dark ganache, caramel, and a crisp shell.</small>
                </div>
                <div class="price">₹320</div>
              </div>
            </div>
          </div>
          <div class="card feature">
            <h3>Private dining</h3>
            <p>Host a 6–18 guest dinner with a dedicated chef and custom menu.</p>
            <div class="tag">48h notice recommended</div>
          </div>
          <div class="card feature">
            <h3>Bar program</h3>
            <p>Low-ABV cocktails, local spirits, and a rotating zero-proof list.</p>
            <div class="tag">Open till late</div>
          </div>
        </div>
      </div>
    </section>

    <section id="reserve" class="section">
      <div class="container">
        <div class="sectionHeader">
          <div>
            <h2>Reservations</h2>
            <p>Book a table (saved to the database). We’ll confirm by email.</p>
          </div>
        </div>
        <div class="cards">
          <div class="card half">
            <h3>Book a table</h3>
            <form class="form" data-kind="reservation" method="post">
              <input type="text" name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;" aria-hidden="true">
              <div class="two">
                <div class="field">
                  <label for="r_name">Name</label>
                  <input id="r_name" name="name" placeholder="Your full name" required>
                </div>
                <div class="field">
                  <label for="r_phone">Phone</label>
                  <input id="r_phone" name="phone" placeholder="+91..." required>
                </div>
              </div>
              <div class="two">
                <div class="field">
                  <label for="r_email">Email</label>
                  <input id="r_email" name="email" type="email" placeholder="you@example.com" required>
                </div>
                <div class="field">
                  <label for="r_guests">Guests</label>
                  <select id="r_guests" name="guests" required>
                    <?php for ($i=1; $i<=12; $i++): ?>
                      <option value="<?= $i ?>"><?= $i ?></option>
                    <?php endfor; ?>
                  </select>
                </div>
              </div>
              <div class="two">
                <div class="field">
                  <label for="r_date">Date</label>
                  <input id="r_date" name="date" type="date" required>
                </div>
                <div class="field">
                  <label for="r_time">Time</label>
                  <input id="r_time" name="time" type="time" required>
                </div>
              </div>
              <div class="field">
                <label for="r_msg">Notes (optional)</label>
                <textarea id="r_msg" name="message" placeholder="Allergies, occasion, seating preference…"></textarea>
              </div>
              <label class="hint">
                <input type="checkbox" name="consent_marketing" value="1">
                I’d like updates about special menus and events.
              </label>
              <button class="btn primary" type="submit">Save reservation</button>
              <div class="toast" data-toast></div>
              <div class="hint">Your entry is stored in `pro/data/site.sqlite`.</div>
            </form>
          </div>
          <div class="card half">
            <h3>Events & stays</h3>
            <p>Want a room + dinner package or private event? Send a message and we’ll tailor it.</p>
            <div class="tag">Response within 24 hours</div>
            <div style="height:14px"></div>
            <h3 style="margin-top:0">Newsletter</h3>
            <form class="form" data-kind="newsletter" method="post">
              <input type="text" name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;" aria-hidden="true">
              <div class="field">
                <label for="n_email">Email</label>
                <input id="n_email" name="email" type="email" placeholder="you@example.com" required>
              </div>
              <label class="hint">
                <input type="checkbox" name="consent_marketing" value="1" checked>
                Yes, send occasional updates (no spam).
              </label>
              <button class="btn" type="submit">Save subscription</button>
              <div class="toast" data-toast></div>
            </form>
          </div>
        </div>
      </div>
    </section>

    <section id="contact" class="section">
      <div class="container">
        <div class="sectionHeader">
          <div>
            <h2>Contact</h2>
            <p>Questions, collaborations, or press inquiries — saved to the database.</p>
          </div>
        </div>
        <div class="cards">
          <div class="card wide">
            <h3>Send a message</h3>
            <form class="form" data-kind="contact" method="post">
              <input type="text" name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;" aria-hidden="true">
              <div class="two">
                <div class="field">
                  <label for="c_name">Name</label>
                  <input id="c_name" name="name" placeholder="Your name" required>
                </div>
                <div class="field">
                  <label for="c_email">Email</label>
                  <input id="c_email" name="email" type="email" placeholder="you@example.com" required>
                </div>
              </div>
              <div class="two">
                <div class="field">
                  <label for="c_subject">Subject</label>
                  <input id="c_subject" name="subject" placeholder="What’s this about?">
                </div>
                <div class="field">
                  <label for="c_phone">Phone (optional)</label>
                  <input id="c_phone" name="phone" placeholder="+91...">
                </div>
              </div>
              <div class="field">
                <label for="c_message">Message</label>
                <textarea id="c_message" name="message" placeholder="Write your message…" required></textarea>
              </div>
              <button class="btn primary" type="submit">Save message</button>
              <div class="toast" data-toast></div>
            </form>
          </div>
          <div class="card feature">
            <h3>Visit</h3>
            <p><?= h($site['address']) ?></p>
            <div class="tag"><?= h($site['city']) ?></div>
            <div style="height:12px"></div>
            <h3>Call</h3>
            <p><?= h($site['phone']) ?></p>
            <div style="height:12px"></div>
            <h3>Email</h3>
            <p><?= h($site['email']) ?></p>
          </div>
          <div class="card feature">
            <h3>Hours</h3>
            <p>Restaurant: 6:30 PM – 11:00 PM</p>
            <p>Lobby: 24/7</p>
            <div class="tag">Walk-ins welcome</div>
          </div>
        </div>
      </div>
    </section>

    <footer class="footer">
      <div class="container">
        <div class="footerGrid">
          <div>
            <div class="brand" style="margin-bottom:10px;">
              <div class="logo" aria-hidden="true"></div>
              <div>
                <strong><?= h($site['name']) ?></strong>
                <span><?= h($site['tagline']) ?></span>
              </div>
            </div>
            <div class="fine">
              Designed for speed and clarity. Built with PHP + SQLite so entries are saved locally.
            </div>
          </div>
          <div>
            <div class="fine"><strong>Quick links</strong></div>
            <div class="fine" style="margin-top:10px; display:grid; gap:8px;">
              <a href="#stay">Stay</a>
              <a href="#menu">Menu</a>
              <a href="#reserve">Reserve</a>
              <a href="#contact">Contact</a>
            </div>
          </div>
          <div>
            <div class="fine"><strong>Admin</strong></div>
            <div class="fine" style="margin-top:10px;">
              View saved entries at <a href="admin.php" class="btn" style="height:auto;padding:8px 12px; display:inline-flex;">/pro/admin.php</a>
            </div>
          </div>
        </div>
        <div class="fine" style="margin-top:18px; border-top:1px solid rgba(255,255,255,.12); padding-top:14px;">
          © <?= $year ?> <?= h($site['name']) ?>. All rights reserved.
        </div>
      </div>
    </footer>
  </main>

  <script src="assets/app.js"></script>
</body>
</html>

