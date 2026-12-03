<?php
// JOIN Online — Board QuestionCard IDOR (biographical/contact PII leak).
// Ref: HackerOne #2586641 (U.S. DoD). The board endpoints under
// /JOINOnline/Board/QuestionCard/<user-id>/<board>/<section>/<bool> render a
// member's biographical record by the numeric user-id in the path with no
// ownership check, so changing the id discloses any other member's PII.
// Member ids are sequential and guessable.

session_start();

// ── Database ────────────────────────────────────────────────────────────────
$db_host = getenv('DB_HOST') ?: 'localhost';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: '';
$db_name = getenv('DB_NAME') ?: 'KrazePlanet';
mysqli_report(MYSQLI_REPORT_OFF);
$db = @new mysqli($db_host, $db_user, $db_pass);
if ($db->connect_error) { http_response_code(500); die('Service unavailable'); }
$db->query("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$db->select_db($db_name);
$db->set_charset('utf8mb4');

$db->query("CREATE TABLE IF NOT EXISTS lab_join_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rank VARCHAR(40) NOT NULL DEFAULT '',
    name VARCHAR(120) NOT NULL DEFAULT '',
    service VARCHAR(40) NOT NULL DEFAULT 'U.S. Army',
    component VARCHAR(40) NOT NULL DEFAULT 'Active',
    unit VARCHAR(140) NOT NULL DEFAULT '',
    dob DATE DEFAULT NULL,
    ssn_last4 VARCHAR(4) NOT NULL DEFAULT '',
    dod_id VARCHAR(12) NOT NULL DEFAULT '',
    address VARCHAR(200) NOT NULL DEFAULT '',
    phone VARCHAR(40) NOT NULL DEFAULT '',
    personal_email VARCHAR(190) NOT NULL DEFAULT '',
    emergency_contact VARCHAR(190) NOT NULL DEFAULT '',
    remarks VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
// Fuller personnel record (idempotent so existing databases pick it up).
foreach ([
    "pay_grade VARCHAR(6) NOT NULL DEFAULT ''",
    "branch VARCHAR(80) NOT NULL DEFAULT ''",
    "mos VARCHAR(80) NOT NULL DEFAULT ''",
    "duty_title VARCHAR(120) NOT NULL DEFAULT ''",
    "duty_location VARCHAR(80) NOT NULL DEFAULT ''",
    "birthplace VARCHAR(120) NOT NULL DEFAULT ''",
    "citizenship VARCHAR(60) NOT NULL DEFAULT ''",
    "date_of_rank DATE DEFAULT NULL",
    "basd DATE DEFAULT NULL",
    "clearance VARCHAR(140) NOT NULL DEFAULT ''",
    "marital_status VARCHAR(40) NOT NULL DEFAULT ''",
    "dependents VARCHAR(255) NOT NULL DEFAULT ''",
    "work_phone VARCHAR(40) NOT NULL DEFAULT ''",
    "civ_education VARCHAR(255) NOT NULL DEFAULT ''",
    "mil_education VARCHAR(255) NOT NULL DEFAULT ''",
    "zone VARCHAR(40) NOT NULL DEFAULT ''",
    "photo VARCHAR(80) DEFAULT NULL",
    "awards TEXT",
    "assignments TEXT",
    "evaluations TEXT",
    "seed_v INT NOT NULL DEFAULT 0",
] as $col) { $db->query("ALTER TABLE lab_join_members ADD COLUMN IF NOT EXISTS $col"); }
$db->query("ALTER TABLE lab_join_members MODIFY remarks VARCHAR(500) NOT NULL DEFAULT ''");

// ── Helpers ─────────────────────────────────────────────────────────────────
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function save_fields(mysqli $db, int $id, array $f): void {
    $set = []; $vals = [];
    foreach ($f as $k => $v) { $set[] = "`$k`=?"; $vals[] = is_array($v) ? json_encode($v) : $v; }
    $vals[] = $id;
    $st = $db->prepare("UPDATE lab_join_members SET " . implode(',', $set) . " WHERE id=?");
    $st->bind_param(str_repeat('s', count($vals) - 1) . 'i', ...$vals);
    $st->execute(); $st->close();
}
function pay_grade_for(string $rank): string {
    $map = ['2LT'=>'O-1','1LT'=>'O-2','CPT'=>'O-3','MAJ'=>'O-4','LTC'=>'O-5','COL'=>'O-6','BG'=>'O-7',
            'WO1'=>'W-1','CW2'=>'W-2','CW3'=>'W-3','PVT'=>'E-2','PFC'=>'E-3','SPC'=>'E-4','SGT'=>'E-5',
            'SSG'=>'E-6','SFC'=>'E-7','MSG'=>'E-8','1SG'=>'E-8','SGM'=>'E-9','CSM'=>'E-9'];
    return $map[strtoupper(trim($rank))] ?? 'O-3';
}

// ── Seeded members (ids sequential like the report's 1327/1328) ─────────────
// [id, email, password, rank, name, fields...]
$roster = [
  [1322,'a.washington@mail.mil','washington-2026','MAJ','Andre L. Washington', [
    'component'=>'Active','branch'=>'Military Intelligence','mos'=>'35D — All-Source Intelligence Officer',
    'duty_title'=>'Brigade S2','unit'=>'1st Stryker Brigade Combat Team, 4th Infantry Division','duty_location'=>'Fort Carson, CO',
    'dob'=>'1987-02-17','birthplace'=>'Baltimore, MD','ssn_last4'=>'6082','dod_id'=>'1241907753',
    'date_of_rank'=>'2022-08-01','basd'=>'2009-05-23','clearance'=>'Top Secret / SCI — investigation closed 11 Mar 2024',
    'marital_status'=>'Married','dependents'=>'Spouse: Keisha Washington (DOB 1988-09-30); Child: Malik (DOB 2016-04-12)',
    'address'=>'7714 Cobalt Ridge Dr, Colorado Springs, CO 80923','phone'=>'+1 (719) 555-0163','work_phone'=>'DSN 691-4402',
    'personal_email'=>'andre.washington87@homemail.test','emergency_contact'=>'Keisha Washington (spouse) +1 (719) 555-0164',
    'civ_education'=>'M.A., Intelligence Studies — American Military University (2021); B.A., Political Science — Morgan State University (2009)',
    'mil_education'=>'Command and General Staff College (2023); MI Captains Career Course (2014); Airborne',
    'zone'=>'Primary zone','photo'=>'1472099645785-5658abf4ff4e',
    'awards'=>['Bronze Star Medal','Meritorious Service Medal (2nd award)','Army Commendation Medal (3rd award)','Combat Action Badge','Parachutist Badge'],
    'assignments'=>[['2024-06','Present','1st SBCT, 4th Infantry Division','Brigade S2','Fort Carson, CO'],['2021-05','2024-05','US Army Intelligence and Security Command','Operations Officer','Fort Belvoir, VA'],['2018-04','2021-04','2nd Cavalry Regiment','Squadron S2','Vilseck, Germany'],['2014-09','2018-03','25th Infantry Division','Battalion S2','Schofield Barracks, HI']],
    'evaluations'=>[['2026-05-31','OER — Annual','LTC P. Grayson','COL R. Ingram','Most Qualified'],['2025-05-31','OER — Annual','LTC P. Grayson','COL R. Ingram','Highly Qualified'],['2024-05-31','OER — Change of Rater','LTC D. Shah','COL M. Ortega','Highly Qualified']],
    'remarks'=>'Packet complete. Senior rater enumeration 2 of 9.']],
  [1323,'m.obrien@mail.mil','obrien-2026','CPT',"Megan T. O'Brien", [
    'component'=>'Active','branch'=>'Signal Corps','mos'=>'25A — Signal, General',
    'duty_title'=>'Company Commander','unit'=>'HHC, 3rd Signal Brigade, III Armored Corps','duty_location'=>'Fort Cavazos, TX',
    'dob'=>'1993-07-08','birthplace'=>'Scranton, PA','ssn_last4'=>'2219','dod_id'=>'1306651248',
    'date_of_rank'=>'2021-11-01','basd'=>'2015-05-16','clearance'=>'Secret — continuous evaluation enrolled',
    'marital_status'=>'Single','dependents'=>'None',
    'address'=>'302 Oakmont Ave Apt 12, Harker Heights, TX 76548','phone'=>'+1 (254) 555-0119','work_phone'=>'DSN 737-1180',
    'personal_email'=>'megobrien93@homemail.test','emergency_contact'=>"Patrick O'Brien (father) +1 (570) 555-0102",
    'civ_education'=>'B.S., Electrical Engineering — Penn State University (2015)',
    'mil_education'=>'Signal Captains Career Course (2020); Basic Officer Leader Course (2015)',
    'zone'=>'Below zone','photo'=>'1438761681033-6461ffad8d80',
    'awards'=>['Meritorious Service Medal','Army Commendation Medal (2nd award)','Army Achievement Medal','National Defense Service Medal'],
    'assignments'=>[['2025-01','Present','3rd Signal Brigade','Company Commander','Fort Cavazos, TX'],['2021-02','2024-12','7th Signal Command','Network Operations Officer','Fort Eisenhower, GA'],['2016-01','2021-01','1st Cavalry Division','Platoon Leader / XO','Fort Cavazos, TX']],
    'evaluations'=>[['2026-01-31','OER — Annual','LTC R. Bishop','COL A. Fenwick','Most Qualified'],['2025-01-31','OER — Change of Duty','MAJ K. Lindqvist','COL A. Fenwick','Highly Qualified']],
    'remarks'=>'Below-zone consideration. Awaiting updated DA photo.']],
  [1324,'r.tanaka@mail.mil','tanaka-2026','LTC','Raymond K. Tanaka', [
    'component'=>'Active','branch'=>'Cyber Corps','mos'=>'17A — Cyber Operations Officer',
    'duty_title'=>'Deputy G6','unit'=>'US Army Cyber Command','duty_location'=>'Fort Eisenhower, GA',
    'dob'=>'1982-12-03','birthplace'=>'Honolulu, HI','ssn_last4'=>'7734','dod_id'=>'1162085519',
    'date_of_rank'=>'2021-06-01','basd'=>'2004-05-29','clearance'=>'Top Secret / SCI — polygraph (CI) 2025',
    'marital_status'=>'Married','dependents'=>'Spouse: Lena Tanaka (DOB 1984-02-11); Children: Kai (2012), Mia (2015)',
    'address'=>'4519 Wheeler Lake Rd, Martinez, GA 30907','phone'=>'+1 (706) 555-0186','work_phone'=>'DSN 780-2219',
    'personal_email'=>'rk.tanaka@homemail.test','emergency_contact'=>'Lena Tanaka (spouse) +1 (706) 555-0187',
    'civ_education'=>'M.S., Computer Science — Naval Postgraduate School (2016); B.S., Computer Engineering — University of Hawaii (2004)',
    'mil_education'=>'Army War College (selected, FY27); Command and General Staff College (2017)',
    'zone'=>'Primary zone','photo'=>'1519085360753-af0119f7cbe7',
    'awards'=>['Legion of Merit','Bronze Star Medal','Meritorious Service Medal (3rd award)','Joint Service Commendation Medal'],
    'assignments'=>[['2024-07','Present','US Army Cyber Command','Deputy G6','Fort Eisenhower, GA'],['2021-06','2024-06','Cyber Protection Brigade','Battalion Commander','Fort Eisenhower, GA'],['2018-01','2021-05','US Cyber Command','Joint Planner','Fort Meade, MD']],
    'evaluations'=>[['2026-06-30','OER — Annual','COL T. Whitaker','BG S. Holloway','Most Qualified'],['2025-06-30','OER — Annual','COL T. Whitaker','BG S. Holloway','Most Qualified']],
    'remarks'=>'Board member alternate. Records screened 14 Nov 2026.']],
  [1325,'l.herrera@mail.mil','herrera-2026','SFC','Luis A. Herrera', [
    'component'=>'Active','branch'=>'Infantry','mos'=>'11B — Infantryman',
    'duty_title'=>'Platoon Sergeant','unit'=>'2nd Battalion, 504th PIR, 82nd Airborne Division','duty_location'=>'Fort Liberty, NC',
    'dob'=>'1989-04-25','birthplace'=>'San Antonio, TX','ssn_last4'=>'5197','dod_id'=>'1279914036',
    'date_of_rank'=>'2023-03-01','basd'=>'2008-08-11','clearance'=>'Secret',
    'marital_status'=>'Divorced','dependents'=>'Child: Sofia Herrera (DOB 2014-10-02) — joint custody',
    'address'=>'1188 Raeford Rd, Fayetteville, NC 28305','phone'=>'+1 (910) 555-0148','work_phone'=>'DSN 236-7731',
    'personal_email'=>'lherrera.82nd@homemail.test','emergency_contact'=>'Maria Herrera (mother) +1 (210) 555-0127',
    'civ_education'=>'A.A., General Studies — Fayetteville Technical Community College (2019)',
    'mil_education'=>'Senior Leader Course (2022); Ranger School; Jumpmaster',
    'zone'=>'Primary zone','photo'=>'1500648767791-00dcc994a43e',
    'awards'=>['Bronze Star Medal (V)','Purple Heart','Army Commendation Medal (4th award)','Ranger Tab','Combat Infantryman Badge'],
    'assignments'=>[['2023-05','Present','2-504th PIR, 82nd Airborne','Platoon Sergeant','Fort Liberty, NC'],['2019-02','2023-04','75th Ranger Regiment','Squad Leader','Fort Benning, GA'],['2008-12','2019-01','173rd Airborne Brigade','Team Leader','Vicenza, Italy']],
    'evaluations'=>[['2026-03-31','NCOER — Annual','1LT C. Mendez','LTC J. Rourke','Most Qualified'],['2025-03-31','NCOER — Annual','CPT B. Avery','LTC J. Rourke','Highly Qualified']],
    'remarks'=>'Profile (temporary) on file through Feb 2027 — knee. Family care plan current.']],
  [1326,'a.bello@mail.mil','bello-2026','CPT','Aisha N. Bello', [
    'component'=>'National Guard','branch'=>'Medical Service Corps','mos'=>'70B — Health Services Administration',
    'duty_title'=>'Medical Operations Officer','unit'=>'Joint Force HQ, Maryland Army National Guard','duty_location'=>'Baltimore, MD',
    'dob'=>'1990-01-29','birthplace'=>'Lagos, Nigeria','ssn_last4'=>'8840','dod_id'=>'1290457712',
    'date_of_rank'=>'2020-09-15','basd'=>'2013-06-02','clearance'=>'Secret',
    'marital_status'=>'Married','dependents'=>'Spouse: Tunde Bello (DOB 1987-05-19)',
    'address'=>'22 Harbor View Ct, Towson, MD 21204','phone'=>'+1 (410) 555-0155','work_phone'=>'+1 (410) 555-0400 x217',
    'personal_email'=>'aisha.bello@homemail.test','emergency_contact'=>'Tunde Bello (spouse) +1 (410) 555-0156',
    'civ_education'=>'M.H.A. — Johns Hopkins University (2018); B.S., Biology — University of Maryland (2012)',
    'mil_education'=>'AMEDD Captains Career Course (2019)',
    'zone'=>'Primary zone','photo'=>'1573497019940-1c28c88b4f3e',
    'awards'=>['Army Commendation Medal (2nd award)','Army Reserve Components Achievement Medal','Humanitarian Service Medal'],
    'assignments'=>[['2022-10','Present','JFHQ, Maryland ARNG','Medical Operations Officer','Baltimore, MD'],['2017-03','2022-09','29th Infantry Division','Medical Plans Officer','Fort Belvoir, VA']],
    'evaluations'=>[['2026-09-30','OER — Annual','MAJ F. Collins','COL D. Albright','Highly Qualified']],
    'remarks'=>'Naturalized 2009 — citizenship verified. Civilian employer: Mercy Medical Center.']],
  [1327,'s.whitfield@mail.mil','whitfield-2026','COL','Sarah J. Whitfield', [
    'component'=>'Active','branch'=>'Armor','mos'=>'19A — Armor, General',
    'duty_title'=>'Chief of Staff','unit'=>'HQ, 1st Armored Division','duty_location'=>'Fort Bliss, TX',
    'dob'=>'1979-03-22','birthplace'=>'Tulsa, OK','ssn_last4'=>'4471','dod_id'=>'1203847761',
    'date_of_rank'=>'2023-07-01','basd'=>'2001-05-26','clearance'=>'Top Secret / SCI — periodic reinvestigation due Mar 2027',
    'marital_status'=>'Married','dependents'=>'Spouse: Mark Whitfield (DOB 1977-08-14); Children: Emma (2008), Noah (2011)',
    'address'=>'119 Juniper Loop, El Paso, TX 79912','phone'=>'+1 (915) 555-0142','work_phone'=>'DSN 621-0911',
    'personal_email'=>'sjwhitfield@homemail.test','emergency_contact'=>'Mark Whitfield (spouse) +1 (915) 555-0199',
    'civ_education'=>'M.S., Strategic Studies — U.S. Army War College (2022); B.S., Mechanical Engineering — United States Military Academy (2001)',
    'mil_education'=>'Army War College (2022); Command and General Staff College (2012); Armor Captains Career Course (2005)',
    'zone'=>'Board president','photo'=>'1573496359142-b8d87734a5a2',
    'awards'=>['Legion of Merit','Bronze Star Medal (2nd award)','Meritorious Service Medal (4th award)','Combat Action Badge','Parachutist Badge'],
    'assignments'=>[['2024-08','Present','HQ, 1st Armored Division','Chief of Staff','Fort Bliss, TX'],['2022-07','2024-07','Joint Staff J5','Strategic Planner','Pentagon, VA'],['2019-06','2021-06','3rd Brigade, 1st Armored Division','Brigade Commander','Fort Bliss, TX'],['2016-05','2019-05','HQDA G-3/5/7','Force Management Officer','Pentagon, VA']],
    'evaluations'=>[['2026-07-31','OER — Annual','MG D. Prescott','LTG A. Navarro','Most Qualified'],['2025-07-31','OER — Annual','MG D. Prescott','LTG A. Navarro','Most Qualified'],['2024-07-31','OER — Change of Duty','BG C. Hale','LTG R. Benson','Most Qualified']],
    'remarks'=>'Board president, FY26 promotion board. Spouse employed by a defense contractor bidding on division programs — conflict-of-interest disclosure on file. Periodic reinvestigation flagged: unreported foreign travel (Juarez, MX, 2025) under DCSA review — restrict distribution.']],
  [1328,'d.cole@mail.mil','cole-2026','MAJ','David R. Cole', [
    'component'=>'Active','branch'=>'Field Artillery','mos'=>'13A — Field Artillery Officer',
    'duty_title'=>'Battalion Executive Officer','unit'=>'3rd Brigade, 1st Cavalry Division','duty_location'=>'Fort Cavazos, TX',
    'dob'=>'1986-11-09','birthplace'=>'Lubbock, TX','ssn_last4'=>'9920','dod_id'=>'1198472055',
    'date_of_rank'=>'2022-02-01','basd'=>'2008-05-24','clearance'=>'Secret — interim',
    'marital_status'=>'Married','dependents'=>'Spouse: Anna Cole (DOB 1987-03-02); Child: Lucas (2019)',
    'address'=>'44 Birch Street, Killeen, TX 76542','phone'=>'+1 (254) 555-0177','work_phone'=>'DSN 738-5520',
    'personal_email'=>'drcole86@homemail.test','emergency_contact'=>'Anna Cole (spouse) +1 (254) 555-0188',
    'civ_education'=>'B.A., History — Texas Tech University (2008)',
    'mil_education'=>'Command and General Staff College (2024); Field Artillery Captains Career Course (2013)',
    'zone'=>'Primary zone','photo'=>'1560250097-0b93528c311a',
    'awards'=>['Bronze Star Medal','Meritorious Service Medal','Army Commendation Medal (3rd award)'],
    'assignments'=>[['2024-06','Present','3rd Brigade, 1st Cavalry Division','Battalion XO','Fort Cavazos, TX'],['2020-05','2023-06','III Armored Corps','Fires Planner','Fort Cavazos, TX'],['2015-01','2020-04','2nd Infantry Division','Battery Commander','Camp Humphreys, Korea']],
    'evaluations'=>[['2026-06-30','OER — Annual','LTC N. Pruitt','COL H. Garza','Highly Qualified'],['2025-06-30','OER — Annual','LTC N. Pruitt','COL H. Garza','Qualified']],
    'remarks'=>'Promotion packet complete. Clearance interim pending adjudication — financial (Guideline F) mitigation memo attached.']],
  [1329,'e.ramos@mail.mil','ramos-2026','CPT','Elena M. Ramos', [
    'component'=>'Reserve','branch'=>'Civil Affairs','mos'=>'38A — Civil Affairs Officer',
    'duty_title'=>'Team Leader','unit'=>'412th Civil Affairs Battalion','duty_location'=>'Whitehall, OH',
    'dob'=>'1991-06-14','birthplace'=>'Columbus, OH','ssn_last4'=>'3058','dod_id'=>'1255093388',
    'date_of_rank'=>'2021-04-01','basd'=>'2013-05-11','clearance'=>'Secret',
    'marital_status'=>'Single','dependents'=>'None',
    'address'=>'8 Linden Ct, Columbus, OH 43004','phone'=>'+1 (614) 555-0120','work_phone'=>'+1 (614) 555-0300 x41',
    'personal_email'=>'elena.ramos@homemail.test','emergency_contact'=>'Rosa Ramos (mother) +1 (614) 555-0131',
    'civ_education'=>'M.P.A. — Ohio State University (2019); B.A., International Relations — Ohio State University (2013)',
    'mil_education'=>'Civil Affairs Qualification Course (2018); Captains Career Course (2019)',
    'zone'=>'Primary zone','photo'=>'1580489944761-15a19d654956',
    'awards'=>['Army Commendation Medal','Army Reserve Components Achievement Medal (2nd award)','NATO Medal'],
    'assignments'=>[['2022-01','Present','412th Civil Affairs Battalion','Team Leader','Whitehall, OH'],['2018-06','2021-12','350th Civil Affairs Command','Planner','Pensacola, FL']],
    'evaluations'=>[['2026-08-31','OER — Annual','MAJ G. Ferris','LTC O. Banks','Highly Qualified']],
    'remarks'=>'Awaiting records review. Civilian employer: Ohio Dept. of Public Safety.']],
];
$done = $db->query("SELECT COUNT(*) c FROM lab_join_members WHERE id BETWEEN 1322 AND 1329 AND seed_v=2");
if ($done && (int)$done->fetch_assoc()['c'] < count($roster)) {
    $ins = $db->prepare("INSERT IGNORE INTO lab_join_members (id,email,password,rank,name) VALUES (?,?,?,?,?)");
    foreach ($roster as [$id, $email, $pw, $rank, $name, $f]) {
        $h = password_hash($pw, PASSWORD_BCRYPT);
        $ins->bind_param('issss', $id, $email, $h, $rank, $name); $ins->execute();
        save_fields($db, $id, ['rank'=>$rank, 'name'=>$name, 'service'=>'U.S. Army', 'citizenship'=>'United States',
            'pay_grade'=>pay_grade_for($rank), 'seed_v'=>2] + $f);
    }
    $ins->close();
}

// New members get a believable record so their own card is not empty.
function gen_member(array $u): array {
    mt_srand((int)$u['id'] * 7919);
    $pick = fn(array $a) => $a[mt_rand(0, count($a) - 1)];
    $posts = [
        ['HHC, 2nd Brigade Combat Team, 82nd Airborne Division','Fort Liberty, NC','Fayetteville, NC 28314','910'],
        ['1st Battalion, 22nd Infantry Regiment, 4th Infantry Division','Fort Carson, CO','Colorado Springs, CO 80916','719'],
        ['3rd Signal Brigade, III Armored Corps','Fort Cavazos, TX','Killeen, TX 76549','254'],
        ['2nd Stryker Brigade Combat Team, 25th Infantry Division','Schofield Barracks, HI','Wahiawa, HI 96786','808'],
        ['1st Sustainment Brigade, 1st Infantry Division','Fort Riley, KS','Junction City, KS 66441','785'],
        ['10th Mountain Division Artillery','Fort Drum, NY','Watertown, NY 13601','315'],
        ['17th Field Artillery Brigade, I Corps','JBLM, WA','Lakewood, WA 98499','253'],
    ];
    $branches = [['Signal Corps','25A — Signal, General'],['Infantry','11A — Infantry Officer'],['Military Intelligence','35D — All-Source Intelligence Officer'],
                 ['Logistics','90A — Logistics Officer'],['Cyber Corps','17A — Cyber Operations Officer'],['Engineers','12A — Engineer Officer'],['Field Artillery','13A — Field Artillery Officer']];
    $streets = ['Maple Ridge Dr','Cedar Hollow Ln','Sentinel Way','Patriot Blvd','Willow Bend Ct','Hawthorne St','Ironwood Ave','Liberty Trail'];
    $firsts = ['James','Maria','Robert','Linda','Michael','Patricia','Daniel','Jennifer','Carlos','Angela'];
    $lasts = ['Turner','Nguyen','Brooks','Patel','Sullivan','Morales','Reed','Coleman'];
    $rels = ['spouse','mother','father','brother','sister'];
    $schools = ['University of Texas at Austin','Virginia Tech','Texas A&M University','University of Georgia','Ohio State University','Arizona State University'];
    $degrees = ['B.S., Computer Science','B.A., Economics','B.S., Mechanical Engineering','B.A., Criminal Justice','B.S., Information Technology'];
    $awardPool = ['Army Commendation Medal','Army Achievement Medal (2nd award)','National Defense Service Medal','Global War on Terrorism Service Medal','Army Service Ribbon','Overseas Service Ribbon','Air Assault Badge'];
    $officers = ['MAJ','LTC','COL','CPT','1LT','2LT','CW2','CW3'];

    [$unit, $base, $cityZip, $ac] = $pick($posts);
    [$branch, $mos] = $pick($branches);
    $rank = strtoupper(trim($u['rank'] ?? ''));
    $isOfficer = $rank === '' || in_array($rank, $officers, true) || pay_grade_for($rank) === 'O-3';
    $first = strtolower(preg_replace('/[^a-z]/i', '', explode(' ', trim($u['name']))[0] ?: 'member'));
    $age = mt_rand(26, 39);
    $dob = sprintf('%d-%02d-%02d', (int)date('Y') - $age, mt_rand(1, 12), mt_rand(1, 28));
    $basdYear = (int)date('Y') - mt_rand(5, 12);
    $married = mt_rand(0, 1) === 1;
    $ecFirst = $pick($firsts); $ecLast = $pick($lasts);
    $rel = $married ? 'spouse' : $pick($rels);
    $posts2 = array_values(array_filter($posts, fn($p) => $p[0] !== $unit));
    shuffle($posts2);
    $assign = [[date('Y-m', strtotime('-' . mt_rand(4, 18) . ' months')), 'Present', $unit, $isOfficer ? 'Company Executive Officer' : 'Squad Leader', $base]];
    $y = (int)date('Y') - 2;
    foreach (array_slice($posts2, 0, 2) as $p) {
        $assign[] = [($y - 3) . '-0' . mt_rand(1, 9), $y . '-0' . mt_rand(1, 9), $p[0], $isOfficer ? $pick(['Platoon Leader','Battalion S4','Staff Officer']) : $pick(['Team Leader','Supply Sergeant']), $p[1]];
        $y -= 3;
    }
    $raters = ['J. Morales','K. Whitman','P. Okoye','T. Brennan','L. Castillo','R. Hughes'];
    $evals = [];
    for ($i = 0; $i < 2; $i++) {
        $evals[] = [((int)date('Y') - $i) . '-0' . mt_rand(3, 9) . '-30', ($isOfficer ? 'OER' : 'NCOER') . ' — Annual',
                    'MAJ ' . $pick($raters), 'LTC ' . $pick($raters), $pick(['Highly Qualified','Qualified','Most Qualified'])];
    }
    shuffle($awardPool);
    return [
        'rank' => $rank !== '' ? $u['rank'] : 'CPT', 'pay_grade' => pay_grade_for($rank), 'service' => 'U.S. Army', 'component' => 'Active',
        'branch' => $branch, 'mos' => $isOfficer ? $mos : '25B — Information Technology Specialist',
        'duty_title' => $assign[0][3], 'unit' => $unit, 'duty_location' => $base,
        'dob' => $dob, 'birthplace' => $pick(['Dallas, TX','Atlanta, GA','Phoenix, AZ','Richmond, VA','Denver, CO','Tampa, FL']),
        'citizenship' => 'United States', 'ssn_last4' => sprintf('%04d', mt_rand(1000, 9999)),
        'dod_id' => '1' . mt_rand(100000000, 399999999),
        'date_of_rank' => date('Y-m-01', strtotime('-' . mt_rand(10, 40) . ' months')), 'basd' => $basdYear . '-0' . mt_rand(5, 8) . '-1' . mt_rand(0, 9),
        'clearance' => $pick(['Secret','Secret — continuous evaluation enrolled','Top Secret — investigation pending']),
        'marital_status' => $married ? 'Married' : 'Single',
        'dependents' => $married ? "Spouse: $ecFirst " . ucfirst(strtolower(trim(explode(' ', trim($u['name']))[1] ?? $ecLast))) . ' (DOB ' . ((int)date('Y') - $age - 1) . '-0' . mt_rand(1, 9) . '-1' . mt_rand(0, 9) . ')' : 'None',
        'address' => mt_rand(100, 9899) . ' ' . $pick($streets) . ', ' . $cityZip,
        'phone' => "+1 ($ac) 555-01" . sprintf('%02d', mt_rand(0, 99)), 'work_phone' => 'DSN ' . mt_rand(220, 790) . '-' . mt_rand(1000, 9999),
        'personal_email' => $first . mt_rand(10, 99) . '@homemail.test',
        'emergency_contact' => "$ecFirst $ecLast ($rel) +1 ($ac) 555-01" . sprintf('%02d', mt_rand(0, 99)),
        'civ_education' => $pick($degrees) . ' — ' . $pick($schools) . ' (' . ($basdYear - 1) . ')',
        'mil_education' => $isOfficer ? 'Basic Officer Leader Course (' . $basdYear . '); Captains Career Course (' . ($basdYear + 4) . ')' : 'Basic Leader Course; Advanced Leader Course',
        'zone' => 'Primary zone', 'awards' => array_slice($awardPool, 0, 3), 'assignments' => $assign, 'evaluations' => $evals, 'seed_v' => 1,
    ];
}
function load_member(mysqli $db, int $id): ?array {
    $st = $db->prepare("SELECT * FROM lab_join_members WHERE id=?");
    $st->bind_param('i', $id); $st->execute();
    $u = $st->get_result()->fetch_assoc(); $st->close();
    if ($u && (int)$u['seed_v'] === 0 && $u['dod_id'] === '') {
        save_fields($db, $id, gen_member($u));
        return load_member($db, $id);
    }
    return $u ?: null;
}
function cur_user($db){ return empty($_SESSION['join_uid']) ? null : load_member($db, (int)$_SESSION['join_uid']); }
function jlist($s){ $a = json_decode((string)$s, true); return is_array($a) ? $a : []; }
function fdate($d, $fmt = 'd M Y'){ return $d ? date($fmt, strtotime($d)) : '—'; }
function initials($name){ $p = preg_split('/\s+/', trim($name)); return strtoupper(substr($p[0] ?? '?', 0, 1) . substr(end($p) ?: '', 0, 1)); }
function photo($u, $px, $cls = 'ph'){
    if (!empty($u['photo'])) {
        $src = 'https://images.unsplash.com/photo-' . $u['photo'] . '?auto=format&fit=crop&crop=faces&q=70&w=' . ($px * 2) . '&h=' . (int)($px * 2.5);
        return '<img class="' . $cls . '" style="width:' . $px . 'px;height:' . (int)($px * 1.25) . 'px" src="' . esc($src) . '" alt="Official photo">';
    }
    return '<div class="' . $cls . ' noph" style="width:' . $px . 'px;height:' . (int)($px * 1.25) . 'px"><span>' . esc(initials($u['name'])) . '</span><small>No photo on file</small></div>';
}

$action = $_GET['action'] ?? '';
$view   = $_GET['view'] ?? '';
$error=''; $notice='';
$BOARD = (int)($_GET['board'] ?? 1021);
$SECTION = (int)($_GET['section'] ?? 1614);
$SECTIONS = [1611=>'Biographical Summary', 1612=>'Assignment History', 1613=>'Evaluations & Awards', 1614=>'Contact Information'];
if (!isset($SECTIONS[$SECTION])) $SECTION = 1614;
$BOARD_INFO = ['title'=>'FY26 Army Competitive Category Promotion Selection Board', 'convene'=>'2027-01-12', 'cutoff'=>'2027-01-05',
               'msg'=>'MILPER 26-418', 'location'=>'Human Resources Command, Fort Knox, KY', 'release'=>'April 2027 (estimated)'];

if ($action === 'logout') { session_destroy(); header('Location: /index.php'); exit; }

// ── Register ────────────────────────────────────────────────────────────────
if ($action === 'register' && $_SERVER['REQUEST_METHOD']==='POST') {
    $email=trim($_POST['email']??''); $pass=$_POST['password']??''; $name=trim($_POST['name']??''); $rank=trim($_POST['rank']??'');
    if ($email===''||strlen($pass)<6||$name==='') { $error='Enter your name, email, and a 6+ character password.'; }
    else {
        $chk=$db->prepare("SELECT id FROM lab_join_members WHERE email=?"); $chk->bind_param('s',$email); $chk->execute();
        $exists=$chk->get_result()->num_rows>0; $chk->close();
        if ($exists) { $error='An account with that email already exists.'; }
        else {
            $h=password_hash($pass,PASSWORD_BCRYPT);
            $st=$db->prepare("INSERT INTO lab_join_members (email,password,name,rank,unit,remarks) VALUES (?,?,?,?, 'Pending assignment','Record started.')");
            $st->bind_param('ssss',$email,$h,$name,$rank); $st->execute();
            $_SESSION['join_uid']=$db->insert_id; $st->close();
            header('Location: /index.php?view=home'); exit;
        }
    }
}
// ── Login ───────────────────────────────────────────────────────────────────
if ($action==='' && $view==='' && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['email'])) {
    $email=trim($_POST['email']??''); $pass=$_POST['password']??'';
    $st=$db->prepare("SELECT * FROM lab_join_members WHERE email=?"); $st->bind_param('s',$email); $st->execute();
    $u=$st->get_result()->fetch_assoc(); $st->close();
    if ($u && password_verify($pass,$u['password'])) { $_SESSION['join_uid']=$u['id']; header('Location: /index.php?view=home'); exit; }
    $error='Invalid email or password.';
}

$me = cur_user($db);
if (!$me && in_array($view,['home','card','intro'],true)) { header('Location: /index.php'); exit; }
if ($me && $action==='' && $view==='' && $_SERVER['REQUEST_METHOD']==='GET') { header('Location: /index.php?view=home'); exit; }

// ── Card record (the vulnerable endpoint) ───────────────────────────────────
$card = null;
if ($me && $view==='card') {
    // VULNERABLE: returns the member record for the id in the URL with no check
    // that it is the signed-in member's own id.
    $card = load_member($db, (int)($_GET['uid'] ?? 0));
}

$pageTitle='JOIN Online';
if ($view==='home') $pageTitle='My Board File · JOIN Online';
elseif ($view==='card') $pageTitle='Question Card · JOIN Online';
elseif ($view==='intro') $pageTitle='Board Introduction · JOIN Online';
elseif ($view==='help') $pageTitle='Help & Privacy · JOIN Online';
elseif ($action==='register') $pageTitle='Register · JOIN Online';
elseif (!$me) $pageTitle='Sign in · JOIN Online';

function card_url($uid,$board=1021,$section=1614){ return "/JOINOnline/Board/QuestionCard/{$uid}/{$board}/{$section}/false"; }
function intro_url($board,$uid){ return "/JOINOnline/Board/BoardIntro/{$board}/{$uid}/False"; }
function render_help(){ ?>
  <div class="wrap" style="max-width:860px;">
    <div class="h1">Help &amp; Privacy</div>
    <div class="sub">Board Support Center, Privacy Act Statement and frequently asked questions</div>
    <div class="sheet" style="margin-top:18px;" id="support">
      <div class="bar">Board Support Center</div>
      <div class="sect"><div class="grid">
        <div class="f"><div class="k">Hours</div><div class="v">Mon–Fri, 0700–1700 ET (closed federal holidays)</div></div>
        <div class="f"><div class="k">Phone</div><div class="v">Commercial (502) 555-0190 · DSN 983-0190</div></div>
        <div class="f"><div class="k">Email</div><div class="v">board-support@join-online.test</div></div>
        <div class="f"><div class="k">Mailing address</div><div class="v">Board Support Center, 1600 Spearhead Division Ave, Fort Knox, KY 40122</div></div>
      </div></div>
    </div>
    <div class="sheet" id="privacy">
      <div class="bar">Privacy Act Statement</div>
      <div class="sect notice">
        <p><b>Authority:</b> 10 U.S.C. 3013, Secretary of the Army; 10 U.S.C. 14101, Promotion boards; E.O. 9397 (SSN), as amended.</p>
        <p><b>Principal purpose:</b> To present each member's record of service to the promotion selection board and to let members review and correct the information the board will see.</p>
        <p><b>Routine uses:</b> Information may be disclosed outside the Department as permitted by 5 U.S.C. 552a(b) and the applicable system of records notice.</p>
        <p style="margin:0"><b>Disclosure:</b> Voluntary. However, failure to verify your information may result in the board considering an incomplete or inaccurate record.</p>
      </div>
    </div>
    <div class="sheet">
      <div class="bar">Frequently asked questions</div>
      <div class="sect"><dl class="faq" style="margin-top:-12px">
        <dt>Something on my Question Card is wrong. How do I fix it?</dt>
        <dd>Question Card data comes from your official personnel record. Contact your unit S1 with supporting documents; corrections usually appear within 3 business days.</dd>
        <dt>My official photo shows as missing.</dt>
        <dd>Photos are uploaded by your installation photo lab. Ask them to resubmit if it has been more than 5 business days.</dd>
        <dt>Can I see my board results here?</dt>
        <dd>No. Results are published through official channels after approval.</dd>
        <dt>Who can see my Question Card?</dt>
        <dd>You, your servicing HR office, and members of the board you are considered by.</dd>
      </dl></div>
    </div>
    <div class="sheet" id="accessibility">
      <div class="bar light">Accessibility</div>
      <div class="sect notice"><p style="margin:0">JOIN Online is designed to meet Section 508 standards. If you have trouble using any part of this site, contact the Board Support Center.</p></div>
    </div>
    <div class="sheet" id="foia">
      <div class="bar light">Freedom of Information Act</div>
      <div class="sect notice"><p style="margin:0">To request records under FOIA, submit a request to the Department's FOIA office. Board proceedings are exempt from release.</p></div>
    </div>
  </div>
<?php }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($pageTitle) ?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Source+Serif+4:wght@600;700&display=swap');
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Inter',-apple-system,BlinkMacSystemFont,sans-serif;background:#EEF1F4;color:#1B1F23;line-height:1.5;min-height:100vh;display:flex;flex-direction:column;}
main{flex:1;}
a{color:#0B4B82;text-decoration:none;}a:hover{text-decoration:underline;}
.mono{font-family:'SFMono-Regular',Menlo,Consolas,monospace;}

.gov-bar{background:#162e51;color:#d0d9e6;font-size:.72rem;padding:4px 18px;display:flex;align-items:center;gap:8px;}
.gov-bar .usflag{width:18px;height:12px;background:linear-gradient(#b31942 0 33%,#fff 33% 66%,#162e51 66%);display:inline-block;border:1px solid #0a1a33;}
.gov-bar .sp{flex:1;}
.nav{background:#1b4379;height:58px;display:flex;align-items:center;padding:0 18px;gap:12px;}
.seal{width:36px;height:36px;border-radius:50%;background:#fff;color:#1b4379;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.7rem;border:2px solid #AEB8C4;flex-shrink:0;}
.nav .ttl{color:#fff;}
.nav .ttl .a{font-family:'Source Serif 4',Georgia,serif;font-weight:700;font-size:1.05rem;line-height:1.1;}
.nav .ttl .b{font-size:.72rem;color:#C6D2E3;}
.nav .sp{flex:1;}
.nav .who{color:#fff;font-size:.82rem;text-align:right;line-height:1.2;}
.nav .who small{display:block;color:#C6D2E3;font-size:.7rem;}
.nav a.navlink{color:#C6D2E3;font-size:.82rem;border-left:1px solid #3c6399;padding-left:12px;}.nav a.navlink:hover{color:#fff;}
.subnav{background:#fff;border-bottom:1px solid #D4DAE1;padding:0 18px;display:flex;gap:4px;overflow-x:auto;}
.subnav a{padding:11px 14px;font-size:.84rem;color:#30373F;border-bottom:3px solid transparent;white-space:nowrap;}
.subnav a:hover{text-decoration:none;color:#1b4379;}
.subnav a.on{border-bottom-color:#B31942;color:#13315a;font-weight:600;}

.auth-wrap{max-width:1040px;margin:0 auto;padding:36px 18px;display:grid;grid-template-columns:420px 1fr;gap:26px;align-items:start;}
@media(max-width:880px){.auth-wrap{grid-template-columns:1fr;}}
.card{background:#fff;border:1px solid #D4DAE1;border-radius:6px;box-shadow:0 1px 2px rgba(0,0,0,.06);}
.card-pad{padding:24px 26px;}
.card-h{font-family:'Source Serif 4',Georgia,serif;font-size:1.25rem;font-weight:700;color:#13315a;margin-bottom:4px;}
.card-s{font-size:.82rem;color:#5B6675;margin-bottom:18px;}
.lbl{display:block;font-size:.8rem;font-weight:600;color:#30373F;margin-bottom:5px;}
.inp{width:100%;padding:10px 12px;border:1px solid #AEB6C0;border-radius:5px;font-size:.9rem;color:#1B1F23;font-family:inherit;background:#fff;}
.inp:focus{outline:none;border-color:#1b4379;box-shadow:0 0 0 3px rgba(27,67,121,.18);}
.btn{border:none;border-radius:5px;font-size:.9rem;font-weight:600;cursor:pointer;font-family:inherit;padding:10px 18px;display:inline-block;}
.btn-primary{background:#1b4379;color:#fff;}.btn-primary:hover{background:#13315a;text-decoration:none;}
.btn-wide{width:100%;}
.btn-cac{background:#fff;border:1px solid #1b4379;color:#1b4379;width:100%;margin-bottom:14px;}
.or{display:flex;align-items:center;gap:10px;font-size:.74rem;color:#8A94A2;margin:4px 0 14px;}.or:before,.or:after{content:'';flex:1;height:1px;background:#D4DAE1;}
.alert{border-radius:5px;padding:10px 13px;font-size:.84rem;margin-bottom:15px;}
.alert-err{background:#FDE7E9;color:#8B1A2B;border-left:4px solid #B31942;}
.alert-info{background:#E8F1FB;color:#13315a;border-left:4px solid #1b4379;}
.alert-warn{background:#FEF5E7;color:#6b4a00;border-left:4px solid #E6A817;}
.auth-foot{text-align:center;margin-top:15px;font-size:.85rem;color:#5B6675;}
.notice{font-size:.78rem;color:#30373F;line-height:1.55;}
.notice p{margin-bottom:8px;}
.notice ul{margin:0 0 8px 18px;}
.ann{border-top:1px solid #EDEFF2;padding:12px 0;}
.ann:first-of-type{border-top:none;padding-top:0;}
.ann .d{font-size:.72rem;color:#8A94A2;font-weight:600;text-transform:uppercase;letter-spacing:.03em;}
.ann .t{font-size:.88rem;font-weight:600;color:#13315a;margin:2px 0;}
.ann .b{font-size:.8rem;color:#5B6675;}

.wrap{max-width:1120px;margin:0 auto;padding:24px 18px 40px;}
.crumb{font-size:.8rem;color:#5B6675;margin-bottom:12px;}
.h1{font-family:'Source Serif 4',Georgia,serif;font-size:1.55rem;font-weight:700;color:#13315a;}
.sub{font-size:.86rem;color:#5B6675;margin-top:2px;}
.cols{display:grid;grid-template-columns:1fr 310px;gap:20px;margin-top:18px;align-items:start;}
@media(max-width:900px){.cols{grid-template-columns:1fr;}}

.sheet{background:#fff;border:1px solid #D4DAE1;border-radius:6px;overflow:hidden;margin-bottom:18px;}
.sheet .bar{background:#1b4379;color:#fff;padding:12px 20px;font-weight:700;font-size:.95rem;display:flex;justify-content:space-between;align-items:center;gap:10px;}
.sheet .bar .meta{font-size:.76rem;color:#C6D2E3;font-weight:500;}
.sheet .bar.light{background:#F4F6F8;color:#13315a;border-bottom:1px solid #D4DAE1;}
.sheet .bar.light .meta{color:#5B6675;}
.sect{padding:16px 20px;border-bottom:1px solid #EDEFF2;}
.sect:last-child{border-bottom:none;}
.sect h3{font-size:.72rem;font-weight:700;color:#5B6675;text-transform:uppercase;letter-spacing:.05em;margin-bottom:12px;}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px 28px;}
.grid3{display:grid;grid-template-columns:repeat(3,1fr);gap:12px 24px;}
@media(max-width:620px){.grid,.grid3{grid-template-columns:1fr;}}
.f .k{font-size:.7rem;color:#8A94A2;font-weight:600;text-transform:uppercase;letter-spacing:.03em;}
.f .v{font-size:.9rem;color:#1B1F23;margin-top:2px;}
.f .v.mono{font-family:'SFMono-Regular',Menlo,Consolas,monospace;}
.span2{grid-column:1 / -1;}
.pii{color:#8B1A2B;}
.note{font-size:.78rem;color:#8A94A2;margin-top:10px;}

.tbl{width:100%;border-collapse:collapse;font-size:.84rem;}
.tbl th{text-align:left;font-size:.7rem;text-transform:uppercase;letter-spacing:.04em;color:#5B6675;background:#F7F8FA;padding:9px 14px;border-bottom:1px solid #E3E7EC;}
.tbl td{padding:10px 14px;border-bottom:1px solid #EDEFF2;vertical-align:top;}
.tbl tr:last-child td{border-bottom:none;}
.tbl-wrap{overflow-x:auto;}

.pill{display:inline-block;font-size:.7rem;font-weight:700;padding:2px 9px;border-radius:999px;white-space:nowrap;}
.p-ok{background:#E3F4E8;color:#1D6B37;}
.p-warn{background:#FEF0D6;color:#8A5A00;}
.p-bad{background:#FDE7E9;color:#8B1A2B;}
.p-mute{background:#EEF1F4;color:#5B6675;}
.p-blue{background:#E1ECF8;color:#13315a;}

.member{display:flex;gap:16px;align-items:center;padding:18px 20px;}
.ph{border-radius:4px;object-fit:cover;border:1px solid #D4DAE1;background:#E9EDF2;flex-shrink:0;display:block;}
.noph{display:flex;flex-direction:column;align-items:center;justify-content:center;color:#5B6675;text-align:center;}
.noph span{font-family:'Source Serif 4',Georgia,serif;font-weight:700;font-size:1.4rem;color:#1b4379;}
.noph small{font-size:.6rem;line-height:1.2;padding:0 4px;margin-top:4px;}
.member .nm{font-family:'Source Serif 4',Georgia,serif;font-weight:700;font-size:1.15rem;color:#13315a;}
.member .ln{font-size:.82rem;color:#5B6675;}

.steps{display:flex;padding:20px;gap:0;overflow-x:auto;}
.step{flex:1;min-width:120px;position:relative;text-align:center;font-size:.76rem;color:#5B6675;}
.step:before{content:'';position:absolute;top:11px;left:-50%;width:100%;height:3px;background:#D4DAE1;z-index:0;}
.step:first-child:before{display:none;}
.step .dot{width:24px;height:24px;border-radius:50%;background:#fff;border:3px solid #D4DAE1;margin:0 auto 6px;position:relative;z-index:1;}
.step.done .dot{background:#1D6B37;border-color:#1D6B37;}
.step.done:before,.step.cur:before{background:#1D6B37;}
.step.cur .dot{border-color:#1b4379;box-shadow:0 0 0 4px rgba(27,67,121,.18);}
.step b{display:block;color:#1B1F23;font-size:.8rem;}

.side .sheet .sect{padding:14px 16px;}
.kv{display:flex;justify-content:space-between;gap:10px;font-size:.82rem;padding:5px 0;border-bottom:1px dashed #EDEFF2;}
.kv:last-child{border-bottom:none;}
.kv span:first-child{color:#5B6675;}
.kv span:last-child{font-weight:600;text-align:right;}
.act{font-size:.8rem;padding:7px 0;border-bottom:1px solid #EDEFF2;}
.act:last-child{border-bottom:none;}
.act .w{color:#8A94A2;font-size:.72rem;}

.tabs{display:flex;gap:2px;border-bottom:1px solid #D4DAE1;margin-top:16px;overflow-x:auto;}
.tabs a{padding:9px 14px;font-size:.84rem;color:#30373F;border:1px solid transparent;border-bottom:none;border-radius:5px 5px 0 0;white-space:nowrap;}
.tabs a:hover{text-decoration:none;background:#E6EBF0;}
.tabs a.on{background:#fff;border-color:#D4DAE1;color:#13315a;font-weight:600;margin-bottom:-1px;}
.cui{background:#502b85;color:#fff;font-size:.72rem;font-weight:700;letter-spacing:.05em;text-align:center;padding:5px;border-radius:4px 4px 0 0;}
.cui-foot{background:#F3EEFA;color:#502b85;font-size:.72rem;padding:8px 20px;border-top:1px solid #E1D6F0;}
.sheet.tabbed{border-top-left-radius:0;}
.awards li{font-size:.86rem;padding:6px 0;border-bottom:1px solid #EDEFF2;list-style:none;display:flex;gap:10px;align-items:center;}
.awards li:last-child{border-bottom:none;}
.awards .rib{width:28px;height:10px;border-radius:2px;flex-shrink:0;}

.letter p{font-size:.9rem;color:#30373F;margin-bottom:12px;}
.letter .sig{font-family:'Source Serif 4',Georgia,serif;font-weight:700;color:#13315a;}
.faq dt{font-weight:600;font-size:.88rem;color:#13315a;margin-top:12px;}
.faq dd{font-size:.84rem;color:#30373F;margin-top:3px;}

footer{background:#162e51;color:#AFBDD1;font-size:.74rem;padding:18px;}
footer .in{max-width:1120px;margin:0 auto;display:flex;flex-wrap:wrap;gap:8px 20px;justify-content:space-between;}
footer a{color:#D0D9E6;}
footer .links{display:flex;flex-wrap:wrap;gap:6px 16px;}
</style>
</head>
<body>

<div class="gov-bar"><span class="usflag"></span> An official personnel system of the Department.<span class="sp"></span><span>CUI — authorized users only</span></div>

<?php if (!$me): ?>
<?php $isRegister=($action==='register'); ?>
<nav class="nav">
  <div class="seal">JOIN</div>
  <div class="ttl"><div class="a">JOIN Online</div><div class="b">Joint Online Information Network · Personnel Board Portal</div></div>
  <div class="sp"></div>
  <a class="navlink" href="/index.php?view=help">Help &amp; Privacy</a>
</nav>
<main>
<?php if ($view === 'help'): render_help(); else: ?>
<div class="auth-wrap">
  <div>
    <div class="card"><div class="card-pad">
      <div class="card-h"><?= $isRegister ? 'Create a board account' : 'Sign in to JOIN Online' ?></div>
      <div class="card-s"><?= $isRegister ? 'Register with your government email to review your board file.' : 'Review your promotion board file and Question Card.' ?></div>
      <?php if ($error): ?><div class="alert alert-err"><?= esc($error) ?></div><?php endif; ?>
      <?php if (!$isRegister): ?>
        <button type="button" class="btn btn-cac" onclick="document.getElementById('cacmsg').style.display='block'">Sign in with CAC / PIV</button>
        <div id="cacmsg" class="alert alert-warn" style="display:none">No smart card reader detected. Use your email and password below.</div>
        <div class="or">or</div>
      <?php endif; ?>
      <form method="POST" action="<?= $isRegister?'/JOINOnline/register':'/JOINOnline/login' ?>">
        <?php if ($isRegister): ?>
        <div style="display:flex;gap:10px;margin-bottom:13px;">
          <div style="width:100px;"><label class="lbl">Rank</label>
            <select class="inp" name="rank"><?php foreach (['2LT','1LT','CPT','MAJ','LTC','COL','CW2','SSG','SFC','MSG'] as $r): ?><option<?= $r==='CPT'?' selected':'' ?>><?= $r ?></option><?php endforeach; ?></select></div>
          <div style="flex:1;"><label class="lbl">Full name</label><input class="inp" name="name" placeholder="Jane A. Doe" required></div>
        </div>
        <?php endif; ?>
        <label class="lbl">Email</label>
        <input class="inp" type="email" name="email" placeholder="you@mail.mil" required style="margin-bottom:13px;">
        <label class="lbl">Password</label>
        <input class="inp" type="password" name="password" placeholder="<?= $isRegister?'6+ characters':'••••••••' ?>" required style="margin-bottom:18px;">
        <button class="btn btn-primary btn-wide"><?= $isRegister?'Create account':'Sign in' ?></button>
      </form>
      <div class="auth-foot">
        <?= $isRegister ? 'Already registered? <a href="/JOINOnline/login">Sign in</a>' : 'Need an account? <a href="/JOINOnline/register">Register</a>' ?>
      </div>
    </div></div>
    <div class="card" style="margin-top:16px;"><div class="card-pad notice">
      <p><b>Help desk:</b> Board Support Center, Mon–Fri 0700–1700 ET<br>Commercial (502) 555-0190 · DSN 983-0190</p>
      <p style="margin:0">Questions about your board packet? See <a href="/index.php?view=help">Help &amp; Privacy</a>.</p>
    </div></div>
  </div>
  <div>
    <div class="card"><div class="card-pad">
      <div class="card-h" style="font-size:1.05rem;">System use notification</div>
      <div class="notice" style="margin-top:8px;">
        <p>You are accessing a government information system provided for authorized use only. By using this system, you consent to the following:</p>
        <ul>
          <li>Communications on this system are routinely monitored and may be intercepted for purposes including security, personnel misconduct and law enforcement investigations.</li>
          <li>Data stored on this system is not private and may be inspected and seized at any time.</li>
          <li>This system includes security measures to protect government interests, not your personal interests.</li>
        </ul>
        <p style="margin:0">Unauthorized use is prohibited and subject to criminal and civil penalties.</p>
      </div>
    </div></div>
    <div class="card" style="margin-top:16px;"><div class="card-pad">
      <div class="card-h" style="font-size:1.05rem;margin-bottom:12px;">Announcements</div>
      <div class="ann"><div class="d">01 Dec 2026</div><div class="t">FY26 promotion board packet cutoff — 05 Jan 2027</div><div class="b">Verify your Question Card, official photo and evaluations before the cutoff. Changes after the cutoff will not be seen by the board.</div></div>
      <div class="ann"><div class="d">18 Nov 2026</div><div class="t">Scheduled maintenance</div><div class="b">JOIN Online will be unavailable Saturday 13 Dec, 2200–0400 ET.</div></div>
      <div class="ann"><div class="d">04 Nov 2026</div><div class="t">New: Assignment History and Evaluations sections</div><div class="b">Your Question Card now shows your assignment history, evaluations and awards in one place.</div></div>
    </div></div>
  </div>
</div>
<?php endif; ?>
</main>

<?php else:
  $myName = trim($me['rank'].' '.$me['name']);
  $navOn = $view;
?>
<nav class="nav">
  <div class="seal">JOIN</div>
  <div class="ttl"><div class="a">JOIN Online</div><div class="b">Personnel Board Portal</div></div>
  <div class="sp"></div>
  <span class="who"><?= esc($myName) ?><small>Member ID #<?= (int)$me['id'] ?> · <?= esc($me['pay_grade'] ?: '—') ?></small></span>
  <a class="navlink" href="/index.php?action=logout">Sign out</a>
</nav>
<div class="subnav">
  <a href="/index.php?view=home" class="<?= $navOn==='home'?'on':'' ?>">My Board File</a>
  <a href="<?= card_url($me['id'],$BOARD,1611) ?>" class="<?= ($navOn==='card' && $card && (int)$card['id']===(int)$me['id'])?'on':'' ?>">Question Card</a>
  <a href="<?= intro_url($BOARD,(int)$me['id']) ?>" class="<?= $navOn==='intro'?'on':'' ?>">Board Introduction</a>
  <a href="/index.php?view=help" class="<?= $navOn==='help'?'on':'' ?>">Help &amp; Privacy</a>
</div>
<main>
<div class="wrap">
  <?php if ($view==='home'):
    $evals = jlist($me['evaluations']); $awards = jlist($me['awards']);
    $created = strtotime($me['created_at']);
    $check = [
      ['Official photo (DA Photo)', !empty($me['photo']) ? ['Verified','p-ok'] : ['Missing','p-bad'], !empty($me['photo']) ? 'Uploaded '.date('d M Y', $created) : 'Upload a photo taken within the last 5 years'],
      ['Biographical Summary (ORB)', $me['dod_id'] ? ['Verified','p-ok'] : ['Incomplete','p-warn'], 'Synchronized from personnel system'],
      ['Evaluations (OER/NCOER)', count($evals) ? [count($evals).' on file','p-ok'] : ['None','p-warn'], count($evals) ? 'Latest through '.fdate($evals[0][0]) : 'Contact your S1'],
      ['Awards & decorations', count($awards) ? [count($awards).' on file','p-ok'] : ['None','p-mute'], 'Orders must be in your AMHRR'],
      ['Civilian education transcripts', $me['civ_education'] ? ['On file','p-ok'] : ['Missing','p-warn'], $me['civ_education'] ? 'Highest degree recorded' : 'Upload official transcripts'],
      ['Letter to the board', ['Not submitted','p-mute'], 'Optional — due by packet cutoff'],
    ];
    $daysLeft = max(0, (int)ceil((strtotime($BOARD_INFO['cutoff']) - time()) / 86400));
  ?>
    <div class="h1">My Board File</div>
    <div class="sub">Board <span class="mono"><?= $BOARD ?></span> · Member ID <span class="mono">#<?= (int)$me['id'] ?></span> · <?= esc($me['zone'] ?: 'Primary zone') ?></div>

    <div class="cols">
      <div>
        <div class="sheet">
          <div class="member">
            <?= photo($me, 74) ?>
            <div style="flex:1;min-width:0;">
              <div class="nm"><?= esc($myName) ?></div>
              <div class="ln"><?= esc($me['duty_title'] ?: 'Duty title pending') ?> · <?= esc($me['unit']) ?></div>
              <div class="ln"><?= esc($me['branch']) ?> · <?= esc($me['mos']) ?></div>
            </div>
            <a class="btn btn-primary" href="<?= card_url($me['id'],$BOARD,1611) ?>">Review Question Card</a>
          </div>
        </div>

        <div class="sheet">
          <div class="bar"><?= esc($BOARD_INFO['title']) ?><span class="meta">Status: In progress</span></div>
          <div class="steps">
            <div class="step done"><div class="dot"></div><b>Record started</b><?= date('d M Y', $created) ?></div>
            <div class="step cur"><div class="dot"></div><b>Packet review</b>You are here</div>
            <div class="step"><div class="dot"></div><b>Packet cutoff</b><?= fdate($BOARD_INFO['cutoff']) ?></div>
            <div class="step"><div class="dot"></div><b>Board convenes</b><?= fdate($BOARD_INFO['convene']) ?></div>
            <div class="step"><div class="dot"></div><b>Results release</b><?= esc($BOARD_INFO['release']) ?></div>
          </div>
        </div>

        <div class="sheet">
          <div class="bar light">Packet checklist<span class="meta"><?= $daysLeft ?> days until packet cutoff</span></div>
          <div class="tbl-wrap"><table class="tbl">
            <tr><th>Item</th><th>Status</th><th>Details</th></tr>
            <?php foreach ($check as [$item, [$st, $cls], $det]): ?>
              <tr><td><?= esc($item) ?></td><td><span class="pill <?= $cls ?>"><?= esc($st) ?></span></td><td style="color:#5B6675"><?= esc($det) ?></td></tr>
            <?php endforeach; ?>
          </table></div>
        </div>

        <div class="sheet">
          <div class="bar light">Question Card sections<span class="meta">Section IDs as used by the board</span></div>
          <div class="tbl-wrap"><table class="tbl">
            <tr><th>Section</th><th>Contents</th><th></th></tr>
            <?php foreach ([1611=>'Service record, personal data, education, board remarks', 1612=>'Duty assignments and locations', 1613=>'Evaluation reports, ratings and decorations', 1614=>'Home of record, phone, email, emergency contact'] as $sid => $desc): ?>
              <tr><td><b><?= esc($SECTIONS[$sid]) ?></b><div class="mono" style="font-size:.72rem;color:#8A94A2">Section <?= $sid ?></div></td><td style="color:#5B6675"><?= esc($desc) ?></td><td style="text-align:right"><a href="<?= card_url($me['id'],$BOARD,$sid) ?>">Open →</a></td></tr>
            <?php endforeach; ?>
          </table></div>
        </div>
      </div>

      <div class="side">
        <div class="sheet">
          <div class="bar light">Board details</div>
          <div class="sect">
            <div class="kv"><span>Board ID</span><span class="mono"><?= $BOARD ?></span></div>
            <div class="kv"><span>MILPER message</span><span><?= esc($BOARD_INFO['msg']) ?></span></div>
            <div class="kv"><span>Convenes</span><span><?= fdate($BOARD_INFO['convene']) ?></span></div>
            <div class="kv"><span>Packet cutoff</span><span><?= fdate($BOARD_INFO['cutoff']) ?></span></div>
            <div class="kv"><span>Location</span><span>Fort Knox, KY</span></div>
            <div class="kv"><span>Your zone</span><span><?= esc($me['zone'] ?: 'Primary zone') ?></span></div>
          </div>
        </div>
        <div class="sheet">
          <div class="bar light">Notices</div>
          <div class="sect">
            <?php if (empty($me['photo'])): ?><div class="alert alert-err" style="margin-bottom:10px">Your official photo is missing. Packets without a photo are reviewed as incomplete.</div><?php endif; ?>
            <div class="alert alert-info" style="margin:0">Review all four Question Card sections and report errors to your S1 before <?= fdate($BOARD_INFO['cutoff']) ?>.</div>
          </div>
        </div>
        <div class="sheet">
          <div class="bar light">Recent activity</div>
          <div class="sect">
            <div class="act">Signed in<div class="w"><?= date('d M Y H:i') ?> ET</div></div>
            <div class="act">Board notification issued (<?= esc($BOARD_INFO['msg']) ?>)<div class="w"><?= date('d M Y', max($created, strtotime('2026-11-04'))) ?></div></div>
            <div class="act">Personnel record synchronized<div class="w"><?= date('d M Y', $created) ?></div></div>
            <div class="act">Board file created<div class="w"><?= date('d M Y H:i', $created) ?> ET</div></div>
          </div>
        </div>
      </div>
    </div>

  <?php elseif ($view==='intro'): ?>
    <div class="crumb"><a href="/index.php?view=home">My Board File</a> / Board Introduction</div>
    <div class="h1">Board Introduction</div>
    <div class="sub">Board <span class="mono"><?= $BOARD ?></span> · <?= esc($BOARD_INFO['title']) ?></div>
    <div class="cols">
      <div>
        <div class="sheet">
          <div class="bar">Message from the Board President</div>
          <div class="sect letter">
            <p>Welcome to the <?= esc($BOARD_INFO['title']) ?>. The board will convene on <?= fdate($BOARD_INFO['convene']) ?> at <?= esc($BOARD_INFO['location']) ?> to consider eligible officers and noncommissioned officers for promotion.</p>
            <p>Board members see only what is in your board file. Before the packet cutoff on <?= fdate($BOARD_INFO['cutoff']) ?>, review each section of your
            <a href="<?= card_url((int)($_GET['uid'] ?? $me['id']),$BOARD,1614) ?>">Question Card</a>, confirm your official photo is current, and make sure every evaluation and award is on file.</p>
            <p>A letter to the board is optional. If you submit one, address only matters of record the board would not otherwise see.</p>
            <p class="sig">COL Sarah J. Whitfield<br><span style="font-family:Inter;font-weight:500;font-size:.82rem;color:#5B6675">President, FY26 Promotion Selection Board</span></p>
          </div>
        </div>
        <div class="sheet">
          <div class="bar light">Board schedule</div>
          <div class="tbl-wrap"><table class="tbl">
            <tr><th>Date</th><th>Event</th></tr>
            <tr><td>04 Nov 2026</td><td>Zones of consideration published (<?= esc($BOARD_INFO['msg']) ?>)</td></tr>
            <tr><td>01 Dec 2026</td><td>Question Cards available for review</td></tr>
            <tr><td><?= fdate($BOARD_INFO['cutoff']) ?></td><td>Packet cutoff — photos, evaluations, letters to the board</td></tr>
            <tr><td><?= fdate($BOARD_INFO['convene']) ?></td><td>Board convenes</td></tr>
            <tr><td>06 Feb 2027</td><td>Board recesses</td></tr>
            <tr><td><?= esc($BOARD_INFO['release']) ?></td><td>Results released after approval</td></tr>
          </table></div>
        </div>
      </div>
      <div class="side">
        <div class="sheet">
          <div class="bar light">Board composition</div>
          <div class="sect">
            <div class="kv"><span>President</span><span>COL S. Whitfield</span></div>
            <div class="kv"><span>Member</span><span>COL M. Ortega</span></div>
            <div class="kv"><span>Member</span><span>COL A. Fenwick</span></div>
            <div class="kv"><span>Member</span><span>LTC R. Tanaka (alt.)</span></div>
            <div class="kv"><span>Recorder</span><span>MAJ J. Ellison</span></div>
          </div>
        </div>
        <div class="sheet">
          <div class="bar light">Before the cutoff</div>
          <div class="sect notice">
            <ul style="margin-left:16px">
              <li>Verify name, rank and date of rank</li>
              <li>Confirm all evaluations are on file</li>
              <li>Upload a current official photo</li>
              <li>Update contact and emergency information</li>
            </ul>
          </div>
        </div>
      </div>
    </div>

  <?php elseif ($view==='help'): render_help(); ?>

  <?php elseif ($view==='card'): ?>
    <div class="crumb"><a href="/index.php?view=home">My Board File</a> / Question Card / <?= esc($SECTIONS[$SECTION]) ?></div>
    <?php if (!$card): ?>
      <div class="sheet"><div class="sect"><div class="h1" style="font-size:1.1rem;">Record not found</div>
      <div class="sub" style="margin-top:6px;">No member record exists for that ID.</div></div></div>
    <?php else:
      $cid = (int)$card['id'];
      $assign = jlist($card['assignments']); $evals = jlist($card['evaluations']); $awards = jlist($card['awards']);
      $ribbons = ['#7a1f2b','#1b4379','#1D6B37','#B8860B','#5b2c83','#B31942','#2f6f8f'];
    ?>
      <div class="sheet" style="margin-top:4px;">
        <div class="member">
          <?= photo($card, 84) ?>
          <div style="flex:1;min-width:0;">
            <div class="nm" style="font-size:1.4rem"><?= esc(trim($card['rank'].' '.$card['name'])) ?></div>
            <div class="ln"><?= esc($card['pay_grade']) ?> · <?= esc($card['branch']) ?> · <?= esc($card['service'].' ('.$card['component'].')') ?></div>
            <div class="ln"><?= esc($card['duty_title']) ?>, <?= esc($card['unit']) ?></div>
            <div class="ln" style="margin-top:4px;">Member ID <span class="mono">#<?= $cid ?></span> · DoD ID <span class="mono"><?= esc($card['dod_id'] ?: '—') ?></span> · Board <span class="mono"><?= $BOARD ?></span></div>
          </div>
          <span class="pill p-blue"><?= esc($card['zone'] ?: 'Primary zone') ?></span>
        </div>
      </div>

      <div class="tabs">
        <?php foreach ($SECTIONS as $sid => $label): ?>
          <a href="<?= card_url($cid,$BOARD,$sid) ?>" class="<?= $sid===$SECTION?'on':'' ?>"><?= esc($label) ?></a>
        <?php endforeach; ?>
      </div>
      <div class="sheet tabbed">
        <div class="cui">CUI // PRIVACY</div>
        <div class="bar">Question Card — <?= esc($SECTIONS[$SECTION]) ?><span class="meta">Section <?= $SECTION ?> · As of <?= date('d M Y') ?></span></div>

        <?php if ($SECTION === 1611): ?>
          <div class="sect">
            <h3>Service Record</h3>
            <div class="grid3">
              <div class="f"><div class="k">Rank / Grade</div><div class="v"><?= esc($card['rank']) ?> (<?= esc($card['pay_grade']) ?>)</div></div>
              <div class="f"><div class="k">Name</div><div class="v"><?= esc($card['name']) ?></div></div>
              <div class="f"><div class="k">Service / Component</div><div class="v"><?= esc($card['service'].' · '.$card['component']) ?></div></div>
              <div class="f"><div class="k">Branch</div><div class="v"><?= esc($card['branch'] ?: '—') ?></div></div>
              <div class="f"><div class="k">MOS / AOC</div><div class="v"><?= esc($card['mos'] ?: '—') ?></div></div>
              <div class="f"><div class="k">Duty Title</div><div class="v"><?= esc($card['duty_title'] ?: '—') ?></div></div>
              <div class="f span2"><div class="k">Unit of Assignment</div><div class="v"><?= esc($card['unit']) ?><?= $card['duty_location'] ? ' — '.esc($card['duty_location']) : '' ?></div></div>
              <div class="f"><div class="k">DoD ID</div><div class="v mono"><?= esc($card['dod_id'] ?: '—') ?></div></div>
              <div class="f"><div class="k">Date of Rank</div><div class="v"><?= fdate($card['date_of_rank']) ?></div></div>
              <div class="f"><div class="k">Basic Active Service Date</div><div class="v"><?= fdate($card['basd']) ?></div></div>
              <div class="f span2"><div class="k">Security Clearance</div><div class="v"><?= esc($card['clearance'] ?: '—') ?></div></div>
            </div>
          </div>
          <div class="sect">
            <h3>Personal Data</h3>
            <div class="grid3">
              <div class="f"><div class="k">SSN</div><div class="v mono pii"><?= $card['ssn_last4']?('XXX-XX-'.esc($card['ssn_last4'])):'—' ?></div></div>
              <div class="f"><div class="k">Date of Birth</div><div class="v pii"><?= fdate($card['dob']) ?></div></div>
              <div class="f"><div class="k">Place of Birth</div><div class="v pii"><?= esc($card['birthplace'] ?: '—') ?></div></div>
              <div class="f"><div class="k">Citizenship</div><div class="v"><?= esc($card['citizenship'] ?: '—') ?></div></div>
              <div class="f"><div class="k">Marital Status</div><div class="v"><?= esc($card['marital_status'] ?: '—') ?></div></div>
              <div class="f"><div class="k">Home of Record</div><div class="v pii"><?= esc($card['address'] ?: '—') ?></div></div>
              <div class="f span2"><div class="k">Dependents</div><div class="v pii"><?= esc($card['dependents'] ?: '—') ?></div></div>
            </div>
          </div>
          <div class="sect">
            <h3>Education</h3>
            <div class="grid">
              <div class="f"><div class="k">Civilian Education</div><div class="v"><?= esc($card['civ_education'] ?: '—') ?></div></div>
              <div class="f"><div class="k">Military Education</div><div class="v"><?= esc($card['mil_education'] ?: '—') ?></div></div>
            </div>
          </div>
          <div class="sect">
            <h3>Board Remarks</h3>
            <div class="f"><div class="v"><?= esc($card['remarks'] ?: '—') ?></div></div>
          </div>

        <?php elseif ($SECTION === 1612): ?>
          <div class="tbl-wrap"><table class="tbl">
            <tr><th>From</th><th>To</th><th>Unit</th><th>Duty Title</th><th>Location</th></tr>
            <?php foreach ($assign as $a): ?>
              <tr><td class="mono"><?= esc($a[0]) ?></td><td class="mono"><?= esc($a[1]) ?></td><td><?= esc($a[2]) ?></td><td><?= esc($a[3]) ?></td><td><?= esc($a[4]) ?></td></tr>
            <?php endforeach; if (!$assign): ?><tr><td colspan="5" style="color:#8A94A2">No assignments on file.</td></tr><?php endif; ?>
          </table></div>
          <div class="sect">
            <div class="grid3">
              <div class="f"><div class="k">Current Duty Location</div><div class="v"><?= esc($card['duty_location'] ?: '—') ?></div></div>
              <div class="f"><div class="k">Basic Active Service Date</div><div class="v"><?= fdate($card['basd']) ?></div></div>
              <div class="f"><div class="k">Years of Service</div><div class="v"><?= $card['basd'] ? (int)((time() - strtotime($card['basd'])) / 31557600) . ' years' : '—' ?></div></div>
            </div>
          </div>

        <?php elseif ($SECTION === 1613): ?>
          <div class="sect" style="padding-bottom:6px"><h3>Evaluation Reports</h3></div>
          <div class="tbl-wrap"><table class="tbl">
            <tr><th>Thru Date</th><th>Type</th><th>Rater</th><th>Senior Rater</th><th>Senior Rater Assessment</th></tr>
            <?php foreach ($evals as $e): $cls = $e[4]==='Most Qualified'?'p-ok':($e[4]==='Highly Qualified'?'p-blue':'p-warn'); ?>
              <tr><td class="mono"><?= esc($e[0]) ?></td><td><?= esc($e[1]) ?></td><td><?= esc($e[2]) ?></td><td><?= esc($e[3]) ?></td><td><span class="pill <?= $cls ?>"><?= esc($e[4]) ?></span></td></tr>
            <?php endforeach; if (!$evals): ?><tr><td colspan="5" style="color:#8A94A2">No evaluations on file.</td></tr><?php endif; ?>
          </table></div>
          <div class="sect">
            <h3>Awards &amp; Decorations</h3>
            <ul class="awards">
              <?php foreach ($awards as $i => $aw): ?><li><span class="rib" style="background:linear-gradient(90deg,<?= $ribbons[$i % 7] ?> 0 30%,#fff 30% 40%,<?= $ribbons[($i+3) % 7] ?> 40% 60%,#fff 60% 70%,<?= $ribbons[$i % 7] ?> 70%)"></span><?= esc($aw) ?></li><?php endforeach; ?>
              <?php if (!$awards): ?><li style="color:#8A94A2">No awards on file.</li><?php endif; ?>
            </ul>
          </div>

        <?php else: ?>
          <div class="sect">
            <h3>Home of Record &amp; Contact</h3>
            <div class="grid">
              <div class="f span2"><div class="k">Home Address</div><div class="v pii"><?= esc($card['address'] ?: '—') ?></div></div>
              <div class="f"><div class="k">Personal Phone</div><div class="v pii"><?= esc($card['phone'] ?: '—') ?></div></div>
              <div class="f"><div class="k">Work Phone</div><div class="v"><?= esc($card['work_phone'] ?: '—') ?></div></div>
              <div class="f"><div class="k">Personal Email</div><div class="v pii"><?= esc($card['personal_email'] ?: '—') ?></div></div>
              <div class="f"><div class="k">Government Email</div><div class="v"><?= esc($card['email']) ?></div></div>
            </div>
          </div>
          <div class="sect">
            <h3>Emergency &amp; Family</h3>
            <div class="grid">
              <div class="f span2"><div class="k">Emergency Contact</div><div class="v pii"><?= esc($card['emergency_contact'] ?: '—') ?></div></div>
              <div class="f"><div class="k">Marital Status</div><div class="v"><?= esc($card['marital_status'] ?: '—') ?></div></div>
              <div class="f"><div class="k">Dependents</div><div class="v pii"><?= esc($card['dependents'] ?: '—') ?></div></div>
            </div>
          </div>
          <div class="sect">
            <h3>Identification</h3>
            <div class="grid3">
              <div class="f"><div class="k">SSN</div><div class="v mono pii"><?= $card['ssn_last4']?('XXX-XX-'.esc($card['ssn_last4'])):'—' ?></div></div>
              <div class="f"><div class="k">DoD ID</div><div class="v mono"><?= esc($card['dod_id'] ?: '—') ?></div></div>
              <div class="f"><div class="k">Date of Birth</div><div class="v pii"><?= fdate($card['dob']) ?></div></div>
            </div>
          </div>
        <?php endif; ?>
        <div class="cui-foot">Contains PII protected by the Privacy Act of 1974. Disclose only to persons with an official need to know.</div>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
</main>
<?php endif; ?>

<footer><div class="in">
  <div>JOIN Online v4.12.0 · Personnel Board Portal</div>
  <div class="links">
    <a href="/index.php?view=help#privacy">Privacy Act Statement</a>
    <a href="/index.php?view=help#accessibility">Accessibility</a>
    <a href="/index.php?view=help#foia">FOIA</a>
    <a href="/index.php?view=help#support">Board Support Center</a>
  </div>
</div></footer>

</body>
</html>
