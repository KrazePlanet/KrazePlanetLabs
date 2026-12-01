<?php
/* ══════════════ PUBLIC HOSPITAL WEBSITE & AUTHENTICATION ══════════════ */

function page_home(): void {
    $depts = get_departments(true);
    $docs  = array_slice(get_clinicians(true), 0, 4);
    page_open('', '');
    ?>
<section class="mc-hero">
  <div class="container mc-hero-grid">
    <div>
      <div class="small mono" style="color:var(--mc-teal);font-weight:600;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:8px">
        Outpatient Care &amp; Clinical Diagnostics
      </div>
      <h1 style="font-size:1.85rem;font-weight:700;letter-spacing:-0.025em;margin-bottom:12px">
        Integrated specialist consultations, diagnostics, and patient health records.
      </h1>
      <p style="color:var(--mc-ink-2);font-size:0.95rem;max-width:560px;margin-bottom:22px;line-height:1.6">
        MediCore Health Systems connects multi-specialty outpatient clinics with centralized pathology and a secure digital patient portal for appointments, prescriptions, and verified laboratory reports.
      </p>
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="<?= url('book-appointment') ?>" class="btn btn-p btn-lg"><?= icon('calendar', 16) ?> Book an Appointment</a>
        <a href="<?= url('doctors') ?>" class="btn btn-o btn-lg"><?= icon('steth', 16) ?> Find a Doctor</a>
      </div>
      <div style="display:flex;gap:20px;margin-top:22px;padding-top:16px;border-top:1px solid var(--mc-border);flex-wrap:wrap;font-size:0.8rem;color:var(--mc-muted)">
        <span style="display:inline-flex;align-items:center;gap:6px"><?= icon('clock', 14) ?> Mon – Sat Outpatient Clinics</span>
        <span style="display:inline-flex;align-items:center;gap:6px"><?= icon('flask', 14) ?> Walk-in &amp; Home Phlebotomy</span>
        <span style="display:inline-flex;align-items:center;gap:6px"><?= icon('file', 14) ?> Digital Lab &amp; Rx Records</span>
      </div>
    </div>

    <div class="card">
      <div class="card-hdr" style="background:var(--mc-surface-2)">
        <h2>Patient &amp; Clinical Services</h2>
        <span class="small muted">Quick Access</span>
      </div>
      <div>
        <?php foreach ([
            ['calendar', 'Schedule an Outpatient Visit',   'Request a clinic slot by department or specialist.', 'book-appointment'],
            ['user',     'Patient Portal Sign In',         'View lab reports, prescriptions, and visit history.', 'login'],
            ['flask',    'Diagnostic Panels &amp; Tests',  'Review preparation guidelines, fees, and turnaround.', 'diagnostics'],
            ['building', 'Clinical Departments',           'Explore specialty outpatient clinics and hours.', 'departments'],
            ['lock',     'Clinician &amp; Staff Sign In',  'Electronic Health Record and administration portal.', 'login?staff=1'],
        ] as $idx => [$ic, $title, $desc, $href]): ?>
        <a href="<?= url($href) ?>" style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 18px;<?= $idx > 0 ? 'border-top:1px solid var(--mc-border);' : '' ?>color:var(--mc-ink)">
          <div style="display:flex;align-items:flex-start;gap:11px">
            <span style="color:var(--mc-teal);margin-top:2px"><?= icon($ic, 16) ?></span>
            <div>
              <div style="font-weight:600;font-size:0.86rem"><?= $title ?></div>
              <div class="small muted"><?= h($desc) ?></div>
            </div>
          </div>
          <span class="muted"><?= icon('arrow', 14) ?></span>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<section class="sec">
  <div class="container">
    <div class="ph">
      <div>
        <h2 class="sec-title">Medical Departments</h2>
        <p class="muted small">Outpatient specialty clinics integrated with central laboratory services.</p>
      </div>
      <a href="<?= url('departments') ?>" class="btn btn-o btn-sm">All departments <?= icon('arrow', 13) ?></a>
    </div>

    <div class="card tbl-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th>Department</th>
            <th class="hide-sm">Clinical Focus</th>
            <th class="hide-sm">Outpatient Hours</th>
            <th>Campus Location</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($depts as $dept): ?>
          <tr>
            <td>
              <div style="font-weight:600"><?= h($dept['name']) ?></div>
              <?php if (!empty($dept['head_name'])): ?>
                <div class="small muted">Lead: <?= h($dept['head_name']) ?></div>
              <?php endif; ?>
            </td>
            <td class="hide-sm small muted" style="max-width:360px"><?= h($dept['description']) ?></td>
            <td class="hide-sm small muted"><?= h($dept['opd_hours']) ?></td>
            <td class="small"><?= h($dept['location']) ?></td>
            <td style="text-align:right;white-space:nowrap">
              <a href="<?= url('doctors?dept=' . urlencode($dept['name'])) ?>" class="btn btn-o btn-sm">Clinicians</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<section class="sec" style="background:var(--mc-surface);border-top:1px solid var(--mc-border);border-bottom:1px solid var(--mc-border)">
  <div class="container">
    <div class="ph">
      <div>
        <h2 class="sec-title">Attending Clinicians</h2>
        <p class="muted small">Consult with board-qualified specialists across our outpatient clinics.</p>
      </div>
      <a href="<?= url('doctors') ?>" class="btn btn-o btn-sm">Search full directory <?= icon('arrow', 13) ?></a>
    </div>

    <div class="grid g2">
      <?php foreach ($docs as $d): ?>
      <div class="card pad" style="display:flex;gap:14px;align-items:flex-start;justify-content:space-between">
        <div style="display:flex;gap:13px;align-items:flex-start">
          <div class="mc-avatar"><?= h(initials($d['name'])) ?></div>
          <div>
            <h3 style="font-size:0.96rem;font-weight:600"><?= h($d['name']) ?></h3>
            <div class="small" style="color:var(--mc-teal-dark);font-weight:600"><?= h($d['department']) ?></div>
            <div class="small muted" style="margin-top:3px"><?= h($d['qualification'] ?: 'Consultant Specialist') ?></div>
            <div class="small muted" style="margin-top:4px;display:flex;align-items:center;gap:5px">
              <?= icon('clock', 13) ?> <?= h($d['consultation_hours'] ?: 'By appointment') ?>
            </div>
          </div>
        </div>
        <a href="<?= url('book-appointment?doctor=' . (int)$d['id']) ?>" class="btn btn-o btn-sm">Book</a>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="sec">
  <div class="container">
    <div class="ph">
      <div>
        <h2 class="sec-title">Diagnostic Panels &amp; Pathology</h2>
        <p class="muted small">Preventive screening panels and individual investigations with digital reporting.</p>
      </div>
      <a href="<?= url('diagnostics') ?>" class="btn btn-o btn-sm">Full test directory <?= icon('arrow', 13) ?></a>
    </div>

    <div class="card tbl-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th>Diagnostic Panel</th>
            <th class="hide-sm">Included Investigations</th>
            <th>Tests</th>
            <th>Fee</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach (PACKAGES as [$name, $price, $tests, $desc]): ?>
          <tr>
            <td>
              <div style="font-weight:600"><?= h($name) ?></div>
              <div class="small muted"><?= h($desc) ?></div>
            </td>
            <td class="hide-sm small muted"><?= h(implode(', ', array_map(fn($c) => TESTS[$c][0], $tests))) ?></td>
            <td class="mono small"><?= count($tests) ?></td>
            <td class="mono" style="font-weight:600">₹<?= number_format($price) ?></td>
            <td style="text-align:right"><a href="<?= url('diagnostics') ?>" class="btn btn-o btn-sm">Details</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php
    page_close();
}

function page_about(): void {
    page_open('About the Hospital', 'about');
    ?>
<section class="mc-page-band">
  <div class="container">
    <div class="small mono" style="color:var(--mc-teal);font-weight:600;margin-bottom:4px">MEDICORE HEALTH SYSTEMS</div>
    <h1>About the Hospital</h1>
    <p class="muted" style="max-width:680px">
      A multi-specialty outpatient hospital and diagnostic network designed around coordinated clinical care and unified medical documentation.
    </p>
  </div>
</section>

<section class="sec">
  <div class="container">
    <div class="grid g2" style="margin-bottom:28px;align-items:start">
      <div class="card pad">
        <h2 style="font-size:1.05rem;margin-bottom:10px">Clinical Care Model</h2>
        <p class="small muted" style="line-height:1.7;margin-bottom:12px">
          MediCore Health Systems brings primary internal medicine, specialist outpatient consultations, and clinical pathology together on a single unified platform. Every consultation, laboratory order, and prescription is recorded in one longitudinal patient chart so attending clinicians can collaborate without fragmented records.
        </p>
        <p class="small muted" style="line-height:1.7">
          Patients retain continuous access to their verified diagnostic results, visit summaries, medication schedules, and immunization records through the Patient Care Portal.
        </p>
      </div>

      <div class="card pad">
        <h2 style="font-size:1.05rem;margin-bottom:10px">Clinical Governance &amp; Privacy</h2>
        <p class="small muted" style="line-height:1.7;margin-bottom:12px">
          Patient health information is maintained under structured clinical governance guidelines. Access to medical charts, diagnostic reports, and prescribing workflows is organized by clinical role and care-team responsibility.
        </p>
        <p class="small muted" style="line-height:1.7">
          Our medical records administration monitors clinical audit trails, maintains accurate patient-clinician care assignments, and supports transparent documentation for every outpatient encounter.
        </p>
      </div>
    </div>

    <div class="card" style="margin-bottom:28px">
      <div class="card-hdr">
        <h2>Campus Facilities &amp; Wings</h2>
        <span class="small muted">Andheri East Medical Campus</span>
      </div>
      <div class="tbl-wrap">
        <table class="tbl">
          <thead>
            <tr>
              <th>Facility Wing</th>
              <th>Clinical Services</th>
              <th>Operating Hours</th>
              <th>Location</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td style="font-weight:600">Outpatient Wing A</td>
              <td class="small muted">General Medicine, Preventive Care, Adult Immunization &amp; Triage Desk</td>
              <td class="small">Mon – Sat, 08:30 AM – 06:00 PM</td>
              <td class="small">Ground &amp; Level 1</td>
            </tr>
            <tr>
              <td style="font-weight:600">Cardiac Care Block</td>
              <td class="small muted">Cardiology Consultations, 12-Lead ECG, Echocardiography &amp; ABPM</td>
              <td class="small">Mon – Sat, 09:00 AM – 04:00 PM</td>
              <td class="small">Level 2, East Block</td>
            </tr>
            <tr>
              <td style="font-weight:600">Outpatient Wing B</td>
              <td class="small muted">Endocrinology, Diabetes Nutrition Clinic &amp; Thyroid Follow-Up</td>
              <td class="small">Mon – Fri, 10:00 AM – 05:00 PM</td>
              <td class="small">Level 2, West Block</td>
            </tr>
            <tr>
              <td style="font-weight:600">Surgical &amp; Ortho Wing</td>
              <td class="small muted">Orthopaedic Consultations, Fracture Dressing &amp; Physiotherapy Planning</td>
              <td class="small">Tue – Sat, 10:00 AM – 04:00 PM</td>
              <td class="small">Level 1, South Wing</td>
            </tr>
            <tr>
              <td style="font-weight:600">Central Diagnostic Centre</td>
              <td class="small muted">Outpatient Phlebotomy, Haematology, Clinical Biochemistry &amp; Endocrinology Lab</td>
              <td class="small">Mon – Sat, 07:00 AM – 06:00 PM</td>
              <td class="small">Ground Floor, Main Lobby</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card pad" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap">
      <div>
        <h2 style="font-size:1rem;margin-bottom:3px">Need to schedule an outpatient consultation?</h2>
        <p class="small muted">Browse our attending specialists or submit an appointment request online.</p>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="<?= url('doctors') ?>" class="btn btn-o btn-sm">Find a Doctor</a>
        <a href="<?= url('book-appointment') ?>" class="btn btn-p btn-sm">Book Appointment</a>
      </div>
    </div>
  </div>
</section>
<?php
    page_close();
}

function page_departments(): void {
    $depts = get_departments(true);
    page_open('Medical Departments', 'departments');
    ?>
<section class="mc-page-band">
  <div class="container">
    <div class="small mono" style="color:var(--mc-teal);font-weight:600;margin-bottom:4px">CLINICAL SERVICES</div>
    <h1>Medical Departments</h1>
    <p class="muted" style="max-width:680px">
      Explore our outpatient specialty clinics, clinical scope, and consultation schedules.
    </p>
  </div>
</section>

<section class="sec">
  <div class="container">
    <?php if (!$depts): ?>
      <div class="card empty">No active departments configured.</div>
    <?php else: ?>
      <div class="grid g2">
        <?php foreach ($depts as $d): ?>
        <article id="<?= h($d['slug']) ?>" class="card pad" style="display:flex;flex-direction:column;justify-content:space-between;gap:14px">
          <div>
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:8px">
              <h2 style="font-size:1.05rem;font-weight:700"><?= h($d['name']) ?></h2>
              <span class="tag t-teal"><?= (int)$d['doctor_count'] ?> Clinician<?= (int)$d['doctor_count'] === 1 ? '' : 's' ?></span>
            </div>
            <p class="small muted" style="line-height:1.6;margin-bottom:12px"><?= h($d['description']) ?></p>

            <div class="mc-kv-grid" style="padding:12px 0;border-top:1px solid var(--mc-border);border-bottom:1px solid var(--mc-border)">
              <div>
                <div class="mc-kv-label">Services</div>
                <div class="small"><?= h($d['services'] ?: 'Outpatient specialist care') ?></div>
              </div>
              <div>
                <div class="mc-kv-label">Outpatient Hours</div>
                <div class="small"><?= h($d['opd_hours']) ?></div>
              </div>
              <div>
                <div class="mc-kv-label">Campus Location</div>
                <div class="small"><?= h($d['location'] ?: 'Main Campus') ?></div>
              </div>
              <?php if (!empty($d['head_name'])): ?>
              <div>
                <div class="mc-kv-label">Department Lead</div>
                <div class="small" style="font-weight:600"><?= h($d['head_name']) ?></div>
              </div>
              <?php endif; ?>
            </div>
          </div>

          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a href="<?= url('doctors?dept=' . urlencode($d['name'])) ?>" class="btn btn-o btn-sm">View Clinicians</a>
            <a href="<?= url('book-appointment?dept=' . urlencode($d['name'])) ?>" class="btn btn-p btn-sm">Book Consultation</a>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php
    page_close();
}

function page_doctors(): void {
    $deptFilter = trim($_GET['dept'] ?? '');
    $q          = trim($_GET['q'] ?? '');
    $depts      = get_departments(true);
    $allDocs    = get_clinicians(true, $deptFilter);

    $docs = array_values(array_filter($allDocs, function ($d) use ($q) {
        if ($q === '') return true;
        $hay = strtolower($d['name'] . ' ' . $d['department'] . ' ' . ($d['qualification'] ?? '') . ' ' . ($d['bio'] ?? ''));
        return str_contains($hay, strtolower($q));
    }));

    page_open('Find a Doctor', 'doctors');
    ?>
<section class="mc-page-band">
  <div class="container">
    <div class="ph" style="margin-bottom:0">
      <div>
        <div class="small mono" style="color:var(--mc-teal);font-weight:600;margin-bottom:4px">PHYSICIAN DIRECTORY</div>
        <h1>Find a Doctor</h1>
        <p class="muted">Search attending specialists by name, qualification, or clinical department.</p>
      </div>
      <form method="GET" action="<?= url('doctors') ?>" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        <input class="in" name="q" value="<?= h($q) ?>" placeholder="Search doctor or specialty" style="width:220px">
        <select name="dept" class="in" style="width:200px" onchange="this.form.submit()">
          <option value="">All Departments</option>
          <?php foreach ($depts as $dp): ?>
          <option value="<?= h($dp['name']) ?>" <?= $deptFilter === $dp['name'] ? 'selected' : '' ?>><?= h($dp['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-p btn-sm">Search</button>
        <?php if ($deptFilter !== '' || $q !== ''): ?>
          <a href="<?= url('doctors') ?>" class="btn btn-o btn-sm">Reset</a>
        <?php endif; ?>
      </form>
    </div>
  </div>
</section>

<section class="sec">
  <div class="container">
    <?php if (!$docs): ?>
      <div class="card empty">
        <?= icon('steth', 30) ?>
        <div style="margin-bottom:10px">No clinicians matched your current filter.</div>
        <a href="<?= url('doctors') ?>" class="btn btn-o btn-sm">Show all clinicians</a>
      </div>
    <?php else: ?>
      <div class="grid g2">
        <?php foreach ($docs as $d): ?>
        <div class="card pad" style="display:flex;flex-direction:column;justify-content:space-between;gap:14px">
          <div>
            <div style="display:flex;gap:14px;align-items:flex-start;margin-bottom:12px">
              <div class="mc-avatar"><?= h(initials($d['name'])) ?></div>
              <div>
                <h2 style="font-size:1.02rem;font-weight:700"><?= h($d['name']) ?></h2>
                <div class="small" style="color:var(--mc-teal-dark);font-weight:600"><?= h($d['department']) ?></div>
                <div class="small muted"><?= h($d['qualification'] ?: 'Consultant Specialist') ?><?= !empty($d['experience_years']) ? ' · ' . (int)$d['experience_years'] . ' yrs experience' : '' ?></div>
              </div>
            </div>
            <?php if (!empty($d['bio'])): ?>
              <p class="small muted" style="line-height:1.6;margin-bottom:12px"><?= h($d['bio']) ?></p>
            <?php endif; ?>
            <div class="small muted" style="display:flex;align-items:center;gap:6px">
              <?= icon('clock', 14) ?> <span>OPD Schedule: <?= h($d['consultation_hours'] ?: 'By appointment') ?></span>
            </div>
          </div>
          <div style="padding-top:12px;border-top:1px solid var(--mc-border);display:flex;justify-content:space-between;align-items:center;gap:10px">
            <span class="small muted">Andheri East Campus</span>
            <a href="<?= url('book-appointment?doctor=' . (int)$d['id']) ?>" class="btn btn-p btn-sm">Book Appointment</a>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php
    page_close();
}

function page_diagnostics(): void {
    page_open('Diagnostics & Laboratory Services', 'diagnostics');
    $u = user();
    $bookHref = ($u && $u['role'] === 'patient') ? 'portal/book-test' : 'book-appointment?dept=Pathology+%26+Lab+Medicine';
    ?>
<section class="mc-page-band">
  <div class="container">
    <div class="ph" style="margin-bottom:0">
      <div>
        <div class="small mono" style="color:var(--mc-teal);font-weight:600;margin-bottom:4px">PATHOLOGY &amp; LAB MEDICINE</div>
        <h1>Diagnostics &amp; Laboratory Services</h1>
        <p class="muted">Outpatient phlebotomy, preventive health panels, and pathologist-verified electronic reports.</p>
      </div>
      <a href="<?= url($bookHref) ?>" class="btn btn-p btn-sm"><?= icon('flask', 15) ?> Schedule Lab Collection</a>
    </div>
  </div>
</section>

<section class="sec">
  <div class="container">
    <div class="card pad" style="margin-bottom:28px">
      <div class="mc-kv-grid">
        <div>
          <div class="mc-kv-label">Walk-In Phlebotomy</div>
          <div class="small">Mon – Sat, 07:00 AM – 06:00 PM at Diagnostic Centre (Ground Floor)</div>
        </div>
        <div>
          <div class="mc-kv-label">Home Sample Collection</div>
          <div class="small">Morning fasting windows from 07:00 AM to 11:00 AM via Patient Portal</div>
        </div>
        <div>
          <div class="mc-kv-label">Report Verification</div>
          <div class="small">Reviewed by Pathology &amp; Lab Medicine and published directly to Patient Portal</div>
        </div>
      </div>
    </div>

    <h2 style="font-size:1.12rem;font-weight:700;margin-bottom:14px">Preventive Health Panels</h2>
    <div class="grid g2" style="margin-bottom:32px">
      <?php foreach (PACKAGES as [$name, $price, $tests, $desc]): ?>
      <div class="card pad" style="display:flex;flex-direction:column;justify-content:space-between;gap:14px">
        <div>
          <div style="display:flex;justify-content:space-between;align-items:baseline;gap:12px;margin-bottom:6px">
            <h3 style="font-size:1rem;font-weight:700"><?= h($name) ?></h3>
            <span class="mono" style="font-size:1.06rem;font-weight:700">₹<?= number_format($price) ?></span>
          </div>
          <p class="small muted" style="margin-bottom:12px"><?= h($desc) ?></p>
          <ul style="list-style:none;font-size:0.83rem;border-top:1px solid var(--mc-border);padding-top:10px">
            <?php foreach ($tests as $t): ?>
            <li style="display:flex;gap:8px;align-items:center;margin-bottom:5px;color:var(--mc-ink-2)">
              <span style="color:var(--mc-teal)"><?= icon('check', 14) ?></span>
              <span><?= h(TESTS[$t][0]) ?></span>
            </li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;padding-top:10px;border-top:1px solid var(--mc-border)">
          <span class="small muted"><?= count($tests) ?> investigations included</span>
          <a href="<?= url($bookHref) ?>" class="btn btn-p btn-sm">Schedule Panel</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="ph">
      <div>
        <h2 style="font-size:1.12rem;font-weight:700">Individual Laboratory Investigations</h2>
        <p class="small muted">Search available pathology assays, specimen types, and preparation requirements.</p>
      </div>
      <input type="search" class="in" style="width:240px" placeholder="Filter tests..." data-filter-input="#mc-test-rows tr">
    </div>

    <div class="card tbl-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th>Investigation</th>
            <th class="hide-sm">Specimen</th>
            <th class="hide-sm">Preparation</th>
            <th class="hide-sm">Turnaround</th>
            <th>Fee</th>
            <th></th>
          </tr>
        </thead>
        <tbody id="mc-test-rows">
          <?php foreach (TESTS as $code => [$name, $price, $sample, $prep, $tat]): ?>
          <tr>
            <td style="font-weight:600"><?= h($name) ?></td>
            <td class="muted hide-sm"><?= h($sample) ?></td>
            <td class="muted hide-sm small"><?= h($prep) ?></td>
            <td class="muted hide-sm small"><?= h($tat) ?></td>
            <td class="mono">₹<?= number_format($price) ?></td>
            <td style="text-align:right">
              <a href="<?= url(($u && $u['role'] === 'patient') ? 'portal/book-test?test=' . urlencode($code) : 'book-appointment?dept=Pathology+%26+Lab+Medicine') ?>" class="btn btn-o btn-sm">Book</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php
    page_close();
}

function page_book_appointment(): void {
    $u = user();
    $docs = get_clinicians(true);
    $depts = get_departments(true);
    $preDoc  = (int)($_GET['doctor'] ?? 0);
    $preDept = trim($_GET['dept'] ?? '');

    page_open('Book an Appointment', 'book-appointment');
    ?>
<section class="mc-page-band">
  <div class="container">
    <div class="small mono" style="color:var(--mc-teal);font-weight:600;margin-bottom:4px">OUTPATIENT SCHEDULING</div>
    <h1>Appointment Booking</h1>
    <p class="muted">Schedule an outpatient consultation with a MediCore specialist.</p>
  </div>
</section>

<section class="sec">
  <div class="container">
    <div class="grid g2" style="align-items:start;gap:24px">
      <?php if ($u && $u['role'] === 'patient'): ?>
        <form class="card pad" method="POST" action="<?= url('portal/appointments') ?>">
          <?= csrf_field() ?>
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
            <h2 style="font-size:1.04rem">Book Directly to Your Patient Record</h2>
            <span class="tag t-teal">Signed in: <?= h($u['name']) ?></span>
          </div>
          <div class="form-row">
            <label class="l">Attending Clinician</label>
            <select class="in" name="doctor" required>
              <?php foreach ($docs as $d):
                $sel = ($preDoc === (int)$d['id']) || ($preDoc === 0 && $preDept !== '' && $d['department'] === $preDept);
              ?>
              <option value="<?= (int)$d['id'] ?>" <?= $sel ? 'selected' : '' ?>><?= h($d['name']) ?> — <?= h($d['department']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="grid g2" style="gap:12px">
            <div class="form-row">
              <label class="l">Preferred Date</label>
              <input class="in" type="date" name="date" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= date('Y-m-d', strtotime('+2 days')) ?>">
            </div>
            <div class="form-row">
              <label class="l">Time Slot</label>
              <select class="in" name="time">
                <?php foreach (['09:30 AM', '10:00 AM', '10:30 AM', '11:00 AM', '11:30 AM', '12:00 PM', '03:00 PM', '04:00 PM'] as $t): ?>
                <option><?= $t ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-row">
            <label class="l">Reason for Visit</label>
            <input class="in" name="reason" required maxlength="200" placeholder="e.g. Annual health consultation or follow-up review">
          </div>
          <button class="btn btn-p btn-block">Confirm Appointment</button>
        </form>
      <?php else: ?>
        <form class="card pad" method="POST" action="<?= url('book-appointment') ?>">
          <?= csrf_field() ?>
          <h2 style="font-size:1.04rem;margin-bottom:4px">Request an Outpatient Consultation</h2>
          <p class="small muted" style="margin-bottom:16px">Our care coordination desk confirms requested slots by email and phone.</p>

          <div class="grid g2" style="gap:12px">
            <div class="form-row">
              <label class="l">Patient Full Name</label>
              <input class="in" name="patient_name" required maxlength="120" value="<?= h($u['name'] ?? '') ?>">
            </div>
            <div class="form-row">
              <label class="l">Mobile Number</label>
              <input class="in" name="phone" required maxlength="30" placeholder="+91 98200 00000" value="<?= h($u['phone'] ?? '') ?>">
            </div>
          </div>

          <div class="form-row">
            <label class="l">Email Address</label>
            <input class="in" type="email" name="email" required maxlength="190" value="<?= h($u['email'] ?? '') ?>">
          </div>

          <div class="grid g2" style="gap:12px">
            <div class="form-row">
              <label class="l">Department</label>
              <select class="in" name="department" required>
                <?php foreach ($depts as $dp): ?>
                <option value="<?= h($dp['name']) ?>" <?= $preDept === $dp['name'] ? 'selected' : '' ?>><?= h($dp['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-row">
              <label class="l">Preferred Clinician (Optional)</label>
              <select class="in" name="doctor_id">
                <option value="">First available specialist</option>
                <?php foreach ($docs as $d): ?>
                <option value="<?= (int)$d['id'] ?>" <?= $preDoc === (int)$d['id'] ? 'selected' : '' ?>><?= h($d['name']) ?> (<?= h($d['department']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="grid g2" style="gap:12px">
            <div class="form-row">
              <label class="l">Preferred Date</label>
              <input class="in" type="date" name="preferred_date" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= date('Y-m-d', strtotime('+2 days')) ?>">
            </div>
            <div class="form-row">
              <label class="l">Preferred Time Window</label>
              <select class="in" name="preferred_slot">
                <option>Morning (09:00 AM – 12:00 PM)</option>
                <option>Afternoon (12:00 PM – 03:00 PM)</option>
                <option>Evening (03:00 PM – 06:00 PM)</option>
              </select>
            </div>
          </div>

          <div class="form-row">
            <label class="l">Reason for Consultation</label>
            <textarea class="in" name="reason" rows="3" required maxlength="255" placeholder="Briefly describe symptoms or type of follow-up needed"></textarea>
          </div>

          <button class="btn btn-p btn-block">Submit Appointment Request</button>
        </form>
      <?php endif; ?>

      <div style="display:flex;flex-direction:column;gap:16px">
        <div class="card pad">
          <h3 style="font-size:0.96rem;margin-bottom:8px">Registered Patients</h3>
          <p class="small muted" style="line-height:1.6;margin-bottom:14px">
            Already have a MediCore Patient Portal account? Sign in to select exact clinician time slots, view your calendar, and manage upcoming visits directly.
          </p>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a href="<?= url('login') ?>" class="btn btn-p btn-sm">Patient Portal Sign In</a>
            <a href="<?= url('register') ?>" class="btn btn-o btn-sm">Create Patient Account</a>
          </div>
        </div>

        <div class="card pad">
          <h3 style="font-size:0.96rem;margin-bottom:10px">Preparing for Your Visit</h3>
          <ul style="padding-left:18px;font-size:0.83rem;color:var(--mc-ink-2);line-height:1.75">
            <li>Please arrive 15 minutes prior to your scheduled outpatient slot.</li>
            <li>Carry a valid photo ID and any recent external laboratory or imaging reports.</li>
            <li>For fasting blood panels (Lipid Profile, LFT), observe an 8–12 hour overnight fast with water permitted.</li>
            <li>Care coordination desk: <span class="mono">+91 (022) 5550-0140</span> (Mon – Sat).</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>
<?php
    page_close();
}

function action_book_public_appointment(): void {
    verify_csrf();
    $name   = trim($_POST['patient_name'] ?? '');
    $email  = strtolower(trim($_POST['email'] ?? ''));
    $phone  = trim($_POST['phone'] ?? '');
    $dept   = trim($_POST['department'] ?? '');
    $docId  = (int)($_POST['doctor_id'] ?? 0) ?: null;
    $date   = $_POST['preferred_date'] ?? '';
    $slot   = trim($_POST['preferred_slot'] ?? '');
    $reason = trim($_POST['reason'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '' || $dept === '' || !DateTime::createFromFormat('Y-m-d', $date) || $date <= date('Y-m-d') || $reason === '') {
        flash('error', 'Please complete all required appointment request fields with a valid future date.');
        redirect('book-appointment');
    }

    db()->prepare('INSERT INTO appointment_requests(patient_name,email,phone,department,doctor_id,preferred_date,preferred_slot,reason) VALUES(?,?,?,?,?,?,?,?)')
        ->execute([
            mb_substr($name, 0, 120),
            mb_substr($email, 0, 190),
            mb_substr($phone, 0, 30),
            mb_substr($dept, 0, 100),
            $docId,
            $date,
            mb_substr($slot, 0, 30),
            mb_substr($reason, 0, 255),
        ]);
    $reqId = (int)db()->lastInsertId();
    audit_log('APPOINTMENT_REQUEST', '/book-appointment', 'allowed', 'Request #' . $reqId . ' (' . $dept . ')');
    flash('success', 'Appointment request #' . $reqId . ' received for ' . date('d M Y', strtotime($date)) . '. Our scheduling desk will contact you shortly.');
    redirect('book-appointment');
}

function page_contact(): void {
    $depts = get_departments(true);
    page_open('Contact Us', 'contact');
    ?>
<section class="mc-page-band">
  <div class="container">
    <div class="small mono" style="color:var(--mc-teal);font-weight:600;margin-bottom:4px">CAMPUS &amp; SUPPORT</div>
    <h1>Contact Us</h1>
    <p class="muted">Reach our outpatient appointment desk, laboratory wing, or medical records office.</p>
  </div>
</section>

<section class="sec">
  <div class="container">
    <div class="grid g2" style="align-items:start;gap:24px">
      <div class="card pad">
        <h2 style="font-size:1.04rem;margin-bottom:16px">Hospital Directory &amp; Desks</h2>
        <?php foreach ([
            ['phone',    'Outpatient Appointment Desk', '+91 (022) 5550-0140 · Mon – Sat, 08:00 AM – 08:00 PM'],
            ['flask',    'Diagnostic &amp; Lab Desk',   '+91 (022) 5550-0142 · Mon – Sat, 07:00 AM – 06:00 PM'],
            ['file',     'Medical Records Office',      '+91 (022) 5550-0145 · Mon – Fri, 09:00 AM – 05:00 PM'],
            ['mail',     'Patient Care Email',          'care@medicore.example'],
            ['pin',      'Main Campus Address',         'Plot 14, Sector 8 Health Park, Andheri East, Mumbai 400069'],
        ] as [$ic, $k, $v]): ?>
        <div style="display:flex;gap:12px;padding:10px 0;border-bottom:1px solid var(--mc-border)">
          <span style="color:var(--mc-teal);margin-top:2px"><?= icon($ic, 18) ?></span>
          <div>
            <div style="font-weight:600;font-size:0.88rem"><?= $k ?></div>
            <div class="small muted"><?= h($v) ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <form class="card pad" method="POST" action="<?= url('contact') ?>">
        <?= csrf_field() ?>
        <h2 style="font-size:1.04rem;margin-bottom:14px">Send an Inquiry</h2>
        <div class="grid g2" style="gap:12px">
          <div class="form-row"><label class="l">Your Name</label><input class="in" name="name" required maxlength="120"></div>
          <div class="form-row"><label class="l">Phone (Optional)</label><input class="in" name="phone" maxlength="30"></div>
        </div>
        <div class="grid g2" style="gap:12px">
          <div class="form-row"><label class="l">Email Address</label><input class="in" type="email" name="email" required maxlength="190"></div>
          <div class="form-row">
            <label class="l">Department / Topic</label>
            <select class="in" name="department">
              <option value="General Inquiry">General Inquiry</option>
              <option value="Appointments & Scheduling">Appointments &amp; Scheduling</option>
              <option value="Diagnostic Lab Services">Diagnostic Lab Services</option>
              <option value="Medical Records">Medical Records</option>
              <?php foreach ($depts as $d): ?>
              <option value="<?= h($d['name']) ?>"><?= h($d['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-row"><label class="l">Message</label><textarea class="in" name="message" rows="5" required maxlength="2000"></textarea></div>
        <button class="btn btn-p">Submit Inquiry</button>
      </form>
    </div>
  </div>
</section>
<?php
    page_close();
}

function action_contact(): void {
    verify_csrf();
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $dept  = trim($_POST['department'] ?? 'General Inquiry');
    $msg   = trim($_POST['message'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $msg === '') {
        flash('error', 'Please enter your name, a valid email address, and your message.');
        redirect('contact');
    }

    db()->prepare('INSERT INTO contact_inquiries(name,email,phone,department,message) VALUES(?,?,?,?,?)')
        ->execute([
            mb_substr($name, 0, 120),
            mb_substr($email, 0, 190),
            mb_substr($phone, 0, 30),
            mb_substr($dept, 0, 100),
            mb_substr($msg, 0, 2000),
        ]);
    flash('success', 'Thank you. Your inquiry has been routed to our patient care desk.');
    redirect('contact');
}

/* ══════════════ AUTHENTICATION PAGES & ACTIONS ══════════════ */
function auth_card_open(string $title, string $sub): void {
    page_open($title);
    ?>
<div class="container" style="max-width:450px;padding:44px 20px">
  <div class="card pad" style="padding:26px">
    <h1 style="font-size:1.3rem;font-weight:700;margin-bottom:4px"><?= h($title) ?></h1>
    <p class="muted small" style="margin-bottom:18px"><?= h($sub) ?></p>
<?php
}

function auth_card_close(): void {
    echo "  </div>\n</div>\n";
    page_close();
}

function page_login(): void {
    $u = user();
    if ($u) {
        redirect($u['role'] === 'doctor' ? 'portal/clinician' : ($u['role'] === 'admin' ? 'portal/admin/users' : 'portal'));
    }
    $isStaff = !empty($_GET['staff']);
    if ($isStaff) {
        auth_card_open('Clinician & Staff Sign In', 'Authorized MediCore physicians, laboratory staff, and administrators.');
    } else {
        auth_card_open('Patient Portal Sign In', 'Access your appointments, prescriptions, and laboratory reports.');
    }
    ?>
    <div class="mc-tabs" style="width:100%;margin-bottom:18px;display:grid;grid-template-columns:1fr 1fr;text-align:center">
      <a href="<?= url('login') ?>" class="mc-tab <?= !$isStaff ? 'on' : '' ?>">Patient Portal</a>
      <a href="<?= url('login?staff=1') ?>" class="mc-tab <?= $isStaff ? 'on' : '' ?>">Clinician &amp; Staff</a>
    </div>

    <form method="POST" action="<?= url('login') ?>">
      <?= csrf_field() ?>
      <div class="form-row">
        <label class="l" for="mc-email"><?= $isStaff ? 'Staff email address' : 'Email address' ?></label>
        <input id="mc-email" class="in" type="email" name="email" required autofocus autocomplete="username">
      </div>
      <div class="form-row">
        <label class="l" for="mc-pass">Password</label>
        <input id="mc-pass" class="in" type="password" name="password" required autocomplete="current-password">
      </div>
      <div style="text-align:right;margin:-4px 0 16px" class="small">
        <a href="<?= url('forgot-password') ?>">Forgot password?</a>
      </div>
      <button class="btn <?= $isStaff ? 'btn-n' : 'btn-p' ?> btn-block btn-lg">Sign in</button>
    </form>

    <?php if (!$isStaff): ?>
    <p class="small muted" style="text-align:center;margin-top:16px">
      New to MediCore? <a href="<?= url('register') ?>">Create a patient account</a>
    </p>
    <?php else: ?>
    <p class="small muted" style="text-align:center;margin-top:16px">
      Looking for patient records? <a href="<?= url('login') ?>">Switch to Patient Portal</a>
    </p>
    <?php endif; ?>
<?php
    auth_card_close();
}

function action_login(): void {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $st = db()->prepare('SELECT * FROM users WHERE email=?');
    $st->execute([$email]);
    $u = $st->fetch();

    if (!$u || ($u['status'] ?? 'active') !== 'active' || !password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        audit_log('LOGIN_FAILED', '/login', 'denied', 'Email: ' . $email);
        flash('error', 'Incorrect email or password, or account inactive.');
        redirect('login');
    }

    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    audit_log('LOGIN_SUCCESS', '/login', 'allowed', 'Role: ' . $u['role']);

    $next = $_SESSION['after_login'] ?? '';
    unset($_SESSION['after_login']);
    if (is_string($next) && preg_match('#^' . preg_quote(BASE, '#') . '/portal(/[A-Za-z0-9/_-]*)?(\?[A-Za-z0-9=&_-]*)?$#', $next)) {
        header('Location: ' . $next);
        exit;
    }

    redirect(match ($u['role']) {
        'doctor' => 'portal/clinician',
        'admin'  => 'portal/admin/users',
        default  => 'portal',
    });
}

function page_register(): void {
    if (user()) redirect('portal');
    auth_card_open('Patient Registration', 'Register for online appointment scheduling, prescriptions, and lab reports.');
    ?>
    <form method="POST" action="<?= url('register') ?>">
      <?= csrf_field() ?>
      <div class="form-row"><label class="l">Full name</label><input class="in" name="name" required maxlength="100" autocomplete="name"></div>
      <div class="form-row"><label class="l">Email address</label><input class="in" type="email" name="email" required maxlength="190" autocomplete="email"></div>
      <div class="form-row"><label class="l">Mobile number</label><input class="in" name="phone" required maxlength="20" placeholder="+91 98200 00000" autocomplete="tel"></div>
      <div class="grid g2" style="gap:12px">
        <div class="form-row"><label class="l">Date of birth</label><input class="in" type="date" name="dob" required max="<?= date('Y-m-d') ?>"></div>
        <div class="form-row"><label class="l">Gender</label><select class="in" name="gender"><option value="F">Female</option><option value="M">Male</option><option value="O">Other</option></select></div>
      </div>
      <div class="form-row"><label class="l">Password</label><input class="in" type="password" name="password" required minlength="8" autocomplete="new-password"></div>
      <div class="form-row"><label class="l">Confirm password</label><input class="in" type="password" name="password2" required minlength="8" autocomplete="new-password"></div>
      <label class="small muted" style="display:flex;gap:8px;align-items:flex-start;margin-bottom:16px">
        <input type="checkbox" required style="margin-top:3px">
        <span>I consent to storing my clinical records in the MediCore Patient Care Portal.</span>
      </label>
      <button class="btn btn-p btn-block btn-lg">Create Patient Account</button>
    </form>
    <p class="small muted" style="text-align:center;margin-top:16px">Already registered? <a href="<?= url('login') ?>">Sign in</a></p>
<?php
    auth_card_close();
}

function action_register(): void {
    verify_csrf();
    $name  = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $dob   = $_POST['dob'] ?? '';
    $g     = in_array($_POST['gender'] ?? '', ['M', 'F', 'O'], true) ? $_POST['gender'] : 'O';
    $pw    = $_POST['password'] ?? '';

    $err = match (true) {
        $name === '' || mb_strlen($name) > 100                                 => 'Please enter your full name.',
        !filter_var($email, FILTER_VALIDATE_EMAIL)                             => 'Please enter a valid email address.',
        !preg_match('/^\+?[0-9 ]{8,18}$/', $phone)                             => 'Please enter a valid mobile number.',
        !DateTime::createFromFormat('Y-m-d', $dob) || $dob > date('Y-m-d')     => 'Please enter a valid date of birth.',
        strlen($pw) < 8                                                        => 'Password must be at least 8 characters.',
        $pw !== ($_POST['password2'] ?? '')                                    => 'Passwords do not match.',
        default                                                                => null,
    };

    if (!$err) {
        $st = db()->prepare('SELECT 1 FROM users WHERE email=?');
        $st->execute([$email]);
        if ($st->fetchColumn()) {
            $err = 'An account with this email already exists.';
        }
    }
    if ($err) {
        flash('error', $err);
        redirect('register');
    }

    $docId = (int)db()->query("SELECT id FROM users WHERE email='sharma@staff.example.com' LIMIT 1")->fetchColumn() ?: null;

    db()->prepare('INSERT INTO users(name,email,password_hash,role,assigned_doctor_id,gender,dob,phone) VALUES(?,?,?,?,?,?,?,?)')
        ->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT), 'patient', $docId, $g, $dob, $phone]);

    session_regenerate_id(true);
    $_SESSION['uid'] = (int)db()->lastInsertId();
    audit_log('PATIENT_REGISTERED', '/register', 'allowed', 'MRN ' . mrn($_SESSION['uid']));
    flash('success', 'Welcome to MediCore. Your Medical Record Number (MRN) is ' . mrn($_SESSION['uid']) . '.');
    redirect('portal');
}

function page_forgot(): void {
    auth_card_open('Reset Password', 'Enter your registered email to receive recovery instructions.');
    ?>
    <form method="POST" action="<?= url('forgot-password') ?>">
      <?= csrf_field() ?>
      <div class="form-row"><label class="l">Email address</label><input class="in" type="email" name="email" required></div>
      <button class="btn btn-p btn-block">Send recovery instructions</button>
    </form>
    <p class="small muted" style="text-align:center;margin-top:16px"><a href="<?= url('login') ?>">Back to sign in</a></p>
<?php
    auth_card_close();
}

function action_forgot(): void {
    verify_csrf();
    flash('info', 'If an account matches that address, recovery instructions have been sent.');
    redirect('login');
}

function action_logout(): void {
    verify_csrf();
    audit_log('LOGOUT', '/logout', 'info', 'Session ended');
    $_SESSION = [];
    session_destroy();
    header('Location: ' . url('login'));
    exit;
}
